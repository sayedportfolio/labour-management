<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    echo "Testing PDF generation...\n";

    // Test PDF generation
    $data = [
        'test' => 'Hello World',
        'date' => now()->format('Y-m-d H:i:s')
    ];

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.test', $data);
    $output = $pdf->output();

    echo "PDF generated successfully! Size: " . strlen($output) . " bytes\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
