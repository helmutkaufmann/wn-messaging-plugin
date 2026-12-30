<?php

namespace Mercator\Messaging;

use Event;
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
            'iconSvg'     => 'plugins/mercator/messaging/assets/images/icon.svg',
        ];
    }

    public function boot(): void
    {
        Event::listen('backend.form.extendFieldsBefore', function ($form) {
            if ($form->model instanceof Models\Settings && isset($form->tabs['fields'])) {
                $form->tabs['fields'] = Models\Settings::orderTabs($form->tabs['fields'], Messenger::defaultChannels());
                $form->getController()->addJs('/plugins/mercator/messaging/assets/js/settings-tab.js', 'Mercator.Messaging');
            }
        });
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
        ];
    }

    public function registerFormWidgets(): array
    {
        return [
            FormWidgets\PushDevices::class => 'mercator_messaging_devices',
            FormWidgets\MessageLog::class  => 'mercator_messaging_log',
            FormWidgets\SendMessage::class => 'mercator_messaging_send',
        ];
    }

    public function registerMarkupTags(): array
    {
        return [
            'functions' => [
                'sendMessage' => function ($text, $channel = null, $to = null, $title = null, $url = null) {
                    Messenger::queue($text, compact('channel', 'to', 'title', 'url'));
                    return '';
                },
            ],
        ];
    }
}
