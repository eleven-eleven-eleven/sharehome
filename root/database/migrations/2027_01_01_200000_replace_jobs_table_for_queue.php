<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    //以前の「職業」用のjobsテーブル（未使用）を、Laravelのキューが使う同じ名前のテーブルに置き換える
    public function up(): void
    {
        //万が一データが入っている環境では、消さずに名前を変えて残す
        if (DB::table('jobs')->exists()) {
            Schema::rename('jobs', 'legacy_jobs');
        } else {
            Schema::drop('jobs');
        }

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }

    public function down(): void
    {
        Schema::drop('jobs');

        if (Schema::hasTable('legacy_jobs')) {
            Schema::rename('legacy_jobs', 'jobs');

            return;
        }

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->softDeletes();
            $table->timestamps();
        });
    }
};
