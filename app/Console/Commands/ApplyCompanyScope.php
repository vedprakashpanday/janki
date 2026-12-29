<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ApplyCompanyScope extends Command
{
    protected $signature = 'app:apply-company-scope {--apply : Actually write changes (default is dry-run preview)}';
    protected $description = 'Attach HasCompanyScope trait to business models and upgrade single-company locks in controllers to multi-company.';

    // Auth / identity / map models jin par global scope NAHI lagana hai
    private array $excludedModels = [
        'User',
        'SuperAdmin',
        'Director',
        'Employee',
        'Member',
        'Company',
        'ServiceRecord',
        'EmployeeLogin',
        'MapEntity',
        'tbl_bank_details',
        'Notice',
        'BankDetail',
        'EmployeeBankDetail',
    ];


    // Jin models me company_id NULL = Global hota hai
    private array $nullableCompanyModels = [
        'Ledger',
        'Notice',
        'LetterheadTemplate',
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $this->info($apply ? '=== APPLY MODE (Writing changes with php -l safety) ===' : '=== DRY-RUN PREVIEW (No files modified) ===');

        $this->processModels($apply);
        $this->processControllers($apply);

        if (!$apply) {
            $this->warn("\nPreview complete. Changes apply karne ke liye run karein:\n  php artisan app:apply-company-scope --apply");
        } else {
            $this->info("\nAll changes applied & verified with php -l! Run: php artisan optimize:clear");
        }

        return self::SUCCESS;
    }

    private function processModels(bool $apply): void
    {
        $this->line("\n--- 1. MODELS (HasCompanyScope Trait) ---");
        $count = 0;

        foreach (glob(app_path('Models/*.php')) as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $this->excludedModels, true)) {
                continue;
            }

            $cls = 'App\\Models\\' . $name;
            if (!class_exists($cls)) continue;

            try {
                $m = new $cls;
                if (!method_exists($m, 'getTable') || !\Illuminate\Support\Facades\Schema::hasColumn($m->getTable(), 'company_id')) {
                    continue;
                }
            } catch (\Throwable $e) {
                continue;
            }

            $content = file_get_contents($file);
            if (str_contains($content, 'HasCompanyScope')) {
                continue;
            }

            $updated = preg_replace(
                '/(namespace\s+App\\\\Models;\s*)/',
                "$1\nuse App\\Traits\\HasCompanyScope;",
                $content,
                1
            );

            $extraProp = in_array($name, $this->nullableCompanyModels, true)
                ? "\n    protected static bool \$allowNullCompany = true;"
                : '';

            $updated = preg_replace(
                '/(class\s+' . preg_quote($name, '/') . '\s+extends\s+[\w\\\\]+\s*\{)/',
                "$1\n    use HasCompanyScope;{$extraProp}",
                $updated,
                1
            );

            if ($updated && $updated !== $content) {
                $count++;
                $this->line("  [MODEL] {$name}.php" . ($extraProp ? ' (nullable global)' : ''));
                if ($apply) {
                    $this->safeWrite($file, $content, $updated);
                }
            }
        }

        $this->info("Models to update: {$count}");
    }

    private function processControllers(bool $apply): void
    {
        $this->line("\n--- 2. CONTROLLERS (Single-company -> Multi-company) ---");
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Http/Controllers')));
        $count = 0;

        foreach ($files as $fileInfo) {
            if ($fileInfo->getExtension() !== 'php') continue;
            $file = $fileInfo->getPathname();
            if (basename($file) === 'Controller.php') continue;

            $content = file_get_contents($file);
            $updated = $content;

            // 1. ->where('company_id', $context->company_id) / ->where('tbl.company_id', $context->company_id)
            $updated = preg_replace(
                '/->where\(\s*([\'"])([a-zA-Z0-9_.]*company_id)\1\s*,\s*\$context->company_id\s*\)/',
                '->whereIn($1$2$1, $this->getAllowedCompanyIds($context) ?: [0])',
                $updated
            );

            // 2. ->where('id', $context->company_id) on Company queries
            $updated = preg_replace(
                '/->where\(\s*([\'"])(id|companies\.id)\1\s*,\s*\$context->company_id\s*\)/',
                '->whereIn($1$2$1, $this->getAllowedCompanyIds($context) ?: [0])',
                $updated
            );

            // 3. $model->company_id != $context->company_id
            $updated = preg_replace(
                '/(\$[a-zA-Z0-9_]+->company_id)\s*!=\s*\$context->company_id/',
                '!$this->isCompanyAllowed($context, $1)',
                $updated
            );

            if ($updated && $updated !== $content) {
                $count++;
                $rel = str_replace(base_path() . '/', '', $file);
                $this->line("  [CTRL]  {$rel}");
                if ($apply) {
                    $this->safeWrite($file, $content, $updated);
                }
            }
        }

        $this->info("Controllers to update: {$count}");
    }

    private function safeWrite(string $file, string $backup, string $updated): void
    {
        file_put_contents($file, $updated);
        exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            file_put_contents($file, $backup);
            $this->error("  [ROLLBACK] Syntax error in {$file}: " . implode(' ', $out));
        }
    }
}
