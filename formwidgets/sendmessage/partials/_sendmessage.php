<?php $id = $this->getId('widget') ?>
<div id="<?= $id ?>" data-send-message data-send-refresh="<?= $this->getEventHandler('onRefreshRecipients') ?>">
    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.send.method')) ?></label>
        <select name="send_channel" class="form-control custom-select">
            <?php foreach (['telegram' => 'Telegram', 'ntfy' => 'ntfy', 'webpush' => 'Web Push'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $value === $channel ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
        </select>
    </div>

    <?php foreach (['telegram' => 'chats', 'ntfy' => 'topics'] as $method => $key): ?>
        <div class="form-group" data-send-for="<?= $method ?>" <?= $method === $channel ? '' : 'style="display:none"' ?>>
            <label><?= e(trans('mercator.messaging::lang.send.' . $key)) ?></label>
            <input type="text" name="send_to_<?= $method ?>" class="form-control">
            <p class="help-block"><?= e(trans('mercator.messaging::lang.send.' . $key . '_comment')) ?></p>
        </div>
    <?php endforeach ?>

    <div class="form-group field-checkboxlist" data-send-for="webpush" <?= $channel === 'webpush' ? '' : 'style="display:none"' ?>>
        <label><?= e(trans('mercator.messaging::lang.send.devices')) ?></label>
        <div id="<?= $this->getId('recipients') ?>">
            <?= $this->makePartial('recipients', ['devices' => $devices, 'ticked' => [], 'all' => false]) ?>
        </div>
    </div>

    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.log.message')) ?></label>
        <textarea name="send_message" class="form-control" rows="4" maxlength="20000"></textarea>
    </div>

    <button type="button" class="btn btn-primary oc-icon-paper-plane"
        data-request="<?= $this->getEventHandler('onSendMessage') ?>" data-request-flash data-load-indicator="...">
        <?= e(trans('mercator.messaging::lang.send.button')) ?>
    </button>
</div>
