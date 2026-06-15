<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rental_listings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();

            $table->string('name');
            $table->text('description');
            $table->decimal('price_per_day', 10, 2);
            $table->unsignedInteger('total_quantity')->default(1);
            $table->unsignedInteger('preparation_days')->default(0)->comment('É necessário um intervalo de alguns dias entre as reservas para limpeza/preparação.');
            $table->boolean('is_active')->default(true);
            $table->json('images')->nullable();
            $table->string('category')->nullable();
            $table->timestamps();

            $table->softDeletes();

            $table->index(['is_active', 'deleted_at']);
            $table->index('owner_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_listings');
    }
};
