<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perumahan, tipe rumah, unit, site plan, riwayat perubahan, progres pembangunan,
 * penghuni, dan kendaraan (F-02, F-13, F-14, F-15).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('house_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('land_area', 8, 2);
            $table->decimal('building_area', 8, 2);
            $table->unsignedTinyInteger('bedrooms')->default(2);
            $table->unsignedTinyInteger('bathrooms')->default(1);
            $table->unsignedBigInteger('ipl_amount')->default(0);
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('block', 10)->index();
            $table->string('number', 10);
            $table->foreignId('house_type_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('price');
            $table->string('sales_status', 20)->default('tersedia')->index();
            $table->string('stock_status', 20)->default('indent')->index();
            $table->string('occupancy_status', 20)->default('kosong');
            $table->unsignedTinyInteger('construction_progress')->default(0);
            $table->timestamp('progress_updated_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('plan_x')->default(0);
            $table->unsignedSmallInteger('plan_y')->default(0);
            $table->unsignedSmallInteger('plan_w')->default(60);
            $table->unsignedSmallInteger('plan_h')->default(45);
            $table->text('notes')->nullable();
            $table->boolean('is_published')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['block', 'number']);
        });

        Schema::create('unit_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field', 40);
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('construction_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('percent');
            $table->string('photo_path')->nullable();
            $table->string('note')->nullable();
            $table->date('reported_at');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('relation', 20); // pemilik | penyewa | keluarga
            $table->boolean('is_primary')->default(false);
            $table->text('nik')->nullable(); // terenkripsi
            $table->date('moved_in_at')->nullable();
            $table->timestamps();
            $table->index(['unit_id', 'relation']);
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('plate_number', 20)->index();
            $table->string('type', 10); // mobil | motor
            $table->string('brand')->nullable();
            $table->string('color')->nullable();
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['otp_codes', 'vehicles', 'residents', 'construction_updates', 'unit_histories', 'units', 'house_types', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
