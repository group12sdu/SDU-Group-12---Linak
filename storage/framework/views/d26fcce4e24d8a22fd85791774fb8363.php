<?php $__env->startSection('title', 'Manage desks'); ?>

<?php $__env->startSection('content'); ?>
    <section id="admin-desks-view" class="view">
        <article>
            <h2>Add a desk</h2>
            <form class="inline-form" method="POST" action="<?php echo e(route('admin.desks.store')); ?>">
                <?php echo csrf_field(); ?>
                <label for="desk-building">Building</label>
                <input type="number" id="desk-building" name="building" min="1" value="<?php echo e(old('building', 1)); ?>" />
                <label for="desk-floor">Floor</label>
                <input type="number" id="desk-floor" name="floor" min="0" value="<?php echo e(old('floor', 1)); ?>" />
                <label for="desk-room">Room</label>
                <input type="number" id="desk-room" name="room" min="1" value="<?php echo e(old('room', 101)); ?>" />
                <label for="desk-number">Desk in room</label>
                <input type="number" id="desk-number" name="desk_number" min="1" value="<?php echo e(old('desk_number', 1)); ?>" />
                <button type="submit" class="primary">Add desk</button>
            </form>
        </article>

        <article>
            <h2>All desks</h2>
            <?php if($locked): ?>
                <p class="hint">Cleaning mode is on, so desk heights are locked.</p>
            <?php endif; ?>
            <div class="table-wrap">
                <table class="desk-management-table">
                    <thead>
                        <tr>
                            <th>Desk</th>
                            <th>Location</th>
                            <th>Height</th>
                            <th>Set height</th>
                            <th>Remove</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $desks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $desk): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr data-desk-id="<?php echo e($desk->code); ?>">
                                <td><?php echo e($desk->code); ?></td>
                                <td>
                                    <span class="desk-location">
                                        Building <?php echo e($desk->building); ?>,
                                        Floor <?php echo e($desk->floor); ?>,
                                        Room <?php echo e($desk->room); ?>,
                                        Desk <?php echo e($desk->desk_number); ?>

                                    </span>
                                </td>
                                <td class="admin-desk-height"><?php echo e($desk->height); ?> cm</td>
                                <td>
                                    <form class="admin-height-form" method="POST" action="<?php echo e(route('admin.desks.update', $desk)); ?>">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <input type="number" name="height" class="admin-height-input" data-autosubmit
                                               value="<?php echo e($desk->height); ?>"
                                               min="<?php echo e(\App\Models\User::MIN_HEIGHT); ?>" max="<?php echo e(\App\Models\User::MAX_HEIGHT); ?>"
                                               aria-label="Set height for desk <?php echo e($desk->code); ?>" <?php if($locked): echo 'disabled'; endif; ?> />
                                        <button type="submit" <?php if($locked): echo 'disabled'; endif; ?>>Set</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="<?php echo e(route('admin.desks.destroy', $desk)); ?>"
                                          data-confirm="Remove desk <?php echo e($desk->code); ?>?">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="danger admin-desk-remove">Remove</button>
                                    </form>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\resources\views/admin/desks.blade.php ENDPATH**/ ?>