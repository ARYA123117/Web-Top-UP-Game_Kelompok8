<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\NicknameService;

class GameController extends Controller
{
    public function show(Game $game, NicknameService $nick)
    {
        abort_unless($game->is_active, 404);

        $products = $game->products()->sellable()->orderBy('price')->get();
        $nickEnabled = $nick->enabled($game);

        return view('game.show', compact('game', 'products', 'nickEnabled'));
    }
}
