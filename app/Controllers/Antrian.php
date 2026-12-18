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

    private function urlJadwalIter(string $norm): string
    {
        $basePath = rtrim((string) parse_url(site_url('antrian'), PHP_URL_PATH), '/');

        return $basePath . '/iter-belum-waktunya/' . rawurlencode($norm);
    }

    public function halamanTestCetak()
    {
        return view('antrian/test_cetak');
    }

    public function halamanJadwalIterBelumWaktunya(string $norm)
    {
        $norm = preg_replace('/[^0-9]/', '', trim($norm)) ?? '';
        if (strlen($norm) !== 7) {
            $this->response->setStatusCode(400);

            return view('antrian/iter_belum_waktunya', [
                'status' => 'invalid',
                'norm' => $norm,
                'jadwal' => [],
                'asal_kd_unit' => null,
            ]);
        }

        try {
            $jadwal = (new PasienModel())->cariJadwalIterBerikutnya($norm);
        } catch (DatabaseException $e) {
            log_message('error', 'Pemeriksaan jadwal ITER gagal: ' . $e->getMessage());
            $this->response->setStatusCode(503);

            return view('antrian/iter_belum_waktunya', [
                'status' => 'database_error',
                'norm' => $norm,
                'jadwal' => [],
                'asal_kd_unit' => null,
            ]);
        }

        if ($jadwal === []) {
            $this->response->setStatusCode(404);

            return view('antrian/iter_belum_waktunya', [
                'status' => 'not_found',
                'norm' => $norm,
                'jadwal' => [],
                'asal_kd_unit' => null,
            ]);
        }

        $bulanIndonesia = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $jadwalTampil = [];
        foreach ($jadwal as $item) {
            $tanggal = new \DateTimeImmutable((string) $item['tgl_jadwal']);
            $jadwalTampil[] = [
                'tanggal' => $tanggal->format('d-m-Y'),
                'tanggal_panjang' => $tanggal->format('j') . ' '
                    . $bulanIndonesia[(int) $tanggal->format('n')] . ' ' . $tanggal->format('Y'),
                'iter_ke' => $item['iter_ke'] ?? null,
            ];
        }

        return view('antrian/iter_belum_waktunya', [
            'status' => 'not_due',
            'norm' => $norm,
            'jadwal' => $jadwalTampil,
            'asal_kd_unit' => $jadwal[0]['asal_kd_unit'] ?? null,
        ]);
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

    public function pasien(string $norm)
    {
        $norm = preg_replace('/[^0-9]/', '', trim($norm)) ?? '';
        if (strlen($norm) !== 7) {
            return $this->respond(['pesan' => 'Nomor rekam medis tidak valid.', 'csrf' => csrf_hash()], 400);
        }

        $pasienModel = new PasienModel();

        try {
            $pasien = $pasienModel->cariPasien($norm);
        } catch (DatabaseException $e) {
            log_message('error', 'Pencarian pasien gagal: ' . $e->getMessage());

            return $this->respond([
                'pesan' => 'Data pasien sedang tidak dapat diperiksa. Hubungi petugas.',
                'csrf' => csrf_hash(),
            ], 503);
        }

        if ($pasien === null) {
            return $this->respond([
                'pesan' => 'Nomor rekam medis tidak ditemukan.',
                'csrf' => csrf_hash(),
            ], 404);
        }

        try {
            $jadwal = $pasienModel->cariJadwalIterBerikutnya($norm);
        } catch (DatabaseException $e) {
            log_message('error', 'Pemeriksaan jadwal ITER gagal: ' . $e->getMessage());

            return $this->respond([
                'pesan' => 'Jadwal pengambilan obat sedang tidak dapat diperiksa. Hubungi petugas.',
                'csrf' => csrf_hash(),
            ], 503);
        }

        if ($jadwal !== []) {
            return $this->respond([
                'kode' => 'ITER_BELUM_WAKTUNYA',
                'pesan' => 'Pengambilan obat ITER belum waktunya.',
                'url' => $this->urlJadwalIter($norm),
                'csrf' => csrf_hash(),
            ], 409);
        }

        return $this->respond([
            'norm' => $norm,
            'nama' => $pasien['nama'],
            'iter' => false,
            'csrf' => csrf_hash(),
        ]);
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

        $pasienModel = new PasienModel();

        try {
            $pasien = $pasienModel->cariPasien($norm);
        } catch (DatabaseException $e) {
            log_message('error', 'Pencarian pasien gagal saat membuat antrian: ' . $e->getMessage());

            return $this->respond([
                'pesan' => 'Data pasien sedang tidak dapat diperiksa. Hubungi petugas.',
                'csrf' => csrf_hash(),
            ], 503);
        }

        if ($pasien === null) {
            return $this->respond([
                'pesan' => 'Nomor rekam medis tidak ditemukan.',
                'csrf' => csrf_hash(),
            ], 404);
        }

        try {
            $jadwal = $pasienModel->cariJadwalIterBerikutnya($norm);
        } catch (DatabaseException $e) {
            log_message('error', 'Pemeriksaan jadwal ITER gagal saat membuat antrian: ' . $e->getMessage());

            return $this->respond([
                'pesan' => 'Jadwal pengambilan obat sedang tidak dapat diperiksa. Hubungi petugas.',
                'csrf' => csrf_hash(),
            ], 503);
        }

        if ($jadwal !== []) {
            return $this->respond([
                'kode' => 'ITER_BELUM_WAKTUNYA',
                'pesan' => 'Pengambilan obat ITER belum waktunya.',
                'url' => $this->urlJadwalIter($norm),
                'csrf' => csrf_hash(),
            ], 409);
        }

        $pasien['iter'] = false;

        $model = new AntrianModel();
        $db    = db_connect();

        try {
            $db->transStart();
            $no = $model->nomorBerikut($jenis);
            $id = $model->insert([
                'jenis'   => $jenis,
                'no_urut' => $no['urut'],
                'nomor'   => $no['nomor'],
                'kd_pasien' => $pasien['kd_pasien'],
                'is_iter'   => $pasien['iter'] ? 'true' : 'false',
                'dicetak'   => 'false',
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
