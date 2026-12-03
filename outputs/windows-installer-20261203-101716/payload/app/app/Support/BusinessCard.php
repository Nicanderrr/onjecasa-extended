<?php

namespace App\Support;

use App\Models\ContactSetting;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BusinessCard
{
    public const COLORS = [
        'primary_color' => '#173b32', 'background_color' => '#faf7ef',
        'text_color' => '#173b32', 'back_text_color' => '#faf7ef', 'accent_color' => '#c49b57',
    ];

    public static function colors(array $card): array
    {
        return collect(self::COLORS)->map(fn ($default, $key) =>
            preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($card[$key] ?? '')) ? $card[$key] : $default)->all();
    }

    public static function logoDataUri(array $card): ?string
    {
        $path = $card['logo_path'] ?? null;
        if (! $path || ! preg_match('~^business-card-logos/[a-zA-Z0-9_-]+\.(png|jpg|jpeg|webp)$~', $path)) return null;
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) return null;
        $mime = $disk->mimeType($path);
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) return null;
        return 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
    }

    public static function details(): array
    {
        $contact = ContactSetting::first();
        $saved = json_decode(DB::table('pos_settings')->where('key', 'business_card')->value('value') ?? '{}', true) ?: [];
        return array_merge(self::COLORS, [
            'logo_path' => null,
            'business_name' => BrandAssets::systemName(), 'name' => '', 'job_title' => '',
            'phone' => $contact?->business_number ?? '', 'email' => $contact?->form_email ?? '',
            'address' => $contact?->office_address ?? '', 'website_url' => rtrim(config('app.url'), '/'),
            'tagline' => 'Let’s stay connected.', 'published' => false,
        ], $saved);
    }

    public static function url(array $card): string
    {
        return rtrim($card['website_url'], '/').'/business-card';
    }

    public static function qr(array $card, string $format = 'svg'): string
    {
        $renderer = $format === 'png' ? new GDLibRenderer(1200, 4)
            : new ImageRenderer(new RendererStyle(1200, 4), new SvgImageBackEnd());
        return (new Writer($renderer))->writeString(self::url($card), 'UTF-8', ErrorCorrectionLevel::M());
    }

    public static function artwork(array $card, string $side): string
    {
        $colors = self::colors($card);
        $logo = self::logoDataUri($card);
        $escape = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $text = function ($value, $x, $y, $size, $color = '#173b32', $weight = 400, $width = 750) use ($escape) {
            $length = mb_strlen((string) $value);
            $fit = $length * $size * .95 > $width
                ? ' textLength="'.min($width, $length * $size * .55).'" lengthAdjust="spacingAndGlyphs"' : '';
            return '<text x="'.$x.'" y="'.$y.'" font-family="Arial, sans-serif" font-size="'.$size.'" font-weight="'.$weight.'" fill="'.$color.'"'.$fit.'>'.$escape($value).'</text>';
        };
        $lines = function ($value, $width) {
            return explode("\n", wordwrap((string) $value, $width, "\n", true));
        };
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="91mm" height="61mm" viewBox="0 0 910 610"><title>'.$escape($card['business_name'].' — '.$side).'</title>';
        if ($side === 'front') {
            $svg .= '<rect width="910" height="610" fill="#faf7ef"/><rect width="24" height="610" fill="#173b32"/><path d="M690 0H910V195Z" fill="#e6d7b5" opacity=".3"/><path d="M785 0H910V110Z" fill="#c49b57"/>';
            if ($logo) $svg .= '<image href="'.$logo.'" x="80" y="65" width="100" height="100" preserveAspectRatio="xMidYMid meet"/>';
            foreach (array_slice($lines($card['business_name'], $logo ? 30 : 38), 0, 2) as $i => $line) $svg .= $text($line, $logo ? 205 : 80, 112 + $i * 30, 27, '#173b32', 700, $logo ? 600 : 750);
            $svg .= '<path d="M80 185H160" stroke="#bd965a" stroke-width="5"/>';
            foreach (array_slice($lines($card['name'], 32), 0, 2) as $i => $line) $svg .= $text($line, 80, 248 + $i * 44, 40, '#173b32', 700);
            $svg .= $text($card['job_title'], 80, 330, 24, '#6b705e');
            $svg .= $text($card['phone'], 80, 395, 25);
            $svg .= $text($card['email'], 80, 435, 24);
            foreach (array_slice($lines($card['address'], 62), 0, 2) as $i => $line) $svg .= $text($line, 80, 475 + $i * 30, 22);
            $host = preg_replace('~^https?://~', '', rtrim($card['website_url'], '/'));
            $svg .= $text($host, 80, 550, 22, '#6b705e');
        } else {
            $svg .= '<rect width="910" height="610" fill="#173b32"/><circle cx="50" cy="610" r="280" fill="none" stroke="#254c40" stroke-opacity=".16" stroke-width="45"/><path d="M80 108H150" stroke="#c9aa72" stroke-width="5"/>';
            if ($logo) $svg .= '<image href="'.$logo.'" x="340" y="65" width="100" height="100" preserveAspectRatio="xMidYMid meet"/>';
            foreach (array_slice($lines($card['business_name'], 22), 0, 3) as $i => $line) $svg .= $text($line, 80, 190 + $i * 42, 34, '#faf7ef', 700, 440);
            foreach (array_slice($lines($card['tagline'], 28), 0, 3) as $i => $line) $svg .= $text($line, 80, 360 + $i * 32, 24, '#dcc9a3', 400, 440);
            $qr = base64_encode(self::qr($card));
            $svg .= '<rect x="550" y="135" width="290" height="290" rx="12" fill="white"/><image href="data:image/svg+xml;base64,'.$qr.'" x="570" y="155" width="250" height="250"/>';
            $svg .= $text('SCAN TO CONNECT', 568, 465, 20, '#dcc9a3', 700);
            $svg .= $text('Contact • Website • Save details', 80, 540, 21, '#dcc9a3');
        }
        // Apply colors only to SVG paint attributes; keep embedded logos and the QR untouched.
        $palette = [
            '#173b32' => $side === 'front' ? $colors['text_color'] : $colors['primary_color'],
            '#faf7ef' => $side === 'front' ? $colors['background_color'] : $colors['back_text_color'],
            '#6b705e' => $colors['text_color'], '#dcc9a3' => $colors['back_text_color'],
            '#c49b57' => $colors['accent_color'], '#bd965a' => $colors['accent_color'],
            '#c9aa72' => $colors['accent_color'], '#e6d7b5' => $colors['accent_color'],
            '#254c40' => $colors['accent_color'],
        ];
        return preg_replace_callback('/(fill|stroke)="(#[0-9a-f]{6})"/',
            fn ($match) => $match[1].'="'.($palette[$match[2]] ?? $match[2]).'"', $svg.'</svg>');
    }
}
