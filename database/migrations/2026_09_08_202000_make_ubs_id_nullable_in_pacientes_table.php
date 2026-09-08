<?php

declare(strict_types=1);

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
        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropForeign(['ubs_id']);
        });

        Schema::table('pacientes', function (Blueprint $table) {
            $table->unsignedBigInteger('ubs_id')->nullable()->change();
            $table->foreign('ubs_id')->references('id')->on('ubs')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropForeign(['ubs_id']);
        });

        Schema::table('pacientes', function (Blueprint $table) {
            $table->unsignedBigInteger('ubs_id')->nullable(false)->change();
            $table->foreign('ubs_id')->references('id')->on('ubs')->restrictOnDelete();
        });
    }
};
