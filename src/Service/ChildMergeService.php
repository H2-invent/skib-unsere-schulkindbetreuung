<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\File;
use App\Entity\Kind;
use App\Entity\Log;
use App\Entity\Stammdaten;
use App\Entity\User;
use App\Repository\KindRepository;
use App\Repository\PaymentRepository;
use App\Repository\RechnungRepository;
use App\Repository\StammdatenRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Merges children that were registered in separate households into one household.
 *
 * Kept children are re-attached to the target household in every version, so the
 * sibling formula (which counts children by eltern.tracing) applies retroactively.
 * Children marked as duplicates are deleted permanently; their invoices are re-linked
 * to the child they duplicate. Source households left without any child are deleted
 * as well; their invoices and payments move to the target household. The target household
 * ends up with exactly the uploaded documents the user chose to keep.
 */
final class ChildMergeService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly KindRepository $kindRepository,
        private readonly StammdatenRepository $stammdatenRepository,
        private readonly RechnungRepository $rechnungRepository,
        private readonly PaymentRepository $paymentRepository,
        private readonly DeleteSchoolYearChildrenService $deleteService,
    ) {
    }

    /**
     * @param Kind[]                                    $keepChildren children to move into the target household
     * @param list<array{duplicate: Kind, keep: Kind}> $duplicates   children to delete permanently, each with
     *                                                                the kept child it duplicates
     * @param File[]                                    $keptDocuments documents the target household keeps
     */
    public function merge(Stammdaten $target, array $keepChildren, array $duplicates, array $keptDocuments, User $user): void
    {
        if ($keepChildren === []) {
            throw new \InvalidArgumentException('At least one child must be kept.');
        }
        foreach ($duplicates as $pair) {
            if (!in_array($pair['keep'], $keepChildren, true)) {
                throw new \InvalidArgumentException('A duplicate must reference a kept child.');
            }
        }
        $duplicateChildren = array_column($duplicates, 'duplicate');

        $this->entityManager->wrapInTransaction(function () use ($target, $keepChildren, $duplicates, $duplicateChildren, $keptDocuments, $user): void {
            $targetVersions = $this->findCommittedVersions($target->getTracing());
            $targetWorkingCopy = $this->stammdatenRepository->findWorkingCopyStammdatenByStammdaten($target);
            if ($targetVersions === [] || $targetWorkingCopy === null) {
                throw new \RuntimeException('Target household has no committed version or working copy.');
            }

            /** @var array<string, true> $sourceTracings */
            $sourceTracings = [];
            foreach ([...$keepChildren, ...$duplicateChildren] as $child) {
                $tracing = $child->getEltern()->getTracing();
                if ($tracing !== $target->getTracing()) {
                    $sourceTracings[$tracing] = true;
                }
            }

            foreach ($keepChildren as $child) {
                if ($child->getEltern()->getTracing() === $target->getTracing()) {
                    continue;
                }
                foreach ($this->kindRepository->findBy(['tracing' => $child->getTracing()]) as $version) {
                    $version->setEltern(
                        $version->getEltern()->getCreatedAt() === null
                            ? $targetWorkingCopy
                            : $this->findTargetVersionFor($version, $targetVersions)
                    );
                }
            }

            $this->applyDocumentSelection([...$targetVersions, $targetWorkingCopy], $keptDocuments);

            $duplicateVersions = [];
            foreach ($duplicates as ['duplicate' => $child, 'keep' => $original]) {
                foreach ($this->kindRepository->findBy(['tracing' => $child->getTracing()]) as $version) {
                    // Invoices must keep at least one child (SepaDetailController reads kinder[0]),
                    // so they move from the deleted duplicate to the child it duplicates.
                    foreach ($version->getRechnungen()->toArray() as $invoice) {
                        $version->removeRechnungen($invoice);
                        $original->addRechnungen($invoice);
                    }
                    $this->deleteService->removeAutoBlockAssignment($version);
                    $duplicateVersions[] = $version;
                }
            }
            // Same ordering as DeleteSchoolYearChildrenService: auto assignments go first.
            $this->entityManager->flush();

            foreach ($duplicateVersions as $version) {
                $this->deleteService->removeChildData($version);
                $this->entityManager->remove($version);
            }
            $this->entityManager->flush();

            $deletedHouseholds = [];
            foreach (array_keys($sourceTracings) as $tracing) {
                $sourceVersions = $this->stammdatenRepository->findBy(['tracing' => $tracing]);
                $sourceIds = array_map(static fn (Stammdaten $s): int => $s->getId(), $sourceVersions);
                if ($this->kindRepository->count(['eltern' => $sourceIds]) > 0) {
                    // The household still has children that were not part of the merge.
                    continue;
                }

                foreach ($sourceVersions as $source) {
                    foreach ($this->rechnungRepository->findBy(['stammdaten' => $source]) as $invoice) {
                        $invoice->setStammdaten($targetWorkingCopy);
                    }
                    foreach ($this->paymentRepository->findBy(['stammdaten' => $source]) as $payment) {
                        $payment->setStammdaten($targetWorkingCopy);
                    }
                }
                $this->entityManager->flush();

                foreach ($sourceVersions as $source) {
                    $this->deleteService->removeParentData($source);
                    $this->entityManager->remove($source);
                }
                $deletedHouseholds[] = $tracing;
            }

            $this->entityManager->persist($this->createLog($target, $keepChildren, $duplicateChildren, $deletedHouseholds, $user));
            $this->entityManager->flush();
        });
    }

    /**
     * Gives every target version exactly the kept documents. All versions are updated because
     * WorkflowAbschluss copies the documents of an older version forward on later commits.
     * Documents that are not kept are only unlinked, the files themselves stay in storage.
     *
     * @param Stammdaten[] $targetVersions
     * @param File[]       $keptDocuments
     */
    private function applyDocumentSelection(array $targetVersions, array $keptDocuments): void
    {
        foreach ($targetVersions as $version) {
            foreach ($version->getFile()->toArray() as $file) {
                if (!in_array($file, $keptDocuments, true)) {
                    $version->removeFile($file);
                }
            }
            foreach ($keptDocuments as $file) {
                $version->addFile($file);
            }
        }
    }

    /**
     * @return Stammdaten[] committed versions ordered by startDate ascending
     */
    private function findCommittedVersions(string $tracing): array
    {
        return $this->stammdatenRepository->createQueryBuilder('s')
            ->andWhere('s.tracing = :tracing')->setParameter('tracing', $tracing)
            ->andWhere('s.created_at IS NOT NULL')
            ->addOrderBy('s.startDate', 'ASC')
            ->addOrderBy('s.created_at', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Picks the target version valid at the child's start date, falling back to the earliest one.
     *
     * @param Stammdaten[] $targetVersions ordered by startDate ascending
     */
    private function findTargetVersionFor(Kind $child, array $targetVersions): Stammdaten
    {
        $match = $targetVersions[0];
        $childStart = $child->getStartDate();
        if ($childStart === null) {
            return $targetVersions[count($targetVersions) - 1];
        }

        foreach ($targetVersions as $version) {
            if ($version->getStartDate() !== null && $version->getStartDate() <= $childStart) {
                $match = $version;
            }
        }

        return $match;
    }

    /**
     * @param Kind[]   $keepChildren
     * @param Kind[]   $duplicateChildren
     * @param string[] $deletedHouseholds
     */
    private function createLog(Stammdaten $target, array $keepChildren, array $duplicateChildren, array $deletedHouseholds, User $user): Log
    {
        $describe = static fn (Kind $child): string => sprintf(
            '%s %s (tracing %s)',
            $child->getVorname(),
            $child->getNachname(),
            $child->getTracing()
        );

        return (new Log())
            ->setUser((string) $user->getEmail())
            ->setDate(new \DateTime())
            ->setMessage(sprintf(
                'Kinder zusammengeführt in Haushalt %s. Übernommen: %s. Gelöschte Duplikate: %s. Gelöschte Haushalte: %s. fos_user_id: %d',
                $target->getTracing(),
                implode(', ', array_map($describe, $keepChildren)),
                implode(', ', array_map($describe, $duplicateChildren)) ?: '-',
                implode(', ', $deletedHouseholds) ?: '-',
                $user->getId()
            ));
    }
}
