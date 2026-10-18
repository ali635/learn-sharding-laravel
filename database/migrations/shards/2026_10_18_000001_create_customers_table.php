<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations on a shard database.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            // Explicit unsignedBigInteger primary key (not auto-increment)
            // IDs are globally allocated by our application to guarantee uniqueness and deterministic routing
            $table->unsignedBigInteger('id')->primary();
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('city', 100)->nullable();
            $table->timestamps();

            // Indexes for common queries
            $table->index('name');
            $table->index('city');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
