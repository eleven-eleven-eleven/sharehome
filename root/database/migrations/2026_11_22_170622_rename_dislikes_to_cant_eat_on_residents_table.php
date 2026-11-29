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
        //doctrine/dbal未導入のため renameColumn() ではなく生SQLでカラム名を変更する
        DB::statement('ALTER TABLE residents RENAME COLUMN dislikes TO cant_eat');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('ALTER TABLE residents RENAME COLUMN cant_eat TO dislikes');
    }
};
