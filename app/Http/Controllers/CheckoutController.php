<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\SavedStory;
use App\Support\Cart;
use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Fechamento do pedido. Ainda não há gateway de pagamento conectado: a compra é
 * registrada em modo de demonstração. Para cobrar de verdade, troque o bloco
 * marcado em store() pela chamada ao gateway (Pix, cartão, boleto).
 */
class CheckoutController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $stories = $this->payableStories($request);

        if ($stories->isEmpty()) {
            return redirect()->route('cart.index')->with('erro', 'Seu carrinho está vazio.');
        }

        return view('cart.checkout', [
            'stories' => $stories,
            'total' => (int) $stories->sum('price_cents'),
            'totalLabel' => Money::format((int) $stories->sum('price_cents')),
            'methods' => Catalog::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Catalog::PAYMENT_METHODS))],
        ]);

        $stories = $this->payableStories($request);

        if ($stories->isEmpty()) {
            return redirect()->route('cart.index')->with('erro', 'Seu carrinho está vazio.');
        }

        $user = $request->user();
        $reference = 'EV-'.strtoupper(Str::random(8));

        // >>> Ponto de integração: cobrar no gateway aqui e só seguir se o pagamento for aprovado.
        DB::transaction(function () use ($stories, $user, $data, $reference): void {
            foreach ($stories as $story) {
                Purchase::firstOrCreate(
                    ['user_id' => $user->id, 'saved_story_id' => $story->id],
                    ['price_cents' => $story->price_cents, 'payment_method' => $data['payment_method'], 'reference' => $reference],
                );
            }
        });

        Cart::clear();
        $user->forgetCachedIds();

        $count = $stories->count();

        return redirect()->route('library.index')->with('ok', $count === 1
            ? 'Compra concluída! A obra já está na sua biblioteca.'
            : "Compra concluída! {$count} obras já estão na sua biblioteca.");
    }

    /** @return \Illuminate\Support\Collection<int, SavedStory> */
    private function payableStories(Request $request)
    {
        $user = $request->user();

        return Cart::stories()
            ->reject(fn (SavedStory $story): bool => $story->isFree() || $story->isOwnedBy($user))
            ->values();
    }
}
