<?php

return [
    // This directory contains database records and private medical documents.
    'directory' => env('PHARMANET_BACKUP_DIRECTORY', storage_path('app/backups')),
    'mysqldump' => env('PHARMANET_MYSQLDUMP', 'mysqldump'),
    'timeout' => 600,
];
