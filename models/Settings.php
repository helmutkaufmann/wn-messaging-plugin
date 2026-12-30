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

    /** The tabs of the preferred methods come right after General; the others keep their order. */
    public static function orderTabs(array $fields, array $channels): array
    {
        $tabs = ['telegram' => 'Telegram', 'ntfy' => 'ntfy', 'webpush' => 'Web Push'];
        $first = ['General'];

        foreach ($channels as $channel) {
            if (isset($tabs[$channel])) {
                $first[] = $tabs[$channel];
            }
        }

        $rank = array_flip($first);
        $last = count($first);
        uasort($fields, fn ($a, $b) => ($rank[$a['tab'] ?? ''] ?? $last) <=> ($rank[$b['tab'] ?? ''] ?? $last));

        return $fields;
    }

    /** Makes emptied keys anew and drops devices of a replaced key. */
    public function afterSave()
    {
        if (class_exists(VAPID::class)) {
            Push::keys();
        }
    }
}
