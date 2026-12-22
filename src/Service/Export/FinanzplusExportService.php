<?php
declare(strict_types=1);

namespace App\Service\Export;

use App\Entity\Rechnung;
use App\Entity\Sepa;
use App\Entity\Stammdaten;
use App\Repository\StammdatenRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use SplFileInfo;

class FinanzplusExportService
{
    public function __construct(
        private readonly StammdatenRepository $stammdatenRepository,
    )
    {
    }

    public function generate(Sepa $sepa, string $konto, string $kostentraeger, ?string $glaeubigerId): SplFileInfo
    {
        [$spreadsheet, $worksheet] = $this->createSheets();
        $this->fillSheets($sepa, $worksheet, $konto, $kostentraeger, $glaeubigerId);
        $file = $this->writeSheets($spreadsheet);

        return new SplFileInfo($file);
    }

    private function createSheets(): array
    {
        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();

        return [$spreadsheet, $worksheet];
    }

    private function fillSheets(Sepa $sepa, Worksheet $worksheet, string $konto, string $kostentraeger, ?string $glaeubigerId): void
    {
        $counter = 1;
        foreach ($sepa->getRechnungen() as $rechnung) {
            if ($rechnung->getStammdaten() === null) {
                continue;
            }
            if (!$this->isPositiveAmount($rechnung->getSumme())) {
                continue;
            }

            $line = $this->getLine($sepa, $rechnung, $konto, $kostentraeger, $counter, $glaeubigerId);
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


    private function getLine(Sepa $sepa, Rechnung $rechnung, string $konto, string $kostentraeger, int $counter, ?string $glaeubigerId = 'DE57ZZZ00000644381'): array
    {
        $stammdaten = $rechnung->getStammdaten();
        [$street, $houseNr] = $this->tryExctractStreetAndHouseNr($stammdaten->getStrasse());
        $uniqueString = uniqid();

        return [
            'ADRESSNUMMER'     => $stammdaten->getKundennummerForOrg($sepa->getOrganisation()->getId())?->getKundennummer(),
            'AKTENZEICHEN'     => "KITA{$rechnung->getId()}",
            'BETRAG'           => $this->amount($rechnung->getSumme()),
            'ART'              => '',
            'BLZ'              => '',
            'FAELLIGKEIT'      => $sepa->getEinzugsDatum()?->format('d.m.Y'),
            'FREMDKENNZEICHEN' => $rechnung->getId(),
            'GEGENKONTO'       => '',
            'HAUSNR'           => $houseNr ?? $stammdaten->getStrasse(),
            'JAHR'             => $rechnung->getCreatedAt()?->format('Y'),
            'JAHRAO'           => $rechnung->getCreatedAt()?->format('Y'),
            'KONTO'            => $konto,
            'KONTONR'          => '',
            'KLRBETRAG'        => '',
            'KOSTENART'        => $konto,
            'KOSTENSTELLE'     => $this->getKostenstelle($stammdaten),
            'KOSTENTRAEGER'    => $kostentraeger,
            'KT1'              => "{$rechnung->getId()}_{$uniqueString}", // TODO (Verwendungszweck-Zuordnung war wohl falsch)
            'KT2'              => "{$stammdaten->getVorname()} {$stammdaten->getName()}",
            'LANDESKZ'         => '',
            'MANDANT'          => '1',
            'MASSNAHME'        => '',
            'MWSTBETRAG'       => $this->getVatFromAmount($rechnung->getSumme()),
            'MWSTSATZ'         => 19,
            'NACHNAME'         => $stammdaten->getName(),
            'ORT'              => $stammdaten->getStadt(),
            'PERIODEENDE'      => '',
            'PERIODESTART'     => '',
            'PLZ'              => $stammdaten->getPlz(),
            'PRODUKT'          => $kostentraeger,
            'RECHNUNGSDATUM'   => $rechnung->getCreatedAt()?->format('d.m.Y'),
            'SOLL_HABEN'       => '',
            'STRASSE'          => $street ?? $stammdaten->getStrasse(),
            'UNTERKONTO'       => '',
            'VORNAME'          => $stammdaten->getVorname(),
            'BIC'              => $stammdaten->getBic(),
            'IBAN'             => $stammdaten->getIban(),
            'MANDAT'           => '',
            'MANDATID'         => $sepa->getId(),
            'SIGNATURDAT'      => $stammdaten->getCreatedAt()->format('d.m.Y'),
            'GLÄUBIGERMANDANT' => '',
            'GLÄUBIGERID'      => $glaeubigerId,
            'STARTDATUM'       => $stammdaten->getCreatedAt()->format('d.m.Y'),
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

    private function getKostenstelle(?Stammdaten $stammdaten): ?string
    {
        if ($stammdaten === null) {
            return null;
        }

        // if the children are not in the same school, just pick the first one we find
        foreach ($stammdaten->getKinds() as $kind) {
            $kostenstelle = $kind->getSchule()?->getKostenstelle();
            if ($kostenstelle !== null) {
                return $kostenstelle;
            }
        }

        return null;
    }
}
