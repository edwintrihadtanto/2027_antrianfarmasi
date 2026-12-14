<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RenameTblTes extends Migration
{
    public function up()
    {
        $this->db->query("
            DO \$\$
            BEGIN
                IF to_regclass('tbl_tes') IS NOT NULL
                   AND to_regclass('testing_table') IS NULL THEN
                    ALTER TABLE tbl_tes RENAME TO testing_table;
                END IF;
            END
            \$\$");
    }

    public function down()
    {
        $this->db->query("
            DO \$\$
            BEGIN
                IF to_regclass('testing_table') IS NOT NULL
                   AND to_regclass('tbl_tes') IS NULL THEN
                    ALTER TABLE testing_table RENAME TO tbl_tes;
                END IF;
            END
            \$\$");
    }
}
