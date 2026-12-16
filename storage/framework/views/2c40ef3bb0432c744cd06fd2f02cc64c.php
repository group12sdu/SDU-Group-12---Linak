<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>" />
    <title><?php echo $__env->yieldContent('title', 'Desk Manager'); ?> - UniDesk</title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body>
    <div id="notification-area" aria-label="Notifications">
        <?php if(session('toast')): ?>
            <?php echo $__env->make('partials.toast', ['type' => session('toast')[0], 'message' => session('toast')[1]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php echo $__env->make('partials.toast', ['type' => 'error', 'message' => $error], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <header id="app-header">
        <h1>UniDesk <span class="brand-dot">.</span></h1>

        <?php if(auth()->guard()->check()): ?>
            <nav aria-label="Main navigation" class="main-navigation">
                <a href="<?php echo e(route('my-desk')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-active' => request()->routeIs('my-desk')]); ?>">My desk</a>
                <?php if(auth()->user()->isAdmin()): ?>
                    <a href="<?php echo e(route('admin.desks.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-active' => request()->routeIs('admin.desks.*')]); ?>">Manage desks</a>
                    <a href="<?php echo e(route('admin.employees.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-active' => request()->routeIs('admin.employees.*')]); ?>">Manage employees</a>
                    <a href="<?php echo e(route('admin.cleaning.index')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-active' => request()->routeIs('admin.cleaning.*')]); ?>">Cleaning</a>
                <?php endif; ?>
            </nav>
            <div id="user-box">
                <span><?php echo e(auth()->user()->name); ?></span>
                <form method="POST" action="<?php echo e(route('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" id="logout-link">Log out</button>
                </form>
            </div>
        <?php endif; ?>
    </header>

    <main>
        <?php echo $__env->yieldContent('content'); ?>
    </main>

    <footer>Desk Manager Demo</footer>
</body>
</html>
<?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\resources\views/layouts/app.blade.php ENDPATH**/ ?>