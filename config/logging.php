<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Processor\PsrLogMessageProcessor;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that is utilized to write
    | messages to your logs. The value provided here should match one of
    | the channels present in the list of "channels" configured below.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    |--------------------------------------------------------------------------
    | Deprecations Log Channel
    |--------------------------------------------------------------------------
    |
    | This option controls the log channel that should be used to log warnings
    | regarding deprecated PHP and library features. This allows you to get
    | your application ready for upcoming major versions of dependencies.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Laravel
    | utilizes the Monolog PHP logging library, which includes a variety
    | of powerful log handlers and formatters that you're free to use.
    |
    | Available drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog", "custom", "stack"
    |
    */

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) env('LOG_STACK', 'single')),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],

        // Error & konflik modul Rencana Overhaul & Pengadaan (storage/logs/overhaul-planning-*.log).
        'overhaul_planning' => [
            'driver' => 'daily',
            'path' => storage_path('logs/overhaul-planning.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_OVERHAUL_PLANNING_DAYS', 30),
            'replace_placeholders' => true,
        ],

        // Error & konflik modul Rencana Kerja Barang (storage/logs/schedule-barang-*.log).
        'schedule_barang' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule-barang.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_SCHEDULE_BARANG_DAYS', 30),
            'replace_placeholders' => true,
        ],

        // Error & konflik modul Rencana Kerja Jasa (storage/logs/schedule-jasa-*.log).
        'schedule_jasa' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule-jasa.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_SCHEDULE_JASA_DAYS', 30),
            'replace_placeholders' => true,
        ],

        // Error & konflik modul Rencana Kerja Capex (storage/logs/schedule-capex-*.log).
        'schedule_capex' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule-capex.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_SCHEDULE_CAPEX_DAYS', 30),
            'replace_placeholders' => true,
        ],

        // Error & konflik modul Rencana Kerja Fabrikasi (storage/logs/schedule-fabrikasi-*.log).
        'schedule_fabrikasi' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule-fabrikasi.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_SCHEDULE_FABRIKASI_DAYS', 30),
            'replace_placeholders' => true,
        ],

        // Error & konflik modul Rencana Kerja PGO & TS (storage/logs/schedule-pgo-*.log).
        'schedule_pgo' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule-pgo.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_SCHEDULE_PGO_DAYS', 30),
            'replace_placeholders' => true,
        ],

        // Error & konflik modul Rencana Kerja Notulensi Rapat & TOR (storage/logs/schedule-notulensi-rapat-*.log).
        'schedule_notulensi_rapat' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule-notulensi-rapat.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_SCHEDULE_NOTULENSI_DAYS', 30),
            'replace_placeholders' => true,
        ],

        // Error & audit Portal Pengajuan Rencana Kerja User (storage/logs/schedule-user-portal-*.log).
        'schedule_user_portal' => [
            'driver' => 'daily',
            'path' => storage_path('logs/schedule-user-portal.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_SCHEDULE_PORTAL_DAYS', 30),
            'replace_placeholders' => true,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => env('LOG_SLACK_USERNAME', env('APP_NAME', 'Laravel')),
            'emoji' => env('LOG_SLACK_EMOJI', ':boom:'),
            'level' => env('LOG_LEVEL', 'critical'),
            'replace_placeholders' => true,
        ],

        'papertrail' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),
            'handler_with' => [
                'host' => env('PAPERTRAIL_URL'),
                'port' => env('PAPERTRAIL_PORT'),
                'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
            ],
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'stderr' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'handler_with' => [
                'stream' => 'php://stderr',
            ],
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => env('LOG_LEVEL', 'debug'),
            'facility' => env('LOG_SYSLOG_FACILITY', LOG_USER),
            'replace_placeholders' => true,
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];
