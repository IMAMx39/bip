<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/art/indigo/banner-dark.png">
        <img src="docs/art/indigo/banner-light.png" alt="Bip, animated toasts, alerts and dialogs for Symfony UX" width="640">
    </picture>
</p>

# Bip

**English** · [Français](README.fr.md)

**The notification layer for Symfony UX apps (Turbo, Live Components, Mercure).**

Your existing `addFlash()` calls become toasts, **without touching your controllers**.

[![Version](https://img.shields.io/packagist/v/imamx95/bip.svg)](https://packagist.org/packages/imamx95/bip)
[![Downloads](https://img.shields.io/packagist/dt/imamx95/bip.svg)](https://packagist.org/packages/imamx95/bip/stats)
[![PHP](https://img.shields.io/packagist/dependency-v/imamx95/bip/php.svg)](https://packagist.org/packages/imamx95/bip)
[![License](https://img.shields.io/packagist/l/imamx95/bip.svg)](LICENSE)
[![CI](https://github.com/IMAMx39/bip/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/IMAMx39/bip/actions/workflows/ci.yml)

**[Live demo: bip-lab.imamdev.fr](https://bip-lab.imamdev.fr/)** · [Documentation](#contents) · [Changelog](CHANGELOG.md)

<picture>
    <source media="(prefers-reduced-motion: reduce)" srcset="docs/images/toasts.png">
    <img src="docs/images/demo.gif" alt="Three demos from Bip Lab: a Turbo Stream adds a row and its toast without a reload, a Live Component action shows a toast, then a Messenger worker pushes an import toast through Mercure whose progress bar fills up before it turns into a success" width="800">
</picture>

## Install in two steps

**1.** Install the bundle (Symfony Flex enables it and registers its Stimulus controllers):

```bash
composer require imamx95/bip
```

**2.** Place the container once in `templates/base.html.twig`, right before `</body>`:

```twig
{{ bip_toaster() }}
```

Your flashes are now toasts. Requires PHP 8.2+, Symfony 7.4 LTS or 8.2+ and AssetMapper;
see [Requirements](#requirements) and the [setup without Flex](#installation).

## Why Bip?

Bip is built for Symfony applications that use Hotwire: toasts follow your Turbo requests,
your Live Components and your background jobs, with PHP, Twig and JavaScript APIs that share the same model.
If you need Laravel support or a wide choice of notification libraries, PHPFlasher is the better fit.

| | Bip | PHPFlasher |
|---|---|---|
| Turbo | Drive, Frames and Streams: toasts from a Turbo Stream response (`ToastStream`, `$this->toastStream()`) | Turbo Drive |
| Toasts from a Live Component action (`LiveToastTrait`) | Yes | Not documented (Livewire on Laravel) |
| Toasts pushed from a Messenger worker or a command (Mercure `ToastPublisher`, `ToastStamp`) | Yes | Not documented |
| Toast updated in place (same `id`, loading → success, `toast.promise()`) | Yes | Not documented |
| Confirmations | Native `<dialog>`, declarative `data-bip-confirm` (also replaces `data-turbo-confirm`) | SweetAlert dialogs |
| Tests | `assertToastDisplayed()` assertions and Web Profiler panel | Not documented |
| Setup | One Twig call: `{{ bip_toaster() }}` | Assets injected automatically into HTML responses |
| Frameworks | Symfony 7.4+ | Symfony 7+ and Laravel 11+ (2.x); PHP 5.3+ and Symfony 2+ with 1.x |
| Look | Built-in toaster; light / dark, Bootstrap 5.3 and Tailwind CSS 4 themes | 4 libraries (Toastr, Noty, Notyf, SweetAlert) and 17 themes |

<sub>PHPFlasher column checked against [php-flasher.io](https://php-flasher.io/) and Packagist (version 2.6.3), December 2026.
"Not documented" means we did not find the feature in its documentation, not that it is impossible.</sub>

Coming from PHPFlasher? The [migration guide](docs/migrating-from-phpflasher.md) maps its API to Bip's.

### What you get

- **Zero migration**: `success`, `error`/`danger`, `warning` and `info`/`notice` flashes are shown as toasts.
- **Physics-based animations** (mass / stiffness / damping spring): an interrupted animation keeps its momentum.
- **In-place morphing**: a toast sent again with the same `id` morphs into the new one (loading → success).
- **Turbo**: works with Turbo Drive, Turbo Frames and Turbo Streams; toasts survive page navigations.
- **Dialogs** built on the native `<dialog>` (focus trap, Escape) and declarative confirmation (`data-bip-confirm`, which also replaces `data-turbo-confirm`).
- **Real time**: toasts pushed from a Messenger worker or a console command (Mercure), and from a `#[LiveAction]`;
  automatic "task done" toast for Messenger messages (`ToastStamp`) and a `bip:toast` command to try it out.
- **Business exceptions**: a rejected business rule is shown as a toast instead of the error page, without `try`/`catch`.
- **Translated** into 7 languages, with automatic error toasts (5xx, 401, 403, offline) and login toasts.
- **Light / dark theme**, Bootstrap 5.3 and Tailwind CSS 4 themes, respects `prefers-reduced-motion`,
  no JS dependency besides Stimulus.

> **Status: 1.4, stable.** The public API follows [semantic versioning](https://semver.org/);
> changes are listed in the [CHANGELOG](CHANGELOG.md).

## Try it: Bip Lab

[Bip Lab](https://github.com/IMAMx39/bip-lab) is a Symfony 8 application that shows Bip in action:
toasts, Turbo Streams, dialogs, confirmations, automatic errors, business exceptions, Mercure,
Live Components, login, settings and tests. Each page shows the code being run on the left and,
on the right, the button to try it.

**Online demo: [bip-lab.imamdev.fr](https://bip-lab.imamdev.fr/)**. Log in as `alice@bip.lab` with the password `demo`
to receive real-time toasts.

To run it on your machine:

```bash
git clone https://github.com/IMAMx39/bip-lab.git && cd bip-lab
composer install
docker compose up -d        # Mercure hub
symfony serve -d
```

Then open http://127.0.0.1:8000. You need PHP 8.4+, Composer, the [Symfony CLI](https://symfony.com/download)
and Docker; the [lab's README](https://github.com/IMAMx39/bip-lab#readme) has the details.

## Contents

- [Install in two steps](#install-in-two-steps)
- [Why Bip?](#why-bip)
- [Try it: Bip Lab](#try-it-bip-lab)
- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Toasts](#toasts): [flashes](#1-existing-flashes), [Toast object](#2-the-toast-object), [Turbo Stream](#3-from-a-turbo-stream-response), [JavaScript](#4-from-javascript)
- [Alerts](#alerts)
- [Dialogs](#dialogs)
- [Confirmations](#confirmations)
- [Real time (Mercure)](#real-time-mercure)
- [Live Components](#live-components)
- [Automatic errors](#automatic-errors)
- [Business exceptions](#business-exceptions)
- [Login and security](#login-and-security)
- [Sound and vibration](#sound-and-vibration)
- [Recipes](#recipes)
- [Translation](#translation)
- [Tests](#tests)
- [Profiler](#profiler)
- [Configuration](#configuration)
- [Customizing the look](#customizing-the-look)
- [How it works](#how-it-works)
- [Contributing](#contributing)

## Requirements

| | Version |
|---|---|
| PHP | 8.2 or later (8.4 or later with Symfony 8) |
| Symfony | 7.4 LTS or 8.2+ |
| Symfony UX | StimulusBundle and TwigComponent 2.20 or later, or 3.x |
| Assets | AssetMapper |
| Turbo | optional (`symfony/ux-turbo`), for Turbo Streams and `data-turbo-confirm` |

## Installation

```bash
composer require imamx95/bip
```

> Coming from 0.1? Four behaviors change in 1.0: see
> [Upgrading from 0.1](CHANGELOG.md#upgrading-from-01) in the CHANGELOG.

With **Symfony Flex**, the bundle and its Stimulus controllers are enabled automatically.
Without Flex, add them by hand:

```php
// config/bundles.php
return [
    // …
    Imamx95\Bip\BipBundle::class => ['all' => true],
];
```

```json
// assets/controllers.json
{
    "controllers": {
        "@imamx95/bip": {
            "toaster": { "enabled": true, "fetch": "eager", "autoimport": { "@imamx95/bip/styles/bip.css": true } },
            "dialog": { "enabled": true, "fetch": "eager" },
            "confirm": { "enabled": true, "fetch": "lazy" },
            "alert": { "enabled": true, "fetch": "lazy" }
        }
    },
    "entrypoints": []
}
```

Then place the container **once** in `templates/base.html.twig`, right before `</body>`:

```twig
    {{ bip_toaster() }}
</body>
```

That's it: your `addFlash()` calls are now shown as toasts.

### JavaScript API

With Flex, the `@imamx95/bip` module is added to `importmap.php`, and `import { toast } from '@imamx95/bip'`
works right away. Without Flex, declare it by hand:

```php
// importmap.php
return [
    // …
    '@imamx95/bip' => [
        'path' => '@imamx95/bip/index.js',
    ],
];
```

## Quick start

```php
// An existing controller, unchanged
$this->addFlash('success', 'Order saved');

return $this->redirectToRoute('order_index');
```

The next page shows a green "Order saved" toast, which disappears after 4 seconds.

## Toasts

### 1. Existing flashes

No change is needed. Flash types are converted as follows:

| Symfony flash | Toast |
|---|---|
| `success` | success (green) |
| `error`, `danger` | error (red) |
| `warning` | warning (orange) |
| `info`, `notice` and any other type | info (blue) |

To keep your flashes displayed the old way, set `convert_flashes: false` (see [Configuration](#configuration)).

### 2. The `Toast` object

For a description, buttons or a specific duration, use the `Toast` object with the `ToastTrait`:

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InvoiceController extends AbstractController
{
    use ToastTrait;

    #[Route('/invoices/{id}/validate', name: 'invoice_validate', methods: ['POST'])]
    public function validate(Invoice $invoice): Response
    {
        // …

        $this->toast(
            Toast::success('Invoice validated')
                ->description(sprintf('Sent to %s', $invoice->getEmail()))
                ->action('Open', $this->generateUrl('invoice_show', ['id' => $invoice->getId()]))
                ->action('Download PDF', $this->generateUrl('invoice_pdf', ['id' => $invoice->getId()]))
        );

        return $this->redirectToRoute('invoice_index');
    }
}
```

`Toast` is immutable: each method returns a new instance.

| Method | Effect |
|---|---|
| `Toast::success()`, `::error()`, `::warning()`, `::info()`, `::loading()` | Creates a toast with its title |
| `Toast::create(ToastType $type, string $title)` | Same, with the type as a parameter |
| `->description(?string $text)` | Secondary line below the title |
| `->id(?string $id)` | If a visible toast has the same id, it morphs in place |
| `->duration(?int $ms)` | Display time in milliseconds (`null` = until dismissed) |
| `->persistent()` | Stays visible until dismissed |
| `->sound(?bool)`, `->vibrate(?bool)`, `->silent()` | Sound and vibration for this toast, whatever the configuration (see [Sound and vibration](#sound-and-vibration)) |
| `->progress(?float $percent)` | Progress bar, from 0 to 100 (see [Import with progress](#import-with-progress-messenger--mercure)) |
| `->action(string $label, string $url)` | Link button; the first one is highlighted |
| `->action($label, $url, method: 'POST', csrfTokenId: 'id')` | Button that submits a POST form, with a CSRF token (see [Undo a deletion](#delete-then-undo-from-the-toast)) |

#### From a service

The `Imamx95\Bip\Toast\Toaster` service can be injected anywhere (form handler, listener, etc.):

```php
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;

final class StockAlertNotifier
{
    public function __construct(private readonly Toaster $toaster)
    {
    }

    public function notify(Product $product): void
    {
        if ($product->getStock() < 5) {
            $this->toaster->add(
                Toast::warning('Low stock')
                    ->description(sprintf('%d units of %s left.', $product->getStock(), $product->getReference()))
                    ->persistent()
            );
        }
    }
}
```

Shortcuts: `$toaster->success($title, $description)`, `->error()`, `->warning()`, `->info()`.

Toasts are stored in the session, like flashes: they survive a redirect and are shown the next time `{{ bip_toaster() }}` is rendered.

### 3. From a Turbo Stream response

To show a toast **without reloading the page**:

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;

// In a controller that uses ToastTrait
#[Route('/cart/add/{id}', methods: ['POST'])]
public function addToCart(Product $product): Response
{
    // …

    return $this->toastStream(Toast::success('Added to cart')->description($product->getName()));
}
```

`toastStream()` accepts several toasts: `$this->toastStream($toast1, $toast2)`.
Outside a controller, use `$toaster->streamResponse(...)` (`Toaster` service).

`ToastStream::response()` (static method, no service) works too, but does not translate
translatable messages (see [Translation](#translation)).

In a `*.stream.html.twig` template that already updates the page, simply add:

```twig
{{ bip_toast_stream(toast) }}
```

See the recipe [Add a row without reloading](#add-a-row-without-reloading-turbo-stream).

### 4. From JavaScript

```js
import { toast } from '@imamx95/bip';

toast.success('Saved');
toast.error('Sync failed', { description: 'The terminal did not respond.' });

// Full object
toast({ type: 'warning', title: 'Low stock', duration: null });
```

**Loading, then success**: by reusing the same `id`, the toast morphs instead of stacking a second one.

```js
toast.loading('Generating PDF…', { id: 'pdf-42' });

try {
    const url = await generatePdf(42);
    toast.success('PDF ready', { id: 'pdf-42', actions: [{ label: 'Open', url }] });
} catch (e) {
    toast.error('PDF generation failed', { id: 'pdf-42' });
}
```

![Toast morphing from "loading" to "success"](docs/images/chargement-succes.png)

**With a promise**: `toast.promise()` does the same in one line.

```js
await toast.promise(generatePdf(42), {
    loading: 'Generating PDF…',
    success: (url) => ({ title: 'PDF ready', actions: [{ label: 'Open', url }] }),
    error: (e) => ({ title: 'PDF generation failed', description: e.message }),
});
```

- Each message is a string, an object (as for `toast()`) or a function that receives the result or the error.
- Without a `success` (or `error`) message, the loading toast simply closes.
- A `fetch()` `Response` whose status is not 2xx counts as an error (`httpErrors: false` to avoid this).
- `toast.promise()` returns the original promise: you keep its result and its errors.
- Options: `id` (generated otherwise), `httpErrors` (`true` by default).

**Progress bar**: `progress` (0 to 100) adds a bar, and `toast.progress(id, value)` moves it forward
without showing the toast again.

```js
const id = toast.loading('Importing products…', { progress: 0 });

for (const [index, batch] of batches.entries()) {
    await importBatch(batch);
    toast.progress(id, ((index + 1) / batches.length) * 100);
}

toast.success(`${batches.length} batches imported`, { id });
```

Sending the same toast again (same `id`, same title) with another `progress` value also just moves the bar:
this is what happens with updates sent through Mercure or as a Turbo Stream.
`toast.progress(id, null)` removes the bar; switching to success or error removes it too.

**Client-side action**:

```js
toast.info('3 rows deleted', {
    actions: [{ label: 'Undo', onClick: () => restoreRows() }],
});
```

**Dismiss**: `toast.dismiss(id)` closes a toast; `toast.clear()` closes them all.

**Without an import**, from any script (including a third-party script):

```js
window.dispatchEvent(new CustomEvent('bip:toast', {
    detail: { type: 'error', title: 'Connection failed' },
}));
```

| JS option | Type | Description |
|---|---|---|
| `type` | `success`, `error`, `warning`, `info`, `loading` | Toast type (`info` by default) |
| `title` | `string` | Title (required) |
| `description` | `string` | Secondary line |
| `id` | `string` | Same id as a visible toast = in-place morphing |
| `duration` | `number` or `null` | Milliseconds; `null` = until dismissed |
| `actions` | `{ label, url?, method?, token?, onClick? }[]` | Buttons; the first one is highlighted. `method: 'POST'` submits a form, with `token` in the `_token` field |
| `progress` | `number` or `null` | Progress bar, from 0 to 100 |
| `sound`, `vibrate` | `boolean` | Forces (`true`) or mutes (`false`) the sound or vibration of this toast |

Toasts pause on hover, on keyboard focus, and while the tab is in the background:
a toast that arrives while the user is on another tab (export finished via Mercure…) waits for them.

## Alerts

Messages embedded in the page, rendered by a Twig component, with no JavaScript (except for the `dismissible` option):

```twig
<twig:Bip:Alert type="warning" title="Customer over their credit limit">
    Credit limit $15,000 · current $17,420.
</twig:Bip:Alert>

<twig:Bip:Alert type="success" compact>Saved automatically at 3:42 PM</twig:Bip:Alert>

<twig:Bip:Alert type="info" dismissible>
    Draft mode: the customer cannot see this quote yet.
</twig:Bip:Alert>

<twig:Bip:Alert type="error" title="Payment declined" class="mb-4" data-testid="payment-error">
    The bank rejected the transaction. <a href="{{ path('checkout') }}">Try again</a>
</twig:Bip:Alert>
```

| Prop | Values | Default |
|---|---|---|
| `type` | `success`, `error`, `warning`, `info` | `info` |
| `title` | text | none |
| `compact` | boolean | `false` |
| `dismissible` | boolean (close button) | `false` |

Other attributes (`class`, `id`, `data-*`…) are passed to the root element.
`error` and `warning` alerts get `role="alert"`, the others `role="status"`.

## Dialogs

```twig
<button type="button" class="bip-button" data-bip-open="new-contact">New contact</button>

<twig:Bip:Dialog id="new-contact" title="New contact">
    <p class="bip-dialog__text">The contact will be added to your shared address book.</p>

    <twig:block name="footer">
        <button type="button" class="bip-button" data-bip-dismiss>Cancel</button>
        <button type="button" class="bip-button bip-button--primary" data-bip-dismiss="save">Create</button>
    </twig:block>
</twig:Bip:Dialog>
```

- Any `data-bip-open="<id>"` element opens the dialog, with an animation that starts from the button.
- Any `data-bip-dismiss` element closes it. Its value, if any, is passed in the `bip:dialog:close` event (`event.detail.returnValue`).
- Escape and a click on the backdrop also close the dialog; focus stays trapped inside.

| Prop | Values | Default |
|---|---|---|
| `id` | unique identifier (**required**) | |
| `title` | text | none |
| `size` | `md`, `lg` | `md` |
| `open` | boolean: open on page load | `false` |
| `closable` | boolean: × button in the header | `true` |

Reacting to the close:

```js
document.getElementById('new-contact').addEventListener('bip:dialog:close', (event) => {
    if (event.detail.returnValue === 'save') {
        // …
    }
});
```

Events dispatched on the `<dialog>`: `bip:dialog:open` and `bip:dialog:close`.

Provided button classes: `bip-button`, `bip-button--primary`, `bip-button--danger`.

## Confirmations

![Destructive confirmation in the dark theme](docs/images/confirm-sombre.png)

### `data-bip-confirm` attributes

On a form, a submit button, a link or any clickable element, **with or without Turbo**:

```twig
<form method="post" action="{{ path('client_delete', {id: client.id}) }}"
      data-bip-confirm="Delete this client?"
      data-bip-confirm-message="Their quotes and contacts will be deleted."
      data-bip-confirm-label="Delete"
      data-bip-confirm-danger>
    <input type="hidden" name="_token" value="{{ csrf_token('delete' ~ client.id) }}">
    <button class="bip-button bip-button--danger">Delete</button>
</form>
```

| Attribute | Effect | Default |
|---|---|---|
| `data-bip-confirm` | Dialog title | translated label: `Confirm?` in English |
| `data-bip-confirm-message` | Text below the title | none |
| `data-bip-confirm-label` | Confirm button label | translated label: `Confirm` in English |
| `data-bip-confirm-cancel-label` | Cancel button label | translated label: `Cancel` in English |
| `data-bip-confirm-danger` | Red confirm button (`="false"` to turn it off) | absent |

- On a submit button, only that button asks for confirmation; its `name` / `value` is still sent.
- The Enter key and `form.requestSubmit()` are intercepted too.
- Elements added after page load (Turbo Stream, Live Component, JavaScript) are supported.
- All you need is `{{ bip_toaster() }}` on the page.
- With Turbo, use `data-bip-confirm` **or** `data-turbo-confirm` on a given element, not both.

### Stimulus controller

The `imamx95/bip/confirm` controller does the same thing. It is still available, but the attributes above are simpler:

```twig
<form method="post" action="…"
      {{ stimulus_controller('imamx95/bip/confirm', {
          title: 'Delete this client?',
          message: 'Their quotes and contacts will be deleted.',
          confirmLabel: 'Delete',
          danger: true,
      }) }}>
```

Values: `title`, `message`, `confirmLabel`, `cancelLabel`, `danger`, with the same defaults as the attributes.

### With Turbo: `data-turbo-confirm`

When Turbo is present, `data-turbo-confirm` automatically uses the Bip dialog instead of the browser's `confirm()`
(can be turned off with `turbo_confirm: false`):

```twig
<form method="post" action="{{ path('quote_delete', {id: quote.id}) }}"
      data-turbo-confirm="Delete this quote?"
      data-turbo-confirm-message="This cannot be undone."
      data-turbo-confirm-label="Delete"
      data-turbo-confirm-danger>
    <button class="bip-button">Delete</button>
</form>
```

| Attribute | Effect |
|---|---|
| `data-turbo-confirm` | Dialog title |
| `data-turbo-confirm-message` | Text below the title |
| `data-turbo-confirm-label` | Confirm button label |
| `data-turbo-confirm-danger` | Red confirm button |

### In JavaScript

```js
import { confirm, toast } from '@imamx95/bip';

const ok = await confirm({
    title: 'Validate this invoice?',
    message: 'It can no longer be edited afterwards.',
    confirmLabel: 'Validate',
});

if (ok) {
    await validateInvoice();
    toast.success('Invoice validated');
}
```

`confirm()` also accepts `cancelLabel`, `danger` and `trigger` (the element the animation starts from).

### Asking for a value: `prompt()`

Replaces `window.prompt()`: returns the entered value, or `null` if the user cancels.

```js
import { prompt, toast } from '@imamx95/bip';

const reason = await prompt({
    title: 'Decline the quote',
    label: 'Reason for declining',
    required: true,
    multiline: true,
});

if (reason !== null) {
    await declineQuote(42, reason);
    toast.info('Quote declined');
}
```

| Option | Description |
|---|---|
| `title`, `message` | Dialog title and text |
| `label`, `placeholder`, `value` | Field label, placeholder and initial value |
| `type` | `text` (default), `email`, `number`, `password`, `search`, `tel`, `url`, `date` |
| `multiline` | Multi-line text area; Ctrl + Enter (⌘ + Enter) submits |
| `required`, `maxLength` | Required field, maximum length |
| `validate` | `(value) => error message`; return nothing if the value is fine |
| `confirmLabel`, `cancelLabel`, `trigger` | Same as for `confirm()` |

Errors are shown below the field, without closing the dialog:

```js
const quantity = await prompt({
    title: 'Quantity to order',
    type: 'number',
    value: '1',
    validate: (v) => (Number(v) > 0 ? null : 'The quantity must be positive.'),
});
```

## Real time (Mercure)

Show a toast to a user **who did not make any request**: when an export started in a Messenger
worker finishes, after an import, a terminal sync…

```bash
composer require symfony/mercure-bundle
```

```yaml
# config/packages/bip.yaml
bip:
    mercure: true
```

```php
use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Toast\Toast;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ExportClientsHandler
{
    public function __construct(
        private readonly ClientExporter $exporter,
        private readonly UserRepository $users,
        private readonly ToastPublisher $toasts,
    ) {
    }

    public function __invoke(ExportClients $message): void
    {
        $url = $this->exporter->run();
        $user = $this->users->find($message->userId);

        $this->toasts->push(
            $user,
            Toast::success('Export ready')->id('export-'.$message->exportId)->action('Download', $url),
            locale: $user->getLocale(), // no request in a worker: language of translatable messages
        );
    }
}
```

In the controller that starts the task, a loading toast with **the same id** morphs
into a success toast when the message arrives:

```php
$this->toast(Toast::loading('Exporting…')->id('export-'.$exportId));
$bus->dispatch(new ExportClients($exportId, $user->getId()));
```

How it works:

- `{{ bip_toaster() }}` automatically subscribes the logged-in user to **their private topic**
  (`bip/toasts/{user}`, `{user}` being their identifier) and sets up the Mercure authorization cookie.
  Nobody else can read their toasts.
- The connection survives Turbo navigations and follows the user without a page reload:
  it opens on login, switches topic with `switch_user` and closes on logout. The toasts of the previous user are then removed.
- `push()` accepts a `Toast` or a list, and a user (`UserInterface`) or their identifier.

Good to know:

- The Mercure hub must be on the same domain as the application (for example `app.example.com` and `mercure.example.com`):
  this is a requirement of the authorization cookie.
- POST actions with a CSRF token are not possible in `push()` (no session in a worker):
  use a GET action.
- A user with no open page receives nothing: Mercure does not keep messages.
- Mercure 1.x (protocol 1.0) and 0.x hubs are supported: Bip subscribes with `match=` or `topic=`
  depending on the hub's `protocol_version` in `mercure.yaml` (1.0 by default since symfony/mercure-bundle 0.7).

```yaml
bip:
    mercure:
        enabled: true
        topic: 'bip/toasts/{user}'   # must contain {user}
        hub: null                    # Mercure hub name; null = default hub
```

### Try it from the console (`bip:toast`)

To check your Mercure setup without writing any code, open a page of the application while logged in,
then send yourself a toast:

```bash
bin/console bip:toast imam@example.com "Export ready" --type=success
bin/console bip:toast imam@example.com "Importing products…" --type=loading --id=import --progress=40
bin/console bip:toast imam@example.com "Invoice validated" -d "Sent to the customer" -a "Open=/invoices/118"
```

| Option | Purpose |
|---|---|
| `--type`, `-t` | `success`, `error`, `warning`, `info` (default) or `loading` |
| `--description`, `-d` | text below the title |
| `--id` | a toast already shown with this id is replaced (run again with `--progress=80`, then `--type=success`) |
| `--duration` | duration in milliseconds; `--persistent`: until dismissed |
| `--progress` | progress bar, from 0 to 100 |
| `--action`, `-a` | `"Label=/url"` button, repeatable |
| `--locale`, `-l` | language of translated labels |

The command prints the topic it uses; if the toast does not show up, compare it with the one the page
subscribes to (`mercure.topic` key in the options of the `#bip-toaster` container, in the page source).

### Automatic "task done" toast (`ToastStamp`)

Instead of calling `push()` in every handler, attach a `ToastStamp` to the message: Bip shows
the success toast once the message has been handled, or the failure toast once handling has definitively failed.
The handler does not change.

```php
use Imamx95\Bip\Messenger\ToastStamp;
use Imamx95\Bip\Toast\Toast;

$stamp = new ToastStamp(
    $this->getUser(),
    success: Toast::success('Export ready')->action('Download', $this->generateUrl('export_download', ['id' => $id])),
    failure: Toast::error('The export failed'),
    locale: $request->getLocale(),
);

$this->toast(Toast::loading('Exporting…')->id($stamp->getId()));
$bus->dispatch(new ExportClients($id), [$stamp]);
```

The loading toast morphs into success or error, on whatever page the user is on.

| Argument | Description |
|---|---|
| `$user` | User (`UserInterface`) or their identifier; only the identifier travels with the message |
| `success`, `failure` | Toasts to show; at least one of the two |
| `id` | Shared id for toasts that have none (generated otherwise, readable with `getId()`) |
| `locale` | Language of translatable messages, since the worker has no request |

- The middleware is added to all your buses, with no configuration. It requires `bip.mercure` (see above) and symfony/messenger.
- Worker: failure is only shown when the message is given up, once Messenger will not retry anymore.
- `sync://` transport or message handled without a transport: the toast is sent immediately, once.
- A Mercure error never makes the message fail: it is only logged.
- The stamp is serialized with the message: it works with Messenger's default (PHP) serializer.
  With a JSON serializer, toasts cannot be transported.

## Live Components

From a `#[LiveAction]`, with `LiveToastTrait`:

```php
use Imamx95\Bip\LiveComponent\LiveToastTrait;
use Imamx95\Bip\Toast\Toast;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class QuoteLines
{
    use DefaultActionTrait;
    use LiveToastTrait;

    #[LiveAction]
    public function save(): void
    {
        // …
        $this->toast(Toast::success('Quote saved'));
    }
}
```

The toast arrives with the component's response, with no reload and no JavaScript.

## Automatic errors

Without writing any code, Bip shows a toast when a Turbo request fails:

| Situation | Toast |
|---|---|
| 5xx response to a Turbo form or frame | "Something went wrong. Please try again." |
| Request impossible (server unreachable) | "Unable to reach the server." |
| 401 response | "Your session has expired.", with a "Log in again" button if `login_route` is set |
| 403 response | "You are not allowed to do this." |
| Going offline, then back | "You are offline.", then "Back online." |

Page navigations (Turbo Drive) already show their own error page: they are ignored for HTTP errors,
as are link prefetches. Validation errors (422) trigger nothing.

For a form or a frame, Turbo would replace the page with the error page returned by Symfony, and the toast
would disappear with it. So Bip keeps the page: the user sees the toast and keeps what they typed.
In debug mode, a 5xx error still shows the Symfony exception page, so that you see the error.
Adjust this behavior with `keep_page`:

| `keep_page` | 401 and 403 | 5xx |
|---|---|---|
| `null` (default) | page kept, toast | page kept, toast; exception page in debug mode |
| `true` | page kept, toast | page kept, toast, even in debug mode |
| `false` | Turbo error page, toast lost | Turbo error page, toast lost |

```yaml
bip:
    auto_errors:
        server_error: true
        network: true
        forbidden: true
        session_expired: true
        login_route: app_login   # null by default: no "Log in again" button
        offline: true
        keep_page: null          # see the table above
```

`auto_errors: false` turns it all off. The texts are in the `bip` translation domain
(`bip.error.*`, `bip.offline`, `bip.online` keys).

## Business exceptions

A rejected business rule ("insufficient stock", "order already shipped") does not have to show a 500 error page:
Bip can turn it into a toast, without `try`/`catch` in your controllers.

List the exceptions in the configuration; your domain does not depend on Bip:

```yaml
# config/packages/bip.yaml
bip:
    exceptions:
        App\Domain\Stock\InsufficientStock: warning      # title: the exception message
        App\Domain\Order\OrderLocked:
            type: error                                 # error (default), warning or info
            title: order.locked                         # null (default): the exception message
            translation_domain: messages                # null (default): no translation
```

Or implement `ToastableException` to build the toast yourself:

```php
use Imamx95\Bip\Exception\ToastableException;
use Imamx95\Bip\Toast\Toast;

final class OrderLocked extends \DomainException implements ToastableException
{
    public function toToast(): Toast
    {
        return Toast::error('Order locked')->description('It has already been shipped.');
    }
}
```

The controller simply throws the exception:

```php
#[Route('/orders/{id}/validate', methods: ['POST'])]
public function validate(Order $order): Response
{
    $order->validate(); // may throw InsufficientStock

    return $this->redirectToRoute('order_show', ['id' => $order->getId()]);
}
```

| Request | Response |
|---|---|
| Turbo form (the request accepts Turbo Stream) | Turbo Stream toast, status 422: the page and the user's input stay in place |
| Other HTML request (form without Turbo, link) | toast in the session and 303 redirect to the previous page |

Exceptions are matched in configuration order, with `instanceof`: an interface or a parent class
covers all its exceptions. A wrapped exception is found too (`getPrevious()`), for example
inside the `HandlerFailedException` of a synchronous Messenger bus.

Symfony keeps its usual behavior (error page, JSON response…) for other exceptions, JSON
and Live Component requests, sub-requests, and when the previous page is unknown or on another site.
An exception shown as a toast is logged at `info` level, not as an error.
With no message and no `title`, the toast says "This action could not be completed." (`bip.error.action_failed` key).

## Login and security

With SecurityBundle, Bip can show login toasts without a single line of code in your controllers.
It is disabled by default:

```yaml
# config/packages/bip.yaml
bip:
    security: true
```

| Situation | Toast |
|---|---|
| Successful login | ✅ "Welcome, imam@example.com" |
| Logout | ℹ️ "You have been logged out." |
| Protected page while logged out (redirect to login) | ⚠️ "Log in to access this page." |
| Impersonating an account (`switch_user`) | ⚠️ "You are acting as Paul Martin", with an **Exit** button, on every page |
| End of impersonation | ℹ️ "You are back on your account." |

The impersonation reminder stays until it is dismissed, and comes back on every page as long as
the account is impersonated: support staff cannot forget they are acting on behalf of a customer.

```yaml
bip:
    security:
        firewalls: [main]        # firewalls concerned; empty = all
        login: true
        logout: true
        login_required: true
        switch_user: true
        user_name: firstName     # "Welcome, Imam": getFirstName(), firstName() or $firstName; null = getUserIdentifier()
        remember_me: false       # no "Welcome" on automatic re-login (remember me)
```

Good to know:

- Stateless firewalls (`stateless: true`, APIs) are always ignored.
- A failed login has no toast: the login form already shows the error.
- With scheb/2fa-bundle, "Welcome" only appears once the second factor is validated.
- "Log in…" only appears if the firewall redirects to the login page (not for an API 401 response).
  Symfony does not distinguish "never logged in" from "session expired": the message stays neutral.
- The texts are in the `bip` domain (`bip.security.*` keys), and can be overridden like the other labels.

## Sound and vibration

Each toast type has its own signal: a warehouse operator scanning parcels hears "error" without taking their eyes off the parcel.
It is disabled by default.

| Type | Sound | Vibration |
|---|---|---|
| success | two rising notes | one short pulse |
| error | two low beeps | three pulses |
| warning | one note | two pulses |
| info | a light "tick" (if enabled in `types`) | one light pulse |
| loading | none; the sound plays when it turns into success or error | none |

```yaml
bip:
    feedback:
        sound: true
        vibrate: true
        volume: 0.4
        types: [error, warning, success]    # types that play a sound and vibrate
        sounds:                             # your own files instead of the generated sounds (optional)
            error: /sounds/scan-error.mp3
```

To enable it only on some pages or devices, pass it to `bip_toaster()`:

```twig
{{ bip_toaster(sound: app.request.cookies.has('terminal'), vibrate: true) }}
```

For a specific toast, in PHP or JS:

```php
$this->toast(Toast::error('Unknown barcode')->sound()->vibrate());   // even if disabled
$this->toast(Toast::success('Parcel validated')->silent());         // never any sound
```

```js
toast.error('Unknown barcode', { sound: true, vibrate: true });
toast.mute(true);   // the user mutes everything; remembered by the browser. toast.mute() returns the state.
```

Good to know:

- Sounds are generated by the browser (Web Audio): no file to load.
- Browsers only allow sound after a first interaction (click, key press). Bip prepares the audio at that moment.
  With Turbo, the page is never reloaded and sound stays available; without Turbo, a toast shown when
  a page loads may stay silent. On terminals, the browser can often be configured to allow sound right away.
  A sound that cannot play immediately is dropped: it is never played late.
- Vibration works on Android (including Zebra terminals), not on iPhone or iPad.
- A burst of toasts plays a single sound; a progress bar moving forward or an identical toast sent again plays none.
- Sound complements the display, it does not replace it: screen readers still announce the text.

## Recipes

### Delete with confirmation, then show a toast

```php
#[Route('/clients/{id}', name: 'client_delete', methods: ['POST'])]
public function delete(Request $request, Client $client, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('delete'.$client->getId(), $request->getPayload()->getString('_token'))) {
        $em->remove($client);
        $em->flush();

        $this->addFlash('success', sprintf('Client "%s" deleted', $client->getName()));
    }

    return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
}
```

In the template, the form from the [Confirmations](#data-bip-confirm-attributes) section is enough: confirmation dialog, then a toast after the redirect.

### Delete, then undo from the toast

The toast offers an **Undo** button that sends a POST protected by a CSRF token.
This requires the CSRF component (`composer require symfony/security-csrf`, with `framework.csrf_protection` enabled).

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;

#[Route('/clients/{id}/delete', name: 'client_delete', methods: ['POST'])]
public function delete(Request $request, Client $client, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('delete'.$client->getId(), $request->getPayload()->getString('_token'))) {
        $client->setDeletedAt(new \DateTimeImmutable()); // soft delete
        $em->flush();

        $this->toast(
            Toast::success(sprintf('Client "%s" deleted', $client->getName()))
                ->action(
                    'Undo',
                    $this->generateUrl('client_restore', ['id' => $client->getId()]),
                    method: 'POST',
                    csrfTokenId: 'restore'.$client->getId(),
                )
                ->duration(8000)
        );
    }

    return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
}

#[Route('/clients/{id}/restore', name: 'client_restore', methods: ['POST'])]
public function restore(Request $request, Client $client, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('restore'.$client->getId(), $request->getPayload()->getString('_token'))) {
        $client->setDeletedAt(null);
        $em->flush();
        $this->toast(Toast::info('Deletion undone'));
    }

    return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
}
```

- The token is generated when `$this->toast()` is called; check it with the same identifier (`'restore'.$id`).
- With Turbo, the toast's form is submitted in the background: respond with a `303` redirect
  (as above) or with `$this->toastStream(...)`.
- A POST action with a token cannot go through the static `ToastStream::response()` method:
  use `$this->toastStream()` or the `Toaster` service.

### Form in a dialog, reopened on error

```php
#[Route('/contacts', name: 'contact_index')]
public function index(Request $request, EntityManagerInterface $em): Response
{
    $contact = new Contact();
    $form = $this->createForm(ContactType::class, $contact);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $em->persist($contact);
        $em->flush();
        $this->toast(Toast::success('Contact created')->description($contact->getEmail()));

        return $this->redirectToRoute('contact_index', [], Response::HTTP_SEE_OTHER);
    }

    // Invalid form: Symfony responds with a 422 and the page is rendered again
    return $this->render('contact/index.html.twig', ['form' => $form]);
}
```

```twig
{# templates/contact/index.html.twig #}
<button type="button" class="bip-button bip-button--primary" data-bip-open="new-contact">New contact</button>

<twig:Bip:Dialog id="new-contact" title="New contact" :open="form.vars.submitted and not form.vars.valid">
    {{ form_start(form, {attr: {id: 'contact-form'}}) }}
        {{ form_widget(form) }}
    {{ form_end(form) }}

    <twig:block name="footer">
        <button type="button" class="bip-button" data-bip-dismiss>Cancel</button>
        <button type="submit" form="contact-form" class="bip-button bip-button--primary">Create</button>
    </twig:block>
</twig:Bip:Dialog>
```

If the form has errors, the dialog opens by itself with the error messages.

### Add a row without reloading (Turbo Stream)

```php
use Imamx95\Bip\Toast\Toast;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/quotes/{id}/lines', name: 'quote_line_add', methods: ['POST'])]
public function addLine(Request $request, Quote $quote, EntityManagerInterface $em): Response
{
    $line = new QuoteLine($quote);
    $form = $this->createForm(QuoteLineType::class, $line);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $em->persist($line);
        $em->flush();

        if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('quote/line_added.stream.html.twig', [
                'line' => $line,
                'toast' => Toast::success('Line added')->description($line->getLabel()),
            ]);
        }

        $this->addFlash('success', 'Line added');

        return $this->redirectToRoute('quote_show', ['id' => $quote->getId()], Response::HTTP_SEE_OTHER);
    }

    return $this->render('quote/show.html.twig', ['quote' => $quote, 'form' => $form]);
}
```

```twig
{# templates/quote/line_added.stream.html.twig #}
<turbo-stream action="append" target="quote-lines">
    <template>{{ include('quote/_line.html.twig', {line: line}) }}</template>
</turbo-stream>

{{ bip_toast_stream(toast) }}
```

### Long task: loading, then result

```twig
<button type="button" class="bip-button" data-controller="export" data-action="export#run">
    Export as CSV
</button>
```

```js
// assets/controllers/export_controller.js
import { Controller } from '@hotwired/stimulus';
import { toast } from '@imamx95/bip';

export default class extends Controller {
    async run() {
        await toast.promise(
            fetch('/export/clients', { method: 'POST' }).then((response) => {
                if (!response.ok) throw new Error('Please try again in a moment.');
                return response.json();
            }),
            {
                loading: 'Exporting…',
                success: ({ url }) => ({ title: 'Export ready', actions: [{ label: 'Download', url }] }),
                error: (e) => ({ title: 'The export failed', description: e.message }),
            },
        );
    }
}
```

### Import with progress (Messenger + Mercure)

The controller starts the import and shows a loading toast; the worker moves its bar forward.
This requires the [Real time (Mercure)](#real-time-mercure) setup.

```php
// Controller
$this->toast(Toast::loading('Importing products…')->id('import-'.$importId)->progress(0));
$bus->dispatch(new ImportProducts($importId, $user->getId()));
```

```php
// Message handler, in the worker
public function __invoke(ImportProducts $message): void
{
    $user = $this->users->find($message->userId);
    $toast = Toast::loading('Importing products…')->id('import-'.$message->importId);

    $batches = $this->reader->batches($message->importId);
    foreach ($batches as $index => $batch) {
        $this->importer->import($batch);
        $this->toasts->push($user, $toast->progress(($index + 1) / \count($batches) * 100));
    }

    $this->toasts->push($user, Toast::success(\sprintf('%d products imported', $this->reader->count($message->importId)))->id('import-'.$message->importId));
}
```

Each `push()` of the same toast only moves the bar forward. Space them out (per batch rather than per row):
each call is a request to the Mercure hub.

## Translation

### Interface labels

Bip's buttons and labels ("Close", "Cancel", "Confirm"…) follow the request's locale.
Bip ships translations in English, French, German, Spanish, Italian, Dutch and Portuguese
(`bip` domain). This requires the Translation component:

```bash
composer require symfony/translation
```

Without it, or for a language that is not provided, labels are in English.
To change one, override it in `translations/bip.<locale>.yaml`:

```yaml
# translations/bip.en.yaml
bip.cancel: Back
```

| Key | English | French |
|---|---|---|
| `bip.close` | Close | Fermer |
| `bip.dismiss` | Dismiss | Masquer |
| `bip.confirm` | Confirm | Confirmer |
| `bip.cancel` | Cancel | Annuler |
| `bip.confirm_title` | Confirm? | Confirmer ? |
| `bip.notifications` | Notifications | Notifications |
| `bip.required` | This field is required. | Ce champ est obligatoire. |

In your templates, `{{ bip_label('cancel') }}` returns the translated label,
for example for the Cancel button of a `<twig:Bip:Dialog>`.

### Toast titles and descriptions

`Toast` accepts a translatable message (`TranslatableMessage`):

```php
use Symfony\Component\Translation\TranslatableMessage;

$this->toast(
    Toast::success(new TranslatableMessage('invoice.validated', ['%number%' => $invoice->getNumber()]))
        ->description(new TranslatableMessage('invoice.sent_to', ['%email%' => $invoice->getEmail()]))
);

$toaster->success(new TranslatableMessage('order.saved'));
```

The message is translated **when it is added**, in the locale of the current request.

### Existing flashes

If your `addFlash()` calls contain translation keys, set their domain:

```yaml
# config/packages/bip.yaml
bip:
    flash_translation_domain: messages
```

```php
$this->addFlash('success', 'order.saved'); // shown translated
```

### Without Symfony (JavaScript only)

```js
import { setLabels } from '@imamx95/bip';

// For example, in French
setLabels({ close: 'Fermer', confirm: 'Confirmer', cancel: 'Annuler', confirmTitle: 'Confirmer ?' });
```

## Tests

`BipAssertionsTrait` checks the toasts displayed in your functional tests (`WebTestCase`):

```php
use Imamx95\Bip\Test\BipAssertionsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class InvoiceControllerTest extends WebTestCase
{
    use BipAssertionsTrait;

    public function testValidate(): void
    {
        $client = static::createClient();
        $client->request('POST', '/invoices/118/validate');
        $client->followRedirect();

        self::assertToastDisplayed('success', 'Invoice validated');
        self::assertToastDisplayed('success', 'Invoice validated', 'Sent to billing@customer.com');
        self::assertToastCount(1);
        self::assertNoToast('error');
    }
}
```

| Method | Checks |
|---|---|
| `assertToastDisplayed(?type, ?title, ?description)` | That a matching toast is displayed (`null` = any value) |
| `assertNoToast(?type)` | That no toast (of this type) is displayed |
| `assertToastCount(n, ?type)` | The number of toasts (of this type) |
| `getDisplayedToasts(?response)` | Returns the displayed toasts, for your own checks |

- Assertions apply to the test client's **last response**: a page rendered with `{{ bip_toaster() }}`,
  or a Turbo Stream response. `addFlash()` calls converted into toasts are included.
- Toasts are displayed on render: after a redirect, call `$client->followRedirect()` before checking.
- On failure, the message lists the toasts that were actually displayed.

## Profiler

In the dev environment, with WebProfilerBundle, the debug toolbar counts the request's toasts
and the **Bip** panel details them:

- **Displayed on the page**: read by `{{ bip_toaster() }}`, including those added before a redirect and converted flashes;
- **Pending for the next page**: added to the session but not displayed yet (redirect response, page without `bip_toaster()`);
- **Sent during the request**, with their channel: `session`, `turbo_stream`, `live_component` or `mercure`;
- Bip's configuration.

Nothing to configure: the panel shows up as soon as the Profiler is enabled.

## Configuration

All keys are optional; here are the default values:

```yaml
# config/packages/bip.yaml
bip:
    position: bottom-right   # top-left, top-center, top-right, bottom-left, bottom-center, bottom-right
    max_visible: 5           # maximum number of toasts shown at the same time
    stack: expanded          # expanded: stacked toasts; collapsed: collapsed stack, expanded on hover
    spring:                  # spring that animates the toasts
        stiffness: 380       # higher = snappier (1 to 10000)
        damping: 30          # lower = more bounce (1 to 400)
    convert_flashes: true    # show regular addFlash() calls as toasts
    flash_translation_domain: null  # domain used to translate addFlash() messages, for example messages; null = no translation
    turbo_confirm: true      # use the Bip dialog for data-turbo-confirm
    auto_errors:             # automatic error toasts (auto_errors: false to turn them all off)
        enabled: true
        server_error: true
        network: true
        forbidden: true
        session_expired: true
        login_route: null
        offline: true
        keep_page: null      # 401, 403, 5xx: keep the page rather than the error page (null = except 5xx in debug mode)
    exceptions: {}           # business exceptions shown as toasts (see Business exceptions)
    mercure:                 # real-time toasts (see Real time)
        enabled: false
        topic: 'bip/toasts/{user}'
        hub: null
    security:                # login toasts (see Login and security)
        enabled: false
        firewalls: []
        login: true
        logout: true
        login_required: true
        switch_user: true
        user_name: null
        remember_me: false
    feedback:                # sound and vibration (see Sound and vibration)
        sound: false
        vibrate: false
        volume: 0.4
        types: [error, warning, success]
        sounds: {}
    durations:               # milliseconds, null = until dismissed
        success: 4000
        info: 4000
        warning: 6000
        error: 8000
        loading: null
```

The position can also be set in the template: `{{ bip_toaster('top-center') }}`.

**Collapsed stack** (`stack: collapsed`): only the latest toast is fully shown, the two previous ones
peek out behind it. On hover or keyboard focus, the stack expands and all timers
pause; they resume when the stack collapses. In JavaScript only:
`new Toaster(element, { stack: 'collapsed' })`.

## Customizing the look

All colors and sizes are CSS variables, to override in your stylesheet:

```css
:root {
    --bip-font: 'Inter', sans-serif;
    --bip-radius: 10px;
    --bip-accent: #0f766e;
    --bip-toaster-width: 400px;
    --bip-toaster-offset: 24px;
}
```

| Variable | Purpose |
|---|---|
| `--bip-font` | Font |
| `--bip-radius` | Corner radius of toasts, alerts and dialogs |
| `--bip-accent`, `--bip-accent-contrast` | Main color (primary button) and text on that color |
| `--bip-danger` | Destructive button |
| `--bip-surface`, `--bip-text`, `--bip-muted`, `--bip-border` | Background, text, secondary text, borders |
| `--bip-shadow`, `--bip-scrim` | Drop shadow, dimmed dialog backdrop |
| `--bip-success`, `--bip-error`, `--bip-warning`, `--bip-info` | Colors per type |
| `--bip-success-soft`, `--bip-error-soft`, `--bip-warning-soft`, `--bip-info-soft` | Light backgrounds per type |
| `--bip-toaster-width`, `--bip-toaster-offset` | Stack width and margin from the screen edge |

**Animation**: toasts are animated by a spring. Set its stiffness and damping in the configuration:

```yaml
bip:
    spring:
        stiffness: 600   # snappier (380 by default)
        damping: 22      # a bit more bounce (30 by default)
```

**Dark theme**: it follows `prefers-color-scheme`. To force it, add `data-theme="dark"` (or `light`) on `<html>`.

### Bootstrap and Tailwind themes

Two stylesheets map Bip's variables to those of your CSS framework: toasts, alerts and dialogs
pick up its font, corner radius, shadow and colors, and follow its dark mode.

| Stylesheet | For | Dark mode |
|---|---|---|
| `bip-bootstrap.css` | Bootstrap 5.3 (`--bs-*`) | Bootstrap's: `data-bs-theme="dark"` |
| `bip-tailwind.css` | Tailwind CSS 4 (`--font-sans`, `--radius-xl`, `--color-*`…) | Tailwind's (`prefers-color-scheme`), forced by the `dark` class or `data-theme="dark"`, cancelled by the `light` class or `data-theme="light"` |

Declare the stylesheet in `importmap.php`, then import it in `assets/app.js`, in addition to `bip.css`:

```php
// importmap.php
return [
    // …
    '@imamx95/bip/styles/bip-bootstrap.css' => [
        'path' => '@imamx95/bip/styles/bip-bootstrap.css',
        'type' => 'css',
    ],
];
```

```js
// assets/app.js
import '@imamx95/bip/styles/bip-bootstrap.css';
```

Load order does not matter: the theme sets its variables on Bip's elements, with zero specificity.
To change one, target those elements rather than `:root`:

```css
.bip-toaster, .bip-dialog, .bip-alert {
    --bip-radius: 0;
}
```

When the framework variable is missing, a fallback value applies. Tailwind only generates the theme variables it sees
used: for Bip to follow a custom `@theme`, declare it with `@theme static`.
With a class-only Tailwind dark mode, add the `light` class on `<html>` in light mode,
otherwise Bip follows the system.

**Reduced motion**: with `prefers-reduced-motion: reduce`, animations are turned off: toasts and dialogs appear and disappear instantly.

## How it works

- `{{ bip_toaster() }}` renders a `data-turbo-permanent` container and, next to it, a `<template data-bip-payload>`
  holding the request's toasts.
- The `toaster` Stimulus controller observes the document: each added `template[data-bip-payload]`
  (page render, Turbo navigation, Turbo Stream) is read, displayed, then removed.
- Since the container is permanent, the toasts on screen survive Turbo Drive navigations.
  Its options are still taken from each new page (label language, logged-in user
  for Mercure…), right before Turbo displays it.
- Toasts sent from JavaScript before the controller connects are queued, then displayed.

## Contributing

Bug reports, ideas and pull requests are welcome. [CONTRIBUTING.md](CONTRIBUTING.md) explains how to set up the
project, run the tests and name your branch. To report a security problem, see [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE)
