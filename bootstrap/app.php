<?php

use Illuminate\Foundation\Application;
use Illuminate\Console\Scheduling\Schedule;
use App\Console\Commands\CheckExpiredMedications;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
        api: __DIR__ . '/../routes/api.php'
    )
    ->withMiddleware(function (Middleware $middleware) {

        // Existing CSRF exception (لم يتم تغييره)
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);

        // ⭐ إضافة ميدل وير patient.auth فقط بدون تغيير أي شيء آخر
        $middleware->alias([
            'patient.auth' => \App\Http\Middleware\PatientAuth::class,

        ]);

    })
    ->withBroadcasting(
        __DIR__ . '/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum']],
    )
    ->withExceptions(function (Exceptions $exceptions) {
        // Customize exception handling here if needed
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('expired:check')->everyMinute(); // مؤقتًا للتجربة
    })
    ->withCommands([
        CheckExpiredMedications::class,
    ])
    ->create();
