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
            $table->foreignId('house_id')->nullable()->after('user_id')->constrained('houses');
        });

        //既存の全住民をデフォルトハウス（houses先頭行）に所属させる
        $defaultHouseId = DB::table('houses')->orderBy('id')->value('id');
        DB::table('residents')->update(['house_id' => $defaultHouseId]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('house_id');
        });
    }
};
