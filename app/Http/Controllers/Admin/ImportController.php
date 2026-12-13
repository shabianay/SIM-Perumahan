<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ResidentImporter;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportController extends Controller
{
    public function __construct(private ResidentImporter $importer) {}

    public function create()
    {
        return view('admin.units.import');
    }

    public function template()
    {
        $book = $this->importer->template();

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'templat-impor-warga.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120'], [], ['file' => 'berkas']);
        $result = $this->importer->import($request->file('file')->getRealPath());

        return redirect()->route('admin.units.import')->with('import_result', $result);
    }
}
