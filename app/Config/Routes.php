<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Antrian::index');

$routes->group('antrian', static function ($routes) {
    $routes->get('/', 'Antrian::index');                          // halaman kiosk
    $routes->get('test-cetak', 'Antrian::halamanTestCetak');      // halaman uji printer
    $routes->get('iter-belum-waktunya/(:segment)', 'Antrian::halamanJadwalIterBelumWaktunya/$1');
    $routes->get('api/pasien/(:segment)', 'Antrian::pasien/$1');  // validasi RM + jadwal ITER
    $routes->post('api/cetak', 'Antrian::cetak');                 // 2-3. buat nomor + cetak
    $routes->post('api/test-cetak', 'Antrian::apiTestCetak', ['filter' => 'csrf']);
});

$routes->post('transaksi/buat-transaksi-kunjungan-iter', 'Transaksi::buat_transaksi_kunjungan_iter');