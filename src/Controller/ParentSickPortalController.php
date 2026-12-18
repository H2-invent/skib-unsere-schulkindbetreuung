<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\ChildSickReport;
use App\Entity\ParentSickPortalAccess;
use App\Entity\Stadt;
use App\Entity\Stammdaten;
use App\Entity\User;
use App\Form\Type\ParentSickAccessRequestType;
use App\Repository\ChildSickReportRepository;
use App\Repository\KindRepository;
use App\Repository\ParentSickPortalAccessRepository;
use App\Service\ParentSickPortalService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ParentSickPortalController extends AbstractController
{
    private const SESSION_KEY_STADT_SLUG = 'parent_sick_stadt_slug';

    public function __construct(
        private ParentSickPortalService $portalService,
        private ParentSickPortalAccessRepository $accessRepository,
        private KindRepository $kindRepository,
        private ChildSickReportRepository $sickReportRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/{stadtSlug}/eltern/krankmeldung', name: 'parent_sick_request', methods: ['GET', 'POST'])]
    public function requestLink(Request $request, string $stadtSlug): Response
    {
        $stadt = $this->entityManager->getRepository(Stadt::class)->findOneBy(['slug' => $stadtSlug]);

        if (!$stadt instanceof Stadt) {
            throw $this->createNotFoundException('Stadt nicht gefunden.');
        }
        if (!$stadt->isParentSickReportsEnabled()) {
            throw $this->createNotFoundException('Krankmeldungen sind für diese Stadt nicht aktiviert.');
        }
        $request->getSession()->set(self::SESSION_KEY_STADT_SLUG, $stadt->getSlug());

        $form = $this->createForm(ParentSickAccessRequestType::class, new ParentSickPortalAccess(), [
            'schuljahre' => $stadt->getActives()->toArray(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var ParentSickPortalAccess $access */
            $access = $form->getData();
            $this->portalService->createAndSendAccessLink($access, $stadt);
            $this->addFlash('success', 'Der Link wurde per E-Mail verschickt.');

            return $this->redirectToRoute('parent_sick_request', ['stadtSlug' => $stadt->getSlug()]);
        }

        return $this->render('parent_sick/request.html.twig', [
            'form' => $form->createView(),
            'stadt' => $stadt,
        ]);
    }

    #[Route('/eltern/krankmeldung/start/{token}', name: 'parent_sick_start', methods: ['GET'])]
    public function start(Request $request, string $token): Response
    {
        $access = $this->accessRepository->findByStringToken($token);
        if (!$access instanceof ParentSickPortalAccess) {
            throw $this->createNotFoundException('Der Zugangscode ist ungültig.');
        }

        if (!$access->getStadt()?->isParentSickReportsEnabled()) {
            throw $this->createNotFoundException('Krankmeldungen sind für diese Stadt nicht aktiviert.');
        }

        if (!$this->portalService->isLinkValid($access, $request)) {
            throw $this->createAccessDeniedException('Der Link ist ungültig oder abgelaufen.');
        }

        $session = $request->getSession();
        $session->set(ParentSickPortalService::SESSION_KEY_ACCESS, $access->getId());

        $access->markUsed();
        $this->entityManager->persist($access);
        $this->entityManager->flush();

        return $this->redirectToRoute('parent_sick_dashboard');
    }

    #[Route('/eltern/krankmeldung/dashboard', name: 'parent_sick_dashboard', methods: ['GET'])]
    public function dashboard(Request $request): Response
    {
        $access = $this->getAccessFromSession($request);
        if (!$access instanceof ParentSickPortalAccess) {
            $stadtSlug = $request->getSession()->get(self::SESSION_KEY_STADT_SLUG);

            return $this->redirectToRoute('parent_sick_request', ['stadtSlug' => $stadtSlug]);
        }

        $childHistory = $this->kindRepository->findChildHistoryForParentAndSchoolyear($access->getEmail(), $access->getSchuljahr());
        $registrations = [];
        foreach ($childHistory as $historyEntry) {
            $parent = $historyEntry->getEltern();
            $registrationKey = $parent?->getTracing() ?? ('registration_' . $historyEntry->getId());

            if (!isset($registrations[$registrationKey])) {
                $registrations[$registrationKey] = [
                    'parent' => $parent,
                    'children' => [],
                    'parentHistory' => [],
                ];
            }

            $registrations[$registrationKey]['children'][$historyEntry->getTracing()][] = $historyEntry;
        }

        foreach ($registrations as $registrationKey => $registrationData) {
            $parent = $registrationData['parent'];
            if ($parent) {
                $registrations[$registrationKey]['parentHistory'] = $this->entityManager
                    ->getRepository(Stammdaten::class)
                    ->findHistoryStammdaten($parent);
            }
        }

        $allReports = [];
        $sickDaysPerChild = [];
        foreach ($registrations as $registrationData) {
            foreach ($registrationData['children'] as $entries) {
                $latest = end($entries);
                if ($latest) {
                    $allReports[$latest->getId()] = $this->sickReportRepository->findAllForChildTracing($latest->getTracing());
                    $sickDaysPerChild[$latest->getId()] = $this->sickReportRepository->countSickDaysForChildTracing($latest->getTracing());
                }
            }
        }

        return $this->render('parent_sick/dashboard.html.twig', [
            'access' => $access,
            'registrations' => $registrations,
            'allReports' => $allReports,
            'sickDaysPerChild' => $sickDaysPerChild,
        ]);
    }

    #[Route('/eltern/krankmeldung/{kind}/save', name: 'parent_sick_save', methods: ['POST'])]
    public function saveReport(Request $request, int $kind): Response
    {
        $access = $this->getAccessFromSession($request);
        if (!$access instanceof ParentSickPortalAccess) {
            $stadtSlug = $request->getSession()->get(self::SESSION_KEY_STADT_SLUG);

            return $this->redirectToRoute('parent_sick_request', ['stadtSlug' => $stadtSlug]);
        }

        $childHistory = $this->kindRepository->findChildHistoryForParentAndSchoolyear($access->getEmail(), $access->getSchuljahr());
        $allowedChildIds = array_map(static fn($child) => $child->getId(), $childHistory);
        if (!in_array($kind, $allowedChildIds, true)) {
            throw $this->createAccessDeniedException('Kind nicht im Zugriff enthalten.');
        }

        $kindEntity = $this->kindRepository->find($kind);
        if (!$kindEntity) {
            throw $this->createNotFoundException('Kind nicht gefunden.');
        }

        $von = new \DateTime((string)$request->request->get('von', 'today'));
        $bis = new \DateTime((string)$request->request->get('bis', $von->format('Y-m-d')));
        if ($bis < $von) {
            $bis = clone $von;
        }

        $report = (new ChildSickReport())
            ->setAccess($access)
            ->setKind($kindEntity)
            ->setVon($von)
            ->setBis($bis)
            ->setBemerkung($request->request->get('bemerkung'));

        $this->entityManager->persist($report);
        $this->entityManager->flush();

        $this->addFlash('success', 'Krankmeldung wurde gespeichert.');

        return $this->redirectToRoute('parent_sick_dashboard');
    }

    #[Route('/eltern/krankmeldung/logout', name: 'parent_sick_logout', methods: ['GET'])]
    public function logout(Request $request): Response
    {
        $request->getSession()->remove(ParentSickPortalService::SESSION_KEY_ACCESS);
        $this->addFlash('success', 'Zugriff wurde beendet.');
        $stadtSlug = $request->getSession()->get(self::SESSION_KEY_STADT_SLUG);

        return $this->redirectToRoute('parent_sick_request', ['stadtSlug' => $stadtSlug]);
    }

    #[Route('/org_child/krankmeldungen/heute', name: 'org_child_sick_today', methods: ['GET'])]
    public function todayForOrg(): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $organisation = $user->getOrganisation();

        if (!$organisation->getStadt()?->isParentSickReportsEnabled()) {
            throw $this->createNotFoundException('Krankmeldungen sind für diese Stadt nicht aktiviert.');
        }

        $reports = $this->sickReportRepository->findForTodayByOrganisation($organisation);
        $allReports = $this->sickReportRepository->findAllByOrganisation($organisation);

        return $this->render('parent_sick/today_for_org.html.twig', [
            'reports' => $reports,
            'allReports' => $allReports,
            'parentSickRequestUrl' => $this->generateUrl('parent_sick_request', ['stadtSlug' => $organisation->getStadt()?->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
    }

    private function getAccessFromSession(Request $request): ?ParentSickPortalAccess
    {
        $id = $request->getSession()->get(ParentSickPortalService::SESSION_KEY_ACCESS);
        if (!$id) {
            return null;
        }

        return $this->accessRepository->find((int)$id);
    }
}
