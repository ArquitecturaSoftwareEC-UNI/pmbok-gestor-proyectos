<?php

namespace App\Services;

use Illuminate\Database\DatabaseManager;
use MongoDB\Laravel\Connection;
use Throwable;

class HealthCheckService
{
    public function __construct(
        private readonly DatabaseManager $databaseManager,
    ) {}

    /**
     * @return array{
     *     status: string,
     *     app: array{name: string, environment: string, status: string},
     *     database: array{driver: string, status: string, message: string},
     *     timestamp: string
     * }
     */
    public function check(): array
    {
        $dbHealthy = $this->pingMongoDatabase();

        return [
            'status' => $dbHealthy ? 'ok' : 'degraded',
            'app' => [
                'name' => (string) config('app.name', 'Gestor de Proyectos PMBOK'),
                'environment' => (string) config('app.env', 'production'),
                'status' => 'ok',
            ],
            'database' => [
                'driver' => 'mongodb',
                'status' => $dbHealthy ? 'ok' : 'error',
                'message' => $dbHealthy
                    ? 'Conexión activa con MongoDB'
                    : 'No se pudo conectar con MongoDB',
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array{status: string}  $report
     */
    public function isHealthy(array $report): bool
    {
        return $report['status'] === 'ok';
    }

    private function pingMongoDatabase(): bool
    {
        try {
            $connection = $this->databaseManager->connection('mongodb');

            if (! $connection instanceof Connection) {
                return false;
            }

            $connection->command(['ping' => 1]);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
