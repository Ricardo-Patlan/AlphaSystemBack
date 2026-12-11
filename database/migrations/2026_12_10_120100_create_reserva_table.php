<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reserva', function (Blueprint $table) {
            $table->id('idReserva');
            $table->unsignedBigInteger('idUsuario');
            $table->string('idLibro');
            $table->enum('estado', ['pendiente', 'notificada', 'atendida', 'cancelada'])->default('pendiente');
            $table->timestamp('fechaNotificacion')->nullable();
            $table->timestamps();

            $table->foreign('idUsuario')->references('idUsr')->on('usuario')->cascadeOnDelete();
            $table->foreign('idLibro')->references('isbn')->on('libro')->cascadeOnDelete();
            $table->index(['idLibro', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserva');
    }
};
