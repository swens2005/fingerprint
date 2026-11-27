<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImportRequest;
use App\Import\Importer;
use App\Import\UnreadableExport;
use App\Models\Import;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ImportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('imports/index', [
            'imports' => Import::query()
                ->with('account')
                ->latest('id')
                ->get()
                ->map(fn (Import $import): array => $this->present($import))
                ->all(),
        ]);
    }

    public function store(StoreImportRequest $request, Importer $importer): RedirectResponse
    {
        $file = $request->export();

        try {
            // Read from PHP's upload folder; the file itself is not kept.
            $result = $importer->import($file->getRealPath(), $file->getClientOriginalName());
        } catch (UnreadableExport $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => $result->alreadyImported || $result->import->new_count === 0 ? 'info' : 'success',
            'message' => $result->summary(),
        ]);

        return to_route('imports.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Import $import): array
    {
        return [
            'id' => $import->id,
            'fileName' => $import->file_name,
            'account' => $import->account->name.' '.$import->account->masked_number,
            'importedOn' => $import->created_at?->format('j M Y'),
            'period' => $import->first_date->format('j M Y').' to '.$import->last_date->format('j M Y'),
            'rows' => $import->row_count,
            'new' => $import->new_count,
            'duplicates' => $import->duplicate_count,
        ];
    }
}
