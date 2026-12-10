<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_idempotency_keys', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key_hash', 64);
            $table->text('response_body')->nullable();
            $table->primary(['user_id', 'key_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_idempotency_keys');
    }
};
