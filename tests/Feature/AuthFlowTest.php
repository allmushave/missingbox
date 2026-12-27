<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_must_login_before_accessing_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_page_shows_only_facebook_line_and_email_methods(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee(route('social.redirect', 'facebook'))
            ->assertSee(route('social.redirect', 'line'))
            ->assertSee('เข้าสู่ระบบด้วย Email');
    }

    public function test_user_can_register_and_logout_with_email(): void
    {
        $response = $this->post('/register', [
            'name' => 'Jane MissingBox',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'jane@example.com']);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_user_can_login_with_email_and_invalid_password_fails(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'secret123',
        ]);

        $this->from('/login')
            ->post('/login', ['email' => 'user@example.com', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'user@example.com', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_unsupported_social_provider_returns_not_found(): void
    {
        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/auth/github/callback')->assertNotFound();
    }

    public function test_facebook_callback_creates_user_and_logs_in(): void
    {
        $socialUser = Mockery::mock(SocialiteUser::class);
        $socialUser->shouldReceive('getId')->andReturn('fb-12345');
        $socialUser->shouldReceive('getName')->andReturn('FB User');
        $socialUser->shouldReceive('getNickname')->andReturn(null);
        $socialUser->shouldReceive('getEmail')->andReturn('fb@example.com');
        $socialUser->shouldReceive('getAvatar')->andReturn('https://example.com/fb.jpg');
        $socialUser->token = 'fb-access-token';
        $socialUser->refreshToken = null;
        $socialUser->expiresIn = 3600;

        Socialite::shouldReceive('driver->user')->once()->andReturn($socialUser);

        $this->get('/auth/facebook/callback')
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'fb@example.com', 'name' => 'FB User']);
        $this->assertDatabaseHas('social_accounts', [
            'provider' => 'facebook',
            'provider_id' => 'fb-12345',
        ]);
    }

    public function test_line_callback_without_email_creates_user_and_logs_in(): void
    {
        $socialUser = Mockery::mock(SocialiteUser::class);
        $socialUser->shouldReceive('getId')->andReturn('line-999');
        $socialUser->shouldReceive('getName')->andReturn('LINE User');
        $socialUser->shouldReceive('getNickname')->andReturn('LineNick');
        $socialUser->shouldReceive('getEmail')->andReturn(null);
        $socialUser->shouldReceive('getAvatar')->andReturn('https://example.com/line.jpg');
        $socialUser->token = 'line-access-token';
        $socialUser->refreshToken = 'line-refresh-token';
        $socialUser->expiresIn = 2592000;

        Socialite::shouldReceive('driver->user')->once()->andReturn($socialUser);

        $this->get('/auth/line/callback')
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $account = SocialAccount::where('provider', 'line')->where('provider_id', 'line-999')->first();
        $this->assertNotNull($account);
        $this->assertSame('LINE User', $account->user->name);
        $this->assertNull($account->user->email);
    }

    public function test_social_callback_error_redirects_back_to_login(): void
    {
        Socialite::shouldReceive('driver->user')->once()->andThrow(new RuntimeException('OAuth cancelled'));

        $this->get('/auth/line/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('social');
        $this->assertGuest();
    }
}
