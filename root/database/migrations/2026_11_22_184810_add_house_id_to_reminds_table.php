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
        Schema::table('reminds', function (Blueprint $table) {
            $table->foreignId('house_id')->nullable()->after('is_checked')->constrained('houses');
        });

        //既存の全リマインドをデフォルトハウス（houses先頭行）に所属させる
        $defaultHouseId = DB::table('houses')->orderBy('id')->value('id');
        DB::table('reminds')->update(['house_id' => $defaultHouseId]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reminds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('house_id');
        });
    }
};
