<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\AuthSportsChallenge;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ProtectPublicAuth
{
    public function __construct(private readonly AuthSportsChallenge $sports) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $action): Response
    {
        $redirectRoute = match ($action) {
            'register' => 'register',
            'forgot-password' => 'panel.password.request',
            default => 'panel.login',
        };

        if (! in_array($request->input('contact_website'), [null, ''], true)
            || (config('services.turnstile.enabled') && ! $this->verified($request, $action))) {
            throw ValidationException::withMessages([
                'verification' => 'Verifikasi keamanan tidak berhasil. Coba lagi. Jika kotak verifikasi tidak muncul, muat ulang halaman.',
            ])->redirectTo(route($redirectRoute));
        }

        if ($this->sports->recordAttemptRequiresChallenge($request, $action) && ! $this->sports->verify($request, $action)) {
            throw ValidationException::withMessages([
                'sports_challenge' => 'Selesaikan tantangan olahraga sebelum melanjutkan. Jika tidak bisa bermain, tunggu satu menit lalu coba lagi.',
            ])->redirectTo(route($redirectRoute));
        }

        return $next($request);
    }

    private function verified(Request $request, string $action): bool
    {
        $token = $request->input('cf-turnstile-response');
        $secret = config('services.turnstile.secret_key');
        $hostname = config('services.turnstile.hostname');

        if (! is_string($token) || $token === '' || strlen($token) > 2048
            || blank($secret) || blank($hostname) || blank(config('services.turnstile.site_key'))) {
            return false;
        }

        // Claim once across workers, even if Cloudflare has not propagated redemption yet.
        if (! Cache::add('public-auth:turnstile:'.hash('sha256', $token), true, 300)) {
            return false;
        }

        try {
            $response = Http::asForm()->connectTimeout(2)->timeout(5)
                ->withoutRedirecting()
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (ConnectionException) {
            return false;
        }

        return $response->ok()
            && $response->json('success') === true
            && $response->json('hostname') === $hostname
            && $response->json('action') === $action;
    }
}
