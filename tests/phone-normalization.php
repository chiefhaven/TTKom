<?php

$config = ['country_code_phone' => '265'];
require_once dirname(__DIR__) . '/system/autoload/Lang.php';

$cases = [
    ['099 123 4567', '265991234567'],
    ['(099) 123-4567', '265991234567'],
    ['+265 099 123 4567', '265991234567'],
    ['00265 (0)99 123 4567', '265991234567'],
    ['265 99 123 4567', '265991234567'],
    ['+1 (202) 555-0123', '12025550123'],
    ['99.123.4567', '265991234567'],
    ['---', ''],
    ['', ''],
];

foreach ($cases as [$input, $expected]) {
    $actual = Lang::normalizePhoneNumber($input);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL $input: expected $expected, got $actual\n");
        exit(1);
    }
}

echo "PASS phone normalization\n";
