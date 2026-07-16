<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

class BackupService
{
    private string $dir;

    public function __construct()
    {
        $this->dir = storage_path('app/backups');
        if (! is_dir($this->dir)) {
            @mkdir($this->dir, 0755, true);
        }
    }

    /** Create a gzipped SQL backup and return its filename. */
    public function create(): string
    {
        $db = config('database.connections.'.config('database.default'));
        $filename = 'pharmacare-'.now()->format('Y-m-d_His').'.sql.gz';
        $path = $this->dir.'/'.$filename;

        $sql = $this->dumpWithMysqldump($db) ?? $this->dumpWithPhp($db);

        file_put_contents($path, gzencode($sql, 6));

        return $filename;
    }

    /** Restore the database from a gzipped SQL backup. */
    public function restore(string $filename): void
    {
        $path = $this->path($filename);
        if (! $path) {
            throw new RuntimeException('Backup not found.');
        }

        $sql = gzdecode(file_get_contents($path));
        if ($sql === false) {
            throw new RuntimeException('Could not read backup file.');
        }

        // Split and run statements within a FK-safe wrapper.
        DB::unprepared("SET FOREIGN_KEY_CHECKS=0;\n".$sql."\nSET FOREIGN_KEY_CHECKS=1;");
    }

    /** @return array<int, array{name:string,size:int,created:\Illuminate\Support\Carbon}> */
    public function list(): array
    {
        if (! is_dir($this->dir)) {
            return [];
        }

        $files = glob($this->dir.'/*.sql.gz') ?: [];
        $items = [];
        foreach ($files as $file) {
            $items[] = [
                'name' => basename($file),
                'size' => filesize($file),
                'created' => \Illuminate\Support\Carbon::createFromTimestamp(filemtime($file)),
            ];
        }
        usort($items, fn ($a, $b) => $b['created'] <=> $a['created']);

        return $items;
    }

    public function path(string $filename): ?string
    {
        $filename = basename($filename); // prevent traversal
        $path = $this->dir.'/'.$filename;

        return is_file($path) ? $path : null;
    }

    public function delete(string $filename): bool
    {
        $path = $this->path($filename);

        return $path ? @unlink($path) : false;
    }

    /** Try mysqldump; return SQL string or null if the binary is unavailable. */
    private function dumpWithMysqldump(array $db): ?string
    {
        $binary = $this->findBinary('mysqldump');
        if (! $binary) {
            return null;
        }

        $args = [
            $binary,
            '--host='.($db['host'] ?? '127.0.0.1'),
            '--port='.($db['port'] ?? 3306),
            '--user='.($db['username'] ?? 'root'),
            '--single-transaction',
            '--skip-lock-tables',
            '--no-tablespaces',
            '--set-gtid-purged=OFF',   // portable restore (no GTID state)
            '--skip-add-locks',        // no LOCK TABLES in output
            '--default-character-set=utf8mb4',
            $db['database'],
        ];

        $env = [];
        if (! empty($db['password'])) {
            $env['MYSQL_PWD'] = $db['password'];
        }

        $process = new Process($args, base_path(), $env, null, 300);
        $process->run();

        if (! $process->isSuccessful()) {
            return null; // fall back to PHP dumper
        }

        return "-- PharmaCare backup (mysqldump) — ".now()->toDateTimeString()."\n".$process->getOutput();
    }

    /** Portable pure-PHP dump (fallback when mysqldump is missing). */
    private function dumpWithPhp(array $db): string
    {
        $out = "-- PharmaCare backup (php) — ".now()->toDateTimeString()."\n";
        $out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        $tables = array_map('current', DB::select('SHOW TABLES'));

        foreach ($tables as $table) {
            $create = DB::select("SHOW CREATE TABLE `{$table}`")[0]->{'Create Table'};
            $out .= "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n\n";

            DB::table($table)->orderBy(DB::raw('1'))->chunk(500, function ($rows) use (&$out, $table) {
                if ($rows->isEmpty()) {
                    return;
                }
                $columns = array_keys((array) $rows->first());
                $colList = '`'.implode('`,`', $columns).'`';
                $values = [];
                foreach ($rows as $row) {
                    $vals = array_map(function ($v) {
                        if ($v === null) {
                            return 'NULL';
                        }

                        return "'".addcslashes((string) $v, "\\'\r\n\0")."'";
                    }, (array) $row);
                    $values[] = '('.implode(',', $vals).')';
                }
                $out .= "INSERT INTO `{$table}` ({$colList}) VALUES\n".implode(",\n", $values).";\n";
            });
            $out .= "\n";
        }

        $out .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $out;
    }

    private function findBinary(string $name): ?string
    {
        $candidates = [
            '/opt/homebrew/bin/'.$name,
            '/usr/local/bin/'.$name,
            '/usr/bin/'.$name,
        ];
        foreach ($candidates as $c) {
            if (is_executable($c)) {
                return $c;
            }
        }

        // Fall back to PATH lookup.
        $which = trim((string) @shell_exec('command -v '.escapeshellarg($name).' 2>/dev/null'));

        return $which !== '' ? $which : null;
    }
}
