<?php

namespace Tests\Feature;

use App\Enums\PlanningStatus;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_displayed_in_french(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Se connecter')
            ->assertSee('lang="fr"', false);
    }

    public function test_user_can_log_in_and_reach_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aucun compte connecté')
            ->assertSee('Rien de planifié');
    }

    public function test_wrong_password_is_rejected_with_a_french_message(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_too_many_attempts(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < LoginRequest::MAX_ATTEMPTS; $attempt++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_there_is_no_registration_route(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_dashboard_lists_upcoming_scheduled_publications_and_ignores_invalid_periods(): void
    {
        VideoPlatform::factory()
            ->for(Video::factory()->state(['title' => 'Vlog Lisbonne']))
            ->scheduled(now()->addDays(2))
            ->create();

        VideoPlatform::factory()
            ->for(Video::factory()->state(['title' => 'Vidéo annulée']))
            ->create(['status' => PlanningStatus::Cancelled, 'scheduled_at' => now()->addDay()]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard', ['period' => ['injected']]))
            ->assertOk()
            ->assertSee('Vlog Lisbonne')
            ->assertDontSee('Vidéo annulée');
    }

    public function test_user_command_creates_the_single_account(): void
    {
        $this->artisan('creatoros:user')
            ->expectsQuestion('Nom', 'Léo')
            ->expectsQuestion('Adresse email (identifiant de connexion)', 'leo@example.test')
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'un-mot-de-passe-solide')
            ->expectsQuestion('Confirmer le mot de passe', 'un-mot-de-passe-solide')
            ->assertSuccessful();

        $user = User::query()->sole();
        $this->assertSame('leo@example.test', $user->email);
        $this->assertTrue(Hash::check('un-mot-de-passe-solide', $user->password));
    }
}
