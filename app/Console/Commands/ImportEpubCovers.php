<?php

namespace App\Console\Commands;

use App\Models\SavedStory;
use App\Models\User;
use App\Support\EpubReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Lê a capa de dentro de cada EPUB e aplica nas obras já importadas, casando pelo título.
 * Não publica nada: só preenche a imagem de capa das obras que já existem.
 */
class ImportEpubCovers extends Command
{
    protected $signature = 'livros:capas
        {pasta : Pasta onde estão os arquivos .epub (as subpastas também são lidas)}
        {--usuario= : E-mail do dono das obras, para casar só com os livros dele}
        {--forcar : Troca também as capas que já existem}
        {--simular : Mostra o que seria feito, sem gravar nada}';

    protected $description = 'Extrai a capa dos EPUBs e aplica nas obras já importadas';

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

        $query = SavedStory::query();

        if ($email = $this->option('usuario')) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                $this->error("Nenhum usuário com o e-mail {$email}.");

                return self::FAILURE;
            }

            $query->where('user_id', $user->id);
        }

        $byKey = [];
        foreach ($query->get(['id', 'title', 'cover_path']) as $story) {
            $byKey[$this->key($story->title)][] = $story;
        }

        $files = collect(File::allFiles($folder))
            ->filter(fn ($file): bool => strtolower($file->getExtension()) === 'epub')
            ->values();

        if ($files->isEmpty()) {
            $this->warn('Nenhum arquivo .epub encontrado nessa pasta.');

            return self::SUCCESS;
        }

        $reader = new EpubReader;
        $dry = (bool) $this->option('simular');
        $force = (bool) $this->option('forcar');
        $stats = ['aplicadas' => 0, 'ja_tinham' => 0, 'sem_capa' => 0, 'sem_obra' => 0, 'ilegiveis' => 0];

        $bar = $this->output->createProgressBar($files->count());
        $bar->start();

        foreach ($files as $file) {
            $bar->advance();
            $parsed = $reader->read($file->getPathname(), false);
            $epub = $parsed === null ? null : ['title' => $parsed['title'], 'image' => $parsed['cover']];

            if ($epub === null) {
                $stats['ilegiveis']++;

                continue;
            }

            $matches = [];
            foreach ([$epub['title'], pathinfo($file->getFilename(), PATHINFO_FILENAME)] as $candidate) {
                $key = $this->key((string) $candidate);

                if ($key !== '' && isset($byKey[$key])) {
                    $matches = $byKey[$key];
                    break;
                }
            }

            if ($matches === []) {
                $stats['sem_obra']++;

                continue;
            }

            if ($epub['image'] === null) {
                $stats['sem_capa']++;

                continue;
            }

            foreach ($matches as $story) {
                if ($story->cover_path && ! $force) {
                    $stats['ja_tinham']++;

                    continue;
                }

                if (! $dry) {
                    $path = 'covers/'.Str::uuid().'.'.$epub['image']['ext'];
                    Storage::disk('public')->put($path, $epub['image']['bytes']);

                    if ($story->cover_path && $force) {
                        Storage::disk('public')->delete($story->cover_path);
                    }

                    $story->forceFill(['cover_path' => $path])->save();
                }

                $stats['aplicadas']++;
            }
        }

        $bar->finish();
        $this->newLine(2);

        $this->table(['Resultado', 'Quantidade'], [
            [$dry ? 'Capas que seriam aplicadas' : 'Capas aplicadas', $stats['aplicadas']],
            ['Obras que já tinham capa (use --forcar para trocar)', $stats['ja_tinham']],
            ['EPUBs sem imagem de capa', $stats['sem_capa']],
            ['EPUBs sem obra correspondente pelo título', $stats['sem_obra']],
            ['Arquivos que não deu para ler', $stats['ilegiveis']],
        ]);

        if (! $dry && $stats['aplicadas'] > 0) {
            $this->info('Lembrete: rode "php artisan storage:link" uma vez para as capas aparecerem no navegador.');
        }

        return self::SUCCESS;
    }

    /** Normaliza o título: sem acento, minúsculo e só letras e números. */
    private function key(string $title): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($title))) ?? '';
    }
}
