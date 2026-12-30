<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Http\Controllers;

use App\Modules\Wedding\Http\Requests\WeddingRequest;
use App\Modules\Wedding\Http\Resources\WeddingResource;
use App\Modules\Wedding\Services\WeddingBusiness;
use App\Modules\Wedding\Services\WeddingCatalog;
use App\Modules\Wedding\Services\WeddingGuests;
use App\Modules\Wedding\Services\WeddingPlanner;
use App\Modules\Wedding\Services\WeddingRecords;
use Illuminate\Http\Request;

class WeddingController
{
    public function workspace(Request $request, WeddingPlanner $planner, ?string $wedding = null)
    {
        abort_unless($request->user()->is_active, 403);
        if ($wedding) {
            $planner->show($request->user(), $wedding);
        }

        return view('wedding.workspace', ['admin' => $request->routeIs('admin.weddings'), 'wedding' => $wedding]);
    }

    public function admin(Request $r, WeddingCatalog $catalog): WeddingResource
    {
        abort_unless($r->user()->is_active, 403);

        return new WeddingResource($catalog->admin());
    }

    public function manage(WeddingRequest $r, WeddingCatalog $catalog): WeddingResource
    {
        return new WeddingResource($catalog->manage($r->validated()));
    }

    public function index(Request $r, WeddingPlanner $planner): WeddingResource
    {
        return new WeddingResource($planner->index($r->user()));
    }

    public function store(WeddingRequest $r, WeddingPlanner $planner): WeddingResource
    {
        return new WeddingResource($planner->create($r->user(), $r->validated()));
    }

    public function show(Request $r, WeddingPlanner $planner, string $wedding): WeddingResource
    {
        return new WeddingResource($planner->show($r->user(), $wedding));
    }

    public function update(WeddingRequest $r, WeddingPlanner $planner, string $wedding): WeddingResource
    {
        return new WeddingResource($planner->update($r->user(), $wedding, $r->validated()));
    }

    public function download(Request $r, WeddingRecords $records, string $wedding, string $item)
    {
        return $records->download($r->user(), $wedding, (int) $item);
    }

    public function product(Request $r, WeddingPlanner $planner, string $wedding, string $item, string $slot)
    {
        return redirect()->away($planner->product($r->user(), $wedding, (int) $item, $slot), 302, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function invitation(WeddingGuests $guests, string $slug, ?string $pass = null)
    {
        return response()->view('wedding.invitation', $guests->page($slug, $pass))->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex']);
    }

    public function rsvp(WeddingRequest $r, WeddingGuests $guests, string $slug, string $pass)
    {
        $guests->rsvp($slug, $pass, $r->validated());

        return redirect()->route('wedding.invitation', [$slug, $pass])->with('wedding_reply', 'Terima kasih. Konfirmasi Anda tersimpan.');
    }

    public function business(WeddingRequest $r, WeddingBusiness $business, WeddingPlanner $planner): WeddingResource
    {
        $business->change($r->user(),$r->validated());

        return new WeddingResource($planner->index($r->user()));
    }
}
