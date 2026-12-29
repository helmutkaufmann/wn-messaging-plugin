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
            'channel' => Messenger::defaultChannel(),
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
        $channel = (string) post('send_channel');
        $text = trim((string) post('send_message'));

        if ($text === '') {
            throw new ApplicationException(trans('mercator.messaging::lang.send.no_text'));
        }

        if ($channel === 'webpush') {
            $to = post('send_all')
                ? 'all'
                : array_map(fn ($id) => 'id:' . (int) $id, (array) post('send_devices'));

            // Nothing ticked must never mean everybody
            if (!$to) {
                throw new ApplicationException(trans('mercator.messaging::lang.send.no_device'));
            }
        } else {
            // Empty means the default chat or topic
            $to = array_values(array_filter(array_map('trim', explode(',', (string) post('send_to_' . $channel))), 'strlen')) ?: null;
        }

        if (Messenger::send($text, ['channel' => $channel, 'to' => $to])) {
            Flash::success(trans('mercator.messaging::lang.send.sent'));
        } else {
            Flash::error(trans('mercator.messaging::lang.log.test_failed'));
        }
    }

    public function getSaveValue($value)
    {
        return FormField::NO_SAVE_DATA;
    }
}
