<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TeamMemberController extends Controller
{
    public function index()
    {
        return view('admin.team.index', [
            'members' => TeamMember::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, TeamMember $member)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'role' => ['nullable', 'string', 'max:80'],
            'badge' => ['nullable', 'string', 'max:40'],
            'id_label' => ['nullable', 'string', 'max:30'],
            'id_value' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        unset($data['photo']);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($request->hasFile('photo')) {
            $this->deleteUploaded($member->photo_url);
            $data['photo_url'] = '/storage/'.$request->file('photo')->store('team', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $this->deleteUploaded($member->photo_url);
            $data['photo_url'] = null;
        }

        $member->update($data);

        return back()->with('success', 'Kartu '.$member->name.' disimpan.');
    }

    private function deleteUploaded(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/team/')) {
            Storage::disk('public')->delete(Str::after($url, '/storage/'));
        }
    }
}
