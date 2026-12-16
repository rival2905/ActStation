<?php

declare(strict_types=1);

use App\Contracts\EmailDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

uses(DatabaseTransactions::class);

test('panel login shows forgot password link and forgot password page renders security challenge', function (): void {
    $this->get(route('panel.login'))
        ->assertOk()
        ->assertSee('Lupa password?')
        ->assertSee(route('panel.password.request'), false);

    $this->get(route('panel.password.request'))
        ->assertOk()
        ->assertSee('Lupa Password?')
        ->assertSee('Verifikasi keamanan');
});

test('forgot password rejects submission when security challenge is not solved or honeypot is filled', function (): void {
    $sent = [];
    app()->instance(EmailDelivery::class, new class($sent) implements EmailDelivery
    {
        public function __construct(public array &$sent) {}

        public function send(array $message): int|string
        {
            $this->sent[] = $message;

            return 1;
        }
    });

    $user = User::factory()->create(['is_active' => true]);

    // Missing sports challenge answer
    $this->get(route('panel.password.request'))->assertOk();
    $this->post(route('panel.password.email'), [
        'email' => $user->email,
    ])
        ->assertRedirect(route('panel.password.request'))
        ->assertSessionHasErrors('sports_challenge');

    // Honeypot filled
    $this->post(route('panel.password.email'), [
        'email' => $user->email,
        'contact_website' => 'https://spam.example',
    ])
        ->assertRedirect(route('panel.password.request'))
        ->assertSessionHasErrors('verification');

    expect($sent)->toBeEmpty();
});

test('forgot password sends reset email via EmailDelivery after solving security challenge and does not enumerate users', function (): void {
    $sent = [];
    app()->instance(EmailDelivery::class, new class($sent) implements EmailDelivery
    {
        public function __construct(public array &$sent) {}

        public function send(array $message): int|string
        {
            $this->sent[] = $message;

            return 1;
        }
    });

    $user = User::factory()->create(['is_active' => true]);

    // Load form to create sports challenge in session
    $this->get(route('panel.password.request'))->assertOk();
    $challenge = session('auth_sports.forgot-password');
    expect($challenge)->toBeArray();

    $payload = ['email' => $user->email];
    if ($challenge['kind'] === 'rotation') {
        $payload['rotation_id'] = $challenge['id'];
        $payload['rotation_answer'] = (string) $challenge['target'];
    } else {
        $payload['shot_id'] = $challenge['id'];
        $payload['shot_aim'] = (string) $challenge['target'];
    }

    $this->post(route('panel.password.email'), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect($sent)->toHaveCount(1)
        ->and($sent[0]['recipient_email'])->toBe($user->email)
        ->and($sent[0]['type'])->toBe('verification')
        ->and($sent[0]['action_url'])->toContain('/panel/reset-password/');

    // Non-existent email returns same neutral success message without sending email
    $this->get(route('panel.password.request'))->assertOk();
    $challenge2 = session('auth_sports.forgot-password');
    $payload2 = ['email' => 'tidak-terdaftar@example.test'];
    if ($challenge2['kind'] === 'rotation') {
        $payload2['rotation_id'] = $challenge2['id'];
        $payload2['rotation_answer'] = (string) $challenge2['target'];
    } else {
        $payload2['shot_id'] = $challenge2['id'];
        $payload2['shot_aim'] = (string) $challenge2['target'];
    }

    $this->post(route('panel.password.email'), $payload2)
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect($sent)->toHaveCount(1);
});

test('user can reset password using valid token and token cannot be reused', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
        'password' => Hash::make('OldPassword123'),
    ]);

    $token = Password::broker()->createToken($user);

    $this->get(route('panel.password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('Atur Ulang Password');

    $this->post(route('panel.password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])
        ->assertRedirect(route('panel.login'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(Hash::check('NewPassword123', $user->fresh()->password))->toBeTrue();

    // Token reuse must fail
    $this->post(route('panel.password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'AnotherPass123',
        'password_confirmation' => 'AnotherPass123',
    ])
        ->assertSessionHasErrors('email');
});
