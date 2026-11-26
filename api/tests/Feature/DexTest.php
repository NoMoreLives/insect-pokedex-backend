<?php

namespace Tests\Feature;

use App\Enums\SightingStatus;
use App\Models\Insect;
use App\Models\Sighting;
use App\Models\User;
use Database\Seeders\InsectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DexTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_can_be_run_again(): void
    {
        $this->seed(InsectSeeder::class);
        $before = Insect::orderBy('dex_number')->pluck('id', 'label')->all();

        $this->seed(InsectSeeder::class);

        $this->assertCount(10, $before);
        $this->assertSame($before, Insect::orderBy('dex_number')->pluck('id', 'label')->all());
    }

    public function test_list_is_ordered_and_found_is_per_user(): void
    {
        $second = Insect::factory()->create(['dex_number' => 2]);
        $first = Insect::factory()->create(['dex_number' => 1]);
        [$ash, $misty] = User::factory(2)->create();
        Sighting::factory()->identified($second)->for($ash)->create();

        $this->actingAs($ash)->getJson('/api/dex')->assertOk()->assertExactJson(['data' => [
            ['uuid' => $first->id, 'dex_number' => 1, 'name' => $first->common_name, 'found' => false],
            ['uuid' => $second->id, 'dex_number' => 2, 'name' => $second->common_name, 'found' => true],
        ]]);

        $this->actingAs($misty)->getJson('/api/dex')
            ->assertJsonPath('data.1.found', false);
    }

    public function test_only_identified_sightings_count_as_found(): void
    {
        $user = User::factory()->create();
        $insect = Insect::factory()->create();

        foreach ([SightingStatus::Pending, SightingStatus::Unidentified, SightingStatus::Failed] as $status) {
            Sighting::factory()->for($user)->create(['insect_id' => $insect, 'status' => $status]);
        }

        $this->actingAs($user)->getJson('/api/dex')->assertJsonPath('data.0.found', false);
    }

    public function test_details_unlock_when_found(): void
    {
        $user = User::factory()->create();
        $insect = Insect::factory()->create();

        $this->actingAs($user)->getJson("/api/dex/{$insect->id}")->assertOk()
            ->assertJsonPath('data.found', false)
            ->assertJsonPath('data.details', null)
            ->assertJsonMissing(['description' => $insect->description]);

        Sighting::factory()->identified($insect)->for($user)->create();

        $this->actingAs($user)->getJson("/api/dex/{$insect->id}")->assertOk()
            ->assertJsonPath('data.details.description', $insect->description)
            ->assertJsonPath('data.details.fun_facts', $insect->fun_facts);
    }

    public function test_unknown_insect_is_404(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/dex/nope')->assertNotFound();
    }
}
