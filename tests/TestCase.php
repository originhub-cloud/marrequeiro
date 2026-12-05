<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Perfis, permissões, categorias e configurações básicas (nenhum dado fictício) */
    protected function seedBase(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, CategorySeeder::class, SettingsSeeder::class]);
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function collaborator(): User
    {
        return User::factory()->collaborator()->create();
    }

    protected function resident(): User
    {
        return User::factory()->create();
    }

    /** Bytes mínimos reais para que a detecção de MIME pelo conteúdo funcione */
    protected function fakeBytes(string $kind): string
    {
        return match ($kind) {
            'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
            'pdf' => "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n",
            'pdf_js' => "%PDF-1.4\n1 0 obj<</Type/Catalog/OpenAction<</S/JavaScript/JS(app.alert(1))>>>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n",
            'mp4' => "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64),
            'mp3' => 'ID3'."\x03\x00\x00\x00\x00\x00\x00".str_repeat("\xFF\xFB\x90\x00", 32),
            'exe' => "MZ\x90\x00\x03\x00\x00\x00".str_repeat("\x00", 64),
            'php' => "<?php echo 'x'; ?>",
        };
    }
}
