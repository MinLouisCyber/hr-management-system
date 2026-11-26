<?php
/** @var int $status */
/** @var string $message */
?>
<section class="surface-card p-5 text-center mx-auto" style="max-width: 600px">
    <p class="display-4 text-primary mb-2"><?= e($status) ?></p>
    <h1 class="h3">Không thể tiếp tục</h1>
    <p class="text-muted"><?= e($message) ?></p>
    <?php [$homeRoute, $homeParams] = \App\Core\Auth::homeDestination(); ?>
    <a class="btn btn-primary" href="<?= url($homeRoute, $homeParams) ?>"><?= \App\Core\Auth::role() === 'employee' ? 'Về hồ sơ của tôi' : 'Về tổng quan' ?></a>
</section>
