<?php

declare(strict_types=1);

use App\Models\Couple;
use App\Models\Person;
use App\Models\User;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->user   = User::factory()->withPersonalTeam()->create();
    $this->person = Person::factory()->create([
        'team_id' => $this->user->current_team_id,
    ]);

    $this->actingAs($this->user);
});

test('guests are redirected to the login screen from people pages', function (): void {
    auth()->logout();

    $this->get(route('people.show', $this->person))
        ->assertRedirect(route('login', absolute: false));
});

test('the birthdays page renders upcoming birthdays', function (): void {
    Person::factory()->create([
        'firstname' => 'Birthday',
        'surname'   => 'Person',
        'dob'       => now()->subYears(30)->addDays(3)->toDateString(),
        'team_id'   => $this->user->current_team_id,
    ]);

    $this->get(route('people.birthdays'))
        ->assertOk()
        ->assertSee('Birthday');
});

test('a person can be shown', function (): void {
    $this->get(route('people.show', $this->person))
        ->assertOk()
        ->assertSee($this->person->firstname);
});

test('a person from another team is not shown', function (): void {
    $foreignPerson = Person::factory()->create();

    $this->get(route('people.show', $foreignPerson))
        ->assertNotFound();
});

test('person page wrappers render', function (string $route): void {
    $this->get(route($route, $this->person))->assertOk();
})->with([
    'people.ancestors'   => 'people.ancestors',
    'people.descendants' => 'people.descendants',
    'people.chart'       => 'people.chart',
    'people.history'     => 'people.history',
    'people.datasheet'   => 'people.datasheet',
    'people.timeline'    => 'people.timeline',
]);

test('creation pages require the person:create permission', function (): void {
    /** @var Tests\TestCase $this */
    $member = $this->memberWithRole('member');
    $person = Person::factory()->create([
        'team_id' => $member->current_team_id,
    ]);

    $this->actingAs($member);

    $this->get(route('people.add'))->assertForbidden();
    $this->get(route('people.add-father', $person))->assertForbidden();
    $this->get(route('people.add-mother', $person))->assertForbidden();
    $this->get(route('people.add-child', $person))->assertForbidden();
});

test('edit pages require the person:update permission', function (): void {
    /** @var Tests\TestCase $this */
    $member = $this->memberWithRole('member');
    $person = Person::factory()->create([
        'team_id' => $member->current_team_id,
    ]);

    $this->actingAs($member);

    $this->get(route('people.edit-contact', $person))->assertForbidden();
    $this->get(route('people.edit-death', $person))->assertForbidden();
    $this->get(route('people.edit-events', $person))->assertForbidden();
    $this->get(route('people.edit-family', $person))->assertForbidden();
    $this->get(route('people.edit-files', $person))->assertForbidden();
    $this->get(route('people.edit-photos', $person))->assertForbidden();
    $this->get(route('people.edit-profile', $person))->assertForbidden();
});

test('a manager can open the creation and edit pages', function (): void {
    /** @var Tests\TestCase $this */
    $manager = $this->memberWithRole('manager');
    $person  = Person::factory()->create([
        'team_id' => $manager->current_team_id,
    ]);
    $partner = Person::factory()->create([
        'team_id' => $manager->current_team_id,
    ]);
    $couple = Couple::query()->create([
        'person1_id' => $person->id,
        'person2_id' => $partner->id,
        'team_id'    => $manager->current_team_id,
    ]);

    $this->actingAs($manager);

    $this->get(route('people.add'))->assertOk();
    $this->get(route('people.add-father', $person))->assertOk();
    $this->get(route('people.add-mother', $person))->assertOk();
    $this->get(route('people.add-child', $person))->assertOk();
    $this->get(route('people.add-partner', $person))->assertOk();
    $this->get(route('people.edit-contact', $person))->assertOk();
    $this->get(route('people.edit-death', $person))->assertOk();
    $this->get(route('people.edit-events', $person))->assertOk();
    $this->get(route('people.edit-family', $person))->assertOk();
    $this->get(route('people.edit-files', $person))->assertOk();
    $this->get(route('people.edit-photos', $person))->assertOk();
    $this->get(route('people.edit-profile', $person))->assertOk();
    $this->get(route('people.edit-partner', [$person, $couple]))->assertOk();
});
