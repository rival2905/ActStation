<?php

declare(strict_types=1);

namespace App\Modules\Continent\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Continent\Http\Requests\StoreContinentAudienceRequest;
use App\Modules\Continent\Http\Requests\StoreContinentRecapRequest;
use App\Modules\Continent\Http\Requests\UpdateContinentAudienceRequest;
use App\Modules\Continent\Http\Requests\UpdateContinentDirectoryRequest;
use App\Modules\Continent\Http\Resources\ContinentRecapResource;
use App\Modules\Continent\Services\ContinentAudience;
use App\Modules\Continent\Services\ContinentDirectory;
use App\Modules\Continent\Services\ContinentRecap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

final class ContinentRecapController extends Controller
{
    public function publish(StoreContinentRecapRequest $request, ContinentRecap $recap): JsonResponse
    {
        return response()->json(['data' => $recap->store($request->validated())]);
    }

    public function publishAudience(StoreContinentAudienceRequest $request, ContinentAudience $audience): JsonResponse
    {
        return response()->json(['data' => $audience->store($request->validated())]);
    }

    public function show(ContinentRecap $recap): JsonResponse
    {
        return (new ContinentRecapResource($recap->publicSnapshot()))->response()->header('Cache-Control', 'no-store');
    }

    public function page(ContinentRecap $recap, ContinentDirectory $directory, ContinentAudience $audience): Response
    {
        $publicAudience = [];
        foreach ($audience->summary() as $ref => $row) {
            if ($row['mode'] !== 'off') {
                $publicAudience[$ref] = array_intersect_key($row, array_flip(['platform', 'count', 'at', 'fresh', 'target', 'unlocked']));
            }
        }

        return response()->view('continent.recap', ['snapshot' => $recap->publicSnapshot(), 'directory' => $directory->read(), 'publicAudience' => $publicAudience])->header('Cache-Control', 'no-store');
    }

    public function index(ContinentRecap $recap, ContinentDirectory $directory, ContinentAudience $audience): Response
    {
        [$snapshot, $importedUsernames] = $recap->adminSnapshot();

        return response()->view('admin.continent.index', ['snapshot' => $snapshot, 'importedUsernames' => $importedUsernames, 'directory' => $directory->read(admin: true), 'audience' => $audience->summary()])->header('Cache-Control', 'private, no-store');
    }

    public function update(UpdateContinentDirectoryRequest $request, ContinentDirectory $directory): RedirectResponse
    {
        $directory->save($request->validated('revision'), $request->boolean('published'), $request->entries(), (int) $request->user()->getAuthIdentifier());

        return redirect()->route('admin.continent.index')->with('success', $request->boolean('published') ? 'Daftar username diterbitkan.' : 'Daftar username disimpan dan tidak tampil ke publik.');
    }

    public function updateAudience(UpdateContinentAudienceRequest $request, ContinentAudience $audience): RedirectResponse
    {
        $audience->configure($request->validated(), (int) $request->user()->getAuthIdentifier());

        return redirect(route('admin.continent.index').'#audience')->with('success', 'Pengaturan audiens disimpan.');
    }
}
