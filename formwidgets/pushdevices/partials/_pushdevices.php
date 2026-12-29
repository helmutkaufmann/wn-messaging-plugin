<div id="<?= $this->getId('widget') ?>">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(trans('mercator.messaging::lang.devices.name')) ?></th>
                <th><?= e(trans('mercator.messaging::lang.devices.comment')) ?></th>
                <th><?= e(trans('mercator.messaging::lang.devices.added')) ?></th>
                <th><?= e(trans('mercator.messaging::lang.devices.last_used')) ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($devices as $device): ?>
            <tr>
                <td><?= e($device->name) ?></td>
                <td><?= e($device->comment) ?></td>
                <td><?= e($device->created_at?->format('Y-m-d H:i')) ?></td>
                <td><?= e($device->last_used_at?->format('Y-m-d H:i') ?: '-') ?></td>
                <td class="text-right">
                    <button type="button" class="btn btn-default btn-sm oc-icon-trash-o"
                        data-request="<?= $this->getEventHandler('onRemoveDevice') ?>"
                        data-request-data="device_id: <?= (int) $device->id ?>"
                        data-request-confirm="<?= e(trans('mercator.messaging::lang.devices.confirm')) ?>">
                        <?= e(trans('mercator.messaging::lang.devices.remove')) ?>
                    </button>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if ($devices->isEmpty()): ?>
            <tr><td colspan="5"><?= e(trans('mercator.messaging::lang.devices.empty')) ?></td></tr>
        <?php endif ?>
        </tbody>
    </table>

    <div class="row">
        <div class="col-md-3 form-group">
            <label><?= e(trans('mercator.messaging::lang.devices.uses')) ?></label>
            <input type="number" name="pairing_uses" class="form-control" value="1" min="1" max="<?= \Mercator\Messaging\Classes\Push::MAX_DEVICES ?>">
        </div>
        <div class="col-md-9 form-group">
            <label><?= e(trans('mercator.messaging::lang.devices.comment')) ?></label>
            <input type="text" name="pairing_comment" class="form-control" maxlength="255">
        </div>
    </div>

    <button type="button" class="btn btn-primary oc-icon-plus"
        data-request="<?= $this->getEventHandler('onAddDevice') ?>" data-load-indicator="...">
        <?= e(trans('mercator.messaging::lang.devices.add')) ?>
    </button>
    <button type="button" class="btn btn-default oc-icon-refresh"
        data-request="<?= $this->getEventHandler('onRefreshDevices') ?>" data-load-indicator="...">
        <?= e(trans('mercator.messaging::lang.devices.refresh')) ?>
    </button>

    <div id="<?= $this->getId('pairing') ?>" style="margin-top:20px"></div>
</div>
