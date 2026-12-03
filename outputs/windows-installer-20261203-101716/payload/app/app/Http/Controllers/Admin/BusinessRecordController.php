<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditTrail;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusinessRecordController extends Controller
{
    private function type(Request $request): string
    {
        return $request->routeIs('pos.admin.payroll.*') ? 'payroll' : 'expenditure';
    }

    public function index(Request $request)
    {
        $type = $this->type($request);
        abort_unless(BranchContext::activeId() || BranchContext::canUseOverall($request->user()), 403);
        $filters = $request->validate([
            'payee' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $query = BranchContext::scope(DB::table('business_records')->where('type', $type));
        $query->when($filters['payee'] ?? null, fn ($q, $value) => $q->where('payee', $value))
            ->when($filters['from'] ?? null, fn ($q, $value) => $q->where('recorded_on', '>=', $value))
            ->when($filters['to'] ?? null, fn ($q, $value) => $q->where('recorded_on', '<=', $value));
        $total = (clone $query)->sum('amount');
        $summary = (clone $query)->select('payee', 'employee_number')->selectRaw('SUM(amount) as total, COUNT(*) as records')->groupBy('payee', 'employee_number')->orderByDesc('total')->get();
        $records = $query->orderByDesc('recorded_on')->orderByDesc('id')->paginate(25)->withQueryString();
        $payees = BranchContext::scope(DB::table('business_records')->where('type', $type))->distinct()->orderBy('payee')->pluck('payee');
        $branches = BranchContext::availableBranches($request->user());
        $activeBranchId = BranchContext::activeId();
        return view('pos_admin.business_records.index', compact('type', 'records', 'summary', 'total', 'payees', 'branches', 'activeBranchId'));
    }

    public function store(Request $request)
    {
        $type = $this->type($request);
        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'payee' => ['required', 'string', 'max:255'],
            'employee_number' => [$type === 'payroll' ? 'required' : 'nullable', 'string', 'max:100'],
            'recorded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'period_start' => [$type === 'payroll' ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'period_end' => [$type === 'payroll' ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'mobile_money', 'cheque', 'credit'])],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'submission_token' => ['required', 'uuid'],
        ]);
        abort_unless(BranchContext::canAccess($request->user(), $data['branch_id']), 403);
        abort_if(BranchContext::activeId() && BranchContext::activeId() !== (int) $data['branch_id'], 403);
        if ($type === 'payroll' && $data['payment_method'] === 'credit') {
            return back()->withErrors(['payment_method' => 'Select how the employee was paid.'])->withInput();
        }
        $data['payee'] = trim($data['payee']);
        $data['type'] = $type;
        if ($type === 'expenditure') {
            $data['employee_number'] = $data['period_start'] = $data['period_end'] = null;
        }
        $data['created_by'] = $request->user()->id;
        $data['created_at'] = $data['updated_at'] = now();
        // A repeated form submission must not record the same payment twice.
        try {
            $inserted = DB::table('business_records')->insert($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            if (! DB::table('business_records')->where('submission_token', $data['submission_token'])->exists()) {
                throw $exception;
            }
            $inserted = false;
        }
        if ($inserted) {
            AuditTrail::record($type . '_recorded', 'Recorded ' . $type . ' for ' . $data['payee'], [
                'auditable_type' => 'business_record',
                'properties' => ['branch_id' => $data['branch_id'], 'amount' => $data['amount'], 'reference' => $data['reference'] ?? null],
            ]);
        }
        return redirect()->route('pos.admin.' . $type . '.index')->with('success', $inserted ? 'Record saved.' : 'This submission has already been recorded.');
    }
}
