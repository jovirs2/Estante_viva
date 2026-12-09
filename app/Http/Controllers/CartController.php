<?php

namespace App\Http\Controllers;

use App\Models\SavedStory;
use App\Support\Cart;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $stories = Cart::stories()->reject(fn (SavedStory $story): bool => $story->isFree() || $story->isOwnedBy($user))->values();

        return view('cart.index', [
            'stories' => $stories,
            'total' => (int) $stories->sum('price_cents'),
            'totalLabel' => Money::format((int) $stories->sum('price_cents')),
        ]);
    }

    public function add(Request $request, SavedStory $story): RedirectResponse
    {
        abort_unless($story->is_published, 404);

        if ($story->isFree()) {
            return back()->with('erro', 'Esta obra é gratuita: adicione-a direto à biblioteca.');
        }

        if ($story->isOwnedBy($request->user())) {
            return back()->with('erro', 'Esta obra já é sua. Você a encontra na biblioteca.');
        }

        Cart::add($story->id);

        if ($request->input('next') === 'cart') {
            return redirect()->route('cart.index');
        }

        return back()->with('ok', '“'.$story->title.'” foi para o carrinho.');
    }

    public function remove(SavedStory $story): RedirectResponse
    {
        Cart::remove($story->id);

        return back()->with('ok', 'Item removido do carrinho.');
    }
}
