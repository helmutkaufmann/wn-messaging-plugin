<p align="center">
  <img src="docs/banner.png" width="100%" alt="Mercator.Messaging: Telegram, ntfy and Web Push for Winter CMS">
</p>

<p align="center">
  Send messages from Twig, PHP or the backend of <a href="https://wintercms.com">Winter CMS</a>.
</p>

## Features

- **Three methods:** Telegram bot, [ntfy](https://ntfy.sh) and Web Push straight to your own phones and computers.
- **One command:** `{{ sendMessage('Hello') }}` in Twig, `Messenger::send('Hello')` in PHP.
- **One, several or all** recipients, with device groups for Web Push, and several methods at once.
- **Inbox** on the phone or computer: the Web Push app, with its own icon and name, lists what it received
  and shows the number of unread messages on its icon.
- **Long messages** are sent in parts.
- **Dead devices** are found by delivery receipts.
- **Backend:** all settings, device registration by QR code, a form for writing messages and a log.
- **No cron and no worker:** messages from Twig are sent after the page has been delivered, so it runs on shared hosting.

Other methods, such as Slack, Microsoft Teams, Discord or Mattermost, are not included but could be added on demand.

![Log tab: test buttons and the latest messages](docs/log.png)

## Versions

Releases are tagged `00.50.00` onwards; the last two digits go up with every push.

Tests, from the project root and from the plugin folder:

```bash
php plugins/mercator/messaging/tests/messaging.php
```

```bash
node tests/app.js
```

## Installation

```bash
composer require mercator/wn-messaging-plugin:dev-main
```

```bash
php artisan winter:up
```

To update: `composer update mercator/wn-messaging-plugin --with-dependencies`, then `php artisan winter:up`.

Requires PHP 8.2 or later. Web Push also needs the PHP extensions `curl`, `mbstring` and `openssl`, and a
site served over HTTPS. Access to the settings is given by the permission *Manage messaging*.

## Configuration

Backend: Settings > Messaging. Empty fields are taken from `.env`. Copy these lines and fill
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
MESSAGING_WEBPUSH_APP_NAME=
```

- `MESSAGING_CHANNEL`: default method, `telegram` (if empty), `ntfy` or `webpush`.
- `MESSAGING_NTFY_SERVER`: `https://ntfy.sh` if empty.
- Web Push keys: leave empty, they are made automatically.
- `MESSAGING_WEBPUSH_SUBJECT`: a `mailto:` or `https:` contact for the push services. If empty, the site
  address, or a placeholder on a local site (`.test`, `.localhost`), which Apple would refuse.
- `MESSAGING_WEBPUSH_APP_NAME`: what the app on the devices is called; if empty, the domain name without its ending
  (*Mercator* for `mercator.li`). See
  [The app on the device](#the-app-on-the-device).
- If the two Telegram lines are empty, `TELEGRAM_BOT` and `TELEGRAM_CHAT` are used.

## Getting the access data

### Telegram: bot token and chat ID

1. In Telegram, message **@BotFather**, send `/newbot` and follow the prompts. The answer contains the
   **token**, like `123456789:AA...`. For an existing bot: `/mybots`, choose it, **API Token**.
2. Choose where messages should go:
   - **yourself:** open a chat with your bot and press *Start*;
   - **a group:** add the bot to it, then send `/start@yourbotname` there;
   - **a channel:** add the bot as an administrator, then post something.
3. Save the token in the settings, then open *Settings > Messaging > Log* and press **Find my chats**.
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

1. In the backend open *Settings > Messaging > Web Push* and press **Create code**. Empty keys are made
   automatically. If the public key changes, all devices are removed and have to be added again.
2. Scan the code, or open the link, on the device. It adds one device, or as many as set under
   *Devices per code* (at most 10), within an hour. The *Comment* is saved with each of them.
   - **Android:** open it in Chrome and press *Allow notifications*.
   - **iPhone/iPad** (iOS 16.4 or later): open it in Safari, tap *Share*, *Add to Home Screen*,
     open the new icon and press *Allow notifications* there.

   Give the device a name, for example *Anna's iPhone*. It is required and is what `to` refers to.
   Afterwards close the app and open it once more to start receiving messages.
3. Press **Test Web Push** on the *Log* tab.

![Web Push tab: QR code to add a device, and the registered devices](docs/web-push.png)

`sendMessage('text', 'webpush')` goes to all devices, `sendMessage('text', 'webpush', 'iPhone')`
to those with that name. Devices are removed automatically when their subscription ends.

### Replaced subscriptions

A browser can replace a device's subscription. The app then registers the new one by itself, when the
browser reports it or when the app is next opened. It proves who it is with the old address, which only
the device and the site know. A device removed by hand stays removed; one removed because its
subscription ended can return within 30 days, unless the site's cache was cleared meanwhile.

### Deleted devices

A push service reports a deleted device as gone when a message is sent to it, and the plugin then
removes it. That report can be late, so each device also confirms what it receives: the list shows
**Last message** (handed to the push service) and **Last received** (confirmed by the device). A device
that has not confirmed for 30 days since an unanswered message is marked *inactive*, and **Remove
inactive** deletes all of them. Nothing is removed automatically for this, as a phone that is only
switched off looks the same.

## Several methods at once

```twig
{{ sendMessage('Hello', ['telegram', 'webpush']) }}
{{ sendMessage('Hello', ['telegram', 'webpush'], {telegram: '-1001234567890', webpush: 'iPhone'}) }}
```

Because a chat ID, a topic and a device name are different things, recipients for several methods are
given per method; a method not named uses its default (for Web Push: all devices). In `.env` several
default methods are separated by commas: `MESSAGING_CHANNEL=telegram,webpush`.

On the settings page the preferred method's tab comes right after *General* and is the one open.

## The app on the device

<p align="center">
  <img src="docs/app.png" width="320" alt="The app: messages grouped by day, with titles in bold, a long one folded, and a switch for light and dark">
</p>

The app keeps the messages it receives, the latest 500, in its own storage: nothing is read from the
site, and no login is needed. Removing the app removes the messages too. Messages received before the
inbox existed are not listed. Messages go one way: a device cannot reply.

- Messages are grouped by day. New ones have a dot.
- A title given to a message is its heading, in bold.
- A message longer than five lines shows its first three; touching it, or **More**, opens it.
- With more than eight messages a search field appears.
- Web addresses in a message can be tapped: with `http://`, `https://` or `www.`, or a plain domain with
  a common ending such as `.li`, `.ch` or `.com`. Email addresses stay text.
- One message is deleted with its bin, all of them with the icon at the top (after a question). Either
  way, **Undo** at the bottom brings them back for a few seconds.
- Holding a message for half a second and letting go copies its title and text (touch screens). On
  such screens text cannot be selected by hand instead.
- The switch at the bottom chooses **Auto** (as the device), **Light** or **Dark**.
- The number on the app's icon counts what arrived since the app was last open (iOS 16.4 or later, and
  other systems that support it). On an iPhone *Settings > Notifications > your app > Badges* has to be on,
  and a Focus such as *Sleep* can hide the number.
- In the list, web addresses, email addresses and phone numbers (starting with + or 0) can be tapped.
- A tap on a notification without a link of its own opens this list.

**Name.** Set *Settings > Messaging > Web Push > App name*, or `MESSAGING_WEBPUSH_APP_NAME`, to tell the
apps of several sites apart. Set it before adding a device: the icon and name on an iPhone's Home Screen
stay as they were added. Everything else updates itself: a new background script takes over at once, and
the app reloads when it is brought to the front and the site has a newer version.

## Who gets it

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
*Send* tab, with an optional title and link. Tick one or more methods. The devices are always listed, can be searched by name or group,
and ticking one ticks Web Push.

![Send tab: tick the methods and devices, write the message](docs/send.png)

## Twig

```twig
{{ sendMessage(text, channel, to, title, link) }}
```

| Argument | Values | If left out |
|---|---|---|
| `text` | the message | required |
| `channel` | `'telegram'`, `'ntfy'`, `'webpush'`, or a list of them | the default method or methods |
| `to` | one recipient or a list; keyed by method if there are several | default chat or topic; all devices for Web Push |
| `title` | heading of the message | none; a Web Push notification then shows the app's name only |
| `link` | web address, or a path such as `/contact` | tapping a Web Push notification opens the app |

```twig
{# default method and recipient #}
{{ sendMessage('Hello') }}

{# with variables, over two lines #}
{{ sendMessage("Page opened: " ~ this.page.title ~ "\nTime: " ~ "now"|date('d.m.Y H:i')) }}

{# a list of recipients; null keeps the default method #}
{{ sendMessage('Hello', null, ['iPhone', 'iPad']) }}

{# with a title and a page that opens on tapping #}
{{ sendMessage('A new entry has arrived', null, null, 'Contact form', '/backend') }}

{# Web Push: names and groups mixed #}
{{ sendMessage('Server is down', 'webpush', ['iPhone', 'group:office']) }}
```

- The function prints and returns nothing, so Twig cannot tell whether it worked. See the *Log* tab.
- The message is sent after the page has been delivered.
- A call placed directly in a page or layout sends on **every visit**, bots included. Put it behind a condition.
- Anyone who can edit templates can send any text to any chat the bot can reach.

The `telegram`, `telegramIP` and `telegramChats` functions remain in Mercator.TwigExt, with its own settings.

## PHP

```php
use Mercator\Messaging\Classes\Messenger;

// Send now; returns true or false and does not throw
$ok = Messenger::send('Backup finished');

// Send after the response, so the visitor does not wait
Messenger::queue('New registration', ['channel' => 'webpush', 'to' => 'group:office']);
```

| Option | Works with | Meaning |
|---|---|---|
| `channel`, `to` | all | as in Twig |
| `title` | all | heading of the message |
| `url` | all | address that opens on tapping; a path means a page of this site |
| `parse_mode` | Telegram | `'HTML'` or `'MarkdownV2'` |
| `disable_notification` | Telegram | deliver silently |
| `protect_content` | Telegram | block forwarding and saving |
| `link_preview_options` | Telegram | control the link preview |
| `token` | Telegram | use another bot |

```php
Messenger::send('Open the new entry', [
    'channel' => 'webpush',
    'to'      => ['iPhone', 'group:office'],
    'title'   => 'New form entry',
    'url'     => url('/backend'),
]);

Messenger::send('<b>Error</b> in the import', [
    'channel'    => 'telegram',
    'parse_mode' => 'HTML',
]);
```

Telegram has no heading or link of its own, so there the title is written above the text and the link
below it. With `parse_mode` both are left out, so that the formatting stays yours.

In the code section of a CMS page, for example after a form:

```php
function onContact()
{
    $data = post();
    // validate $data first

    \Mercator\Messaging\Classes\Messenger::queue('Message from ' . $data['name']);
}
```

With a list of several Telegram chats or ntfy topics, `send` returns `true` only if every one succeeded.
In queue jobs and other long-running processes use `send`, not `queue`.

## Encryption

Only Web Push is encrypted end to end. The plugin adds **no encryption of its own** to the other methods.

| Method | On the way | Who can read the content in between |
|---|---|---|
| Web Push | encrypted end to end | nobody: Apple, Google or Mozilla only pass it on |
| Telegram | HTTPS | Telegram. Bot messages cannot use secret chats and stay on Telegram's servers |
| ntfy | HTTPS, if the server address uses it | the server's operator, and anyone who knows an unprotected topic |

- **ntfy topics:** on a public server the topic name works like a password. Use a long random one, or protect the
  topic with a token or your own server.
- **Confidential content** (personal data, contact form entries): send it by Web Push only, or send just a short
  notice by Telegram and ntfy.
- **The message log** keeps the text unencrypted in the site's database for the number of days you set.
- **On the device** the app keeps the received messages, and notifications may show on the lock screen.

## Log

The *Log* tab lists the latest 50 messages. Entries are removed after the number of days set under
*General* (30 by default); **Delete log** removes all of them at once.

## Long messages

| Method | Limit of one message | A longer text |
|---|---|---|
| Telegram | 4096 characters (most emoji count twice) | is sent in up to 5 parts |
| Telegram with `parse_mode` | 4096 characters | is not split, so that formatting stays intact; Telegram rejects it |
| ntfy | 4096 bytes | is sent in up to 5 parts |
| Web Push | about 3000 characters, title 100 | is sent in up to 10 parts, which the app joins into one message, marked *(3 parts)*; the phone still notifies once per part |

Parts break at a line end or a space where possible. A text needing more parts than this is not sent at all.
If a part fails after others went out, those have already arrived, and the recipient gets a short note, *Message incomplete: only 1 of 3 parts
could be sent*, as far as sending still works, and the log shows the message as not delivered, with the same words.

## License

[MIT](LICENSE), © 2026 Helmut Kaufmann (software@mercator.li). The copyright notice and the author's name
must be retained in all copies and modified versions.
