<?php

namespace App\Jobs;

use App\Enums\SightingStatus;
use App\Models\Insect;
use App\Models\Sighting;
use App\Services\Identification\InsectIdentifier;
use App\Services\Identification\UnreadablePhotoException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class IdentifySighting implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    /** @var list<int> Seconds to wait before each retry */
    public array $backoff = [5, 15];

    public function __construct(public Sighting $sighting) {}

    public function handle(InsectIdentifier $identifier): void
    {
        if ($this->sighting->status !== SightingStatus::Pending) {
            return; // Already handled by an earlier run.
        }

        $photo = Storage::disk('local')->get($this->sighting->photo_path)
            ?? throw new RuntimeException('The sighting photo is missing.');

        try {
            $predictions = $identifier->identify($photo);
        } catch (UnreadablePhotoException $exception) {
            $this->fail($exception);

            return;
        }

        $top = $predictions[0] ?? null;
        $insect = $top && $top->confidence >= config('dex.min_confidence')
            ? Insect::firstWhere('label', $top->label)
            : null;

        $this->sighting->update([
            'insect_id' => $insect?->id,
            'status' => $insect ? SightingStatus::Identified : SightingStatus::Unidentified,
            'confidence' => $top?->confidence,
            'predictions' => $predictions,
            'identified_at' => $insect ? now() : null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->sighting->update(['status' => SightingStatus::Failed]);
    }
}
