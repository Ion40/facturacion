<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class BackupController extends Controller
{
    private const NATIVE_EXTENSION = 'bak';
    private const LOGICAL_EXTENSION = 'bacpac';
    private const TERMINAL_STATUSES = ['completed', 'failed'];

    public function index()
    {
        return view('backups.index', [
            'backups' => $this->obtenerArchivos(config('backup.sqlsrv_path'), self::NATIVE_EXTENSION),
            'backupsLogicos' => $this->obtenerArchivos(config('backup.logical_path'), self::LOGICAL_EXTENSION),
            'rutaBackup' => config('backup.sqlsrv_path'),
            'rutaBackupLogico' => config('backup.logical_path'),
            'sqlPackageDisponible' => $this->sqlPackageDisponible(),
            'passwordOperacionConfigurada' => (string) config('backup.operation_password', '') !== '',
        ]);
    }

    public function generar(Request $request)
    {
        if ($error = $this->validarPasswordOperacion($request)) {
            return $error;
        }

        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return $this->respuestaError($request, 'La generación de respaldos nativos está disponible para conexiones SQL Server.');
        }

        if ($this->baseDatosEsRemota() && !config('backup.path_is_explicit')) {
            return $this->respuestaError(
                $request,
                'La base de datos está en otro servidor. Configure DB_BACKUP_PATH con una carpeta compartida accesible por SQL Server y por el servidor web antes de generar el backup.'
            );
        }

        return $this->iniciarOperacion($request, 'native');
    }

    public function generarLogico(Request $request)
    {
        if ($error = $this->validarPasswordOperacion($request)) {
            return $error;
        }

        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return $this->respuestaError($request, 'La generación de respaldos lógicos está disponible para conexiones SQL Server.');
        }

        if (!$this->sqlPackage()) {
            return $this->respuestaError(
                $request,
                'No se encontró SqlPackage. Configure SQLPACKAGE_PATH en el archivo .env con la ruta completa a SqlPackage.exe.'
            );
        }

        return $this->iniciarOperacion($request, 'logical');
    }

    public function restaurar(Request $request)
    {
        $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'filename.required' => 'Seleccione un archivo BACPAC.',
            'password.required' => 'Escriba la contraseña de operaciones de backup.',
        ]);

        if ($error = $this->validarPasswordOperacion($request)) {
            return $error;
        }

        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return $this->respuestaError($request, 'La restauración lógica está disponible para conexiones SQL Server.');
        }

        if (!$this->sqlPackage()) {
            return $this->respuestaError($request, 'No se encontró SqlPackage. Configure SQLPACKAGE_PATH antes de restaurar.');
        }

        $filename = $request->string('filename')->toString();

        if (!$this->rutaArchivoSeguro($filename, self::LOGICAL_EXTENSION)) {
            return $this->respuestaError($request, 'El archivo BACPAC seleccionado no existe o no es válido.');
        }

        $baseDatosActual = DB::connection()->getDatabaseName();

        if (in_array(strtolower($baseDatosActual), ['master', 'model', 'msdb', 'tempdb'], true)) {
            return $this->respuestaError($request, 'Por seguridad, no se permite restaurar una base de datos del sistema.');
        }

        return $this->iniciarOperacion($request, 'restore', $filename);
    }

    public function estado(string $operation)
    {
        $estado = $this->leerOperacion($operation);

        if (!$estado) {
            abort(404);
        }

        return response()->json($estado);
    }

    /**
     * Ejecutado por el proceso CLI separado para que una restauración no
     * invalide la conexión de la petición web que la inició.
     */
    public function ejecutarOperacion(string $operation): int
    {
        $estado = $this->leerOperacion($operation);

        if (!$estado) {
            return 1;
        }

        $this->actualizarOperacion($operation, [
            'status' => 'running',
            'progress' => 5,
            'message' => 'Preparando operación...',
        ]);

        try {
            $filename = null;

            switch ($estado['type']) {
                case 'native':
                    $filename = $this->ejecutarBackupNativo($operation);
                    break;
                case 'logical':
                    $filename = $this->ejecutarBackupLogico($operation);
                    break;
                case 'restore':
                    $this->ejecutarRestauracion($operation, $estado['filename']);
                    break;
                default:
                    throw new \RuntimeException('Tipo de operación no soportado.');
            }

            $datosFinales = [
                'status' => 'completed',
                'progress' => 100,
                'message' => $estado['type'] === 'restore'
                    ? 'Restauración completada correctamente.'
                    : 'Respaldo generado correctamente.',
            ];

            if ($filename) {
                $datosFinales['filename'] = $filename;
                $datosFinales['download_url'] = route('backups.descargar', ['filename' => $filename]);
            }

            $this->actualizarOperacion($operation, $datosFinales);

            return 0;
        } catch (Throwable $e) {
            report($e);
            $this->actualizarOperacion($operation, [
                'status' => 'failed',
                'progress' => 100,
                'message' => $this->mensajeOperacionFallida($estado['type']),
            ]);

            return 1;
        } finally {
            $this->liberarOperacion($operation);
        }
    }

    public function descargar(string $filename)
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!in_array($extension, [self::NATIVE_EXTENSION, self::LOGICAL_EXTENSION], true)) {
            abort(404);
        }

        $rutaArchivo = $this->rutaArchivoSeguro($filename, $extension);

        if (!$rutaArchivo) {
            abort(404);
        }

        return $this->descargarArchivo($rutaArchivo, basename($filename));
    }

    private function iniciarOperacion(Request $request, string $type, ?string $filename = null)
    {
        if ($this->operacionActiva()) {
            return $this->respuestaError($request, 'Ya existe una operación de backup en curso. Espere a que finalice antes de iniciar otra.', 409);
        }

        $operation = (string) Str::uuid();
        $estado = [
            'id' => $operation,
            'type' => $type,
            'status' => 'starting',
            'progress' => 0,
            'message' => 'Iniciando operación...',
            'filename' => $filename,
            'download_url' => null,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        if (!$this->crearOperacion($estado)) {
            return $this->respuestaError($request, 'No se pudo reservar el bloqueo de operaciones. Intente nuevamente.', 409);
        }

        try {
            $this->iniciarProcesoEnSegundoPlano($operation);

            // El proceso debe actualizar el estado inmediatamente. Si PHP-CGI,
            // Apache o los permisos impiden ejecutarlo, se informa en la misma
            // solicitud y no se deja una operación atascada en "starting".
            $inicioConfirmado = false;

            for ($intento = 0; $intento < 15; $intento++) {
                usleep(200000);
                $estadoActual = $this->leerOperacion($operation);

                if (!$estadoActual) {
                    break;
                }

                if (in_array($estadoActual['status'] ?? null, ['running', 'completed', 'failed'], true)) {
                    $inicioConfirmado = true;
                    break;
                }
            }

            if (!$inicioConfirmado) {
                throw new \RuntimeException('El proceso de backup no confirmó su inicio. Revise el log de la operación.');
            }

            return response()->json([
                'operation_id' => $operation,
                'status_url' => URL::temporarySignedRoute(
                    'backups.operaciones.estado',
                    now()->addHours(8),
                    ['operation' => $operation]
                ),
            ]);
        } catch (Throwable $e) {
            report($e);
            $this->actualizarOperacion($operation, [
                'status' => 'failed',
                'progress' => 100,
                'message' => 'No se pudo iniciar el proceso de backup.',
            ]);
            $this->liberarOperacion($operation);

            return $this->respuestaError($request, 'No se pudo iniciar la operación de backup.', 500);
        }
    }

    private function iniciarProcesoEnSegundoPlano(string $operation): void
    {
        $php = $this->resolverPhpCli();

        if (!$php) {
            throw new \RuntimeException('No se encontró php.exe para ejecutar la operación en segundo plano.');
        }

        $log = $this->unirRuta(config('backup.operations_path'), $operation . '.log');
        $comando = implode(' ', [
            'start',
            '""',
            '/B',
            $this->argumentoCmd($php),
            $this->argumentoCmd(base_path('artisan')),
            'backup:run-operation',
            $operation,
            '>',
            $this->argumentoCmd($log),
            '2>&1',
        ]);

        // En Windows, `start /B` desacopla el proceso del worker de Apache.
        // Symfony Process por sí solo puede mantener el hijo ligado a la
        // petición HTTP, especialmente cuando PHP corre como módulo Apache.
        $proceso = Process::fromShellCommandline('cmd.exe /D /C ' . $comando, base_path());
        $proceso->setTimeout(15);
        $proceso->run();

        if (!$proceso->isSuccessful()) {
            throw new \RuntimeException('No se pudo iniciar el proceso de backup: ' . trim($proceso->getErrorOutput()));
        }
    }

    private function resolverPhpCli(): ?string
    {
        $candidatos = array_filter([
            config('backup.php_cli_path'),
            PHP_BINARY,
            defined('PHP_BINDIR') ? PHP_BINDIR . DIRECTORY_SEPARATOR . 'php.exe' : null,
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'php.exe',
            dirname(base_path(), 2) . DIRECTORY_SEPARATOR . 'php' . DIRECTORY_SEPARATOR . 'php.exe',
        ]);

        foreach ($candidatos as $candidato) {
            $ruta = realpath($candidato);

            if ($ruta && is_file($ruta) && strtolower(basename($ruta)) === 'php.exe') {
                return $ruta;
            }
        }

        return null;
    }

    private function argumentoCmd(string $valor): string
    {
        return '"' . str_replace('"', '""', $valor) . '"';
    }

    private function ejecutarBackupNativo(string $operation): string
    {
        $directorio = config('backup.sqlsrv_path');
        $this->asegurarDirectorio($directorio);

        $nombreArchivo = $this->generarNombreArchivo(self::NATIVE_EXTENSION);
        $rutaArchivo = $this->unirRuta($directorio, $nombreArchivo);
        $baseDatos = DB::connection()->getDatabaseName();
        $baseDatosSql = $this->identificadorSql($baseDatos);
        $rutaSql = str_replace("'", "''", $rutaArchivo);

        $this->actualizarOperacion($operation, [
            'progress' => 10,
            'message' => 'Generando backup nativo de SQL Server...',
        ]);

        DB::statement(
            "BACKUP DATABASE {$baseDatosSql} TO DISK = N'{$rutaSql}' WITH COPY_ONLY, INIT, STATS = 10"
        );

        $this->actualizarOperacion($operation, [
            'progress' => 95,
            'message' => 'Validando archivo generado...',
        ]);

        if (!File::exists($rutaArchivo) || !is_readable($rutaArchivo)) {
            throw new \RuntimeException('SQL Server generó el backup, pero PHP no puede leer el archivo.');
        }

        return $nombreArchivo;
    }

    private function ejecutarBackupLogico(string $operation): string
    {
        $sqlPackage = $this->sqlPackage();

        if (!$sqlPackage) {
            throw new \RuntimeException('SqlPackage no está disponible.');
        }

        $directorio = config('backup.logical_path');
        $this->asegurarDirectorio($directorio);

        $nombreArchivo = $this->generarNombreArchivo(self::LOGICAL_EXTENSION);
        $rutaArchivo = $this->unirRuta($directorio, $nombreArchivo);
        $baseDatos = DB::connection()->getDatabaseName();

        $this->actualizarOperacion($operation, [
            'progress' => 10,
            'message' => 'Exportando estructura y datos al archivo BACPAC...',
        ]);

        $this->ejecutarSqlPackage($sqlPackage, [
            '/Action:Export',
            '/TargetFile:' . $rutaArchivo,
            '/SourceConnectionString:' . $this->cadenaConexionSqlPackage($baseDatos),
            '/Quiet:False',
        ], $operation, 95);

        if (!File::exists($rutaArchivo) || !is_readable($rutaArchivo) || File::size($rutaArchivo) === 0) {
            throw new \RuntimeException('SqlPackage no produjo un archivo BACPAC válido.');
        }

        return $nombreArchivo;
    }

    private function ejecutarRestauracion(string $operation, string $filename): void
    {
        $sqlPackage = $this->sqlPackage();
        $rutaArchivo = $this->rutaArchivoSeguro($filename, self::LOGICAL_EXTENSION);

        if (!$sqlPackage || !$rutaArchivo) {
            throw new \RuntimeException('No se puede localizar SqlPackage o el archivo BACPAC.');
        }

        $baseDatosActual = DB::connection()->getDatabaseName();
        $baseDatosTemporal = $this->generarNombreBaseDatos('restore');
        $baseDatosAnterior = $this->generarNombreBaseDatos('pre_restore');
        $conexionAdministrativa = null;
        $baseActualRenombrada = false;
        $intercambioCompletado = false;

        try {
            $conexionAdministrativa = $this->conexionAdministrativa();
            $this->actualizarOperacion($operation, [
                'progress' => 8,
                'message' => 'Importando el BACPAC en una base temporal...',
            ]);

            $this->ejecutarSqlPackage($sqlPackage, [
                '/Action:Import',
                '/SourceFile:' . $rutaArchivo,
                '/TargetConnectionString:' . $this->cadenaConexionSqlPackage($baseDatosTemporal),
                '/Quiet:False',
            ], $operation, 88);

            $this->actualizarOperacion($operation, [
                'progress' => 90,
                'message' => 'Importación validada. Preparando cambio de base...',
            ]);

            $this->renombrarBaseDatos($conexionAdministrativa, $baseDatosActual, $baseDatosAnterior);
            $baseActualRenombrada = true;
            $this->actualizarOperacion($operation, [
                'progress' => 95,
                'message' => 'Conservando la base anterior y activando la restaurada...',
            ]);

            $this->renombrarBaseDatos($conexionAdministrativa, $baseDatosTemporal, $baseDatosActual);
            $intercambioCompletado = true;
            $this->establecerMultiUsuario($conexionAdministrativa, $baseDatosActual);
            $this->establecerMultiUsuario($conexionAdministrativa, $baseDatosAnterior);

            DB::purge('sqlsrv');
            DB::purge('backup_admin');
        } catch (Throwable $e) {
            if ($conexionAdministrativa) {
                if ($baseActualRenombrada && !$intercambioCompletado) {
                    $this->intentarRevertirNombre($conexionAdministrativa, $baseDatosAnterior, $baseDatosActual);
                }

                if ($intercambioCompletado) {
                    // Si el cambio de nombres sí terminó pero falló la limpieza
                    // de conexiones o el modo multiusuario, intenta dejar ambas
                    // bases disponibles para no dejar el sistema bloqueado.
                    try {
                        $this->establecerMultiUsuario($conexionAdministrativa, $baseDatosActual);
                        $this->establecerMultiUsuario($conexionAdministrativa, $baseDatosAnterior);
                    } catch (Throwable $recuperacion) {
                        Log::warning('No se pudo completar la recuperación del modo multiusuario.', [
                            'error' => $recuperacion->getMessage(),
                        ]);
                    }
                } else {
                    $this->eliminarBaseDatosTemporal($conexionAdministrativa, $baseDatosTemporal);
                }
            }

            throw $e;
        }
    }

    private function ejecutarSqlPackage(string $ejecutable, array $argumentos, ?string $operation = null, int $maxProgress = 95): void
    {
        $proceso = new Process(array_merge([$ejecutable], $argumentos));
        $proceso->setTimeout((int) config('backup.sqlpackage_timeout', 7200));
        $proceso->run(function ($tipo, $buffer) use ($operation, $maxProgress): void {
            if (!$operation || trim($buffer) === '') {
                return;
            }

            $estado = $this->leerOperacion($operation);
            $progreso = (int) ($estado['progress'] ?? 10);
            $mensaje = trim(preg_replace('/\s+/', ' ', $buffer));

            if (preg_match('/(\d{1,3})\s*%/', $buffer, $coincidencia)) {
                $progreso = min($maxProgress, max($progreso, (int) $coincidencia[1]));
            } else {
                // SqlPackage no siempre emite porcentaje. Avanzamos por fases
                // sin presentar un 100% hasta que el proceso termine.
                $progreso = min($maxProgress, $progreso + 1);
            }

            $this->actualizarOperacion($operation, [
                'progress' => $progreso,
                'message' => Str::limit($mensaje ?: 'Procesando SqlPackage...', 180),
            ]);
        });

        if ($proceso->isSuccessful()) {
            return;
        }

        Log::error('SqlPackage terminó con error.', [
            'exit_code' => $proceso->getExitCode(),
            'output' => Str::limit(trim($proceso->getErrorOutput() . PHP_EOL . $proceso->getOutput()), 4000),
        ]);

        throw new \RuntimeException('SqlPackage terminó con código de salida ' . $proceso->getExitCode());
    }

    private function crearOperacion(array $estado): bool
    {
        $directorio = config('backup.operations_path');
        $this->asegurarDirectorio($directorio);
        $rutaBloqueo = $this->unirRuta($directorio, 'backup-operation.lock');
        $handle = @fopen($rutaBloqueo, 'x');

        if (!$handle) {
            return false;
        }

        fwrite($handle, $estado['id']);
        fclose($handle);

        try {
            $this->guardarOperacion($estado);
        } catch (Throwable $e) {
            // No dejes el sistema bloqueado si falla la escritura del estado
            // después de crear el archivo de exclusión mutua.
            @File::delete($rutaBloqueo);
            throw $e;
        }

        return true;
    }

    private function operacionActiva(): bool
    {
        $rutaBloqueo = $this->unirRuta(config('backup.operations_path'), 'backup-operation.lock');

        if (!File::exists($rutaBloqueo)) {
            return false;
        }

        $operation = trim((string) File::get($rutaBloqueo));
        $estado = $this->leerOperacion($operation);

        if (!$estado || in_array($estado['status'], self::TERMINAL_STATUSES, true)) {
            File::delete($rutaBloqueo);
            return false;
        }

        $actualizado = strtotime((string) ($estado['updated_at'] ?? '')) ?: 0;

        if ($actualizado > 0 && $actualizado < now()->subSeconds((int) config('backup.operation_stale_after', 86400))->timestamp) {
            File::delete($rutaBloqueo);
            return false;
        }

        return true;
    }

    private function guardarOperacion(array $estado): void
    {
        $this->asegurarDirectorio(config('backup.operations_path'));
        File::put($this->rutaOperacion($estado['id']), json_encode($estado, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), true);
    }

    private function actualizarOperacion(string $operation, array $cambios): void
    {
        $estado = $this->leerOperacion($operation);

        if (!$estado) {
            return;
        }

        $estado = array_merge($estado, $cambios, ['updated_at' => now()->toIso8601String()]);
        $this->guardarOperacion($estado);
    }

    private function leerOperacion(string $operation): ?array
    {
        if (!preg_match('/^[a-f0-9-]{36}$/i', $operation)) {
            return null;
        }

        $ruta = $this->rutaOperacion($operation);

        if (!File::exists($ruta)) {
            return null;
        }

        $estado = json_decode((string) File::get($ruta), true);

        return is_array($estado) ? $estado : null;
    }

    private function rutaOperacion(string $operation): string
    {
        return $this->unirRuta(config('backup.operations_path'), $operation . '.json');
    }

    private function liberarOperacion(string $operation): void
    {
        $rutaBloqueo = $this->unirRuta(config('backup.operations_path'), 'backup-operation.lock');
        $lockOwner = File::exists($rutaBloqueo) ? trim((string) File::get($rutaBloqueo)) : '';

        if ($lockOwner === $operation) {
            File::delete($rutaBloqueo);
        }
    }

    private function mensajeOperacionFallida(string $type): string
    {
        return match ($type) {
            'restore' => 'No se pudo restaurar la base de datos. La base original se conserva; revise el log para conocer el detalle.',
            default => 'No se pudo completar el respaldo. Revise el log para conocer el detalle.',
        };
    }

    private function respuestaError(Request $request, string $message, int $status = 422)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->with('error', $message);
    }

    private function validarPasswordOperacion(Request $request)
    {
        $passwordConfigurada = (string) config('backup.operation_password', '');

        if ($passwordConfigurada === '') {
            return $this->respuestaError(
                $request,
                'Las operaciones de backup están deshabilitadas porque BACKUP_OPERATION_PASSWORD no está configurada en el archivo .env.'
            );
        }

        $passwordRecibida = (string) $request->input('password', '');

        if ($passwordRecibida === '' || !hash_equals($passwordConfigurada, $passwordRecibida)) {
            return $this->respuestaError($request, 'La contraseña de operaciones de backup es incorrecta.');
        }

        return null;
    }

    private function resolverSqlPackage(): ?string
    {
        $candidatos = array_filter([
            config('backup.sqlpackage_path'),
            'C:\\Program Files\\Microsoft SQL Server\\170\\DAC\\bin\\SqlPackage.exe',
            'C:\\Program Files (x86)\\Microsoft SQL Server\\170\\DAC\\bin\\SqlPackage.exe',
            'C:\\Program Files\\Microsoft SQL Server\\160\\DAC\\bin\\SqlPackage.exe',
            'C:\\Program Files (x86)\\Microsoft SQL Server\\160\\DAC\\bin\\SqlPackage.exe',
            'C:\\Program Files\\Microsoft SQL Server\\150\\DAC\\bin\\SqlPackage.exe',
            'C:\\Program Files (x86)\\Microsoft SQL Server\\150\\DAC\\bin\\SqlPackage.exe',
            'C:\\Program Files\\Microsoft SQL Server\\140\\DAC\\bin\\SqlPackage.exe',
            'C:\\Program Files (x86)\\Microsoft SQL Server\\140\\DAC\\bin\\SqlPackage.exe',
        ]);

        foreach ($candidatos as $candidato) {
            $ruta = realpath($candidato);

            if ($ruta && is_file($ruta) && strtolower(basename($ruta)) === 'sqlpackage.exe') {
                return $ruta;
            }
        }

        return null;
    }

    private function sqlPackageDisponible(): bool
    {
        return $this->sqlPackage() !== null;
    }

    private function sqlPackage(): ?string
    {
        try {
            return $this->resolverSqlPackage();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function cadenaConexionSqlPackage(string $baseDatos): string
    {
        $configuracion = config('database.connections.sqlsrv');
        $servidor = (string) ($configuracion['host'] ?? 'localhost');
        $puerto = (string) ($configuracion['port'] ?? '1433');

        if ($puerto !== '' && !str_contains($servidor, ',') && !str_contains($servidor, '\\')) {
            $servidor .= ',' . $puerto;
        }

        $partes = [
            'Server=' . $this->valorCadenaConexion($servidor),
            'Initial Catalog=' . $this->valorCadenaConexion($baseDatos),
            'User ID=' . $this->valorCadenaConexion((string) ($configuracion['username'] ?? '')),
            'Password=' . $this->valorCadenaConexion((string) ($configuracion['password'] ?? '')),
            'MultipleActiveResultSets=False',
            'Connection Timeout=60',
            'Encrypt=' . (config('backup.sqlpackage_encrypt') ? 'True' : 'False'),
            'TrustServerCertificate=' . (config('backup.sqlpackage_trust_server_certificate') ? 'True' : 'False'),
        ];

        return implode(';', $partes) . ';';
    }

    private function valorCadenaConexion(string $valor): string
    {
        if (preg_match('/[;{}]/', $valor)) {
            return '{' . str_replace('}', '}}', $valor) . '}';
        }

        return $valor;
    }

    private function conexionAdministrativa()
    {
        $nombreConexion = 'backup_admin';
        $configuracion = config('database.connections.sqlsrv');
        $configuracion['database'] = 'master';
        config(['database.connections.' . $nombreConexion => $configuracion]);

        return DB::connection($nombreConexion);
    }

    private function renombrarBaseDatos($conexion, string $actual, string $nuevo): void
    {
        $actualSql = $this->identificadorSql($actual);
        $nuevoSql = $this->identificadorSql($nuevo);
        $conexion->statement("ALTER DATABASE {$actualSql} SET SINGLE_USER WITH ROLLBACK IMMEDIATE");
        $conexion->statement("ALTER DATABASE {$actualSql} MODIFY NAME = {$nuevoSql}");
    }

    private function establecerMultiUsuario($conexion, string $baseDatos): void
    {
        $conexion->statement('ALTER DATABASE ' . $this->identificadorSql($baseDatos) . ' SET MULTI_USER');
    }

    private function intentarRevertirNombre($conexion, string $baseAnterior, string $baseActual): void
    {
        try {
            if (!$this->existeBaseDatos($conexion, $baseActual) && $this->existeBaseDatos($conexion, $baseAnterior)) {
                $this->renombrarBaseDatos($conexion, $baseAnterior, $baseActual);
                $this->establecerMultiUsuario($conexion, $baseActual);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function eliminarBaseDatosTemporal($conexion, string $baseDatos): void
    {
        try {
            if ($this->existeBaseDatos($conexion, $baseDatos)) {
                $baseDatosSql = $this->identificadorSql($baseDatos);
                $conexion->statement("ALTER DATABASE {$baseDatosSql} SET SINGLE_USER WITH ROLLBACK IMMEDIATE");
                $conexion->statement("DROP DATABASE {$baseDatosSql}");
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function existeBaseDatos($conexion, string $baseDatos): bool
    {
        return (bool) $conexion->selectOne('SELECT DB_ID(?) AS id', [$baseDatos])->id;
    }

    private function rutaArchivoSeguro(string $filename, string $extension): ?string
    {
        if ($filename === '' || str_contains($filename, '/') || str_contains($filename, '\\') || !preg_match('/^[A-Za-z0-9_.-]+$/', $filename)) {
            return null;
        }

        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== $extension) {
            return null;
        }

        $directorio = $extension === self::LOGICAL_EXTENSION
            ? config('backup.logical_path')
            : config('backup.sqlsrv_path');
        $directorioReal = realpath($directorio);
        $rutaReal = $directorioReal ? realpath($this->unirRuta($directorioReal, $filename)) : false;

        if (!$directorioReal || !$rutaReal || !is_file($rutaReal)) {
            return null;
        }

        $prefijo = rtrim($directorioReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $contenidoDentro = DIRECTORY_SEPARATOR === '\\'
            ? strncasecmp($rutaReal, $prefijo, strlen($prefijo)) === 0
            : str_starts_with($rutaReal, $prefijo);

        return $contenidoDentro ? $rutaReal : null;
    }

    private function obtenerArchivos(string $directorio, string $extension): array
    {
        if (!File::isDirectory($directorio)) {
            return [];
        }

        return collect(File::files($directorio))
            ->filter(fn ($archivo) => strtolower($archivo->getExtension()) === $extension)
            ->sortByDesc(fn ($archivo) => $archivo->getMTime())
            ->map(fn ($archivo) => [
                'nombre' => $archivo->getFilename(),
                'tamano' => $this->formatearTamano($archivo->getSize()),
                'fecha' => date('d/m/Y H:i:s', $archivo->getMTime()),
            ])
            ->values()
            ->all();
    }

    private function descargarArchivo(string $rutaArchivo, string $nombreArchivo)
    {
        return response()->download($rutaArchivo, $nombreArchivo, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    private function asegurarDirectorio(string $directorio): void
    {
        if (!File::isDirectory($directorio)) {
            File::makeDirectory($directorio, 0750, true);
        }
    }

    private function generarNombreArchivo(string $extension): string
    {
        return sprintf(
            'facturacion_%s_%s.%s',
            now()->format('Ymd_His'),
            Str::lower(Str::random(4)),
            $extension
        );
    }

    private function generarNombreBaseDatos(string $sufijo): string
    {
        return Str::limit(
            preg_replace('/[^A-Za-z0-9_]/', '_', DB::connection()->getDatabaseName())
                . '_' . $sufijo . '_' . now()->format('YmdHis') . '_' . Str::lower(Str::random(4)),
            120,
            ''
        );
    }

    private function unirRuta(string $directorio, string $nombre): string
    {
        return rtrim($directorio, "\\/") . DIRECTORY_SEPARATOR . $nombre;
    }

    private function identificadorSql(string $identificador): string
    {
        return '[' . str_replace(']', ']]', $identificador) . ']';
    }

    private function formatearTamano(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        if ($bytes < 1024 * 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2) . ' MB';
        }

        return number_format($bytes / (1024 * 1024 * 1024), 2) . ' GB';
    }

    private function baseDatosEsRemota(): bool
    {
        $host = strtolower(trim((string) config('database.connections.sqlsrv.host')));

        return $host !== '' && !in_array($host, ['localhost', '127.0.0.1', '::1', '(local)', '.'], true);
    }
}
