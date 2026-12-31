<?php

use App\Models\House;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->string('invite_code', 20)->nullable()->unique()->after('address');
        });

        //既存のハウスにも招待コードを発行する
        foreach (DB::table('houses')->pluck('id') as $id) {
            DB::table('houses')->where('id', $id)->update(['invite_code' => House::generateInviteCode()]);
        }
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropUnique(['invite_code']);
            $table->dropColumn('invite_code');
        });
    }
};
