<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notification_delivery_attempts', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('message_id')->constrained('notification_messages')->cascadeOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->string('provider', 64);
            $table->enum('status_before', ['queued', 'sent', 'delivered', 'discarded']);
            $table->enum('status_after', ['queued', 'sent', 'delivered', 'discarded'])->nullable();
            $table->string('provider_message_id')->nullable()->index();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();

            $table->unique(['message_id', 'attempt_number']);
            $table->index(['message_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_delivery_attempts');
    }
};
