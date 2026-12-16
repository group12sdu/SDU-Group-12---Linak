<?php $__env->startSection('title', 'Log in'); ?>

<?php $__env->startSection('content'); ?>
    <section id="login-view" class="view">
        <h2>Log in</h2>

        <form id="login-form" method="POST" action="<?php echo e(route('login')); ?>">
            <?php echo csrf_field(); ?>
            <label for="login-username">Username</label>
            <input type="text" id="login-username" name="username" value="<?php echo e(old('username')); ?>"
                   autocomplete="username" placeholder="Enter Username" required autofocus />

            <label for="login-password">Password</label>
            <input type="password" id="login-password" name="password"
                   autocomplete="current-password" placeholder="Enter Password" required />

            <button type="submit" class="primary">Log In</button>
        </form>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\resources\views/auth/login.blade.php ENDPATH**/ ?>