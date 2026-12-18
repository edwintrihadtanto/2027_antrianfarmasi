<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAntrian extends Migration
{
    public function up()
    {
        $this->db->query("
            CREATE TABLE apt_antrian_cekin (
                id          BIGSERIAL PRIMARY KEY,
                tanggal     DATE        NOT NULL DEFAULT CURRENT_DATE,
                jenis       VARCHAR(10) NOT NULL CHECK (jenis IN ('DITUNGGU','DIANTAR')),
                no_urut     INT         NOT NULL,
                nomor       VARCHAR(10) NOT NULL,
                kd_pasien   VARCHAR(30) NOT NULL,
                is_iter     BOOLEAN     NOT NULL DEFAULT FALSE,
                dicetak     BOOLEAN     NOT NULL DEFAULT FALSE,
                created_at  TIMESTAMP   NOT NULL DEFAULT NOW(),
                UNIQUE (tanggal, jenis, no_urut)
            )");
        $this->db->query("CREATE INDEX idx_apt_antrian_cekin_kd_pasien ON apt_antrian_cekin (kd_pasien)");

        $this->db->query("
            CREATE TABLE apt_antrian_cekin_counter (
                tanggal DATE        NOT NULL,
                jenis   VARCHAR(10) NOT NULL,
                terakhir INT        NOT NULL DEFAULT 0,
                PRIMARY KEY (tanggal, jenis)
            )");
    }

    public function down()
    {
        $this->forge->dropTable('apt_antrian_cekin_counter', true);
        $this->forge->dropTable('apt_antrian_cekin', true);
    }
}
