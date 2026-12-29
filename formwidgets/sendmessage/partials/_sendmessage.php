<?php $id = $this->getId('widget') ?>
<div id="<?= $id ?>" data-send-message data-send-refresh="<?= $this->getEventHandler('onRefreshRecipients') ?>">
    <div class="form-group field-checkboxlist">
        <label><?= e(trans('mercator.messaging::lang.send.method')) ?></label>
        <div class="field-checkboxlist-inner">
            <?php foreach (['telegram' => 'Telegram', 'ntfy' => 'ntfy', 'webpush' => 'Web Push'] as $value => $label): ?>
                <div class="checkbox custom-checkbox">
                    <input type="checkbox" id="<?= $id ?>-<?= $value ?>" name="send_channels[]" value="<?= $value ?>" <?= in_array($value, $channels) ? 'checked' : '' ?>>
                    <label for="<?= $id ?>-<?= $value ?>"><?= $label ?></label>
                </div>
            <?php endforeach ?>
        </div>
    </div>

    <?php foreach (['telegram' => 'chats', 'ntfy' => 'topics'] as $method => $key): ?>
        <div class="form-group" data-send-for="<?= $method ?>" <?= in_array($method, $channels) ? '' : 'style="display:none"' ?>>
            <label><?= e(trans('mercator.messaging::lang.send.' . $key)) ?></label>
            <input type="text" name="send_to_<?= $method ?>" class="form-control">
            <p class="help-block"><?= e(trans('mercator.messaging::lang.send.' . $key . '_comment')) ?></p>
        </div>
    <?php endforeach ?>

    <div class="form-group field-checkboxlist">
        <label><?= e(trans('mercator.messaging::lang.send.devices')) ?></label>
        <input type="search" class="form-control" data-send-search autocomplete="off" style="margin-bottom:8px"
            placeholder="<?= e(trans('mercator.messaging::lang.send.search')) ?>" aria-label="<?= e(trans('mercator.messaging::lang.send.search')) ?>">
        <div id="<?= $this->getId('recipients') ?>">
            <?= $this->makePartial('recipients', ['devices' => $devices, 'ticked' => [], 'all' => false]) ?>
        </div>
    </div>

    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.send.title')) ?></label>
        <input type="text" name="send_title" class="form-control" maxlength="100">
    </div>

    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.log.message')) ?></label>
        <textarea name="send_message" class="form-control" rows="4" maxlength="20000"></textarea>
    </div>

    <div class="form-group">
        <label><?= e(trans('mercator.messaging::lang.send.link')) ?></label>
        <input type="text" name="send_url" class="form-control" maxlength="1000" inputmode="url" autocomplete="off">
        <p class="help-block"><?= e(trans('mercator.messaging::lang.send.link_comment')) ?></p>
    </div>

    <button type="button" class="btn btn-primary oc-icon-paper-plane"
        data-request="<?= $this->getEventHandler('onSendMessage') ?>" data-request-flash data-load-indicator="...">
        <?= e(trans('mercator.messaging::lang.send.button')) ?>
    </button>
</div>
