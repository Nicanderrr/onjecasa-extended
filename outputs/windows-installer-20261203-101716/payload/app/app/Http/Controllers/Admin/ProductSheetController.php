<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditTrail;
use App\Support\BranchContext;
use App\Support\BranchProductSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductSheetController extends Controller
{
    public const FIELDS = ['code', 'name', 'description', 'cost_price', 'price', 'stock'];

    public static function revision(object $product): string
    {
        return hash('sha256', json_encode((array) $product));
    }

    public function index(Request $request)
    {
        $branchId = BranchContext::activeId();
        $products = DB::table('pos_products')->where('branch_id', $branchId)
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where(function ($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->string('q').'%')
                        ->orWhere('code', 'like', '%'.$request->string('q').'%');
                });
            })->orderBy('name')->orderBy('id')->paginate(100)->withQueryString();

        return view('pos_admin.products.sheet', compact('products', 'branchId'));
    }

    public function update(Request $request)
    {
        $branchId = BranchContext::activeId();
        abort_unless($branchId && (int) $request->input('branch_id') === $branchId, 409, 'The selected branch changed. Reload the sheet.');
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.id' => ['required', 'integer', 'distinct'],
            'rows.*.revision' => ['required', 'string'],
            'rows.*.code' => ['required', 'string', 'max:100'],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.description' => ['nullable', 'string', 'max:65535'],
            'rows.*.cost_price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'rows.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'rows.*.stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $saved = DB::transaction(function () use ($data, $branchId) {
            // Lock in a stable order and validate the whole batch before changing anything.
            $products = DB::table('pos_products')->where('branch_id', $branchId)
                ->whereIn('id', array_column($data['rows'], 'id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($data['rows'] as $index => $row) {
                $product = $products->get($row['id']);
                if (! $product || ! hash_equals(self::revision($product), $row['revision'])) {
                    throw ValidationException::withMessages(["rows.$index.revision" => 'Product #'.$row['id'].' changed or was removed. Reload the sheet before saving. No changes were saved.']);
                }
                if (DB::table('pos_products')->where('branch_id', $branchId)->where('code', $row['code'])->where('id', '<>', $row['id'])->exists()) {
                    throw ValidationException::withMessages(["rows.$index.code" => 'SKU '.$row['code'].' is already used. Choose a unique SKU.']);
                }
                foreach (array_slice($data['rows'], 0, $index) as $earlier) {
                    if (mb_strtolower($earlier['code']) === mb_strtolower($row['code'])) {
                        throw ValidationException::withMessages(["rows.$index.code" => 'Duplicate SKU in this batch: '.$row['code']]);
                    }
                }
            }
            $saved = [];
            foreach ($data['rows'] as $row) {
                $before = $products->get($row['id']);
                $values = array_intersect_key($row, array_flip(self::FIELDS));
                $values['description'] = $values['description'] ?? '';
                DB::table('pos_products')->where('id', $row['id'])->update($values + ['updated_at' => now()]);
                $product = DB::table('pos_products')->where('id', $row['id'])->first();
                BranchProductSync::syncProductToBranches($product, (string) $before->code, false);
                AuditTrail::record('product_updated', 'Bulk edited product '.$product->name, [
                    'auditable_type' => 'product', 'auditable_id' => $product->id,
                    'properties' => ['before' => (array) $before, 'after' => $values],
                ]);
                $saved[] = ['id' => $product->id, 'revision' => self::revision($product)] + $values;
            }
            return $saved;
        });

        return response()->json(['rows' => $saved, 'message' => count($saved).' product(s) saved.']);
    }
}
