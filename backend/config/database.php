<?php

return [
    // PeopleHub supports Microsoft SQL Server only.
    'default' => env('DB_CONNECTION', 'sqlsrv'),

    'connections' => [
        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'host' => env('DB_HOST', '(localdb)\\MSSQLLocalDB'),
            'port' => env('DB_PORT') ?: null,
            'database' => env('DB_DATABASE', 'HR_PeopleHub'),
            'username' => env('DB_USERNAME') ?: null,
            'password' => env('DB_PASSWORD') ?: null,
            'prefix' => '',
            'prefix_indexes' => true,
            'encrypt' => env('DB_ENCRYPT', 'no'),
            'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'true'),
        ],
    ],

    // Retained for Laravel's migration commands; the PeopleHub schema is installed with SQL scripts.
    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],
];
