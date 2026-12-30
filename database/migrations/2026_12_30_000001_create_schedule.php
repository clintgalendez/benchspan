<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table): void {
            $table->string('code', 12)->primary();
            $table->string('name');
            $table->string('detail');
        });

        Schema::create('slots', function (Blueprint $table): void {
            $table->string('machine', 12);
            $table->foreign('machine')->references('code')->on('machines');
            $table->date('day');
            $table->unsignedTinyInteger('hour');
            $table->uuid('booking')->index();
            $table->char('owner', 64)->nullable();

            $table->primary(['day', 'machine', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slots');
        Schema::dropIfExists('machines');
    }
};
