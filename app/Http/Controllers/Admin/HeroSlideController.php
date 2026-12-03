<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroSlide;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HeroSlideController extends Controller
{
    public function index()
    {
        return view('admin.hero.index', [
            'slides' => HeroSlide::query()->orderBy('sort_order')->orderBy('id')->get(),
            'interval' => (int) Setting::get('hero_interval', 4),
        ]);
    }

    public function store(Request $request)
    {
        HeroSlide::query()->create($this->payload($request));

        return back()->with('success', 'Slide ditambahkan.');
    }

    public function update(Request $request, HeroSlide $slide)
    {
        $data = $this->payload($request, $slide);
        $slide->update($data);

        return back()->with('success', 'Slide disimpan.');
    }

    public function destroy(HeroSlide $slide)
    {
        $this->deleteUploaded($slide->image_url);
        $slide->delete();

        return back()->with('success', 'Slide dihapus.');
    }

    public function interval(Request $request)
    {
        $data = $request->validate(['hero_interval' => ['required', 'integer', 'min:2', 'max:15']]);
        Setting::put('hero_interval', $data['hero_interval']);

        return back()->with('success', 'Kecepatan slide disimpan.');
    }

    private function payload(Request $request, ?HeroSlide $slide = null): array
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:60'],
            'subtitle' => ['nullable', 'string', 'max:120'],
            'link_url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/(?!/))#'],
            'color_from' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_to' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 4 MB.',
            'link_url.regex' => 'Link harus diawali http://, https://, atau /',
        ]);

        unset($data['image']);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($request->hasFile('image')) {
            $this->deleteUploaded($slide?->image_url);
            $data['image_url'] = '/storage/'.$request->file('image')->store('hero', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteUploaded($slide?->image_url);
            $data['image_url'] = null;
        }

        return $data;
    }

    private function deleteUploaded(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/hero/')) {
            Storage::disk('public')->delete(Str::after($url, '/storage/'));
        }
    }
}
