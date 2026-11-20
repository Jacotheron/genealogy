<?php

declare(strict_types=1);

use App\Rules\DobValid;
use Illuminate\Support\Facades\Validator;

uses(Tests\TestCase::class);

it('passes when empty', function (): void {
    $validator = Validator::make(
        ['dob' => null],
        ['dob' => [new DobValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('passes when dob year matches yob', function (): void {
    $validator = Validator::make(
        ['dob' => '1950-06-15', 'yob' => '1950'],
        ['dob' => [new DobValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when dob year does not match yob', function (): void {
    $validator = Validator::make(
        ['dob' => '1950-06-15', 'yob' => '1951'],
        ['dob' => [new DobValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('fails when dob is after dod', function (): void {
    $validator = Validator::make(
        [
            'dob'    => '2001-01-01',
            'person' => ['dod' => '2000-01-01'],
        ],
        ['dob' => [new DobValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when dob is before dod', function (): void {
    $validator = Validator::make(
        [
            'dob'    => '2000-01-01',
            'person' => ['dod' => '2001-01-01'],
        ],
        ['dob' => [new DobValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when dob year is after yod', function (): void {
    $validator = Validator::make(
        [
            'dob'    => '2002-01-01',
            'person' => ['yod' => 2001],
        ],
        ['dob' => [new DobValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when dob year is before yod', function (): void {
    $validator = Validator::make(
        [
            'dob'    => '2000-01-01',
            'person' => ['yod' => 2001],
        ],
        ['dob' => [new DobValid]],
    );

    expect($validator->passes())->toBeTrue();
});
