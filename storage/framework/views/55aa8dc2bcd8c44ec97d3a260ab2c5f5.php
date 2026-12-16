<?php
    $icons = ['success' => "\u{2713}", 'info' => 'i', 'warning' => '!', 'error' => "\u{2715}"];
    $kind = isset($icons[$type]) ? $type : 'info';
?>
<div class="notification notification-<?php echo e($kind); ?>" role="<?php echo e($kind === 'error' ? 'alert' : 'status'); ?>">
    <span class="notification-icon" aria-hidden="true"><?php echo e($icons[$kind]); ?></span>
    <span class="notification-text"><?php echo e($message); ?></span>
    <button type="button" class="notification-close" aria-label="Dismiss message">&times;</button>
</div>
<?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\resources\views\partials\toast.blade.php ENDPATH**/ ?>