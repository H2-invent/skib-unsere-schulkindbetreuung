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
        $user = $this->currentUser();
        $this->assertFeatureEnabled($user);

        $children = $this->loadChildren($request->query->all('kind'), $user);
        $households = $this->householdsOf($children);

        return $this->render('child_merge/preview.html.twig', [
            'children' => $children,
            'households' => $households,
            'householdChildren' => $this->currentChildrenPerHousehold($households, $children),
            'documents' => $this->documentsOf($households),
            'organisation' => $user->getOrganisation(),
        ]);
    }

    #[Route('/execute', name: 'child_merge_execute', methods: ['POST'])]
    public function execute(Request $request): Response
    {
        $this->denyAccessUnlessGranted(self::ROLE);
        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }

        $user = $this->currentUser();
        $this->assertFeatureEnabled($user);

        $actions = $request->request->all('action');
        $children = $this->loadChildren(array_keys($actions), $user);
        $households = $this->householdsOf($children);
        $backToPreview = $this->redirectToRoute('child_merge_preview', ['kind' => array_keys($actions)]);

        if (!$request->request->getBoolean('confirm')) {
            return $this->failWith('Bitte bestätigen Sie, dass gelöschte Datensätze nicht wiederhergestellt werden können.', $backToPreview);
        }

        $target = $households[$request->request->getInt('target')]
            ?? throw new BadRequestHttpException('Target household is not part of the selection.');

        [$keep, $duplicates] = $this->parseChildActions($actions, $children);
        if ($keep === []) {
            return $this->failWith('Mindestens ein Kind muss übernommen werden.', $backToPreview);
        }
        foreach ($duplicates as $pair) {
            if (!in_array($pair['keep'], $keep, true)) {
                return $this->failWith('Ein Duplikat muss auf ein Kind verweisen, das übernommen wird.', $backToPreview);
            }
        }

        $keptDocuments = $this->keptDocumentsFrom($request, $households);

        $this->childMergeService->merge($target, $keep, $duplicates, $keptDocuments, $user);
        $this->addFlash('success', $this->translator->trans('Die Kinder wurden erfolgreich zusammengeführt.'));

        return $this->redirectToRoute('child_show', ['id' => $user->getOrganisation()->getId()]);
    }

    private function assertFeatureEnabled(User $user): void
    {
        $stadt = $user->getOrganisation()?->getStadt() ?? $user->getStadt();
        if ($stadt === null || !$stadt->isSettingsFeatureChildMerge()) {
            throw $this->createAccessDeniedException('Feature not enabled');
        }
    }

    /**
     * Loads the selected children and ensures the user may merge them.
     *
     * @param array<int|string> $ids
     *
     * @return Kind[]
     */
    private function loadChildren(array $ids, User $user): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) < 2) {
            throw new BadRequestHttpException('At least two children are required.');
        }

        $children = $this->kindRepository->findBy(['id' => $ids]);
        if (count($children) !== count($ids)) {
            throw $this->createNotFoundException('Child not found.');
        }

        $organisation = $user->getOrganisation();
        // Same scoping as ChildSearchService: users with assigned schools only see those.
        $allowedSchools = count($user->getSchulen()) > 0 ? $user->getSchulen()->toArray() : null;
        $schoolYears = [];
        $tracings = [];
        foreach ($children as $child) {
            if ($organisation === null || $child->getSchule()?->getOrganisation() !== $organisation) {
                throw $this->createAccessDeniedException('Child does not belong to your organisation.');
            }
            if ($allowedSchools !== null && !in_array($child->getSchule(), $allowedSchools, true)) {
                throw $this->createAccessDeniedException('Child does not belong to one of your schools.');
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
     * Turns the posted "keep" / "duplicate:<id>" values into the kept children and the duplicate pairs.
     *
     * @param array<int|string, mixed> $actions
     * @param Kind[]                   $children
     *
     * @return array{0: Kind[], 1: list<array{duplicate: Kind, keep: Kind}>}
     */
    private function parseChildActions(array $actions, array $children): array
    {
        $childrenById = [];
        foreach ($children as $child) {
            $childrenById[$child->getId()] = $child;
        }

        $keep = [];
        $duplicates = [];
        foreach ($childrenById as $id => $child) {
            $action = (string) ($actions[$id] ?? '');
            if ($action === self::ACTION_KEEP) {
                $keep[] = $child;
            } elseif (str_starts_with($action, self::ACTION_DUPLICATE_PREFIX)) {
                $keptId = (int) substr($action, strlen(self::ACTION_DUPLICATE_PREFIX));
                $duplicates[] = [
                    'duplicate' => $child,
                    'keep' => $childrenById[$keptId]
                        ?? throw new BadRequestHttpException('Duplicate references a child outside the selection.'),
                ];
            } else {
                throw new BadRequestHttpException('Unknown action for child ' . $id);
            }
        }

        return [$keep, $duplicates];
    }

    /**
     * @param array<int, Stammdaten> $households
     *
     * @return File[]
     */
    private function keptDocumentsFrom(Request $request, array $households): array
    {
        $documents = $this->documentsOf($households);

        return array_map(
            static fn (int $fileId): File => $documents[$fileId]['file']
                ?? throw new BadRequestHttpException('Document does not belong to the selected households.'),
            array_map('intval', $request->request->all('document'))
        );
    }

    /**
     * Children of one household can point to different versions, so households are
     * deduplicated by tracing; the first version seen represents the household.
     *
     * @param Kind[] $children
     *
     * @return array<int, Stammdaten> keyed by the id of the representing version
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
     * @param array<int, Stammdaten> $households
     * @param Kind[]                 $children   the selected children, used to find the school year
     *
     * @return array<int, Kind[]> keyed by household id
     */
    private function currentChildrenPerHousehold(array $households, array $children): array
    {
        $stichtag = $children[0]->getSchuljahr()?->getBis() ?? new \DateTime();

        return array_map(
            fn (Stammdaten $household): array => $this->kindRepository->findKinderProStammdatenAnStichtag($household, $stichtag),
            $households
        );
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

    private function failWith(string $message, Response $redirect): Response
    {
        $this->addFlash('danger', $this->translator->trans($message));

        return $redirect;
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
