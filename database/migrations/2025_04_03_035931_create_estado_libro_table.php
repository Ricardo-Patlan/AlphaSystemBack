<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estado_libro', function (Blueprint $table) {
        $table->id('idEstadoU');
        $table->string('estado', 100);
        $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estado_libro');
    }
};
