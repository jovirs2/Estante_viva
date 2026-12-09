<?php

namespace App\Support;

use App\Models\CosmicAnomaly;
use App\Models\Protagonist;
use App\Models\Setting;
use App\Models\Taboo;

class StoryWorkshop
{
    public const GENRES = [
        'Fantasia',
        'Ficção científica',
        'Romance',
        'Suspense',
        'Terror',
        'Drama',
        'Aventura',
        'Poesia',
        'Histórico',
        'Infantil',
    ];

    public const TONES = [
        'Aconchegante',
        'Melancólico',
        'Tenso',
        'Lírico',
        'Bem-humorado',
        'Sombrio',
    ];

    public const VOICES = [
        'Primeira pessoa',
        'Terceira pessoa',
    ];

    /**
     * @param array{protagonista: Protagonist, cenario: Setting, anomalia: CosmicAnomaly, tabu: Taboo} $cards
     * @return array{premise: string, synopsis: string, opening: string, titleSuggestions: list<string>, directions: list<array{label: string, synopsis: string}>}
     */
    public function compose(array $cards, string $seed, string $genre, string $tone, string $voice): array
    {
        $protagonist = ucfirst($cards['protagonista']->name);
        $setting = $cards['cenario']->name;
        $anomaly = $cards['anomalia']->name;
        $taboo = ucfirst($cards['tabu']->name);
        $seed = trim($seed);

        $premise = sprintf(
            'Quando %s se vê %s, %s começa a acontecer. Para descobrir o que está por trás disso, terá de encarar uma regra: %s.',
            lcfirst($protagonist),
            $setting,
            lcfirst($anomaly),
            lcfirst($taboo),
        );

        if ($seed !== '') {
            $premise = sprintf("Sua ideia — “%s” — dá o primeiro passo. %s", $seed, $premise);
        }

        $directions = [
            [
                'label' => 'O mistério',
                'synopsis' => sprintf(
                    '%s percebe que %s não é um acontecimento isolado. A investigação parte do cenário escolhido — %s — e revela uma pista que ninguém deveria encontrar. O gênero %s e o clima %s dão o ritmo desta descoberta.',
                    $protagonist,
                    lcfirst($anomaly),
                    $setting,
                    $genre,
                    lcfirst($tone),
                ),
            ],
            [
                'label' => 'A escolha',
                'synopsis' => sprintf(
                    'Para proteger aquilo que importa, %s terá de decidir se quebra a regra: %s. No cenário — %s — cada resposta aproxima a personagem de %s e de uma verdade que talvez não queira conhecer.',
                    lcfirst($protagonist),
                    lcfirst($taboo),
                    $setting,
                    lcfirst($anomaly),
                ),
            ],
            [
                'label' => 'A virada',
                'synopsis' => sprintf(
                    'Tudo muda quando %s deixa de ser apenas um sinal e passa a responder. %s entende que a regra — %s — pode ser a única coisa mantendo o mundo em equilíbrio.',
                    lcfirst($anomaly),
                    $protagonist,
                    lcfirst($taboo),
                ),
            ],
        ];

        $opening = $voice === 'Primeira pessoa'
            ? sprintf('Eu vi %s pela primeira vez quando estava %s. Até então, acreditava que %s. Naquela noite, descobri que estava errado.', lcfirst($anomaly), $setting, lcfirst($taboo))
            : sprintf('%s foi a primeira pessoa a notar %s. Estava %s quando percebeu que aquilo contrariava tudo o que sabia. E ainda havia uma regra: %s.', $protagonist, lcfirst($anomaly), $setting, lcfirst($taboo));

        $titleSuggestions = $seed !== ''
            ? [
                'Depois de “'.mb_strimwidth($seed, 0, 28, '…').'”',
                'O que a sua ideia esconde',
                'A última consequência',
            ]
            : [
                'O mapa das coisas perdidas',
                'Antes que o silêncio responda',
                'A última janela acesa',
            ];

        return [
            'premise' => $premise,
            'synopsis' => $directions[0]['synopsis'],
            'opening' => $opening,
            'titleSuggestions' => $titleSuggestions,
            'directions' => $directions,
        ];
    }
}
