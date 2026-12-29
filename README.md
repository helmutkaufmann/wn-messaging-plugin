# Mercator.Messaging

Sends messages by Telegram or [ntfy](https://ntfy.sh), from Twig or PHP, and keeps a log.

## Settings

Backend: Settings > Messaging settings. Empty fields are taken from `.env`:

    MESSAGING_CHANNEL=telegram     # default method: telegram or ntfy
    TELEGRAM_BOT=     TELEGRAM_CHAT=
    NTFY_SERVER=      NTFY_TOPIC=      NTFY_TOKEN=

## Getting the access data

### Telegram: bot token and chat ID

1. In Telegram, message **@BotFather**, send `/newbot` and follow the prompts. The answer contains the
   **token**, like `123456789:AA...`. For an existing bot: `/mybots`, choose it, **API Token**.
2. Choose where messages should go:
   - **yourself:** open a chat with your bot and press *Start*;
   - **a group:** add the bot to it, then send `/start@yourbotname` there;
   - **a channel:** add the bot as an administrator, then post something.
3. Save the token in the settings, then open *Settings > Message log* and press **Find my chats**.
   It lists the chats with their IDs. Group and channel IDs are negative numbers.

Without the backend, open `https://api.telegram.org/bot<TOKEN>/getUpdates` and look for
`"chat":{"id":...}` (note that this puts the token into your browser history). An empty result means
the bot has not seen a message recently: send another one. It also stays empty if the bot has a
webhook set.

### ntfy: server, topic and token

1. Install the **ntfy** app (App Store, Google Play or F-Droid).
2. Invent a **topic**. It needs no registration. On the public server anyone who knows the name can
   read and write it, so use a long random one, for example from `openssl rand -hex 16`.
3. In the app, subscribe to that topic, and put the same name into the settings.
4. **Token** (optional): needed only for protected topics. On ntfy.sh, create an account and then
   *Account > Access tokens*. On your own server: `ntfy token add <user>`.
5. **Server:** leave empty for `https://ntfy.sh`, or give the address of your own server. ntfy is a
   program that has to run all the time, so it needs a VPS or similar, not PHP shared hosting. For
   instant notifications on iPhones, a self-hosted server needs
   `upstream-base-url: "https://ntfy.sh"`.

## Twig

```twig
{{ sendMessage('Hello') }}                          {# default method and recipient #}
{{ sendMessage('Hello', 'ntfy', 'my-topic') }}
```

Messages from Twig are sent after the page has been delivered. Anyone who can edit
templates can send any text to any chat the bot can reach.

The `telegram`, `telegramIP` and `telegramChats` functions remain in Mercator.TwigExt, with its own settings.

## PHP

```php
use Mercator\Messaging\Classes\Messenger;

Messenger::send('Hello', ['channel' => 'telegram', 'to' => '-100123']);  // now
Messenger::queue('Hello');                                              // after the response
```
