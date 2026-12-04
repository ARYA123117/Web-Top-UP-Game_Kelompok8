<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\NicknameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NicknameController extends Controller
{
    /** Dipanggil tombol "Cek ID" di halaman top up. API key tidak pernah dikirim ke browser. */
    public function check(Request $request, Game $game, NicknameService $nick): JsonResponse
    {
        abort_unless($game->is_active, 404);

        $data = $request->validate([
            'account_id' => $game->idIsEmail()
                ? ['required', 'string', 'email:rfc', 'max:120']
                : ['required', 'string', 'max:40', 'regex:/^[\p{L}\p{N}_\-\.# ]+$/u'],
            'zone_id' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9_\-]+$/'],
        ], [
            'account_id.required' => 'Masukkan '.$game->id_label.' dulu.',
            'account_id.email' => 'Format email tidak valid.',
            'account_id.regex' => $game->id_label.' tidak valid.',
            'zone_id.regex' => ($game->zone_label ?: 'Zone').' tidak valid.',
        ]);

        if ($game->needsZone() && blank($data['zone_id'] ?? null)) {
            return response()->json([
                'result' => NicknameService::NOT_FOUND,
                'nickname' => null,
                'message' => 'Lengkapi '.$game->zone_label.' dulu.',
            ]);
        }

        return response()->json($nick->check(
            $game,
            $data['account_id'],
            $game->needsZone() ? ($data['zone_id'] ?? null) : null,
        ));
    }
}
