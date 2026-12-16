<?php $__env->startSection('title', 'Cleaning'); ?>

<?php $__env->startSection('content'); ?>
    <section id="admin-cleaning-view" class="view">
        <article class="cleaning-settings-card">
            <h2>Cleaning preset</h2>
            <p>At the chosen time every desk rises to the cleaning height, so the cleaning staff can reach the floor.</p>

            <form id="cleaning-form" method="POST" action="<?php echo e(route('admin.cleaning.update')); ?>">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <div class="check-row">
                    <input type="checkbox" id="cleaning-enabled" name="enabled" value="1" <?php if(old('enabled', $setting->enabled)): echo 'checked'; endif; ?> />
                    <label for="cleaning-enabled">Start cleaning mode automatically every day</label>
                </div>

                <label for="cleaning-time">Cleaning staff begins at</label>
                <input type="time" id="cleaning-time" name="time" value="<?php echo e(old('time', $setting->time)); ?>" />

                <div class="check-row">
                    <input type="checkbox" id="cleaning-use-max" name="use_max" value="1" <?php if(old('use_max', $setting->use_max)): echo 'checked'; endif; ?> />
                    <label for="cleaning-use-max">Raise each desk to its maximum height</label>
                </div>

                <label for="cleaning-height">Or a fixed cleaning height (cm)</label>
                <input type="number" id="cleaning-height" name="height" value="<?php echo e(old('height', $setting->height)); ?>"
                       min="<?php echo e(\App\Models\User::MIN_HEIGHT); ?>" max="<?php echo e(\App\Models\User::MAX_HEIGHT); ?>" />

                <button type="submit" class="primary">Save preset</button>
            </form>
        </article>

        <article class="cleaning-status-card">
            <h2>Cleaning mode</h2>
            <p>Status: <strong id="cleaning-status" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['status-active' => $setting->active]); ?>"><?php echo e($setting->active ? 'Active' : 'Inactive'); ?></strong></p>
            <div class="actions">
                <form method="POST" action="<?php echo e(route('admin.cleaning.start')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" id="start-cleaning" class="primary" <?php if($setting->active): echo 'disabled'; endif; ?>>Start cleaning mode now</button>
                </form>
                <form method="POST" action="<?php echo e(route('admin.cleaning.end')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" id="end-cleaning" <?php if(! $setting->active): echo 'disabled'; endif; ?>>End cleaning mode (restore heights)</button>
                </form>
            </div>
        </article>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\resources\views/admin/cleaning.blade.php ENDPATH**/ ?>