<?php

namespace Tests\Feature;

use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\SavedStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ImportAndExportTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->dir = sys_get_temp_dir().'/importar-'.uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function makeEpub(string $name, string $title, string $author): void
    {
        $paragraph = str_repeat('Era uma vez um texto longo o bastante para virar capítulo. ', 5);
        $page = fn (string $heading) => '<?xml version="1.0"?><html xmlns="http://www.w3.org/1999/xhtml"><head><title>x</title></head><body><h1>'.$heading.'</h1><p>'.$paragraph.'</p><p>'.$paragraph.'</p></body></html>';

        $zip = new ZipArchive;
        $zip->open($this->dir.'/'.$name, ZipArchive::CREATE);
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->addFromString('META-INF/container.xml', '<?xml version="1.0"?><container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>');
        $zip->addFromString('OEBPS/content.opf', '<?xml version="1.0"?><package xmlns="http://www.idpf.org/2007/opf" version="2.0"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>'.$title.'</dc:title><dc:creator>'.$author.'</dc:creator></metadata><manifest><item id="a" href="a.xhtml" media-type="application/xhtml+xml"/><item id="b" href="b.xhtml" media-type="application/xhtml+xml"/></manifest><spine><itemref idref="a"/><itemref idref="b"/></spine></package>');
        $zip->addFromString('OEBPS/a.xhtml', $page('Primeiro capítulo'));
        $zip->addFromString('OEBPS/b.xhtml', $page('Segundo capítulo'));
        $zip->close();
    }

    public function test_importer_creates_private_books_in_the_library_with_the_real_author(): void
    {
        $owner = User::factory()->create();
        $this->makeEpub('dom.epub', 'Dom Casmurro', 'Machado de Assis');
        file_put_contents($this->dir.'/outro.mobi', 'nao e epub');

        $this->artisan('livros:importar', ['pasta' => $this->dir, '--usuario' => $owner->email])->assertSuccessful();

        $story = SavedStory::where('title', 'Dom Casmurro')->firstOrFail();
        $this->assertSame('Machado de Assis', $story->author_name);
        $this->assertSame('epub', $story->source);
        $this->assertFalse($story->is_published);
        $this->assertSame($owner->id, $story->user_id);
        $this->assertSame(2, $story->chapters()->count());
        $this->assertSame('Primeiro capítulo', $story->chapters()->first()->title);
        $this->assertDatabaseHas('purchases', ['user_id' => $owner->id, 'saved_story_id' => $story->id]);

        $this->actingAs($owner)->get(route('library.index'))->assertOk()->assertSee('Dom Casmurro')->assertSee('Machado de Assis');
        $this->get(route('marketplace.index'))->assertDontSee('Dom Casmurro');
    }

    public function test_importer_skips_duplicates_and_requires_an_existing_user(): void
    {
        $owner = User::factory()->create();
        $this->makeEpub('dom.epub', 'Dom Casmurro', 'Machado de Assis');

        $this->artisan('livros:importar', ['pasta' => $this->dir, '--usuario' => $owner->email])->assertSuccessful();
        $this->artisan('livros:importar', ['pasta' => $this->dir, '--usuario' => $owner->email])->assertSuccessful();
        $this->assertSame(1, SavedStory::count());

        $this->artisan('livros:importar', ['pasta' => $this->dir, '--usuario' => 'ninguem@exemplo.com'])->assertFailed();
        $this->artisan('livros:importar', ['pasta' => $this->dir])->assertFailed();
    }

    public function test_dry_run_does_not_write_anything(): void
    {
        $owner = User::factory()->create();
        $this->makeEpub('dom.epub', 'Dom Casmurro', 'Machado de Assis');

        $this->artisan('livros:importar', ['pasta' => $this->dir, '--usuario' => $owner->email, '--simular' => true])->assertSuccessful();

        $this->assertSame(0, SavedStory::count());
    }

    public function test_imported_books_cannot_be_published_and_stay_out_of_the_studio(): void
    {
        $owner = User::factory()->create();
        $this->makeEpub('dom.epub', 'Dom Casmurro', 'Machado de Assis');
        $this->artisan('livros:importar', ['pasta' => $this->dir, '--usuario' => $owner->email]);
        $story = SavedStory::firstOrFail();

        $this->actingAs($owner)->put(route('historias.update', $story), [
            'title' => 'Dom Casmurro', 'strangeness_level' => 3, 'offer_type' => 'free', 'price' => '0', 'is_published' => '1',
        ])->assertSessionHasErrors('is_published');

        $this->assertFalse($story->fresh()->is_published);
        $this->actingAs($owner)->get(route('historias.index'))->assertOk()->assertDontSee('Dom Casmurro');
        $this->actingAs($owner)->get(route('historias.exportar', $story))->assertForbidden();
    }

    public function test_reading_an_imported_book_saves_progress(): void
    {
        $owner = User::factory()->create();
        $this->makeEpub('dom.epub', 'Dom Casmurro', 'Machado de Assis');
        $this->artisan('livros:importar', ['pasta' => $this->dir, '--usuario' => $owner->email]);
        $story = SavedStory::firstOrFail();
        $second = $story->chapters()->get()->last();

        $this->actingAs($owner)->get(route('reader.show', [$story, $second]))->assertOk()->assertSee('Segundo capítulo');

        $this->assertDatabaseHas('reading_progress', ['user_id' => $owner->id, 'saved_story_id' => $story->id, 'chapter_id' => $second->id]);
        $this->actingAs($owner)->get(route('library.index'))->assertSee('Retomar leitura');
    }

    public function test_library_can_filter_by_reading_status(): void
    {
        $reader = User::factory()->create();
        $author = User::factory()->create();
        $reading = SavedStory::create(['user_id' => $author->id, 'title' => 'Livro em Andamento', 'premise' => '', 'is_published' => true, 'published_at' => now(), 'offer_type' => 'free', 'price_cents' => 0]);
        $fresh = SavedStory::create(['user_id' => $author->id, 'title' => 'Livro Intocado', 'premise' => '', 'is_published' => true, 'published_at' => now(), 'offer_type' => 'free', 'price_cents' => 0]);
        foreach ([$reading, $fresh] as $story) {
            Purchase::create(['user_id' => $reader->id, 'saved_story_id' => $story->id, 'price_cents' => 0]);
        }
        ReadingProgress::create(['user_id' => $reader->id, 'saved_story_id' => $reading->id, 'chapter_id' => null]);

        $this->actingAs($reader)->get(route('library.index', ['status' => 'lendo']))->assertSee('Livro em Andamento')->assertDontSee('Livro Intocado');
        $this->actingAs($reader)->get(route('library.index', ['status' => 'novos']))->assertSee('Livro Intocado')->assertDontSee('Livro em Andamento');
    }

    public function test_author_downloads_a_valid_epub_of_their_work(): void
    {
        $author = User::factory()->create();
        $story = SavedStory::create(['user_id' => $author->id, 'title' => 'Minha Obra', 'premise' => '', 'synopsis' => 'Sinopse.', 'genre' => 'Fantasia']);
        $story->chapters()->create(['position' => 1, 'title' => 'Um', 'body' => "Primeiro parágrafo.\n\nSegundo & último.", 'is_preview' => true]);

        $response = $this->actingAs($author)->get(route('historias.exportar', $story));

        $response->assertOk();
        $this->assertStringContainsString('application/epub+zip', (string) $response->headers->get('Content-Type'));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()) === true);
        $this->assertSame('application/epub+zip', $zip->getFromName('mimetype'));
        $this->assertStringContainsString('Minha Obra', (string) $zip->getFromName('OEBPS/content.opf'));
        $this->assertStringContainsString('Segundo &amp; último.', (string) $zip->getFromName('OEBPS/c1.xhtml'));
        $zip->close();
    }

    public function test_only_the_author_can_export_and_empty_books_are_refused(): void
    {
        $author = User::factory()->create();
        $story = SavedStory::create(['user_id' => $author->id, 'title' => 'Vazia', 'premise' => '']);

        $this->actingAs(User::factory()->create())->get(route('historias.exportar', $story))->assertForbidden();
        $this->actingAs($author)->get(route('historias.exportar', $story))->assertRedirect(route('historias.edit', $story));
    }

    public function test_pagination_view_is_available(): void
    {
        $this->assertTrue(view()->exists('vendor.pagination.estante'));
    }
}
