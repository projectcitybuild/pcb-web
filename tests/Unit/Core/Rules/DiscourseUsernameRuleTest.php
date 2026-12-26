<?php

use App\Core\Rules\DiscourseUsernameRule;
use Illuminate\Support\Facades\Validator;

it('accepts a valid username', function (string $username) {
    expect((new DiscourseUsernameRule)->passes('username', $username))->toBeTrue();
})->with([
    'minimum length of 4' => ['abcd'],
    'maximum length of 20' => ['abcdefghijklmnopqrst'],
    'letters, digits, dots, dashes and underscores' => ['ab-cd.123_ABC-xYz'],
    'leading digit' => ['1abc'],
    'leading underscore' => ['_abc'],
    'trailing digit' => ['abc9'],
]);

it('rejects an invalid username with the reason', function (string $username, string $message) {
    $validator = Validator::make(['username' => $username], ['username' => new DiscourseUsernameRule]);

    expect($validator->errors()->get('username'))->toBe([$message]);
})->with([
    'shorter than 4 characters' => ['abc', 'Your username is too short'],
    'longer than 20 characters' => ['abcdefghijklmnopqrstu', 'Your username is too long'],
    'pipe character' => ['abc|', 'Username must only include numbers, letters, dashes, and underscores'],
    'hash character' => ['a#bc', 'Username must only include numbers, letters, dashes, and underscores'],
    'space' => ['abc xyz', 'Username must only include numbers, letters, dashes, and underscores'],
    'accented letter' => ['abcö', 'Username must only include numbers, letters, dashes, and underscores'],
    'CJK character' => ['abc象', 'Username must only include numbers, letters, dashes, and underscores'],
    'leading dot' => ['.abc', 'Usernames must begin with a letter, a number or an underscore'],
    'leading dash' => ['-abc', 'Usernames must begin with a letter, a number or an underscore'],
    'trailing underscore' => ['abc_', 'Usernames must end with a letter or a number'],
    'trailing dot' => ['abc.', 'Usernames must end with a letter or a number'],
    'trailing dash' => ['abc-', 'Usernames must end with a letter or a number'],
    'repeated underscores' => ['a__bc', 'Usernames must not contain a sequence of 2 or more special chars (.-_)'],
    'repeated dots' => ['a..bc', 'Usernames must not contain a sequence of 2 or more special chars (.-_)'],
    'mixed repeated specials' => ['a-.bc', 'Usernames must not contain a sequence of 2 or more special chars (.-_)'],
    'json extension' => ['abc.json', 'Usernames must not end with a confusing suffix like .json or .png etc.'],
    'uppercase png extension' => ['abc.PNG', 'Usernames must not end with a confusing suffix like .json or .png etc.'],
]);

it('rejects a blank username', function () {
    expect((new DiscourseUsernameRule)->passes('username', ''))->toBeFalse();
});
