<?php

require __DIR__.'/../src/helpers/RuntimeCompatibility.php';

use crocodicstudio\crudbooster\helpers\RuntimeCompatibility as Runtime;

error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
    return false;
});

$checks = 0;
function same($expected, $actual): void
{
    global $checks;
    if ($expected !== $actual) {
        throw new RuntimeException('Unexpected result: '.var_export($actual, true));
    }
    $checks++;
}
function invalid(callable $callback): void
{
    global $checks;
    try {
        $callback();
        throw new RuntimeException('Malformed input accepted');
    } catch (InvalidArgumentException $expected) {
        $checks++;
    }
}
class RuntimeSmokeObject
{
    public function __wakeup(): void
    {
        throw new RuntimeException('Unexpected object hydration');
    }
}

same('BearerABC', Runtime::bearerToken('Bearer BearerABC'));
same('aaaAAA', Runtime::bearerToken('bearer aaaAAA'));
same('ab._~+/-=', Runtime::bearerToken('Bearer  ab._~+/-='));
foreach ([null, [], '', 'Bearer ', 'Basic token', 'token', 'Bearer token extra', "Bearer token\n", 'Bearer x,y'] as $value) {
    same(null, Runtime::bearerToken($value));
}
same(true, Runtime::userAgentAllowed([], null));
same(true, Runtime::userAgentAllowed(null, null));
same(true, Runtime::userAgentAllowed(['Android'], 'android phone'));
same(false, Runtime::userAgentAllowed(['Android'], null));
same(false, Runtime::userAgentAllowed(['Android'], 'Other'));
same(false, Runtime::userAgentAllowed('Android', 'Android'));
same(false, Runtime::userAgentAllowed(['Android', ''], 'Android'));
same(false, Runtime::userAgentAllowed([[]], 'Android'));
same([], Runtime::attachmentPaths(null));
same([], Runtime::attachmentPaths(''));
same(['report.pdf'], Runtime::attachmentPaths(['report.pdf']));
invalid(fn () => Runtime::attachmentPaths('report.pdf'));
invalid(fn () => Runtime::attachmentPaths([null]));
invalid(fn () => Runtime::attachmentPaths([' ']));
same([], Runtime::queuedAttachments(null));
same([], Runtime::queuedAttachments(''));
same([], Runtime::queuedAttachments('a:0:{}'));
same(['a.pdf', 'b.xlsx'], Runtime::queuedAttachments(serialize(['a.pdf', 'b.xlsx'])));
foreach (['a:broken', 'b:0;', serialize(new RuntimeSmokeObject()), serialize([new RuntimeSmokeObject()]), serialize([['nested']])] as $value) {
    invalid(fn () => Runtime::queuedAttachments($value));
}
echo $checks.' runtime compatibility smoke checks passed on PHP '.PHP_VERSION.PHP_EOL;
