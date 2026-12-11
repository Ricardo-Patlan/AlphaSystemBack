<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estado_usuario', function (Blueprint $table) {
            $table->id('idEstadoUsr');
            $table->string('estadoUsr', 50);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estado_usuario');
    }
};
