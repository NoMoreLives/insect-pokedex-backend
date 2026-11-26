<?php

namespace App\Http\Controllers;

use App\Http\Resources\DexDetailResource;
use App\Http\Resources\DexEntryResource;
use App\Models\Insect;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DexController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DexEntryResource::collection(
            Insect::withFoundBy($request->user())->orderBy('dex_number')->get()
        );
    }

    public function show(Request $request, string $insect): DexDetailResource
    {
        return new DexDetailResource(
            Insect::withFoundBy($request->user())->findOrFail($insect)
        );
    }
}
