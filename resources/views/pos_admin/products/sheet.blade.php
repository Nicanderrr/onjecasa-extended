@extends('layouts.pos-admin')
@section('title', 'Bulk Edit Products - ONJECASA POS')
@section('page-eyebrow', 'Inventory')
@section('page-title', 'Bulk Edit Products')
@section('page-description', 'Edit product details, prices and quantities in one sheet.')
@section('page-actions')
<a class="btn btn-outline-primary btn-sm" href="{{ route('pos.admin.products.index') }}">Back to Products</a>
@endsection
@section('content')
@if(!$branchId)
<div class="alert alert-info">Select a branch above to edit its products.</div>
@else
<style>
 .product-sheet {max-height:65vh; overflow:auto; border:1px solid #dce3e9;}
 .product-sheet table {border-collapse:separate; border-spacing:0; width:100%;}
 .product-sheet th {position:sticky; top:0; background:#edf3f7; z-index:2; padding:10px; white-space:nowrap;}
 .product-sheet td {padding:0; border-right:1px solid #dce3e9; border-bottom:1px solid #dce3e9;}
 .product-sheet input,.product-sheet textarea {display:block; width:100%; min-width:135px; border:0; border-radius:0; background:transparent; padding:10px; height:44px; color:#172b4d;}
 .product-sheet textarea,.product-sheet input[data-field="name"] {min-width:240px;}
 .product-sheet input:focus,.product-sheet textarea:focus {outline:2px solid #2563eb; outline-offset:-2px; background:#eff6ff;}
 .product-sheet .changed {background:#fff4cc;}
 .product-sheet [aria-invalid="true"] {box-shadow:inset 0 0 0 2px #dc3545;}
</style>
<div id="product-sheet" data-url="{{ route('pos.admin.products.sheet.update') }}" data-branch="{{ $branchId }}" data-token="{{ csrf_token() }}">
 <div class="card p-3 mb-3">
  <form method="GET" class="d-flex gap-2 mb-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search name or SKU" aria-label="Search products"><button class="btn btn-outline-primary">Search</button></form>
  <div class="d-flex gap-2 align-items-center flex-wrap"><button type="button" id="sheet-save" class="btn btn-primary" disabled>Save Changes</button><button type="button" id="sheet-reset" class="btn btn-outline-secondary" disabled>Discard Changes</button><span id="sheet-count" role="status">No unsaved changes</span></div>
  <p class="text-muted mt-3 mb-0">Use Tab to move across cells and Enter to move down. Paste rows from Excel starting in any cell. Save before searching or changing pages. Quantity is the total on hand for this branch; catalog details and prices follow the existing branch sync rules.</p>
  <div id="sheet-message" role="alert" class="mt-2" style="white-space:pre-line">Loading the product editor...</div>
  <noscript><p class="text-danger">Enable JavaScript in your browser to use Bulk Edit.</p></noscript>
 </div>
 <div class="table-responsive product-sheet"><table aria-label="Editable product inventory">
  <thead><tr><th scope="col">#</th>@foreach(['code'=>'SKU / Barcode','name'=>'Product Name','description'=>'Description','cost_price'=>'Cost Price','price'=>'Selling Price','stock'=>'Quantity'] as $field=>$label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
  <tbody>@forelse($products as $product)
   <tr data-id="{{ $product->id }}" data-revision="{{ \App\Http\Controllers\Admin\ProductSheetController::revision($product) }}"><td class="px-2 text-muted">{{ $products->firstItem() + $loop->index }}</td>
   @foreach(['code','name','description','cost_price','price','stock'] as $field)
    <td>@if($field === 'description')<textarea data-field="{{ $field }}" aria-label="{{ $field }} for product {{ $product->id }}">{{ $product->$field }}</textarea>@else<input type="{{ in_array($field,['cost_price','price','stock']) ? 'number' : 'text' }}" data-field="{{ $field }}" value="{{ $product->$field }}" aria-label="{{ $field }} for product {{ $product->id }}" @if(in_array($field,['cost_price','price','stock'])) min="0" step="{{ $field === 'stock' ? '1' : '0.01' }}" @endif required>@endif</td>
   @endforeach</tr>
  @empty<tr><td colspan="7" class="p-4 text-center">No matching products.</td></tr>@endforelse</tbody>
 </table></div>
 <div class="mt-3">{{ $products->total() }} products · Up to 100 per page {{ $products->links('pagination::bootstrap-5') }}</div>
</div>
@endif
@endsection
@push('scripts')
<script>
  window.setTimeout(function () {
    var sheet = document.getElementById('product-sheet');
    if (sheet && sheet.dataset.ready !== 'true') {
      document.getElementById('sheet-message').textContent = 'The product editor could not load. Refresh the page. If this continues, contact your administrator.';
    }
  }, 10000);
</script>
<script src="{{ asset('js/product-sheet.js') }}?v={{ is_file(public_path('js/product-sheet.js')) ? filemtime(public_path('js/product-sheet.js')) : 'missing' }}" defer onerror="var message = document.getElementById('sheet-message'); if (message) message.textContent = 'The product editor could not load. Refresh the page. If this continues, contact your administrator.';"></script>
@endpush
