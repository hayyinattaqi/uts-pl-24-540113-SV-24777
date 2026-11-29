<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_disposals', function (Blueprint $table) {
            $table->id();
            // UNIQUE: satu batch hanya boleh dimusnahkan sekali, dijaga oleh database.
            $table->foreignId('batch_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('reason', 255);
            $table->dateTime('disposed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_disposals');
    }
};
