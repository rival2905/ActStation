<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Content\Http\Requests\SoundboardCategoryRequest;
use App\Modules\Content\Http\Requests\SoundboardTrackRequest;
use App\Modules\Content\Models\SoundboardCategory;
use App\Modules\Content\Models\SoundboardTrack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SoundboardController extends Controller
{
    public function index(Request $request): View
    {
        $sportCategories = DB::table('sport_categories')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $sportMap = $sportCategories->keyBy('id');

        $selectedSportId = $request->filled('sport_category_id') ? (int) $request->input('sport_category_id') : null;
        $selectedCategoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $search = trim((string) $request->input('search', ''));

        $categoriesQuery = SoundboardCategory::query()
            ->withCount('tracks')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($selectedSportId !== null) {
            $categoriesQuery->where('sport_category_id', $selectedSportId);
        }

        $categories = $categoriesQuery->get();
        $allCategories = SoundboardCategory::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $tracksQuery = SoundboardTrack::query()
            ->with('category')
            ->orderBy('soundboard_category_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($selectedCategoryId !== null) {
            $tracksQuery->where('soundboard_category_id', $selectedCategoryId);
        } elseif ($selectedSportId !== null) {
            $tracksQuery->whereHas('category', fn ($q) => $q->where('sport_category_id', $selectedSportId));
        }

        if ($search !== '') {
            $tracksQuery->where('title', 'like', '%'.$search.'%');
        }

        $tracks = $tracksQuery->paginate(30)->withQueryString();

        return view('admin.soundboard.index', [
            'sportCategories' => $sportCategories,
            'sportMap' => $sportMap,
            'categories' => $categories,
            'allCategories' => $allCategories,
            'tracks' => $tracks,
            'accentColors' => SoundboardCategory::ACCENT_COLORS,
            'selectedSportId' => $selectedSportId,
            'selectedCategoryId' => $selectedCategoryId,
            'search' => $search,
        ]);
    }

    public function storeCategory(SoundboardCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $slugBase = Str::slug($data['name']);
        $slug = $slugBase !== '' ? $slugBase : 'deck';
        $counter = 1;
        while (SoundboardCategory::where('slug', $slug)->exists()) {
            $slug = $slugBase.'-'.$counter++;
        }

        SoundboardCategory::create([
            'sport_category_id' => (int) $data['sport_category_id'],
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'accent_color' => $data['accent_color'] ?? 'primary',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Kategori / deck soundboard berhasil ditambahkan.');
    }

    public function updateCategory(SoundboardCategoryRequest $request, SoundboardCategory $category): RedirectResponse
    {
        $data = $request->validated();

        $category->update([
            'sport_category_id' => (int) $data['sport_category_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'accent_color' => $data['accent_color'] ?? $category->accent_color,
            'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
            'is_active' => $request->boolean('is_active', false),
        ]);

        return back()->with('success', 'Kategori / deck soundboard berhasil diperbarui.');
    }

    public function destroyCategory(SoundboardCategory $category): RedirectResponse
    {
        $paths = $category->tracks()->pluck('audio_path')->filter()->all();
        $category->delete();

        foreach ($paths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        return back()->with('success', 'Kategori beserta seluruh lagunya berhasil dihapus.');
    }

    public function storeTrack(SoundboardTrackRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $category = SoundboardCategory::findOrFail((int) $data['soundboard_category_id']);
        $file = $request->file('audio_file');
        $storedPath = $file->store('soundboard/tracks/'.$category->slug, 'public');

        try {
            SoundboardTrack::create([
                'soundboard_category_id' => $category->id,
                'title' => $data['title'],
                'hotkey' => ! empty($data['hotkey']) ? strtoupper(trim((string) $data['hotkey'])) : null,
                'audio_path' => $storedPath,
                'duration_seconds' => isset($data['duration_seconds']) ? (int) $data['duration_seconds'] : null,
                'file_size_bytes' => $file->getSize() ?: null,
                'sort_order' => (int) ($data['sort_order'] ?? ($category->tracks()->max('sort_order') + 1)),
                'is_active' => $request->boolean('is_active', true),
            ]);
        } catch (\Throwable $e) {
            if (Storage::disk('public')->exists($storedPath)) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }

        return back()->with('success', 'Lagu soundboard berhasil diunggah.');
    }

    public function updateTrack(SoundboardTrackRequest $request, SoundboardTrack $track): RedirectResponse
    {
        $data = $request->validated();
        $category = SoundboardCategory::findOrFail((int) $data['soundboard_category_id']);

        $payload = [
            'soundboard_category_id' => $category->id,
            'title' => $data['title'],
            'hotkey' => ! empty($data['hotkey']) ? strtoupper(trim((string) $data['hotkey'])) : null,
            'duration_seconds' => isset($data['duration_seconds']) ? (int) $data['duration_seconds'] : $track->duration_seconds,
            'sort_order' => (int) ($data['sort_order'] ?? $track->sort_order),
            'is_active' => $request->boolean('is_active', false),
        ];

        $oldPath = $track->audio_path;
        $newPath = null;

        if ($request->hasFile('audio_file')) {
            $file = $request->file('audio_file');
            $newPath = $file->store('soundboard/tracks/'.$category->slug, 'public');
            $payload['audio_path'] = $newPath;
            $payload['file_size_bytes'] = $file->getSize() ?: null;
        }

        try {
            $track->update($payload);
        } catch (\Throwable $e) {
            if ($newPath !== null && Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }

        if ($newPath !== null && $oldPath && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('success', 'Lagu soundboard berhasil diperbarui.');
    }

    public function destroyTrack(SoundboardTrack $track): RedirectResponse
    {
        $path = $track->audio_path;
        $track->delete();

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('success', 'Lagu soundboard berhasil dihapus.');
    }
}
