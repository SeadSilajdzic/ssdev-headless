<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();
            // With multi-tenancy the row belongs to a tenant; without it every row stays 0, the central level.
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('buffer_minutes')->default(0);
            $table->decimal('price', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('booking_providers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('booking_provider_service', function (Blueprint $table) {
            $table->foreignId('provider_id')->constrained('booking_providers')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('booking_services')->cascadeOnDelete();
            $table->primary(['provider_id', 'service_id']);
        });

        Schema::create('booking_working_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->foreignId('provider_id')->constrained('booking_providers')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->string('starts_at', 5);
            $table->string('ends_at', 5);
        });

        Schema::create('booking_time_off', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            // Without a provider it closes the calendar for everyone.
            $table->foreignId('provider_id')->nullable()->constrained('booking_providers')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_appointments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->string('reference', 40)->unique();
            $table->foreignId('service_id')->constrained('booking_services')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('booking_providers')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            // The end plus the service's buffer, when the provider is free again.
            $table->dateTime('busy_until');
            $table->string('status', 20);
            $table->decimal('price', 12, 2)->nullable();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 50)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['provider_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_appointments');
        Schema::dropIfExists('booking_time_off');
        Schema::dropIfExists('booking_working_hours');
        Schema::dropIfExists('booking_provider_service');
        Schema::dropIfExists('booking_providers');
        Schema::dropIfExists('booking_services');
    }
};
