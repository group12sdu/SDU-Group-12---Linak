<?php $__env->startSection('title', 'My desk'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $mode = match (true) {
            $locked => 'Cleaning mode is on: your desk is raised and locked.',
            $user->desk_height === $user->standing_height => 'Your desk is currently at standing height.',
            $user->desk_height === $user->sitting_height => 'Your desk is currently at sitting height.',
            default => 'Hardware control is not connected.',
        };
    ?>

    <section id="my-desk-view" class="view">
        <div class="dashboard-heading">
            <div>
                <p class="eyebrow">Workspace Overview</p>
                <h2>Welcome Back, <span class="current-user-name"><?php echo e($user->name); ?></span></h2>
                <p>Manage your desk, personalize your presets, and build healthier habits.</p>
            </div>
            <div class="system-status">
                <span class="status-dot"></span>
                Demo Environment
            </div>
        </div>

        <article>
            <h2>My height presets</h2>
            <div class="card-row">
                <?php $__currentLoopData = \App\Models\User::KINDS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kind): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $value = $user->preset($kind); ?>
                    <div class="preset-card" data-preset="<?php echo e($kind); ?>">
                        <h3><?php echo e(ucfirst($kind)); ?></h3>
                        <p class="preset-value"><?php echo e($value === null ? 'Not set' : $value.' cm'); ?></p>
                        <p class="current-user-name"><?php echo e($user->name); ?></p>

                        <div class="preset-view actions">
                            <form method="POST" action="<?php echo e(route('my-desk.use')); ?>">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="kind" value="<?php echo e($kind); ?>" />
                                <button type="submit" id="<?php echo e($kind); ?>-preset" class="primary preset-use"
                                        <?php if($value === null || $locked): echo 'disabled'; endif; ?>
                                        title="<?php echo e($locked ? 'Desks are locked during cleaning mode' : ($value === null ? 'Set a '.$kind.' height first' : '')); ?>">
                                    Use <?php echo e($kind); ?> height
                                </button>
                            </form>
                            <button type="button" class="preset-edit"><?php echo e($value === null ? 'Set' : 'Edit'); ?></button>
                            <?php if($value !== null): ?>
                                <form method="POST" action="<?php echo e(route('presets.destroy', $kind)); ?>"
                                      data-confirm="Delete your <?php echo e($kind); ?> preset?">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit" class="danger preset-delete">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <form class="preset-editor" method="POST" action="<?php echo e(route('presets.update', $kind)); ?>" hidden>
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('PUT'); ?>
                            <label for="<?php echo e($kind); ?>-input"><?php echo e(ucfirst($kind)); ?> height (cm)</label>
                            <input type="number" id="<?php echo e($kind); ?>-input" name="height" class="preset-input"
                                   min="<?php echo e(\App\Models\User::MIN_HEIGHT); ?>" max="<?php echo e(\App\Models\User::MAX_HEIGHT); ?>" step="1"
                                   value="<?php echo e($value); ?>" />
                            <div class="actions">
                                <button type="submit" class="primary">Save</button>
                                <button type="button" class="preset-cancel">Cancel</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="desk-status" role="status" aria-live="polite">
                Current website desk height:
                <strong id="current-desk-height"><?php echo e($user->desk_height); ?> cm</strong>
                <p id="desk-status-message"><?php echo e($mode); ?></p>
            </div>
        </article>

        <article>
            <h2>Desks</h2>
            <p>Pick a desk and move it to one of your presets.</p>
            <div class="table-wrap">
                <table class="shared-desk-table">
                    <thead>
                        <tr>
                            <th>Desk</th><th>Location</th><th>Height</th><th>Pair</th><th>Move to</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $desks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $desk): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr data-desk-id="<?php echo e($desk->code); ?>">
                                <td><strong><?php echo e($desk->code); ?></strong></td>
                                <td class="desk-location">
                                    Building <?php echo e($desk->building); ?>,
                                    Floor <?php echo e($desk->floor); ?>,
                                    Room <?php echo e($desk->room); ?>,
                                    Desk <?php echo e($desk->desk_number); ?>

                                </td>
                                <td>
                                    <span class="desk-height"><?php echo e($desk->height); ?> cm</span>
                                    <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['desk-mode', 'is-standing' => $desk->mode === 'Standing', 'is-cleaning' => $desk->mode === 'Cleaning']); ?>"><?php echo e($desk->mode); ?></span>
                                </td>
                                <td>
                                    <?php if($desk->backend_paired_at): ?>
                                        <span class="desk-mode is-standing">Paired</span>
                                    <?php else: ?>
                                        <form method="POST" action="<?php echo e(route('desks.pair', $desk)); ?>" class="actions pairing-form">
                                            <?php echo csrf_field(); ?>
                                            <label class="sr-only" for="pairing-code-<?php echo e($desk->id); ?>">Pairing code for <?php echo e($desk->code); ?></label>
                                            <input type="text" inputmode="numeric" pattern="[0-9]*" id="pairing-code-<?php echo e($desk->id); ?>" name="pairing_code" class="pairing-code-input" placeholder="Pairing code" autocomplete="off" required />
                                            <button type="submit">Pair</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php $__currentLoopData = \App\Models\User::KINDS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kind): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <form method="POST" action="<?php echo e(route('desks.move', $desk)); ?>">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="kind" value="<?php echo e($kind); ?>" />
                                            <button type="submit" class="desk-<?php echo e($kind); ?>"
                                                    <?php if($locked || $user->preset($kind) === null): echo 'disabled'; endif; ?>
                                                    title="<?php echo e($locked ? 'Desks are locked during cleaning mode' : ($user->preset($kind) === null ? 'Set a '.$kind.' height first' : '')); ?>">
                                                <?php echo e(ucfirst($kind)); ?>

                                            </button>
                                        </form>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="5" class="empty-state">No desks yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\resources\views/my-desk.blade.php ENDPATH**/ ?>