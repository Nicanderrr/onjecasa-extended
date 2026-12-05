<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use App\Support\ProductArchive;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductArchiveController extends Controller
{
    public function export()
    {
        $branch = BranchContext::activeId();
        if (!$branch) { return back()->with('error', 'Select one branch before exporting its product catalog.'); }
        try {
            $path = ProductArchive::export($branch);
            return response()->download($path, 'onjecasa-products-'.date('Y-m-d-His').'.zip')->deleteFileAfterSend(true);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function exportCsv()
    {
        $branch = BranchContext::activeId();
        if (!$branch) { return back()->with('error', 'Select one branch before exporting its products.'); }
        try {
            $path = ProductArchive::exportCsv($branch);
            return response()->download($path, 'onjecasa-products-'.date('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])->deleteFileAfterSend(true);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function import(Request $request)
    {
        $request->validate(['archive' => 'required|file|mimes:zip|max:'.ProductArchive::maxUploadKilobytes(), 'replace_stock' => 'nullable|boolean']);
        $branch = BranchContext::activeId();
        if (!$branch) { throw ValidationException::withMessages(['archive' => 'Select one branch before importing.']); }
        try {
            $count = ProductArchive::import($request->file('archive')->getRealPath(), $branch, $request->boolean('replace_stock'));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['archive' => $e->getMessage()]);
        }
        return redirect()->route('pos.admin.products.index')->with('success', "Imported {$count} products with their available images into the selected branch.");
    }
}
