<?php

namespace Tests\Feature;

use App\Models\SavedStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ImportEpubCoversTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/epubs-'.uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function makeEpub(string $name, string $title): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $zip = new ZipArchive;
        $zip->open($this->dir.'/'.$name, ZipArchive::CREATE);
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->addFromString('META-INF/container.xml', '<?xml version="1.0"?><container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>');
        $zip->addFromString('OEBPS/content.opf', '<?xml version="1.0"?><package xmlns="http://www.idpf.org/2007/opf" version="2.0"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>'.$title.'</dc:title><meta name="cover" content="capa"/></metadata><manifest><item id="capa" href="images/capa.png" media-type="image/png"/></manifest></package>');
        $zip->addFromString('OEBPS/images/capa.png', $png);
        $zip->close();
    }

    public function test_it_applies_the_epub_cover_to_the_matching_story_by_title(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $story = SavedStory::create(['user_id' => $owner->id, 'title' => 'Dom Casmurro', 'premise' => '']);
        $other = SavedStory::create(['user_id' => $owner->id, 'title' => 'Outro Livro', 'premise' => '']);
        $this->makeEpub('livro.epub', 'Dom  Casmurro');

        $this->artisan('livros:capas', ['pasta' => $this->dir])->assertSuccessful();

        $this->assertNotNull($story->fresh()->cover_path);
        $this->assertNull($other->fresh()->cover_path);
        Storage::disk('public')->assertExists($story->fresh()->cover_path);
    }

    public function test_dry_run_changes_nothing_and_existing_covers_are_kept(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $story = SavedStory::create(['user_id' => $owner->id, 'title' => 'Memórias Póstumas', 'premise' => '']);
        $kept = SavedStory::create(['user_id' => $owner->id, 'title' => 'Quincas Borba', 'premise' => '', 'cover_path' => 'covers/antiga.png']);
        $this->makeEpub('a.epub', 'Memórias Póstumas');
        $this->makeEpub('b.epub', 'Quincas Borba');

        $this->artisan('livros:capas', ['pasta' => $this->dir, '--simular' => true])->assertSuccessful();
        $this->assertNull($story->fresh()->cover_path);

        $this->artisan('livros:capas', ['pasta' => $this->dir])->assertSuccessful();
        $this->assertNotNull($story->fresh()->cover_path);
        $this->assertSame('covers/antiga.png', $kept->fresh()->cover_path);
    }

    public function test_it_fails_cleanly_for_a_missing_folder(): void
    {
        $this->artisan('livros:capas', ['pasta' => '/nao/existe'])->assertFailed();
    }
}
