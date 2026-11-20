<?php

declare(strict_types=1);

use App\Rules\YodValid;
use Illuminate\Support\Facades\Validator;

uses(Tests\TestCase::class);

it('passes when empty', function (): void {
    $validator = Validator::make(
        ['yod' => null],
        ['yod' => [new YodValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('passes when yod year matches dod', function (): void {
    $validator = Validator::make(
        ['yod' => '2001', 'dod' => '2001-03-10'],
        ['yod' => [new YodValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when yod year does not match dod', function (): void {
    $validator = Validator::make(
        ['yod' => '2002', 'dod' => '2001-03-10'],
        ['yod' => [new YodValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('fails when yod is before dob', function (): void {
    $validator = Validator::make(
        [
            'yod'    => '1999',
            'person' => ['dob' => '2000-01-01'],
        ],
        ['yod' => [new YodValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when yod is after dob', function (): void {
    $validator = Validator::make(
        [
            'yod'    => '2001',
            'person' => ['dob' => '2000-01-01'],
        ],
        ['yod' => [new YodValid]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when yod is before yob', function (): void {
    $validator = Validator::make(
        [
            'yod'    => '1999',
            'person' => ['yob' => 2000],
        ],
        ['yod' => [new YodValid]],
    );

    expect($validator->fails())->toBeTrue();
});

it('passes when yod is after yob', function (): void {
    $validator = Validator::make(
        [
            'yod'    => '2001',
            'person' => ['yob' => 2000],
        ],
        ['yod' => [new YodValid]],
    );

    expect($validator->passes())->toBeTrue();
});
