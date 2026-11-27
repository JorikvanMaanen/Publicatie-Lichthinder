<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_usage_statistics', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedBigInteger('login_count')->default(0);
            $table->unsignedBigInteger('usage_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_usage_statistics');
    }
};
