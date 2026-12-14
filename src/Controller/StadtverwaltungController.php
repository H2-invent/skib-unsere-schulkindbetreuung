<?php

namespace App\Controller;

use App\Entity\Stadt;
use App\Entity\Tags;
use App\Form\Type\FormelType;
use App\Form\Type\StadtType;
use App\Repository\KindRepository;
use App\Service\WeightScoreService;
use JsonException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ExpressionLanguage\SyntaxError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

class StadtverwaltungController extends AbstractController
{
    public function __construct(private \Doctrine\Persistence\ManagerRegistry $managerRegistry)
    {
    }
    /**
     * @Route("/admin/index", name="admin_index",methods={"GET"})
     */
    public function index()
    {
        return $this->render('administrator/index.html.twig', [
            'controller_name' => 'AdministratorController',
        ]);
    }

    /**
     * @Route("/admin/stadtverwaltung", name="admin_stadt", methods={"GET"})
     */
    public function stadtverwaltung()
    {
        $city = $this->managerRegistry->getRepository(Stadt::class)->findBy(array('deleted' => false));

        return $this->render('administrator/stadt.html.twig', [
            'city' => $city
        ]);
    }

    /**
     * @Route("/admin/stadtverwaltung/neu", name="admin_stadt_neu",methods={"GET","POST"} )
     */
    public function newStadt(Request $request, TranslatorInterface $translator, ValidatorInterface $validator, KindRepository $kindRepository)
    {
        $city = new Stadt();

        if($city->getGehaltsklassen() === null || $city->getGehaltsklassen() === null || sizeof($city->getGehaltsklassen()) != $city->getPreiskategorien()){
            $city->setGehaltsklassen(array_fill(0,$city->getPreiskategorien(), ''));
        }
        $form = $this->createForm(StadtType::class, $city);
        $this->removeGebuehrenbescheidSettingsForUnauthorizedUsers($form);

        $form->handleRequest($request);
        $errors = array();
        $em = $this->managerRegistry->getManager();
        if ($form->isSubmitted() && $form->isValid()) {
            $city = $form->getData();
            $city->setCreatedAt(new \DateTime());
            $errors = $validator->validate($city);
            if (count($errors) == 0) {
                $em->persist($city);
                $em->flush();
                return $this->redirectToRoute('admin_stadt');
            }

        }
        $title = $translator->trans('Stadt anlegen');

        $kind = $kindRepository->findSampleKind();
        $em->initializeObject($kind);

        return $this->render('administrator/stadtForm.html.twig',
            [
                'title' => $title, 'stadt' => $city, 'form' => $form->createView(),
                'errors' => $errors, 'kind' => $kind, 'eltern' => $kind?->getEltern(),
                'schule' => $kind?->getSchule(), 'organisation' => $kind?->getSchule()?->getOrganisation(),
                'tagsWithCounts' => $city->getId() ? $this->getFerienTagsWithCounts($city) : [],
            ]
        );
    }

