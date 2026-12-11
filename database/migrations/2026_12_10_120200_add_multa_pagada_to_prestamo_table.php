<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestamo', function (Blueprint $table) {
            $table->decimal('multaPagada', 10, 2)->default(0)->after('multa');
        });
    }

    public function down(): void
    {
        Schema::table('prestamo', function (Blueprint $table) {
            $table->dropColumn('multaPagada');
        });
    }
};
