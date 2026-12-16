<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthSportsChallenge
{
    public const RIM_TOLERANCE = 7;

    public function required(Request $request, string $action): bool
    {
        if ($action === 'forgot-password') {
            return true;
        }

        return RateLimiter::tooManyAttempts($this->key($request, $action), 2);
    }

    public function recordAttemptRequiresChallenge(Request $request, string $action): bool
    {
        if ($action === 'forgot-password') {
            RateLimiter::hit($this->key($request, $action), 60);

            return true;
        }

        return RateLimiter::hit($this->key($request, $action), 60) > 2;
    }

    /** @return array{id: string, kind: string, target: int, expires: int} */
    public function present(Request $request, string $action): array
    {
        $session = $request->session();
        $challenge = $session->get('auth_sports.'.$action);
        if ($challenge === null || $challenge['expires'] <= now()->timestamp) {
            $last = $session->get('auth_sports_last.'.$action);
            $canRotate = function_exists('imagecreatefromjpeg') && function_exists('imagerotate') && function_exists('imagepng');
            $rotate = $canRotate && ($last === 'basketball' || ($last === null && random_int(0, 1) === 1));
            $challenge = [
                'id' => (string) Str::uuid(),
                'kind' => $rotate ? 'rotation' : 'basketball',
                'target' => $rotate ? random_int(50, 310) : random_int(22, 36) + random_int(0, 1) * 42,
                'expires' => now()->addMinutes(3)->timestamp,
            ];
            $session->put('auth_sports.'.$action, $challenge);
            $session->put('auth_sports_last.'.$action, $challenge['kind']);
        }

        return $challenge;
    }

    public function verify(Request $request, string $action): bool
    {
        $challenge = $request->session()->pull('auth_sports.'.$action);
        if ($challenge === null || $challenge['expires'] <= now()->timestamp
            || ! Cache::add('auth-sports-used:'.$challenge['id'], true, 180)) {
            return false;
        }

        $rotation = $challenge['kind'] === 'rotation';
        $answer = $request->input($rotation ? 'rotation_answer' : 'shot_aim');

        return $challenge['id'] === $request->input($rotation ? 'rotation_id' : 'shot_id')
            && (is_string($answer) || is_int($answer))
            && preg_match('/\A[0-9]{1,3}\z/', (string) $answer) === 1
            && (int) $answer <= ($rotation ? 359 : 100)
            && abs((int) $answer - $challenge['target']) <= ($rotation ? 12 : self::RIM_TOLERANCE);
    }

    public function rotatedImage(int $angle): string
    {
        $source = imagecreatefromjpeg(public_path('assets/img/nonprofit/hero-community-sports-3d.jpg'));
        $disc = imagecreatetruecolor(208, 208);
        $height = imagesy($source);
        $side = (int) ($height * 0.88);
        imagecopyresampled($disc, $source, 0, 0, intdiv(imagesx($source) - $side, 2), intdiv($height - $side, 2), 208, 208, $side, $side);
        $rotated = imagerotate($disc, $angle, 0xC1DED9);
        $crop = ['x' => intdiv(imagesx($rotated) - 208, 2), 'y' => intdiv(imagesy($rotated) - 208, 2), 'width' => 208, 'height' => 208];
        ob_start();
        imagepng(imagecrop($rotated, $crop));

        return base64_encode((string) ob_get_clean());
    }

    private function key(Request $request, string $action): string
    {
        return 'auth-sports:'.$action.':'.$request->ip();
    }
}
