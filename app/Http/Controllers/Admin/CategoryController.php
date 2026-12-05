<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComplaintCategory;
use App\Models\ComplaintSubcategory;
use App\Services\AuditLogger;
use App\Support\Icons;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => ComplaintCategory::withCount(['complaints', 'subcategories'])->with('subcategories')->ordered()->get(),
        ]);
    }

    public function create()
    {
        return view('admin.categories.form', [
            'category' => new ComplaintCategory(['is_active' => true, 'color' => '#198754', 'icon' => 'tag', 'sort_order' => ComplaintCategory::max('sort_order') + 1]),
            'icons' => $this->icons(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slug($data['name']);
        $category = ComplaintCategory::create($data);
        AuditLogger::log('category.create', $category, "Categoria criada: {$category->name}");

        return redirect()->route('admin.categories.edit', $category)->with('success', 'Categoria criada. Adicione as subcategorias, se houver.');
    }

    public function edit(ComplaintCategory $category)
    {
        return view('admin.categories.form', ['category' => $category->load('subcategories'), 'icons' => $this->icons()]);
    }

    public function update(Request $request, ComplaintCategory $category)
    {
        $category->update($this->validated($request));
        AuditLogger::log('category.update', $category, "Categoria atualizada: {$category->name}");

        return redirect()->route('admin.categories.edit', $category)->with('success', 'Categoria atualizada.');
    }

    public function destroy(ComplaintCategory $category)
    {
        // Categorias com reclamações são apenas desativadas, para preservar o histórico
        if ($category->complaints()->withTrashed()->exists()) {
            $category->update(['is_active' => false]);

            return back()->with('warning', 'A categoria possui reclamações e foi apenas desativada (não aparece mais no formulário).');
        }
        $category->subcategories()->delete();
        $category->delete();
        AuditLogger::log('category.delete', $category, "Categoria excluída: {$category->name}");

        return redirect()->route('admin.categories.index')->with('success', 'Categoria excluída.');
    }

    public function storeSubcategory(Request $request, ComplaintCategory $category)
    {
        $data = $this->validatedSub($request);
        $sub = $category->subcategories()->create([
            ...$data,
            'slug' => Str::limit(Str::slug($data['name']), 150, '') ?: 'sub',
            'sort_order' => ($category->subcategories()->max('sort_order') ?? 0) + 1,
        ]);
        AuditLogger::log('subcategory.create', $sub, "Subcategoria criada: {$sub->name} ({$category->name})");

        return back()->with('success', 'Subcategoria adicionada.');
    }

    public function updateSubcategory(Request $request, ComplaintSubcategory $subcategory)
    {
        $subcategory->update($this->validatedSub($request));
        AuditLogger::log('subcategory.update', $subcategory, "Subcategoria atualizada: {$subcategory->name}");

        return back()->with('success', 'Subcategoria atualizada.');
    }

    public function destroySubcategory(ComplaintSubcategory $subcategory)
    {
        if (\App\Models\Complaint::withTrashed()->where('complaint_subcategory_id', $subcategory->id)->exists()) {
            $subcategory->update(['is_active' => false]);

            return back()->with('warning', 'A subcategoria possui reclamações e foi apenas desativada.');
        }
        $subcategory->delete();
        AuditLogger::log('subcategory.delete', null, "Subcategoria excluída: {$subcategory->name}");

        return back()->with('success', 'Subcategoria excluída.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['required', Rule::in(array_keys($this->icons()))],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_sensitive' => ['boolean'],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nome', 'icon' => 'ícone', 'color' => 'cor']);
        $data['is_sensitive'] = $request->boolean('is_sensitive');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    protected function validatedSub(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nome']);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        return $data;
    }

    protected function slug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 150, '') ?: 'categoria';
        $slug = $base;
        $i = 2;
        while (ComplaintCategory::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** @return array<string, string> */
    protected function icons(): array
    {
        $names = array_keys(Icons::PATHS);

        return array_combine($names, $names);
    }
}
