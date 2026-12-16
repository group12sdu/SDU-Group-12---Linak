<?php $__env->startSection('title', 'Manage employees'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $isEditing = $editing !== null;
        $action = $isEditing ? route('admin.employees.update', $editing) : route('admin.employees.store');
        $val = fn ($field) => old($field, $editing?->{$field});
    ?>

    <section id="admin-employees-view" class="view">
        <article class="employee-form-card">
            <h2><?php echo e($isEditing ? 'Edit employee' : 'Add an employee'); ?></h2>
            <form method="POST" action="<?php echo e($action); ?>">
                <?php echo csrf_field(); ?>
                <?php if($isEditing): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

                <label for="employee-name">Name</label>
                <input type="text" id="employee-name" name="name" placeholder="Employee Name" value="<?php echo e($val('name')); ?>" required />

                <label for="employee-username">Username</label>
                <input type="text" id="employee-username" name="username" placeholder="Username" value="<?php echo e($val('username')); ?>" required />

                <label for="employee-password">Password<?php echo e($isEditing ? ' (leave empty to keep the current one)' : ''); ?></label>
                <input type="password" id="employee-password" name="password" autocomplete="new-password"
                       placeholder="Password" <?php if(! $isEditing): echo 'required'; endif; ?> />

                <label for="employee-role">Role</label>
                <select id="employee-role" name="role">
                    <option value="employee" <?php if($val('role') !== 'admin'): echo 'selected'; endif; ?>>Employee</option>
                    <option value="admin" <?php if($val('role') === 'admin'): echo 'selected'; endif; ?>>Admin</option>
                </select>

                <label for="employee-standing">Standing height (cm, optional)</label>
                <input type="number" id="employee-standing" name="standing_height" value="<?php echo e($val('standing_height')); ?>"
                       min="<?php echo e(\App\Models\User::MIN_HEIGHT); ?>" max="<?php echo e(\App\Models\User::MAX_HEIGHT); ?>" step="1" />

                <label for="employee-sitting">Sitting height (cm, optional)</label>
                <input type="number" id="employee-sitting" name="sitting_height" value="<?php echo e($val('sitting_height')); ?>"
                       min="<?php echo e(\App\Models\User::MIN_HEIGHT); ?>" max="<?php echo e(\App\Models\User::MAX_HEIGHT); ?>" step="1" />

                <div class="actions">
                    <button type="submit" class="primary"><?php echo e($isEditing ? 'Save changes' : 'Add employee'); ?></button>
                    <?php if($isEditing): ?>
                        <a href="<?php echo e(route('admin.employees.index')); ?>"><button type="button">Cancel editing</button></a>
                    <?php else: ?>
                        <button type="reset">Cancel</button>
                    <?php endif; ?>
                </div>
            </form>
        </article>

        <article class="employee-list-card">
            <h2>All employees</h2>
            <?php if($employees->isEmpty()): ?>
                <p class="empty-state">No employees have been added yet.</p>
            <?php endif; ?>
            <div class="table-wrap">
                <table id="employee-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Standing</th><th>Sitting</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($employee->id); ?></td>
                                <td class="emp-name"><?php echo e($employee->name); ?></td>
                                <td class="emp-username"><?php echo e($employee->username); ?></td>
                                <td class="emp-role"><?php echo e(ucfirst($employee->role)); ?></td>
                                <td class="emp-standing"><?php echo e($employee->standing_height === null ? 'Not set' : $employee->standing_height.' cm'); ?></td>
                                <td class="emp-sitting"><?php echo e($employee->sitting_height === null ? 'Not set' : $employee->sitting_height.' cm'); ?></td>
                                <td>
                                    <a href="<?php echo e(route('admin.employees.index', ['edit' => $employee->id])); ?>"><button type="button">Edit</button></a>
                                    <?php if (! ($employee->is(auth()->user()))): ?>
                                        <form method="POST" action="<?php echo e(route('admin.employees.destroy', $employee)); ?>"
                                              data-confirm="Delete <?php echo e($employee->name); ?>?">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>
                                            <button type="submit" class="danger">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </article>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\resources\views/admin/employees.blade.php ENDPATH**/ ?>