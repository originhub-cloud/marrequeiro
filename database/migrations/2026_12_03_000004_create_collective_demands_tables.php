<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collective_demands', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('title', 160);
            $table->text('description');
            $table->foreignId('complaint_category_id')->constrained()->restrictOnDelete();
            $table->string('region', 120)->index();
            $table->string('street', 160)->nullable();
            $table->string('reference_point', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('affected_residents')->default(0);
            $table->string('priority', 10)->default('normal')->index();
            $table->string('status', 30)->default('organizing')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('collective_demand_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collective_demand_id')->constrained()->cascadeOnDelete();
            // Uma reclamação pertence a no máximo uma demanda coletiva
            $table->foreignId('complaint_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('collective_demand_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collective_demand_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_demand_histories');
        Schema::dropIfExists('collective_demand_complaints');
        Schema::dropIfExists('collective_demands');
    }
};
