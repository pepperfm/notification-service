<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notification_messages', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('batch_id')->constrained('notification_batches')->cascadeOnDelete();
            $table->string('recipient_id');
            $table->enum('status', ['queued', 'sent', 'delivered', 'discarded'])->default('queued');
            $table->timestampTz('queued_at');
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('discarded_at')->nullable();
            $table->string('provider_message_id')->nullable()->index();
            $table->string('last_error_code')->nullable();
            $table->text('last_error_message')->nullable();
            $table->timestampsTz();

            $table->unique(['batch_id', 'recipient_id']);
            $table->index(['batch_id', 'status']);
            $table->index(['recipient_id', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_messages');
    }
};
