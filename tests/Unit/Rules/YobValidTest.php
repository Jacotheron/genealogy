<?php

declare(strict_types=1);

use App\Rules\YobValid;
use Illuminate\Support\Facades\Validator;

uses(Tests\TestCase::class);

it('passes when empty', function (): void {
    $validator = Validator::make(
        ['yob' => null],
        ['yob' => [new YobValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('passes when yob year matches dob', function (): void {
    $validator = Validator::make(
        ['yob' => '1950', 'dob' => '1950-06-15'],
        ['yob' => [new YobValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when yob year does not match dob', function (): void {
    $validator = Validator::make(
        ['yob' => '1951', 'dob' => '1950-06-15'],
        ['yob' => [new YobValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('fails when yob is after dod', function (): void {
    $validator = Validator::make(
        [
            'yob'    => '2002',
            'person' => ['dod' => '2001-01-01'],
        ],
        ['yob' => [new YobValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when yob is before dod', function (): void {
    $validator = Validator::make(
        [
            'yob'    => '2000',
            'person' => ['dod' => '2001-01-01'],
        ],
        ['yob' => [new YobValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when yob is after yod', function (): void {
    $validator = Validator::make(
        [
            'yob'    => '2002',
            'person' => ['yod' => 2001],
        ],
        ['yob' => [new YobValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when yob is before yod', function (): void {
    $validator = Validator::make(
        [
            'yob'    => '2000',
            'person' => ['yod' => 2001],
        ],
        ['yob' => [new YobValid]],
    );

    expect($validator->passes())->toBeTrue();
});
