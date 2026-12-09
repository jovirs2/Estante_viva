<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Cliente da API de chat da Groq. */
class Groq
{
    public static function enabled(): bool
    {
        return filled(config('services.groq.key'));
    }

    /**
     * @throws RuntimeException quando a API falha ou devolve uma resposta vazia
     */
    public function complete(string $system, string $prompt): string
    {
        if (! self::enabled()) {
            throw new RuntimeException('Groq não está configurada.');
        }

        $response = Http::withToken((string) config('services.groq.key'))
            ->acceptJson()
            ->timeout((int) config('services.groq.timeout', 90))
            ->post(rtrim((string) config('services.groq.base_url'), '/').'/chat/completions', [
                'model' => config('services.groq.model'),
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('A API Groq respondeu com status '.$response->status().'.');
        }

        $text = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('A Groq devolveu uma resposta vazia.');
        }

        return trim($text);
    }
}
