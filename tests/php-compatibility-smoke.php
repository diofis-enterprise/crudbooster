<?php

// Standalone smoke test, no Laravel or database. Run in a reviewed package checkout.
require __DIR__.'/../src/helpers/PhpCompatibility.php';

use crocodicstudio\crudbooster\helpers\PhpCompatibility;

error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
    return false;
});

function same($expected, $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException('Unexpected result: '.var_export($actual, true));
    }
}

class SmokeObject
{
    public function __wakeup(): void
    {
        throw new RuntimeException('Unexpected object hydration');
    }
}

same(null, PhpCompatibility::legacyLabels(null));
same(null, PhpCompatibility::legacyLabels(123));
same(null, PhpCompatibility::legacyLabels('ordinary text'));
same(null, PhpCompatibility::legacyLabels('a:broken'));
same(null, PhpCompatibility::legacyLabels('b:1;'));
same(null, PhpCompatibility::legacyLabels(serialize(new SmokeObject())));
same('A, B', PhpCompatibility::legacyLabels(serialize([['label' => 'A'], ['label' => 'B']])));
same('A', PhpCompatibility::legacyLabels(serialize([['label' => 'A'], new SmokeObject(), 2, ['label' => ['nested']]])));
same('', PhpCompatibility::multitext(null));
same('', PhpCompatibility::multitext(''));
same('', PhpCompatibility::multitext([]));
same('a||b', PhpCompatibility::multitext(['a', '', 'b']));
same('a|b', PhpCompatibility::multitext([4 => 'a', 7 => 'b']));
foreach (['not an array', [['nested']]] as $invalid) {
    try {
        PhpCompatibility::multitext($invalid);
        throw new RuntimeException('Malformed multitext accepted');
    } catch (InvalidArgumentException $expected) {
        // Invalid input must fail, not be silently converted into empty data.
    }
}
echo '15 compatibility smoke checks passed on PHP '.PHP_VERSION.PHP_EOL;
