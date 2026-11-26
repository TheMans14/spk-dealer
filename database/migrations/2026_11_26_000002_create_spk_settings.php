<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spk_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('criteria');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_settings');
    }
};
