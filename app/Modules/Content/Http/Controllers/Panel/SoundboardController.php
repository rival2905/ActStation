<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Content\Models\SoundboardCategory;
use App\Modules\Content\Models\SoundboardPlaylist;
use App\Modules\Content\Models\SoundboardTrack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SoundboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->authorizeSoundboardUser($request);

        $sportCategories = DB::table('sport_categories')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $activeCategories = SoundboardCategory::query()
            ->where('is_active', true)
            ->with(['activeTracks'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $sportIdsWithContent = $activeCategories->pluck('sport_category_id')->filter()->unique()->values()->all();

        $selectedSportId = $request->filled('sport_category_id')
            ? (int) $request->input('sport_category_id')
            : ($sportCategories->firstWhere('slug', 'basketball')?->id
                ?? ($sportIdsWithContent[0] ?? $sportCategories->first()?->id));

        $filteredCategories = $selectedSportId
            ? $activeCategories->where('sport_category_id', $selectedSportId)->values()
            : $activeCategories;

        $playlists = SoundboardPlaylist::query()
            ->where('user_id', $user->id)
            ->with(['tracks'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $selectedPlaylistId = $request->filled('playlist_id') ? (int) $request->input('playlist_id') : null;
        if ($selectedPlaylistId !== null && ! $playlists->contains('id', $selectedPlaylistId)) {
            $selectedPlaylistId = null;
        }

        $selectedCategoryId = $selectedPlaylistId === null
            ? ($request->filled('category_id') ? (int) $request->input('category_id') : $filteredCategories->first()?->id)
            : null;

        return view('panel.soundboard.index', [
            'sportCategories' => $sportCategories,
            'sportIdsWithContent' => $sportIdsWithContent,
            'categories' => $filteredCategories,
            'playlists' => $playlists,
            'accentColors' => SoundboardCategory::ACCENT_COLORS,
            'selectedSportId' => $selectedSportId,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedPlaylistId' => $selectedPlaylistId,
            'totalTracks' => $filteredCategories->sum(fn (SoundboardCategory $c): int => $c->activeTracks->count()),
        ]);
    }

    public function storePlaylist(Request $request): RedirectResponse
    {
        $user = $this->authorizeSoundboardUser($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
            'sport_category_id' => ['nullable', 'integer', Rule::exists('sport_categories', 'id')],
            'accent_color' => ['nullable', 'string', Rule::in(array_keys(SoundboardCategory::ACCENT_COLORS))],
            'initial_track_id' => ['nullable', 'integer', Rule::exists('soundboard_tracks', 'id')],
        ]);

        $playlist = SoundboardPlaylist::create([
            'user_id' => $user->id,
            'sport_category_id' => $validated['sport_category_id'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'accent_color' => $validated['accent_color'] ?? 'primary',
        ]);

        if (! empty($validated['initial_track_id'])) {
            $track = SoundboardTrack::where('is_active', true)->find((int) $validated['initial_track_id']);
            if ($track) {
                $playlist->tracks()->syncWithoutDetaching([
                    $track->id => ['sort_order' => 1],
                ]);
            }
        }

        return redirect()
            ->route('panel.soundboard.index', array_filter([
                'sport_category_id' => $request->input('return_sport_id', $validated['sport_category_id'] ?? null),
                'playlist_id' => $playlist->id,
            ]))
            ->with('success', 'Playlist "'.$playlist->name.'" berhasil dibuat.');
    }

    public function updatePlaylist(Request $request, SoundboardPlaylist $playlist): RedirectResponse
    {
        $user = $this->authorizeSoundboardUser($request);
        abort_unless((int) $playlist->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
            'accent_color' => ['nullable', 'string', Rule::in(array_keys(SoundboardCategory::ACCENT_COLORS))],
        ]);

        $playlist->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'accent_color' => $validated['accent_color'] ?? $playlist->accent_color,
        ]);

        return redirect()
            ->route('panel.soundboard.index', array_filter([
                'sport_category_id' => $request->input('return_sport_id'),
                'playlist_id' => $playlist->id,
            ]))
            ->with('success', 'Playlist berhasil diperbarui.');
    }

    public function destroyPlaylist(Request $request, SoundboardPlaylist $playlist): RedirectResponse
    {
        $user = $this->authorizeSoundboardUser($request);
        abort_unless((int) $playlist->user_id === (int) $user->id, 403);

        $name = $playlist->name;
        $playlist->delete();

        return redirect()
            ->route('panel.soundboard.index', array_filter([
                'sport_category_id' => $request->input('return_sport_id'),
            ]))
            ->with('success', 'Playlist "'.$name.'" berhasil dihapus.');
    }

    public function attachTrack(Request $request, SoundboardPlaylist $playlist): RedirectResponse|JsonResponse
    {
        $user = $this->authorizeSoundboardUser($request);
        abort_unless((int) $playlist->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'track_id' => ['required', 'integer', Rule::exists('soundboard_tracks', 'id')],
            'custom_label' => ['nullable', 'string', 'max:150'],
            'custom_hotkey' => ['nullable', 'string', 'max:10'],
        ]);

        $track = SoundboardTrack::where('is_active', true)->findOrFail((int) $validated['track_id']);
        $nextOrder = (int) DB::table('soundboard_playlist_tracks')
            ->where('soundboard_playlist_id', $playlist->id)
            ->max('sort_order') + 1;

        $playlist->tracks()->syncWithoutDetaching([
            $track->id => [
                'custom_label' => ! empty($validated['custom_label']) ? trim((string) $validated['custom_label']) : null,
                'custom_hotkey' => ! empty($validated['custom_hotkey']) ? strtoupper(trim((string) $validated['custom_hotkey'])) : null,
                'sort_order' => $nextOrder,
            ],
        ]);
        $playlist->touch();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Lagu ditambahkan ke playlist '.$playlist->name.'.',
                'playlist_id' => $playlist->id,
                'tracks_count' => $playlist->tracks()->count(),
            ]);
        }

        return redirect()
            ->route('panel.soundboard.index', array_filter([
                'sport_category_id' => $request->input('return_sport_id'),
                'playlist_id' => $playlist->id,
            ]))
            ->with('success', 'Lagu "'.$track->title.'" ditambahkan ke playlist "'.$playlist->name.'".');
    }

    public function detachTrack(Request $request, SoundboardPlaylist $playlist, SoundboardTrack $track): RedirectResponse|JsonResponse
    {
        $user = $this->authorizeSoundboardUser($request);
        abort_unless((int) $playlist->user_id === (int) $user->id, 403);

        $playlist->tracks()->detach($track->id);
        $playlist->touch();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Lagu dihapus dari playlist.',
                'playlist_id' => $playlist->id,
                'tracks_count' => $playlist->tracks()->count(),
            ]);
        }

        return redirect()
            ->route('panel.soundboard.index', array_filter([
                'sport_category_id' => $request->input('return_sport_id'),
                'playlist_id' => $playlist->id,
            ]))
            ->with('success', 'Lagu dihapus dari playlist "'.$playlist->name.'".');
    }

    public function recordUsage(Request $request, SoundboardPlaylist $playlist): JsonResponse
    {
        $user = $this->authorizeSoundboardUser($request);
        abort_unless((int) $playlist->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'seconds' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        DB::table('soundboard_playlists')
            ->where('id', $playlist->id)
            ->update([
                'total_play_seconds' => DB::raw('total_play_seconds + '.(int) $validated['seconds']),
                'play_count' => DB::raw('play_count + 1'),
                'last_played_at' => now(),
            ]);

        return response()->json(['recorded' => true]);
    }

    private function authorizeSoundboardUser(Request $request): User
    {
        $user = $request->user();
        abort_unless((bool) ($user && $user->is_active && $user->hasAnyRole(['community_manager', 'organizer', 'superadmin'])), 403);

        return $user;
    }
}
