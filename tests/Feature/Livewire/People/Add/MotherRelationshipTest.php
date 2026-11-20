<?php

declare(strict_types=1);

use App\Models\Person;
use App\Models\User;
use Livewire\Livewire;

test('a new mother can be created and linked', function (): void {
    /** @var Tests\TestCase $this */
    $owner  = User::factory()->withPersonalTeam()->create();
    $person = Person::factory()->create([
        'team_id' => $owner->current_team_id,
    ]);

    $this->actingAs($owner);

    Livewire::test('people::add.mother', ['person' => $person])
        ->set('form.firstname', 'Jane')
        ->set('form.surname', 'Doe')
        ->set('form.yob', '1952')
        ->call('saveMother')
        ->assertHasNoErrors();

    $mother = Person::query()->where('surname', 'Doe')->first();

    expect($mother)->not->toBeNull();
    expect($mother->sex)->toBe('f');
    expect($mother->team_id)->toBe($person->team_id);
    expect($person->fresh()->mother_id)->toBe($mother->id);
});

test('an existing same-team female person can be linked as mother', function (): void {
    /** @var Tests\TestCase $this */
    $owner  = User::factory()->withPersonalTeam()->create();
    $person = Person::factory()->create([
        'dob'     => '2000-01-01',
        'yob'     => 2000,
        'team_id' => $owner->current_team_id,
    ]);
    $mother = Person::factory()->create([
        'firstname' => 'Jane',
        'surname'   => 'Doe',
        'sex'       => 'f',
        'dob'       => '1950-06-01',
        'yob'       => 1950,
        'team_id'   => $owner->current_team_id,
    ]);

    $this->actingAs($owner);

    Livewire::test('people::add.mother', ['person' => $person])
        ->set('form.person_id', $mother->id)
        ->call('saveMother')
        ->assertHasNoErrors();

    expect($person->fresh()->mother_id)->toBe($mother->id);
});

test('a person from another team cannot be linked as mother by directly calling the component', function (): void {
    /** @var Tests\TestCase $this */
    $manager = $this->memberWithRole('manager');
    $person  = Person::factory()->create([
        'team_id' => $manager->current_team_id,
    ]);
    $foreignMother = Person::factory()->create(['sex' => 'f']);

    $this->actingAs($manager);

    Livewire::test('people::add.mother', ['person' => $person])
        ->set('form.person_id', $foreignMother->id)
        ->call('saveMother')
        ->assertStatus(404);

    expect($person->fresh()->mother_id)->toBeNull();
});
