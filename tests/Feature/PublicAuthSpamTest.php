<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

it('routes the public login URL to the protected panel form', function (): void {
    $this->get('/login')->assertRedirect(route('panel.login'));
});

it('rejects a filled honeypot before registration or login', function (string $form, string $submit): void {
    Http::preventStrayRequests();

    $this->get(route($form))->assertOk()->assertSee('name="contact_website"', false);
    $this->from(route($form))->post(route($submit), ['contact_website' => 'not empty'])
        ->assertRedirect(route($form))
        ->assertSessionHasErrors('verification')
        ->assertSessionDoesntHaveErrors(['name', 'email']);

    $this->assertGuest();
})->with([
    'registration' => ['register', 'register.submit'],
    'login' => ['panel.login', 'panel.login.attempt'],
]);

it('requires a valid Turnstile response for the correct hostname and form before processing', function (string $form, string $submit, string $action): void {
    config(['services.turnstile' => [
        'enabled' => true,
        'site_key' => 'example-site-key',
        'secret_key' => 'example-server-key',
        'hostname' => 'actstation.net',
    ]]);

    Http::preventStrayRequests();
    Http::fake(['challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
        ->push(['success' => true, 'hostname' => 'other.example', 'action' => $action])
        ->push(['success' => true, 'hostname' => 'actstation.net', 'action' => 'other-action'])
        ->push(['success' => true, 'hostname' => 'actstation.net', 'action' => $action])
        ->push(['success' => true, 'hostname' => 'actstation.net', 'action' => $action])]);

    $this->get(route($form))->assertOk()->assertSee('data-action="'.$action.'"', false)
        ->assertSee('example-site-key')->assertDontSee('example-server-key');

    foreach ([[], ['cf-turnstile-response' => ['invalid']]] as $input) {
        $this->postJson(route($submit), $input)->assertUnprocessable()->assertJsonValidationErrors('verification');
    }
    Http::assertNothingSent();

    foreach (['wrong-host', 'wrong-action'] as $token) {
        $this->postJson(route($submit), ['cf-turnstile-response' => $token])
            ->assertUnprocessable()->assertJsonValidationErrors('verification');
    }

    // Missing account fields prove a valid challenge reached the existing controller.
    $this->postJson(route($submit), ['cf-turnstile-response' => 'valid-token'])
        ->assertUnprocessable()->assertJsonValidationErrors('email')->assertJsonMissingValidationErrors('verification');

    $this->travel(61)->seconds();
    $this->postJson(route($submit), ['cf-turnstile-response' => 'valid-token'])
        ->assertUnprocessable()->assertJsonValidationErrors('verification');
})->with([
    'registration' => ['register', 'register.submit', 'register'],
    'login' => ['panel.login', 'panel.login.attempt', 'login'],
]);

it('fails closed on provider failure or missing credentials when Turnstile is enabled', function (): void {
    config(['services.turnstile' => [
        'enabled' => true,
        'site_key' => 'example-site-key',
        'secret_key' => '',
        'hostname' => 'actstation.net',
    ]]);
    Http::preventStrayRequests();
    Http::fake(['challenges.cloudflare.com/turnstile/v0/siteverify' => Http::failedConnection()]);

    $this->postJson(route('register.submit'), ['cf-turnstile-response' => 'test-token'])
        ->assertUnprocessable()->assertJsonValidationErrors('verification');
    Http::assertNothingSent();

    config(['services.turnstile.secret_key' => 'example-server-key']);
    $this->postJson(route('register.submit'), ['cf-turnstile-response' => 'test-token'])
        ->assertUnprocessable()->assertJsonValidationErrors('verification');
    Http::assertSentCount(1);
});

