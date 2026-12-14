<?php

namespace App\Controllers;

use App\Libraries\PrinterEscPos;
use App\Models\AntrianModel;
use App\Models\PasienModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\Database\Exceptions\DatabaseException;

class Antrian extends BaseController
{
    use ResponseTrait;

    public function index()
    {
        return view('antrian/kiosk');
    }

    public function halamanTestCetak()
    {
        return view('antrian/test_cetak');
    }

    public function apiTestCetak()
    {
        try {
            (new PrinterEscPos())->cetakAntrian('TEST-001', 'DITUNGGU', [
                'iter' => false,
                'nama' => 'SAMPLE TEST PRINT',
                'norm'  => '0000000',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Uji cetak printer gagal: ' . $e->getMessage());

            return $this->respond([
                'status' => false,
                'pesan'  => 'Uji cetak gagal. Periksa koneksi dan pengaturan printer.',
                'csrf'   => csrf_hash(),
            ], 503);
        }

        return $this->respond([
            'status' => true,
            'pesan'  => 'Data contoh berhasil dikirim ke printer. Pastikan struk TEST-001 tercetak.',
            'csrf'   => csrf_hash(),
        ]);
    }

    // 1. Scan no. RM -> cek pasien dan status iter
    public function pasien(string $norm)
    {
        $norm = preg_replace('/[^0-9]/', '', trim($norm)) ?? '';
        if (strlen($norm) !== 7) {
            return $this->respond(['pesan' => 'Nomor rekam medis tidak valid.', 'csrf' => csrf_hash()], 400);
        }

        try {
            $pasien = (new PasienModel())->cariDenganIter($norm);
        } catch (DatabaseException $e) {
            log_message('error', 'Koneksi data pasien gagal: ' . $e->getMessage());
            return $this->respond(['pesan' => 'Database pasien sedang tidak tersedia. Hubungi petugas.', 'csrf' => csrf_hash()], 503);
        }

        if (! $pasien) {
            return $this->respond(['pesan' => "No. rekam medis {$norm} tidak ditemukan.", 'csrf' => csrf_hash()], 404);
        }

        return $this->respond($pasien);
    }

    // 2-3. Pilih jenis antrian -> simpan -> cetak
    public function cetak()
    {
        $json  = $this->request->getJSON(true) ?? [];
        $norm  = preg_replace('/[^0-9]/', '', trim((string) ($json['norm'] ?? ''))) ?? '';
        $jenis = (string) ($json['jenis'] ?? '');

        if (! in_array($jenis, ['DITUNGGU', 'DIANTAR'], true)) {
            return $this->respond(['pesan' => 'Jenis antrian tidak valid.', 'csrf' => csrf_hash()], 400);
        }
        if (strlen($norm) !== 7) {
            return $this->respond(['pesan' => 'Nomor rekam medis tidak valid.', 'csrf' => csrf_hash()], 400);
        }

        try {
            $pasien = (new PasienModel())->cariDenganIter($norm);
        } catch (DatabaseException $e) {
            log_message('error', 'Koneksi data pasien gagal: ' . $e->getMessage());
            return $this->respond(['pesan' => 'Database pasien sedang tidak tersedia. Hubungi petugas.', 'csrf' => csrf_hash()], 503);
        }
        if (! $pasien) {
            return $this->respond(['pesan' => 'Pasien tidak ditemukan.', 'csrf' => csrf_hash()], 404);
        }

        $model = new AntrianModel();
        $db    = db_connect();

        try {
            $db->transStart();
            $no = $model->nomorBerikut($jenis);
            $id = $model->insert([
                'jenis'   => $jenis,
                'no_urut' => $no['urut'],
                'nomor'   => $no['nomor'],
                'norm'    => $pasien['norm'],
                'is_iter' => $pasien['iter'] ? 'true' : 'false',
                'dicetak' => 'false',
            ], true);
            $db->transComplete();
        } catch (\Throwable $e) {
            if ($db->transStatus() === false) {
                $db->transRollback();
            }
            log_message('error', 'Simpan antrian gagal: ' . $e->getMessage());
            return $this->respond(['pesan' => 'Gagal menyimpan antrian.', 'csrf' => csrf_hash()], 500);
        }

        try {
            (new PrinterEscPos())->cetakAntrian($no['nomor'], $jenis, $pasien);
            $model->update($id, ['dicetak' => 'true']);
            return $this->respond(['nomor' => $no['nomor'], 'dicetak' => true, 'id' => $id, 'csrf' => csrf_hash()]);
        } catch (\Throwable $e) {
            log_message('error', 'Cetak antrian gagal: ' . $e->getMessage());
            return $this->respond([
                'nomor'    => $no['nomor'],
                'dicetak'  => false,
                'id'       => $id,
                'pesan'    => 'Nomor berhasil dibuat, tetapi struk belum tercetak. Hubungi petugas.',
                'csrf'     => csrf_hash(),
            ]);
        }
    }
}
