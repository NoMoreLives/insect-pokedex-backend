<?php

namespace App\Models;

use App\Enums\SightingStatus;
use Database\Factories\SightingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['insect_id', 'photo_path', 'status', 'confidence', 'predictions', 'identified_at'])]
class Sighting extends Model
{
    /** @use HasFactory<SightingFactory> */
    use HasFactory, HasUuids;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Insect, $this> */
    public function insect(): BelongsTo
    {
        return $this->belongsTo(Insect::class);
    }

    protected function casts(): array
    {
        return [
            'status' => SightingStatus::class,
            'confidence' => 'float',
            'predictions' => 'array',
            'identified_at' => 'datetime',
        ];
    }
}
