<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintSubcategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Assuntos das reclamações. A escolha é opcional no formulário.
 * Categorias que saíram da lista são excluídas, ou apenas desativadas, se já tiverem reclamações.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // [nome, ícone, cor, sensível, descrição]
            ['Segurança', 'shield', '#B42318', true, 'Furtos, ameaças, pontos de risco e falta de policiamento.'],
            ['Poluição sonora', 'volume', '#7A5AF8', false, 'Som alto, festas e barulho fora de hora.'],
            ['Iluminação pública', 'bulb', '#EBB30A', false, 'Lâmpadas queimadas, ruas escuras e postes danificados.'],
            ['Saúde', 'heart', '#E31B54', false, 'Posto de saúde, atendimento, remédios e focos de doenças.'],
            ['Água', 'droplet', '#0EA5E9', false, 'Falta de água, vazamentos e qualidade da água.'],
            ['Educação', 'book', '#2563D6', false, 'Escola, creche, merenda e transporte escolar.'],
            ['Outros', 'dots', '#64748B', false, 'Qualquer outro problema da comunidade.'],
        ];

        $keep = [];
        foreach ($categories as $i => [$name, $icon, $color, $sensitive, $desc]) {
            $slug = Str::slug($name);
            $keep[] = $slug;
            $category = ComplaintCategory::withTrashed()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'icon' => $icon, 'color' => $color, 'is_sensitive' => $sensitive, 'description' => $desc, 'sort_order' => $i + 1, 'is_active' => true]
            );
            if ($category->trashed()) {
                $category->restore();
            }
        }

        foreach (ComplaintCategory::withTrashed()->whereNotIn('slug', $keep)->get() as $old) {
            $this->retire($old);
        }

        // Subcategorias não são mais usadas no formulário: remove as que não têm reclamações
        foreach (ComplaintSubcategory::all() as $sub) {
            if (Complaint::withTrashed()->where('complaint_subcategory_id', $sub->id)->exists()) {
                $sub->update(['is_active' => false]);
            } else {
                $sub->delete();
            }
        }
    }

    protected function retire(ComplaintCategory $category): void
    {
        $inUse = Complaint::withTrashed()->where('complaint_category_id', $category->id)->exists()
            || $category->recipients()->exists()
            || \App\Models\CommunityPost::withTrashed()->where('complaint_category_id', $category->id)->exists()
            || \App\Models\CollectiveDemand::withTrashed()->where('complaint_category_id', $category->id)->exists();

        if ($inUse) {
            $category->update(['is_active' => false]);
        } else {
            $category->subcategories()->delete();
            $category->forceDelete();
        }
    }
}
