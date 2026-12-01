<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
        });
        $adminId = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
        if ($adminId !== null) {
            DB::table('books')->whereNull('user_id')->update(['user_id' => $adminId]);
        }
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
