<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use MailSupportAssistant\Runner\MailAssistantRunner;
use MailSupportAssistant\Auth\SimpleSessionAuth;
use MailSupportAssistant\Support\Logger;
use MailSupportAssistant\Tools\ToolsApiClient;
use MailSupportAssistant\Web\WebApp;

final class DashboardFastShellFakeToolsApiClient extends ToolsApiClient
{
    public int $fetchConfigCalls = 0;
    public int $fetchCasesCalls = 0;

    public function __construct()
    {
        parent::__construct('https://example.invalid/api', 'standalone-test-token');
    }

    public function hasToken(): bool
    {
        return true;
    }

    public function fetchConfig(): array
    {
        $this->fetchConfigCalls++;
        throw new RuntimeException('Initial shell render must not fetch Tools config.');
    }

    public function fetchCases(array $query = []): array
    {
        $this->fetchCasesCalls++;
        throw new RuntimeException('Initial shell render must not fetch support cases.');
    }
}

final class DashboardFastShellFakeRunner extends MailAssistantRunner
{
    public int $previewMailboxMessagesCalls = 0;

    public function previewMailboxMessages(array $mailbox, int $limit = 10): array
    {
        $this->previewMailboxMessagesCalls++;
        throw new RuntimeException('Initial shell render must not preview live inbox messages.');
    }
}

function assertSameValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ' but got ' . var_export($actual, true));
    }
}

function assertTrueValue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$logFile = sys_get_temp_dir() . '/mail-assistant-dashboard-fast-shell.log';
$lastRunFile = sys_get_temp_dir() . '/mail-assistant-dashboard-fast-shell-last-run.json';
@unlink($logFile);
@unlink($lastRunFile);

$tools = new DashboardFastShellFakeToolsApiClient();
$logger = new Logger($logFile, $lastRunFile);
$runner = new DashboardFastShellFakeRunner($tools, $logger);
$app = new WebApp(new SimpleSessionAuth(), $logger, $tools, $runner);

$method = new ReflectionMethod($app, 'buildInitialDashboardPayload');
$method->setAccessible(true);
/** @var array $payload */
$payload = $method->invoke($app);

assertTrueValue(!empty($payload['deferredDashboard']), 'Initial dashboard payload should mark the heavy dashboard as deferred.');
assertSameValue(0, $tools->fetchConfigCalls, 'Initial shell render should not fetch Tools config.');
assertSameValue(0, $tools->fetchCasesCalls, 'Initial shell render should not fetch Tools support cases.');
assertSameValue(0, $runner->previewMailboxMessagesCalls, 'Initial shell render should not open live IMAP preview calls.');
assertSameValue([], $payload['config'] ?? null, 'Initial shell render should keep Tools config empty until AJAX dashboard load.');
assertSameValue('Loading Tools config and live inbox preview after page load…', $payload['ui']['config']['empty_reason'] ?? null, 'Initial shell render should explain that full dashboard data loads after page paint.');

fwrite(STDOUT, "dashboard-fast-shell-regression: ok\n");

