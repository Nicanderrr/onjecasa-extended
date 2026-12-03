<?php $__env->startSection('title', 'Superadmin - Command Center'); ?>
<?php $__env->startSection('page-eyebrow', 'Full Control'); ?>
<?php $__env->startSection('page-title', 'Superadmin Command Center'); ?>
<?php $__env->startSection('page-description', 'Control users, roles, audit logs, security settings, maintenance, website admin, and POS admin from one portal.'); ?>
<?php $__env->startSection('page-actions'); ?>
  <a href="<?php echo e(route('superadmin.users')); ?>" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Users & Roles</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="entity-page">
  <section class="panel mb-3">
    <form method="GET" action="<?php echo e(route('superadmin.dashboard')); ?>" class="row g-3 align-items-end">
      <div class="col-12 col-md-4 col-xl-3">
        <label class="form-label small text-uppercase text-muted mb-1">From</label>
        <input type="date" name="date_from" value="<?php echo e($dateFilters['date_from'] ?? now()->subDays(6)->toDateString()); ?>" class="form-control form-control-sm">
      </div>
      <div class="col-12 col-md-4 col-xl-3">
        <label class="form-label small text-uppercase text-muted mb-1">To</label>
        <input type="date" name="date_to" value="<?php echo e($dateFilters['date_to'] ?? now()->toDateString()); ?>" class="form-control form-control-sm">
      </div>
      <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Apply</button>
        <a href="<?php echo e(route('superadmin.dashboard')); ?>" class="btn btn-light btn-sm">Reset</a>
      </div>
    </form>
  </section>

  <section class="row g-2 dashboard-metrics entity-metrics" aria-label="Superadmin metrics">
    <?php $__currentLoopData = $metrics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $metric): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div class="col-6 col-xl">
        <a href="<?php echo e($metric['route']); ?>" class="metric-card metric-link <?php echo e($metric['tone']); ?>">
          <div class="metric-top">
            <span class="metric-label"><?php echo e($metric['label']); ?></span>
            <span class="metric-icon"><i class="bi <?php echo e($metric['icon']); ?>"></i></span>
          </div>
          <div class="metric-value"><?php echo e(is_numeric($metric['value']) ? number_format($metric['value']) : $metric['value']); ?></div>
          <div class="metric-meta"><span><?php echo e($metric['hint']); ?></span></div>
        </a>
      </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </section>

  <section class="row g-3 mt-1">
    <div class="col-12 col-xl-8">
      <div class="panel h-100">
        <div class="panel-header">
          <div>
            <h2 class="h5 mb-1 section-title"><i class="bi bi-activity"></i><span>System Activity</span></h2>
            <p class="text-muted mb-0">Superadmin and POS actions for the selected date range.</p>
          </div>
          <a class="btn btn-light btn-sm" href="<?php echo e(route('superadmin.audit')); ?>">Open Audit Logs</a>
        </div>
        <?php $maxActivity = max(1, $dailyActivity->max('total') ?: 1); ?>
        <div class="d-flex align-items-end gap-2 rounded-4 bg-light p-3" style="height: 260px;">
          <?php $__currentLoopData = $dailyActivity; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $point): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $height = max(10, round(($point['total'] / $maxActivity) * 100)); ?>
            <div class="d-flex flex-column align-items-center justify-content-end flex-fill h-100 gap-2">
              <span class="small fw-bold text-muted"><?php echo e($point['total']); ?></span>
              <div class="w-100 rounded-top" style="height: <?php echo e($height); ?>%; min-height: 10px; background: linear-gradient(180deg, #f4b63f, #2f9b55);"></div>
              <span class="small text-muted"><?php echo e($point['label']); ?></span>
            </div>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="panel h-100 quick-actions-panel">
        <div class="panel-header">
          <div>
            <h2 class="h5 mb-1 section-title"><i class="bi bi-lightning-charge"></i><span>Control Links</span></h2>
            <p class="text-muted mb-0">Jump into the right control surface.</p>
          </div>
        </div>
        <div class="d-grid gap-2">
          <?php $__currentLoopData = $quickLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="btn btn-outline-secondary text-start" href="<?php echo e($link['route']); ?>">
              <strong class="d-block"><?php echo e($link['label']); ?></strong>
              <small class="text-muted"><?php echo e($link['description']); ?></small>
            </a>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
      </div>
    </div>
  </section>

  <section class="row g-3 mt-1">
    <div class="col-12 col-xl-6">
      <div class="panel h-100">
        <div class="panel-header">
          <div>
            <h2 class="h5 mb-1 section-title"><i class="bi bi-shield-check"></i><span>Security State</span></h2>
            <p class="text-muted mb-0">Current superadmin policy switches.</p>
          </div>
          <a class="btn btn-light btn-sm" href="<?php echo e(route('superadmin.security')); ?>">Manage</a>
        </div>
        <div class="row g-2">
          <div class="col-12 col-md-6">
            <div class="rounded-4 border p-3">
              <small class="text-muted d-block">POS AI Assistant</small>
              <strong><?php echo e(($settings['ai_enabled'] ?? true) ? 'Enabled' : 'Disabled'); ?></strong>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="rounded-4 border p-3">
              <small class="text-muted d-block">Maintenance Flag</small>
              <strong><?php echo e(($settings['maintenance_enabled'] ?? false) ? 'On' : 'Off'); ?></strong>
            </div>
          </div>
        </div>
        <?php if(! empty($settings['maintenance_note'])): ?>
          <div class="alert alert-warning mt-3 mb-0"><?php echo e($settings['maintenance_note']); ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-12 col-xl-6">
      <div class="panel h-100">
        <div class="panel-header">
          <div>
            <h2 class="h5 mb-1 section-title"><i class="bi bi-clock-history"></i><span>Recent Superadmin Actions</span></h2>
            <p class="text-muted mb-0">Latest changes made from this portal.</p>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Action</th><th>User</th><th>When</th></tr></thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $recentLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e(str_replace('_', ' ', ucfirst($log->action))); ?></td>
                  <td><?php echo e($log->user->name ?? 'System'); ?></td>
                  <td><?php echo e($log->created_at?->diffForHumans()); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="3" class="text-center py-5 text-muted">No superadmin activity yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.pos-admin', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\ONJECASA\outputs\windows-installer-20261203-101716\payload\app\resources\views/superadmin/dashboard.blade.php ENDPATH**/ ?>