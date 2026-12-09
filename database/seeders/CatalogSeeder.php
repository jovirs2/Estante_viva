<?php

namespace Database\Seeders;

use App\Models\Purchase;
use App\Models\Review;
use App\Models\SavedStory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Catálogo de demonstração: autores, obras com capítulos, compras e avaliações.
 * Todos os usuários criados usam a senha "senha1234".
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $authors = [];
        foreach ([
            ['helena', 'Helena Duarte', 'Escreve sobre mares, memória e lugares que desaparecem. Mora perto de um porto e anota o que as ondas esquecem.'],
            ['rafael', 'Rafael Mendonça', 'Engenheiro de dia, contador de histórias de ficção científica à noite.'],
            ['isadora', 'Isadora Valle', 'Poeta e cronista. Acredita que toda cozinha guarda um romance.'],
            ['tomas', 'Tomás Albuquerque', 'Historiador que aprendeu a transformar arquivos empoeirados em enredo.'],
            ['beatriz', 'Beatriz Nogueira', 'Escreve para quem está começando um negócio e para quem quer recomeçar.'],
        ] as [$slug, $name, $bio]) {
            $authors[$slug] = User::firstOrCreate(
                ['email' => "{$slug}@estanteviva.test"],
                ['name' => $name, 'bio' => $bio, 'password' => Hash::make('senha1234')],
            );
        }

        $readers = [];
        foreach (['Ana Paula', 'Bruno Lima', 'Camila Rocha', 'Diego Souza'] as $index => $name) {
            $readers[] = User::firstOrCreate(
                ['email' => 'leitor'.($index + 1).'@estanteviva.test'],
                ['name' => $name, 'password' => Hash::make('senha1234')],
            );
        }

        foreach ($this->books() as $position => $book) {
            $story = SavedStory::firstOrCreate(
                ['user_id' => $authors[$book['author']]->id, 'title' => $book['title']],
                [
                    'genre' => $book['genre'],
                    'cover_tone' => $book['tone'],
                    'tags' => $book['tags'],
                    'strangeness_level' => $book['strangeness'],
                    'premise' => $book['synopsis'],
                    'synopsis' => $book['synopsis'],
                    'price_cents' => $book['price'],
                    'offer_type' => $book['price'] > 0 ? 'story' : 'free',
                    'is_published' => true,
                    'published_at' => now()->subDays(40 - $position * 4),
                    'views_count' => 30 + (($position * 37) % 180),
                ],
            );

            if ($story->chapters()->doesntExist()) {
                foreach ($book['chapters'] as $index => $chapter) {
                    $story->chapters()->create([
                        'position' => $index + 1,
                        'title' => $chapter[0],
                        'body' => implode("\n\n", $chapter[1]),
                        'is_preview' => $index === 0,
                    ]);
                }
            }

            foreach ($readers as $readerIndex => $reader) {
                if (($position + $readerIndex) % 3 === 0) {
                    continue;
                }

                Purchase::firstOrCreate(
                    ['user_id' => $reader->id, 'saved_story_id' => $story->id],
                    ['price_cents' => $story->price_cents, 'payment_method' => $story->price_cents > 0 ? 'pix' : 'gratuito', 'reference' => $story->price_cents > 0 ? 'EV-SEED'.$position.$readerIndex : null],
                );

                Review::firstOrCreate(
                    ['user_id' => $reader->id, 'saved_story_id' => $story->id],
                    ['rating' => 3 + (($position + $readerIndex * 2) % 3), 'body' => $this->comments()[($position + $readerIndex) % count($this->comments())]],
                );
            }
        }
    }

    /** @return list<string> */
    private function comments(): array
    {
        return [
            'Comecei a amostra por curiosidade e li até a última página numa noite só.',
            'Texto cuidadoso, personagens que ficam na cabeça. Valeu cada centavo.',
            'O ritmo é calmo, mas a atmosfera compensa. Recomendo para quem gosta de ler devagar.',
            'Boa surpresa dentro da vitrine. Já estou procurando as outras obras do autor.',
            'Prosa limpa e um final que me fez reler o início.',
        ];
    }

    /** @return list<array<string, mixed>> */
    private function books(): array
    {
        return [
            [
                'author' => 'helena', 'title' => 'O Farol dos Que Não Voltam', 'genre' => 'Fantasia', 'tone' => 'oceano', 'price' => 2490, 'strangeness' => 4,
                'tags' => ['faróis', 'névoa', 'memória'],
                'synopsis' => "Quando o faroleiro some sem deixar bilhete, Marta é enviada para manter a luz acesa por uma semana. Na terceira noite, ela percebe que o farol não guia navios: ele chama alguém de volta.\n\nUm livro sobre o que a névoa esconde e sobre o preço de manter uma luz acesa para quem talvez nunca chegue.",
                'chapters' => [
                    ['A escada de ferro', ['A lancha deixou Marta no cais de pedra antes que a maré virasse, e o barqueiro não quis esperar. Disse que o farol tinha fama de segurar visitas por mais tempo do que elas planejavam ficar.', 'Eram cento e doze degraus até a lanterna. Ela contou todos, porque contar era a forma que tinha de não pensar no silêncio. No topo, a luz já girava sozinha, num ritmo que não constava de nenhum manual.']],
                    ['O diário molhado', ['Na mesa da cozinha havia um diário aberto, com as páginas ainda úmidas, embora não chovesse havia semanas. A última anotação do faroleiro era curta: "Hoje ela respondeu."']],
                    ['Maré de equinócio', ['Na terceira noite, o mar recuou tanto que o fundo apareceu sob a lua. Marta viu uma fileira de lanternas apagadas no leito de areia, uma para cada nome que ela leria no diário.']],
                ],
            ],
            [
                'author' => 'rafael', 'title' => 'Sinal 47', 'genre' => 'Ficção científica', 'tone' => 'grafite', 'price' => 3290, 'strangeness' => 5,
                'tags' => ['rádio', 'espaço profundo', 'primeiro contato'],
                'synopsis' => 'Todas as noites, às 03h47, o radiotelescópio de Serra Azul recebe uma sequência de pulsos um pouco mais longa que a da noite anterior. A engenheira Inês decide traduzi-la antes que alguém a transforme em segredo de Estado.',
                'chapters' => [
                    ['03h47', ['O alarme do painel tocou como em todas as madrugadas, e Inês já nem precisava abrir os olhos para saber a duração: quarenta e sete pulsos, mais um do que na véspera.', 'Ela anotou o número no caderno de capa dura, ao lado de uma coluna de outros números que, vistos de longe, pareciam uma escada.']],
                    ['A escada de números', ['Quando o padrão fechou o quinquagésimo termo, a máquina de análise travou. Inês levantou da cadeira devagar. Aquilo não era ruído. Era uma pergunta.']],
                ],
            ],
            [
                'author' => 'isadora', 'title' => 'Receitas para um Coração Distraído', 'genre' => 'Romance', 'tone' => 'terracota', 'price' => 1990, 'strangeness' => 1,
                'tags' => ['cozinha', 'recomeços', 'família'],
                'synopsis' => 'Clara herda o caderno de receitas da avó e um restaurante prestes a fechar. Entre panelas emprestadas e um vizinho que insiste em provar tudo, ela descobre que algumas receitas só funcionam quando alguém as divide.',
                'chapters' => [
                    ['O caderno de capa gordurosa', ['O caderno tinha cheiro de cravo e de tempo. Cada receita vinha acompanhada de uma anotação à margem, escrita com a letra apertada da avó: "mexer pensando em quem vai comer".', 'Clara riu sozinha na cozinha vazia. Ela sempre mexera pensando no prejuízo.']],
                    ['Sal a gosto', ['O vizinho do segundo andar apareceu com uma colher na mão e uma opinião sobre o ponto do molho. Era a quarta vez naquela semana.']],
                ],
            ],
            [
                'author' => 'tomas', 'title' => 'A Última Carta do Marechal', 'genre' => 'Histórico', 'tone' => 'bordo', 'price' => 2790, 'strangeness' => 2,
                'tags' => ['império', 'arquivos', 'segredos'],
                'synopsis' => 'Em 1889, um arquivista do Império encontra uma carta que o marechal escreveu na véspera da queda e que nunca foi entregue. Ler o que ela diz muda o que ele acredita sobre a própria vida.',
                'chapters' => [
                    ['O arquivo do Paço', ['O Paço amanheceu com o silêncio de casa em mudança. Os caixotes se empilhavam nos corredores e o arquivista Eusébio carregava, sozinho, as pastas que ninguém mais queria salvar.', 'A carta estava dentro de um volume de decretos, dobrada em quatro, com o lacre de cera ainda inteiro.']],
                    ['Cera e tinta', ['Ele hesitou por três dias. No quarto, quebrou o lacre à luz de uma vela e leu o nome do destinatário. Era o seu.']],
                ],
            ],
            [
                'author' => 'helena', 'title' => 'Mapas de Maré Baixa', 'genre' => 'Aventura', 'tone' => 'floresta', 'price' => 0, 'strangeness' => 3,
                'tags' => ['mapas', 'costa', 'gratuito'],
                'synopsis' => 'Uma cartógrafa contratada para desenhar uma costa que muda de forma a cada maré aceita o trabalho pelo dinheiro e fica pela curiosidade. Leitura gratuita, em capítulos curtos.',
                'chapters' => [
                    ['Linha d’água', ['Lia desenhou a primeira linha de costa a lápis, porque tinha aprendido que a tinta pertence ao que não muda. Quando voltou do almoço, a baía tinha trocado de lugar com o morro.']],
                    ['Instrumentos de bordo', ['A bússola apontava para o mar. O sextante, para o interior. Lia guardou os dois e passou a confiar no cheiro do vento, que não costumava mentir.']],
                ],
            ],
            [
                'author' => 'isadora', 'title' => 'Poemas de Quintal', 'genre' => 'Poesia', 'tone' => 'oliva', 'price' => 1490, 'strangeness' => 1,
                'tags' => ['infância', 'natureza', 'cotidiano'],
                'synopsis' => 'Quarenta poemas curtos sobre o que cresce atrás de casa: goiabeiras, varais, a vizinha que fala com as plantas e o tempo que passa devagar quando ninguém olha.',
                'chapters' => [
                    ['Varal', ["No varal, a roupa aprende\no que o vento sabe de cor:\nsecar é uma forma lenta\nde voltar a ser leve."]],
                    ['Goiabeira', ["A goiabeira não pede licença\npara dar o que tem.\nEu aprendi com ela\nque generosidade também amadurece."]],
                ],
            ],
            [
                'author' => 'beatriz', 'title' => 'Comece Pequeno, Termine Inteiro', 'genre' => 'Negócios', 'tone' => 'ambar', 'price' => 3990, 'strangeness' => 1,
                'tags' => ['empreender', 'rotina', 'finanças pessoais'],
                'synopsis' => 'Um guia prático para tirar um pequeno negócio do papel sem se endividar: como validar a ideia, organizar as contas e manter o ritmo quando o entusiasmo do começo passa.',
                'chapters' => [
                    ['A ideia que cabe na mesa', ['Todo negócio começa com uma promessa pequena e específica. Antes de pensar em logotipo, descubra quem vai pagar por ela e quanto vale resolver aquele problema.', 'Neste capítulo você vai escrever essa promessa em uma frase e testá-la com cinco pessoas reais, sem gastar nada.']],
                    ['Contas que cabem na cabeça', ['Planilhas complexas não sobrevivem à rotina. Vamos montar três números que você consegue olhar toda segunda-feira em menos de dez minutos.']],
                ],
            ],
            [
                'author' => 'rafael', 'title' => 'O Zelador da Estação Gelo', 'genre' => 'Suspense', 'tone' => 'ameixa', 'price' => 2290, 'strangeness' => 3,
                'tags' => ['gelo', 'isolamento', 'segredo'],
                'synopsis' => 'Numa estação meteorológica a semanas do porto mais próximo, o zelador percebe que alguém está usando o rádio à noite. A equipe diz que ninguém saiu do dormitório.',
                'chapters' => [
                    ['Turno da madrugada', ['O gelo estalava sob a estação como um navio velho. Dario fez a ronda das onze, conferiu os termômetros e deixou o rádio no mesmo canal em que o encontrara.', 'Às duas, o chiado cessou. Uma voz baixa, quase gentil, perguntou se ele podia repetir a previsão do dia seguinte.']],
                    ['Registro de bordo', ['Na manhã seguinte, o livro de registros tinha uma anotação nova, na letra de Dario, que ele não se lembrava de ter escrito.']],
                ],
            ],
            [
                'author' => 'tomas', 'title' => 'Histórias Pequenas de uma Cidade Grande', 'genre' => 'Crônicas e contos', 'tone' => 'terracota', 'price' => 0, 'strangeness' => 1,
                'tags' => ['cidade', 'cotidiano', 'gratuito'],
                'synopsis' => 'Doze crônicas sobre elevadores, feiras e pontos de ônibus: a vida inteira que cabe no caminho entre a porta de casa e o trabalho. Leitura gratuita.',
                'chapters' => [
                    ['O elevador do bloco C', ['Sete andares de silêncio e uma regra tácita: ninguém olha para os números. Naquela manhã, uma criança leu todos em voz alta, e o elevador inteiro sorriu junto.']],
                    ['Feira de domingo', ['O feirante embrulha o tomate como quem entrega um segredo. A freguesa agradece como quem promete guardá-lo.']],
                ],
            ],
        ];
    }
}
