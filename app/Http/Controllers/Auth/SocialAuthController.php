<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class SocialAuthController extends Controller
{
    /** @var list<string> */
    private const SUPPORTED_PROVIDERS = ['facebook', 'line'];

    public function redirect(string $provider): SymfonyRedirectResponse
    {
        $this->ensureSupportedProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->ensureSupportedProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->withErrors(['social' => 'ไม่สามารถเข้าสู่ระบบด้วย '.strtoupper($provider).' ได้ กรุณาลองใหม่อีกครั้ง']);
        }

        $user = DB::transaction(function () use ($provider, $socialUser): User {
            $account = SocialAccount::query()
                ->where('provider', $provider)
                ->where('provider_id', (string) $socialUser->getId())
                ->first();

            $expiresAt = property_exists($socialUser, 'expiresIn') && is_numeric($socialUser->expiresIn)
                ? now()->addSeconds((int) $socialUser->expiresIn)
                : null;

            $tokenData = [
                'provider_email' => $socialUser->getEmail(),
                'avatar' => $socialUser->getAvatar(),
                'access_token' => $socialUser->token ?? null,
                'refresh_token' => $socialUser->refreshToken ?? null,
                'token_expires_at' => $expiresAt,
            ];

            if ($account) {
                $account->update($tokenData);

                if (! $account->user->avatar && $socialUser->getAvatar()) {
                    $account->user->update(['avatar' => $socialUser->getAvatar()]);
                }

                return $account->user;
            }

            $email = $socialUser->getEmail();
            $user = $email ? User::query()->where('email', $email)->first() : null;

            if (! $user) {
                $user = User::create([
                    'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: strtoupper($provider).' User',
                    'email' => $email,
                    'avatar' => $socialUser->getAvatar(),
                    'email_verified_at' => $email ? now() : null,
                ]);
            }

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_id' => (string) $socialUser->getId(),
                ...$tokenData,
            ]);

            return $user;
        });

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function ensureSupportedProvider(string $provider): void
    {
        abort_unless(in_array($provider, self::SUPPORTED_PROVIDERS, true), 404);
    }
}
