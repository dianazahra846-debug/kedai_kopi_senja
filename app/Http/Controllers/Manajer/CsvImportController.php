<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Services\CsvCatalogImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CsvImportController extends Controller
{
    // Menampilkan halaman unggah data katalog dari file CSV.
    public function index(): View
    {
        return view('manajer.import-csv.index');
    }

    public function store(Request $request, CsvCatalogImporter $importer): RedirectResponse
    {
        // Batasi jenis dan format file sebelum menyerahkan parsing kepada service importer.
        $validated = $request->validate([
            'jenis' => ['required', 'in:menu,bahan'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:5120'],
        ]);

        $path = $request->file('file')->getRealPath();
        // Real path diperlukan agar importer membaca berkas unggahan sementara secara langsung.
        if (! is_string($path)) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        $counts = $importer->import($path, $validated['jenis']);
        $label = $validated['jenis'] === 'menu' ? 'menu' : 'bahan';

        return back()->with(
            'success',
            "Impor {$label} berhasil: {$counts['created']} data baru dan {$counts['updated']} data diperbarui."
        );
    }
}
