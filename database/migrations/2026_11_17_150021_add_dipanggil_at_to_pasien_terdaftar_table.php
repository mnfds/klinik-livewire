<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pasien_terdaftars', function (Blueprint $table) {
            $table->timestamp('dipanggil_at')->nullable()->after('status_terdaftar');
        });
    }

    public function down(): void
    {
        Schema::table('pasien_terdaftars', function (Blueprint $table) {
            $table->dropColumn('dipanggil_at');
        });
    }
};
