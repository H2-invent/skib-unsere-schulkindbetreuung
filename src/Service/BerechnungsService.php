<?php

namespace App\Service;

use App\Entity\Kind;
use App\Entity\Stammdaten;
use App\Entity\Zeitblock;
use App\Service\Berechnung\AbstractDiscount;
use Doctrine\ORM\EntityManagerInterface;

class BerechnungsService
{
    private bool $withBeworben = true;
    private bool $useDiscounts = true;
    private ?array $specificDiscountsToUse = null;

    public function __construct(
        private readonly ElternService $elternService,
        private readonly EntityManagerInterface $entityManager,
    )
    {
    }

    public function getPreisforBetreuung(Kind $kind, $withBeworben = true, \DateTime $stichtag = null, $demo = false): float
    {
        $this->withBeworben = $withBeworben;
        $stadt = $kind->getSchule()->getStadt();
        if (!$stichtag) {
            $stichtag = new \DateTime();
        }
        $adresse = $this->elternService->getElternForSpecificTimeAndKind($kind, $stichtag, $demo);
        $kind = $this->entityManager->getRepository(Kind::class)->findLatestKindForDate($kind, $stichtag, $demo);
        $geschwister = $this->elternService->getKinderProStammdatenAnEinemZeitpunkt($adresse, $stichtag, $demo);
        unset($geschwister[$kind->getTracing()]);
        $kinder = $this->elternService->getKinderProStammdatenAnEinemZeitpunkt($adresse, $stichtag, $demo);
        $summe = 0;
        $formel = $stadt->getBerechnungsFormel();
        if ($kind->getSchuljahr() and $kind->getSchuljahr()->getSpecialCalculationFormular()){
            $formel = $kind->getSchuljahr()->getSpecialCalculationFormular();
        }

        eval($formel);
        return $summe;
    }

    /**
     * Runs the city's formula without discounts and then again with one more discount at a time, so each amount is
     * what the family really saves after all other reductions in the formula.
     *
     * @return array{fullAmount: float, discounts: array<string, array{name: string, amount: float}>}
     */
    public function getPreisSplit(Kind $kind, bool $withBeworben = true, ?\DateTime $stichtag = null, bool $demo = false): array
    {
        $stichtag ??= new \DateTime();
        // the same household version getPreisforBetreuung() charges
        $eltern = $this->elternService->getElternForSpecificTimeAndKind($kind, $stichtag, $demo);
        $discountAmounts = [];

        try {
            $this->useDiscounts = false;
            $fullAmount = $this->getPreisforBetreuung($kind, $withBeworben, $stichtag, $demo);

            $this->useDiscounts = true;
            $this->specificDiscountsToUse = [];
            $currentAmount = $fullAmount;

            foreach ($eltern?->getDiscounts() ?? [] as $discount) {
                $this->specificDiscountsToUse[] = $discount;
                $discountedAmount = $this->getPreisforBetreuung($kind, $withBeworben, $stichtag, $demo);
                if ($discountedAmount === $currentAmount) {
                    continue;
                }
                $discountAmounts[$discount->value] = [
                    'name' => $discount->name,
                    'amount' => $currentAmount - $discountedAmount,
                ];
                $currentAmount = $discountedAmount;
            }
        } finally {
            $this->useDiscounts = true;
            $this->specificDiscountsToUse = null;
        }

        return [
            'fullAmount' => $fullAmount,
            'discounts' => $discountAmounts,
        ];
    }

    /**
     * Called by the city formulas.
     */
    private function getBetragforKindBetreuung(Kind $kind, Stammdaten $eltern): float
    {
        $summe = 0;
        /** @var Zeitblock[] $blocks */
        $blocks = $kind->getZeitblocks()->toArray();
        if ($this->withBeworben) {
            $blocks = array_merge($blocks, $kind->getBeworben()->toArray());
        }

        foreach ($blocks as $block) {
            if ($block->getGanztag() !== 0 && $block->getDeleted() === false) {
                $preis = $block->getPreise()[$eltern->getEinkommen()];

                if (!$this->useDiscounts) {
                    $summe += $preis;
                    continue;
                }

                if ($this->specificDiscountsToUse !== null) {
                    $discounts = AbstractDiscount::createDiscounts($this->specificDiscountsToUse);
                } else {
                    $discounts = AbstractDiscount::createDiscounts($eltern->getDiscounts());
                }
                // FIXME once more discounts are implemented we should check the order of discounting
                foreach ($discounts as $discount) {
                    if (!$discount->doesApply($kind, $eltern, $block)) {
                        continue;
                    }
                    $preis *= (100 - $discount->getDiscountPercent()) / 100;
                }

                $summe += $preis;
            }
        }

        return (float) $summe;
    }

    public function getGesamtPreisProStammdatenZeitpunkt(Stammdaten $stammdaten, \DateTime $dateTime)
    {
        $stammdaten = $this->entityManager->getRepository(Stammdaten::class)->findStammdatenFromStammdatenByDate($stammdaten, $dateTime);
        $kinder = $this->elternService->getKinderProStammdatenAnEinemZeitpunkt($stammdaten, $dateTime);
        $summe = 0;
        foreach ($kinder as $data) {
            $summe += $this->getPreisforBetreuung($data, false, $dateTime);
        }
        return $summe;
    }
}
