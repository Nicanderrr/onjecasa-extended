@php
  $brandLogoUrl = \App\Support\BrandAssets::logoUrl();
  $receiptDate = \Illuminate\Support\Carbon::parse($order->created_at);
  $paymentMethod = $payment->method ?? 'Paid';
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#8a124f">
  <title>Receipt {{ $order->code }} - ONJECASA</title>
  <style>
    :root { --ink:#1e293b; --muted:#64748b; --line:#e8edf3; --soft:#f8fafc; --pink:#8a124f; --pink-soft:#fff1f7; }
    * { box-sizing:border-box; }
    body { margin:0; background:#f4f6f8; color:var(--ink); font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
    .receipt-shell { width:min(100% - 2rem,760px); margin:2rem auto; }
    .receipt-card { overflow:hidden; background:#fff; border:1px solid #e1e7ee; border-radius:18px; box-shadow:0 20px 55px rgba(15,23,42,.1); }
    .receipt-hero { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1.5rem 1.6rem; color:#fff; background:linear-gradient(135deg,#8a124f,#c52a7a); }
    .brand { display:flex; align-items:center; gap:.8rem; min-width:0; }
    .brand img { width:48px; height:48px; border-radius:12px; object-fit:contain; background:#fff; padding:5px; }
    .brand strong,.brand span { display:block; }
    .brand strong { font-size:1.15rem; letter-spacing:.01em; }
    .brand span { margin-top:.2rem; color:rgba(255,255,255,.78); font-size:.76rem; }
    .paid-badge { flex:0 0 auto; padding:.4rem .7rem; border:1px solid rgba(255,255,255,.35); border-radius:999px; color:#fff; font-size:.72rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
    .receipt-body { padding:1.5rem 1.6rem; }
    .receipt-meta { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; margin-bottom:1.3rem; }
    .meta-box { padding:.85rem 1rem; border:1px solid var(--line); border-radius:10px; background:var(--soft); }
    .meta-label { display:block; color:var(--muted); font-size:.68rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
    .meta-value { display:block; margin-top:.25rem; font-size:.9rem; font-weight:750; overflow-wrap:anywhere; }
    .customer-strip { display:flex; justify-content:space-between; gap:1rem; margin-bottom:1.4rem; padding:1rem; border-left:3px solid var(--pink); background:var(--pink-soft); }
    .customer-strip strong,.customer-strip span { display:block; }
    .customer-strip span { margin-top:.2rem; color:var(--muted); font-size:.78rem; }
    .section-title { margin:0 0 .7rem; color:var(--muted); font-size:.78rem; letter-spacing:.08em; text-transform:uppercase; }
    .items { border-top:1px solid var(--line); }
    .item { display:grid; grid-template-columns:56px minmax(0,1fr) auto; align-items:center; gap:.85rem; padding:.9rem 0; border-bottom:1px solid var(--line); }
    .item-image { width:56px; height:56px; border:1px solid var(--line); border-radius:10px; object-fit:cover; background:var(--soft); }
    .item-name { margin:0; font-size:.92rem; font-weight:750; }
    .item-detail { margin-top:.25rem; color:var(--muted); font-size:.74rem; line-height:1.45; }
    .item-amount { text-align:right; white-space:nowrap; font-size:.88rem; font-weight:800; }
    .item-qty { color:var(--muted); font-size:.74rem; font-weight:600; }
    .summary { width:min(100%,330px); margin:1.25rem 0 0 auto; }
    .summary-row { display:flex; justify-content:space-between; gap:1rem; padding:.38rem 0; color:var(--muted); font-size:.86rem; }
    .summary-row strong { color:var(--ink); }
    .summary-total { display:flex; justify-content:space-between; gap:1rem; margin-top:.6rem; padding-top:.9rem; border-top:2px solid var(--ink); font-size:.95rem; font-weight:800; }
    .summary-total strong { color:var(--pink); font-size:1.45rem; }
    .receipt-footer { padding:1.15rem 1.6rem 1.4rem; border-top:1px solid var(--line); text-align:center; }
    .receipt-footer p { margin:0; color:var(--muted); font-size:.8rem; }
    .actions { display:flex; gap:.6rem; margin-top:1rem; }
    .action { flex:1; padding:.75rem 1rem; border:1px solid var(--pink); border-radius:8px; background:var(--pink); color:#fff; font:inherit; font-size:.82rem; font-weight:750; cursor:pointer; text-align:center; }
    .action.secondary { background:#fff; color:var(--pink); }
    @media (max-width:560px) {
      .receipt-shell { width:min(100% - 1rem,760px); margin:.5rem auto; }
      .receipt-hero,.receipt-body { padding:1.15rem; }
      .receipt-footer { padding:1rem 1.15rem 1.2rem; }
      .receipt-meta { grid-template-columns:1fr; }
      .item { grid-template-columns:46px minmax(0,1fr); gap:.7rem; }
      .item-image { width:46px; height:46px; }
      .item-amount { grid-column:2; text-align:left; }
      .summary { width:100%; }
      .paid-badge { align-self:flex-start; }
    }
    @media print { body { background:#fff; } .receipt-shell { width:100%; margin:0; } .receipt-card { border:0; border-radius:0; box-shadow:none; } .no-print { display:none!important; } }
  </style>
</head>
<body>
  <main class="receipt-shell">
    <article class="receipt-card">
      <header class="receipt-hero">
        <div class="brand">
          <img src="{{ $brandLogoUrl }}" alt="ONJECASA logo">
          <div><strong>{{ $branch->name ?? 'ONJECASA' }}</strong><span>Official customer receipt</span></div>
        </div>
        <span class="paid-badge">Paid</span>
      </header>

      <div class="receipt-body">
        <div class="receipt-meta">
          <div class="meta-box"><span class="meta-label">Receipt number</span><span class="meta-value">{{ $order->code }}</span></div>
          <div class="meta-box"><span class="meta-label">Date and time</span><span class="meta-value">{{ $receiptDate->format('d M Y, h:i A') }}</span></div>
        </div>

        @if($order->customer_name || $order->customer_phone)
          <div class="customer-strip">
            <div><strong>{{ $order->customer_name ?: 'Customer' }}</strong><span>{{ $order->customer_phone ?: 'Customer details on file' }}</span></div>
            <div><strong>{{ $paymentMethod }}</strong><span>Payment method</span></div>
          </div>
        @endif

        <h2 class="section-title">Items purchased</h2>
        <div class="items">
          @foreach($items as $item)
            @php
              $imageUrl = $item->product_image
                ? asset('assets/admin/img/products/' . ltrim($item->product_image, '/'))
                : asset('images/onjecasa-products.svg');
            @endphp
            <div class="item">
              <img class="item-image" src="{{ $imageUrl }}" alt="{{ $item->product_name }}" onerror="this.onerror=null;this.src='{{ asset('images/onjecasa-products.svg') }}';">
              <div>
                <p class="item-name">{{ $item->product_name }}</p>
                <div class="item-detail">{{ $item->qty }} × GHS {{ number_format((float) $item->price, 2) }}@if($item->extras) · {{ \App\Support\MealExtras::label($item->extras) }}@endif</div>
              </div>
              <div class="item-amount">GHS {{ number_format((float) $item->total, 2) }}<div class="item-qty">{{ $item->qty }} {{ $item->qty == 1 ? 'item' : 'items' }}</div></div>
            </div>
          @endforeach
        </div>

        <div class="summary">
          <div class="summary-row"><span>Payment</span><strong>{{ $paymentMethod }}</strong></div>
          <div class="summary-total"><span>Total paid</span><strong>GHS {{ number_format((float) $order->grand_total, 2) }}</strong></div>
        </div>
      </div>

      <footer class="receipt-footer">
        <p>Thank you for shopping with {{ $branch->name ?? 'ONJECASA' }}.</p>
        @if($branch?->phone || $branch?->address)
          <p>{{ $branch->phone ?: '' }}{{ $branch->phone && $branch->address ? ' · ' : '' }}{{ $branch->address ?: '' }}</p>
        @endif
        <div class="actions no-print">
          <button class="action" type="button" onclick="window.print()">Print receipt</button>
          <button class="action secondary" type="button" onclick="navigator.share ? navigator.share({title: document.title, url: window.location.href}) : navigator.clipboard.writeText(window.location.href)">Share receipt</button>
        </div>
      </footer>
    </article>
  </main>
</body>
</html>
