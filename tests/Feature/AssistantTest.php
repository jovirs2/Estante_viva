<?php

namespace Tests\Feature;

use App\Models\SavedStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGroq(?array $body = null, int $status = 200): void
    {
        config(['services.groq.key' => 'chave-de-teste']);

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::response($body ?? ['choices' => [['message' => ['content' => 'Texto gerado.']]]], $status),
        ]);
    }

    public function test_guests_cannot_use_the_assistant(): void
    {
        $this->postJson(route('assistant.ask'), ['action' => 'ideias', 'text' => 'Algo'])->assertUnauthorized();
    }

    public function test_the_librarian_reports_when_it_is_not_configured(): void
    {
        config(['services.groq.key' => null]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('assistant.ask'), ['action' => 'ideias', 'text' => 'Algo'])
            ->assertStatus(503);
    }

    public function test_assistant_returns_the_suggestion_from_groq(): void
    {
        $this->fakeGroq();
        $author = User::factory()->create();
        $story = SavedStory::create(['user_id' => $author->id, 'title' => 'Farol', 'premise' => '', 'genre' => 'Fantasia']);

        $this->actingAs($author)
            ->postJson(route('assistant.ask'), ['action' => 'continuar', 'text' => 'A luz girou três vezes.', 'story_id' => $story->id])
            ->assertOk()
            ->assertJson(['text' => 'Texto gerado.', 'action' => 'continuar']);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer chave-de-teste')
            && str_contains($request->url(), '/chat/completions')
            && $request->data()['model'] === 'openai/gpt-oss-20b'
            && str_contains(json_encode($request->data(), JSON_UNESCAPED_UNICODE), 'A luz girou três vezes.')
        );
    }

    public function test_improving_requires_a_selection(): void
    {
        $this->fakeGroq();

        $this->actingAs(User::factory()->create())
            ->postJson(route('assistant.ask'), ['action' => 'melhorar', 'text' => 'Um texto.'])
            ->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_provider_failures_become_a_friendly_error(): void
    {
        $this->fakeGroq(['error' => 'falha'], 500);

        $this->actingAs(User::factory()->create())
            ->postJson(route('assistant.ask'), ['action' => 'ideias', 'text' => 'Um texto.'])
            ->assertStatus(502)
            ->assertJsonMissing(['falha']);
    }

    public function test_unknown_actions_are_rejected(): void
    {
        $this->fakeGroq();

        $this->actingAs(User::factory()->create())
            ->postJson(route('assistant.ask'), ['action' => 'hackear', 'text' => 'Um texto.'])
            ->assertStatus(422);
    }
}
