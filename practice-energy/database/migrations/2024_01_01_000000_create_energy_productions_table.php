<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('energy_productions', function (Blueprint $table) {
            $table->id();
            $table->string('region');
            $table->string('country');
            $table->decimal('year_2000', 8, 2);
            $table->decimal('year_2005', 8, 2);
            $table->decimal('year_2010', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('energy_productions');
    }
};
