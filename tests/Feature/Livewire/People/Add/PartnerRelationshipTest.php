<?php

declare(strict_types=1);

use App\Models\Couple;
use App\Models\Person;
use App\Models\User;
use Livewire\Livewire;

test('a new partner can be created and coupled', function (): void {
    /** @var Tests\TestCase $this */
    $owner  = User::factory()->withPersonalTeam()->create();
    $person = Person::factory()->create([
        // Living person, so YobValid has no year-of-death to compare against.
        'dod'     => null,
        'yod'     => null,
        'team_id' => $owner->current_team_id,
    ]);

    $this->actingAs($owner);

    Livewire::test('people::add.partner', ['person' => $person])
        ->set('form.firstname', 'Jane')
        ->set('form.surname', 'Doe')
        ->set('form.sex', 'f')
        ->set('form.yob', '1980')
        ->set('date_start', '2005-06-01')
        ->set('is_married', true)
        ->call('savePartner')
        ->assertHasNoErrors();

    $partner = Person::query()->where('surname', 'Doe')->first();

    expect($partner)->not->toBeNull();
    expect($partner->sex)->toBe('f');
    expect($partner->team_id)->toBe($person->team_id);

    $couple = Couple::query()->where('person2_id', $partner->id)->first();

    expect($couple)->not->toBeNull();
    expect($couple->person1_id)->toBe($person->id);
    expect($couple->date_start)->not->toBeNull();
    expect($couple->date_start->toDateString())->toBe('2005-06-01');
    expect($couple->is_married)->toBeTrue();
    expect($couple->has_ended)->toBeFalse();
});

test('an existing same-team person can be linked as partner', function (): void {
    /** @var Tests\TestCase $this */
    $owner  = User::factory()->withPersonalTeam()->create();
    $person = Person::factory()->create([
        'dob'     => '2000-01-01',
        'yob'     => 2000,
        'team_id' => $owner->current_team_id,
    ]);
    $partner = Person::factory()->create([
        'firstname' => 'Jane',
        'surname'   => 'Doe',
        'sex'       => 'f',
        'dob'       => '1975-03-01',
        'yob'       => 1975,
        'team_id'   => $owner->current_team_id,
    ]);

    $this->actingAs($owner);

    Livewire::test('people::add.partner', ['person' => $person])
        ->set('form.person_id', $partner->id)
        ->call('savePartner')
        ->assertHasNoErrors();

    $couple = Couple::query()->first();

    expect($couple)->not->toBeNull();
    expect($couple->person1_id)->toBe($person->id);
    expect($couple->person2_id)->toBe($partner->id);
});

test('a date end requires the relation to have ended', function (): void {
    /** @var Tests\TestCase $this */
    $owner  = User::factory()->withPersonalTeam()->create();
    $person = Person::factory()->create([
        'team_id' => $owner->current_team_id,
    ]);
    $partner = Person::factory()->create([
        'sex'     => 'f',
        'team_id' => $owner->current_team_id,
    ]);

    $this->actingAs($owner);

    Livewire::test('people::add.partner', ['person' => $person])
        ->set('form.person_id', $partner->id)
        ->set('date_end', '2010-01-01')
        ->set('has_ended', false)
        ->call('savePartner')
        ->assertHasErrors(['has_ended']);

    expect(Couple::query()->count())->toBe(0);
});

test('a person from another team cannot be linked as partner by directly calling the component', function (): void {
    /** @var Tests\TestCase $this */
    $manager = $this->memberWithRole('manager');
    $person  = Person::factory()->create([
        'dob'     => '2000-01-01',
        'yob'     => 2000,
        'team_id' => $manager->current_team_id,
    ]);
    $foreignPartner = Person::factory()->create(['sex' => 'f']);

    $this->actingAs($manager);

    Livewire::test('people::add.partner', ['person' => $person])
        ->set('form.person_id', $foreignPartner->id)
        ->call('savePartner')
        ->assertStatus(404);

    expect(Couple::query()->count())->toBe(0);
});
