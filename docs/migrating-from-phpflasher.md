# Migrating from PHPFlasher

**English** · [Français](migrating-from-phpflasher.fr.md)

This guide moves a Symfony application from PHPFlasher 2.x to Bip.
It was checked against PHPFlasher 2.6.3 (December 2026).

- [Before you start](#before-you-start)
- [1. Remove PHPFlasher](#1-remove-phpflasher)
- [2. Install Bip](#2-install-bip)
- [3. Session flashes](#3-session-flashes)
- [4. PHP API](#4-php-api)
- [5. Twig](#5-twig)
- [6. JavaScript](#6-javascript)
- [7. SweetAlert and dialogs](#7-sweetalert-and-dialogs)
- [8. Look and themes](#8-look-and-themes)
- [9. Check that nothing is left](#9-check-that-nothing-is-left)
- [What you get next](#what-you-get-next)

## Before you start

Bip needs **PHP 8.2+, Symfony 7.4 LTS or 8.2+ and AssetMapper**. If your application uses Webpack Encore,
or an older Symfony version, stay on PHPFlasher for now.

The model is slightly different:

| | PHPFlasher | Bip |
|---|---|---|
| Main text | `message`, with an optional `title` | `title`, with an optional `description` |
| Position | per notification (`position` option) | for the whole page (configuration or `bip_toaster()`) |
| Bar under the notification | countdown before it closes (`progressBar`) | progress of a task, from 0 to 100 (`progress()`) |
| Presets | `presets` in the configuration | none: use your own factory methods ([see below](#presets)) |
| Libraries | Toastr, Noty, Notyf, SweetAlert, 17 themes | built-in toaster, CSS variables, Bootstrap and Tailwind themes |

## 1. Remove PHPFlasher

Remove PHPFlasher **before** you install Bip. Both convert the session flashes:
if you keep both, a flash may be shown twice, or by one of them only.

```bash
composer remove php-flasher/flasher-symfony
# and each adapter you installed, for example:
composer remove php-flasher/flasher-sweetalert-symfony
```

Then delete:

- `config/packages/flasher.yaml`;
- the `public/vendor/flasher/` folder, created by `flasher:install`;
- the `{{ flasher_render() }}` calls in your templates, if you added any.

Without Symfony Flex, also remove `Flasher\Symfony\FlasherSymfonyBundle` from `config/bundles.php`.

> To migrate step by step instead, keep PHPFlasher but set `flash_bag: false` in `config/packages/flasher.yaml`:
> Bip then handles the session flashes, and your `flash()` calls keep working until you replace them.

## 2. Install Bip

```bash
composer require imamx95/bip
```

PHPFlasher injected its assets into every HTML response. Bip needs one call, once,
in `templates/base.html.twig`, right before `</body>`:

```twig
    {{ bip_toaster() }}
</body>
```

Without Symfony Flex, see the [setup without Flex](../README.md#installation).

## 3. Session flashes

Your `addFlash()` calls keep working, with no change. The types are mapped almost the same way:

| Flash type | PHPFlasher | Bip |
|---|---|---|
| `success` | success | success |
| `error`, `danger` | error | error |
| `warning` | warning | warning |
| `alarm` | warning | **info** |
| `info`, `notice`, `alert` | info | info |
| any other type | not converted | info |

If you use `alarm`, rename it to `warning`. Bip has no option to change this mapping:
if you had a custom `flash_bag` mapping, rename the types in your `addFlash()` calls.

If your flashes contain translation keys, set their domain:

```yaml
# config/packages/bip.yaml
bip:
    flash_translation_domain: messages
```

## 4. PHP API

PHPFlasher's `flash()` helper and `FlasherInterface` become the `Toaster` service,
or the `ToastTrait` in a controller.

```php
// Before
use Flasher\Prime\FlasherInterface;

public function save(FlasherInterface $flasher): Response
{
    $flasher->success('Your profile was updated.', [], 'Profile updated');

    return $this->redirectToRoute('profile');
}
```

```php
// After
use Imamx95\Bip\Toast\Toaster;

public function save(Toaster $toaster): Response
{
    $toaster->success('Profile updated', 'Your profile was updated.');

    return $this->redirectToRoute('profile');
}
```

Watch the order: PHPFlasher takes `(message, options, title)`, Bip takes `(title, description)`.
With no title, PHPFlasher's message becomes Bip's title: `flash()->success('Saved')` becomes `$toaster->success('Saved')`.

| PHPFlasher | Bip |
|---|---|
| `flash()->success($message)`, `flash($message)` | `$toaster->success($message)` or `$this->addFlash('success', $message)` |
| `->error()`, `->warning()`, `->info()` | `$toaster->error()`, `->warning()`, `->info()` |
| `->success($message, [], $title)` | `$toaster->success($title, $message)` |
| `->option('timeout', 8000)` | `$this->toast(Toast::success($title)->duration(8000))` |
| `->option('timeout', 0)` | `->persistent()` |
| `->option('position', 'top-center')` | `bip.position: top-center` in the configuration, or `{{ bip_toaster('top-center') }}` |
| `->preset('entity_saved')` | a factory method ([see below](#presets)) |
| `->created()`, `->updated()`, `->saved()`, `->deleted()` | `$toaster->success('…')` with your own message |
| `->translate()`, `translate: true` | a `TranslatableMessage` as title or description ([Translation](../README.md#translation)) |
| `->priority()`, `->hops()`, `->delay()`, `->keep()` | no equivalent |

For a duration, buttons or an `id`, use the `Toast` object with the `ToastTrait`
(see [The Toast object](../README.md#2-the-toast-object)):

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;

final class InvoiceController extends AbstractController
{
    use ToastTrait;

    public function validate(Invoice $invoice): Response
    {
        // …
        $this->toast(Toast::success('Invoice validated')->duration(8000));

        return $this->redirectToRoute('invoice_index');
    }
}
```

Outside a controller, `$toaster->add(Toast::success(…)->duration(8000))` does the same.

### Presets

```yaml
# Before: config/packages/flasher.yaml
flasher:
    presets:
        entity_saved:
            type: success
            title: Saved
            message: 'The :entity has been saved.'
```

```php
flash()->preset('entity_saved', [':entity' => 'product']);
```

Bip has no presets: write a factory method, which your IDE can complete and PHPStan can check.

```php
// After: src/Toast/AppToasts.php
namespace App\Toast;

use Imamx95\Bip\Toast\Toast;

final class AppToasts
{
    public static function entitySaved(string $entity): Toast
    {
        return Toast::success('Saved')->description(sprintf('The %s has been saved.', $entity));
    }
}
```

```php
$this->toast(AppToasts::entitySaved('product'));
```

## 5. Twig

| PHPFlasher | Bip |
|---|---|
| assets injected automatically (`inject_assets: true`) | `{{ bip_toaster() }}` once, before `</body>` |
| `{{ flasher_render() }}` | `{{ bip_toaster() }}` |

## 6. JavaScript

```js
// Before
import flasher from '@flasher/flasher';

flasher.success('Saved');
flasher.error('Sync failed');
```

```js
// After
import { toast } from '@imamx95/bip';

toast.success('Saved');
toast.error('Sync failed', { description: 'The terminal did not respond.' });
```

Remove `@flasher/flasher` from your `importmap.php` or your `package.json`.
See [From JavaScript](../README.md#4-from-javascript) for `toast.loading()`, `toast.promise()` and the progress bar.

## 7. SweetAlert and dialogs

Bip does not show dialogs from PHP. Depending on what `sweetalert()` was used for:

| Use | Bip |
|---|---|
| Ask for confirmation before an action | `data-bip-confirm` on the form or the button ([Confirmations](../README.md#confirmations)); `data-turbo-confirm` also uses the Bip dialog |
| Ask for confirmation in JavaScript | `await confirm({ title: '…' })` |
| Show a message after a redirect | a toast, possibly `->persistent()` |
| Show a modal window | `<twig:Bip:Dialog>`, with `open` to open it on page load ([Dialogs](../README.md#dialogs)) |

```twig
<form method="post" action="{{ path('client_delete', {id: client.id}) }}"
      data-bip-confirm="Delete this client?"
      data-bip-confirm-label="Delete"
      data-bip-confirm-danger>
    <input type="hidden" name="_token" value="{{ csrf_token('delete' ~ client.id) }}">
    <button class="bip-button bip-button--danger">Delete</button>
</form>
```

## 8. Look and themes

PHPFlasher themes (`flash()->use('theme.amazon')`) have no Bip equivalent.
Bip has a light / dark theme, Bootstrap 5.3 and Tailwind CSS 4 themes, and CSS variables to match your design:
see [Customizing the look](../README.md#customizing-the-look).

## 9. Check that nothing is left

Search the project for what PHPFlasher left behind:

```bash
grep -rnE "use Flasher|flash\(\)|flasher_render|sweetalert\(|@flasher/" src templates assets config importmap.php
```

Then check your toasts in your functional tests, with `BipAssertionsTrait`:

```php
$client->request('POST', '/profile');
$client->followRedirect();

self::assertToastDisplayed('success', 'Profile updated');
```

See [Tests](../README.md#tests).

## What you get next

Once the migration is done, Bip offers what PHPFlasher does not document:

- toasts from a Turbo Stream response, without reloading the page ([Turbo Stream](../README.md#3-from-a-turbo-stream-response));
- toasts from a Live Component action ([Live Components](../README.md#live-components));
- toasts pushed from a Messenger worker or a command ([Real time](../README.md#real-time-mercure));
- business exceptions shown as toasts ([Business exceptions](../README.md#business-exceptions));
- a Web Profiler panel ([Profiler](../README.md#profiler)).
