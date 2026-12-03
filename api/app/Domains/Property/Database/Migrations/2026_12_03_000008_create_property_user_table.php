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
        Schema::create('property_user', function (Blueprint $table) {
            $table->uuid('property_id');
            $table->uuid('user_id');
            $table->string('access');

            $table->primary(['property_id', 'user_id']);
            $table->index('user_id');

            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE property_user ADD CONSTRAINT property_user_access_check CHECK (access IN ('manage', 'work', 'view'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('property_user');
    }
};
