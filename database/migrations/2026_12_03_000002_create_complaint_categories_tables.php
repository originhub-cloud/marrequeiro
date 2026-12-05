<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 80)->unique();
            $table->string('description', 500)->nullable();
            $table->string('icon', 40)->default('tag');
            $table->string('color', 7)->default('#198754');
            // Reclamações desta categoria têm acesso restrito (ameaças, violência, conflitos)
            $table->boolean('is_sensitive')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('complaint_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 80);
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['complaint_category_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_subcategories');
        Schema::dropIfExists('complaint_categories');
    }
};
