<?php $__env->startSection('title', 'Import Products - ONJECASA POS'); ?>
<?php $__env->startSection('page-eyebrow', 'Inventory'); ?>
<?php $__env->startSection('page-title', 'Import Products'); ?>
<?php $__env->startSection('page-description', 'Load products from Excel, CSV, or a safe product-only MySQL dump.'); ?>
<?php $__env->startSection('page-actions'); ?>
  <a href="<?php echo e(route('pos.admin.products.index')); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Products</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card shadow-sm mb-4">
  <div class="card-header"><h5 class="mb-1">Product backup with images</h5></div>
  <div class="card-body">
    <p>Restore a ZIP created with <strong>Export Products + Images</strong>. Products are matched by code in the selected branch. Prices, descriptions, categories and available images are restored. Other products and sales are kept.</p>
    <form method="POST" action="<?php echo e(route('pos.admin.products.backup.import')); ?>" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <label for="product_archive">Product backup ZIP (up to 200 MB)</label>
      <input id="product_archive" class="form-control mb-3" type="file" name="archive" accept=".zip" required>
      <?php $__errorArgs = ['archive'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-danger" role="alert"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
      <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="replace_stock" value="1" <?php echo e(old('replace_stock') ? 'checked' : ''); ?>> <span class="form-check-label">Also replace stock quantities for existing products. New products always use the backup's stock.</span></label>
      <button class="btn btn-primary" type="submit">Import Product Backup</button>
    </form>
    <p class="text-muted mt-3 mb-0">Exports cover the selected branch's POS products and their linked website images. Remote image links and missing files are listed in README.txt inside the backup.</p>
  </div>
</div>
<div class="row g-3">
  <div class="col-12 col-xl-7">
    <div class="card shadow-sm h-100">
      <div class="card-header border-0">
        <h5 class="mb-1"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Excel or CSV</h5>
        <p class="text-muted mb-0">Use CSV, Excel, or a text-based PDF table with columns: code, name, description, cost_price, price, stock.</p>
      </div>
      <div class="card-body">
        <form method="POST" action="<?php echo e(route('pos.admin.products.import.store')); ?>" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="import_type" value="spreadsheet">
          <div class="mb-3">
            <label class="form-label" for="spreadsheet_file">Product file</label>
            <input id="spreadsheet_file" class="form-control" type="file" name="file" accept=".csv,.txt,.xls,.xlsx,.pdf" required>
            <div class="form-text">Existing products are updated when the SKU/code matches in the selected branch. Blank code values receive a generated SKU.</div>
          </div>
          <label class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="sync_to_website" value="1">
            <span class="form-check-label">Also sync imported products to the website catalog</span>
          </label>
          <button class="btn btn-primary" type="submit"><i class="bi bi-upload me-1"></i> Import File</button>
          <a class="btn btn-outline-secondary ms-2" href="<?php echo e(route('pos.admin.products.import.template')); ?>"><i class="bi bi-download me-1"></i> Download Template</a>
        </form>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="card shadow-sm h-100">
      <div class="card-header border-0">
        <h5 class="mb-1"><i class="bi bi-database me-2"></i>MySQL product dump</h5>
        <p class="text-muted mb-0">Import INSERT or REPLACE statements for <code>pos_products</code>.</p>
      </div>
      <div class="card-body">
        <form method="POST" action="<?php echo e(route('pos.admin.products.import.store')); ?>" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="import_type" value="sql">
          <div class="mb-3">
            <label class="form-label" for="sql_file">SQL file</label>
            <input id="sql_file" class="form-control" type="file" name="file" accept=".sql" required>
            <div class="form-text">For safety, destructive SQL and statements for other tables are rejected. Rows without a branch are assigned to the selected branch.</div>
          </div>
          <button class="btn btn-dark" type="submit"><i class="bi bi-database-add me-1"></i> Import MySQL Products</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm mt-3">
  <div class="card-header border-0">
    <h5 class="mb-1"><i class="bi bi-pencil-square me-2"></i>Targeted product updates</h5>
    <p class="text-muted mb-0">Upload a file with <code>code</code> and the selected field only. Existing products are matched by exact code in the selected branch.</p>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <?php $__currentLoopData = [
        ['mode' => 'cost_price', 'label' => 'Update Cost Prices', 'column' => 'code, cost_price', 'icon' => 'bi-cash-coin'],
        ['mode' => 'stock', 'label' => 'Update Stock', 'column' => 'code, stock', 'icon' => 'bi-boxes'],
        ['mode' => 'price', 'label' => 'Update Selling Prices', 'column' => 'code, price', 'icon' => 'bi-tag'],
      ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $target): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-12 col-lg-4">
          <form method="POST" action="<?php echo e(route('pos.admin.products.import.store')); ?>" enctype="multipart/form-data" class="h-100 border rounded p-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="import_type" value="spreadsheet">
            <input type="hidden" name="import_mode" value="<?php echo e($target['mode']); ?>">
            <h6><i class="bi <?php echo e($target['icon']); ?> me-1"></i><?php echo e($target['label']); ?></h6>
            <p class="small text-muted mb-3">Required columns: <code><?php echo e($target['column']); ?></code>. Other product fields stay unchanged.</p>
            <input class="form-control form-control-sm mb-3" type="file" name="file" accept=".csv,.txt,.xls,.xlsx" required aria-label="<?php echo e($target['label']); ?> file">
            <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-upload me-1"></i>Upload Update</button>
          </form>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
  </div>
</div>

<div class="card shadow-sm mt-3">
  <div class="card-body">
    <h6 class="mb-2">Import notes</h6>
    <ul class="mb-0 text-muted">
      <li>Targeted updates accept CSV or Excel files with the exact columns shown on each card.</li>
      <li>Use <code>cost_price</code> for your unit cost and <code>price</code> for the selling price.</li>
      <li>Prices may be plain numbers such as <code>25.50</code> or include GHC formatting.</li>
      <li>Image values should be existing filenames in <code>public/assets/admin/img/products</code>.</li>
      <li>Imports always apply to the currently selected branch.</li>
    </ul>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.pos-admin', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\ONJECASA\outputs\installer-smoke-20261203-final\app\resources\views/pos_admin/products/import.blade.php ENDPATH**/ ?>