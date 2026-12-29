<div class="callout callout-info">
    <div class="content">
        <p><?= e(trans('mercator.messaging::lang.devices.scan', ['count' => $uses])) ?></p>
        <?php if ($qr): ?><p><img src="<?= e($qr) ?>" alt="QR" width="240" height="240" style="background:#fff;padding:8px"></p><?php endif ?>
        <p style="word-break:break-all"><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($url) ?></a></p>
    </div>
</div>
