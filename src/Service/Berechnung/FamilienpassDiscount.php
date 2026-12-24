<?php
declare(strict_types=1);

namespace App\Service\Berechnung;

use App\Entity\Kind;
use App\Entity\Stammdaten;
use App\Entity\Zeitblock;

class FamilienpassDiscount extends AbstractDiscount
{
    private const DISCOUNT = Discount::Familienpass;
    private const DISCOUNT_PERCENT = 20;

    public function getDiscount(): Discount
    {
        return self::DISCOUNT;
    }

    public function getDiscountPercent(): int
    {
        return self::DISCOUNT_PERCENT;
    }

    public function doesApply(Kind $kind, Stammdaten $eltern, Zeitblock $zeitblock): bool
    {
        return $zeitblock->getGanztagString() !== 'Mittagessen'
            && $kind->getSchule()?->getStadt()?->getSettingsFamilienpass()
        ;
    }
}
