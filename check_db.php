<?php
// Load CI4 - trying a different bootstrap
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
$pathsConfig = 'app/Config/Paths.php';
require_once $pathsConfig;
$paths = new Config\Paths();
require_once $paths->systemDirectory . '/bootstrap.php';

// We need to initialize the application to use Models
$app = \Config\Services::codeigniter();
$app->initialize();

use App\Models\AntrianModel;

$model = new AntrianModel();
$records = $model->where('kd_pasien', '0-00-00-02')->findAll();

echo json_encode($records, JSON_PRETTY_PRINT);
