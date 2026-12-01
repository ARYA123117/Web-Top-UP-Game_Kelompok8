<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\HeroSlide;
use App\Models\TeamMember;
use App\Models\Order;
use App\Models\Setting;

class HomeController extends Controller
{
    public function index()
    {
        $games = Game::query()
            ->active()
            ->withSellable()
            ->orderByDesc('is_popular')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Hanya nama game & produk (tanpa data pelanggan)
        $latest = Order::query()
            ->where('status', Order::SUCCESS)
            ->latest('completed_at')
            ->limit(8)
            ->get(['game_name', 'product_name', 'completed_at']);

        // Slide hero: diatur di Admin > Slide hero
        $hero = HeroSlide::query()->active()->orderBy('sort_order')->orderBy('id')->limit(10)->get();
        $heroInterval = max(2, min(15, (int) Setting::get('hero_interval', 4)));

        $team = TeamMember::query()->active()->orderBy('sort_order')->orderBy('id')->limit(6)->get()->map(fn ($m) => [
            'id' => $m->id, 'name' => $m->name, 'role' => $m->role, 'photo' => $m->photo_url,
            'badge' => $m->badge, 'idLabel' => $m->id_label, 'idValue' => $m->id_value,
        ])->values();

        return view('home', compact('games', 'latest', 'hero', 'heroInterval', 'team'));
    }
}
