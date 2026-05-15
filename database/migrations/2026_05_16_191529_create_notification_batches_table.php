<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notification_batches', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('idempotency_key')->unique();
            $table->enum('channel', ['sms', 'email']);
            $table->enum('priority', ['transactional', 'marketing']);
            $table->string('message_subject')->nullable();
            $table->text('message_body');
            $table->unsignedInteger('total_recipients');
            $table->timestampTz('accepted_at');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_batches');
    }
};
