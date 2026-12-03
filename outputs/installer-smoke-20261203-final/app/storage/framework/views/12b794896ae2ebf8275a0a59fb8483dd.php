<?php $__env->startSection('title', 'Products - ONJECASA POS'); ?>
<?php $__env->startSection('page-eyebrow', 'Inventory'); ?>
<?php $__env->startSection('page-title', 'Products'); ?>
<?php $__env->startSection('page-description', 'Track stock levels, pricing, and catalog updates from one compact view.'); ?>
<?php $__env->startSection('page-actions'); ?>
  <a href="<?php echo e(route('pos.admin.products.backup.export')); ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-download"></i> Export Products + Images</a>
  <a href="<?php echo e(route('pos.admin.products.sheet')); ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-table"></i> Bulk Edit</a>
  <a href="<?php echo e(route('pos.admin.products.import')); ?>" class="btn btn-outline-primary btn-sm">
    <i class="bi bi-upload"></i> Import Products
  </a>
  <a href="<?php echo e(route('pos.admin.products.create')); ?>" class="btn btn-primary btn-sm">
    <i class="fas fa-utensils"></i> Add Product
  </a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="entity-page">
  <section class="row g-2 dashboard-metrics entity-metrics" aria-label="Product metrics">
    <div class="col-12 col-md-3">
      <article class="metric-card metric-primary">
        <div class="metric-top">
          <span class="metric-label">Total Products</span>
          <span class="metric-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
        </div>
        <div class="metric-value"><?php echo e(number_format($totalProducts)); ?></div>
        <div class="metric-meta"><span class="text-primary">Catalog</span><span>items listed</span></div>
      </article>
    </div>
    <div class="col-12 col-md-3">
      <article class="metric-card metric-danger">
        <div class="metric-top">
          <span class="metric-label">Low Stock</span>
          <span class="metric-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
        </div>
        <div class="metric-value"><?php echo e($lowStock); ?></div>
        <div class="metric-meta"><span class="text-danger">Attention</span><span>10 units or fewer</span></div>
      </article>
    </div>
    <div class="col-12 col-md-3">
      <article class="metric-card metric-success">
        <div class="metric-top">
          <span class="metric-label">Inventory Value</span>
          <span class="metric-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span>
        </div>
        <div class="metric-value"><?php echo e(number_format($inventoryValue, 2)); ?></div>
        <div class="metric-meta"><span class="text-success">Stock</span><span>estimated value</span></div>
      </article>
    </div>
    <div class="col-12 col-md-3">
      <article class="metric-card metric-warning">
        <div class="metric-top">
          <span class="metric-label">Potential Profit</span>
          <span class="metric-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
        </div>
        <div class="metric-value"><?php echo e(number_format($potentialProfit, 2)); ?></div>
        <div class="metric-meta"><span class="text-warning">Current stock</span><span>estimated margin</span></div>
      </article>
    </div>
  </section>

  <div class="card shadow entity-card">
    <div class="card-header border-0 entity-toolbar products-toolbar">
      <div class="products-table-heading">
        <span class="products-table-icon"><i class="bi bi-boxes"></i></span>
        <div>
          <strong>Product inventory</strong>
          <span><?php echo e(number_format($totalProducts)); ?> <?php echo e(\Illuminate\Support\Str::plural('item', $totalProducts)); ?> in the catalog</span>
        </div>
      </div>
      <div class="entity-filter-wrap">
        <i class="bi bi-search" aria-hidden="true"></i>
        <form method="GET" action="<?php echo e(route('pos.admin.products.index')); ?>">
          <input
            type="search"
            name="q"
            value="<?php echo e(request('q')); ?>"
            class="form-control form-control-sm entity-filter"
            placeholder="Search products or SKU"
            aria-label="Search products"
          >
        </form>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table align-items-center table-flush products-table" id="products-table">
        <thead class="thead-light">
          <tr>
            <th>Product</th>
            <th>SKU</th>
            <th>Stock</th>
            <th>Pricing</th>
            <th>Updated</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
              $stock = (int) ($prod->stock ?? 0);
              $stockState = $stock === 0 ? 'out' : ($stock <= 10 ? 'low' : 'ok');
              $stockLabel = $stock === 0 ? 'Out of stock' : ($stock <= 10 ? 'Low stock' : 'In stock');
            ?>
            <tr data-filter-row>
              <td class="product-cell">
                <div class="product-identity">
                  <div class="product-thumb-wrap">
                    <?php if($prod->image): ?>
                      <img class="thumb-preview" src="<?php echo e(asset('assets/admin/img/products/'.$prod->image)); ?>" alt="<?php echo e($prod->name); ?>">
                    <?php else: ?>
                      <img class="thumb-preview" src="<?php echo e(asset('assets/admin/img/products/place.png')); ?>" alt="<?php echo e($prod->name); ?>">
                    <?php endif; ?>
                  </div>
                  <div class="product-copy">
                    <strong><?php echo e($prod->name); ?></strong>
                    <span><?php echo e(\Illuminate\Support\Str::limit($prod->description ?: 'No description added', 58)); ?></span>
                  </div>
                </div>
              </td>
              <td><span class="product-code"><?php echo e($prod->code); ?></span></td>
              <td>
                <div class="product-stock">
                  <span class="stock-pill <?php echo e($stockState); ?>"><span class="stock-dot"></span><?php echo e($stockLabel); ?></span>
                  <small><?php echo e($stock); ?> <?php echo e(\Illuminate\Support\Str::plural('unit', $stock)); ?></small>
                </div>
              </td>
              <td>
                <div class="product-price">Sell: <?php echo e(number_format($prod->price, 2)); ?></div>
                <small class="text-muted d-block">Cost: <?php echo e(number_format((float) ($prod->cost_price ?? 0), 2)); ?></small>
                <small class="text-success d-block">Profit: <?php echo e(number_format((float) $prod->price - (float) ($prod->cost_price ?? 0), 2)); ?></small>
              </td>
              <td>
                <span class="product-date">
                  <?php echo e($prod->updated_at ? \Illuminate\Support\Carbon::parse($prod->updated_at)->format('d M Y') : '—'); ?>

                </span>
              </td>
              <td class="text-right">
                <div class="action-group product-actions justify-content-end">
                  <a href="<?php echo e(route('pos.admin.products.edit', ['product' => $prod->id] + request()->only(['page', 'q']))); ?>" class="btn btn-sm btn-outline-primary" title="Edit <?php echo e($prod->name); ?>" aria-label="Edit <?php echo e($prod->name); ?>">
                    <i class="bi bi-pencil-square"></i>
                  </a>
                  <form method="POST" action="<?php echo e(route('pos.admin.products.destroy', $prod->id)); ?>">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <button class="btn btn-sm btn-outline-danger" title="Delete <?php echo e($prod->name); ?>" aria-label="Delete <?php echo e($prod->name); ?>">
                      <i class="bi bi-trash3"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr data-filter-empty>
              <td colspan="6" class="text-center py-5 text-muted">No products yet. Add the first item to start the catalog.</td>
            </tr>
          <?php endif; ?>
          <?php if($products->count()): ?>
            <tr data-filter-empty style="display:none;">
              <td colspan="6" class="text-center py-5 text-muted">No matching products found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if($products->hasPages()): ?>
      <div class="card-footer border-0 products-pagination d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">Showing <?php echo e($products->firstItem()); ?> to <?php echo e($products->lastItem()); ?> of <?php echo e($products->total()); ?> products</small>
        <?php echo e($products->links('pagination::bootstrap-5')); ?>

      </div>
    <?php endif; ?>
  </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.pos-admin', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\ONJECASA\outputs\installer-smoke-20261203-final\app\resources\views/pos_admin/products/index.blade.php ENDPATH**/ ?>