<?php

$dirs = [
    'storage/app/salary-slips',
    'storage/app/master-salary-slips'
];

foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
        echo "Created directory: $dir\n";
    } else {
        echo "Directory already exists: $dir\n";
    }
}

echo "Directories check completed.\n";
