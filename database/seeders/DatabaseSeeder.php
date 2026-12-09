<?php

namespace Database\Seeders;

use App\Models\CosmicAnomaly;
use App\Models\Protagonist;
use App\Models\Setting;
use App\Models\Taboo;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        $this->popular(Protagonist::class, ['uma arquivista de um instituto marítimo que catalogou mapas de lugares que ainda não existiam', 'um astrônomo aposentado que continua registrando um céu que os observatórios já não encontram', 'uma cartógrafa contratada para mapear uma costa que muda de forma a cada maré', 'um tradutor de línguas mortas que começou a sonhar em um idioma que ninguém jamais registrou', 'uma bibliotecária noturna que descobre que alguém devolve livros que ela nunca emprestou', 'um faroleiro substituto, sem experiência, enviado após o desaparecimento misterioso do anterior', 'uma professora de geometria cujo irmão voltou de uma expedição polar falando de ângulos que não existem', 'um acústico da marinha encarregado de escutar o fundo do oceano', 'um herdeiro que recebe de um tio desconhecido uma casa e um diário inacabado', 'uma fotógrafa de ruínas cujas revelações mostram sempre um cômodo a mais']);
        $this->popular(Setting::class, ['no último andar de uma biblioteca universitária cujos corredores não terminam onde a planta indica', 'em um farol envolto em névoa há tantos anos que ninguém se lembra da cor do céu', 'entre as ruínas submersas de uma cidade, visíveis apenas na maré mais baixa do ano', 'em um observatório abandonado no topo de uma montanha que nenhum mapa registra', 'a bordo de um navio de pesquisa ancorado sobre uma fossa oceânica de profundidade jamais medida', 'em uma vila costeira onde cada relógio marca uma hora diferente', 'no porão de um museu de história natural, entre espécimes que ninguém soube classificar', 'em uma estação meteorológica no gelo, a semanas de distância de qualquer porto', 'em um mosteiro sem sinos, cujas janelas jamais se abrem para o leste', 'em um sanatório fechado havia décadas, cujas paredes guardam uma contagem que ninguém terminou']);
        $this->popular(CosmicAnomaly::class, ['uma geometria impossível nas paredes, onde os ângulos somam mais do que deveriam', 'um sinal vindo do espaço profundo que repete, a cada noite, uma sequência um pouco mais longa', 'o despertar lento de algo ancestral sob o leito do oceano, anunciado pelo recuo das águas', 'um tomo sem autor cujas páginas mudam conforme quem o lê', 'uma estrela que surgiu no catálogo celeste e que ninguém além dele parece enxergar', 'uma maré que sobe em direção ao interior, contra qualquer lei da lua', 'uma sombra que chega alguns segundos antes do corpo que a projeta', 'um coro distante, abaixo da faixa audível, que organiza o sono de toda a região', 'uma porta que surge em lugares diferentes e dá sempre para o mesmo céu', 'um eclipse que dura um pouco mais a cada observação, como se algo estivesse aprendendo a cobrir o sol']);
        $this->popular(Taboo::class, ['jamais deve pronunciar em voz alta o nome do que investiga, ou aquilo passa a responder', 'cada vez que compreende algo, esquece uma lembrança querida', 'o diário que mantém é a única coisa que o separa da loucura, e as páginas estão acabando', 'quem olha o céu por mais de uma noite seguida deixa de reconhecer o próprio rosto', 'terá de escolher entre uma verdade que o destrua e uma mentira que o mantenha lúcido', 'já viu o fenômeno antes e jurou, em silêncio, nunca mais admitir que viu', 'ninguém acreditará em seu relato, e a dúvida dos outros começa a contaminá-lo', 'só permanece lúcido enquanto cumpre uma rotina rigorosa, e algo parece interessado em quebrá-la', 'sonhar é a única forma de entender o fenômeno, mas cada sonho o afasta mais da vigília', 'a escrita do fenômeno só pode ser lida de relance; fixar o olhar nela custa fragmentos da própria razão']);
    }

    private function popular(string $model, array $names): void
    {
        foreach ($names as $name) {
            $model::firstOrCreate(['name' => $name]);
        }
    }
}
