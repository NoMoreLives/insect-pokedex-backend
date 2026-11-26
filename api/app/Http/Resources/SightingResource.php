<?php

namespace App\Http\Resources;

use App\Models\Sighting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sighting */
class SightingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->id,
            'status' => $this->status,
            'confidence' => $this->confidence,
            'insect' => $this->insect ? [
                'uuid' => $this->insect->id,
                'dex_number' => $this->insect->dex_number,
                'name' => $this->insect->common_name,
            ] : null,
            'photo_url' => route('sightings.photo', $this->resource),
            'created_at' => $this->created_at,
            'identified_at' => $this->identified_at,
        ];
    }
}
