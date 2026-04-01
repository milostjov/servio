<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Services\GeoJsonImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportLocationsCommand extends Command
{
    protected $signature = 'locations:import {directory : Folder with city subfolders and GeoJSON files}';

    protected $description = 'Import municipality GeoJSON files from a directory structure';

    public function handle(GeoJsonImportService $geoJsonImportService): int
    {
        $directory = $this->argument('directory');

        if (! is_dir($directory)) {
            $this->error('Prosledjeni direktorijum ne postoji.');
            return self::FAILURE;
        }

        $files = glob(rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*.geojson') ?: [];

        if ($files === []) {
            $this->warn('Nema GeoJSON fajlova za import. Ocekivana struktura je city-name/*.geojson');
            return self::SUCCESS;
        }

        foreach ($files as $file) {
            $cityName = basename(dirname($file));
            $municipalityName = Str::headline(pathinfo($file, PATHINFO_FILENAME));

            $city = City::query()->firstOrCreate(
                ['name' => Str::headline($cityName)],
                ['code' => Str::slug($cityName), 'is_active' => true],
            );

            $geoJsonImportService->importMunicipality($city, $municipalityName, null, $file, true);

            $this->line(sprintf('Imported %s / %s', $city->name, $municipalityName));
        }

        $this->info('Import je zavrsen.');

        return self::SUCCESS;
    }
}
