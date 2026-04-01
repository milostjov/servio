<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Municipality;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function municipalities(City $city): JsonResponse
    {
        $municipalities = $city->municipalities()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn (Municipality $municipality) => [
                'id' => $municipality->id,
                'code' => $municipality->code,
                'name' => display_text($municipality->name),
            ]);

        return response()->json($municipalities->values());
    }

    public function streets(Municipality $municipality, Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        $streets = $municipality->streets()
            ->where('is_active', true)
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('name', 'like', "%{$query}%")
                        ->orWhere('name_lat', 'like', "%{$query}%");
                });
            })
            ->orderBy('name_lat')
            ->limit(15)
            ->get(['id', 'code', 'name', 'name_lat'])
            ->map(fn ($street) => [
                'id' => $street->id,
                'code' => $street->code,
                'name' => display_text($street->name),
                'name_lat' => display_text($street->name_lat ?: $street->name),
            ]);

        return response()->json($streets->values());
    }
}