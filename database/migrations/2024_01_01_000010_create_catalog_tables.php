<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('country')->nullable();
            $table->timestamps();
        });

        Schema::create('generics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('brand_id')->nullable()->index();
            $table->string('brand_name')->index();
            $table->string('slug')->index();
            $table->enum('type', ['allopathic', 'herbal'])->default('allopathic')->index();
            $table->string('dosage_form')->nullable()->index();
            $table->foreignId('generic_id')->nullable()->constrained('generics')->nullOnDelete();
            $table->foreignId('manufacturer_id')->nullable()->constrained('manufacturers')->nullOnDelete();
            $table->string('strength')->nullable();
            $table->string('package_container', 512)->nullable();
            $table->string('package_size')->nullable();
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['brand_name', 'generic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('generics');
        Schema::dropIfExists('manufacturers');
    }
};
