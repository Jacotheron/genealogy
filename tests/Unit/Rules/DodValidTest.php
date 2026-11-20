<?php

declare(strict_types=1);

use App\Rules\DodValid;
use Illuminate\Support\Facades\Validator;

uses(Tests\TestCase::class);

it('passes when empty', function (): void {
    $validator = Validator::make(
        ['dod' => null],
        ['dod' => [new DodValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('passes when dod year matches yod', function (): void {
    $validator = Validator::make(
        ['dod' => '2001-03-10', 'yod' => '2001'],
        ['dod' => [new DodValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when dod year does not match yod', function (): void {
    $validator = Validator::make(
        ['dod' => '2001-03-10', 'yod' => '2002'],
        ['dod' => [new DodValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('fails when dod is before dob', function (): void {
    $validator = Validator::make(
        [
            'dod'    => '1999-01-01',
            'person' => ['dob' => '2000-01-01'],
        ],
        ['dod' => [new DodValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when dod is after dob', function (): void {
    $validator = Validator::make(
        [
            'dod'    => '2001-01-01',
            'person' => ['dob' => '2000-01-01'],
        ],
        ['dod' => [new DodValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when dod year is before yob', function (): void {
    $validator = Validator::make(
        [
            'dod'    => '1949-01-01',
            'person' => ['yob' => 1950],
        ],
        ['dod' => [new DodValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when dod year is after yob', function (): void {
    $validator = Validator::make(
        [
            'dod'    => '2001-01-01',
            'person' => ['yob' => 1950],
        ],
        ['dod' => [new DodValid]],
    );

    expect($validator->passes())->toBeTrue();
});
