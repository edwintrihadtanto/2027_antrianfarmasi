<?php

namespace App\Models;

use CodeIgniter\Model;

class PasienModel extends Model
{
    protected $table      = 'pasien';
    protected $primaryKey = 'kd_pasien';

    /** Cari identitas pasien berdasarkan nomor rekam medis 7 digit. */
    public function cariPasien(string $norm): ?array
    {
        $digits = preg_replace('/[^0-9]/', '', $norm) ?? '';
        if (strlen($digits) !== 7) {
            return null;
        }

        $formatted = substr($digits, 0, 1) . '-' . substr($digits, 1, 2) . '-'
            . substr($digits, 3, 2) . '-' . substr($digits, 5, 2);

        $row = $this->db->query(
            "SELECT p.kd_pasien, p.nama
             FROM pasien p
             WHERE p.kd_pasien = ?
                OR REPLACE(REPLACE(CAST(p.kd_pasien AS TEXT), '-', ''), ' ', '') = ?
             ORDER BY CASE WHEN p.kd_pasien = ? THEN 0 ELSE 1 END
             LIMIT 1",
            [$formatted, $digits, $formatted]
        )->getRowArray();

        if ($row === null) {
            return null;
        }

        $row['kd_pasien'] = (string) $row['kd_pasien'];
        $row['norm'] = $digits;

        return $row;
    }

