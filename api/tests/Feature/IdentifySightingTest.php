<?php

namespace Tests\Feature;

use App\Enums\SightingStatus;
use App\Jobs\IdentifySighting;
use App\Models\Insect;
use App\Models\Sighting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Throwable;

class IdentifySightingTest extends TestCase
{
    use RefreshDatabase;

    private Sighting $sighting;

    private Insect $insect;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Http::preventStrayRequests();
        $this->insect = Insect::factory()->create(['label' => 'stag-beetle']);
        $this->sighting = Sighting::factory()->create();
        Storage::disk('local')->put($this->sighting->photo_path, 'photo-bytes');
    }

    private function fakePredictions(array $predictions): void
    {
        Http::fake(['identifier.test/identify' => Http::response(['model' => 'stub', 'predictions' => $predictions])]);
    }

    public function test_confident_known_label_is_identified(): void
    {
        $this->fakePredictions([
            ['label' => 'luna-moth', 'confidence' => 0.1],
            ['label' => 'stag-beetle', 'confidence' => 0.8],
        ]);

        IdentifySighting::dispatchSync($this->sighting);

        $sighting = $this->sighting->fresh();
        $this->assertSame(SightingStatus::Identified, $sighting->status);
        $this->assertTrue($sighting->insect->is($this->insect));
        $this->assertSame(0.8, $sighting->confidence);
        $this->assertSame('stag-beetle', $sighting->predictions[0]['label']);
        $this->assertNotNull($sighting->identified_at);
        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Identifier-Token', 'test-identifier-token')
            && $request->hasFile('image', 'photo-bytes'));
    }

    public function test_threshold_is_inclusive(): void
    {
        $this->fakePredictions([['label' => 'stag-beetle', 'confidence' => 0.6]]);

        IdentifySighting::dispatchSync($this->sighting);

        $this->assertSame(SightingStatus::Identified, $this->sighting->fresh()->status);
    }

    public function test_low_confidence_unknown_label_or_nothing_is_unidentified(): void
    {
        $cases = [
            [['label' => 'stag-beetle', 'confidence' => 0.59]],
            [['label' => 'not-in-the-dex', 'confidence' => 0.99]],
            [],
        ];

        Http::fake(['*' => Http::sequence(array_map(
            fn (array $predictions) => Http::response(['predictions' => $predictions]), $cases,
        ))]);

        foreach ($cases as $ignored) {
            $sighting = Sighting::factory()->create(['photo_path' => $this->sighting->photo_path]);
            IdentifySighting::dispatchSync($sighting);

            $this->assertSame(SightingStatus::Unidentified, $sighting->fresh()->status);
            $this->assertNull($sighting->fresh()->insect_id);
        }
    }

    public function test_unreadable_photo_fails_without_retrying(): void
    {
        Http::fake(['*' => Http::response(['detail' => 'nope'], 422)]);

        $this->runIgnoringErrors();

        $this->assertSame(SightingStatus::Failed, $this->sighting->fresh()->status);
        Http::assertSentCount(1);
    }

    public function test_outages_are_thrown_so_the_queue_retries(): void
    {
        $this->assertSame(3, (new IdentifySighting($this->sighting))->tries);

        Http::fake(['*' => Http::sequence()->pushStatus(503)->pushFailedConnection()]);

        foreach ([RequestException::class, ConnectionException::class] as $expected) {
            try {
                app()->call([new IdentifySighting($this->sighting), 'handle']);
                $this->fail("Expected {$expected}.");
            } catch (RequestException|ConnectionException $exception) {
                $this->assertInstanceOf($expected, $exception);
            }
        }

        $this->assertSame(SightingStatus::Pending, $this->sighting->fresh()->status);
    }

    public function test_giving_up_marks_failed_and_keeps_the_photo(): void
    {
        (new IdentifySighting($this->sighting))->failed(null);

        $this->assertSame(SightingStatus::Failed, $this->sighting->fresh()->status);
        Storage::disk('local')->assertExists($this->sighting->photo_path);
    }

    public function test_finished_sightings_are_left_alone(): void
    {
        $this->sighting->update(['status' => SightingStatus::Unidentified]);
        Http::fake();

        IdentifySighting::dispatchSync($this->sighting);

        Http::assertNothingSent();
    }

    private function runIgnoringErrors(): void
    {
        try {
            IdentifySighting::dispatch($this->sighting);
        } catch (Throwable) {
            // The sync queue may rethrow; the outcome is asserted by the caller.
        }
    }
}
