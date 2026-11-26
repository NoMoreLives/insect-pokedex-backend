<?php

namespace Tests\Feature;

use App\Enums\SightingStatus;
use App\Jobs\IdentifySighting;
use App\Models\Sighting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SightingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Queue::fake();
    }

    public function test_upload_stores_the_photo_and_queues_identification(): void
    {
        $user = User::factory()->create();

        $uuid = $this->actingAs($user)
            ->postJson('/api/sightings', ['photo' => UploadedFile::fake()->image('bug.jpg')])
            ->assertAccepted()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.insect', null)
            ->json('data.uuid');

        $sighting = Sighting::findOrFail($uuid);
        $this->assertTrue($sighting->user->is($user));
        Storage::disk('local')->assertExists($sighting->photo_path);
        Queue::assertPushed(IdentifySighting::class, fn ($job) => $job->sighting->is($sighting));
    }

    public function test_upload_rejects_bad_files(): void
    {
        $bad = [
            null,
            'not a file',
            // A real file: fakes report their type from the name, not the content.
            new UploadedFile(__FILE__, 'bug.jpg', 'image/jpeg', test: true),
            UploadedFile::fake()->image('bug.gif'),
            UploadedFile::fake()->image('bug.jpg')->size(10241),
        ];

        $this->actingAs(User::factory()->create());

        foreach ($bad as $photo) {
            $this->postJson('/api/sightings', ['photo' => $photo])->assertJsonValidationErrors('photo');
        }

        $this->assertSame(0, Sighting::count());
        Queue::assertNothingPushed();
    }

    public function test_list_shows_only_own_sightings_newest_first(): void
    {
        $user = User::factory()->create();
        $old = Sighting::factory()->for($user)->create(['created_at' => now()->subDay()]);
        $new = Sighting::factory()->identified()->for($user)->create();
        Sighting::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/sightings')->assertOk();

        $this->assertSame([$new->id, $old->id], $response->json('data.*.uuid'));
        $this->assertSame($new->insect->common_name, $response->json('data.0.insect.name'));
    }

    public function test_owner_can_see_sighting_and_photo(): void
    {
        $sighting = Sighting::factory()->identified()->create();
        Storage::disk('local')->put($sighting->photo_path, 'photo-bytes');

        $this->actingAs($sighting->user)->getJson("/api/sightings/{$sighting->id}")
            ->assertOk()->assertJsonPath('data.status', SightingStatus::Identified->value);
        $photo = $this->get("/api/sightings/{$sighting->id}/photo")->assertOk();
        $this->assertSame('photo-bytes', $photo->streamedContent());
    }

    public function test_other_users_get_404(): void
    {
        $sighting = Sighting::factory()->create();
        Storage::disk('local')->put($sighting->photo_path, 'photo-bytes');
        $this->actingAs(User::factory()->create());

        $this->getJson("/api/sightings/{$sighting->id}")->assertNotFound();
        $this->getJson("/api/sightings/{$sighting->id}/photo")->assertNotFound();
    }
}
