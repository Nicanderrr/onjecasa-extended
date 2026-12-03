@extends('layouts.pos-admin')
@section('title', 'Business Card')
@section('page-title', 'Business Card')
@section('page-eyebrow', 'Superadmin')
@section('page-description', 'Your printed introduction. Your digital connection.')
@section('content')
<style>
 .business-card-editor {display:grid;grid-template-columns:minmax(260px, 1fr) minmax(300px, 1.2fr);gap:24px;align-items:start}
 .business-card-preview {padding:24px;background:#eae8df;border-radius:14px;color:#173b32}
 .business-card-preview img {display:block;width:100%;height:auto;box-shadow:0 14px 35px #173b3226;margin-bottom:24px}
 .business-card-preview h2 {font-size:18px;margin-bottom:16px}
 @media(max-width:1000px){.business-card-editor{grid-template-columns:1fr}}
</style>
<div class="business-card-editor">
 <form action="{{ route('superadmin.business-card.update') }}" method="POST" enctype="multipart/form-data" class="card p-4">
  @csrf @method('PUT')
  <h2 class="h5">Card details</h2><p class="text-muted">Only the details entered here will appear on the public card.</p>
  @foreach(['business_name'=>'Business name','name'=>'Your name','job_title'=>'Job title','phone'=>'Public phone number','email'=>'Public email','address'=>'Business address','website_url'=>'Live website address','tagline'=>'Short tagline'] as $field=>$label)
   <div class="mb-3"><label class="form-label" for="card-{{ $field }}">{{ $label }}</label>
    <input id="card-{{ $field }}" name="{{ $field }}" class="form-control" type="{{ $field === 'email' ? 'email' : ($field === 'website_url' ? 'url' : 'text') }}" value="{{ old($field, $card[$field]) }}" @if(in_array($field,['business_name','name','phone','email','website_url'])) required @endif>
    @error($field)<small class="text-danger">{{ $message }}</small>@enderror
   </div>
  @endforeach
  <h2 class="h5 mt-3">Colors & logo</h2>
  <div class="row g-3 mb-3">
   @foreach(['primary_color'=>'Back / header background', 'background_color'=>'Front background', 'text_color'=>'Front text', 'back_text_color'=>'Back / header text', 'accent_color'=>'Accent'] as $field=>$label)
    <div class="col-6"><label for="card-{{ $field }}" class="form-label">{{ $label }}</label><input type="color" id="card-{{ $field }}" name="{{ $field }}" value="{{ old($field, $card[$field]) }}" class="form-control form-control-color" style="width:100%">@error($field)<small class="text-danger">{{ $message }}</small>@enderror</div>
   @endforeach
  </div>
  <p class="text-muted small">Choose contrasting text and backgrounds for readability. QR codes stay black on white for reliable scanning. Save to update the preview and downloads.</p>
  <div class="mb-3">
   <label for="card-logo" class="form-label">Business logo</label>
   <input type="file" id="card-logo" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control">
   <small class="text-muted">PNG, JPG or WebP, up to 2 MB. A transparent PNG works best.</small>
   @error('logo')<div class="text-danger">{{ $message }}</div>@enderror
   @if($logo = \App\Support\BusinessCard::logoDataUri($card))
    <img src="{{ $logo }}" alt="Current business logo" style="display:block;max-width:140px;max-height:100px;object-fit:contain;margin:12px 0">
    <div class="form-check"><input type="checkbox" class="form-check-input" name="remove_logo" value="1" id="remove-logo"><label for="remove-logo" class="form-check-label">Remove current logo</label></div>
   @endif
  </div>
  <div class="form-check mb-3"><input type="hidden" name="published" value="0"><input class="form-check-input" id="card-published" name="published" type="checkbox" value="1" @checked(old('published', $card['published']))><label class="form-check-label" for="card-published">Enable the public digital card</label></div>
  <button class="btn btn-primary">Save Card Details</button>
 </form>
 <div>
  <div class="business-card-preview">
   <h2>Print preview · Front & back</h2>
   <img src="{{ route('superadmin.business-card.artwork', 'front') }}" alt="Front of your business card">
   <img src="{{ route('superadmin.business-card.artwork', 'back') }}" alt="Back of your business card with QR code">
   <p class="mb-0">Preview and downloads use your saved details.</p>
  </div>
  <div class="card p-4 mt-3">
   <h2 class="h5">Print & share</h2>
   <p>Finished size: <strong>85 × 55 mm</strong>. Artwork: <strong>91 × 61 mm</strong>, including 3 mm bleed on each edge. SVG files are scalable vector artwork for your printer.</p>
   <div class="d-flex flex-wrap gap-2 mb-3">
    @foreach(['front','back'] as $side)<a class="btn btn-outline-primary" href="{{ route('superadmin.business-card.artwork', ['side'=>$side, 'download'=>1]) }}">Download {{ ucfirst($side) }} SVG</a>@endforeach
    <a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ route('superadmin.business-card.print') }}">Print / Save as PDF</a>
   </div>
   <div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-primary" href="{{ route('superadmin.business-card.qr', 'svg') }}">Download QR SVG</a>
    <a class="btn btn-outline-primary" href="{{ route('superadmin.business-card.qr', 'png') }}">Download QR PNG</a>
   </div>
   <p>QR destination: <a href="{{ \App\Support\BusinessCard::url($card) }}" target="_blank" rel="noopener">{{ \App\Support\BusinessCard::url($card) }}</a></p>
   <p class="text-muted mb-0">Enter your live website address, enable the public card, and test the QR on your phone before printing. Keep that address unchanged after printing; you can update the contact details here anytime.</p>
   @unless($card['published'])<div class="alert alert-info mt-3 mb-0">The digital card is currently private. Enable it above when your details are ready.</div>@endunless
  </div>
 </div>
</div>
@endsection
