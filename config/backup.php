<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Database Backup Configuration
    |--------------------------------------------------------------------------
    |
    | Controls how many copies to keep on Dropbox. The backup itself is run by
    | a system cron entry for the site user (`php artisan backup:database`),
    | not the Laravel scheduler. The local dump is written to storage/app/backups/ and then
    | uploaded; the local file is deleted after a successful upload.
    |
    | Several sites may share one Dropbox folder. Pruning only ever touches
    | files whose name starts with this site's filename prefix.
    |
    */

    'keep_copies' => 2,

    'dropbox_folder' => env('DB_BACKUP_DROPBOX_FOLDER', '/db-backups'),

    'filename_prefix' => 'nanybot',

];
