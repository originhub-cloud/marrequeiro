<?php

/*
| Rotas do painel administrativo.
| Prefixo /admin, nome "admin.", middleware: web, auth, active, can:admin.access (ver bootstrap/app.php).
| Cada grupo verifica sua permissão específica no backend.
*/

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/', Admin\DashboardController::class)->name('dashboard');

Route::middleware('can:complaints.view')->group(function () {
    Route::get('reclamacoes', [Admin\ComplaintController::class, 'index'])->name('complaints.index');
    Route::post('reclamacoes/lote', [Admin\ComplaintController::class, 'bulk'])->name('complaints.bulk');
    Route::get('reclamacoes/{complaint}', [Admin\ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('reclamacoes/{complaint}/status', [Admin\ComplaintController::class, 'updateStatus'])->name('complaints.status');
    Route::post('reclamacoes/{complaint}/prioridade', [Admin\ComplaintController::class, 'updatePriority'])->name('complaints.priority');
    Route::post('reclamacoes/{complaint}/responsavel', [Admin\ComplaintController::class, 'assign'])->name('complaints.assign');
    Route::post('reclamacoes/{complaint}/observacoes', [Admin\ComplaintController::class, 'addNote'])->name('complaints.notes');
    Route::post('reclamacoes/{complaint}/etiquetas', [Admin\ComplaintController::class, 'updateTags'])->name('complaints.tags');
    Route::post('reclamacoes/{complaint}/sensivel', [Admin\ComplaintController::class, 'toggleSensitive'])->name('complaints.sensitive');
    Route::post('reclamacoes/{complaint}/agrupar', [Admin\ComplaintController::class, 'group'])->name('complaints.group');
    Route::post('reclamacoes/{complaint}/dados-pessoais/remover', [Admin\ComplaintController::class, 'purgePersonalData'])->name('complaints.purge');
    Route::delete('reclamacoes/{complaint}', [Admin\ComplaintController::class, 'destroy'])->name('complaints.destroy');
    Route::post('reclamacoes/{complaint}/publicar-inicio', [Admin\ComplaintController::class, 'publishFeatured'])->name('complaints.publish-featured');
    Route::post('reclamacoes/{complaint}/publicar-fotos', [Admin\ComplaintController::class, 'publishImages'])->name('complaints.publish-images');
    Route::post('reclamacoes/{complaint}/mural', [Admin\ComplaintController::class, 'toggleMural'])->name('complaints.mural');
    Route::post('reclamacoes/{complaint}/publicar-resolucao', [Admin\ComplaintController::class, 'publishResult'])->name('complaints.publish-result');
    Route::post('evidencias/{attachment}/autorizacao', [Admin\ComplaintController::class, 'toggleAttachment'])->name('attachments.authorize');
});

Route::middleware('can:demands.manage')->group(function () {
    Route::resource('demandas-coletivas', Admin\CollectiveDemandController::class)
        ->parameters(['demandas-coletivas' => 'demand'])->names('demands');
    Route::post('demandas-coletivas/{demand}/vincular', [Admin\CollectiveDemandController::class, 'attach'])->name('demands.attach');
    Route::delete('demandas-coletivas/{demand}/reclamacoes/{complaint}', [Admin\CollectiveDemandController::class, 'detach'])->name('demands.detach');
    Route::post('demandas-coletivas/{demand}/status', [Admin\CollectiveDemandController::class, 'updateStatus'])->name('demands.status');
});

Route::middleware('can:complaints.publish')->group(function () {
    Route::resource('mural', Admin\CommunityPostController::class)->except('show')
        ->parameters(['mural' => 'post'])->names('community');
    Route::post('mural/{post}/atualizacoes', [Admin\CommunityPostController::class, 'addUpdate'])->name('community.updates');
    Route::post('mural/{post}/imagens', [Admin\CommunityPostController::class, 'addImage'])->name('community.images.store');
    Route::delete('mural/{post}/imagens/{image}', [Admin\CommunityPostController::class, 'removeImage'])->name('community.images.destroy');
    Route::post('mural/{post}/solucao', [Admin\CommunityPostController::class, 'updateSolution'])->name('community.solution');

    // Resultados alcançados e destaques da página inicial
    Route::get('resultados', [Admin\ResultController::class, 'index'])->name('results.index');
    Route::post('resultados/{post}/destaque', [Admin\ResultController::class, 'toggleResult'])->name('results.toggle');
    Route::post('resultados/demandas/{post}/destaque', [Admin\ResultController::class, 'toggleDemand'])->name('results.toggle-demand');
});

Route::middleware('can:recipients.manage')->group(function () {
    Route::resource('destinatarios', Admin\RecipientController::class)->except('show')
        ->parameters(['destinatarios' => 'recipient'])->names('recipients');
});

Route::middleware('can:reports.manage')->group(function () {
    Route::resource('relatorios', Admin\ReportController::class)->except(['edit'])
        ->parameters(['relatorios' => 'report'])->names('reports');
    Route::get('relatorios/{report}/pdf', [Admin\ReportController::class, 'pdf'])->name('reports.pdf');
    Route::post('relatorios/{report}/finalizar', [Admin\ReportController::class, 'finalize'])->name('reports.finalize');
    Route::get('relatorios/{report}/download', [Admin\ReportController::class, 'download'])->name('reports.download');
    Route::post('relatorios/{report}/encaminhar', [Admin\ReportController::class, 'forward'])->name('reports.forward');
    Route::get('prestacao-contas', [Admin\AccountabilityController::class, 'index'])->name('accountability.index');
    Route::post('prestacao-contas/{forwarding}/publicar', [Admin\AccountabilityController::class, 'toggle'])->name('accountability.toggle');
});

Route::middleware('can:forwardings.manage')->group(function () {
    Route::resource('encaminhamentos', Admin\ForwardingController::class)->except(['edit', 'update'])
        ->parameters(['encaminhamentos' => 'forwarding'])->names('forwardings');
    Route::post('encaminhamentos/{forwarding}/relatorio', [Admin\ForwardingController::class, 'attachReport'])->name('forwardings.attach-report');
    Route::post('encaminhamentos/{forwarding}/status', [Admin\ForwardingController::class, 'updateStatus'])->name('forwardings.status');
});

Route::middleware('can:responses.manage')->group(function () {
    Route::resource('respostas', Admin\ResponseController::class)->only(['index', 'create', 'store', 'show'])
        ->parameters(['respostas' => 'response'])->names('responses');
    Route::post('respostas/{response}/publicar', [Admin\ResponseController::class, 'publish'])->name('responses.publish');
    Route::post('respostas/{response}/despublicar', [Admin\ResponseController::class, 'unpublish'])->name('responses.unpublish');
});

// Documentos administrativos (comprovantes, anexos de respostas) — autorização no controller
Route::get('documentos/{document}', [Admin\DocumentController::class, 'show'])->name('documents.show');

Route::middleware('can:news.manage')->group(function () {
    Route::resource('noticias', Admin\NewsController::class)->except('show')
        ->parameters(['noticias' => 'news'])->names('news');
});

Route::middleware('can:categories.manage')->group(function () {
    Route::resource('categorias', Admin\CategoryController::class)->except('show')
        ->parameters(['categorias' => 'category'])->names('categories');
    Route::post('categorias/{category}/subcategorias', [Admin\CategoryController::class, 'storeSubcategory'])->name('categories.subcategories.store');
    Route::put('subcategorias/{subcategory}', [Admin\CategoryController::class, 'updateSubcategory'])->name('categories.subcategories.update');
    Route::delete('subcategorias/{subcategory}', [Admin\CategoryController::class, 'destroySubcategory'])->name('categories.subcategories.destroy');
});

Route::middleware('can:users.manage')->group(function () {
    Route::resource('usuarios', Admin\UserController::class)->except(['show', 'destroy'])
        ->parameters(['usuarios' => 'user'])->names('users');
    Route::post('usuarios/{user}/ativacao', [Admin\UserController::class, 'toggleActive'])->name('users.toggle');
    Route::get('perfis', [Admin\RoleController::class, 'index'])->name('roles.index');
    Route::put('perfis/{role}', [Admin\RoleController::class, 'update'])->name('roles.update');
});

Route::middleware('can:settings.manage')->group(function () {
    Route::get('configuracoes', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('configuracoes', [Admin\SettingController::class, 'update'])->name('settings.update');
});

Route::get('auditoria', [Admin\AuditController::class, 'index'])->middleware('can:audit.view')->name('audit.index');

Route::middleware('can:contact.view')->group(function () {
    Route::get('mensagens', [Admin\ContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::get('mensagens/{message}', [Admin\ContactMessageController::class, 'show'])->name('contact-messages.show');
    Route::delete('mensagens/{message}', [Admin\ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
});
