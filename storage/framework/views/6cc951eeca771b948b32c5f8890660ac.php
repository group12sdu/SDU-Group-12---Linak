<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title' => null]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['title' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $mcpSdk = app('mcp.sdk');
    $libraryScripts = app()->bound('mcp.library_scripts') ? app('mcp.library_scripts') : '';
?>
<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if($title): ?>
    <title><?php echo e($title); ?></title>
    <?php endif; ?>
    <script><?php echo $mcpSdk; ?></script>
    <?php echo $libraryScripts; ?>

    <?php echo e($head ?? ''); ?>

</head>
<body <?php echo e($attributes); ?>>
    <?php echo e($slot); ?>

</body>
</html>
<?php /**PATH C:\Users\petre\source\repos\SDU-Group-12---Linak1\vendor\laravel\mcp\resources\views\mcp\components\app.blade.php ENDPATH**/ ?>