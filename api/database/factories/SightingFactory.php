<?php

namespace Database\Factories;

use App\Enums\SightingStatus;
use App\Models\Insect;
use App\Models\Sighting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sighting> */
class SightingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'photo_path' => 'sightings/example.jpg',
            'status' => SightingStatus::Pending,
        ];
    }

    public function identified(?Insect $insect = null): static
    {
        return $this->state(fn () => [
            'insect_id' => $insect ?? Insect::factory(),
            'status' => SightingStatus::Identified,
            'confidence' => 0.9,
            'identified_at' => now(),
        ]);
    }
}
