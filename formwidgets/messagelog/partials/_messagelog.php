<div id="<?= $this->getId('widget') ?>">
    <?php foreach (['telegram' => 'icon-paper-plane', 'ntfy' => 'icon-bell', 'webpush' => 'icon-mobile'] as $channel => $icon): ?>
        <button type="button" class="btn btn-default oc-<?= $icon ?>"
            data-request="<?= $this->getEventHandler('onTest') ?>"
            data-request-data="channel: '<?= $channel ?>'" data-request-flash data-load-indicator="...">
            <?= e(trans('mercator.messaging::lang.log.test_' . $channel)) ?>
        </button>
    <?php endforeach ?>
    <button type="button" class="btn btn-default oc-icon-search"
        data-request="<?= $this->getEventHandler('onFindChats') ?>" data-request-flash data-load-indicator="...">
        <?= e(trans('mercator.messaging::lang.log.find_chats')) ?>
    </button>
    <button type="button" class="btn btn-default oc-icon-refresh"
        data-request="<?= $this->getEventHandler('onRefreshLog') ?>" data-load-indicator="...">
        <?= e(trans('mercator.messaging::lang.devices.refresh')) ?>
    </button>

    <?php if ($entries->isNotEmpty()): ?>
        <button type="button" class="btn btn-default oc-icon-trash"
            data-request="<?= $this->getEventHandler('onClearLog') ?>" data-request-flash data-load-indicator="..."
            data-request-confirm="<?= e(trans('mercator.messaging::lang.log.clear_confirm')) ?>">
            <?= e(trans('mercator.messaging::lang.log.clear')) ?>
        </button>
    <?php endif ?>

    <table class="table" style="margin-top:15px">
        <thead>
            <tr>
                <?php foreach (['sent_at', 'channel', 'recipient', 'message', 'success', 'error'] as $column): ?>
                    <th><?= e(trans('mercator.messaging::lang.log.' . $column)) ?></th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($entries as $entry): ?>
            <tr>
                <td style="white-space:nowrap"><?= e($entry->created_at?->format('Y-m-d H:i')) ?></td>
                <td><?= e($entry->channel) ?></td>
                <td><?= e($entry->recipient) ?></td>
                <td style="white-space:pre-wrap;word-break:break-word"><?= e($entry->message) ?></td>
                <td><i class="<?= $entry->success ? 'icon-check text-success' : 'icon-times text-danger' ?>"></i></td>
                <td style="word-break:break-word"><?= e($entry->error) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if ($entries->isEmpty()): ?>
            <tr><td colspan="6"><?= e(trans('mercator.messaging::lang.log.empty')) ?></td></tr>
        <?php endif ?>
        </tbody>
    </table>
</div>
