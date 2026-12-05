<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 30)->index();
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Competência do destinatário: quais categorias ele recebe nos relatórios por órgão
        Schema::create('complaint_category_recipient', function (Blueprint $table) {
            $table->foreignId('recipient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('complaint_category_id')->constrained()->cascadeOnDelete();
            // Nomes explícitos: o MySQL limita identificadores a 64 caracteres
            $table->primary(['recipient_id', 'complaint_category_id'], 'category_recipient_primary');
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('type', 20)->default('manual'); // weekly|manual
            $table->string('title');
            $table->date('period_start');
            $table->date('period_end');
            $table->foreignId('recipient_id')->nullable()->constrained()->nullOnDelete();
            $table->json('category_ids')->nullable();
            $table->json('stats')->nullable();
            $table->text('executive_summary')->nullable();
            $table->text('conclusion')->nullable();
            $table->text('expected_actions')->nullable();
            $table->string('status', 20)->default('draft')->index();
            // Versão restrita: inclui identificação dos reclamantes (somente com base legal)
            $table->boolean('is_restricted')->default(false);
            $table->text('restricted_justification')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('report_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->boolean('include_evidence')->default(true);
            $table->unique(['report_id', 'complaint_id']);
        });

        Schema::create('forwarding_batches', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('recipient_id')->constrained()->restrictOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject');
            $table->text('notes')->nullable();
            $table->string('channel', 20)->nullable();
            $table->string('status', 30)->default('preparing')->index();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('external_protocol')->nullable();
            $table->date('response_due_on')->nullable();
            $table->timestamp('no_response_notified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('forwarding_batch_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forwarding_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collective_demand_id')->nullable()->constrained()->nullOnDelete();
            $table->unique(['forwarding_batch_id', 'complaint_id'], 'forwarding_batch_complaint_unique');
        });

        Schema::create('forwarding_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forwarding_batch_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('recipient_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forwarding_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recipient_id')->constrained()->restrictOnDelete();
            $table->foreignId('collective_demand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('complaint_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('received_at');
            $table->text('content');
            $table->string('classification', 30)->index();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            // Publicação no histórico público somente após revisão (texto revisado, sem dados sensíveis)
            $table->boolean('is_public')->default(false);
            $table->text('public_summary')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        // Anexos administrativos (comprovantes de envio, documentos de resposta)
        Schema::create('document_attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->string('disk', 30);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('kind', 30)->default('document'); // receipt|document
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');
        Schema::dropIfExists('recipient_responses');
        Schema::dropIfExists('forwarding_history');
        Schema::dropIfExists('forwarding_batch_complaints');
        Schema::dropIfExists('forwarding_batches');
        Schema::dropIfExists('report_complaints');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('complaint_category_recipient');
        Schema::dropIfExists('recipients');
    }
};
