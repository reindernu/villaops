<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->uuid('property_id');
            $table->string('kind');
            $table->string('status');
            $table->string('source');
            $table->date('check_in');
            $table->date('check_out');
            $table->string('guest_name')->nullable();
            $table->string('ota_reservation_number');
            $table->timestamps();

            $table->unique(['property_id', 'source', 'ota_reservation_number']);
            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_kind_check CHECK (kind IN ('short_stay'))");
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_status_check CHECK (status IN ('ok','cancelled'))");
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_source_check CHECK (source IN ('booking_com'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