    /** Ambil jadwal mendatang untuk unit asal dari jadwal ITER terdekat. */
    public function cariJadwalIterBerikutnya(string $norm): array
    {
        $digits = preg_replace('/[^0-9]/', '', $norm) ?? '';
        if (strlen($digits) !== 7) {
            return [];
        }

        $formatted = substr($digits, 0, 1) . '-' . substr($digits, 1, 2) . '-'
            . substr($digits, 3, 2) . '-' . substr($digits, 5, 2);

        return $this->db->query(
            "WITH jadwal_mendatang AS (
                SELECT tgl_jadwal, iter_ke, asal_kd_unit
                FROM apt_resep_iter_jadwal
                WHERE (
                        kd_pasien = ?
                        OR REPLACE(REPLACE(CAST(kd_pasien AS TEXT), '-', ''), ' ', '') = ?
                )
                  AND tgl_jadwal::date > CURRENT_DATE
             ),
             unit_terdekat AS (
                SELECT asal_kd_unit
                FROM jadwal_mendatang
                ORDER BY tgl_jadwal::date ASC, iter_ke ASC NULLS LAST
                LIMIT 1
             )
             SELECT jadwal_mendatang.tgl_jadwal,
                    jadwal_mendatang.iter_ke,
                    jadwal_mendatang.asal_kd_unit
             FROM jadwal_mendatang
             JOIN unit_terdekat
               ON jadwal_mendatang.asal_kd_unit IS NOT DISTINCT FROM unit_terdekat.asal_kd_unit
             ORDER BY jadwal_mendatang.tgl_jadwal::date ASC,
                      jadwal_mendatang.iter_ke ASC NULLS LAST",
            [$formatted, $digits]
        )->getResultArray();
    }

    /** Cari pasien dan evaluasi status kunjungan serta jadwal ITER hari ini. */
    public function cariDenganIter(string $norm): ?array
    {
        $digits = preg_replace('/[^0-9]/', '', $norm) ?? '';
        $formatted = strlen($digits) === 7
            ? substr($digits, 0, 1) . '-' . substr($digits, 1, 2) . '-' . substr($digits, 3, 2) . '-' . substr($digits, 5, 2)
            : null;

        $row = $this->db->query(
            'SELECT p.kd_pasien, p.nama
             FROM pasien p
             WHERE p.kd_pasien = ?
                OR p.kd_pasien = ?
                OR REPLACE(REPLACE(CAST(p.kd_pasien AS TEXT), \'-\', \'\'), \' \', \'\') = ?
             LIMIT 1',
            [$norm, $formatted, $digits]
        )->getRowArray();

        if (! $row) {
            return null;
        }

        $kdPasien = (string) $row['kd_pasien'];
        $terdaftar = $this->db->query(
            'SELECT EXISTS (
                SELECT 1
                FROM kunjungan k
                JOIN transaksi t
                  ON t.kd_pasien = k.kd_pasien
                 AND t.urut_masuk = k.urut_masuk
                 AND DATE(t.tgl_transaksi) = DATE(k.tgl_masuk)
                WHERE k.kd_pasien = ?
                  AND DATE(k.tgl_masuk) = CURRENT_DATE
             ) AS terdaftar',
            [$kdPasien]
        )->getRowArray();

        $jadwal = $this->db->query(
            'SELECT tgl_jadwal, iter_ke, asal_kd_unit
             FROM apt_resep_iter_jadwal
             WHERE kd_pasien = ?
                OR REPLACE(REPLACE(CAST(kd_pasien AS TEXT), \'-\', \'\'), \' \', \'\') = ?
             ORDER BY tgl_jadwal DESC
             LIMIT 1',
            [$kdPasien, $digits]
        )->getRowArray();

        $terdaftarHariIni = in_array($terdaftar['terdaftar'] ?? false, [true, 't', 'true', 1, '1'], true);
        $iter = $jadwal !== null;
        $tanggalJadwal = $jadwal['tgl_jadwal'] ?? null;
        $jadwalHariIni = $iter && $tanggalJadwal === date('Y-m-d');

        $row['kd_pasien'] = $kdPasien;
        $row['norm'] = $digits;
        $row['iter'] = $iter;
        $row['terdaftar_hari_ini'] = $terdaftarHariIni;
        $row['tanggal_jadwal'] = $tanggalJadwal;
        $row['jadwal_hari_ini'] = $jadwalHariIni;
        $row['asal_kd_unit'] = $jadwal['asal_kd_unit'] ?? null;
        $row['iter_ke'] = $jadwal['iter_ke'] ?? null;

        if ($terdaftarHariIni) {
            $row['boleh_lanjut'] = true;
        } elseif ($jadwalHariIni) {
            $row['boleh_lanjut'] = false;
        } elseif ($iter) {
            $row['boleh_lanjut'] = false;
            $row['pesan'] = 'Pengambilan obat belum waktunya. Jadwal pengambilan: ' . $tanggalJadwal . '.';
        } else {
            $row['boleh_lanjut'] = false;
            $row['pesan'] = 'Pasien belum terdaftar dan belum memiliki jadwal resep ITER hari ini.';
        }

        return $row;
    }

    public function daftarIterHariIni(array $pasien): bool
    {
        if (($pasien['jadwal_hari_ini'] ?? false) !== true
            || ($pasien['terdaftar_hari_ini'] ?? false) === true) {
            return true;
        }

        $db = db_connect();
        $unit = (string) ($pasien['asal_kd_unit'] ?? '');
        if ($unit === '') {
            throw new \RuntimeException('Unit jadwal ITER tidak tersedia.');
        }

        $kasirUnit = $db->query(
            'SELECT kd_kasir FROM kasir_unit WHERE kd_unit = ? AND kd_asal = ? LIMIT 1',
            [$unit, '1']
        )->getRow();

        if (! $kasirUnit) {
            throw new \RuntimeException('Kasir unit jadwal ITER tidak ditemukan.');
        }

        $db->transStart();
        $counter = $db->query(
            'UPDATE kasir SET counter = counter + 1
             WHERE kd_kasir = ?
             RETURNING counter',
            [(string) $kasirUnit->kd_kasir]
        )->getRow();

        if (! $counter) {
            $db->transRollback();
            throw new \RuntimeException('Counter transaksi kasir tidak ditemukan.');
        }

        $noTransaksi = str_pad((string) $counter->counter, 7, '0', STR_PAD_LEFT);
        $urut = $db->query(
            'SELECT COALESCE(MAX(urut_masuk), 0) + 1 AS urut_masuk
             FROM kunjungan
             WHERE DATE(tgl_masuk) = CURRENT_DATE
               AND kd_unit = ?
               AND kd_pasien = ?',
            [$unit, (string) $pasien['kd_pasien']]
        )->getRow();
        $urutMasuk = (int) $urut->urut_masuk;

        $db->query(
            'INSERT INTO kunjungan
                (kd_pasien, tgl_masuk, kd_unit, urut_masuk, kd_customer, kd_user,
                 kd_dokter, asal_pasien, kd_rujukan, jam_masuk, cara_penerimaan)
             VALUES (?, CURRENT_DATE, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, ?)',
            [
                (string) $pasien['kd_pasien'],
                $unit,
                $urutMasuk,
                '0',
                '0',
                '0',
                '1',
                '0',
                '0',
            ]
        );

        $db->query(
            'INSERT INTO transaksi
                (kd_kasir, no_transaksi, kd_pasien, tgl_transaksi, kd_unit,
                 urut_masuk, kd_user, kd_dokter)
             VALUES (?, ?, ?, CURRENT_DATE, ?, ?, ?, ?)',
            [
                (string) $kasirUnit->kd_kasir,
                $noTransaksi,
                (string) $pasien['kd_pasien'],
                $unit,
                $urutMasuk,
                '0',
                '0',
            ]
        );

        $db->transComplete();
        if ($db->transStatus() === false) {
            $db->transRollback();
            throw new \RuntimeException('Pendaftaran ITER hari ini gagal.');
        }

        return true;
    }
}
