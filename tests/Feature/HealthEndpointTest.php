<?php

use App\Services\HealthCheckService;

it('muestra la página de estado en español cuando el sistema está saludable', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Gestor de Proyectos PMBOK')
        ->assertSee('Estado del sistema')
        ->assertSee('Operativo')
        ->assertSee('Conexión activa con MongoDB');
});

it('devuelve 200 JSON en /health cuando MongoDB está disponible', function (): void {
    $response = $this->getJson('/health');

    $response->assertOk()
        ->assertJsonStructure([
            'status',
            'app' => ['name', 'environment', 'status'],
            'database' => ['driver', 'status', 'message'],
            'timestamp',
        ])
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('database.driver', 'mongodb')
        ->assertJsonPath('database.status', 'ok');
});

it('devuelve 503 JSON en /health cuando MongoDB no está disponible', function (): void {
    $mock = Mockery::mock(HealthCheckService::class);
    $mock->shouldReceive('check')->once()->andReturn([
        'status' => 'degraded',
        'app' => [
            'name' => 'Gestor de Proyectos PMBOK',
            'environment' => 'testing',
            'status' => 'ok',
        ],
        'database' => [
            'driver' => 'mongodb',
            'status' => 'error',
            'message' => 'No se pudo conectar con MongoDB',
        ],
        'timestamp' => now()->toIso8601String(),
    ]);
    $mock->shouldReceive('isHealthy')->once()->andReturn(false);

    $this->app->instance(HealthCheckService::class, $mock);

    $response = $this->getJson('/health');

    $response->assertStatus(503)
        ->assertJsonPath('status', 'degraded')
        ->assertJsonPath('database.status', 'error');
});

it('devuelve 503 en la página de estado cuando MongoDB no está disponible', function (): void {
    $mock = Mockery::mock(HealthCheckService::class);
    $mock->shouldReceive('check')->once()->andReturn([
        'status' => 'degraded',
        'app' => [
            'name' => 'Gestor de Proyectos PMBOK',
            'environment' => 'testing',
            'status' => 'ok',
        ],
        'database' => [
            'driver' => 'mongodb',
            'status' => 'error',
            'message' => 'No se pudo conectar con MongoDB',
        ],
        'timestamp' => now()->toIso8601String(),
    ]);
    $mock->shouldReceive('isHealthy')->once()->andReturn(false);

    $this->app->instance(HealthCheckService::class, $mock);

    $response = $this->get('/');

    $response->assertStatus(503)
        ->assertSee('Degradado')
        ->assertSee('No se pudo conectar con MongoDB');
});
