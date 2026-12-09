<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ElementController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\LibrarianController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PremiseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReaderController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SavedStoryController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Vitrine pública
Route::get('/', [MarketplaceController::class, 'index']);
Route::get('/vitrine', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/vitrine/{story}', [MarketplaceController::class, 'show'])->name('marketplace.show');
Route::get('/busca/sugestoes', [MarketplaceController::class, 'suggestions'])->name('marketplace.suggestions');
Route::get('/autores/{user}', [AuthorController::class, 'show'])->name('authors.show');

// O Bibliotecário recomenda leituras
Route::get('/bibliotecario', [LibrarianController::class, 'show'])->name('librarian.show');

// Páginas institucionais e SEO
Route::get('/termos', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/privacidade', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Leitura (livre para obras gratuitas e capítulos de amostra)
Route::get('/ler/{story}/{chapter?}', [ReaderController::class, 'show'])->name('reader.show');

// Carrinho (funciona para visitantes)
Route::get('/carrinho', [CartController::class, 'index'])->name('cart.index');
Route::post('/carrinho/{story}', [CartController::class, 'add'])->name('cart.add');
Route::delete('/carrinho/{story}', [CartController::class, 'remove'])->name('cart.remove');

// Conta
Route::get('/cadastro', [AuthController::class, 'create'])->name('register');
Route::post('/cadastro', [AuthController::class, 'store'])->middleware('throttle:10,1');
Route::get('/entrar', [AuthController::class, 'login'])->name('login');
Route::post('/entrar', [AuthController::class, 'authenticate'])->middleware('throttle:8,1');
Route::post('/sair', [AuthController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function (): void {
    // Compra
    Route::get('/pagamento', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/pagamento', [CheckoutController::class, 'store'])->name('checkout.store');

    // Biblioteca do leitor
    Route::get('/biblioteca', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/biblioteca/{story}', [LibraryController::class, 'store'])->name('library.store');
    Route::post('/favoritos/{story}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::post('/vitrine/{story}/avaliar', [ReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/avaliacoes/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    // Perfil
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');

    // Estúdio do autor
    Route::resource('historias', SavedStoryController::class)->parameters(['historias' => 'story'])->except(['show']);
    Route::get('/historias/{story}/exportar', [ExportController::class, 'epub'])->name('historias.exportar');
    Route::post('/historias/{story}/capitulos', [ChapterController::class, 'store'])->name('capitulos.store');
    Route::get('/historias/{story}/capitulos/{chapter}/editar', [ChapterController::class, 'edit'])->name('capitulos.edit');
    Route::put('/historias/{story}/capitulos/{chapter}', [ChapterController::class, 'update'])->name('capitulos.update');
    Route::delete('/historias/{story}/capitulos/{chapter}', [ChapterController::class, 'destroy'])->name('capitulos.destroy');
    Route::post('/historias/{story}/capitulos/{chapter}/mover', [ChapterController::class, 'move'])->name('capitulos.mover');

    // O Bibliotecário recomenda (leitor) e ajuda a escrever (autor)
    Route::post('/bibliotecario', [LibrarianController::class, 'recommend'])->middleware('throttle:10,1')->name('librarian.recommend');
    Route::post('/assistente', [AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');

    // Ateliê de ideias
    Route::get('/atelie', [PremiseController::class, 'index'])->name('home');
    Route::post('/consultar', [PremiseController::class, 'gerar'])->name('gerar');
    Route::get('/elementos/{categoria}', [ElementController::class, 'index'])->name('elementos.index');
    Route::post('/elementos/{categoria}', [ElementController::class, 'store'])->name('elementos.store');
    Route::delete('/elementos/{categoria}/{id}', [ElementController::class, 'destroy'])->name('elementos.destroy');
});
