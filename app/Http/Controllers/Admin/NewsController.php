<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Services\AuditLogger;
use App\Services\UploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->string('q')->limit(100)->toString();
        $status = $request->string('status')->toString();

        return view('admin.news.index', [
            'items' => News::with('author')
                ->when($q, fn ($query) => $query->where('title', 'like', "%{$q}%"))
                ->when(in_array($status, ['draft', 'published'], true), fn ($query) => $query->where('status', $status))
                ->latest()->paginate(20)->withQueryString(),
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('admin.news.form', ['news' => new News(['status' => 'draft'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $news = new News($data);
        $news->slug = $this->slug($data['title']);
        $news->author_id = $request->user()->id;
        $this->applyPublication($news, $data);
        if ($request->hasFile('cover')) {
            $news->cover_path = UploadService::publishUploadedImage($request->file('cover'), 'news');
        }
        $news->save();
        AuditLogger::log('news.create', $news, "Notícia criada: {$news->title}");

        return redirect()->route('admin.news.edit', $news)->with('success', 'Notícia salva.');
    }

    public function edit(News $news)
    {
        return view('admin.news.form', ['news' => $news]);
    }

    public function update(Request $request, News $news)
    {
        $data = $this->validated($request, $news);
        $news->fill($data);
        $this->applyPublication($news, $data);
        if ($request->boolean('remove_cover') && $news->cover_path) {
            Storage::disk(config('voz.public_disk'))->delete($news->cover_path);
            $news->cover_path = null;
        }
        if ($request->hasFile('cover')) {
            if ($news->cover_path) {
                Storage::disk(config('voz.public_disk'))->delete($news->cover_path);
            }
            $news->cover_path = UploadService::publishUploadedImage($request->file('cover'), 'news');
        }
        $news->save();
        AuditLogger::log('news.update', $news, "Notícia atualizada: {$news->title}");

        return redirect()->route('admin.news.edit', $news)->with('success', 'Notícia atualizada.');
    }

    public function destroy(News $news)
    {
        $news->delete();
        AuditLogger::log('news.delete', $news, "Notícia excluída: {$news->title}");

        return redirect()->route('admin.news.index')->with('success', 'Notícia excluída.');
    }

    protected function validated(Request $request, ?News $news = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string', 'max:100000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'file', 'max:'.config('voz.uploads.image.max_kb', 8192)],
        ], [], ['title' => 'título', 'summary' => 'resumo', 'content' => 'conteúdo', 'cover' => 'imagem de capa']);

        // Conteúdo rico sanitizado (whitelist do HTMLPurifier), impede XSS armazenado
        $data['content'] = clean($data['content'], 'news');
        if (trim(strip_tags($data['content'])) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['content' => 'O conteúdo não pode ficar vazio.']);
        }
        unset($data['cover']);

        return $data;
    }

    protected function applyPublication(News $news, array $data): void
    {
        if ($data['status'] === 'published') {
            $news->published_at = ! empty($data['published_at']) ? $data['published_at'] : ($news->published_at ?? now());
        } else {
            $news->published_at = ! empty($data['published_at']) ? $data['published_at'] : null;
        }
    }

    protected function slug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 150, '') ?: 'noticia';
        $slug = $base;
        $i = 2;
        while (News::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
