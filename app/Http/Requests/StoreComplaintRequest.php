<?php

namespace App\Http\Requests;

use App\Enums\Frequency;
use App\Services\UploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Formulário simplificado de reclamação:
 * assunto (opcional), título, descrição, frequência, fotos (opcional) e nome (se identificada).
 */
class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->title) ? trim($this->title) : $this->title,
            'reporter_name' => is_string($this->reporter_name) ? trim($this->reporter_name) : $this->reporter_name,
            'complaint_category_id' => $this->complaint_category_id ?: null,
        ]);
    }

    public function rules(): array
    {
        $maxKb = max(array_column(config('voz.uploads.types'), 'max_kb'));

        return [
            'complaint_category_id' => ['nullable', 'integer', Rule::exists('complaint_categories', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'frequency' => ['required', Rule::enum(Frequency::class)],

            // Evidências opcionais (o tipo real é verificado pelo conteúdo no UploadService)
            'attachments' => ['nullable', 'array', 'max:'.config('voz.uploads.max_files')],
            'attachments.*' => ['file', 'max:'.$maxKb, 'extensions:'.implode(',', UploadService::allowedExtensions())],

            'is_anonymous' => ['required', 'boolean'],
            'reporter_name' => [Rule::requiredIf(fn () => ! $this->boolean('is_anonymous')), 'nullable', 'string', 'min:2', 'max:120'],

            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'reporter_name.required' => 'Informe seu nome ou escolha a reclamação anônima.',
            'terms.accepted' => 'É necessário aceitar os Termos de Uso e a Política de Privacidade.',
            'attachments.max' => 'Você pode anexar no máximo :max arquivos.',
            'attachments.*.max' => 'Um dos arquivos excede o tamanho máximo permitido.',
            'attachments.*.extensions' => 'Um dos arquivos não é de um formato aceito (fotos, vídeos, áudios ou PDF).',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'título',
            'complaint_category_id' => 'assunto',
            'description' => 'descrição',
            'frequency' => 'frequência',
            'reporter_name' => 'nome',
        ];
    }
}
