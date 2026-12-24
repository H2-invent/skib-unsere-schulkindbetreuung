<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\File;
use App\Entity\Kind;
use App\Entity\Kundennummern;
use App\Entity\Log;
use App\Entity\Stammdaten;
use App\Entity\User;
use App\Repository\KindRepository;
use App\Repository\PaymentRepository;
use App\Repository\RechnungRepository;
use App\Repository\StammdatenRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Merges children registered in separate households into one target household.
 * Every version of a moved child is re-attached, so the sibling formula (which counts
 * children by eltern.tracing) applies retroactively.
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
     * @param Kind[]                                    $keepChildren  children that end up in the target household
     * @param list<array{duplicate: Kind, keep: Kind}> $duplicates    children to delete, each with the kept child it duplicates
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
            $targetVersions = $this->stammdatenRepository->findCommittedVersionsByTracing($target->getTracing());
            $targetWorkingCopy = $this->stammdatenRepository->findWorkingCopyStammdatenByStammdaten($target);
            if ($targetVersions === [] || $targetWorkingCopy === null) {
                throw new \RuntimeException('Target household has no committed version or working copy.');
            }
            $allTargetVersions = [...$targetVersions, $targetWorkingCopy];
            $sourceTracings = $this->sourceTracingsOf($target, [...$keepChildren, ...$duplicateChildren]);

            $this->moveChildrenToTarget($keepChildren, $target, $targetVersions, $targetWorkingCopy);
            $this->applyDocumentSelection($allTargetVersions, $keptDocuments);
            $this->adoptMissingAddressNumbers($sourceTracings, $allTargetVersions);
            $this->deleteDuplicates($duplicates);
            $deletedHouseholds = $this->dissolveEmptyHouseholds($sourceTracings, end($targetVersions));

            $this->entityManager->persist($this->createLog($target, $keepChildren, $duplicateChildren, $deletedHouseholds, $user));
            $this->entityManager->flush();
        });
    }

    /**
     * @param Kind[] $children
     *
     * @return string[] tracings of all involved households except the target
     */
    private function sourceTracingsOf(Stammdaten $target, array $children): array
    {
        $tracings = array_map(static fn (Kind $child): string => $child->getEltern()->getTracing(), $children);

        return array_values(array_diff(array_unique($tracings), [$target->getTracing()]));
    }

    /**
     * @param Kind[]       $children
     * @param Stammdaten[] $targetVersions committed versions, ordered by startDate
     */
    private function moveChildrenToTarget(array $children, Stammdaten $target, array $targetVersions, Stammdaten $targetWorkingCopy): void
    {
        foreach ($children as $child) {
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
    }

    /**
     * Not-kept documents are only unlinked; the files stay in storage. All versions are updated
     * because WorkflowAbschluss carries documents forward from an older version.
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
     * Takes over address numbers for organisations the target has none for; existing target numbers win.
     *
     * @param string[]     $sourceTracings
     * @param Stammdaten[] $targetVersions
     */
    private function adoptMissingAddressNumbers(array $sourceTracings, array $targetVersions): void
    {
        $organisationsWithNumber = [];
        foreach ($targetVersions as $version) {
            foreach ($version->getKundennummerns() as $number) {
                $organisationsWithNumber[$number->getOrganisation()->getId()] = true;
            }
        }

        foreach ($sourceTracings as $tracing) {
            foreach ($this->stammdatenRepository->findBy(['tracing' => $tracing]) as $source) {
                foreach ($source->getKundennummerns() as $number) {
                    $organisation = $number->getOrganisation();
                    if (isset($organisationsWithNumber[$organisation->getId()])) {
                        continue;
                    }
                    $organisationsWithNumber[$organisation->getId()] = true;
                    foreach ($targetVersions as $version) {
                        $copy = (new Kundennummern())
                            ->setOrganisation($organisation)
                            ->setStammdaten($version)
                            ->setKundennummer((string) $number->getKundennummer());
                        $version->addKundennummern($copy);
                        $this->entityManager->persist($copy);
                    }
                }
            }
        }
    }

    /**
     * @param list<array{duplicate: Kind, keep: Kind}> $duplicates
     */
    private function deleteDuplicates(array $duplicates): void
    {
        $versionsToDelete = [];
        foreach ($duplicates as ['duplicate' => $duplicate, 'keep' => $keptChild]) {
            foreach ($this->kindRepository->findBy(['tracing' => $duplicate->getTracing()]) as $version) {
                // An invoice without children breaks SepaDetailController, so it moves to the kept child.
                foreach ($version->getRechnungen()->toArray() as $invoice) {
                    $version->removeRechnungen($invoice);
                    $keptChild->addRechnungen($invoice);
                }
                $this->deleteService->removeAutoBlockAssignment($version);
                $versionsToDelete[] = $version;
            }
        }
        // Auto assignments must be gone before the children are removed.
        $this->entityManager->flush();

        foreach ($versionsToDelete as $version) {
            $this->deleteService->removeChildData($version);
            $this->entityManager->remove($version);
        }
        $this->entityManager->flush();
    }

    /**
     * Deletes source households without remaining children; their invoices and payments move to the target.
     *
     * @param string[] $sourceTracings
     *
     * @return string[] tracings of the deleted households
     */
    private function dissolveEmptyHouseholds(array $sourceTracings, Stammdaten $latestTargetVersion): array
    {
        $deleted = [];
        foreach ($sourceTracings as $tracing) {
            $versions = $this->stammdatenRepository->findBy(['tracing' => $tracing]);
            $versionIds = array_map(static fn (Stammdaten $version): int => $version->getId(), $versions);
            if ($this->kindRepository->count(['eltern' => $versionIds]) > 0) {
                continue;
            }

            // SEPA export reads createdAt, so these must point to a committed version.
            foreach ($versions as $version) {
                foreach ($this->rechnungRepository->findBy(['stammdaten' => $version]) as $invoice) {
                    $invoice->setStammdaten($latestTargetVersion);
                }
                foreach ($this->paymentRepository->findBy(['stammdaten' => $version]) as $payment) {
                    $payment->setStammdaten($latestTargetVersion);
                }
            }
            $this->entityManager->flush();

            foreach ($versions as $version) {
                $this->deleteService->removeParentData($version);
                $this->entityManager->remove($version);
            }
            $deleted[] = $tracing;
        }

        return $deleted;
    }

    /**
     * Returns the target version valid at the child's start date (the earliest if none is),
     * or the latest version for children without a start date.
     *
     * @param Stammdaten[] $targetVersions committed versions, ordered by startDate
     */
    private function findTargetVersionFor(Kind $child, array $targetVersions): Stammdaten
    {
        $childStart = $child->getStartDate();
        if ($childStart === null) {
            return end($targetVersions);
        }

        $match = $targetVersions[0];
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
