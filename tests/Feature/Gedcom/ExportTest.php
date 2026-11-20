<?php

declare(strict_types=1);

use App\Gedcom\Export\Export;
use App\Models\Couple;
use App\Models\Person;
use App\Models\User;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

test('a family is exported as GEDCOM with individuals and a family record', function (): void {
    $owner  = User::factory()->withPersonalTeam()->create();
    $father = Person::factory()->create([
        'firstname' => 'John',
        'surname'   => 'Doe',
        'sex'       => 'm',
        'dob'       => '1950-06-15',
        'team_id'   => $owner->current_team_id,
    ]);
    $mother = Person::factory()->create([
        'firstname' => 'Jane',
        'surname'   => 'Doe',
        'sex'       => 'f',
        'team_id'   => $owner->current_team_id,
    ]);
    $child = Person::factory()->create([
        'firstname' => 'Jimmy',
        'surname'   => 'Doe',
        'sex'       => 'm',
        'father_id' => $father->id,
        'mother_id' => $mother->id,
        'team_id'   => $owner->current_team_id,
    ]);

    $couple = Couple::factory()->create([
        'person1_id' => $father->id,
        'person2_id' => $mother->id,
        'team_id'    => $owner->current_team_id,
    ]);

    $gedcom = (new Export('test_tree', 'gedcom', 'Test Team'))
        ->export(new Illuminate\Database\Eloquent\Collection([$father, $mother, $child]),
            new Illuminate\Database\Eloquent\Collection([$couple]));

    expect($gedcom)->toContain('0 HEAD')
        ->and($gedcom)->toContain('1 SOUR')
        ->and($gedcom)->toContain('2 NAME Test Team')
        ->and($gedcom)->toContain('John /Doe/')
        ->and($gedcom)->toContain('Jane /Doe/')
        ->and($gedcom)->toContain('Jimmy /Doe/')
        ->and($gedcom)->toContain('2 DATE 15 JUN 1950')
        ->and($gedcom)->toContain('1 SEX M')
        ->and($gedcom)->toContain('0 TRLR');

    // The child is linked to the family and both parents are referenced.
    expect($gedcom)->toContain('1 FAMS')
        ->and($gedcom)->toContain('1 FAMC')
        ->and($gedcom)->toContain('1 HUSB')
        ->and($gedcom)->toContain('1 WIFE')
        ->and($gedcom)->toContain('1 CHIL');
});

test('an empty team exports only header and trailer', function (): void {
    User::factory()->withPersonalTeam()->create();

    $gedcom = (new Export('empty_tree', 'gedcom', 'Empty Team'))
        ->export(new Illuminate\Database\Eloquent\Collection([]),
            new Illuminate\Database\Eloquent\Collection([]));

    expect($gedcom)->toContain('0 HEAD')
        ->and($gedcom)->toContain('0 TRLR')
        ->and($gedcom)->not->toContain('INDI');
});
