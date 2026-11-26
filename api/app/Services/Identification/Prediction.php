<?php

namespace App\Services\Identification;

final readonly class Prediction
{
    public function __construct(
        public string $label,
        public float $confidence,
    ) {}
}
