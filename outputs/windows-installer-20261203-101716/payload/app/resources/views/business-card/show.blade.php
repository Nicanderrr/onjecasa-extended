@php
 $colors = \App\Support\BusinessCard::colors($card);
 $phoneUrl = 'tel:'.preg_replace('/[^+0-9]/', '', $card['phone']);
 $mapUrl = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($card['address'] ?? '');
 $artwork = fn ($side) => str_replace(['width="91mm" height="61mm"', 'viewBox="0 0 910 610"'], ['width="100%" height="100%" aria-hidden="true" focusable="false"', 'viewBox="30 30 850 550"'], \App\Support\BusinessCard::artwork($card, $side));
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="{{ $colors['primary_color'] }}"><title>{{ $card['name'] }} &middot; {{ $card['business_name'] }}</title>
<style>
 :root{--primary:{{ $colors['primary_color'] }};--paper:{{ $colors['background_color'] }};--ink:{{ $colors['text_color'] }};--back-ink:{{ $colors['back_text_color'] }};--accent:{{ $colors['accent_color'] }}}
 *{box-sizing:border-box}body{margin:0;min-height:100svh;background:radial-gradient(ellipse at 50% 25%,#fff 0%,#eeeae2 65%);color:#26352f;font:16px/1.5 system-ui,sans-serif;padding:40px 20px}main{max-width:680px;margin:auto}header{text-align:center;margin-bottom:34px}.eyebrow{font-size:11px;letter-spacing:.22em;text-transform:uppercase;color:#64756d}h1{font-size:clamp(23px,5vw,34px);line-height:1.2;margin:12px 0 8px;overflow-wrap:anywhere}.role{margin:0;color:#64756d;font-size:14px}
 .scene{perspective:1400px;padding:12px 0 22px;touch-action:pan-y;user-select:none;-webkit-user-select:none}.float{animation:float 6s ease-in-out infinite}.tilt{transform-style:preserve-3d;transform:rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg));transition:transform .18s ease-out}.card{position:relative;aspect-ratio:85/55;transform-style:preserve-3d;transform:rotateY(0deg);transition:transform .65s cubic-bezier(.2,.7,.2,1)}.card.is-back{transform:rotateY(180deg)}.face{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden;border-radius:12px;background:var(--paper);box-shadow:0 24px 48px -14px #182e3940,0 2px 5px #182e3920;overflow:hidden;transform:translateZ(1px)}.face svg{display:block;pointer-events:none}.back{transform:rotateY(180deg) translateZ(1px);background:var(--primary)}
 .hotspot{position:absolute;display:block;border-radius:5px;color:transparent;text-decoration:none;cursor:pointer}.hotspot:hover{background:#ffffff20;box-shadow:inset 0 0 0 1px currentColor;color:var(--accent)}.hotspot:focus-visible{outline:3px solid var(--accent);outline-offset:-2px;background:#ffffff26}.brand{left:5.88%;top:6.36%;width:88.24%;height:20%}.person{left:5.88%;top:33%;width:88.24%;height:23%}.phone{left:5.88%;top:60.9%;width:88.24%;height:7.3%}.email{left:5.88%;top:68.2%;width:88.24%;height:7.3%}.address{left:5.88%;top:76.4%;width:88.24%;height:12.7%}.website{left:5.88%;top:90%;width:88.24%;height:7.3%}.back-brand{left:5.88%;top:6.36%;width:52%;height:46%}.qr{left:61.18%;top:19.1%;width:34.12%;height:64%}.back-contact{left:5.88%;top:88%;width:53%;height:9%}
 .scene:focus-within .float{animation-play-state:paused}
 @media(hover:hover){.scene:hover .float{animation-play-state:paused}}
 .scene.dragging .tilt{transition:none}.scene.dragging .float{animation-play-state:paused}.scene.dragging{cursor:grabbing}.controls{display:flex;align-items:center;justify-content:center;gap:14px;margin:8px 0}.flip{border:1px solid #ccd5cf;background:#ffffffbc;border-radius:30px;min-height:44px;padding:10px 20px;color:#26352f;cursor:pointer;font:inherit;font-size:14px}.side{font-size:12px;color:#64756d;min-width:75px}.hint{text-align:center;color:#64756d;font-size:12px;margin:12px 0 28px}.actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.actions a{min-height:48px;display:flex;align-items:center;justify-content:center;text-decoration:none;border:1px solid #d6dcd7;background:#ffffffa8;border-radius:12px;color:#26352f;font-size:14px;padding:12px}.actions .save{grid-column:1/-1;background:var(--primary);color:var(--back-ink);border-color:var(--primary);font-weight:600}.actions .map{grid-column:1/-1}.actions a:hover,.flip:hover{filter:brightness(.96)}a:focus-visible,button:focus-visible{outline:3px solid var(--accent);outline-offset:3px}.footer{text-align:center;font-size:12px;color:#64756d;margin:24px 0 0;overflow-wrap:anywhere}
 @keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
 @media(max-width:480px){body{padding:28px 16px}header{margin-bottom:24px}.face{border-radius:9px}.hint{font-size:11px}}
 @media(prefers-reduced-motion:reduce){.float{animation:none}.tilt{transform:none}.tilt,.card{transition:none}}
</style></head><body><main>
 <header><span class="eyebrow">A personal introduction</span><h1>{{ $card['name'] }}</h1><p class="role">{{ $card['job_title'] }} @if($card['job_title']) &middot; @endif {{ $card['business_name'] }}</p></header>
 <div class="scene" id="card-scene" aria-label="Interactive business card">
  <div class="float"><div class="tilt" id="card-tilt"><div class="card" id="business-card">
   <div class="face front" id="card-front" role="group" aria-label="Front of business card">
    {!! $artwork('front') !!}
    <a class="hotspot brand" href="{{ $card['website_url'] }}" target="_blank" rel="noopener" aria-label="Visit {{ $card['business_name'] }}" title="Visit website"></a>
    <a class="hotspot person" href="{{ route('business-card.contact') }}" aria-label="Save {{ $card['name'] }} to contacts" title="Save contact"></a>
    <a class="hotspot phone" href="{{ $phoneUrl }}" aria-label="Call {{ $card['phone'] }}" title="Call {{ $card['phone'] }}"></a>
    <a class="hotspot email" href="mailto:{{ $card['email'] }}" aria-label="Email {{ $card['email'] }}" title="Send email"></a>
    @if($card['address'])<a class="hotspot address" href="{{ $mapUrl }}" target="_blank" rel="noopener" aria-label="Find {{ $card['address'] }} on map" title="Open map"></a>@endif
    <a class="hotspot website" href="{{ $card['website_url'] }}" target="_blank" rel="noopener" aria-label="Open website" title="Visit website"></a>
   </div>
   <div class="face back" id="card-back" role="group" aria-label="Back of business card" aria-hidden="true" inert>
    {!! $artwork('back') !!}
    <a class="hotspot back-brand" href="{{ $card['website_url'] }}" target="_blank" rel="noopener" aria-label="Visit {{ $card['business_name'] }}" title="Visit website"></a>
    <a class="hotspot qr" href="{{ route('business-card.contact') }}" aria-label="Save contact from QR card" title="Tap to save contact"></a>
    <a class="hotspot back-contact" href="{{ route('business-card.contact') }}" aria-label="Save contact details" title="Save contact"></a>
   </div>
  </div></div></div>
 </div>
 <div class="controls" id="card-controls" hidden><button class="flip" id="flip-card" type="button" aria-controls="business-card" aria-label="Show back of business card">&#8635; Flip card</button><span class="side" id="card-side" aria-live="polite">Front &middot; 1 / 2</span></div>
 <p class="hint">Swipe sideways to flip &middot; Drag to tilt &middot; Tap the details to connect</p>
 <nav class="actions" aria-label="Contact actions">
  <a class="save" href="{{ route('business-card.contact') }}">Save to Contacts</a>
  <a href="{{ $phoneUrl }}">Call</a><a href="mailto:{{ $card['email'] }}">Email</a><a href="{{ $card['website_url'] }}" target="_blank" rel="noopener">Website &#8599;</a>
  @if($card['address'])<a class="map" href="{{ $mapUrl }}" target="_blank" rel="noopener">Find us on the map &#8599;</a>@endif
 </nav>
 <p class="footer">{{ $card['tagline'] }}</p>
</main>
<script>
(() => {
 const scene=document.getElementById('card-scene'), tilt=document.getElementById('card-tilt'), card=document.getElementById('business-card');
 const front=document.getElementById('card-front'), back=document.getElementById('card-back'), flip=document.getElementById('flip-card');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 let isBack=false, gesture=null, suppressClick=false;
 document.getElementById('card-controls').hidden=false;
 function setFace(next){
  isBack=next;card.classList.toggle('is-back',isBack);
  front.inert=isBack;back.inert=!isBack;
  front.setAttribute('aria-hidden',String(isBack));back.setAttribute('aria-hidden',String(!isBack));
  front.querySelectorAll('a').forEach(a=>a.tabIndex=isBack?-1:0);
  back.querySelectorAll('a').forEach(a=>a.tabIndex=isBack?0:-1);
  flip.setAttribute('aria-label',isBack?'Show front of business card':'Show back of business card');
  document.getElementById('card-side').textContent=isBack?'Back \u00b7 2 / 2':'Front \u00b7 1 / 2';
 }
 function resetTilt(){tilt.style.setProperty('--rx','0deg');tilt.style.setProperty('--ry','0deg')}
 function pose(x,y){if(reduced.matches)return;tilt.style.setProperty('--rx',Math.max(-12,Math.min(12,y))+'deg');tilt.style.setProperty('--ry',Math.max(-16,Math.min(16,x))+'deg')}
 setFace(false);
 flip.addEventListener('click',()=>{setFace(!isBack);resetTilt()});
 scene.addEventListener('pointerdown',e=>{
  if(!e.isPrimary||e.button!==0)return;
  suppressClick=false;gesture={id:e.pointerId,x:e.clientX,y:e.clientY,dx:0,dy:0,dragged:false};
 });
 scene.addEventListener('pointermove',e=>{
  if(gesture&&gesture.id===e.pointerId){
   gesture.dx=e.clientX-gesture.x;gesture.dy=e.clientY-gesture.y;
   if(Math.hypot(gesture.dx,gesture.dy)>10){gesture.dragged=true;scene.classList.add('dragging');if(!scene.hasPointerCapture(e.pointerId))scene.setPointerCapture(e.pointerId)}
   if(gesture.dragged)pose(gesture.dx/6,-gesture.dy/6);
  }else if(e.pointerType==='mouse'){
   const r=scene.getBoundingClientRect();pose(((e.clientX-r.left)/r.width-.5)*16,((e.clientY-r.top)/r.height-.5)*-12);
  }
 });
 function end(e,cancelled){
  if(!gesture||gesture.id!==e.pointerId)return;
  const g=gesture;gesture=null;
  suppressClick=g.dragged;
  if(!cancelled&&g.dragged&&Math.abs(g.dx)>45&&Math.abs(g.dx)>Math.abs(g.dy)*1.2)setFace(!isBack);
  if(scene.hasPointerCapture(e.pointerId))scene.releasePointerCapture(e.pointerId);
  scene.classList.remove('dragging');resetTilt();
  if(g.dragged){front.querySelectorAll('a').forEach(a=>{if(a===document.activeElement)flip.focus()});back.querySelectorAll('a').forEach(a=>{if(a===document.activeElement)flip.focus()})}
 }
 scene.addEventListener('pointerup',e=>end(e,false));scene.addEventListener('pointercancel',e=>end(e,true));
 scene.addEventListener('lostpointercapture',e=>{if(e.target===scene&&gesture)end(e,true)});
 scene.addEventListener('pointerleave',()=>{if(!gesture)resetTilt()});
 scene.addEventListener('click',e=>{if(suppressClick){e.preventDefault();e.stopPropagation();suppressClick=false}},true);
 document.addEventListener('keydown',e=>{if((scene.contains(document.activeElement)||document.activeElement===flip)&&['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();setFace(!isBack);flip.focus()}});
})();
</script></body></html>
