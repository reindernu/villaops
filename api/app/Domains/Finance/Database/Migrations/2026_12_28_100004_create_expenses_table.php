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
        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->restrictOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('expense_categories')->restrictOnDelete();
            $table->foreignUuid('expense_preset_id')->nullable()->constrained('expense_presets')->restrictOnDelete();
            $table->string('merchant_name', 160)->nullable();
            $table->string('description', 255)->nullable();
            $table->date('incurred_on');
            $table->bigInteger('amount_minor')->nullable();
            $table->char('currency', 3);
            $table->decimal('fx_rate', 18, 8)->default(1);
            $table->bigInteger('amount_base_minor')->nullable();
            $table->string('paid_by', 12);
            $table->string('bearer', 10);
            $table->string('status', 10);
            $table->string('source', 12);
            $table->timestampTz('confirmed_at')->nullable();
            $table->foreignUuid('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletesTz();

            $table->foreign('currency')->references('code')->on('currencies')->restrictOnDelete();

            $table->index(['account_id', 'status']);
            $table->index(['property_id', 'incurred_on']);
            $table->index(['category_id']);
        });

        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount_minor_check CHECK (amount_minor IS NULL OR amount_minor >= 0)');
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_status_check CHECK (status IN ('draft','confirmed','rejected'))");
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_paid_by_check CHECK (paid_by IN ('owner','manager','cash_float','staff'))");
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_bearer_check CHECK (bearer IN ('owner','manager','guest'))");
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_source_check CHECK (source IN ('manual','preset','recurring','receipt_ai'))");
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_confirmed_complete CHECK (
            status <> 'confirmed' OR (
                amount_minor IS NOT NULL AND
                amount_base_minor IS NOT NULL AND
                category_id IS NOT NULL
            )
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
