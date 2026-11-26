<?php

namespace App\Models;

use App\Enums\SightingStatus;
use Database\Factories\InsectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'dex_number', 'label', 'common_name', 'scientific_name', 'order', 'family',
    'description', 'habitat', 'diet', 'size_measure', 'size_min_mm', 'size_max_mm',
    'rarity', 'fun_facts',
])]
class Insect extends Model
{
    /** @use HasFactory<InsectFactory> */
    use HasFactory, HasUuids;

    /** @return HasMany<Sighting, $this> */
    public function sightings(): HasMany
    {
        return $this->hasMany(Sighting::class);
    }

    /**
     * Adds a boolean "found" attribute: has this user got an identified sighting?
     *
     * @param  Builder<Insect>  $query
     */
    public function scopeWithFoundBy(Builder $query, User $user): void
    {
        $query->withExists(['sightings as found' => fn (Builder $sightings) => $sightings
            ->where('user_id', $user->id)
            ->where('status', SightingStatus::Identified)]);
    }

    protected function casts(): array
    {
        return [
            'dex_number' => 'integer',
            'size_min_mm' => 'integer',
            'size_max_mm' => 'integer',
            'fun_facts' => 'array',
            'found' => 'boolean',
        ];
    }
}
