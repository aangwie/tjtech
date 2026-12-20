<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class SystemController extends Controller
{
    public function index()
    {
        // Check if git is available
        $currentVersion = $this->getVersion();
        $setting = SiteSetting::first();

        return view('system.update', compact('currentVersion', 'setting'));
    }

    public function saveToken(Request $request)
    {
        $request->validate([
            'github_token' => 'required|string|starts_with:github_pat_',
        ]);

        $setting = SiteSetting::first();
        if (! $setting) {
            $setting = SiteSetting::create([]);
        }

        $setting->update(['github_token' => $request->github_token]);

        return back()->with('success', 'Token GitHub berhasil disimpan.');
    }

    private function getVersion()
    {
        try {
            // Check if .git folder exists
            if (! is_dir(base_path('.git'))) {
                return 'Manual Upload (No Git)';
            }

            return $this->runCommand('git log -1 --format="%h - %s (%cd)" --date=short');
        } catch (\Exception $e) {
            return 'Version Unknown';
        }
    }

    public function update(Request $request)
    {
        $log = [];

        // Get Token from DB first, then Env
        $setting = SiteSetting::first();
        $githubToken = $setting ? $setting->github_token : env('GITHUB_TOKEN');

        $githubRepo = env('GITHUB_REPO', 'aangwie/tjtech'); // default repo
        $branch = env('GITHUB_BRANCH', 'main');

        // Validasi ketat agar tidak bisa dipakai untuk command injection.
        $branchPattern = '/^[A-Za-z0-9._\-\/]+$/';
        $repoPattern = '/^[A-Za-z0-9._\-]+\/[A-Za-z0-9._\-]+$/';

        if (! preg_match($repoPattern, (string) $githubRepo)) {
            return back()->with(['status' => 'error', 'message' => 'GITHUB_REPO tidak valid.', 'log' => 'Format repo harus owner/repo.']);
        }
        if (! preg_match($branchPattern, (string) $branch)) {
            return back()->with(['status' => 'error', 'message' => 'GITHUB_BRANCH tidak valid.', 'log' => 'Branch mengandung karakter terlarang.']);
        }

        // If no .git folder, try to initialize it
        if (! is_dir(base_path('.git'))) {
            if (empty($githubToken)) {
                return back()->with([
                    'status' => 'warning',
                    'message' => 'Git tidak tersedia dan Token belum diset.',
                    'log' => "Project tidak memiliki .git folder.\n\nHarap masukkan GitHub Personal Access Token (PAT) pada form di atas untuk melanjutkan.",
                ]);
            }

            // Initialize git with token
            try {
                $log[] = '>>> INITIALIZING GIT...';
                $this->runCommandSafe(['git', 'init']);
                $remoteUrl = "https://{$githubToken}@github.com/{$githubRepo}.git";
                $this->runCommandSafe(['git', 'remote', 'add', 'origin', $remoteUrl]);
                $this->runCommandSafe(['git', 'fetch', 'origin']);
                $this->runCommandSafe(['git', 'checkout', '-f', "origin/{$branch}"]);
                $this->runCommandSafe(['git', 'branch', '-M', $branch]);
                $this->runCommandSafe(['git', 'reset', '--hard', "origin/{$branch}"]);
                $log[] = 'Git repository initialized successfully!';
            } catch (\Exception $e) {
                return back()->with([
                    'status' => 'error',
                    'message' => 'Gagal inisialisasi git repository.',
                    'log' => $e->getMessage(),
                ]);
            }
        }

        try {
            // Update remote URL with token if available (for authentication)
            if (! empty($githubToken)) {
                $remoteUrl = "https://{$githubToken}@github.com/{$githubRepo}.git";
                $this->runCommandSafe(['git', 'remote', 'set-url', 'origin', $remoteUrl]);
            }

            // 1. GIT FETCH
            $log[] = '>>> FETCHING REMOTE DATA...';
            $this->runCommandSafe(['git', 'fetch', 'origin', $branch]);

            // 2. COMPARE VERSIONS
            $localInfo = $this->runCommandSafe(['git', 'log', '-1', '--format=%h - %s (%cd)', '--date=short', 'HEAD']);
            $remoteInfo = $this->runCommandSafe(['git', 'log', '-1', '--format=%h - %s (%cd)', '--date=short', "origin/{$branch}"]);

            $localHash = trim($this->runCommandSafe(['git', 'rev-parse', 'HEAD']));
            $remoteHash = trim($this->runCommandSafe(['git', 'rev-parse', "origin/{$branch}"]));

            $log[] = '--------------------------------------------------';
            $log[] = 'LOCAL  : '.$localInfo;
            $log[] = 'REMOTE : '.$remoteInfo;
            $log[] = '--------------------------------------------------';

            if ($localHash === $remoteHash) {
                return back()->with([
                    'status' => 'info',
                    'message' => 'Sistem Anda sudah menggunakan versi terbaru.',
                    'log' => implode("\n", $log),
                ]);
            }

            $log[] = '>>> UPDATE AVAILABLE. STARTING PROCESS...';

            // 3. RESET TO REMOTE (Force Pull)
            $resetOutput = $this->runCommandSafe(['git', 'reset', '--hard', "origin/{$branch}"]);
            $log[] = ">>> GIT RESET:\n".$resetOutput;

            // 4. MIGRATION & OPTIMIZATION
            $log[] = '>>> MIGRATING DATABASE...';
            $log[] = $this->runCommandSafe([PHP_BINARY, 'artisan', 'migrate', '--force']);

            $log[] = '>>> CLEARING CACHE...';
            $log[] = $this->runCommandSafe([PHP_BINARY, 'artisan', 'optimize:clear']);

            // 5. COMPOSER
            if (file_exists(base_path('composer.json'))) {
                $log[] = '>>> UPDATING DEPENDENCIES...';
                $log[] = $this->runCommandSafe(['composer', 'install', '--no-dev', '--optimize-autoloader']);
            }

            $status = 'success';
            $message = 'Sistem berhasil diperbarui ke versi terbaru!';

        } catch (\Exception $e) {
            $status = 'error';
            $message = 'Terjadi kesalahan saat update.';
            $log[] = ">>> ERROR:\n".$e->getMessage();
        }

        return back()->with([
            'status' => $status,
            'message' => $message,
            'log' => implode("\n", $log),
        ]);
    }

    // Fungsi Helper untuk menjalankan perintah Shell (tanpa interpolasi shell).
    // $command boleh string (dipisah shlex-like) atau array argumen.
    private function runCommand($command)
    {
        $process = is_array($command)
            ? new Process($command, base_path())
            : Process::fromShellCommandline($command, base_path());
        $process->run();

        if (! $process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return trim($process->getOutput());
    }

    /**
     * Clear all Laravel caches
     */
    public function clearCache()
    {
        $log = [];

        try {
            // Config clear
            $configOutput = $this->runCommandSafe([PHP_BINARY, 'artisan', 'config:clear']);
            $log[] = ">>> CONFIG CLEAR:\n".$configOutput;

            // Cache clear
            $cacheOutput = $this->runCommandSafe([PHP_BINARY, 'artisan', 'cache:clear']);
            $log[] = ">>> CACHE CLEAR:\n".$cacheOutput;

            // View clear
            $viewOutput = $this->runCommandSafe([PHP_BINARY, 'artisan', 'view:clear']);
            $log[] = ">>> VIEW CLEAR:\n".$viewOutput;

            // Route clear
            $routeOutput = $this->runCommandSafe([PHP_BINARY, 'artisan', 'route:clear']);
            $log[] = ">>> ROUTE CLEAR:\n".$routeOutput;

            return back()->with([
                'status' => 'success',
                'message' => 'Cache berhasil dibersihkan!',
                'log' => implode("\n\n", $log),
            ]);
        } catch (\Exception $e) {
            return back()->with([
                'status' => 'error',
                'message' => 'Gagal membersihkan cache.',
                'log' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Run database migrations manually
     */
    public function migrate()
    {
        $log = [];
        try {
            $log[] = '>>> RUNNING MIGRATIONS...';
            $migrateOutput = $this->runCommandSafe([PHP_BINARY, 'artisan', 'migrate', '--force']);
            $log[] = $migrateOutput;

            return back()->with([
                'status' => 'success',
                'message' => 'Database berhasil di-update!',
                'log' => implode("\n", $log),
            ]);
        } catch (\Exception $e) {
            return back()->with([
                'status' => 'error',
                'message' => 'Gagal menjalankan migrasi.',
                'log' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Backup database and download as .sql
     */
    public function backup()
    {
        $database = config('database.connections.mysql.database', env('DB_DATABASE'));
        $username = config('database.connections.mysql.username', env('DB_USERNAME'));
        $password = config('database.connections.mysql.password', env('DB_PASSWORD'));
        $host = config('database.connections.mysql.host', env('DB_HOST', '127.0.0.1'));

        if (! preg_match('/^[A-Za-z0-9_\-]+$/', (string) $database)) {
            return back()->with(['status' => 'error', 'message' => 'Nama database tidak valid.', 'log' => '']);
        }

        $filename = 'backup-'.$database.'-'.date('Y-m-d-H-i-s').'.sql';
        $path = storage_path('app/'.$filename);

        // Path to mysqldump on XAMPP Windows
        $mysqldump = 'C:\xampp\mysql\bin\mysqldump.exe';
        if (! file_exists($mysqldump)) {
            $mysqldump = 'mysqldump'; // Try fallback to PATH
        }

        // Use localhost instead of 127.0.0.1 for better Windows compatibility in some cases
        $host = ($host == '127.0.0.1') ? 'localhost' : $host;

        // Argumen array (tanpa shell) agar kredensial tidak bisa memicu injection.
        $args = [$mysqldump, '--user='.$username];
        if (! empty($password)) {
            $args[] = '--password='.$password;
        }
        $args[] = '--host='.$host;
        $args[] = '--protocol=tcp';
        $args[] = $database;

        try {
            $process = new Process($args, base_path());
            $process->run();

            $dumpOutput = $process->getOutput();

            if (trim($dumpOutput) !== '') {
                file_put_contents($path, $dumpOutput);
            }

            if (file_exists($path) && filesize($path) > 0) {
                return response()->download($path)->deleteFileAfterSend(true);
            } else {
                $errorLog = ">>> OUTPUT:\n".trim($process->getErrorOutput());

                return back()->with([
                    'status' => 'error',
                    'message' => 'Gagal membuat file backup. Periksa koneksi database atau path mysqldump.',
                    'log' => $errorLog,
                ]);
            }
        } catch (\Exception $e) {
            return back()->with([
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat backup.',
                'log' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Restore database from uploaded .sql file
     */
    public function restore(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|mimes:sql,txt',
        ]);

        $database = config('database.connections.mysql.database', env('DB_DATABASE'));
        $username = config('database.connections.mysql.username', env('DB_USERNAME'));
        $password = config('database.connections.mysql.password', env('DB_PASSWORD'));
        $host = config('database.connections.mysql.host', env('DB_HOST', '127.0.0.1'));

        if (! preg_match('/^[A-Za-z0-9_\-]+$/', (string) $database)) {
            return back()->with(['status' => 'error', 'message' => 'Nama database tidak valid.', 'log' => '']);
        }

        $file = $request->file('backup_file');
        $path = $file->storeAs('temp', 'restore-'.time().'.sql');
        $fullPath = storage_path('app/'.$path);

        // Path to mysql on XAMPP Windows
        $mysql = 'C:\xampp\mysql\bin\mysql.exe';
        if (! file_exists($mysql)) {
            $mysql = 'mysql'; // Try fallback to PATH
        }

        $command = "\"{$mysql}\" --user={$username} --password=\"{$password}\" --host={$host} {$database} < \"{$fullPath}\"";

        // Argumen array (tanpa shell); file .sql dikirim via stdin.
        $args = [$mysql, '--user='.$username];
        if (! empty($password)) {
            $args[] = '--password='.$password;
        }
        $args[] = '--host='.$host;
        $args[] = $database;

        try {
            $process = new Process($args, base_path());
            $process->setInput(fopen($fullPath, 'r'));
            $process->run();

            $output = trim($process->getOutput() ?: $process->getErrorOutput());
            @unlink($fullPath);

            return back()->with([
                'status' => 'success',
                'message' => 'Database berhasil direstore!',
                'log' => ">>> DATABASE RESTORE:\n".($output ?: 'Berhasil diimport.'),
            ]);
        } catch (\Exception $e) {
            @unlink($fullPath);

            return back()->with([
                'status' => 'error',
                'message' => 'Gagal melakukan restore database.',
                'log' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Run command without throwing exception
     */
    private function runCommandSafe($command)
    {
        $process = is_array($command)
            ? new Process($command, base_path())
            : Process::fromShellCommandline($command, base_path());
        $process->run();

        return trim($process->getOutput() ?: $process->getErrorOutput());
    }
}
