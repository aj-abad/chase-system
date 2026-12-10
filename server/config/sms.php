<?php

return [
    /*
    | SMS ingestion source. Today a mock Android-sms SQLite file; later a real
    | phone-export written to the same schema (point SMS_SOURCE_DB at it).
    */
    'source_name' => env('SMS_SOURCE_NAME', 'sqlite-mock'),
    'source_db' => env('SMS_SOURCE_DB', is_file(base_path('bootstrap/.chase-package'))
        ? '' : storage_path('app/sms/mock.db')),
];
