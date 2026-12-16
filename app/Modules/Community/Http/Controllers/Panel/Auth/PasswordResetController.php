<?php

declare(strict_types=1);

namespace App\Modules\Community\Http\Controllers\Panel\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('panel.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        // Always return the same neutral message to prevent email enumeration.
        Password::broker()->sendResetLink(['email' => strtolower(trim($validated['email']))]);

        return back()->with(
            'success',
            'Jika alamat email terdaftar di ActStation, tautan untuk mengatur ulang password telah dikirim. Silakan periksa kotak masuk atau folder spam.'
        );
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('panel.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        if (! in_array($request->input('contact_website'), [null, ''], true)) {
            return back()->withErrors([
                'email' => 'Verifikasi keamanan tidak berhasil. Silakan coba lagi.',
            ]);
        }

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $status = Password::broker()->reset(
            [
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('panel.login')->with(
                'success',
                'Password berhasil diperbarui. Silakan masuk dengan password baru Anda.'
            );
        }

        $errorMessage = match ($status) {
            Password::INVALID_TOKEN => 'Tautan atur ulang password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
            Password::RESET_THROTTLED => 'Terlalu banyak permintaan. Tunggu beberapa saat sebelum mencoba lagi.',
            default => 'Tidak dapat memproses pengaturan ulang password. Periksa kembali email dan tautan Anda.',
        };

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => $errorMessage]);
    }
}
