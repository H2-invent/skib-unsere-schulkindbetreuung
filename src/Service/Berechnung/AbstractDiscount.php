<?php
declare(strict_types=1);

namespace App\Service\Berechnung;

use App\Entity\Kind;
use App\Entity\Stammdaten;
use App\Entity\Zeitblock;

abstract class AbstractDiscount
{
    abstract public function getDiscount(): Discount;

    abstract public function getDiscountPercent(): int;

    abstract public function doesApply(Kind $kind, Stammdaten $eltern, Zeitblock $zeitblock): bool;

    public static function createDiscount(Discount $discount): self
    {
        return match($discount) {
            Discount::Familienpass => new FamilienpassDiscount(),
        };
    }

    /**
     * @param Discount[] $discounts
     * @return AbstractDiscount[]
     */
    public static function createDiscounts(array $discounts): array
    {
        $discountClasses = [];
        foreach ($discounts as $discount) {
            $discountClasses[] = self::createDiscount($discount);
        }

        return $discountClasses;
    }
}
