<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * PRD: backup harian, disimpan 30 hari.
 * Memakai mysqldump (atur MYSQLDUMP_PATH bila tidak ada di PATH).
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--keep=30 : Jumlah hari penyimpanan}';

    protected $description = 'Cadangkan database harian dan hapus cadangan lebih lama dari 30 hari';

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default'));
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        if (($db['driver'] ?? null) !== 'mysql' && ($db['driver'] ?? null) !== 'mariadb') {
            $this->warn('Backup otomatis hanya untuk MySQL/MariaDB.');

            return self::SUCCESS;
        }

        $file = $dir.'/backup-'.now()->format('Ymd-His').'.sql';
        $process = new Process([
            env('MYSQLDUMP_PATH', 'mysqldump'),
            '--host='.$db['host'], '--port='.$db['port'], '--user='.$db['username'],
            '--single-transaction', '--routines', '--result-file='.$file, $db['database'],
        ], null, $db['password'] !== '' ? ['MYSQL_PWD' => $db['password']] : null);
        $process->setTimeout(600)->run();

        if (! $process->isSuccessful()) {
            $this->error('Backup gagal: '.$process->getErrorOutput());

            return self::FAILURE;
        }

        $cutoff = now()->subDays((int) $this->option('keep'))->getTimestamp();
        foreach (File::files($dir) as $f) {
            if ($f->getMTime() < $cutoff) {
                File::delete($f->getPathname());
            }
        }

        $this->info('Backup tersimpan: '.$file);

        return self::SUCCESS;
    }
}
