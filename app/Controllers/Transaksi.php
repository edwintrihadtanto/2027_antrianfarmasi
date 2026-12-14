<?php

namespace App\Controllers;

use CodeIgniter\API\ResponseTrait;

class Transaksi extends BaseController
{
    use ResponseTrait;

    /**
     * Membuat kunjungan dan transaksi baru untuk alur resep ITER.
     *
     * CATATAN PENYESUAIAN:
     * [P1] kd_unit khusus ITER belum dikonfirmasi. Gunakan sys_setting
     *      key_data='kd_unit_iter'; jangan gunakan kd_unit IKF ('76') sebagai fallback.
     * [P2] Aturan pembentukan kd_pasien untuk pasien baru perlu disesuaikan
     *      dengan getIdRWJ/format nomor rekam medis SIMRS.
     * [P3] Pemilihan kasir_unit dan kd_kasir untuk unit ITER perlu diverifikasi.
     * [P4] Tabel detail khusus ITER (pengganti/penyesuaian ikf_detail) perlu
     *      dikonfirmasi sebelum insert produksi dijalankan.
     */
    public function buat_transaksi_kunjungan_iter()
    {
        $input = $this->request->getJSON(true) ?? [];

        $nama       = trim((string) ($input['nama'] ?? ''));
        $alamat     = trim((string) ($input['alamat'] ?? ''));
        $tglLahir   = trim((string) ($input['tglLahir'] ?? ''));
        $nik        = trim((string) ($input['nik'] ?? ''));
        $kelamin    = trim((string) ($input['kelamin'] ?? ''));
        $telepon    = trim((string) ($input['telepon'] ?? ''));
        $penjamin   = trim((string) ($input['penjamin'] ?? ''));
        $user       = trim((string) ($input['user'] ?? ''));
        $catatan    = trim((string) ($input['catatan'] ?? ''));
        $klinis     = trim((string) ($input['uraianklinis'] ?? ''));
        $tglKunjungan = trim((string) ($input['tgglkunjung'] ?? date('Y-m-d')));
        $kelurahan  = trim((string) ($input['kelurahan'] ?? ''));
        $kdPasien   = trim((string) ($input['kd_pasien'] ?? ''));
        $jenisKunjungan = (string) ($input['jenis_kunjungan'] ?? '');
        $dokter     = trim((string) ($input['dokter'] ?? ''));
        $caraTerima = trim((string) ($input['forensik_penatajasa_cara_terima'] ?? ''));
        $kdRujukan  = trim((string) ($input['forensik_penatajasa_kd_rujukan'] ?? ''));

        if ($nama === '') {
            return $this->respond(['sukses' => false, 'code' => 'XX', 'pesan' => 'Nama pasien harus diisi'], 400);
        }
        if ($penjamin === '') {
            return $this->respond(['sukses' => false, 'code' => 'XX', 'pesan' => 'Penjamin pasien harus diisi'], 400);
        }
        if ($kelurahan === '') {
            return $this->respond(['sukses' => false, 'code' => 'XX', 'pesan' => 'Kelurahan harus diisi'], 400);
        }
        if ($dokter === '') {
            return $this->respond(['sukses' => false, 'code' => 'XX', 'pesan' => 'Dokter harus diisi'], 400);
        }
        if (! in_array($jenisKunjungan, ['0', '1'], true)) {
            return $this->respond(['sukses' => false, 'code' => 'XX', 'pesan' => 'Jenis kunjungan tidak valid'], 400);
        }
        if ($jenisKunjungan === '1' && $kdPasien === '') {
            return $this->respond(['sukses' => false, 'code' => 'XX', 'pesan' => 'Kode pasien lama harus diisi'], 400);
        }

        $db = db_connect();

        // [P1] Placeholder unit khusus ITER. Sesuaikan key sys_setting setelah dikonfirmasi.
        $settingUnit = $db->table('sys_setting')
            ->select('setting')
            ->where('key_data', 'kd_unit_iter')
            ->get()
            ->getRow();

        $unit = $settingUnit ? trim((string) $settingUnit->setting) : '';
        if ($unit === '') {
            return $this->respond([
                'sukses' => false,
                'code'   => 'XX',
                'pesan'  => 'Setting kd_unit_iter belum dikonfigurasi.',
                // [P1] Evaluasi: nama key dan kode unit khusus ITER.
            ], 422);
        }

        $db->transStart();

        try {
            if ($jenisKunjungan === '0') {
                // [P2] Ganti blok pembentukan kode dengan getIdRWJ khusus SIMRS jika tersedia.
                $kodePasien = $kdPasien !== '' ? $kdPasien : $this->buatKodePasienIter($db);

                if ($nik !== '' && $nik !== '0') {
                    $pasienNik = $db->query(
                        'SELECT kd_pasien, nama
                         FROM pasien
                         WHERE no_pengenal = ?
                           AND no_pengenal NOT IN (?, ?)
                         LIMIT 1',
                        [$nik, '', '0']
                    )->getRow();

                    if ($pasienNik) {
                        $db->transRollback();
                        return $this->respond([
                            'sukses' => false,
                            'code'   => 'XX',
                            'pesan'  => 'NIK ' . $nik . ' sudah terdaftar pada Rekam Medis '
                                . $pasienNik->kd_pasien . ' atas nama ' . $pasienNik->nama
                                . '. Silakan daftar dengan rekam medis tersebut.',
                        ], 409);
                    }
                }

                $this->insertPasien(
                    $db,
                    $kodePasien,
                    $nama,
                    $alamat,
                    $tglLahir,
                    $nik,
                    $kelamin,
                    $telepon,
                    $kelurahan
                );
            } else {
                $this->updatePasien(
                    $db,
                    $kdPasien,
                    $nama,
                    $alamat,
                    $tglLahir,
                    $nik,
                    $kelamin,
                    $telepon,
                    $kelurahan
                );
                $kodePasien = $kdPasien;
            }

            $pasien = $db->table('pasien')
                ->where('kd_pasien', $kodePasien)
                ->get()
                ->getRow();

            if (! $pasien) {
                throw new \RuntimeException('Pasien hasil simpan tidak ditemukan.');
            }

            // [P3] Verifikasi mapping kasir_unit untuk unit ITER.
            $kasirUnit = $db->query(
                'SELECT kd_kasir FROM kasir_unit WHERE kd_unit = ? AND kd_asal = ?',
                [$unit, '1']
            )->getRow();

            if (! $kasirUnit) {
                throw new \RuntimeException('Kasir untuk unit ITER tidak ditemukan.');
            }

            $counter = $db->query(
                'UPDATE kasir SET counter = counter + 1
                 WHERE kd_kasir = ?
                 RETURNING counter',
                [$kasirUnit->kd_kasir]
            )->getRow();

            if (! $counter) {
                throw new \RuntimeException('Counter transaksi kasir tidak ditemukan.');
            }

            $noTransaksi = str_pad((string) $counter->counter, 7, '0', STR_PAD_LEFT);

            $urutMasuk = $db->query(
                'SELECT COALESCE((
                    SELECT MAX(urut_masuk)
                    FROM kunjungan
                    WHERE DATE(tgl_masuk) = CURRENT_DATE
                      AND kd_unit = ?
                      AND kd_pasien = ?
                 ), 0) + 1 AS urut_masuk',
                [$unit, $pasien->kd_pasien]
            )->getRow();

