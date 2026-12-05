<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ProductPage;
use App\Models\User;
use App\Support\ProductArchive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class ProductArchiveTest extends TestCase
{
    use RefreshDatabase;
    private array $files = [];
    private string $originalPublic;
    private string $originalStorage;
    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalPublic = public_path();
        $this->originalStorage = storage_path();
        $this->sandbox = storage_path('framework/testing/catalog-'.uniqid());
        $this->app->usePublicPath($this->sandbox.'/public');
        $this->app->useStoragePath($this->sandbox.'/storage');
        foreach (['app/public', 'framework/views', 'framework/sessions', 'framework/cache/data', 'logs'] as $dir) {
            mkdir(storage_path($dir), 0755, true);
        }
        mkdir(public_path('assets/admin/img/products'), 0755, true);
        mkdir(public_path('assets/adminhmd/css'), 0755, true);
        copy($this->originalPublic.'/assets/adminhmd/css/style.css', public_path('assets/adminhmd/css/style.css'));
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) { @unlink($file); }
        if (isset($this->originalPublic)) {
            \Illuminate\Support\Facades\File::deleteDirectory($this->sandbox);
            $this->app->usePublicPath($this->originalPublic);
            $this->app->useStoragePath($this->originalStorage);
        }
        parent::tearDown();
    }

    private function branch(string $code): Branch
    {
        return Branch::create(['name' => $code, 'code' => $code, 'is_active' => true]);
    }

    private function source(int $branch): string
    {
        $image = UploadedFile::fake()->image('sample.png', 20, 20);
        copy($image->getPathname(), public_path('assets/admin/img/products/sample.png'));
        $web = ProductPage::create(['name' => 'Sample', 'description' => 'Pantry', 'contents' => 'Good product', 'picture' => 'assets/admin/img/products/sample.png', 'price' => 5, 'stock' => 8, 'sizes' => ['Small']]);
        $web->images()->create(['path' => 'assets/admin/img/products/sample.png', 'is_thumbnail' => true, 'sort_order' => 0]);
        DB::table('pos_products')->insert(['branch_id' => $branch, 'code' => '00123', 'name' => 'Sample', 'description' => 'Good product', 'cost_price' => 2, 'price' => 5, 'stock' => 8, 'image' => 'sample.png', 'website_product_id' => $web->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('pos_categories')->insert(['branch_id' => $branch, 'code' => 'PAN', 'name' => 'Pantry']);
        $path = ProductArchive::export($branch); $this->files[] = $path;
        return $path;
    }

    public function test_catalog_round_trip_preserves_images_codes_and_branch_isolation(): void
    {
        $source = $this->branch('SOURCE'); $target = $this->branch('TARGET');
        $path = $this->source($source->id);
        $zip = new ZipArchive; $zip->open($path);
        $manifest = json_decode($zip->getFromName('catalog.json'), true);
        $this->assertCount(1, $manifest['products']);
        $this->assertArrayNotHasKey('users', $manifest);
        $this->assertNotFalse($zip->getFromName($manifest['products'][0]['image'])); $zip->close();
        $this->assertSame(1, ProductArchive::import($path, $target->id));
        $product = DB::table('pos_products')->where('branch_id', $target->id)->first();
        $this->assertSame('00123', $product->code);
        $this->assertFileExists(public_path('assets/admin/img/products/'.$product->image));
        $web = ProductPage::findOrFail($product->website_product_id);
        $this->files[] = storage_path('app/public/'.$web->picture);
        foreach ($web->images as $image) { $this->files[] = storage_path('app/public/'.$image->path); }
        $this->assertFileExists(storage_path('app/public/'.$web->picture));
        $this->assertCount(1, $web->images);
        $this->assertSame(['Small'], $web->sizes);
        DB::table('pos_products')->where('id', $product->id)->update(['stock' => 3]);
        ProductArchive::import($path, $target->id);
        $this->assertDatabaseHas('pos_products', ['id' => $product->id, 'stock' => 3]);
        ProductArchive::import($path, $target->id, true);
        $this->assertDatabaseHas('pos_products', ['id' => $product->id, 'stock' => 8]);
        $this->assertDatabaseCount('pos_products', 2);
        $this->assertDatabaseCount('pos_orders', 0);
        $this->assertDatabaseCount('pos_customers', 0);
    }

    public function test_shared_images_count_once_and_unique_images_still_obey_the_limit(): void
    {
        $branch = $this->branch('LIMIT');
        $this->source($branch->id);
        // A valid padded PNG simulates image size without a large pixel allocation.
        $path = public_path('assets/admin/img/products/sample.png');
        file_put_contents($path, file_get_contents($path).str_repeat('x', 600 * 1024));
        config(['product_archive.max_expanded_mb' => 1]);
        $archive = ProductArchive::export($branch->id); $this->files[] = $archive;
        $zip = new ZipArchive; $zip->open($archive);
        $this->assertSame(3, $zip->numFiles); // one image, manifest and readme
        $zip->close();
        $target = $this->branch('TARGETLIMIT');
        $this->assertSame(1, ProductArchive::import($archive, $target->id));

        // A second distinct image really does exceed the same budget.
        file_put_contents(public_path('assets/admin/img/products/second.png'), file_get_contents($path).'different');
        DB::table('pos_products')->insert(['branch_id' => $branch->id, 'code' => 'SECOND', 'name' => 'Second', 'price' => 5, 'stock' => 1, 'image' => 'second.png']);
        $before = glob(storage_path('app/catalog-*'));
        try { ProductArchive::export($branch->id); $this->fail('Oversize export accepted'); }
        catch (\RuntimeException $e) { $this->assertStringContainsString('size limit', $e->getMessage()); }
        $this->assertSame($before, glob(storage_path('app/catalog-*')));

        config(['product_archive.max_expanded_mb' => 2]);
        $archive = ProductArchive::export($branch->id); $this->files[] = $archive;
        config(['product_archive.max_expanded_mb' => 1]);
        try { ProductArchive::import($archive, $target->id); $this->fail('Oversize import accepted'); }
        catch (\RuntimeException $e) { $this->assertStringContainsString('size limit', $e->getMessage()); }
        $this->assertDatabaseMissing('pos_products', ['branch_id' => $target->id, 'code' => 'SECOND']);
    }

    public function test_unsafe_archive_does_not_write_products(): void
    {
        $branch = $this->branch('SAFE');
        $path = tempnam(sys_get_temp_dir(), 'archive-test'); $this->files[] = $path;
        $zip = new ZipArchive; $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('../escape.php', '<?php echo 1;'); $zip->close();
        try { ProductArchive::import($path, $branch->id); $this->fail('Unsafe archive accepted'); }
        catch (\RuntimeException $e) { $this->assertStringContainsString('unsafe', $e->getMessage()); }
        $this->assertDatabaseCount('pos_products', 0);
    }

    public function test_admin_routes_and_invalid_image_rollback(): void
    {
        $branch = $this->branch('ACCESS');
        $this->actingAs(User::factory()->create(['is_admin' => 0, 'role' => 'cashier']))->withSession(['active_branch_id' => $branch->id]);
        $this->get(route('pos.admin.products.backup.export'))->assertForbidden();
        $this->post(route('pos.admin.products.backup.import'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => 1, 'role' => 'admin']));
        $sandbox = public_path();
        $this->app->usePublicPath($this->originalPublic);
        $this->get(route('pos.admin.products.index'))->assertOk()->assertSee('Export Products + Images');
        $this->get(route('pos.admin.products.import'))->assertOk()->assertSee('Import Product Backup');
        $this->app->usePublicPath($sandbox);
        $path = $this->source($branch->id);
        $zip = new ZipArchive; $zip->open($path);
        $manifest = json_decode($zip->getFromName('catalog.json'), true);
        $zip->addFromString($manifest['products'][0]['image'], '<?php malicious();'); $zip->close();
        $file = new UploadedFile($path, 'products.zip', 'application/zip', null, true);
        $this->post(route('pos.admin.products.backup.import'), ['archive' => $file])->assertSessionHasErrors('archive');
        $this->assertDatabaseCount('pos_products', 1);
    }

    public function test_csv_export_contains_catalog_data_without_images(): void
    {
        $branch = $this->branch('CSV');
        $category = DB::table('pos_categories')->insertGetId(['branch_id' => $branch->id, 'code' => 'PAN', 'name' => 'Pantry', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('pos_products')->insert(['branch_id' => $branch->id, 'category_id' => $category, 'code' => 'CSV-1', 'name' => 'Rice', 'description' => 'Long grain', 'cost_price' => 8, 'price' => 10, 'stock' => 4, 'image' => 'private.jpg', 'created_at' => now(), 'updated_at' => now()]);
        $path = ProductArchive::exportCsv($branch->id); $this->files[] = $path;
        $csv = file_get_contents($path);
        $rows = array_map('str_getcsv', preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', $csv)));
        $this->assertSame(['SKU / Code', 'Name', 'Description', 'Category Code', 'Category Name', 'Cost Price', 'Price', 'Stock'], $rows[0]);
        $this->assertSame(['CSV-1', 'Rice', 'Long grain', 'PAN', 'Pantry', '8', '10', '4'], $rows[1]);
        $this->assertStringNotContainsString('private.jpg', $csv);
    }
}
