<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engagement_events', static function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id')->nullable()->index();
            $table->string('event')->index();
            $table->json('properties')->nullable();
            $table->string('provider')->index();
            $table->string('provider_event_id')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_events');
    }
};