            $urutMasukTerakhir = (int) $urutMasuk->urut_masuk;

            if ($kdRujukan === '') {
                $kdRujukan = '0';
            }
            if ($caraTerima === '') {
                $caraTerima = '0';
            }

            $db->query(
                'INSERT INTO kunjungan
                    (kd_pasien, tgl_masuk, kd_unit, urut_masuk, kd_customer, kd_user,
                     kd_dokter, asal_pasien, kd_rujukan, jam_masuk, cara_penerimaan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, ?)',
                [
                    $pasien->kd_pasien,
                    $tglKunjungan,
                    $unit,
                    $urutMasukTerakhir,
                    $penjamin,
                    $user,
                    $dokter,
                    '1',
                    $kdRujukan,
                    $caraTerima,
                ]
            );

            $db->query(
                'INSERT INTO transaksi
                    (kd_kasir, no_transaksi, kd_pasien, tgl_transaksi, kd_unit,
                     urut_masuk, kd_user, kd_dokter)
                 VALUES (?, ?, ?, CURRENT_DATE, ?, ?, ?, ?)',
                [
                    $kasirUnit->kd_kasir,
                    $noTransaksi,
                    $pasien->kd_pasien,
                    $unit,
                    $urutMasukTerakhir,
                    $user,
                    $dokter,
                ]
            );

