<?php

namespace App\Console\Commands;

use App\Http\Controllers\BackupController;
use Illuminate\Console\Command;

class RunBackupOperation extends Command
{
    protected $signature = 'backup:run-operation {operation}';

    protected $description = 'Ejecuta una operación de backup fuera de la petición web';

    public function handle(BackupController $backupController): int
    {
        return $backupController->ejecutarOperacion((string) $this->argument('operation'));
    }
}
