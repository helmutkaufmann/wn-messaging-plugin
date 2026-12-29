<?php

namespace Mercator\Messaging\FormWidgets;

use ApplicationException;
use Backend\Classes\FormField;
use Backend\Classes\FormWidgetBase;
use Flash;
use Mercator\Messaging\Classes\Messenger;
use Mercator\Messaging\Models\Device;

/**
 * Writing a message to one, several or all recipients, inside the settings form.
 */
class SendMessage extends FormWidgetBase
{
    protected $defaultAlias = 'sendmessage';

    protected function loadAssets()
    {
        $this->addJs('js/sendmessage.js');
    }

    public function render()
    {
        return $this->makePartial('sendmessage', [
            'devices' => Device::orderBy('name')->get(),
            'channels' => Messenger::defaultChannels(),
        ]);
    }

    /** Devices may have come or gone since the page was loaded. */
    public function onRefreshRecipients()
    {
        return ['#' . $this->getId('recipients') => $this->makePartial('recipients', [
            'devices' => Device::orderBy('name')->get(),
            'ticked'  => array_map('intval', (array) post('send_devices')),
            'all'     => (bool) post('send_all'),
        ])];
    }

    public function onSendMessage()
    {
        $channels = array_values(array_intersect(array_keys(Messenger::CHANNELS), (array) post('send_channels')));
        $text = trim((string) post('send_message'));

        // A ticked device counts, even if the method itself was not ticked
        if ((post('send_all') || post('send_devices')) && !in_array('webpush', $channels)) {
            $channels[] = 'webpush';
        }

        if (!$channels) {
            throw new ApplicationException(trans('mercator.messaging::lang.send.no_method'));
        }
        if ($text === '') {
            throw new ApplicationException(trans('mercator.messaging::lang.send.no_text'));
        }

        $to = [];

        foreach ($channels as $channel) {
            if ($channel === 'webpush') {
                $to[$channel] = post('send_all')
                    ? 'all'
                    : array_map(fn ($id) => 'id:' . (int) $id, (array) post('send_devices'));

                // Nothing ticked must never mean everybody
                if (!$to[$channel]) {
                    throw new ApplicationException(trans('mercator.messaging::lang.send.no_device'));
                }
                continue;
            }

            // Empty means the default chat or topic
            if ($list = array_values(array_filter(array_map('trim', explode(',', (string) post('send_to_' . $channel))), 'strlen'))) {
                $to[$channel] = $list;
            }
        }

        Messenger::$errors = [];

        if (Messenger::send($text, [
            'channel' => $channels,
            'to'      => $to ?: null,
            'title'   => trim((string) post('send_title')) ?: null,
            'url'     => trim((string) post('send_url')) ?: null,
        ])) {
            Flash::success(trans('mercator.messaging::lang.send.sent'));
        } else {
            Flash::error(trans('mercator.messaging::lang.log.send_failed', ['reason' => implode(' | ', array_unique(Messenger::$errors))]));
        }
    }

    public function getSaveValue($value)
    {
        return FormField::NO_SAVE_DATA;
    }
}
