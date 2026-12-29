<?php

namespace Mercator\Messaging\Models;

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
}
