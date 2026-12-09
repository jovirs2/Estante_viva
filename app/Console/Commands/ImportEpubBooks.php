<?php

namespace App\Console\Commands;

use App\Models\Purchase;
use App\Models\SavedStory;
use App\Models\User;
use App\Support\EpubReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

/**
 * Importa EPUBs para a biblioteca PRIVADA de uma conta: título, autor, sinopse, capa e capítulos.
 * Os livros importados nunca vão para a vitrine e não podem ser publicados.
 */
class ImportEpubBooks extends Command
{
    protected $signature = 'livros:importar
        {pasta : Pasta com os arquivos .epub (as subpastas também são lidas)}
        {--usuario= : E-mail da conta dona da biblioteca (obrigatório)}
        {--simular : Mostra o resultado sem gravar nada}';

    protected $description = 'Importa EPUBs para a biblioteca privada de uma conta';

    public function handle(): int
    {
        if (! class_exists(ZipArchive::class)) {
            $this->error('A extensão PHP "zip" não está instalada (pacote php-zip).');

            return self::FAILURE;
        }

        $folder = (string) $this->argument('pasta');

        if (! is_dir($folder)) {
            $this->error("Pasta não encontrada: {$folder}");

            return self::FAILURE;
        }

        $email = (string) $this->option('usuario');
        $owner = $email !== '' ? User::where('email', $email)->first() : null;

        if (! $owner) {
            $this->error('Informe a conta dona da biblioteca com --usuario=email@exemplo.com (a conta precisa existir).');

            return self::FAILURE;
        }

        $files = collect(File::allFiles($folder))->values();

        if ($files->isEmpty()) {
            $this->warn('Nenhum arquivo encontrado nessa pasta.');

            return self::SUCCESS;
        }

        $dry = (bool) $this->option('simular');
        $reader = new EpubReader;
        $stats = ['importados' => 0, 'duplicados' => 0, 'nao_suportados' => 0, 'sem_texto' => 0, 'ilegiveis' => 0];

        $known = SavedStory::query()->where('user_id', $owner->id)->get(['id', 'title', 'author_name', 'source_hash']);
        $hashes = $known->pluck('source_hash')->filter()->flip();
        $titles = $known->mapWithKeys(fn (SavedStory $story): array => [$this->key($story->title.'|'.$story->author_name) => true]);

        $bar = $this->output->createProgressBar($files->count());
        $bar->start();

        foreach ($files as $file) {
            $bar->advance();

            if (strtolower($file->getExtension()) !== 'epub') {
                $stats['nao_suportados']++;

                continue;
            }

            $hash = sha1_file($file->getPathname()) ?: null;

            if ($hash && $hashes->has($hash)) {
                $stats['duplicados']++;

                continue;
            }

            try {
                $epub = $reader->read($file->getPathname());
            } catch (Throwable $exception) {
                report($exception);
                $epub = null;
            }

            if ($epub === null) {
                $stats['ilegiveis']++;

                continue;
            }

            if ($epub['chapters'] === []) {
                $stats['sem_texto']++;

                continue;
            }

            $title = $epub['title'] !== '' ? $epub['title'] : Str::headline(pathinfo($file->getFilename(), PATHINFO_FILENAME));
            $dedupe = $this->key($title.'|'.$epub['authors']);

            if ($titles->has($dedupe)) {
                $stats['duplicados']++;

                continue;
            }

            if (! $dry) {
                $this->store($owner, $title, $epub, $hash);
            }

            $hashes->put((string) $hash, true);
            $titles->put($dedupe, true);
            $stats['importados']++;
        }

        $bar->finish();
        $this->newLine(2);

        $this->table(['Resultado', 'Quantidade'], [
            [$dry ? 'Livros que seriam importados' : 'Livros importados', $stats['importados']],
            ['Duplicados ignorados', $stats['duplicados']],
            ['Arquivos não suportados (ex.: MOBI, PDF)', $stats['nao_suportados']],
            ['EPUBs sem texto extraível', $stats['sem_texto']],
            ['EPUBs que não deu para ler', $stats['ilegiveis']],
        ]);

        if (! $dry && $stats['importados'] > 0) {
            $this->info('Pronto. Os livros estão em "Minha biblioteca" e continuam privados. Rode "php artisan storage:link" uma vez para as capas aparecerem.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  array{title: string, authors: string, description: string, subject: string, cover: array{bytes: string, ext: string}|null, chapters: list<array{title: string, body: string}>}  $epub
     */
    private function store(User $owner, string $title, array $epub, ?string $hash): void
    {
        $coverPath = null;

        if ($epub['cover'] !== null) {
            $coverPath = 'covers/'.Str::uuid().'.'.$epub['cover']['ext'];
            Storage::disk('public')->put($coverPath, $epub['cover']['bytes']);
        }

        DB::transaction(function () use ($owner, $title, $epub, $hash, $coverPath): void {
            $story = SavedStory::create([
                'user_id' => $owner->id,
                'title' => Str::limit($title, 250, ''),
                'author_name' => $epub['authors'] !== '' ? Str::limit($epub['authors'], 160, '') : null,
                'genre' => $epub['subject'] !== '' ? Str::limit($epub['subject'], 60, '') : null,
                'synopsis' => $epub['description'] !== '' ? Str::limit($epub['description'], 1200, '') : null,
                'premise' => '',
                'strangeness_level' => 3,
                'offer_type' => 'free',
                'price_cents' => 0,
                'is_published' => false,
                'source' => 'epub',
                'source_hash' => $hash,
                'cover_path' => $coverPath,
            ]);

            foreach ($epub['chapters'] as $index => $chapter) {
                $story->chapters()->create([
                    'position' => $index + 1,
                    'title' => Str::limit($chapter['title'], 160, ''),
                    'body' => $chapter['body'],
                    'is_preview' => false,
                ]);
            }

            Purchase::firstOrCreate(
                ['user_id' => $owner->id, 'saved_story_id' => $story->id],
                ['price_cents' => 0, 'payment_method' => 'importado', 'reference' => null],
            );
        });
    }

    private function key(string $value): string
    {
        return preg_replace('/[^a-z0-9|]+/', '', Str::lower(Str::ascii($value))) ?? '';
    }
}
