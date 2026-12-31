<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--keep=14 : How many backups to keep}';

    protected $description = 'Save a compressed copy of the database, before migrations run';

    public function handle(): int
    {
        $folder = storage_path('app/private/backups');
        File::ensureDirectoryExists($folder, 0700);
        $file = $folder.'/'.now()->format('Y-m-d-His').'.sql';
        $db = DB::connection()->getConfig();

        if ($db['driver'] === 'sqlite') {
            DB::statement('VACUUM INTO ?', [$file]);
        } else {
            // The password goes through the environment so it never shows in the process list.
            $dump = Process::timeout(600)->env(['MYSQL_PWD' => (string) $db['password']])->run([
                'mysqldump', '--single-transaction', '--no-tablespaces', '--host='.$db['host'], '--port='.$db['port'],
                '--user='.$db['username'], '--result-file='.$file, $db['database'],
            ]);
            if ($dump->failed()) {
                File::delete($file);
                $this->error('The backup failed: '.trim($dump->errorOutput()));

                return self::FAILURE;
            }
        }

        if (! File::exists($file) || File::size($file) === 0) {
            $this->error('The backup is empty.');

            return self::FAILURE;
        }

        // Compress in pieces so a large database does not fill the memory.
        $from = fopen($file, 'rb');
        $to = gzopen($file.'.gz', 'wb6');
        while (! feof($from)) {
            gzwrite($to, fread($from, 1 << 20));
        }
        fclose($from);
        gzclose($to);
        File::delete($file);
        chmod($file.'.gz', 0600);

        collect(File::glob($folder.'/*.sql.gz'))->sortDesc()->slice(max(1, (int) $this->option('keep')))->each(fn (string $old) => File::delete($old));
        $this->info('Backup saved.');

        return self::SUCCESS;
    }
}
