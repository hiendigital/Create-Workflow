<?php

namespace App\Services;

use InvalidArgumentException;

class PricingService
{
    /** Cost per complexity tier, in VND. */
    public const PRICING = [
        'easy' => 100000,
        'medium' => 300000,
        'hard' => 500000,
    ];

    public function costFor(string $complexity): int
    {
        $complexity = strtolower($complexity);

        if (! array_key_exists($complexity, self::PRICING)) {
            throw new InvalidArgumentException("Unknown complexity: {$complexity}");
        }

        return self::PRICING[$complexity];
    }

    public function label(string $complexity): string
    {
        return match (strtolower($complexity)) {
            'easy' => 'Đơn giản',
            'medium' => 'Trung bình',
            'hard' => 'Phức tạp',
            default => $complexity,
        };
    }
}
