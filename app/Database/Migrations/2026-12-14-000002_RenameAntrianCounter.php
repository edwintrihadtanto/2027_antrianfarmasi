<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RenameAntrianCounter extends Migration
{
    public function up()
    {
        $this->db->query("
            DO \$\$
            BEGIN
                IF to_regclass('antrian_counter') IS NOT NULL
                   AND to_regclass('apt_antrian_counter') IS NULL THEN
                    ALTER TABLE antrian_counter RENAME TO apt_antrian_counter;
                END IF;
            END
            \$\$");
    }

    public function down()
    {
        $this->db->query("
            DO \$\$
            BEGIN
                IF to_regclass('apt_antrian_counter') IS NOT NULL
                   AND to_regclass('antrian_counter') IS NULL THEN
                    ALTER TABLE apt_antrian_counter RENAME TO antrian_counter;
                END IF;
            END
            \$\$");
    }
}
