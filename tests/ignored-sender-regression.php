<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use MailSupportAssistant\Runner\MailAssistantRunner;
use MailSupportAssistant\Support\Logger;
use MailSupportAssistant\Tools\ToolsApiClient;

function assertSameValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ' but got ' . var_export($actual, true));
    }
}

$logFile = sys_get_temp_dir() . '/mail-assistant-ignored-sender.log';
$lastRunFile = sys_get_temp_dir() . '/mail-assistant-ignored-sender-last-run.json';
@unlink($logFile);
@unlink($lastRunFile);

$runner = new MailAssistantRunner(
    new ToolsApiClient('https://example.invalid/api', 'standalone-test-token'),
    new Logger($logFile, $lastRunFile)
);

$reflection = new ReflectionClass($runner);
$method = $reflection->getMethod('evaluateIgnoredSender');
$method->setAccessible(true);

$result = $method->invoke($runner, [
    'defaults' => [
        'ignored_senders' => [
            [
                'email' => 'ignoreme@example.test',
                'label' => 'Ignore Me <ignoreme@example.test>',
            ],
        ],
    ],
], [
    'from' => 'Ignore Me <ignoreme@example.test>',
]);

assertSameValue(true, (bool) ($result['skip'] ?? false), 'Ignored sender config should trigger a skip decision.');
assertSameValue('ignoreme@example.test', $result['email'] ?? null, 'Ignored sender email should be normalized from display text.');

fwrite(STDOUT, "ignored-sender-regression: ok\n");

