<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 管理方法が「回収」のグッズに、目標回収個数を登録できるようにする（NULL は未設定）
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('user_goods', function (Blueprint $table) {
            $table->unsignedInteger('target_quantity')->nullable()->after('collect_type');
        });
    }

    public function down(): void
    {
        Schema::table('user_goods', function (Blueprint $table) {
            $table->dropColumn('target_quantity');
        });
    }
};
