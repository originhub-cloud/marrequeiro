<?php

use App\Http\Controllers\AccountabilityController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyComplaintController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');

// Reclamações
Route::get('/reclamar', [ComplaintController::class, 'create'])->name('complaints.create');
Route::post('/reclamar', [ComplaintController::class, 'store'])->middleware('throttle:complaints')->name('complaints.store');
Route::get('/reclamar/sucesso', [ComplaintController::class, 'success'])->name('complaints.success');

// Acompanhamento por protocolo + código de acesso
Route::get('/acompanhar', [TrackingController::class, 'index'])->name('tracking.index');
Route::post('/acompanhar', [TrackingController::class, 'lookup'])->middleware('throttle:tracking')->name('tracking.lookup');
Route::get('/acompanhar/reclamacao', [TrackingController::class, 'show'])->name('tracking.show');
Route::post('/acompanhar/encerrar', [TrackingController::class, 'forget'])->name('tracking.forget');

// Arquivos privados (autorização verificada no controller)
Route::get('/arquivos/evidencias/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');

// Comunidade
Route::get('/mural', [CommunityController::class, 'index'])->name('community.index');
Route::get('/mural/fotos/{attachment}', \App\Http\Controllers\MuralPhotoController::class)->middleware('throttle:240,1')->name('mural.photo');
Route::get('/mural/{post}', [CommunityController::class, 'show'])->name('community.show');
Route::get('/resultados', [ResultController::class, 'index'])->name('results.index');
Route::get('/noticias', [NewsController::class, 'index'])->name('news.index');
Route::get('/prestacao-contas', [AccountabilityController::class, 'index'])->name('accountability.index');
Route::get('/prestacao-contas/{forwarding}/relatorio', [AccountabilityController::class, 'download'])->middleware('throttle:60,1')->name('accountability.download');
Route::get('/noticias/{news}', [NewsController::class, 'show'])->name('news.show');

// Páginas institucionais
Route::get('/como-funciona', [PageController::class, 'how'])->name('pages.how');
Route::get('/categorias', [PageController::class, 'categories'])->name('pages.categories');
Route::get('/sobre', [PageController::class, 'about'])->name('pages.about');
Route::get('/contato', [PageController::class, 'contact'])->name('pages.contact');
Route::post('/contato', [PageController::class, 'sendContact'])->middleware('throttle:contact')->name('pages.contact.send');
Route::get('/privacidade', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/termos', [PageController::class, 'terms'])->name('pages.terms');

Route::middleware(['auth', 'active'])->group(function () {
    // Destino padrão após login: equipe vai ao painel, morador às suas reclamações
    Route::get('/painel', function () {
        return auth()->user()->can('admin.access')
            ? redirect()->route('admin.dashboard')
            : redirect()->route('my-complaints.index');
    })->name('dashboard');

    Route::get('/minhas-reclamacoes', [MyComplaintController::class, 'index'])->name('my-complaints.index');
    Route::get('/minhas-reclamacoes/{complaint:protocol}', [MyComplaintController::class, 'show'])->name('my-complaints.show');

    Route::middleware('throttle:interactions')->group(function () {
        Route::post('/mural/{post}/apoio', [CommunityController::class, 'support'])->name('community.support');
        Route::delete('/mural/{post}/apoio', [CommunityController::class, 'unsupport'])->name('community.unsupport');
    });

    Route::get('/notificacoes', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notificacoes/{id}/abrir', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notificacoes/ler-todas', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Login, cadastro e recuperação de senha ficam sob um prefixo secreto (config voz.auth_path)
Route::prefix(config('voz.auth_path'))->group(__DIR__.'/auth.php');
