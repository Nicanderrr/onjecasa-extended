@extends('layouts.pos-admin')
@section('title', ucfirst($type) . ' - ONJECASA')
@section('page-title', $type === 'payroll' ? 'Payroll Records' : 'Company Expenditure')
@section('page-description', $type === 'payroll' ? 'Record employee payments and review payment history.' : 'Record purchases from companies and track spending by supplier.')
@section('content')
@php($isPayroll = $type === 'payroll')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card mb-3"><div class="card-body">
<h2 class="h5">{{ $isPayroll ? 'Record Employee Payment' : 'Record Company Purchase' }}</h2>
<p class="text-muted">{{ $isPayroll ? 'Record a payment already made. No money is transferred by this form.' : 'Enter the purchase value, including any tax and delivery costs.' }}</p>
<form method="POST" action="{{ route('pos.admin.' . $type . '.store') }}" class="row g-3">
@csrf
<input type="hidden" name="submission_token" value="{{ old('submission_token', (string) \Illuminate\Support\Str::uuid()) }}">
<div class="col-md-4"><label for="branch_id" class="form-label">Branch</label><select id="branch_id" name="branch_id" class="form-select" required>
<option value="">Select branch</option>@foreach($branches as $branch)@if(!$activeBranchId || $activeBranchId === $branch->id)<option value="{{ $branch->id }}" @selected(old('branch_id', $activeBranchId) == $branch->id)>{{ $branch->name }}</option>@endif
@endforeach</select></div>
<div class="col-md-4"><label for="payee" class="form-label">{{ $isPayroll ? 'Employee name' : 'Company / supplier' }}</label><input id="payee" name="payee" list="known-payees" class="form-control" value="{{ old('payee') }}" maxlength="255" required><datalist id="known-payees">@foreach($payees as $payee)<option value="{{ $payee }}">@endforeach</datalist></div>
<div class="col-md-4"><label for="recorded_on" class="form-label">{{ $isPayroll ? 'Payment date' : 'Purchase date' }}</label><input id="recorded_on" type="date" name="recorded_on" class="form-control" value="{{ old('recorded_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
@if($isPayroll)
<div class="col-md-4"><label for="employee_number" class="form-label">Employee number</label><input id="employee_number" name="employee_number" class="form-control" maxlength="100" value="{{ old('employee_number') }}" required></div>
@foreach(['period_start' => 'Pay period start', 'period_end' => 'Pay period end'] as $field => $label)<div class="col-md-4"><label for="{{ $field }}" class="form-label">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" type="date" class="form-control" value="{{ old($field) }}" required></div>@endforeach
@endif
<div class="col-md-4"><label for="amount" class="form-label">{{ $isPayroll ? 'Amount paid' : 'Purchase amount' }} (GHS)</label><input id="amount" name="amount" type="number" min="0.01" max="999999999999.99" step="0.01" class="form-control" value="{{ old('amount') }}" required></div>
<div class="col-md-4"><label for="payment_method" class="form-label">Payment method</label><select id="payment_method" name="payment_method" class="form-select" required>@foreach(['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'mobile_money' => 'Mobile money', 'cheque' => 'Cheque', 'credit' => 'On credit'] as $value => $label)@if(!$isPayroll || $value !== 'credit')<option value="{{ $value }}" @selected(old('payment_method') === $value)>{{ $label }}</option>@endif
@endforeach</select></div>
<div class="col-md-4"><label for="reference" class="form-label">Invoice / payment reference</label><input id="reference" name="reference" class="form-control" maxlength="255" value="{{ old('reference') }}"></div>
<div class="col-12"><label for="notes" class="form-label">Notes / purchase details</label><textarea id="notes" name="notes" class="form-control" maxlength="5000" rows="2">{{ old('notes') }}</textarea></div>
<div class="col-12"><button class="btn btn-primary">Save Record</button></div>
</form></div></div>
<div class="card mb-3"><div class="card-body">
<form method="GET" class="row g-2 align-items-end">
<div class="col-md-4"><label for="filter-payee" class="form-label">{{ $isPayroll ? 'Employee' : 'Company' }}</label><select id="filter-payee" name="payee" class="form-select"><option value="">All</option>@foreach($payees as $payee)<option @selected(request('payee') === $payee)>{{ $payee }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="from" class="form-label">From</label><input id="from" type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
<div class="col-md-3"><label for="to" class="form-label">To</label><input id="to" type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
<div class="col-md-2"><button class="btn btn-primary">Filter</button> <a href="{{ route('pos.admin.' . $type . '.index') }}">Reset</a></div>
</form><h2 class="h4 mt-4">Total: GHS {{ number_format($total, 2) }}</h2><p class="text-muted">Totals reflect the selected branch and filters.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>{{ $isPayroll ? 'Employee' : 'Company' }}</th>@if($isPayroll)<th>Employee number</th>@endif<th>Records</th><th>Total (GHS)</th></tr></thead><tbody>
@forelse($summary as $item)<tr><td>{{ $item->payee }}</td>@if($isPayroll)<td>{{ $item->employee_number }}</td>@endif<td>{{ $item->records }}</td><td>{{ number_format($item->total, 2) }}</td></tr>@empty<tr><td colspan="4">No records match these filters.</td></tr>@endforelse
</tbody></table></div></div></div>
<div class="card"><div class="card-body"><h2 class="h5">{{ $isPayroll ? 'Payment' : 'Purchase' }} History</h2><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Date</th><th>Branch</th><th>{{ $isPayroll ? 'Employee' : 'Company' }}</th>@if($isPayroll)<th>Pay period</th>@endif<th>Amount (GHS)</th><th>Method</th><th>Reference</th><th>Details</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $record->recorded_on }}</td><td>{{ $branches->firstWhere('id', $record->branch_id)?->name ?? $record->branch_id }}</td><td>{{ $record->payee }}@if($isPayroll)<br><small>{{ $record->employee_number }}</small>@endif</td>@if($isPayroll)<td>{{ $record->period_start }} – {{ $record->period_end }}</td>@endif<td>{{ number_format($record->amount, 2) }}</td><td>{{ ucwords(str_replace('_', ' ', $record->payment_method)) }}</td><td>{{ $record->reference }}</td><td style="min-width:180px;white-space:pre-wrap">{{ $record->notes }}</td></tr>@empty<tr><td colspan="8">No records yet.</td></tr>@endforelse
</tbody></table></div>{{ $records->links() }}</div></div>
@endsection
