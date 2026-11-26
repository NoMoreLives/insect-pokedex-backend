<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** A dex slot plus its details, which stay locked until the user finds it. */
class DexDetailResource extends DexEntryResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'details' => $this->found ? [
                'scientific_name' => $this->scientific_name,
                'order' => $this->order,
                'family' => $this->family,
                'description' => $this->description,
                'habitat' => $this->habitat,
                'diet' => $this->diet,
                'size' => [
                    'measure' => $this->size_measure,
                    'min_mm' => $this->size_min_mm,
                    'max_mm' => $this->size_max_mm,
                ],
                'rarity' => $this->rarity,
                'fun_facts' => $this->fun_facts,
            ] : null,
        ];
    }
}
