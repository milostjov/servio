<?php

namespace App\Services;

use App\Models\City;
use App\Models\Municipality;
use App\Models\Street;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;

class GeoJsonImportService
{
    public function importMunicipality(City $city, string $municipalityName, ?string $code, UploadedFile|string $sourceFile, bool $isActive = true): Municipality
    {
        $contents = $sourceFile instanceof UploadedFile
            ? $sourceFile->get()
            : file_get_contents($sourceFile);

        if (! is_string($contents) || $contents === '') {
            throw new InvalidArgumentException('GeoJSON fajl je prazan ili nije citljiv.');
        }

        $contents = $this->normalizeContents($contents);

        try {
            $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Fajl nije validan GeoJSON: '.$exception->getMessage(), previous: $exception);
        }

        if (! is_array($decoded) || ! isset($decoded['type'])) {
            throw new InvalidArgumentException('Fajl nije validan GeoJSON: nedostaje root "type" polje.');
        }

        $allowedTypes = ['FeatureCollection', 'Feature', 'Polygon', 'MultiPolygon', 'LineString', 'MultiLineString'];

        if (! in_array($decoded['type'], $allowedTypes, true)) {
            throw new InvalidArgumentException('GeoJSON type nije podrzan.');
        }

        $filename = sprintf(
            'geo/municipalities/%s/%s.geojson',
            Str::slug($city->name),
            Str::slug($municipalityName)
        );

        Storage::disk('local')->put($filename, $contents);

        $municipality = Municipality::query()->updateOrCreate(
            [
                'city_id' => $city->id,
                'name' => $municipalityName,
            ],
            [
                'code' => $code,
                'geojson_path' => $filename,
                'geojson_hash' => hash('sha256', $contents),
                'is_active' => $isActive,
            ],
        );

        $this->importStreets($municipality, $decoded);

        return $municipality;
    }

    private function normalizeContents(string $contents): string
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'UTF-8, Windows-1250, Windows-1251, ISO-8859-1');
        }

        return $contents;
    }

    private function importStreets(Municipality $municipality, array $decoded): void
    {
        $features = $decoded['features'] ?? [];

        foreach ($features as $feature) {
            $properties = $feature['properties'] ?? [];
            $streetCode = $properties['ulica_maticni_broj'] ?? null;
            $streetName = $properties['ulica_ime_lat'] ?? $properties['ulica_ime'] ?? null;

            if (! $streetName) {
                continue;
            }

            $payload = [
                'municipality_id' => $municipality->id,
                'name' => $streetName,
                'name_lat' => $properties['ulica_ime_lat'] ?? $streetName,
                'is_active' => empty($properties['retired']),
            ];

            if ($streetCode) {
                Street::query()->updateOrCreate(
                    [
                        'municipality_id' => $municipality->id,
                        'code' => (string) $streetCode,
                    ],
                    $payload + ['code' => (string) $streetCode],
                );

                continue;
            }

            Street::query()->updateOrCreate(
                [
                    'municipality_id' => $municipality->id,
                    'name' => $streetName,
                ],
                $payload,
            );
        }
    }
}
