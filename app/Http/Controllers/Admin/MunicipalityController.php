<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Municipality;
use App\Services\GeoJsonImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MunicipalityController extends Controller
{
    public function __construct(private readonly GeoJsonImportService $geoJsonImportService)
    {
    }

    public function index(): View
    {
        $this->ensureSuperAdmin();

        $municipalities = Municipality::query()->with('city')->latest()->get();

        return view('admin.municipalities.index', compact('municipalities'));
    }

    public function create(): View
    {
        $this->ensureSuperAdmin();

        return view('admin.municipalities.create', [
            'municipality' => new Municipality(),
            'cities' => City::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validateMunicipality($request, true);
        $city = City::query()->findOrFail($validated['city_id']);

        $this->geoJsonImportService->importMunicipality(
            $city,
            $validated['name'],
            $validated['code'] ?? null,
            $request->file('geojson_file'),
            $request->boolean('is_active'),
        );

        return redirect()->route('admin.municipalities.index')->with('success', 'Opstina je uspesno importovana.');
    }

    public function edit(Municipality $municipality): View
    {
        $this->ensureSuperAdmin();

        return view('admin.municipalities.edit', [
            'municipality' => $municipality,
            'cities' => City::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Municipality $municipality): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validateMunicipality($request, false);
        $city = City::query()->findOrFail($validated['city_id']);

        if ($request->hasFile('geojson_file')) {
            $municipality = $this->geoJsonImportService->importMunicipality(
                $city,
                $validated['name'],
                $validated['code'] ?? null,
                $request->file('geojson_file'),
                $request->boolean('is_active'),
            );
        } else {
            $municipality->update([
                'city_id' => $city->id,
                'name' => $validated['name'],
                'code' => $validated['code'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);
        }

        return redirect()->route('admin.municipalities.index')->with('success', 'Opstina je uspesno azurirana.');
    }

    public function destroy(Municipality $municipality): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $municipality->delete();

        return redirect()->route('admin.municipalities.index')->with('success', 'Opstina je uspesno obrisana.');
    }

    private function validateMunicipality(Request $request, bool $geojsonRequired): array
    {
        $validator = Validator::make($request->all(), [
            'city_id' => ['required', 'exists:cities,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255'],
            'geojson_file' => [
                $geojsonRequired ? 'required' : 'nullable',
                'file',
                'mimes:json,geojson',
                'mimetypes:application/json,application/geo+json,text/plain,application/octet-stream',
                'max:102400',
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'geojson_file.required' => 'GeoJSON fajl je obavezan.',
            'geojson_file.uploaded' => 'GeoJSON fajl nije uspesno uploadovan. Proveri upload_max_filesize, post_max_size i privremeni upload folder u PHP konfiguraciji.',
            'geojson_file.max' => 'GeoJSON fajl je prevelik. Trenutni limit u aplikaciji je 100 MB.',
            'geojson_file.mimes' => 'GeoJSON mora imati .json ili .geojson ekstenziju.',
            'geojson_file.mimetypes' => 'Tip fajla nije prepoznat kao GeoJSON/JSON.',
            'geojson_file.file' => 'GeoJSON fajl nije uspesno uploadovan.',
        ]);

        $validator->after(function ($validator) use ($request, $geojsonRequired) {
            $uploadError = $this->resolveGeoJsonUploadError($request, $geojsonRequired);

            if ($uploadError !== null) {
                $validator->errors()->add('geojson_file', $uploadError);
            }
        });

        return $validator->validate();
    }

    private function resolveGeoJsonUploadError(Request $request, bool $geojsonRequired): ?string
    {
        $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
        $postMaxSize = $this->iniBytes((string) ini_get('post_max_size'));

        if ($contentLength > 0 && $postMaxSize > 0 && $contentLength > $postMaxSize && $request->allFiles() === []) {
            return 'HTTP upload je prekinut pre obrade jer je request veci od PHP post_max_size limita.';
        }

        if (! $request->files->has('geojson_file')) {
            return null;
        }

        $file = $request->file('geojson_file');

        if (! $file instanceof UploadedFile) {
            return $geojsonRequired ? 'GeoJSON fajl nije stigao do aplikacije.' : null;
        }

        if ($file->isValid()) {
            return null;
        }

        return match ($file->getError()) {
            UPLOAD_ERR_INI_SIZE => 'GeoJSON fajl prelazi upload_max_filesize limit iz PHP konfiguracije.',
            UPLOAD_ERR_FORM_SIZE => 'GeoJSON fajl prelazi maksimalnu velicinu definisanu u HTML formi.',
            UPLOAD_ERR_PARTIAL => 'GeoJSON fajl je samo delimicno uploadovan. Pokusaj ponovo.',
            UPLOAD_ERR_NO_FILE => $geojsonRequired ? 'GeoJSON fajl nije izabran.' : null,
            UPLOAD_ERR_NO_TMP_DIR => 'PHP nema dostupan privremeni folder za upload fajla.',
            UPLOAD_ERR_CANT_WRITE => 'PHP ne moze da upise uploadovani fajl na disk.',
            UPLOAD_ERR_EXTENSION => 'Upload GeoJSON fajla je prekinut od strane PHP ekstenzije.',
            default => 'GeoJSON fajl nije uspesno uploadovan. PHP error code: '.$file->getError(),
        };
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $bytes = (int) $value;

        return match ($unit) {
            'g' => $bytes * 1024 * 1024 * 1024,
            'm' => $bytes * 1024 * 1024,
            'k' => $bytes * 1024,
            default => $bytes,
        };
    }

    private function ensureSuperAdmin(): void
    {
        if (! auth()->user()?->isAdmin()) {
            throw new HttpException(403, 'Ova akcija je dozvoljena samo super administratoru.');
        }
    }
}
