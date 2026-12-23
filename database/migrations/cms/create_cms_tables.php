<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_media', function (Blueprint $table) {
            $table->id();
            // With multi-tenancy the row belongs to a tenant; without it every row stays 0, the central level.
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->string('name');
            $table->string('alt')->nullable();
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('cms_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0);
            $table->string('type', 10);
            $table->string('title');
            $table->string('slug');
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->foreignId('cover_id')->nullable()->constrained('cms_media')->nullOnDelete();
            // Only pages with a position are in the menu.
            $table->unsignedSmallInteger('menu_position')->nullable();
            // Null is a draft, and a time still to come is a scheduled entry.
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'type', 'slug']);
            $table->index(['tenant_id', 'type', 'published_at']);
        });

        Schema::create('cms_revisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0)->index();
            $table->foreignId('entry_id')->constrained('cms_entries')->cascadeOnDelete();
            $table->foreignId('replaced_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_revisions');
        Schema::dropIfExists('cms_entries');
        Schema::dropIfExists('cms_media');
    }
};
