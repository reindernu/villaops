<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedSmallInteger('income_vat_bp')->default(1100);
            $table->unsignedSmallInteger('payment_fee_bp')->default(230);
            $table->unsignedInteger('payment_fee_tolerance_minor')->default(1000);
            $table->string('booking_com_hotel_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['income_vat_bp', 'payment_fee_bp', 'payment_fee_tolerance_minor', 'booking_com_hotel_id']);
        });
    }
};
