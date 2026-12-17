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
        Schema::create('booking_incomes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->uuid('property_id');
            $table->uuid('booking_id')->unique();
            $table->string('invoice_number')->nullable();
            $table->char('currency', 3);
            $table->bigInteger('final_minor');
            $table->bigInteger('commission_minor');
            $table->bigInteger('payment_fee_minor')->nullable();
            $table->string('outside_received_by')->nullable();
            $table->bigInteger('outside_amount_minor')->nullable();
            $table->string('closed_month', 7)->nullable();
            $table->bigInteger('closed_net_minor')->nullable();
            $table->timestamps();

            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->foreign('currency')->references('code')->on('currencies');
        });

        DB::statement(
            'ALTER TABLE booking_incomes ADD CONSTRAINT booking_incomes_outside_received_by_check'
            ." CHECK (outside_received_by IN ('manager','owner','nobody'))",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_incomes');
    }
};
