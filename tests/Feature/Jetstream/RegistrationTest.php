<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Laravel\Fortify\Features;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

// Registration is strictly invite only: the register screen and the register
// endpoint both require a team invitation matching the submitted email + token.
beforeEach(function (): void {
    if (! Features::enabled(Features::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    $owner            = User::factory()->withPersonalTeam()->create();
    $this->team       = Team::factory()->create(['user_id' => $owner->id]);
    $this->invitation = $this->team->teamInvitations()->create([
        'email' => 'invitee@example.com',
        'role'  => 'admin',
    ]);
});

test('registration screen is forbidden without an invitation', function (): void {
    $this->get('/register')->assertForbidden();

    $this->get('/register?email=invitee@example.com')->assertForbidden();

    $this->get('/register?email=invitee@example.com&token=invalid-token')->assertForbidden();
});

test('registration screen can be rendered with a valid invitation', function (): void {
    $response = $this->get('/register?email=invitee@example.com&token=' . $this->invitation->token);

    $response->assertStatus(200);
});

test('new users can register via a team invitation', function (): void {
    $response = $this->post('/register', [
        'surname'               => 'Invitee',
        'email'                 => 'invitee@example.com',
        'password'              => 'password',
        'password_confirmation' => 'password',
        'language'              => 'en',
        'timezone'              => 'UTC',
        'terms'                 => true,
        'token'                 => $this->invitation->token,
    ]);

    $this->assertAuthenticated();

    $user = User::query()->where('email', 'invitee@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->surname)->toBe('Invitee');
    expect($user->hasVerifiedEmail())->toBeTrue();
    expect($user->current_team_id)->toBe($this->team->id);
    expect($this->team->fresh()->users)->toHaveCount(1);

    // The invitation is consumed so it cannot be reused.
    expect(TeamInvitation::query()->find($this->invitation->id))->toBeNull();

    $response->assertRedirect('/search');
});

test('registration is rejected without a matching invitation token', function (): void {
    $response = $this->post('/register', [
        'surname'               => 'Invitee',
        'email'                 => 'invitee@example.com',
        'password'              => 'password',
        'password_confirmation' => 'password',
        'language'              => 'en',
        'timezone'              => 'UTC',
        'terms'                 => true,
        'token'                 => 'invalid-token',
    ]);

    $response->assertSessionHasErrors('email');

    expect(User::query()->where('email', 'invitee@example.com')->exists())->toBeFalse();
});