            // [P4] Detail ITER belum dipastikan. Jangan diasumsikan sebagai ikf_detail.
            //       Evaluasi dan ganti nama tabel/kolom dengan skema detail ITER.
            $db->query(
                'INSERT INTO ikf_detail
                    (kd_kasir, no_transaksi, kd_pasien, kd_unit, kd_user,
                     tgl_masuk, klinis, catatan, urut_masuk)
                 VALUES (?, ?, ?, ?, ?, CURRENT_DATE, ?, ?, ?)',
                [
                    $kasirUnit->kd_kasir,
                    $noTransaksi,
                    $pasien->kd_pasien,
                    $unit,
                    $user,
                    $klinis,
                    $catatan,
                    $urutMasukTerakhir,
                ]
            );

            $db->transComplete();

            if (! $db->transStatus()) {
                throw new \RuntimeException('Transaksi database tidak berhasil diselesaikan.');
            }

            return $this->respond([
                'sukses'       => true,
                'status'       => 'sukses',
                'code'         => '200',
                'pesan'        => 'Berhasil Simpan',
                'kd_pasien'    => $pasien->kd_pasien,
                'no_transaksi' => $noTransaksi,
                'urut_masuk'   => $urutMasukTerakhir,
                'kd_unit'      => $unit,
                'evaluasi'     => [
                    'P1_kd_unit_iter',
                    'P2_kode_pasien',
                    'P3_mapping_kasir_iter',
                    'P4_detail_iter',
                ],
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal membuat transaksi kunjungan ITER: ' . $e->getMessage());

            return $this->respond([
                'sukses' => false,
                'status' => 'gagal',
                'code'   => 'XX',
                'pesan'  => 'Silakan hubungi admin.',
            ], 500);
        }
    }

    // [P2] Placeholder pembentuk kd_pasien. Ganti dengan getIdRWJ sesuai SIMRS.
    private function buatKodePasienIter($db): string
    {
        $terakhir = $db->query(
            "SELECT kd_pasien
             FROM pasien
             WHERE kd_pasien ~ '^[0-9]+$'
             ORDER BY CAST(kd_pasien AS BIGINT) DESC
             LIMIT 1"
        )->getRow();

        if (! $terakhir) {
            return '1';
        }

        return (string) ((int) $terakhir->kd_pasien + 1);
    }

    private function insertPasien(
        $db,
        string $kode,
        string $nama,
        string $alamat,
        string $tglLahir,
        string $nik,
        string $kelamin,
        string $telepon,
        string $kelurahan
    ): void {
        $db->query(
            'INSERT INTO pasien
                (kd_pasien, nama, alamat, tgl_lahir, no_pengenal, jenis_kelamin,
                 telepon, kd_kelurahan, kd_kelurahan_ktp)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $kode,
                $nama,
                $alamat,
                $tglLahir,
                $nik,
                $kelamin,
                $telepon,
                $kelurahan,
                $kelurahan,
            ]
        );
    }

    private function updatePasien(
        $db,
        string $kode,
        string $nama,
        string $alamat,
        string $tglLahir,
        string $nik,
        string $kelamin,
        string $telepon,
        string $kelurahan
    ): void {
        $db->query(
            'UPDATE pasien
             SET nama = ?, alamat = ?, tgl_lahir = ?, no_pengenal = ?,
                 jenis_kelamin = ?, telepon = ?, kd_kelurahan = ?,
                 kd_kelurahan_ktp = ?
             WHERE kd_pasien = ?',
            [
                $nama,
                $alamat,
                $tglLahir,
                $nik,
                $kelamin,
                $telepon,
                $kelurahan,
                $kelurahan,
                $kode,
            ]
        );
    }
}
