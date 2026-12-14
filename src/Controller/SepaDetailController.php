<?php

namespace App\Controller;

use App\Entity\Rechnung;
use App\Entity\Sepa;
use App\Repository\RechnungRepository;
use App\Repository\SepaRepository;
use App\Service\Export\FinanzplusExportService;
use App\Service\Export\InfomaExportService;
use App\Service\PrintRechnungService;
use App\Service\SepaCreateService;
use App\Service\SepaExcel;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;

final class SepaDetailController extends AbstractController
{
    public function __construct(
        private readonly SepaRepository $sepaRepository,
        private readonly RechnungRepository $rechnungRepository,
    )
    {
    }

    #[Route('/org_accounting/sepa/detail', name: 'accounting_sepa_detail')]
    public function index(Request $request, SepaCreateService $sepaCreateService): Response
    {
        set_time_limit(600);
        $sepa = $this->findSepaForCurrentOrganisation($request->query->getInt('id'));
        $simulationDate = (clone $sepa->getVon())->modify('first day of next month');

        return $this->render('sepa_detail/detail.html.twig', [
            'sepa' => $sepa,
            'diffs' => $sepaCreateService->diffToThisMonth($sepa, $simulationDate),
            'simDate' => $simulationDate,
        ]);
    }

    #[Route('/org_accounting/print/detail', name: 'accounting_sepa_print')]
    public function print(Request $request, PrintRechnungService $printRechnungService): mixed
    {
        $invoice = $this->findInvoiceForCurrentOrganisation($request->query->getInt('id'));
        $fileName = $invoice->getRechnungsnummer() ?: 'Rechnung-'.$invoice->getId();

        return $printRechnungService->printRechnung(
            $fileName,
            $invoice->getSepa()->getOrganisation(),
            $invoice,
            'D',
        );
    }

    #[Route('/org_accounting/print/sepaXML', name: 'accounting_sepa_printXML')]
    public function printXml(Request $request): Response
    {
        $sepa = $this->findSepaForCurrentOrganisation($request->query->getInt('id'));
        $response = new Response($sepa->getSepaXML());
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            'SEPA-'.$sepa->getCreatedAt()->format('dmY_H_i_s').'.xml',
        ));

        return $response;
    }

    #[Route('/org_accounting/print/excel', name: 'accounting_sepa_printExcel')]
    public function printExcel(Request $request, SepaExcel $sepaExcel): Response
    {
        $sepa = $this->findSepaForCurrentOrganisation($request->query->getInt('sepa_id'));

        return $this->file(
            $sepaExcel->generateExcel($sepa),
            'SEPA_ID'.$sepa->getId().'.xlsx',
            ResponseHeaderBag::DISPOSITION_INLINE,
        );
    }

    #[Route('/org_accounting/print/infoma', name: 'accounting_sepa_print_infoma', methods: ['POST'])]
    public function printInfoma(Request $request, InfomaExportService $exportService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ORG_INFOMA_EXPORT');
        $sepa = $this->findSepaForCurrentOrganisation($request->request->getInt('sepa_id'));
        if (!$this->isCsrfTokenValid('infoma-export-'.$sepa->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
        }

        $externalSystemId = trim((string) $request->request->get('external_id'));
        $sachkonto = trim((string) $request->request->get('sachkonto'));
        $kostenstelle = trim((string) $request->request->get('kostenstelle'));
        $kostentraeger = trim((string) $request->request->get('kostentraeger'));
        foreach ([$sachkonto, $kostenstelle, $kostentraeger] as $value) {
            if (!is_numeric($value)) {
                throw new BadRequestHttpException('Bitte geben Sie gültige Konten an.');
            }
        }

        try {
            $csv = $exportService->generate(
                $sepa,
                $externalSystemId,
                $sachkonto,
                $kostenstelle,
                $kostentraeger,
            );
        } catch (\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        $response = new Response($csv, Response::HTTP_OK, ['Content-Type' => 'text/csv; charset=UTF-8']);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            'INFOMA_SEPA_ID'.$sepa->getId().'.txt',
        ));

        return $response;
    }

    #[Route('/org_accounting/print/finanzplus', name: 'accounting_sepa_print_finanzplus', methods: ['POST'])]
    public function printFinanzplus(Request $request, FinanzplusExportService $exportService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ORG_FINANZPLUS_EXPORT');
        $sepa = $this->findSepaForCurrentOrganisation($request->request->getInt('sepa_id'));
        if (!$this->isCsrfTokenValid('finanzplus-export-'.$sepa->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
        }

        $externalSystemId = trim((string) $request->request->get('external_id'));
        $sachkonto = trim((string) $request->request->get('sachkonto'));
        $kostenstelle = trim((string) $request->request->get('kostenstelle'));
        $kostentraeger = trim((string) $request->request->get('kostentraeger'));
        foreach ([$sachkonto, $kostenstelle, $kostentraeger] as $value) {
            if (!is_numeric($value)) {
                throw new BadRequestHttpException('Bitte geben Sie gültige Konten an.');
            }
        }

        $excelFile = $exportService->generate(
            $sepa,
//                $externalSystemId,
//                $sachkonto,
//                $kostenstelle,
//                $kostentraeger,
        );

        return $this->file($excelFile, "FINANZPLUS_SEPA_ID_{$sepa->getId()}.xlsx");
    }

    private function findSepaForCurrentOrganisation(int $id): Sepa
    {
        $sepa = $this->sepaRepository->find($id);
        if (!$sepa || $sepa->getOrganisation() !== $this->getUser()?->getOrganisation()) {
            throw $this->createNotFoundException();
        }

        return $sepa;
    }

    private function findInvoiceForCurrentOrganisation(int $id): Rechnung
    {
        $invoice = $this->rechnungRepository->find($id);
        if (!$invoice || $invoice->getSepa()?->getOrganisation() !== $this->getUser()?->getOrganisation()) {
            throw $this->createNotFoundException();
        }

        return $invoice;
    }
}
