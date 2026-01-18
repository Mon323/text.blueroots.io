<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\E2E\ConfigLoader;
use App\Services\E2E\BrowserController;
use Illuminate\Support\Facades\DB;

class E2ESetupCheck extends Command
{
    protected $signature = 'test:e2e:setup-check';
    protected $description = 'Verify E2E testing environment is configured correctly';

    public function handle()
    {
        $this->info("E2E Testing Setup Check");
        $this->newLine();

        $checks = [
            'Config File' => $this->checkConfig(),
            'Test Account' => $this->checkTestAccount(),
            'Database Tables' => $this->checkDatabaseTables(),
            'Storage Directory' => $this->checkStorage(),
            'Playwright Service' => $this->checkPlaywrightService(),
            'Laravel Scheduler' => $this->checkLaravelScheduler(),
        ];

        $this->table(
            ['Check', 'Status'],
            collect($checks)->map(fn($status, $check) => [
                $check,
                $status ? '✓ Pass' : '✗ Fail'
            ])->toArray()
        );

        $allPassed = collect($checks)->every(fn($status) => $status);

        $this->newLine();
        if ($allPassed) {
            $this->info("✓ All checks passed! Ready to run tests.");
            return 0;
        } else {
            $this->error("✗ Some checks failed. Please fix before running tests.");
            return 1;
        }
    }

    private function checkConfig(): bool
    {
        try {
            $configPath = base_path('tests/e2e.config.json');
            ConfigLoader::load($configPath);
            return true;
        } catch (\Exception $e) {
            $this->error("  Error: " . $e->getMessage());
            return false;
        }
    }

    private function checkTestAccount(): bool
    {
        try {
            $configPath = base_path('tests/e2e.config.json');
            $config = ConfigLoader::load($configPath);
            $email = $config['test_account']['email'];
            $user = \App\Models\User::where('email', $email)->first();
            return $user !== null;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkDatabaseTables(): bool
    {
        try {
            return DB::table('test_runs')->exists() || true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkStorage(): bool
    {
        $path = storage_path('app/tests');
        if (!is_dir($path)) {
            @mkdir($path, 0755, true);
        }
        return is_dir($path) && is_writable($path);
    }

    private function checkPlaywrightService(): bool
    {
        try {
            return BrowserController::isServiceAvailable();
        } catch (\Exception $e) {
            $this->warn("  Playwright service not running (start with: docker compose up playwright-service)");
            return false;
        }
    }

    private function checkLaravelScheduler(): bool
    {
        // Check if E2E commands are scheduled
        $schedule = app()->make(\Illuminate\Console\Scheduling\Schedule::class);
        $events = $schedule->events();

        $hasE2ETest = false;
        $hasCleanup = false;

        foreach ($events as $event) {
            $command = $event->command ?? '';
            if (str_contains($command, 'test:e2e')) {
                $hasE2ETest = true;
            }
            if (str_contains($command, 'test:e2e:cleanup')) {
                $hasCleanup = true;
            }
        }

        return $hasE2ETest && $hasCleanup;
    }
}
