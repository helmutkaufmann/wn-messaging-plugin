<?php $id = $this->getId('widget') ?>
<?php if ($devices->isEmpty()): ?>
    <p class="help-block"><?= e(trans('mercator.messaging::lang.devices.empty')) ?></p>
<?php else: ?>
    <div class="field-checkboxlist-inner">
        <div class="checkbox custom-checkbox">
            <input type="checkbox" id="<?= $id ?>-all" name="send_all" value="1" <?= $all ? 'checked' : '' ?>>
            <label for="<?= $id ?>-all"><?= e(trans('mercator.messaging::lang.send.all')) ?></label>
        </div>
        <div data-send-devices>
            <?php foreach ($devices as $device): ?>
                <div class="checkbox custom-checkbox">
                    <input type="checkbox" id="<?= $id ?>-<?= (int) $device->id ?>" name="send_devices[]" value="<?= (int) $device->id ?>"
                        <?= in_array($device->id, $ticked) ? 'checked' : '' ?>>
                    <label for="<?= $id ?>-<?= (int) $device->id ?>"><?= e($device->name) ?></label>
                    <?php if ($device->comment): ?><p class="help-block"><?= e($device->comment) ?></p><?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
