<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

class MediDeskQaCommand extends Command
{
    protected $signature = 'medidesk:qa
        {--skip-build : Skip the Vite production build}
        {--skip-style : Skip PHP Pint checks}';

    protected $description = 'Run the MediDesk automated quality assurance checks';

    public function handle(): int
    {
        $phpunit = base_path('phpunit.xml');

        if (! File::exists($phpunit)) {
            $this->error('phpunit.xml is missing. QA stopped to avoid running tests with an unknown database.');

            return self::FAILURE;
        }

        $configuration = File::get($phpunit);
        if (! str_contains($configuration, 'name="DB_CONNECTION" value="sqlite"')
            || ! str_contains($configuration, 'name="DB_DATABASE" value=":memory:"')) {
            $this->error('The test database is not configured as SQLite in-memory. QA stopped for safety.');

            return self::FAILURE;
        }

        $checks = [];
        $checks[] = $this->runCheck('Laravel automated tests', [PHP_BINARY, base_path('artisan'), 'test']);

        if (! $this->option('skip-style')) {
            $pint = base_path('vendor/bin/pint');
            if (PHP_OS_FAMILY === 'Windows' && File::exists($pint.'.bat')) {
                $pint .= '.bat';
                $checks[] = $this->runShellCheck('PHP code style (Laravel Pint)', '"'.$pint.'" --test');
            } elseif (File::exists($pint)) {
                $checks[] = $this->runCheck('PHP code style (Laravel Pint)', [PHP_BINARY, $pint, '--test']);
            } else {
                $checks[] = ['name' => 'PHP code style (Laravel Pint)', 'status' => 'SKIP', 'exit_code' => null, 'output' => 'Pint is not installed.'];
            }
        }

        if (! $this->option('skip-build')) {
            $checks[] = $this->runShellCheck('Frontend production build (Vite)', PHP_OS_FAMILY === 'Windows' ? 'npm.cmd run build' : 'npm run build');
        }

        $failed = count(array_filter($checks, fn (array $check) => $check['status'] === 'FAIL'));
        $passed = count(array_filter($checks, fn (array $check) => $check['status'] === 'PASS'));
        $skipped = count(array_filter($checks, fn (array $check) => $check['status'] === 'SKIP'));

        $report = [
            'application' => 'MediDesk',
            'generated_at' => now()->toIso8601String(),
            'environment' => app()->environment(),
            'test_database' => 'SQLite in-memory (configured in phpunit.xml)',
            'summary' => ['passed' => $passed, 'failed' => $failed, 'skipped' => $skipped, 'total' => count($checks)],
            'checks' => $checks,
            'limitations' => [
                'This runner executes the existing automated test suite, Pint and the Vite build.',
                'It does not prove every business workflow or browser interaction is correct.',
                'Browser end-to-end coverage must be added for workflows not represented in the current test suite.',
            ],
        ];

        $directory = storage_path('app/qa-reports');
        File::ensureDirectoryExists($directory);
        $filename = 'qa-'.now()->format('Ymd-His');
        File::put($directory.'/'.$filename.'.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        File::put($directory.'/'.$filename.'.html', $this->renderHtml($report));

        $this->newLine();
        $this->info("MediDesk QA: {$passed} passed, {$failed} failed, {$skipped} skipped.");
        $this->line('Reports: storage/app/qa-reports/'.$filename.'.html');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function runCheck(string $name, array $command): array
    {
        $environment = str_contains($name, 'Laravel automated tests')
            ? [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
                'DB_URL' => '',
            ]
            : null;

        return $this->runProcess($name, new Process($command, base_path(), $environment, timeout: 900));
    }

    private function runShellCheck(string $name, string $command): array
    {
        return $this->runProcess($name, Process::fromShellCommandline($command, base_path(), timeout: 900));
    }

    private function runProcess(string $name, Process $process): array
    {
        $this->components->task($name, function () use ($process): bool {
            try {
                $process->run();

                return $process->isSuccessful();
            } catch (Throwable) {
                return false;
            }
        });

        $output = trim($process->getOutput()."\n".$process->getErrorOutput());

        return [
            'name' => $name,
            'status' => $process->isSuccessful() ? 'PASS' : 'FAIL',
            'exit_code' => $process->getExitCode(),
            'output' => $output,
        ];
    }

    private function renderHtml(array $report): string
    {
        $rows = '';
        foreach ($report['checks'] as $check) {
            $name = e($check['name']);
            $status = e($check['status']);
            $output = nl2br(e($check['output']));
            $rows .= "<tr><td>{$name}</td><td><strong>{$status}</strong></td><td><pre>{$output}</pre></td></tr>";
        }

        $summary = $report['summary'];

        return '<!doctype html><html lang="en"><meta charset="utf-8"><title>MediDesk QA Report</title>'
            .'<style>body{font:15px system-ui;margin:32px;color:#172033}table{width:100%;border-collapse:collapse}td,th{padding:12px;border:1px solid #ddd;text-align:left;vertical-align:top}pre{white-space:pre-wrap;max-width:900px}h1{margin-bottom:4px}</style>'
            .'<h1>MediDesk QA Report</h1><p>'.e($report['generated_at']).'</p>'
            .'<h2>Passed: '.$summary['passed'].' | Failed: '.$summary['failed'].' | Skipped: '.$summary['skipped'].'</h2>'
            .'<table><thead><tr><th>Check</th><th>Status</th><th>Output</th></tr></thead><tbody>'.$rows.'</tbody></table></html>';
    }
}
