<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelompok_magang', function (Blueprint $table) {
            if (! Schema::hasColumn('kelompok_magang', 'foto')) {
                $table->string('foto')->nullable()->after('nama_kelompok');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kelompok_magang', function (Blueprint $table) {
            if (Schema::hasColumn('kelompok_magang', 'foto')) {
                $table->dropColumn('foto');
            }
        });
    }
};
