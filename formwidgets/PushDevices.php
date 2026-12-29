<?php

namespace Mercator\Messaging\FormWidgets;

use Backend\Classes\FormField;
use Backend\Classes\FormWidgetBase;
use Mercator\Messaging\Classes\Push;
use Mercator\Messaging\Models\Device;

/**
 * The devices that receive Web Push, with adding and removing, inside the settings form.
 */
class PushDevices extends FormWidgetBase
{
    protected $defaultAlias = 'pushdevices';

    public function render()
    {
        return $this->makePartial('pushdevices', ['devices' => Device::orderBy('name')->get()]);
    }

    public function onAddDevice()
    {
        $url = Push::pairingUrl();
        $qr = null;

        if (class_exists(\Endroid\QrCode\Builder\Builder::class)) {
            $qr = (new \Endroid\QrCode\Builder\Builder(
                writer: new \Endroid\QrCode\Writer\SvgWriter(),
                data: $url,
                size: 240
            ))->build()->getDataUri();
        }

        return ['#' . $this->getId('pairing') => $this->makePartial('pairing', ['url' => $url, 'qr' => $qr])];
    }

    public function onRemoveDevice()
    {
        Device::where('id', (int) post('device_id'))->delete();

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
