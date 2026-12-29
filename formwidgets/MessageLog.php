<?php

namespace Mercator\Messaging\FormWidgets;

use ApplicationException;
use Backend\Classes\FormField;
use Backend\Classes\FormWidgetBase;
use Flash;
use Mercator\Messaging\Classes\Channels\TelegramChannel;
use Mercator\Messaging\Classes\Messenger;
use Mercator\Messaging\Models\Log;

/**
 * The latest messages and the test buttons, inside the settings form.
 */
class MessageLog extends FormWidgetBase
{
    public const ROWS = 50;

    protected $defaultAlias = 'messagelog';

    public function render()
    {
        return $this->makePartial('messagelog', [
            'entries' => Log::orderByDesc('id')->limit(static::ROWS)->get(),
        ]);
    }

    public function onTest()
    {
        $channel = isset(Messenger::CHANNELS[post('channel')]) ? post('channel') : 'telegram';

        Messenger::$errors = [];

        if (Messenger::send('Test message from ' . url('/'), ['channel' => $channel])) {
            Flash::success(trans('mercator.messaging::lang.log.test_ok'));
        } else {
            Flash::error(trans('mercator.messaging::lang.log.send_failed', ['reason' => implode(' | ', array_unique(Messenger::$errors))]));
        }

        return $this->onRefreshLog();
    }

    public function onFindChats()
    {
        try {
            $chats = (new TelegramChannel())->chats();
        } catch (\Throwable $e) {
            throw new ApplicationException(preg_replace('/\d{6,}:[\w-]{30,}/', '<token>', $e->getMessage()));
        }

        $lines = [];
        foreach ($chats as $id => $title) {
            $lines[] = "$title: $id";
        }

        Flash::info($lines ? implode(' | ', $lines) : trans('mercator.messaging::lang.log.no_chats'));
    }

    /** Deletes all entries, not only the ones shown. */
    public function onClearLog()
    {
        Log::query()->delete();
        Flash::success(trans('mercator.messaging::lang.log.cleared'));

        return $this->onRefreshLog();
    }

    public function onRefreshLog()
    {
        return ['#' . $this->getId('widget') => $this->render()];
    }

    public function getSaveValue($value)
    {
        return FormField::NO_SAVE_DATA;
    }
}
