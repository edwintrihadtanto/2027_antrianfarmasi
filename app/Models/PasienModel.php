<?php

namespace App\Models;

use CodeIgniter\Model;

class PasienModel extends Model
{
    protected $table      = 'pasien';
    protected $primaryKey = 'norm';

    /**
     * Cari pasien berdasarkan no. rekam medis dan tentukan apakah iter.
     * SESUAIKAN nama tabel/kolom dengan database SIMRS Anda.
     * Asumsi: pasien(norm, nama) dan resep(norm, iter, sisa_iter)
     */
    public function cariDenganIter(string $norm): ?array
    {
        $digits = preg_replace('/[^0-9]/', '', $norm) ?? '';
        $formatted = null;

        if (strlen($digits) === 7) {
            $formatted = substr($digits, 0, 1) . '-'
                . substr($digits, 1, 2) . '-'
                . substr($digits, 3, 2) . '-'
                . substr($digits, 5, 2);
        }

        $row = $this->db->query("
            SELECT p.norm, p.nama,
                   EXISTS (
                       SELECT 1 FROM resep r
                       WHERE r.norm = p.norm AND r.iter > 0 AND r.sisa_iter > 0
                   ) AS iter
            FROM pasien p
            WHERE p.norm = ?
               OR p.norm = ?
               OR REPLACE(REPLACE(CAST(p.norm AS TEXT), '-', ''), ' ', '') = ?
            LIMIT 1", [
                $norm,
                $formatted,
                $digits,
            ])->getRowArray();

        if (! $row) {
            return null;
        }

        // Driver Postgre mengembalikan boolean sebagai 't' / 'f'
        $row['iter'] = in_array($row['iter'], [true, 't', 'true', 1, '1'], true);

        return $row;
    }
}
