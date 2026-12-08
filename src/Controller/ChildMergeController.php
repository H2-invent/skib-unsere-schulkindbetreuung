<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\File;
use App\Entity\Kind;
use App\Entity\Stammdaten;
use App\Entity\User;
use App\Repository\KindRepository;
use App\Repository\StammdatenRepository;
use App\Service\ChildMergeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/org_child/merge')]
final class ChildMergeController extends AbstractController
{
    private const ROLE = 'ROLE_ORG_CHILD_MERGE';
    private const CSRF_ID = 'child_merge';
    private const ACTION_KEEP = 'keep';
    private const ACTION_DUPLICATE_PREFIX = 'duplicate:';

    public function __construct(
        private readonly KindRepository $kindRepository,
        private readonly StammdatenRepository $stammdatenRepository,
        private readonly ChildMergeService $childMergeService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('/preview', name: 'child_merge_preview', methods: ['GET'])]
    public function preview(Request $request): Response
    {
        $this->denyAccessUnlessGranted(self::ROLE);
        $children = $this->loadChildren($request->query->all('kind'));
        $households = $this->householdsOf($children);

        return $this->render('child_merge/preview.html.twig', [
            'children' => $children,
            'households' => $households,
            'documents' => $this->documentsOf($households),
            'organisation' => $this->getOrganisationUser()->getOrganisation(),
        ]);
    }

    #[Route('/execute', name: 'child_merge_execute', methods: ['POST'])]
    public function execute(Request $request): Response
    {
        $this->denyAccessUnlessGranted(self::ROLE);
        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }

        /** @var array<int|string, string> $actions */
        $actions = $request->request->all('action');
        $children = $this->loadChildren(array_keys($actions));
        $households = $this->householdsOf($children);
        $organisation = $this->getOrganisationUser()->getOrganisation();
        $backToPreview = $this->redirectToRoute('child_merge_preview', ['kind' => array_keys($actions)]);

        if (!$request->request->getBoolean('confirm')) {
            $this->addFlash('danger', $this->translator->trans('Bitte bestätigen Sie, dass gelöschte Datensätze nicht wiederhergestellt werden können.'));

            return $backToPreview;
        }

        $target = $households[(int) $request->request->get('target')] ?? null;
        if ($target === null) {
            throw new BadRequestHttpException('Target household is not part of the selection.');
        }

        $childrenById = [];
        foreach ($children as $child) {
            $childrenById[$child->getId()] = $child;
        }

        $keep = [];
        $duplicateOf = [];
        foreach ($childrenById as $id => $child) {
            $action = (string) ($actions[$id] ?? '');
            if ($action === self::ACTION_KEEP) {
                $keep[] = $child;
            } elseif (str_starts_with($action, self::ACTION_DUPLICATE_PREFIX)) {
                $originalId = (int) substr($action, strlen(self::ACTION_DUPLICATE_PREFIX));
                $duplicateOf[$id] = $childrenById[$originalId]
                    ?? throw new BadRequestHttpException('Duplicate references a child outside the selection.');
            } else {
                throw new BadRequestHttpException('Unknown action for child ' . $id);
            }
        }

        $duplicates = [];
        foreach ($duplicateOf as $id => $original) {
            if (!in_array($original, $keep, true)) {
                $this->addFlash('danger', $this->translator->trans('Ein Duplikat muss auf ein Kind verweisen, das übernommen wird.'));

                return $backToPreview;
            }
            $duplicates[] = ['duplicate' => $childrenById[$id], 'keep' => $original];
        }

        if ($keep === []) {
            $this->addFlash('danger', $this->translator->trans('Mindestens ein Kind muss übernommen werden.'));

            return $backToPreview;
        }

        $documents = $this->documentsOf($households);
        $keptDocuments = [];
        foreach (array_map('intval', $request->request->all('document')) as $fileId) {
            $keptDocuments[] = $documents[$fileId]['file']
                ?? throw new BadRequestHttpException('Document does not belong to the selected households.');
        }

        $this->childMergeService->merge($target, $keep, $duplicates, $keptDocuments, $this->getOrganisationUser());
        $this->addFlash('success', $this->translator->trans('Die Kinder wurden erfolgreich zusammengeführt.'));

        return $this->redirectToRoute('child_show', ['id' => $organisation->getId()]);
    }

    /**
     * Loads the selected children and ensures they may be merged by the current user.
     *
     * @param array<int|string> $ids
     *
     * @return Kind[]
     */
    private function loadChildren(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) < 2) {
            throw new BadRequestHttpException('At least two children are required.');
        }

        $children = $this->kindRepository->findBy(['id' => $ids]);
        if (count($children) !== count($ids)) {
            throw $this->createNotFoundException('Child not found.');
        }

        $organisation = $this->getOrganisationUser()->getOrganisation();
        $schoolYears = [];
        $tracings = [];
        foreach ($children as $child) {
            if ($organisation === null || $child->getSchule()?->getOrganisation() !== $organisation) {
                throw $this->createAccessDeniedException('Child does not belong to your organisation.');
            }
            if ($child->getEltern()?->getCreatedAt() === null) {
                throw new BadRequestHttpException('Only committed registrations can be merged.');
            }
            $schoolYears[$child->getSchuljahr()?->getId()] = true;
            $tracings[$child->getTracing()] = true;
        }

        if (count($schoolYears) !== 1) {
            throw new BadRequestHttpException('All children must belong to the same school year.');
        }
        if (count($tracings) !== count($children)) {
            throw new BadRequestHttpException('The same child was selected twice.');
        }

        return $children;
    }

    /**
     * @param Kind[] $children
     *
     * @return array<int, Stammdaten> households keyed by the id of the displayed version
     */
    private function householdsOf(array $children): array
    {
        $byTracing = [];
        foreach ($children as $child) {
            $byTracing[$child->getEltern()->getTracing()] ??= $child->getEltern();
        }

        $households = [];
        foreach ($byTracing as $household) {
            $households[$household->getId()] = $household;
        }

        return $households;
    }

    /**
     * Collects the uploaded documents of all versions of the given households.
     *
     * @param array<int, Stammdaten> $households
     *
     * @return array<int, array{file: File, household: Stammdaten}> keyed by file id
     */
    private function documentsOf(array $households): array
    {
        $documents = [];
        foreach ($households as $household) {
            foreach ($this->stammdatenRepository->findBy(['tracing' => $household->getTracing()]) as $version) {
                foreach ($version->getFile() as $file) {
                    $documents[$file->getId()] ??= ['file' => $file, 'household' => $household];
                }
            }
        }

        return $documents;
    }

    private function getOrganisationUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
