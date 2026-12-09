<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\SavedStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function story(User $author, array $overrides = []): SavedStory
    {
        $story = SavedStory::create(array_merge([
            'user_id' => $author->id,
            'title' => 'A Cidade Afogada',
            'genre' => 'Fantasia',
            'premise' => 'Uma premissa.',
            'synopsis' => 'Uma sinopse.',
            'offer_type' => 'story',
            'price_cents' => 2500,
            'is_published' => true,
            'published_at' => now(),
        ], $overrides));

        $story->chapters()->create(['position' => 1, 'title' => 'Capítulo 1', 'body' => "Primeiro parágrafo.\n\nSegundo parágrafo.", 'is_preview' => true]);
        $story->chapters()->create(['position' => 2, 'title' => 'Capítulo 2', 'body' => 'Conteúdo pago.', 'is_preview' => false]);

        return $story;
    }

    public function test_only_published_stories_are_visible_in_the_marketplace(): void
    {
        $author = User::factory()->create();
        $published = $this->story($author);
        $this->story($author, ['title' => 'Rascunho Particular', 'is_published' => false]);

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Rascunho Particular');
    }

    public function test_search_and_filters_narrow_the_results(): void
    {
        $author = User::factory()->create();
        $this->story($author, ['title' => 'Farol do Norte']);
        $this->story($author, ['title' => 'Receitas de Domingo', 'genre' => 'Romance', 'offer_type' => 'free', 'price_cents' => 0]);

        $this->get(route('marketplace.index', ['q' => 'Farol']))->assertSee('Farol do Norte')->assertDontSee('Receitas de Domingo');
        $this->get(route('marketplace.index', ['price' => 'gratis']))->assertSee('Receitas de Domingo')->assertDontSee('Farol do Norte');
        $this->get(route('marketplace.index', ['genre' => 'Romance']))->assertSee('Receitas de Domingo')->assertDontSee('Farol do Norte');
    }

    public function test_drafts_are_hidden_from_visitors_but_visible_to_their_author(): void
    {
        $author = User::factory()->create();
        $draft = $this->story($author, ['is_published' => false]);

        $this->get(route('marketplace.show', $draft))->assertNotFound();
        $this->actingAs($author)->get(route('marketplace.show', $draft))->assertOk();
    }

    public function test_book_page_lists_chapters_and_price(): void
    {
        $story = $this->story(User::factory()->create());

        $this->get(route('marketplace.show', $story))
            ->assertOk()
            ->assertSee('R$ 25,00')
            ->assertSee('Capítulo 2');
    }

    public function test_reader_gives_free_sample_but_locks_paid_chapters(): void
    {
        $story = $this->story(User::factory()->create());
        [$first, $second] = $story->chapters;

        $this->get(route('reader.show', [$story, $first]))->assertOk()->assertSee('Primeiro parágrafo.');
        $this->get(route('reader.show', [$story, $second]))->assertRedirect(route('marketplace.show', $story));
    }

    public function test_checkout_unlocks_the_whole_book(): void
    {
        $story = $this->story(User::factory()->create());
        $reader = User::factory()->create();
        $second = $story->chapters->last();

        $this->actingAs($reader)
            ->withSession(['cart.items' => [$story->id]])
            ->post(route('checkout.store'), ['payment_method' => 'pix'])
            ->assertRedirect(route('library.index'));

        $this->assertDatabaseHas('purchases', ['user_id' => $reader->id, 'saved_story_id' => $story->id, 'price_cents' => 2500]);
        $this->actingAs($reader)->get(route('reader.show', [$story, $second]))->assertOk()->assertSee('Conteúdo pago.');
    }

    public function test_free_books_are_added_to_the_library(): void
    {
        $story = $this->story(User::factory()->create(), ['offer_type' => 'free', 'price_cents' => 0]);
        $reader = User::factory()->create();

        $this->actingAs($reader)->post(route('library.store', $story))->assertRedirect();

        $this->assertDatabaseHas('purchases', ['user_id' => $reader->id, 'saved_story_id' => $story->id, 'price_cents' => 0]);
    }

    public function test_paid_books_cannot_be_added_straight_to_the_library(): void
    {
        $story = $this->story(User::factory()->create());
        $reader = User::factory()->create();

        $this->actingAs($reader)->post(route('library.store', $story));

        $this->assertDatabaseMissing('purchases', ['user_id' => $reader->id, 'saved_story_id' => $story->id]);
    }

    public function test_favorites_can_be_toggled(): void
    {
        $story = $this->story(User::factory()->create());
        $reader = User::factory()->create();

        $this->actingAs($reader)->post(route('favorites.toggle', $story));
        $this->assertDatabaseHas('favorites', ['user_id' => $reader->id, 'saved_story_id' => $story->id]);

        $this->actingAs($reader)->post(route('favorites.toggle', $story));
        $this->assertDatabaseMissing('favorites', ['user_id' => $reader->id, 'saved_story_id' => $story->id]);
    }

    public function test_a_reader_has_one_review_per_book_and_authors_cannot_review_themselves(): void
    {
        $author = User::factory()->create();
        $story = $this->story($author);
        $reader = User::factory()->create();

        $this->actingAs($reader)->post(route('reviews.store', $story), ['rating' => 4, 'body' => 'Bom.']);
        $this->actingAs($reader)->post(route('reviews.store', $story), ['rating' => 5, 'body' => 'Ótimo.']);
        $this->actingAs($author)->post(route('reviews.store', $story), ['rating' => 5]);

        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseHas('reviews', ['user_id' => $reader->id, 'rating' => 5]);
    }

    public function test_only_the_author_can_update_a_story(): void
    {
        $author = User::factory()->create();
        $story = $this->story($author);

        $this->actingAs(User::factory()->create())
            ->put(route('historias.update', $story), ['title' => 'Invadida', 'strangeness_level' => 3, 'offer_type' => 'free', 'price_cents' => 0])
            ->assertForbidden();

        $this->assertSame('A Cidade Afogada', $story->fresh()->title);
    }

    public function test_author_updates_price_in_reais_and_publishes(): void
    {
        $author = User::factory()->create();
        $story = $this->story($author, ['is_published' => false, 'published_at' => null, 'price_cents' => 0, 'offer_type' => 'free']);

        $this->actingAs($author)->put(route('historias.update', $story), [
            'title' => 'A Cidade Afogada',
            'genre' => 'Fantasia',
            'synopsis' => 'Uma sinopse.',
            'strangeness_level' => 3,
            'offer_type' => 'story',
            'price' => '29,90',
            'tags' => 'mar, cidade, mar',
            'is_published' => '1',
        ])->assertRedirect(route('historias.edit', $story));

        $story->refresh();
        $this->assertSame(2990, $story->price_cents);
        $this->assertTrue($story->is_published);
        $this->assertNotNull($story->published_at);
        $this->assertSame(['mar', 'cidade'], $story->tags);
    }

    public function test_publishing_is_blocked_without_synopsis_and_chapters(): void
    {
        $author = User::factory()->create();
        $story = SavedStory::create(['user_id' => $author->id, 'title' => 'Vazio', 'premise' => '']);

        $this->actingAs($author)->put(route('historias.update', $story), [
            'title' => 'Vazio',
            'strangeness_level' => 3,
            'offer_type' => 'free',
            'price' => '0',
            'is_published' => '1',
        ])->assertSessionHasErrors('is_published');

        $this->assertFalse($story->fresh()->is_published);
    }

    public function test_paid_books_need_at_least_one_real_real(): void
    {
        $author = User::factory()->create();
        $story = $this->story($author);

        $this->actingAs($author)->put(route('historias.update', $story), [
            'title' => 'A Cidade Afogada', 'strangeness_level' => 3, 'offer_type' => 'story', 'price' => '0,50',
        ])->assertSessionHasErrors('price');
    }

    public function test_chapters_can_be_created_reordered_and_removed_by_the_author(): void
    {
        $author = User::factory()->create();
        $story = SavedStory::create(['user_id' => $author->id, 'title' => 'Nova', 'premise' => '']);

        $this->actingAs($author)->post(route('capitulos.store', $story), ['title' => 'Um'])->assertRedirect();
        $this->actingAs($author)->post(route('capitulos.store', $story), ['title' => 'Dois'])->assertRedirect();

        [$one, $two] = $story->chapters()->get()->all();
        $this->assertTrue($one->is_preview);

        $this->actingAs($author)->post(route('capitulos.mover', [$story, $two]), ['direction' => 'up']);
        $this->assertSame('Dois', $story->chapters()->first()->title);

        $this->actingAs($author)->delete(route('capitulos.destroy', [$story, $two]));
        $this->assertSame(1, Chapter::where('saved_story_id', $story->id)->count());
        $this->assertSame(1, $story->chapters()->first()->position);
    }

    public function test_other_users_cannot_edit_chapters(): void
    {
        $story = $this->story(User::factory()->create());
        $chapter = $story->chapters->first();

        $this->actingAs(User::factory()->create())->get(route('capitulos.edit', [$story, $chapter]))->assertForbidden();
    }

    public function test_workshop_elements_require_login(): void
    {
        $this->get(route('elementos.index', 'protagonista'))->assertRedirect(route('login'));
        $this->delete(route('elementos.destroy', ['protagonista', 1]))->assertRedirect(route('login'));
    }

    public function test_suggestions_endpoint_returns_matching_titles(): void
    {
        $this->story(User::factory()->create(), ['title' => 'Farol do Norte']);

        $this->getJson(route('marketplace.suggestions', ['q' => 'Faro']))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Farol do Norte']);
    }

    public function test_cart_is_available_to_visitors_and_checkout_requires_login(): void
    {
        $story = $this->story(User::factory()->create());

        $this->post(route('cart.add', $story), ['next' => 'cart'])->assertRedirect(route('cart.index'));
        $this->withSession(['cart.items' => [$story->id]])->get(route('cart.index'))->assertOk()->assertSee('A Cidade Afogada');
        $this->get(route('checkout.show'))->assertRedirect(route('login'));
    }
}