    /**
     * @Route("/city_edit/stadtverwaltung/edit", name="admin_stadt_edit",methods={"GET","POST"} )
     */
    public function editStadt(Request $request, TranslatorInterface $translator, ValidatorInterface $validator, KindRepository $kindRepository)
    {
        $city = $this->managerRegistry->getRepository(Stadt::class)->find($request->get('id'));

        if($city->getGehaltsklassen() === null || $city->getGehaltsklassen() === null || sizeof($city->getGehaltsklassen()) != $city->getPreiskategorien()){
            $city->setGehaltsklassen(array_fill(0,$city->getPreiskategorien(), ''));
        }

        $form = $this->createForm(StadtType::class, $city);
        $this->removeGebuehrenbescheidSettingsForUnauthorizedUsers($form);

        if (!$this->getUser()->hasRole('ROLE_ADMIN')){
           $form->remove('schulkindBetreung');
           $form->remove('ferienprogramm');
            $form->remove('active');
            $form->remove('settingEncryptEmailAttachment');
            $form->remove('settingsFeatureLateRegistrationFinishMail');
            $form->remove('settingsFeatureLiveScoring');
            $form->remove('settingsFeatureChildMerge');
            $form->remove('settingsFeatureInfomaExport');
            $form->remove('settingsFeatureFinanzplusExport');
            $form->remove('slug');
       }

        $form->handleRequest($request);
        $errors = array();
        $em = $this->managerRegistry->getManager();
        if ($form->isSubmitted() && $form->isValid()) {
            $city = $form->getData();
            $errors = $validator->validate($city);
            if (count($errors) == 0) {
                $em->persist($city);

                //wichtig vor dem Flush
                $city->mergeNewTranslations();
                $em->flush();
                return $this->redirectToRoute('admin_stadt_edit', array('id' => $city->getId(), 'snack' => 'Erfolgreich gespeichert'));
            }

        }

        $title = $translator->trans('Stadt bearbeiten');
        $kind = $kindRepository->findSampleKind();
        $em->initializeObject($kind);

        return $this->render('administrator/stadtForm.html.twig',
            [
                'title' => $title, 'stadt' => $city, 'form' => $form->createView(),
                'errors' => $errors, 'kind' => $kind, 'eltern' => $kind?->getEltern(),
                'schule' => $kind?->getSchule(), 'organisation' => $kind?->getSchule()?->getOrganisation(),
                'tagsWithCounts' => $this->getFerienTagsWithCounts($city),
            ]
        );
    }

