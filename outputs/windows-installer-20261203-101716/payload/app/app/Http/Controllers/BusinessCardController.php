<?php

namespace App\Http\Controllers;

use App\Support\AuditTrail;
use App\Support\BusinessCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessCardController extends Controller
{
    public function edit()
    {
        return view('superadmin.business-card', ['card' => BusinessCard::details()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:60'],
            'job_title' => ['nullable', 'string', 'max:50'], 'phone' => ['required', 'string', 'max:32', 'regex:/^[+0-9 ()\-.]+$/'],
            'email' => ['required', 'email', 'max:55'], 'address' => ['nullable', 'string', 'max:120'],
            'website_url' => ['required', 'url:http,https', 'max:65'], 'tagline' => ['nullable', 'string', 'max:75'],
            'published' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_logo' => ['nullable', 'boolean'],
            ...array_fill_keys(array_keys(BusinessCard::COLORS), ['sometimes', 'required', 'regex:/^#[0-9a-fA-F]{6}$/']),
        ]);
        $url = parse_url($data['website_url']);
        if (isset($url['query']) || isset($url['fragment']) || isset($url['user']) || isset($url['pass'])) {
            return back()->withInput()->withErrors(['website_url' => 'Enter the website base address without a query, fragment or credentials.']);
        }
        foreach ($data as $key => $value) if (is_string($value)) $data[$key] = trim(preg_replace('/[\r\n]+/', ' ', $value));
        $data['published'] = $request->boolean('published');
        $existing = BusinessCard::details();
        $data['logo_path'] = $request->boolean('remove_logo') ? null : $existing['logo_path'];
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('business-card-logos', 'local');
        }
        unset($data['logo'], $data['remove_logo']);
        $data = array_merge($existing, $data);
        DB::table('pos_settings')->updateOrInsert(['key' => 'business_card'], ['value' => json_encode($data), 'updated_at' => now()]);
        AuditTrail::record('business_card_updated', 'Updated public business card details');
        return back()->with('success', 'Business card saved.');
    }

    public function show()
    {
        $card = BusinessCard::details();
        abort_unless($card['published'], 404);
        return view('business-card.show', compact('card'));
    }

    public function qr(Request $request, string $format)
    {
        abort_unless(in_array($format, ['svg', 'png'], true), 404);
        $content = BusinessCard::qr(BusinessCard::details(), $format);
        return response($content)->header('Content-Type', $format === 'svg' ? 'image/svg+xml' : 'image/png')
            ->header('Content-Disposition', 'attachment; filename="business-card-qr.'.$format.'"')->header('Cache-Control', 'no-store');
    }

    public function artwork(Request $request, string $side)
    {
        abort_unless(in_array($side, ['front', 'back'], true), 404);
        return response(BusinessCard::artwork(BusinessCard::details(), $side))->header('Content-Type', 'image/svg+xml')
            ->header('Content-Disposition', ($request->boolean('download') ? 'attachment' : 'inline').'; filename="business-card-'.$side.'-91x61mm.svg"')
            ->header('Cache-Control', 'no-store');
    }

    public function print()
    {
        return view('business-card.print');
    }

    public function contact()
    {
        $card = BusinessCard::details();
        abort_unless($card['published'], 404);
        $escape = fn ($value) => str_replace(["\\", "\r", "\n", ';', ','], ["\\\\", '', '\\n', '\\;', '\\,'], (string) $value);
        $lines = ['BEGIN:VCARD', 'VERSION:3.0', 'FN:'.$escape($card['name']), 'ORG:'.$escape($card['business_name']),
            'TITLE:'.$escape($card['job_title']), 'TEL;TYPE=WORK,VOICE:'.$escape($card['phone']), 'EMAIL;TYPE=WORK:'.$escape($card['email']),
            'ADR;TYPE=WORK:;;'.$escape($card['address']).';;;;', 'URL:'.$escape($card['website_url']), 'END:VCARD'];
        return response(implode("\r\n", $lines)."\r\n")->header('Content-Type', 'text/vcard; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="business-contact.vcf"');
    }
}
