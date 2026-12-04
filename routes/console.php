<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('app:info', function (): void {
    $this->info('Gestor de Proyectos de Software (PMBOK 7.ª edición)');
})->purpose('Muestra información básica del sistema');