    /**
     * @Route("/city_edit/stadtverwaltung/ferien-tags/create", name="admin_stadt_ferien_tag_create", methods={"POST"})
     */
    public function createFerienTag(Request $request, TranslatorInterface $translator): JsonResponse|\Symfony\Component\HttpFoundation\RedirectResponse
    {
        $city = $this->getEditableCity($request);
        $name = trim((string) $request->request->get('tag_name'));

        if (!$this->isCsrfTokenValid('ferien_tag_create_' . $city->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        if ($name !== '') {
            $tag = new Tags();
            $tag->setName($name);
            $em = $this->managerRegistry->getManager();
            $em->persist($tag);
            $em->flush();
        }

        return $this->redirectToRoute('admin_stadt_edit', [
            'id' => $city->getId(),
            'snack' => $name === '' ? $translator->trans('Bitte geben Sie einen Namen ein') : $translator->trans('Tag erfolgreich angelegt'),
        ]);
    }

    /**
     * @Route("/city_edit/stadtverwaltung/ferien-tags/update", name="admin_stadt_ferien_tag_update", methods={"POST"})
     */
    public function updateFerienTag(Request $request, TranslatorInterface $translator): JsonResponse|\Symfony\Component\HttpFoundation\RedirectResponse
    {
        $city = $this->getEditableCity($request);
        $tag = $this->managerRegistry->getRepository(Tags::class)->find($request->request->get('tag_id'));
        $name = trim((string) $request->request->get('tag_name'));

        if (!$tag || !$this->isCsrfTokenValid('ferien_tag_update_' . $tag->getId(), (string) $request->request->get('_token'))) {
            throw $this->createNotFoundException('Tag not found');
        }

        if ($name !== '') {
            $tag->setName($name);
            $this->managerRegistry->getManager()->flush();
        }

        return $this->redirectToRoute('admin_stadt_edit', [
            'id' => $city->getId(),
            'snack' => $name === '' ? $translator->trans('Bitte geben Sie einen Namen ein') : $translator->trans('Tag erfolgreich gespeichert'),
        ]);
    }

    /**
     * @Route("/city_edit/stadtverwaltung/ferien-tags/delete", name="admin_stadt_ferien_tag_delete", methods={"POST"})
     */
    public function deleteFerienTag(Request $request, TranslatorInterface $translator): JsonResponse|\Symfony\Component\HttpFoundation\RedirectResponse
    {
        $city = $this->getEditableCity($request);
        $tag = $this->managerRegistry->getRepository(Tags::class)->find($request->request->get('tag_id'));

        if (!$tag || !$this->isCsrfTokenValid('ferien_tag_delete_' . $tag->getId(), (string) $request->request->get('_token'))) {
            throw $this->createNotFoundException('Tag not found');
        }

        $em = $this->managerRegistry->getManager();
        foreach ($tag->getFeriens() as $ferienblock) {
            $ferienblock->removeKategorie($tag);
        }
        $em->remove($tag);
        $em->flush();

        return $this->redirectToRoute('admin_stadt_edit', [
            'id' => $city->getId(),
            'snack' => $translator->trans('Tag erfolgreich gelöscht'),
        ]);
    }

    private function getEditableCity(Request $request): Stadt
    {
        $city = $this->managerRegistry->getRepository(Stadt::class)->find($request->request->get('id'));
        if (!$city || (!$this->getUser()->hasRole('ROLE_ADMIN') && $city !== $this->getUser()->getStadt())) {
            throw $this->createAccessDeniedException('Wrong City');
        }

        return $city;
    }

    /**
     * Uses isGranted() rather than User::hasRole() on purpose: hasRole() ignores role_hierarchy, so it could
     * strip fields that the hierarchy-aware is_granted() in stadtForm.html.twig still tries to render.
     */
    private function removeGebuehrenbescheidSettingsForUnauthorizedUsers(FormInterface $form): void
    {
        if ($this->isGranted('ROLE_CITY_FEE_NOTICE_EDITOR')) {
            return;
        }

        foreach (['settingsSkibSendGebuehrenbescheid', 'settingsFerienSendGebuehrenbescheid'] as $field) {
            if ($form->has($field)) {
                $form->remove($field);
            }
        }

        if (!$form->has('translations')) {
            return;
        }

        foreach ($form->get('translations') as $translationForm) {
            foreach (['pdftemplateGebuehrenbescheid', 'pdftemplateGebuehrenbescheidFerien'] as $field) {
                if ($translationForm->has($field)) {
                    $translationForm->remove($field);
                }
            }
        }
    }

    private function getFerienTagsWithCounts(Stadt $city): array
    {
        return $this->managerRegistry->getRepository(Tags::class)->createQueryBuilder('t')
            ->select('t AS tag, COUNT(DISTINCT f.id) AS programCount')
            ->leftJoin('t.feriens', 'f', 'WITH', 'f.stadt = :city')
            ->setParameter('city', $city)
            ->groupBy('t.id')
            ->orderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @Route("/admin/stadtverwaltung/delete", name="admin_stadt_delete", methods={"GET"})
     */
    public function deleteStadt(Request $request)
    {
        $city = $this->managerRegistry->getRepository(Stadt::class)->find($request->get('id'));
        $city->setDeleted(true);
        $em = $this->managerRegistry->getManager();
        $em->persist($city);
        $em->flush();
        return $this->redirectToRoute('admin_stadt');
    }

    /**
     * @Route("/admin/berechner", name="admin_berechner",methods={"GET","POST"})
     */
    public function berechnerEdit(Request $request)
    {
        $city = $this->managerRegistry->getRepository(Stadt::class)->find($request->get('id'));
        $form = $this->createForm(FormelType::class, $city);
        $form->handleRequest($request);
        $error = array();
        if ($form->isSubmitted() && $form->isValid()) {
            $city = $form->getData();

            $em = $this->managerRegistry->getManager();
            $em->persist($city);
            $em->flush();
            return $this->redirectToRoute('admin_berechner', array('id' => $city->getId()));
        }


        return $this->render('administrator/neu.html.twig', [
            'form' =>$form->createView(),
            'title'=>'Berechnungsformel',
            'errors'=>$error
        ]);
    }

    /**
     * @Route("/admin/formula-test", name="admin_formula_test", methods={"POST"})
     */
    public function formulaTest(
        Request $request,
        WeightScoreService $weightScoreService,
        KindRepository $kindRepository
    ): JsonResponse
    {
        try {
            $json = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $formula = $json['formula'] ?? throw new JsonException();
        } catch (JsonException $e) {
            return new JsonResponse([], 400);
        }

        $kind = $kindRepository->findSampleKind();
        if ($kind === null) {
            return new JsonResponse([], 500);
        }

        try {
            $weight = $weightScoreService->calculateSingleWithFormula($kind, $kind->getSchule()->getOrganisation(), $formula);
        } catch (Throwable) {
            return new JsonResponse([], 400);
        }

        return new JsonResponse(['weight' => $weight]);
    }
}
