<?php foreach (getFlashMessages() as $flash): ?>
<div class="alert alert-<?php echo sanitize($flash['type']); ?>">
    <i class="fas fa-<?php echo sanitize(alertIcon($flash['type'])); ?>"></i>
    <?php echo sanitize($flash['message']); ?>
</div>
<?php endforeach; ?>

<?php if (!empty($error)): ?>
<div class="alert alert-danger">
    <i class="fas fa-<?php echo sanitize(alertIcon('danger')); ?>"></i>
    <?php echo sanitize($error); ?>
</div>
<?php endif; ?>

<?php if (!empty($success)): ?>
<div class="alert alert-success">
    <i class="fas fa-<?php echo sanitize(alertIcon('success')); ?>"></i>
    <?php echo sanitize($success); ?>
</div>
<?php endif; ?>

<?php if (!empty($info)): ?>
<div class="alert alert-info">
    <i class="fas fa-<?php echo sanitize(alertIcon('info')); ?>"></i>
    <?php echo sanitize($info); ?>
</div>
<?php endif; ?>
