<?php

namespace Mercator\Messaging\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Flash;
use Mercator\Messaging\Classes\Push;
use Mercator\Messaging\Models\Device;
use System\Classes\SettingsManager;

class Devices extends Controller
{
    public $implement = [\Backend\Behaviors\ListController::class];

    public $listConfig = 'config_list.yaml';

    public $requiredPermissions = ['mercator.messaging.manage'];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Winter.System', 'system', 'settings');
        SettingsManager::setContext('Mercator.Messaging', 'devices');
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

        return ['#messaging-pairing' => $this->makePartial('pairing', ['url' => $url, 'qr' => $qr])];
    }

    public function onRemove()
    {
        if ($ids = array_filter((array) post('checked'))) {
            Device::whereIn('id', $ids)->delete();
            Flash::success(trans('mercator.messaging::lang.devices.removed'));
        }

        return $this->listRefresh();
    }
}
