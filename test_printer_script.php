<?php

// Load CI4
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
require_once __DIR__ . '/app/Config/Paths.php';
$paths = new Config\Paths();
require_once $paths->systemDirectory . '/bootstrap.php';

use App\Libraries\PrinterEscPos;

try {
    echo "Mencoba test print ke 192.168.0.114:9100...\n";
    $printer = new PrinterEscPos();
    $printer->cetakAntrian('TEST-002', 'DITUNGGU', [
        'nama' => 'TEST DARI AI',
        'norm' => '0000002',
        'iter' => false
    ]);
    echo "Berhasil mengirim data ke printer.\n";
} catch (\Exception $e) {
    echo "Gagal: " . $e->getMessage() . "\n";
}
