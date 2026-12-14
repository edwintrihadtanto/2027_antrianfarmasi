<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DropTestingTable extends Migration
{
    public function up()
    {
        $this->forge->dropTable('testing_table', true);
    }

    public function down()
    {
        $this->db->query("
            CREATE TABLE testing_table (
                id BIGSERIAL PRIMARY KEY
            )");
    }
}
