<?php $t = fn ($key, $data = []) => e(trans('mercator.messaging::lang.devices.' . $key, $data)) ?>
<div id="<?= $this->getId('widget') ?>">

    <div class="mm-card">
        <div class="mm-card-head">
            <div>
                <h5><?= $t('add_title') ?></h5>
                <p><?= $t('add_text') ?></p>
            </div>
        </div>
        <div class="mm-card-body">
            <div class="mm-form">
                <div class="form-group mm-uses">
                    <label><?= $t('uses') ?></label>
                    <input type="number" name="pairing_uses" class="form-control" value="1" min="1" max="<?= \Mercator\Messaging\Classes\Push::MAX_DEVICES ?>">
                </div>
                <div class="form-group mm-comment">
                    <label><?= $t('comment') ?></label>
                    <input type="text" name="pairing_comment" class="form-control" maxlength="255" placeholder="<?= $t('comment_example') ?>">
                </div>
                <button type="button" class="btn btn-primary oc-icon-qrcode"
                    data-request="<?= $this->getEventHandler('onAddDevice') ?>" data-load-indicator="...">
                    <?= $t('add') ?>
                </button>
            </div>
            <div id="<?= $this->getId('pairing') ?>"></div>
        </div>
    </div>

    <div class="mm-card">
        <div class="mm-card-head">
            <h5><?= $t('list_title') ?> (<?= $devices->count() ?>)</h5>
            <div>
                <?php if ($inactive = $devices->filter->isInactive()->count()): ?>
                    <button type="button" class="btn btn-default btn-sm oc-icon-trash-o"
                        data-request="<?= $this->getEventHandler('onRemoveInactive') ?>"
                        data-request-confirm="<?= $t('confirm_inactive', ['count' => $inactive]) ?>">
                        <?= $t('remove_inactive') ?> (<?= $inactive ?>)
                    </button>
                <?php endif ?>
                <button type="button" class="btn btn-default btn-sm oc-icon-refresh"
                    data-request="<?= $this->getEventHandler('onRefreshDevices') ?>" data-load-indicator="...">
                    <?= $t('refresh') ?>
                </button>
            </div>
        </div>
        <?php if ($devices->isEmpty()): ?>
            <div class="mm-empty"><i class="icon-mobile"></i><?= $t('empty') ?></div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th><?= $t('name') ?></th>
                        <th><?= $t('comment') ?></th>
                        <th><?= $t('added') ?></th>
                        <th><?= $t('last_used') ?></th>
                        <th><?= $t('received') ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($devices as $device): ?>
                    <tr>
                        <td>
                            <strong><?= e($device->name) ?></strong>
                            <?php if ($device->isInactive()): ?><span class="mm-group mm-inactive" title="<?= $t('inactive_hint', ['days' => $device::INACTIVE_DAYS]) ?>"><?= $t('inactive') ?></span><?php endif ?>
                        </td>
                        <td><?php if ($device->comment): ?><span class="mm-group"><?= e($device->comment) ?></span><?php endif ?></td>
                        <td><?= e($device->created_at?->format('Y-m-d H:i')) ?></td>
                        <td><?= e($device->last_used_at?->format('Y-m-d H:i') ?: '–') ?></td>
                        <td><?= e($device->received_at?->format('Y-m-d H:i') ?: '–') ?></td>
                        <td class="text-right">
                            <button type="button" class="btn btn-default btn-sm oc-icon-trash-o"
                                title="<?= $t('remove') ?>" aria-label="<?= $t('remove') ?>"
                                data-request="<?= $this->getEventHandler('onRemoveDevice') ?>"
                                data-request-data="device_id: <?= (int) $device->id ?>"
                                data-request-confirm="<?= $t('confirm') ?>"></button>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        <?php endif ?>
    </div>
</div>
