<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CategoryCrudController extends Controller
{
    public function index(): View { $rows = BranchContext::scope(DB::table('pos_categories'))->orderByDesc('id')->get(); return view('pos_admin.categories.index', compact('rows')); }
    public function create(): View { return view('pos_admin.categories.create'); }
    public function importForm(): View { return view('pos_admin.categories.import'); }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate(['file' => ['required', 'file', 'max:51200']]);
        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'txt', 'xls', 'xlsx'], true)) {
            return back()->with('error', 'Upload a CSV or Excel file.')->withInput();
        }

        $branchId = BranchContext::activeId();
        if (! $branchId) {
            return back()->with('error', 'Select a branch before importing categories.');
        }

        try {
            $rows = IOFactory::load($data['file']->getRealPath())->getActiveSheet()->toArray(null, true, true, true);
            $headers = $this->importHeaders(array_shift($rows) ?: []);
            if (array_diff(['code', 'name'], array_keys($headers))) {
                throw new \RuntimeException('The category file must include code and name columns.');
            }

            $created = 0;
            $updated = 0;
            $skipped = 0;
            $seenCodes = [];

            DB::transaction(function () use ($rows, $headers, $branchId, &$created, &$updated, &$skipped, &$seenCodes) {
                foreach ($rows as $row) {
                    $code = trim((string) ($row[$headers['code']] ?? ''));
                    $name = trim((string) ($row[$headers['name']] ?? ''));
                    if ($code === '' || $name === '' || isset($seenCodes[$code])) {
                        $skipped++;
                        continue;
                    }
                    $seenCodes[$code] = true;

                    $existing = DB::table('pos_categories')
                        ->where('branch_id', $branchId)
                        ->where('code', $code)
                        ->first();

                    if ($existing) {
                        DB::table('pos_categories')->where('id', $existing->id)->update(['name' => $name, 'updated_at' => now()]);
                        $updated++;
                    } else {
                        DB::table('pos_categories')->insert([
                            'branch_id' => $branchId,
                            'code' => $code,
                            'name' => $name,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $created++;
                    }
                }
            });
        } catch (\Throwable $exception) {
            report($exception);
            return back()->with('error', 'Category import failed: ' . $exception->getMessage());
        }

        $message = "Category import complete: {$created} created, {$updated} updated.";
        if ($skipped > 0) {
            $message .= " {$skipped} row(s) skipped because the code or name was blank, or the code was duplicated in the file.";
        }

        return redirect()->route('pos.admin.categories.index')->with('success', $message);
    }

    private function importHeaders(array $row): array
    {
        $headers = [];
        foreach ($row as $column => $value) {
            $key = Str::of((string) $value)->lower()->replace([' ', '-'], '_')->toString();
            $key = [
                'category_code' => 'code',
                'sku' => 'code',
                'category_name' => 'name',
                'category' => 'name',
            ][$key] ?? $key;
            if ($key !== '') {
                $headers[$key] = $column;
            }
        }

        return $headers;
    }

    public function store(Request $request): RedirectResponse {
        $d = $request->validate(['name'=>'required|string|max:255','code'=>'nullable|string|max:100']);
        $branchId = BranchContext::activeId();
        if (! $branchId) {
            return redirect()->back()->withInput()->with('error', 'Select a branch before creating a POS category.');
        }
        $categoryId = DB::table('pos_categories')->insertGetId(['branch_id'=>$branchId,'name'=>$d['name'],'code'=>$d['code'] ?: ('CAT-'.random_int(1000,9999)),'created_at'=>now(),'updated_at'=>now()]);
        AuditTrail::record('category_created', 'Created category '.$d['name'], ['auditable_type'=>'category','auditable_id'=>$categoryId,'properties'=>['category'=>$d]]);
        return redirect()->route('pos.admin.categories.index')->with('success','Category Added');
    }
    public function edit(int $id): View { $row = BranchContext::scope(DB::table('pos_categories'))->where('id',$id)->first(); abort_unless($row,404); return view('pos_admin.categories.edit', compact('row')); }
    public function update(Request $request, int $id): RedirectResponse {
        $d = $request->validate(['name'=>'required|string|max:255','code'=>'required|string|max:100']);
        $before = BranchContext::scope(DB::table('pos_categories'))->where('id',$id)->first();
        BranchContext::scope(DB::table('pos_categories'))->where('id',$id)->update(['name'=>$d['name'],'code'=>$d['code'],'updated_at'=>now()]);
        AuditTrail::record('category_updated', 'Updated category '.$d['name'], ['auditable_type'=>'category','auditable_id'=>$id,'properties'=>['before'=>$before ? (array) $before : null,'after'=>$d]]);
        return redirect()->route('pos.admin.categories.index')->with('success','Category Updated');
    }
    public function destroy(int $id): RedirectResponse { $before = BranchContext::scope(DB::table('pos_categories'))->where('id',$id)->first(); BranchContext::scope(DB::table('pos_categories'))->where('id',$id)->delete(); AuditTrail::record('category_deleted', 'Deleted category '.($before->name ?? '#'.$id), ['auditable_type'=>'category','auditable_id'=>$id,'properties'=>['category'=>$before ? (array) $before : null]]); return redirect()->route('pos.admin.categories.index')->with('success','Deleted'); }
}
