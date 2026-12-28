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
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('code', 40);
            $table->string('kind', 16);
            $table->string('default_bearer', 10);
            $table->smallInteger('sort_order')->default(0);
            $table->timestampTz('archived_at')->nullable();

            $table->unique(['account_id', 'code']);
        });

        DB::statement("ALTER TABLE expense_categories ADD CONSTRAINT expense_categories_kind_check CHECK (kind IN ('operating','maintenance','utilities','supplies','tax','management_fee','other'))");
        DB::statement("ALTER TABLE expense_categories ADD CONSTRAINT expense_categories_bearer_check CHECK (default_bearer IN ('owner','manager','guest'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};