it('asks for a basketball shot only after repeated attempts and checks the answer server-side', function (string $form, string $submit, string $action): void {
    $this->withSession(['auth_sports_last.'.$action => 'rotation']);
    $this->get(route($form))->assertOk()->assertDontSee('name="shot_aim"', false);
    $this->postJson(route($submit))->assertJsonValidationErrors('email');
    $this->postJson(route($submit))->assertJsonValidationErrors('email');
    $this->postJson(route($submit))->assertJsonValidationErrors('sports_challenge');

    $page = $this->get(route($form))->assertOk()->assertSee('name="shot_aim"', false)
        ->assertSee('Tembak Bola')->assertSee('data-auth-basketball', false);
    $challenge = session('auth_sports.'.$action);
    $page->assertSee($challenge['id'])->assertDontSee('data-answer', false);

    $this->postJson(route($submit), [
        'shot_id' => $challenge['id'], 'shot_aim' => 0,
    ])->assertJsonValidationErrors('sports_challenge');

    $this->withSession(['auth_sports_last.'.$action => 'rotation']);
    $this->get(route($form))->assertOk();
    $challenge = session('auth_sports.'.$action);
    $answer = ['shot_id' => $challenge['id'], 'shot_aim' => $challenge['target']];
    $this->postJson(route($submit), $answer)->assertJsonValidationErrors('email')->assertJsonMissingValidationErrors('sports_challenge');

    $this->travel(61)->seconds();
    $this->postJson(route($submit))->assertJsonValidationErrors('email');
    $this->get(route($form))->assertOk()->assertDontSee('name="shot_aim"', false);
})->with([
    'registration' => ['register', 'register.submit', 'register'],
    'login' => ['panel.login', 'panel.login.attempt', 'login'],
]);

it('keeps Turnstile mandatory when a basketball challenge is active and rejects puzzle replay', function (): void {
    config(['services.turnstile' => [
        'enabled' => true,
        'site_key' => 'example-site-key',
        'secret_key' => 'example-server-key',
        'hostname' => 'actstation.net',
    ]]);
    Http::preventStrayRequests();
    Http::fake(['challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
        'success' => true, 'hostname' => 'actstation.net', 'action' => 'register',
    ])]);

    for ($i = 0; $i < 2; $i++) {
        $this->postJson(route('register.submit'), ['cf-turnstile-response' => 'initial-'.$i])->assertJsonValidationErrors('email');
    }

    $this->withSession(['auth_sports_last.register' => 'rotation']);
    $this->get(route('register'))->assertOk()->assertSee('name="shot_aim"', false);
    $challenge = session('auth_sports.register');
    $answer = ['shot_id' => $challenge['id'], 'shot_aim' => $challenge['target']];
    $this->postJson(route('register.submit'), $answer)->assertJsonValidationErrors('verification');
    $this->postJson(route('register.submit'), $answer + ['cf-turnstile-response' => 'combined-token'])
        ->assertJsonValidationErrors('email')->assertJsonMissingValidationErrors('sports_challenge');

    $this->withSession(['auth_sports.register' => $challenge]);
    $this->postJson(route('register.submit'), $answer + ['cf-turnstile-response' => 'replay-token'])
        ->assertJsonValidationErrors('sports_challenge');
});

it('alternates basketball and image rotation without changing an active challenge on reload', function (): void {
    $this->withSession(['auth_sports_last.register' => 'basketball']);
    for ($i = 0; $i < 2; $i++) {
        $this->postJson(route('register.submit'))->assertJsonValidationErrors('email');
    }

    $this->get(route('register'))->assertOk()->assertSee('data-sports-rotation', false)
        ->assertDontSee('data-auth-basketball', false);
    $rotation = session('auth_sports.register');
    $this->get(route('register'))->assertOk()->assertSee($rotation['id']);
    $this->postJson(route('register.submit'), ['shot_id' => $rotation['id'], 'shot_aim' => $rotation['target']])
        ->assertJsonValidationErrors('sports_challenge');

    $this->get(route('register'))->assertOk()->assertSee('data-auth-basketball', false)
        ->assertDontSee('data-sports-rotation', false);
    $basketball = session('auth_sports.register');
    expect($basketball['id'])->not->toBe($rotation['id']);
    $this->postJson(route('register.submit'), ['shot_id' => $basketball['id'], 'shot_aim' => $basketball['target']])
        ->assertJsonValidationErrors('email')->assertJsonMissingValidationErrors('sports_challenge');

    $this->get(route('register'))->assertOk()->assertSee('data-sports-rotation', false);
    $rotation = session('auth_sports.register');
    $this->postJson(route('register.submit'), ['rotation_id' => $rotation['id'], 'rotation_answer' => $rotation['target']])
        ->assertJsonValidationErrors('email')->assertJsonMissingValidationErrors('sports_challenge');
});

it('rate limits repeated login posts without using the registration budget', function (): void {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson(route('panel.login.attempt'))->assertUnprocessable();
    }

    $this->postJson(route('panel.login.attempt'))->assertTooManyRequests();
    for ($i = 0; $i < 10; $i++) {
        $this->postJson(route('register.submit'))->assertUnprocessable();
    }
    $this->postJson(route('register.submit'))->assertTooManyRequests();
});
