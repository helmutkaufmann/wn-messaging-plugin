<div id="<?= $this->getId('widget') ?>">
    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.send.method')) ?></label>
        <select name="send_channel" class="form-control custom-select">
            <option value="telegram">Telegram</option>
            <option value="ntfy">ntfy</option>
            <option value="webpush">Web Push</option>
        </select>
    </div>

    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.send.to')) ?></label>
        <input type="text" name="send_to" class="form-control">
        <p class="help-block"><?= e(trans('mercator.messaging::lang.send.to_comment')) ?></p>
    </div>

    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.send.devices')) ?></label>
        <div><label><input type="checkbox" name="send_all" value="1"> <?= e(trans('mercator.messaging::lang.send.all')) ?></label></div>
        <?php foreach ($devices as $device): ?>
            <div><label>
                <input type="checkbox" name="send_devices[]" value="<?= (int) $device->id ?>">
                <?= e($device->name) ?><?= $device->comment ? ' (' . e($device->comment) . ')' : '' ?>
            </label></div>
        <?php endforeach ?>
        <?php if ($devices->isEmpty()): ?>
            <p class="help-block"><?= e(trans('mercator.messaging::lang.devices.empty')) ?></p>
        <?php endif ?>
    </div>

    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.log.message')) ?></label>
        <textarea name="send_message" class="form-control" rows="4" maxlength="4000"></textarea>
    </div>

    <button type="button" class="btn btn-primary oc-icon-paper-plane"
        data-request="<?= $this->getEventHandler('onSendMessage') ?>" data-request-flash data-load-indicator="...">
        <?= e(trans('mercator.messaging::lang.send.button')) ?>
    </button>
</div>
