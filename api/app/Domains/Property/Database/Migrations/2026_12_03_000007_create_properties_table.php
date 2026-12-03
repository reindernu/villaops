<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->string('name');
            $table->string('slug');
            $table->string('timezone');
            $table->char('base_currency', 3);
            $table->integer('pb1_rate_bp')->default(0);
            $table->bigInteger('float_minor')->default(0);
            $table->timestamps();

            $table->unique(['account_id', 'slug']);
            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreign('base_currency')->references('code')->on('currencies');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
