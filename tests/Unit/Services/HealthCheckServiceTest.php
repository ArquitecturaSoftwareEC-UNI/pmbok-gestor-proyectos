<?php

use App\Services\HealthCheckService;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use MongoDB\Laravel\Connection;

it('reporta estado ok cuando MongoDB responde al ping', function (): void {
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('command')
        ->once()
        ->with(['ping' => 1])
        ->andReturn(new ArrayIterator([['ok' => 1]]));

    $dbManager = Mockery::mock(DatabaseManager::class);
    $dbManager->shouldReceive('connection')
        ->once()
        ->with('mongodb')
        ->andReturn($connection);

    $service = new HealthCheckService($dbManager);
    $report = $service->check();

    expect($report['status'])->toBe('ok')
        ->and($service->isHealthy($report))->toBeTrue()
        ->and($report['app']['status'])->toBe('ok')
        ->and($report['database']['driver'])->toBe('mongodb')
        ->and($report['database']['status'])->toBe('ok')
        ->and($report['database']['message'])->toBe('Conexión activa con MongoDB')
        ->and($report['timestamp'])->not->toBeEmpty();
});

it('reporta estado degraded cuando MongoDB falla o no responde', function (): void {
    $dbManager = Mockery::mock(DatabaseManager::class);
    $dbManager->shouldReceive('connection')
        ->once()
        ->with('mongodb')
        ->andThrow(new RuntimeException('Connection refused'));

    $service = new HealthCheckService($dbManager);
    $report = $service->check();

    expect($report['status'])->toBe('degraded')
        ->and($service->isHealthy($report))->toBeFalse()
        ->and($report['app']['status'])->toBe('ok')
        ->and($report['database']['driver'])->toBe('mongodb')
        ->and($report['database']['status'])->toBe('error')
        ->and($report['database']['message'])->toBe('No se pudo conectar con MongoDB');
});

it('reporta estado degraded cuando la conexión no es de tipo MongoDB', function (): void {
    $otherConnection = Mockery::mock(ConnectionInterface::class);

    $dbManager = Mockery::mock(DatabaseManager::class);
    $dbManager->shouldReceive('connection')
        ->once()
        ->with('mongodb')
        ->andReturn($otherConnection);

    $service = new HealthCheckService($dbManager);
    $report = $service->check();

    expect($report['status'])->toBe('degraded')
        ->and($service->isHealthy($report))->toBeFalse()
        ->and($report['database']['status'])->toBe('error');
});
