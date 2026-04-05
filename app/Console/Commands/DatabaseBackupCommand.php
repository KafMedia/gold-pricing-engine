<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class DatabaseBackupCommand extends Command
{
    protected $signature = 'gold:db-backup';
    protected $description = 'Creates a pre-migration snapshot of the logging database.';

    public function handle()
    {
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbHost = config('database.connections.mysql.host');
        $backupFile = "backups/gold_db_backup_" . now()->format('Y_m_d_His') . ".sql";

        if (!Storage::disk('local')->exists('backups')) {
            Storage::disk('local')->makeDirectory('backups');
        }

        $command = "mysqldump -h {$dbHost} -u {$dbUser} -p'{$dbPass}' {$dbName} > " . storage_path("app/{$backupFile}");

        $retval = -1;
        $output = [];
        exec($command, $output, $retval);

        if ($retval === 0) {
            $this->info("Backup SUCCESS: {$backupFile}");
            Log::info("Pre-migration backup completed: {$backupFile}");
            return 0;
        } else {
            $this->error("Backup FAILED during migration pre-flight.");
            Log::critical("CRITICAL: DATABASE BACKUP FAILED. MIGRATION ABORTED BY SYSTEM.");
            return 1; // Abort CI/CD flow
        }
    }
}
