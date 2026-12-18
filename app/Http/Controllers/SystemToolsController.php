<?php

namespace App\Http\Controllers;

use App\Models\MarketingSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\Process;

class SystemToolsController extends Controller
{
    private function requireAuth(Request $request): ?JsonResponse
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        return null;
    }

    public static function isTerminalEnabled(): bool
    {
        $row = MarketingSetting::where('key', 'admin_terminal_enabled')->first();
        if (!$row) {
            return false; // disabled by default for production security; enable in Business Settings when needed
        }
        return $row->is_active && $row->value === '1';
    }

    /**
     * GET /api/admin/system/status — DB migration status + Last Git update + Terminal flag.
     */
    public function status(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;

        // 1. Database & Migration Status
        $driver = DB::connection()->getDriverName();
        $dbName = DB::connection()->getDatabaseName();
        $files = glob(database_path('migrations/*.php')) ?: [];
        $allMigrations = array_map(fn ($f) => pathinfo($f, PATHINFO_FILENAME), $files);
        sort($allMigrations);

        $ran = [];
        try {
            if (Schema::hasTable('migrations')) {
                $ran = DB::table('migrations')->pluck('migration')->all();
            }
        } catch (\Throwable) {
            $ran = [];
        }

        $pending = array_values(array_diff($allMigrations, $ran));

        // 2. Last Git Update (checks project root or parent workspace root)
        $git = $this->readLastGitCommit();

        return response()->json([
            'db' => [
                'driver' => $driver,
                'database' => basename((string) $dbName),
                'total_migrations' => count($allMigrations),
                'ran_count' => count($ran),
                'pending_count' => count($pending),
                'pending' => $pending,
                'up_to_date' => count($pending) === 0,
            ],
            'git' => $git,
            'terminal_enabled' => self::isTerminalEnabled(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'checked_at' => now()->format('d M Y, h:i A'),
        ]);
    }

    /**
     * PUT /api/admin/system/terminal-toggle — Enable/Disable Live Terminal from Business Settings.
     */
    public function toggleTerminal(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $on = (bool) $data['enabled'];
        MarketingSetting::setVal('admin_terminal_enabled', $on ? '1' : '0', $on, 'system');

        return response()->json([
            'message' => $on ? 'Live Admin Terminal enabled' : 'Live Admin Terminal disabled',
            'terminal_enabled' => $on,
        ]);
    }

    /**
     * POST /api/admin/system/terminal — Execute preset or custom Laravel Artisan command.
     */
    public function runTerminal(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;

        if (!self::isTerminalEnabled()) {
            return response()->json([
                'message' => 'Live Admin Terminal is disabled in Business Settings.',
            ], 403);
        }

        $data = $request->validate([
            'preset' => ['nullable', 'string', 'max:60'],
            'command' => ['nullable', 'string', 'max:300'],
        ]);

        $presets = [
            'migrate_status' => 'php artisan migrate:status',
            'migrate_force' => 'php artisan migrate --force',
            'optimize_clear' => 'php artisan optimize:clear',
            'cache_clear' => 'php artisan cache:clear',
            'config_clear' => 'php artisan config:clear',
            'view_clear' => 'php artisan view:clear',
            'route_clear' => 'php artisan route:clear',
            'storage_link' => 'php artisan storage:link',
            'git_status' => 'git status -sb',
            'git_pull' => 'git pull',
        ];

        $rawCmd = '';
        if (!empty($data['preset']) && isset($presets[$data['preset']])) {
            $rawCmd = $presets[$data['preset']];
        } else {
            $rawCmd = trim((string) ($data['command'] ?? ''));
        }

        if ($rawCmd === '') {
            return response()->json(['message' => 'Please enter a command or click a quick button.'], 422);
        }

        // Block catastrophic destructive commands
        $lower = strtolower($rawCmd);
        $blockedPatterns = [
            'migrate:fresh', 'migrate:reset', 'migrate:refresh', 'db:wipe', 'tinker',
            'rm -rf /', 'rm -rf *', 'del /s', 'format ', 'shutdown', 'reboot', 'mkfs',
        ];
        foreach ($blockedPatterns as $bad) {
            if (str_contains($lower, $bad)) {
                return response()->json([
                    'message' => "Command containing '{$bad}' is blocked for server safety.",
                ], 422);
            }
        }

        try {
            // 1. Artisan command (explicit `php artisan ...` or `artisan ...`)
            if (preg_match('/^(?:php\s+)?artisan\s+(.+)$/i', $rawCmd, $m)) {
                $artisanCmd = trim($m[1]);
                $buffer = new BufferedOutput();
                $exitCode = Artisan::call($artisanCmd, [], $buffer);
                $output = trim($buffer->fetch());

                return response()->json([
                    'command' => 'php artisan ' . $artisanCmd,
                    'exit_code' => $exitCode,
                    'output' => $output !== '' ? $output : '(Command completed with no output)',
                    'ran_at' => now()->format('H:i:s'),
                ]);
            }

            // 2. General live server shell command (git, composer, npm, php, ls, dir, etc.)
            $process = Process::fromShellCommandline($rawCmd, base_path(), null, null, 60);
            $process->run();
            $out = trim($process->getOutput() . "\n" . $process->getErrorOutput());

            return response()->json([
                'command' => $rawCmd,
                'exit_code' => $process->getExitCode() ?? 0,
                'output' => $out !== '' ? $out : '(Command completed with no output)',
                'ran_at' => now()->format('H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'command' => $rawCmd,
                'exit_code' => 1,
                'output' => 'ERROR: ' . $e->getMessage(),
                'ran_at' => now()->format('H:i:s'),
            ], 422);
        }
    }

    private function readLastGitCommit(): array
    {
        $candidates = [base_path(), dirname(base_path())];
        $repoDir = null;
        foreach ($candidates as $dir) {
            if (is_dir($dir . DIRECTORY_SEPARATOR . '.git')) {
                $repoDir = $dir;
                break;
            }
        }

        if (!$repoDir) {
            return [
                'available' => false,
                'commit_name' => 'No Git repository detected on server',
                'hash' => '—',
                'branch' => '—',
                'date' => '—',
            ];
        }

        $escDir = escapeshellarg($repoDir);
        $logLine = trim((string) @shell_exec("git -C {$escDir} log -1 --format=\"%h|%s|%cr|%an\" 2>&1"));
        $branch = trim((string) @shell_exec("git -C {$escDir} rev-parse --abbrev-ref HEAD 2>&1"));

        $parts = explode('|', $logLine, 4);
        if (count($parts) < 2) {
            return [
                'available' => false,
                'commit_name' => 'No commits found yet',
                'hash' => '—',
                'branch' => $branch ?: '—',
                'date' => '—',
            ];
        }

        return [
            'available' => true,
            'hash' => $parts[0] ?? '—',
            'commit_name' => $parts[1] ?? 'Unknown commit',
            'date' => $parts[2] ?? '—',
            'author' => $parts[3] ?? '—',
            'branch' => $branch ?: 'main',
        ];
    }
}

