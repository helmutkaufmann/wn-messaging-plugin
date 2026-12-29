<?php $t = fn ($key, $data = []) => e(trans('mercator.messaging::lang.devices.' . $key, $data)) ?>
<div class="mm-pairing">
    <?php if ($qr): ?><div class="mm-qr"><img src="<?= e($qr) ?>" alt="QR"></div><?php endif ?>
    <div class="mm-steps">
        <h5><?= $t('scan') ?></h5>
        <dl>
            <dt>iPhone, iPad</dt>
            <dd><?= $t('step_ios') ?></dd>
            <dt>Android, computer</dt>
            <dd><?= $t('step_other') ?></dd>
        </dl>
        <div class="mm-link">
            <input type="text" class="form-control" value="<?= e($url) ?>" readonly>
            <button type="button" class="btn btn-default oc-icon-copy" data-mm-copy="<?= $t('copied') ?>"><?= $t('copy') ?></button>
        </div>
        <p class="mm-note"><?= $t('valid', ['count' => $uses]) ?></p>
    </div>
</div>
