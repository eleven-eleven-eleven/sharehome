<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        //管理者が登録する資料（住民規約・ゴミの分別表など）
        Schema::create('house_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained('houses');
            $table->string('original_name');
            $table->string('file_path');
            $table->longText('content'); //ファイルから取り出した文字
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('house_documents');
    }
};
