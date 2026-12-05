<?php

namespace Database\Factories;

use App\Enums\ComplaintStatus;
use App\Enums\Priority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Services\CodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Usada apenas em testes automatizados. Nunca é executada pelos seeders de produção.
 *
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    protected $model = Complaint::class;

    /** Chave de acesso em claro usada nos testes (o banco guarda apenas o hash) */
    public const ACCESS_KEY = 'ABCD-EFGH-JKLM';

    public function definition(): array
    {
        return [
            'complaint_category_id' => fn () => ComplaintCategory::where('is_sensitive', false)->value('id'),
            'title' => 'Poste apagado na rua principal',
            'description' => 'O poste em frente ao número 120 está apagado há duas semanas, deixando a rua escura à noite.',
            'is_ongoing' => true,
            'frequency' => 'permanent',
            'street' => 'Rua Principal',
            'number' => '120',
            'region' => 'Centro',
            'latitude' => -10.1234567,
            'longitude' => -48.7654321,
            'is_anonymous' => false,
            'reporter_name' => 'Maria Teste',
            'reporter_phone' => '(63) 99999-0000',
            'reporter_email' => 'maria@example.com',
            'contact_preference' => 'email',
            'status' => ComplaintStatus::Received,
            'priority' => Priority::Normal,
            'is_sensitive' => false,
            'terms_accepted_at' => now(),
        ];
    }

    public function configure(): static
    {
        // O protocolo é sequencial do dia: só é definido depois de gravar, para que lotes (count > 1) não colidam
        return $this->afterMaking(function (Complaint $c) {
            $c->protocol ??= 'TMP-'.bin2hex(random_bytes(6));
            $c->access_key_hash ??= Hash::make(self::ACCESS_KEY);
        })->afterCreating(function (Complaint $c) {
            if (str_starts_with($c->protocol, 'TMP-')) {
                $c->protocol = CodeGenerator::protocol();
                $c->saveQuietly();
            }
        });
    }

    public function anonymous(): static
    {
        return $this->state(fn () => ['is_anonymous' => true, 'reporter_name' => null, 'reporter_phone' => null, 'reporter_email' => null, 'contact_preference' => 'none']);
    }

    public function sensitive(): static
    {
        return $this->state(fn () => [
            'is_sensitive' => true,
            'complaint_category_id' => ComplaintCategory::where('is_sensitive', true)->value('id'),
        ]);
    }

    public function status(ComplaintStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
