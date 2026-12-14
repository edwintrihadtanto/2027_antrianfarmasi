<?php

namespace App\Libraries;

/** Cetak struk antrian ke printer thermal ESC/POS lewat TCP (RAW port 9100). */
class PrinterEscPos
{
    private string $ip;
    private int $port;

    public function __construct()
    {
        $this->ip   = trim((string) env('printer.ip', '192.168.0.114'));
        $this->port = (int) env('printer.port', 9100);

        if (filter_var($this->ip, FILTER_VALIDATE_IP) === false) {
            throw new \RuntimeException("Alamat IP printer tidak valid: {$this->ip}");
        }
        if ($this->port < 1 || $this->port > 65535) {
            throw new \RuntimeException("Port printer tidak valid: {$this->port}");
        }
    }

    public function cetakAntrian(string $nomor, string $jenis, array $pasien): void
    {
        $ESC = "\x1b";
        $GS  = "\x1d";

        $data = '';
        foreach (['LEMBAR 1 - DIBAWA PASIEN', 'LEMBAR 2 - SERAHKAN PETUGAS FARMASI'] as $labelLembar) {
            $data .=
                $ESC . "@" .
                $ESC . "a\x01" . $ESC . "E\x01" . "ANTRIAN APOTEK\n" . $ESC . "E\x00" .
                $ESC . "E\x01" . $labelLembar . "\n" . $ESC . "E\x00" .
                "--------------------------------\n" .
                ($jenis === 'DITUNGGU' ? "DITUNGGU\n" : "DIANTAR\n") .
                $GS . "!\x33" . $nomor . "\n" . $GS . "!\x00" .
                ($pasien['iter'] ? $ESC . "E\x01" . "** RESEP ITER **\n" . $ESC . "E\x00" : "") .
                "--------------------------------\n" .
                $ESC . "a\x00" .
                "Nama : " . $this->bersih($pasien['nama']) . "\n" .
                "No RM: " . $this->bersih($pasien['norm']) . "\n" .
                "Waktu: " . date('d/m/Y H:i:s') . "\n\n\n\n" .
                $GS . "V\x41\x03";
        }

        $lastError = 'Printer tidak dapat dihubungi.';

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $errno  = 0;
            $errstr = '';
            $fp = @fsockopen($this->ip, $this->port, $errno, $errstr, 3);

            if (! $fp) {
                $lastError = "Printer {$this->ip}:{$this->port} tidak dapat dihubungi ({$errstr}).";
                continue;
            }

            stream_set_timeout($fp, 3);
            $sent = 0;
            $length = strlen($data);
            $failed = false;

            while ($sent < $length) {
                $written = fwrite($fp, substr($data, $sent));
                if ($written === false || $written === 0) {
                    $failed = true;
                    break;
                }
                $sent += $written;
            }

            $timedOut = stream_get_meta_data($fp)['timed_out'] ?? false;
            fclose($fp);

            if (! $failed && ! $timedOut && $sent === $length) {
                return;
            }

            $lastError = 'Gagal mengirim data lengkap ke printer.';
        }

        throw new \RuntimeException($lastError);
    }

    private function bersih(string $s): string
    {
        return preg_replace('/[^\x20-\x7E]/', '', $s) ?? '';
    }
}
