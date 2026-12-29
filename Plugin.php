<?php

namespace Mercator\Messaging;

use Backend;
use Mercator\Messaging\Classes\Messenger;
use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function pluginDetails(): array
    {
        return [
            'name'        => 'mercator.messaging::lang.plugin.name',
            'description' => 'mercator.messaging::lang.plugin.description',
            'author'      => 'Helmut Kaufmann',
            'icon'        => 'icon-paper-plane',
        ];
    }

    public function registerPermissions(): array
    {
        return [
            'mercator.messaging.manage' => [
                'tab'   => 'mercator.messaging::lang.plugin.name',
                'label' => 'mercator.messaging::lang.permission',
            ],
        ];
    }

    public function registerSettings(): array
    {
        return [
            'settings' => [
                'label'       => 'mercator.messaging::lang.settings.label',
                'description' => 'mercator.messaging::lang.settings.description',
                'category'    => 'mercator',
                'icon'        => 'icon-paper-plane',
                'class'       => Models\Settings::class,
                'permissions' => ['mercator.messaging.manage'],
                'order'       => 500,
            ],
            'devices' => [
                'label'       => 'mercator.messaging::lang.devices.label',
                'description' => 'mercator.messaging::lang.devices.description',
                'category'    => 'mercator',
                'icon'        => 'icon-mobile',
                'url'         => Backend::url('mercator/messaging/devices'),
                'permissions' => ['mercator.messaging.manage'],
                'order'       => 501,
            ],
            'log' => [
                'label'       => 'mercator.messaging::lang.log.label',
                'description' => 'mercator.messaging::lang.log.description',
                'category'    => 'mercator',
                'icon'        => 'icon-list',
                'url'         => Backend::url('mercator/messaging/log'),
                'permissions' => ['mercator.messaging.manage'],
                'order'       => 502,
            ],
        ];
    }

    public function registerMarkupTags(): array
    {
        return [
            'functions' => [
                'sendMessage' => function ($text, $channel = null, $to = null) {
                    Messenger::queue($text, ['channel' => $channel, 'to' => $to]);
                    return '';
                },
            ],
        ];
    }
}
