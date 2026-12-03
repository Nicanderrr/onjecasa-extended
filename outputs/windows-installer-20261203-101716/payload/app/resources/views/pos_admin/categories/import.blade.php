@extends('layouts.pos-admin')

@section('title', 'Import Categories - ONJECASA POS')
@section('page-eyebrow', 'Catalog')
@section('page-title', 'Import Categories')
@section('page-description', 'Create or update branch categories from a CSV or Excel file.')
@section('page-actions')
  <a href="{{ route('pos.admin.categories.index') }}" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Categories
  </a>
@endsection

@section('content')
<div class="row g-3">
  <div class="col-12 col-xl-7">
    <div class="card shadow-sm h-100">
      <div class="card-header border-0">
        <h5 class="mb-1"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Category file</h5>
        <p class="text-muted mb-0">Use the columns <code>code</code> and <code>name</code>. Existing codes update their name; new codes create categories.</p>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('pos.admin.categories.import.store') }}" enctype="multipart/form-data">
          @csrf
          <div class="mb-3">
            <label class="form-label" for="category_file">CSV or Excel file</label>
            <input id="category_file" class="form-control" type="file" name="file" accept=".csv,.txt,.xls,.xlsx" required>
            <div class="form-text">Example: <code>code,name</code> followed by <code>GRO,Groceries</code>.</div>
          </div>
          <button class="btn btn-primary" type="submit"><i class="bi bi-upload me-1"></i>Import Categories</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="card shadow-sm h-100">
      <div class="card-header border-0">
        <h5 class="mb-1"><i class="bi bi-shield-check me-2"></i>Import rules</h5>
      </div>
      <div class="card-body text-muted">
        <ul class="mb-0">
          <li>Imports apply only to the selected branch.</li>
          <li>Matching uses the exact category code.</li>
          <li>Blank or duplicate codes are skipped.</li>
          <li>Product records are not changed.</li>
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection
