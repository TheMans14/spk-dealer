<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->renameColumn('role', 'previous_role'));
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', ['admin_pusat', 'pimpinan_pusat'])->default('pimpinan_pusat'));
        DB::table('users')->where('previous_role', 'admin')->update(['role' => 'admin_pusat']);
        DB::table('users')->where('previous_role', '!=', 'admin')->update(['is_active' => false, 'remember_token' => null]);
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('previous_role'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->renameColumn('role', 'central_role'));
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', ['admin', 'manajer', 'viewer'])->default('viewer'));
        DB::table('users')->where('central_role', 'admin_pusat')->update(['role' => 'admin']);
        DB::table('users')->where('central_role', 'pimpinan_pusat')->where('is_active', true)->update(['role' => 'manajer']);
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('central_role'));
    }
};
