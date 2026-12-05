<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('protocol', 20)->unique();
            $table->string('access_key_hash');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('complaint_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('complaint_subcategory_id')->nullable()->constrained()->nullOnDelete();

            $table->string('title', 160);
            $table->text('description');
            $table->date('occurred_on')->nullable();
            $table->boolean('is_ongoing')->default(true);
            $table->string('frequency', 20)->default('occasional');

            $table->string('street', 160);
            $table->string('number', 20)->nullable();
            $table->string('region', 120)->index();
            $table->string('reference_point', 255)->nullable();
            $table->string('zip_code', 9)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Identificação (criptografada pela aplicação — LGPD)
            $table->boolean('is_anonymous')->default(false);
            $table->text('reporter_name')->nullable();
            $table->text('reporter_phone')->nullable();
            $table->text('reporter_email')->nullable();
            $table->string('contact_preference', 20)->default('none');

            $table->string('status', 30)->default('received')->index();
            $table->string('priority', 10)->default('normal')->index();
            $table->boolean('is_sensitive')->default(false)->index();
            $table->json('tags')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('personal_data_purged_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('created_at');
        });

        Schema::create('complaint_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 30);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->string('type', 20)->index(); // image|video|audio|document
            $table->unsignedBigInteger('size');
            $table->string('checksum', 64)->nullable();
            // Autorizada pela equipe para uso em relatórios / publicação
            $table->boolean('is_authorized')->default(false);
            $table->timestamps();
        });

        Schema::create('complaint_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            // Somente entradas públicas aparecem no acompanhamento do morador
            $table->boolean('is_public')->default(true);
            $table->timestamps();
            $table->index(['complaint_id', 'created_at']);
        });

        Schema::create('complaint_internal_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('complaint_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_assignments');
        Schema::dropIfExists('complaint_internal_notes');
        Schema::dropIfExists('complaint_histories');
        Schema::dropIfExists('complaint_attachments');
        Schema::dropIfExists('complaints');
    }
};
