<?php

namespace App\Models;

use CodeIgniter\Model;

class AntrianModel extends Model
{
    protected $table         = 'apt_antrian_cekin';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['tanggal', 'jenis', 'no_urut', 'nomor', 'kd_pasien', 'is_iter', 'dicetak'];
    protected $useTimestamps = false;

    /** Ambil nomor urut berikutnya secara atomik (INSERT ... ON CONFLICT ... RETURNING). */
    public function nomorBerikut(string $jenis): array
    {
        $row = $this->db->query("
            INSERT INTO apt_antrian_cekin_counter (tanggal, jenis, terakhir)
            VALUES (
                CURRENT_DATE,
                ?,
                COALESCE((
                    SELECT MAX(no_urut)
                    FROM apt_antrian_cekin
                    WHERE tanggal = CURRENT_DATE AND jenis = ?
                ), 0) + 1
            )
            ON CONFLICT (tanggal, jenis)
            DO UPDATE SET terakhir = GREATEST(
                apt_antrian_cekin_counter.terakhir,
                COALESCE((
                    SELECT MAX(no_urut)
                    FROM apt_antrian_cekin
                    WHERE tanggal = CURRENT_DATE AND jenis = ?
                ), 0)
            ) + 1
            RETURNING terakhir", [$jenis, $jenis, $jenis])->getRowArray();

        $urut   = (int) $row['terakhir'];
        $prefix = $jenis === 'DITUNGGU' ? 'B' : 'A';

        return ['urut' => $urut, 'nomor' => $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT)];
    }
}
