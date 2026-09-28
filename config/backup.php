<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ruta donde SQL Server escribirá los respaldos nativos
    |--------------------------------------------------------------------------
    |
    | La ruta se interpreta en el servidor donde corre SQL Server. En una
    | instalación local se usa storage/app/private/backups; si la base de
    | datos es remota, configure DB_BACKUP_PATH con una ruta accesible por el
    | servicio de SQL Server, por ejemplo una carpeta compartida.
    |
    */
    'sqlsrv_path' => env('DB_BACKUP_PATH', storage_path('app/private/backups')),
    'path_is_explicit' => env('DB_BACKUP_PATH') !== null,
    'logical_path' => env('DB_LOGICAL_BACKUP_PATH', storage_path('app/private/backups')),
    'sqlpackage_path' => env('SQLPACKAGE_PATH'),
    'php_cli_path' => env('PHP_CLI_PATH'),
    'sqlpackage_timeout' => (int) env('SQLPACKAGE_TIMEOUT', 7200),
    'sqlpackage_encrypt' => filter_var(env('SQLPACKAGE_ENCRYPT', env('DB_ENCRYPT', 'false')), FILTER_VALIDATE_BOOLEAN),
    'sqlpackage_trust_server_certificate' => filter_var(
        env('SQLPACKAGE_TRUST_SERVER_CERTIFICATE', env('DB_TRUST_SERVER_CERTIFICATE', 'true')),
        FILTER_VALIDATE_BOOLEAN
    ),
    'operation_password' => env('BACKUP_OPERATION_PASSWORD'),
    'operations_path' => env('BACKUP_OPERATIONS_PATH', storage_path('app/private/backup-operations')),
    'operation_stale_after' => (int) env('BACKUP_OPERATION_STALE_AFTER', 86400),
];
