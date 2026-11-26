<?php

namespace App\Http\Controllers;

use App\Enums\SightingStatus;
use App\Http\Requests\StoreSightingRequest;
use App\Http\Resources\SightingResource;
use App\Jobs\IdentifySighting;
use App\Models\Sighting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SightingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return SightingResource::collection(
            $request->user()->sightings()->with('insect')->latest()->latest('id')->paginate(20)
        );
    }

    public function store(StoreSightingRequest $request): JsonResponse
    {
        $user = $request->user();

        $sighting = $user->sightings()->create([
            'photo_path' => $request->file('photo')->store("sightings/{$user->id}", 'local'),
            'status' => SightingStatus::Pending,
        ]);

        IdentifySighting::dispatch($sighting);

        return (new SightingResource($sighting))->response()->setStatusCode(202);
    }

    public function show(Sighting $sighting): SightingResource
    {
        Gate::authorize('view', $sighting);

        return new SightingResource($sighting->load('insect'));
    }

    public function photo(Sighting $sighting): StreamedResponse
    {
        Gate::authorize('view', $sighting);

        return Storage::disk('local')->response($sighting->photo_path, headers: [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
