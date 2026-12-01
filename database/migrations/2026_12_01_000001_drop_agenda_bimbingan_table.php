<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('agenda_bimbingan');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Fitur agenda bimbingan telah dihapus permanen dari sistem MagKom.
    }
};
