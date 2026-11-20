<?php

declare(strict_types=1);

use App\Models\Person;
use App\Models\User;
use Livewire\Livewire;

test('a new father can be created and linked', function (): void {
    /** @var Tests\TestCase $this */
    $owner  = User::factory()->withPersonalTeam()->create();
    $person = Person::factory()->create([
        'team_id' => $owner->current_team_id,
    ]);

    $this->actingAs($owner);

    Livewire::test('people::add.father', ['person' => $person])
        ->set('form.firstname', 'John')
        ->set('form.surname', 'Doe')
        ->set('form.yob', '1950')
        ->call('saveFather')
        ->assertHasNoErrors();

    $father = Person::query()->where('surname', 'Doe')->first();

    expect($father)->not->toBeNull();
    expect($father->sex)->toBe('m');
    expect($father->team_id)->toBe($person->team_id);
    expect($person->fresh()->father_id)->toBe($father->id);
});

test('an existing same-team male person can be linked as father', function (): void {
    /** @var Tests\TestCase $this */
    $owner  = User::factory()->withPersonalTeam()->create();
    $person = Person::factory()->create([
        'dob'     => '2000-01-01',
        'yob'     => 2000,
        'team_id' => $owner->current_team_id,
    ]);
    $father = Person::factory()->create([
        'firstname' => 'John',
        'surname'   => 'Doe',
        'sex'       => 'm',
        'dob'       => '1950-06-01',
        'yob'       => 1950,
        'team_id'   => $owner->current_team_id,
    ]);

    $this->actingAs($owner);

    Livewire::test('people::add.father', ['person' => $person])
        ->set('form.person_id', $father->id)
        ->call('saveFather')
        ->assertHasNoErrors();

    expect($person->fresh()->father_id)->toBe($father->id);
});

test('a person from another team cannot be linked as father by directly calling the component', function (): void {
    /** @var Tests\TestCase $this */
    $manager = $this->memberWithRole('manager');
    $person  = Person::factory()->create([
        'team_id' => $manager->current_team_id,
    ]);
    $foreignFather = Person::factory()->create(['sex' => 'm']);

    $this->actingAs($manager);

    Livewire::test('people::add.father', ['person' => $person])
        ->set('form.person_id', $foreignFather->id)
        ->call('saveFather')
        ->assertStatus(404);

    expect($foreignFather->fresh()->firstname)->toBe($foreignFather->firstname);
    expect($person->fresh()->father_id)->toBeNull();
});
