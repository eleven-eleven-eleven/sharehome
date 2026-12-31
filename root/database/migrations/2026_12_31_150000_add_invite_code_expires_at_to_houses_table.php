<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dateTime('invite_code_expires_at')->nullable()->after('invite_code');
        });

        //発行済みのコードは、この機能の導入時点から7日間有効とする
        DB::table('houses')->update(['invite_code_expires_at' => now()->addDays(7)]);
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn('invite_code_expires_at');
        });
    }
};
