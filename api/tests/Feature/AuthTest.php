<?php

namespace Tests\Feature;

use App\Models\Insect;
use App\Models\Sighting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_a_working_token(): void
    {
        $response = $this->postJson('/api/register', [
            'email' => 'Ash@Example.com',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'ash@example.com')
            ->assertJsonPath('data.name', null);

        $this->me($response->json('token'))->assertOk()->assertJsonPath('data.email', 'ash@example.com');
    }

    public function test_register_rejects_a_taken_email(): void
    {
        User::factory()->create(['email' => 'ash@example.com']);

        $this->postJson('/api/register', [
            'email' => 'ASH@example.com',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
        ])->assertUnprocessable()->assertJsonValidationErrors('email')->assertJsonMissingPath('token');
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_register_rejects_short_or_mismatched_passwords(): void
    {
        foreach ([['short', 'short'], ['correct-horse', 'different-horse']] as [$password, $confirmation]) {
            $this->postJson('/api/register', [
                'email' => 'ash@example.com',
                'password' => $password,
                'password_confirmation' => $confirmation,
            ])->assertJsonValidationErrors('password');
        }

        $this->assertSame(0, User::count());
    }

    public function test_login_returns_a_working_token(): void
    {
        User::factory()->create(['email' => 'ash@example.com', 'password' => 'correct-horse']);

        $response = $this->postJson('/api/login', ['email' => 'ASH@example.com', 'password' => 'correct-horse'])
            ->assertOk()
            ->assertJsonPath('data.email', 'ash@example.com');

        $this->assertEmpty($response->headers->getCookies());
        $this->me($response->json('token'))->assertOk()->assertJsonPath('data.email', 'ash@example.com');
    }

    public function test_wrong_email_and_wrong_password_look_the_same(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse']);

        $wrongPassword = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable();
        $wrongEmail = $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertUnprocessable();

        $this->assertSame($wrongPassword->json(), $wrongEmail->json());
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_login_is_throttled(): void
    {
        foreach (range(1, 6) as $ignored) {
            $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_logout_ends_only_this_devices_login(): void
    {
        $user = User::factory()->create();
        $phone = $user->createToken('android')->plainTextToken;
        $tablet = $user->createToken('android')->plainTextToken;

        $this->withToken($phone)->postJson('/api/logout')->assertNoContent();

        $this->me($phone)->assertUnauthorized();
        $this->me($tablet)->assertOk();
    }

    public function test_tokens_expire_after_a_year(): void
    {
        $token = User::factory()->create()->createToken('android')->plainTextToken;

        $this->travel(364)->days();
        $this->me($token)->assertOk();

        $this->travel(2)->days();
        $this->me($token)->assertUnauthorized();
    }

    public function test_made_up_tokens_get_401(): void
    {
        $this->me('1|made-up')->assertUnauthorized();
    }

    #[TestWith(['https://localhost', true])]
    #[TestWith(['http://localhost:5173', true])]
    #[TestWith(['https://example.com', false])]
    #[TestWith(['http://localhost', false])]
    public function test_only_the_app_may_call_the_api_from_a_web_page(string $origin, bool $allowed): void
    {
        $response = $this->options('/api/login', [], [
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ]);

        $this->assertSame($allowed ? $origin : null, $response->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_guests_cannot_log_out(): void
    {
        $this->post('/api/logout')->assertUnauthorized();
    }

    public function test_me_counts_distinct_finds(): void
    {
        $user = User::factory()->create();
        [$insect] = Insect::factory(3)->create();
        Sighting::factory(2)->identified($insect)->for($user)->create();
        Sighting::factory()->for($user)->create();

        $this->actingAs($user)->getJson('/api/me')
            ->assertJsonPath('data.found_count', 1)
            ->assertJsonPath('data.total_count', 3);
    }

    /** Plain GET on purpose: a browser may not send Accept: application/json. */
    #[TestWith(['/api/me'])]
    #[TestWith(['/api/dex'])]
    #[TestWith(['/api/dex/x'])]
    #[TestWith(['/api/sightings'])]
    #[TestWith(['/api/sightings/x'])]
    #[TestWith(['/api/sightings/x/photo'])]
    public function test_guests_get_401(string $path): void
    {
        $this->get($path)->assertUnauthorized();
    }

    /** Asks as a new request would: without this, the guard remembers the previous user. */
    private function me(string $token): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('/api/me');
    }
}
