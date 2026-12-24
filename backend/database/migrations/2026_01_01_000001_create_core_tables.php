<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('core_countries', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('core_country_provinces', function (Blueprint $table): void {
            $table->id();
            // Match core_countries.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('country_id');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();

            // Hard-deleting a country removes its provinces; normal deletes stay soft.
            $table->foreign('country_id')
                ->references('id')
                ->on('core_countries')
                ->cascadeOnDelete();
        });

        Schema::create('core_currencies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            // ISO 4217 alphabetic code is exactly three characters.
            $table->char('code', 3)->unique();
            $table->string('symbol');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        // Drop children before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('core_currencies');
        Schema::dropIfExists('core_country_provinces');
        Schema::dropIfExists('core_countries');
    }
};
