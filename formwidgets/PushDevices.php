<?php

namespace Mercator\Messaging\FormWidgets;

use Backend\Classes\FormField;
use Backend\Classes\FormWidgetBase;
use Mercator\Messaging\Classes\Push;
use Mercator\Messaging\Models\Device;
use Minishlink\WebPush\VAPID;

/**
 * The devices that receive Web Push, with adding and removing, inside the settings form.
 */
class PushDevices extends FormWidgetBase
{
    protected $defaultAlias = 'pushdevices';

    protected function loadAssets()
    {
        $this->addCss('css/pushdevices.css');
        $this->addJs('js/pushdevices.js');
    }

    public function render()
    {
        // Before the key fields are drawn, so that they show the keys
        if (class_exists(VAPID::class)) {
            Push::keys();
        }

        return $this->makePartial('pushdevices', ['devices' => Device::orderBy('name')->get()]);
    }

    public function onAddDevice()
    {
        $uses = max(1, min(Push::MAX_DEVICES, (int) post('pairing_uses', 1)));
        $url = Push::pairingUrl($uses, post('pairing_comment'));
        $qr = null;

        if (class_exists(\Endroid\QrCode\Builder\Builder::class)) {
            $qr = (new \Endroid\QrCode\Builder\Builder(
                writer: new \Endroid\QrCode\Writer\SvgWriter(),
                data: $url,
                size: 240
            ))->build()->getDataUri();
        }

        return ['#' . $this->getId('pairing') => $this->makePartial('pairing', [
            'url'   => $url,
            'qr'    => $qr,
            'uses'  => $uses,
        ])];
    }

    public function onRemoveDevice()
    {
        Device::where('id', (int) post('device_id'))->delete();

        return ['#' . $this->getId('widget') => $this->render()];
    }

    public function onRemoveInactive()
    {
        Device::inactive()->delete();

        return ['#' . $this->getId('widget') => $this->render()];
    }

    public function onRefreshDevices()
    {
        return ['#' . $this->getId('widget') => $this->render()];
    }

    public function getSaveValue($value)
    {
        return FormField::NO_SAVE_DATA;
    }
}
