<?php

namespace Tests\Feature;

use App\Models\Purchase;
use App\Models\SavedStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function published(User $author, string $title, array $extra = []): SavedStory
    {
        return SavedStory::create(array_merge([
            'user_id' => $author->id, 'title' => $title, 'genre' => 'Fantasia', 'premise' => '', 'synopsis' => 'Uma sinopse.',
            'offer_type' => 'free', 'price_cents' => 0, 'is_published' => true, 'published_at' => now(),
        ], $extra));
    }

    public function test_institutional_pages_and_sitemap_are_public(): void
    {
        $story = $this->published(User::factory()->create(), 'Farol do Norte');
        $this->published($story->user, 'Rascunho Secreto', ['is_published' => false]);

        $this->get(route('pages.terms'))->assertOk()->assertSee('Direitos autorais');
        $this->get(route('pages.privacy'))->assertOk()->assertSee('Groq');
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('marketplace.show', $story), false);

        $this->assertStringNotContainsString('Rascunho', $this->get(route('sitemap'))->getContent());
    }

    public function test_library_can_be_searched_and_is_paginated(): void
    {
        $reader = User::factory()->create();
        $author = User::factory()->create();

        foreach (range(1, 30) as $number) {
            $story = $this->published($author, 'Livro Numero '.$number);
            Purchase::create(['user_id' => $reader->id, 'saved_story_id' => $story->id, 'price_cents' => 0]);
        }

        $special = $this->published($author, 'Dom Casmurro');
        Purchase::create(['user_id' => $reader->id, 'saved_story_id' => $special->id, 'price_cents' => 0]);

        $this->actingAs($reader)->get(route('library.index'))->assertOk()->assertSee('31 obras');
        $this->actingAs($reader)->get(route('library.index', ['q' => 'Casmurro']))->assertOk()->assertSee('Dom Casmurro')->assertDontSee('Livro Numero 5');
        $this->actingAs($reader)->get(route('library.index', ['ordem' => 'titulo']))->assertOk();
    }

    public function test_librarian_only_recommends_books_that_exist_in_the_catalog(): void
    {
        config(['services.groq.key' => 'chave-de-teste']);
        $author = User::factory()->create();
        $good = $this->published($author, 'Mar de Inverno');
        $this->published($author, 'Outro Livro');

        $json = json_encode(['mensagem' => 'Achei algo para você.', 'escolhas' => [
            ['id' => $good->id, 'motivo' => 'Atmosfera de mar e solidão.'],
            ['id' => 99999, 'motivo' => 'Obra inventada.'],
        ]]);

        Http::fake(['https://api.groq.com/openai/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => "```json\n{$json}\n```"]]]])]);

        $this->actingAs(User::factory()->create())
            ->post(route('librarian.recommend'), ['wish' => 'algo de mar e solidão'])
            ->assertOk()
            ->assertSee('Achei algo para você.')
            ->assertSee('Mar de Inverno')
            ->assertSee('Atmosfera de mar e solidão.')
            ->assertDontSee('Obra inventada.');
    }

    public function test_librarian_never_sends_private_drafts_to_the_ai(): void
    {
        config(['services.groq.key' => 'chave-de-teste']);
        $author = User::factory()->create();
        $this->published($author, 'Visivel na Vitrine');
        $this->published($author, 'Rascunho Privado Segredo', ['is_published' => false]);

        Http::fake(['https://api.groq.com/openai/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => '{"mensagem":"ok","escolhas":[]}']]]])]);

        $this->actingAs(User::factory()->create())->post(route('librarian.recommend'), ['wish' => 'qualquer coisa boa']);

        Http::assertSent(fn ($request) => str_contains(json_encode($request->data()), 'Visivel na Vitrine')
            && ! str_contains(json_encode($request->data()), 'Rascunho Privado Segredo'));
    }

    public function test_librarian_page_is_public_but_asking_requires_login(): void
    {
        $this->get(route('librarian.show'))->assertOk()->assertSee('O Bibliotecário');
        $this->post(route('librarian.recommend'), ['wish' => 'algo bom'])->assertRedirect(route('login'));
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 8) as $attempt) {
            $this->post(route('login'), ['email' => 'x@x.com', 'password' => 'errada']);
        }

        $this->post(route('login'), ['email' => 'x@x.com', 'password' => 'errada'])->assertStatus(429);
    }
}
