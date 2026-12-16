<?php

declare(strict_types=1);

namespace App\Modules\Community\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Modules\Community\Http\Requests\Panel\StoreShortLinkRequest;
use App\Modules\Community\Models\ShortLink;
use App\Modules\Community\Services\CommunityLinkPageService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShortLinkController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active, 403);

        return view('panel.short-links.index', [
            'links' => ShortLink::where('user_id', $request->user()->id)->latest('id')->paginate(15),
        ]);
    }

    public function store(StoreShortLinkRequest $request): RedirectResponse
    {
        $alias = $request->validated('alias');

        try {
            ShortLink::create([
                'user_id' => $request->user()->id,
                'code' => $alias ?? bin2hex(random_bytes(8)),
                'destination' => $request->validated('destination'),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages($alias === null
                ? ['alias' => 'Kode otomatis bentrok. Coba buat link lagi.']
                : ['alias' => 'Alias ini sudah dipakai. Pilih alias lain.']);
        }

        return redirect()->route('panel.short-links.index')->with('success', 'Link pendek berhasil dibuat.');
    }

    public function destroy(Request $request, string $code): RedirectResponse
    {
        abort_unless($request->user()->is_active, 403);
        abort_unless(ShortLink::where('user_id', $request->user()->id)->where('code', $code)->delete(), 404);

        return redirect()->route('panel.short-links.index')->with('success', 'Link pendek sudah dinonaktifkan.');
    }

    public function follow(string $code): RedirectResponse
    {
        $link = ShortLink::where('code', $code)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();
        abort_unless(CommunityLinkPageService::safeUrl($link->destination), 404);

        return redirect()->away($link->destination, 302, [
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
