<?php
declare(strict_types=1);

namespace App\Service\Export;

use App\Entity\Rechnung;
use App\Entity\Sepa;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use SplFileInfo;

class FinanzplusExportService
{
    public function generate(Sepa $sepa): SplFileInfo
    {
        [$spreadsheet, $worksheet] = $this->createSheets();
        $this->fillSheets($sepa, $worksheet);
        $file = $this->writeSheets($spreadsheet);

        return new SplFileInfo($file);
    }

    private function createSheets(): array
    {
        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();

        return [$spreadsheet, $worksheet];
    }

    private function fillSheets(Sepa $sepa, Worksheet $worksheet): void
    {
        $counter = 1;
        foreach ($sepa->getRechnungen() as $rechnung) {
            if ($rechnung->getStammdaten() === null || $rechnung->getStammdaten()->getSepaInfo() !== true) {
                continue;
            }
            if (!$this->isPositiveAmount($rechnung->getSumme())) {
                continue;
            }

            $line = $this->getLine($sepa, $rechnung, '', '', '', ''); //FIXME
            if ($counter === 1) {
                $this->writeLine($worksheet, $line, $counter, true);
                $counter++;
            }
            $this->writeLine($worksheet, $line, $counter);
            $counter++;
        }
    }

    private function writeSheets(Spreadsheet $spreadsheet): string
    {
        $writer = new Xlsx($spreadsheet);
        $prefix = 'finanzplus_export';
        $tempFile = tempnam(sys_get_temp_dir(), $prefix);
        if ($tempFile === false) {
            throw new RuntimeException('Could not create temporary file');
        }
        $writer->save($tempFile);

        return $tempFile;
    }


    private function getLine(Sepa $sepa, Rechnung $rechnung, string $konto, string $kostenart, string $kostenstelle, string $kostentraeger): array
    {
        $stammdaten = $rechnung->getStammdaten();
        [$street, $houseNr] = $this->tryExctractStreetAndHouseNr($stammdaten->getStrasse());

        return [
            'ADRESSNUMMER'     => $stammdaten->getKundennummerForOrg($sepa->getOrganisation()->getId())->getKundennummer(),
            'AKTENZEICHEN'     => "KITA{$rechnung->getId()}",
            'BETRAG'           => $this->amount($rechnung->getSumme()),
            'ART'              => '',
            'BLZ'              => '',
            'FAELLIGKEIT'      => $sepa->getEinzugsDatum()?->format('n/j/Y'),
            'FREMDKENNZEICHEN' => $sepa->getId(),
            'GEGENKONTO'       => '',
            'HAUSNR'           => $houseNr ?? $stammdaten->getStrasse(),
            'JAHR'             => $rechnung->getCreatedAt()?->format('Y'),
            'JAHRAO'           => $rechnung->getCreatedAt()?->format('Y'),
            'KONTO'            => $konto,
            'KONTONR'          => '',
            'KLRBETRAG'        => '',
            'KOSTENART'        => $kostenart, //TODO vllt feste kostenart?
            'KOSTENSTELLE'     => $kostenstelle,
            'KOSTENTRAEGER'    => $kostentraeger,
            'KT1'              => '', //TODO EB/VB aufklären
            'KT2'              => "{$stammdaten->getVorname()} {$stammdaten->getName()}",
            'LANDESKZ'         => '',
            'MANDANT'          => '', //TODO was das
            'MASSNAHME'        => '',
            'MWSTBETRAG'       => $this->getVatFromAmount($rechnung->getSumme()),
            'MWSTSATZ'         => 19,
            'NACHNAME'         => $stammdaten->getName(),
            'ORT'              => $stammdaten->getStadt(),
            'PERIODEENDE'      => '',
            'PERIODESTART'     => '',
            'PLZ'              => $stammdaten->getPlz(),
            'PRODUKT'          => '', //TODO was hier
            'RECHNUNGSDATUM'   => $rechnung->getCreatedAt()?->format('n/j/Y'),
            'SOLL_HABEN'       => '',
            'STRASSE'          => $street ?? $stammdaten->getStrasse(),
            'UNTERKONTO'       => '',
            'VORNAME'          => $stammdaten->getVorname(),
            'BIC'              => $stammdaten->getBic(),
            'IBAN'             => $stammdaten->getIban(),
            'MANDAT'           => '',
            'MANDATID'         => '', //TODO was hier
            'SIGNATURDAT'      => $stammdaten->getCreatedAt()->format('n/j/Y'),
            'GLÄUBIGERMANDANT' => '',
            'GLÄUBIGERID'      => '', //TODO was hier
            'STARTDATUM'       => $stammdaten->getCreatedAt()->format('n/j/Y'),
            'ENDEDATUM'        => '',
            'EINMALIKKZ'       => '',
            'BGA'              => '',
        ];
    }

    private function writeLine(Worksheet $worksheet, array $line, int $rowCount, bool $isHeader = false): void
    {
        if ($isHeader) {
            $lineToWrite = array_keys($line);
        } else {
            $lineToWrite = array_values($line);
        }

        foreach ($lineToWrite as $key => $value) {
            $worksheet->setCellValue([$key + 1, $rowCount], $value);
        }
    }

    private function amount(float $amount): string
    {
        return number_format($amount, 2, ',', '');
    }

    private function isPositiveAmount(float $amount): bool
    {
        return round($amount, 2) > 0.0;
    }

    /**
     * @return array{string, string}
     */
    private function tryExctractStreetAndHouseNr(?string $strasse): array
    {
        preg_match('~^(?<street>.*?)\b(?<hausnr>\w+)\s*$~', $strasse, $matches);

        return [$matches['street'] ?? '', $matches['hausnr'] ?? ''];
    }

    private function getVatFromAmount(float $amount, float $vatRate = 19.0): string
    {
        $vat = round($amount * ($vatRate / (100 + $vatRate)), 2);
        return $this->amount($vat);
    }
}
