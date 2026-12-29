<?php

namespace Mercator\Messaging\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Flash;
use Mercator\Messaging\Classes\Channels\TelegramChannel;
use Mercator\Messaging\Classes\Messenger;
use System\Classes\SettingsManager;

class Log extends Controller
{
    public $implement = [\Backend\Behaviors\ListController::class];

    public $listConfig = 'config_list.yaml';

    public $requiredPermissions = ['mercator.messaging.manage'];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Winter.System', 'system', 'settings');
        SettingsManager::setContext('Mercator.Messaging', 'log');
    }

    public function onTest()
    {
        $channel = isset(Messenger::CHANNELS[post('channel')]) ? post('channel') : 'telegram';

        if (Messenger::send('Test message from ' . url('/'), ['channel' => $channel])) {
            Flash::success(trans('mercator.messaging::lang.log.test_ok'));
        } else {
            Flash::error(trans('mercator.messaging::lang.log.test_failed'));
        }

        return $this->listRefresh();
    }

    public function onFindChats()
    {
        try {
            $chats = (new TelegramChannel())->chats();
        } catch (\Throwable $e) {
            throw new \ApplicationException(preg_replace('/\d{6,}:[\w-]{30,}/', '<token>', $e->getMessage()));
        }

        $lines = [];
        foreach ($chats as $id => $title) {
            $lines[] = "$title: $id";
        }

        Flash::info($lines ? implode(' | ', $lines) : trans('mercator.messaging::lang.log.no_chats'));
    }
}
