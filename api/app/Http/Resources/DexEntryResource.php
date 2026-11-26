<?php

namespace App\Http\Resources;

use App\Models\Insect;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One slot in the dex list. Load the insect with the withFoundBy scope.
 *
 * @mixin Insect
 */
class DexEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->id,
            'dex_number' => $this->dex_number,
            'name' => $this->common_name,
            'found' => $this->found,
        ];
    }
}
