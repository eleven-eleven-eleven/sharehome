<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //doctrine/dbal未導入のため change() ではなく生SQLでNULL許容に変更する
        DB::statement('ALTER TABLE residents MODIFY job VARCHAR(255) NULL');
        DB::statement('ALTER TABLE residents MODIFY birthplace VARCHAR(255) NULL');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('ALTER TABLE residents MODIFY job VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE residents MODIFY birthplace VARCHAR(255) NOT NULL');
    }
};
