<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class SocialAuthController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];

    public function redirect(string $provider): SymfonyRedirect|RedirectResponse
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            abort(404);
        }

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            abort(404);
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            Log::error('Social login failed', ['provider' => $provider, 'message' => $e->getMessage()]);

            return redirect()->route('login')
                ->withErrors(['email' => 'Đăng nhập bằng ' . ucfirst($provider) . ' thất bại. Vui lòng thử lại.']);
        }

        $user = DB::transaction(function () use ($provider, $socialUser): User {
            // Already linked? Return that user.
            $account = SocialAccount::where('provider_name', $provider)
                ->where('provider_id', $socialUser->getId())
                ->first();

            if ($account) {
                return $account->user;
            }

            // Link to an existing email account, or create a fresh user.
            $email = $socialUser->getEmail();
            $user = $email ? User::where('email', $email)->first() : null;

            if (! $user) {
                $user = User::create([
                    'name' => $socialUser->getName() ?: ($socialUser->getNickname() ?: 'Người dùng'),
                    'email' => $email ?: $provider . '_' . $socialUser->getId() . '@social.local',
                    'password' => null,
                ]);
            }

            $user->socialAccounts()->create([
                'provider_name' => $provider,
                'provider_id' => $socialUser->getId(),
            ]);

            return $user;
        });

        Auth::login($user, true);

        return redirect()->route('dashboard');
    }
}
