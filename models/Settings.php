<?php

namespace Mercator\Messaging\Models;

use Mercator\Messaging\Classes\Push;
use Minishlink\WebPush\VAPID;
use Model;

class Settings extends Model
{
    public $implement = ['System.Behaviors.SettingsModel'];

    public $settingsCode = 'mercator_messaging_settings';

    public $settingsFields = 'fields.yaml';

    public function initSettingsData()
    {
        $this->log_days = 30;
    }

    /** Makes emptied keys anew and drops devices of a replaced key. */
    public function afterSave()
    {
        if (class_exists(VAPID::class)) {
            Push::keys();
        }
    }
}
