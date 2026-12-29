# Mercator.Messaging

Sends messages by Telegram, [ntfy](https://ntfy.sh) or Web Push, from Twig or PHP, and keeps a log.

## Settings

Backend: Settings > Messaging settings. Empty fields are taken from `.env`. Copy these lines and fill
in what you need; empty ones change nothing:

```dotenv
MESSAGING_CHANNEL=
MESSAGING_TELEGRAM_BOT=
MESSAGING_TELEGRAM_CHAT=
MESSAGING_NTFY_SERVER=
MESSAGING_NTFY_TOPIC=
MESSAGING_NTFY_TOKEN=
MESSAGING_WEBPUSH_PUBLIC_KEY=
MESSAGING_WEBPUSH_PRIVATE_KEY=
MESSAGING_WEBPUSH_SUBJECT=
```

- `MESSAGING_CHANNEL`: default method, `telegram` (if empty), `ntfy` or `webpush`.
- `MESSAGING_NTFY_SERVER`: `https://ntfy.sh` if empty.
- Web Push keys: leave empty, they are made automatically.
- If the two Telegram lines are empty, `TELEGRAM_BOT` and `TELEGRAM_CHAT` are used.

## Getting the access data

### Telegram: bot token and chat ID

1. In Telegram, message **@BotFather**, send `/newbot` and follow the prompts. The answer contains the
   **token**, like `123456789:AA...`. For an existing bot: `/mybots`, choose it, **API Token**.
2. Choose where messages should go:
   - **yourself:** open a chat with your bot and press *Start*;
   - **a group:** add the bot to it, then send `/start@yourbotname` there;
   - **a channel:** add the bot as an administrator, then post something.
3. Save the token in the settings, then open *Settings > Messaging settings > Log* and press **Find my chats**.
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

### Web Push: your own devices

No account and no app of a third party: the site sends to the browser. Apple's and Google's push
services carry the message but cannot read it. The site has to be reachable over HTTPS.

1. In the backend open *Settings > Messaging settings > Web Push* and press **Add a device**. Empty keys are made
   automatically. If the public key changes, all devices are removed and have to be added again.
2. Scan the code, or open the link, on the device. It adds one device, or as many as set under
   *Devices per code* (at most 10), within an hour. The *Comment* is saved with each of them.
   - **Android:** open it in Chrome and press *Allow notifications*.
   - **iPhone/iPad** (iOS 16.4 or later): open it in Safari, tap *Share*, *Add to Home Screen*,
     open the new icon and press *Allow notifications* there.
3. Press **Test Web Push** on the *Log* tab.

`sendMessage('text', 'webpush')` goes to all devices, `sendMessage('text', 'webpush', 'iPhone')`
to those with that name. Devices are removed automatically when their subscription ends.

### Who gets it

The recipient is one value or a list:

```twig
{{ sendMessage('Hello', 'telegram', ['-1001234567890', '123456789']) }}
{{ sendMessage('Hello', 'ntfy', ['family', 'office']) }}
{{ sendMessage('Hello', 'webpush', ['iPhone', 'group:office']) }}
{{ sendMessage('Hello', 'webpush', 'all') }}
```

| Method | One | Selection | All |
|---|---|---|---|
| Telegram | chat ID | list of chat IDs | not possible: a bot cannot list who uses it. Use a group or channel. |
| ntfy | topic | list of topics | not possible: use a shared topic. |
| Web Push | device name | list of names and `group:<comment>` | `all`, or no recipient |

A group is the *Comment / group* given when the device was added. An empty list sends nothing. If one
name in a Web Push list matches no device, nothing is sent. The same can be done in the backend on the
*Send* tab.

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
