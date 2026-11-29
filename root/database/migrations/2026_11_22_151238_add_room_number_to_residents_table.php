<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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
        Schema::table('residents', function (Blueprint $table) {
            $table->unsignedInteger('room_number')->nullable()->after('birthplace');
        });

        // 既存住民には仮の部屋番号（101番から連番）を割り当てる
        DB::statement('UPDATE residents SET room_number = 100 + id WHERE room_number IS NULL');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn('room_number');
        });
    }
};
