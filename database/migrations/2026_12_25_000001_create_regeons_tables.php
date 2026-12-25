<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // region_countries is shared with vm-engine/synmod-region, so it may already be there.
        if (! Schema::hasTable('region_countries')) {
            Schema::create('region_countries', function (Blueprint $table) {
                $table->id();
                $table->char('code', 2)->unique();
                $table->string('name', 100);
            });
        }

        if (! Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('country_id')->constrained('region_countries')->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('regions')->cascadeOnDelete();
                $table->unsignedSmallInteger('level');
                $table->string('code', 20);
                $table->string('name', 150);
                $table->unique(['country_id', 'code']);
                $table->index(['country_id', 'level']);
            });
        }

        if (! Schema::hasTable('region_postal_codes')) {
            Schema::create('region_postal_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
                $table->string('code', 20);
                $table->unique(['region_id', 'code']);
                $table->index('code');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('region_postal_codes');
        Schema::dropIfExists('regions');
        // Left in place while synmod-region's tables still reference it.
        if (! Schema::hasTable('region_provinces')) {
            Schema::dropIfExists('region_countries');
        }
    }
};
