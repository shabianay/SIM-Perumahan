<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks gabungan untuk query yang berjalan terjadwal atau di setiap dasbor:
 * pengingat & tunggakan (bills), kedaluwarsa kode bayar tiap 15 menit (payments),
 * antrean tiket berdasarkan SLA (tickets).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', fn (Blueprint $table) => $table->index(['status', 'due_date']));
        Schema::table('payments', fn (Blueprint $table) => $table->index(['status', 'expires_at']));
        Schema::table('tickets', fn (Blueprint $table) => $table->index(['status', 'sla_due_at']));
    }

    public function down(): void
    {
        Schema::table('bills', fn (Blueprint $table) => $table->dropIndex(['status', 'due_date']));
        Schema::table('payments', fn (Blueprint $table) => $table->dropIndex(['status', 'expires_at']));
        Schema::table('tickets', fn (Blueprint $table) => $table->dropIndex(['status', 'sla_due_at']));
    }
};
