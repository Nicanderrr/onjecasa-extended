<?php

namespace App\Support;

use App\Models\ProductPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class ProductArchive
{
    private const MAX_IMAGE = 10 * 1024 * 1024;
    public static function maxExpandedBytes(): int
    {
        return max(1, (int) config('product_archive.max_expanded_mb', 2048)) * 1024 * 1024;
    }

    public static function maxUploadKilobytes(): int
    {
        return max(1, (int) config('product_archive.max_upload_mb', 2048)) * 1024;
    }

    public static function exportCsv(int $branch): string
    {
        $path = tempnam(storage_path('app'), 'products-');
        $handle = fopen($path, 'wb');
        if ($handle === false) { throw new RuntimeException('Could not create the product CSV.'); }
        try {
            // UTF-8 BOM helps Excel open product names and descriptions correctly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['SKU / Code', 'Name', 'Description', 'Category Code', 'Category Name', 'Cost Price', 'Price', 'Stock']);
            DB::table('pos_products as products')
                ->leftJoin('pos_categories as categories', function ($join) use ($branch) {
                    $join->on('categories.id', '=', 'products.category_id')->where('categories.branch_id', '=', $branch);
                })
                ->where('products.branch_id', $branch)
                ->orderBy('products.id')
                ->select(['products.code', 'products.name', 'products.description', 'categories.code as category_code', 'categories.name as category_name', 'products.cost_price', 'products.price', 'products.stock'])
                ->cursor()
                ->each(function ($product) use ($handle) {
                    fputcsv($handle, [
                        $product->code, $product->name, $product->description, $product->category_code, $product->category_name,
                        $product->cost_price ?? 0, $product->price, $product->stock,
                    ]);
                });
            fclose($handle);
            return $path;
        } catch (\Throwable $e) {
            fclose($handle);
            @unlink($path);
            throw $e;
        }
    }

    public static function export(int $branch): string
    {
        $path = tempnam(storage_path('app'), 'catalog-');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) { throw new RuntimeException('Could not create the product backup.'); }
        $total = 0;
        $warnings = [];
        $seen = [];
        $resolved = [];
        $add = function (?string $relative, bool $pos = false) use ($zip, &$total, &$warnings, &$seen, &$resolved): ?string {
            if (!$relative) { return null; }
            $file = self::resolveImage($relative, $pos);
            if (!$file) { $warnings[] = 'Image unavailable: '.$relative; return null; }
            if (isset($resolved[$file])) { return $resolved[$file]; }
            if (filesize($file) > self::MAX_IMAGE) { throw new RuntimeException('A product image exceeds 10 MB. Resize it before exporting.'); }
            $bytes = file_get_contents($file);
            $extension = self::imageExtension($bytes);
            $name = 'images/'.hash('sha256', $bytes).'.'.$extension;
            if (!isset($seen[$name])) {
                $total += strlen($bytes);
                if ($total > self::maxExpandedBytes()) { throw new RuntimeException('The catalog exceeds the configured backup size limit. Increase PRODUCT_ARCHIVE_MAX_EXPANDED_MB.'); }
                // ZipArchive reads the file when closing, without retaining all image bytes in PHP.
                if (!$zip->addFile($file, $name)) { throw new RuntimeException('Could not add a product image to the backup.'); }
                $seen[$name] = true;
            }
            return $resolved[$file] = $name;
        };
        try {
            $products = [];
            foreach (DB::table('pos_products')->where('branch_id', $branch)->orderBy('id')->get() as $product) {
                $web = $product->website_product_id ? ProductPage::find($product->website_product_id) : null;
                $row = [
                    'code' => $product->code, 'name' => $product->name, 'description' => $product->description,
                    'price' => $product->price, 'cost_price' => $product->cost_price ?? 0, 'stock' => $product->stock,
                    'image' => $add($product->image, true), 'category' => null, 'website' => null,
                ];
                if ($product->category_id) {
                    $category = DB::table('pos_categories')->where('branch_id', $branch)->where('id', $product->category_id)->first(['code', 'name']);
                    if ($category) { $row['category'] = ['code' => $category->code, 'name' => $category->name]; }
                }
                if ($web) {
                    $row['website'] = [
                        'category' => $web->description, 'contents' => $web->contents,
                        'sizes' => $web->sizes ?? [], 'colors' => $web->colors ?? [], 'features' => $web->features ?? [],
                        'picture' => $add($web->picture), 'gallery' => [],
                    ];
                    foreach ($web->images as $image) {
                        if (($image->media_type ?? 'image') !== 'image') { $warnings[] = 'Video not included: '.$image->path; continue; }
                        $imagePath = $add($image->path);
                        if ($imagePath) { $row['website']['gallery'][] = ['image' => $imagePath, 'is_thumbnail' => (bool) $image->is_thumbnail]; }
                    }
                }
                $products[] = $row;
            }
            $manifest = ['format' => 'onjecasa-product-catalog', 'version' => 1, 'products' => $products,
                'categories' => DB::table('pos_categories')->where('branch_id', $branch)->get(['code', 'name'])->map(fn ($c) => (array) $c)->all(),
                'warnings' => array_values(array_unique($warnings))];
            $json = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            $readme = "ONJECASA product-only backup. Import through Products > Import Products > Product backup.\nNo sales, customers or credentials are included.\n".implode("\n", $warnings);
            if (strlen($json) > 20 * 1024 * 1024 || strlen($readme) > 20 * 1024 * 1024 || count($seen) + 2 > 20000
                || $total + strlen($json) + strlen($readme) > self::maxExpandedBytes()) {
                throw new RuntimeException('The catalog exceeds the configured backup size or record limit.');
            }
            $zip->addFromString('catalog.json', $json);
            $zip->addFromString('README.txt', $readme);
            if (!$zip->close()) { throw new RuntimeException('Could not finish the product backup.'); }
            return $path;
        } catch (\Throwable $e) { $zip->close(); @unlink($path); throw $e; }
    }

    public static function import(string $path, int $branch, bool $replaceStock = false): int
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) { throw new RuntimeException('This is not a readable ZIP backup.'); }
        $written = [];
        try {
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $total += $stat['size'];
                if ($total > self::maxExpandedBytes() || $zip->numFiles > 20000 || $stat['size'] > 20 * 1024 * 1024) {
                    throw new RuntimeException('This backup exceeds the import size limit.');
                }
                if (!preg_match('~^(catalog\.json|README\.txt|images/[a-f0-9]{64}\.(png|jpg|gif|webp|svg))$~D', $stat['name'])) {
                    throw new RuntimeException('The backup contains an unexpected or unsafe file.');
                }
            }
            $raw = $zip->getFromName('catalog.json');
            $data = json_decode($raw ?: '', true);
            if (!is_array($data) || ($data['format'] ?? '') !== 'onjecasa-product-catalog' || ($data['version'] ?? null) !== 1) {
                throw new RuntimeException('Choose a product backup exported by ONJECASA.');
            }
            $validator = Validator::make($data, [
                'products' => 'present|array|max:10000', 'products.*.code' => 'required|string|max:255|distinct:strict',
                'products.*.name' => 'required|string|max:255', 'products.*.description' => 'nullable|string|max:60000',
                'products.*.price' => 'required|numeric|min:0|max:99999999.99', 'products.*.cost_price' => 'required|numeric|min:0|max:99999999.99',
                'products.*.stock' => 'required|integer|min:0|max:2147483647', 'products.*.image' => 'nullable|string',
                'products.*.category' => 'nullable|array', 'products.*.category.code' => 'required_with:products.*.category|string|max:255',
                'products.*.category.name' => 'required_with:products.*.category|string|max:255',
                'products.*.website' => 'nullable|array', 'products.*.website.category' => 'nullable|string|max:255',
                'products.*.website.contents' => 'nullable|string|max:60000',
                'products.*.website.sizes' => 'present_with:products.*.website|array|max:100',
                'products.*.website.colors' => 'present_with:products.*.website|array|max:100',
                'products.*.website.features' => 'present_with:products.*.website|array|max:100',
                'products.*.website.sizes.*' => 'string|max:500', 'products.*.website.colors.*' => 'string|max:500', 'products.*.website.features.*' => 'string|max:500',
                'products.*.website.picture' => 'nullable|string', 'products.*.website.gallery' => 'sometimes|array|max:50',
                'products.*.website.gallery.*.image' => 'required|string', 'products.*.website.gallery.*.is_thumbnail' => 'required|boolean',
                'categories' => 'present|array|max:1000', 'categories.*.code' => 'required|string|max:255|distinct:strict', 'categories.*.name' => 'required|string|max:255',
            ]);
            if ($validator->fails()) { throw new RuntimeException('Invalid catalog: '.$validator->errors()->first()); }
            $images = [];
            $checkImage = function (?string $name) use ($zip, &$images) {
                if (!$name || isset($images[$name])) { return; }
                if (!preg_match('~^images/[a-f0-9]{64}\.(png|jpg|gif|webp|svg)$~D', $name)) { throw new RuntimeException('Invalid product image path.'); }
                $stat = $zip->statName($name);
                if (!$stat || $stat['size'] > self::MAX_IMAGE) { throw new RuntimeException('A product image is missing or too large.'); }
                $bytes = $zip->getFromName($name);
                $ext = self::imageExtension($bytes);
                if ($ext !== pathinfo($name, PATHINFO_EXTENSION)) { throw new RuntimeException('A product image has an invalid extension.'); }
                $images[$name] = true;
            };
            foreach ($data['products'] as $row) {
                $checkImage($row['image'] ?? null);
                $checkImage($row['website']['picture'] ?? null);
                foreach ($row['website']['gallery'] ?? [] as $image) { $checkImage($image['image']); }
            }
            $save = function (?string $name, bool $pos = false) use (&$written, $zip): ?string {
                if (!$name) { return null; }
                $filename = Str::uuid().'.'.pathinfo($name, PATHINFO_EXTENSION);
                $relative = $pos ? 'assets/admin/img/products/'.$filename : 'uploads/catalog/'.$filename;
                $target = $pos ? public_path($relative) : storage_path('app/public/'.$relative);
                if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true) && !is_dir(dirname($target))) { throw new RuntimeException('Cannot create the product image folder.'); }
                $written[] = $target;
                $stream = $zip->getStream($name);
                if (!$stream) { throw new RuntimeException('Cannot read a product image.'); }
                try {
                    if (file_put_contents($target, $stream) !== $zip->statName($name)['size']) { throw new RuntimeException('Cannot save a product image.'); }
                } finally { fclose($stream); }
                return $pos ? $filename : $relative;
            };
            DB::transaction(function () use ($data, $branch, $replaceStock, $save) {
                foreach ($data['categories'] as $category) {
                    $existing = DB::table('pos_categories')->where('code', $category['code'])->first();
                    if ($existing && (int) $existing->branch_id !== $branch) {
                        $matched = DB::table('pos_categories')->where('branch_id', $branch)->where('name', $category['name'])->first();
                        $category['code'] = $matched->code ?? ('CAT-'.Str::uuid());
                        $existing = $matched;
                    }
                    DB::table('pos_categories')->updateOrInsert(['code' => $category['code']], ['name' => $category['name'], 'branch_id' => $branch, 'updated_at' => now(), 'created_at' => $existing->created_at ?? now()]);
                }
                foreach ($data['products'] as $row) {
                    $existing = DB::table('pos_products')->where('branch_id', $branch)->where('code', $row['code'])->lockForUpdate()->first();
                    $payload = collect($row)->only(['code', 'name', 'description', 'price', 'cost_price'])->all();
                    $payload['branch_id'] = $branch;
                    if (!empty($row['category'])) {
                        $category = DB::table('pos_categories')->where('branch_id', $branch)->where(function ($query) use ($row) {
                            $query->where('code', $row['category']['code'])->orWhere('name', $row['category']['name']);
                        })->first();
                        $payload['category_id'] = $category?->id;
                    } else {
                        $payload['category_id'] = null;
                    }
                    $payload['stock'] = $existing && !$replaceStock ? $existing->stock : $row['stock'];
                    $payload['updated_at'] = now();
                    if (!empty($row['image'])) { $payload['image'] = $save($row['image'], true); }
                    if ($existing) { DB::table('pos_products')->where('id', $existing->id)->update($payload); $id = $existing->id; }
                    else { $id = DB::table('pos_products')->insertGetId($payload + ['created_at' => now()]); }
                    if (!empty($row['website'])) {
                        $content = $row['website'];
                        $webId = $existing->website_product_id ?? null;
                        $shared = $webId && DB::table('pos_products')->where('website_product_id', $webId)->where('id', '!=', $id)->exists();
                        $web = !$shared && $webId ? ProductPage::find($webId) : null;
                        $web ??= new ProductPage;
                        $web->fill(['name' => $row['name'], 'description' => $content['category'] ?? 'Products', 'contents' => $content['contents'] ?? '', 'price' => $row['price'], 'stock' => $payload['stock'], 'pos_product_id' => $id,
                            'sizes' => $content['sizes'] ?? [], 'colors' => $content['colors'] ?? [], 'features' => $content['features'] ?? []]);
                        if (!empty($content['picture'])) { $web->picture = $save($content['picture']); }
                        if (!$web->picture) { $web->picture = 'images/onjecasa-products.svg'; }
                        $web->save();
                        DB::table('pos_products')->where('id', $id)->update(['website_product_id' => $web->id]);
                        if (!empty($content['category'])) { DB::table('categories')->updateOrInsert(['name' => $content['category']], ['created_at' => now(), 'updated_at' => now()]); }
                        if (!empty($content['gallery'])) {
                            $web->images()->delete();
                            foreach ($content['gallery'] as $order => $image) { $web->images()->create(['path' => $save($image['image']), 'is_thumbnail' => $image['is_thumbnail'], 'sort_order' => $order]); }
                        }
                    }
                }
            });
            return count($data['products']);
        } catch (\Throwable $e) {
            foreach ($written as $file) { @unlink($file); }
            throw $e;
        } finally { $zip->close(); }
    }

    private static function resolveImage(string $path, bool $pos): ?string
    {
        if (preg_match('~^(https?:|data:)~i', $path)) { return null; }
        $path = ltrim(str_replace('\\', '/', $path), '/');
        $candidates = $pos ? [public_path('assets/admin/img/products/'.$path)] : [storage_path('app/public/'.preg_replace('~^storage/~', '', $path)), public_path($path)];
        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if (!$real || !is_file($real)) { continue; }
            foreach ([realpath(public_path()), realpath(storage_path('app/public'))] as $base) {
                if ($base && str_starts_with(str_replace('\\', '/', $real), str_replace('\\', '/', $base).'/')) { return $real; }
            }
        }
        return null;
    }

    private static function imageExtension(string $bytes): string
    {
        $info = @getimagesizefromstring($bytes);
        if ($info && $info[0] * $info[1] <= 40000000) {
            $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null;
            if ($ext) { return $ext; }
        }
        if (strlen($bytes) < 1024 * 1024 && !preg_match('/<!DOCTYPE|<!ENTITY|<\?(?!xml\s)/i', $bytes)) {
            $doc = new \DOMDocument;
            $previous = libxml_use_internal_errors(true);
            $loaded = $doc->loadXML($bytes, LIBXML_NONET);
            libxml_clear_errors(); libxml_use_internal_errors($previous);
            if ($loaded && $doc->documentElement->localName === 'svg') {
                $elements = ['svg','g','path','rect','circle','ellipse','line','polyline','polygon','text','tspan','defs','linearGradient','radialGradient','stop','clipPath','mask','title','desc','use'];
                $attrs = ['xmlns','xmlns:xlink','viewBox','width','height','x','y','x1','y1','x2','y2','cx','cy','r','rx','ry','d','points','fill','fill-opacity','fill-rule','stroke','stroke-width','stroke-linecap','stroke-linejoin','stroke-opacity','stroke-dasharray','opacity','transform','id','clip-path','mask','offset','stop-color','stop-opacity','gradientUnits','gradientTransform','font-family','font-size','font-weight','text-anchor','dominant-baseline','dx','dy','href','xlink:href','preserveAspectRatio'];
                foreach ($doc->getElementsByTagName('*') as $node) {
                    if (!in_array($node->localName, $elements, true) || ($node->namespaceURI && $node->namespaceURI !== 'http://www.w3.org/2000/svg')) { throw new RuntimeException('A product SVG contains unsupported content. Use PNG or JPG instead.'); }
                    foreach ($node->attributes as $attr) {
                        if (!in_array($attr->nodeName, $attrs, true) || (in_array($attr->localName, ['href']) && !str_starts_with($attr->value, '#'))
                            || (!str_starts_with($attr->nodeName, 'xmlns') && preg_match('~javascript:|data:|https?:|url\((?!#[A-Za-z0-9_-]+\))~i', $attr->value))) {
                            throw new RuntimeException('A product SVG contains unsupported content. Use PNG or JPG instead.');
                        }
                    }
                }
                return 'svg';
            }
        }
        throw new RuntimeException('A product image is invalid or unsupported. Use PNG, JPG, GIF, WEBP or a simple SVG.');
    }
}
