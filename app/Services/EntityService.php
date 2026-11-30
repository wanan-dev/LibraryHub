<?php

declare(strict_types=1);

function calculatePenalty(int $days, float $rate): float
{
    return $days * $rate;
}

function applyDiscount(float $price, float $discount): float
{
    if ($discount < 0 || $discount > 100) {
        throw new Exception('Неприпустиме значення знижки!');
    }

    return $price - ($price * ($discount / 100));
}
