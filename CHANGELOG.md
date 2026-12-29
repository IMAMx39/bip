# Changelog

## 1.4.3 — 2026-12-29

### Security

- **Private toasts after logout**: with `bip.mercure` and Turbo, a toast that was still displayed (for example a persistent one) stayed on the screen after a logout or a change of account, where the next person on the same computer could read it. The toasts of the previous user are now removed.

### Fixed

- **Toasts of a form in a Turbo Frame**: after a redirect, the toasts and the flash messages were lost, because Turbo only keeps the frame of the page it receives. This includes the forms opened in a Bip dialog, and those of Creno Calendar with its `frame` option. They are now displayed.
- A toast rendered by Twig was displayed twice when its `<template>` was added to the page at the same time as the toast container.

## 1.4.2 — 2026-12-22

### Changed

- **Shorter list of required packages**: `symfony/framework-bundle` replaces `symfony/config`, `symfony/dependency-injection`, `symfony/http-foundation` and `symfony/http-kernel`, which it already installs. The patched minimum versions of 1.4.1 still apply. Nothing to do in your application.

### Fixed

- Documentation: the supported Symfony versions are 7.4 LTS and 8.2 or later (8.0 and 8.1 are refused since 1.4.1).

## 1.4.1 — 2026-12-21

### Security

- **Minimum versions raised to patched releases** of the dependencies affected by the December 2026 security advisories: `twig/twig` 3.32.1, `symfony/http-foundation` and `symfony/http-kernel` 7.4.27 or 8.2.2. Symfony 8.0 and 8.1 are no longer supported: use 7.4 or 8.2. Also update the other Symfony packages of your application (`composer audit` lists them).
- Development: `symfony/ux-live-component` 2.36.5 / 3.9.1, `symfony/security-bundle` 7.4.27 / 8.2.2, and Vitest 5 for the JavaScript tests (Node.js 22.12 or later).

## 1.4.0 — 2026-12-15

### Added

- **Documentation site in English and French**, with a link in the header to switch between the two.
- `CONTRIBUTING.md`, `SECURITY.md`, and issue and pull request templates.

### Changed

- **Developer messages are now in English**: exceptions, logs, browser console messages, help of the `bip:toast` command, configuration reference (`config:dump-reference bip`), `BipAssertionsTrait` failure messages and the Profiler panel. The public API does not change, and neither do the translated labels shown to your users. If your application or your tests check the exact text of one of these messages, update the expected text.
- The comments of the source code and this changelog are also in English.

### Fixed

- **Truncated toast after morphing**: when a toast morphed into another one (loading → success), its text often wrapped onto a second line and its button was cut off at the bottom. The measured width was rounded, sometimes to a fraction of a pixel less than the text needed.

## 1.3.4 — 2026-12-15

### Fixed

- **HTTP cache with SecurityBundle**: the 1.3.3 fix was not enough when SecurityBundle is installed. `{{ bip_toaster() }}` read the logged-in user on every page, which made it private for anonymous visitors. The user is now only read when a feature needs it: `bip.mercure`, or the `switch_user` reminder of `bip.security`. With either of them, the page stays private, because its content depends on the user; `security: { switch_user: false }` keeps the other security toasts without this effect.

## 1.3.3 — 2026-12-15

### Fixed

- **Session started for anonymous visitors**: `{{ bip_toaster() }}` started the session on every page, even without any toast to display. Symfony then made the page private, and so excluded from the shared HTTP cache. The session is now only read if the visitor already has one, or if it was started during the request.
- **Persistent toast closing by itself**: a paused toast (hover, keyboard focus, hidden tab) replaced by a persistent or loading toast with the same `id` closed when the timers resumed. The "offline" toast was affected.
- **Toast closing under the mouse**: a toast updated while hovered restarted its timer. It now waits for the mouse to leave, and keeps its full duration. A toast that has the keyboard focus also stays paused when the mouse leaves it.
- **Lost confirmation**: pressing Escape or clicking the backdrop during the closing animation replaced the answer already given; `confirm()` returned `false` after a click on "Confirm". The first answer counts. `prompt()` and `<twig:Bip:Dialog>` are fixed too.
- **Security, action URLs**: a `javascript:` URL containing a tab, a line break or a control character (`java\nscript:`) passed the filter of toast actions. Only applications that build the URL of an action from user input were exposed.

## 1.3.2 — 2026-12-14

### Fixed

- **Mercure authorization cookie that cannot be created**: when symfony/mercure could not create the cookie (hub on another domain, such as a page on `localhost` and a hub on `127.0.0.1`, or a `__Secure-` cookie with a hub over HTTP), `{{ bip_toaster() }}` threw an exception and the whole page failed for a logged-in user. Bip now logs a warning and displays the page without real-time toasts.

## 1.3.1 — 2026-12-14

### Fixed

- **Real time with a Mercure 1.x hub**: no `ToastPublisher` or `ToastStamp` toast arrived. The browser subscribed with `topic=`, which the Mercure 1.0 protocol refuses (400); it now uses `match=` when the hub speaks protocol 1.0 (`protocol_version` of symfony/mercure-bundle 0.7+), and keeps `topic=` for a 0.x hub. `ToastPublisher::getProtocolVersion()` returns `1.0` or `0.x`.

## 1.3.0 — 2026-12-14

### Added

- **`bip.spring`**: stiffness (`stiffness`) and damping (`damping`) of the spring that animates the toasts, which can be set in the configuration instead of only in JavaScript (`new Toaster(element, { spring })`).

## 1.2.0 — 2026-12-14

### Added

- **`ToastStamp`** (Messenger): attached to a message, it shows a success toast when the message has been processed, or a failure toast when its processing has failed for good, through Mercure. The middleware is added to every bus without configuration; a loading toast with the same id (`$stamp->getId()`) morphs into a success or an error.
- **Business exceptions as toasts**: an exception listed in `bip.exceptions` (`App\Domain\OutOfStock: warning`) or implementing `ToastableException` is shown as a toast instead of the error page. A Turbo form receives a Turbo Stream (422) and keeps its page; other HTML requests go back to the previous page (303). Wrapped exceptions (`getPrevious()`, synchronous Messenger bus) are found, and the exception is logged as `info` and not as an error.
- **`bip:toast` command**: `bin/console bip:toast <user> "Title" --type=success` sends a toast through Mercure, to try out the configuration without writing code (options `--description`, `--id`, `--duration`, `--persistent`, `--progress`, `--action`, `--locale`).
- **Bootstrap and Tailwind themes**: `bip-bootstrap.css` (Bootstrap 5.3) and `bip-tailwind.css` (Tailwind CSS 4) connect the Bip variables to those of the framework: font, border radius, shadow, colors and dark mode (`data-bs-theme`, `dark` class).
- `Toast::getId()`.

## 1.1.0 — 2026-12-14

### Fixed

- Automatic errors: the toast of a 401, 403 or 5xx response to a Turbo form or frame did not appear when the response was HTML (the normal case with Symfony). Turbo 8 replaced the page with the error page, and the toast with it. Bip now keeps the page (and the user's input) and shows the toast; in debug mode, a 5xx still shows the exception page. New option `auto_errors.keep_page` (`null` by default, `true`, `false` for the previous behavior).

### Added

- **`data-bip-confirm`**: declarative confirmation on a form, a submit button, a link or any clickable element, with or without Turbo (`data-bip-confirm-message`, `-label`, `-cancel-label`, `-danger`). `{{ stimulus_controller('imamx95/bip/confirm', …) }}` is no longer needed, but remains available. Elements added after the page has loaded (Turbo Stream, Live Component) are supported.
- **End-to-end tests** (Playwright): a small Symfony application with Turbo, in Chromium, checks the toasts after a redirect, Turbo navigations, Turbo Streams, confirmations and the fixes of 1.0.1.
- **Pause when the tab is hidden**: toasts no longer close while the tab is in the background. A toast received during that time (Mercure, Turbo Stream) keeps its full duration for when the user comes back.

## 1.0.1 — 2026-12-11

### Fixed

- The action links of toasts are no longer prefetched by Turbo on hover (`data-turbo-prefetch="false"`). Hovering the "Exit" button of the `switch_user` reminder was enough to leave the impersonated account.
- Turbo navigation: the first toast of the new page has the labels of that page (after a language change, it kept those of the previous page). The options are now applied as early as `turbo:before-render`.
- Turbo navigation: a toast received during the render (login or logout flash…) could be displayed truncated. Turbo briefly takes the permanent container out of the page, and the toast was measured there with a height of zero. It now waits for the container to come back.

## 1.0.0 — 2026-12-11

First stable version: the public API (PHP, Twig, JavaScript, configuration) now follows semantic versioning.
Classes and methods marked `@internal` are not part of it.

### Added

**Translation**

- Translated interface labels (English, French, German, Spanish, Italian, Dutch, Portuguese; `bip` domain), in the language of the request. `bip_label()` Twig function.
- `Toast` accepts a `TranslatableMessage` for the title, the description and the label of the actions, translated when the toast is added.
- `flash_translation_domain` option to translate the `addFlash()` messages converted to toasts.
- `ToastTrait::toastStream()`, `Toaster::streamResponse()` and `Toaster::stream()`: Turbo Stream responses with translated messages.
- JavaScript: `setLabels()`, `label()`, `DEFAULT_LABELS`.

**Toasts**

- **POST actions**: `->action('Undo', $url, method: 'POST', csrfTokenId: 'restore42')` shows a button that submits a POST form with a CSRF token (`_token` field), intercepted by Turbo if it is present. The token is generated by the `Toaster` (`symfony/security-csrf`). In JavaScript: `actions: [{ label, url, method: 'POST', token }]`.
- **Progress bar**: `Toast::progress()` and the `progress` JavaScript option (0 to 100); `toast.progress(id, value)` moves the bar forward without showing the toast again. The same toast sent again with another progress value (Mercure, Turbo Stream) only moves the bar.
- **`toast.promise()`** in JavaScript: a loading toast that morphs into a success or an error depending on the promise; a `Response` that is not 2xx counts as an error.
- **Collapsed stack**: `stack: collapsed` option; the stack unfolds on hover or keyboard focus and pauses the timers.
- **Sound and vibration** (`bip.feedback`, disabled by default): one signal per type, with sounds generated by the browser or your own files, adjustable per page (`bip_toaster(sound: …, vibrate: …)`) and per toast (`->sound()`, `->vibrate()`, `->silent()`, JavaScript options `sound` / `vibrate`). `toast.mute()` lets the user turn everything off.

**Dialogs**

- **`prompt()`**: input dialog that replaces `window.prompt()` (required field, type, multiline, validation).

**Integrations**

- **Real time (Mercure)**: `ToastPublisher::push($user, $toast, locale: 'fr')` shows a toast to a user from a Messenger worker or a command. `{{ bip_toaster() }}` subscribes the logged-in user to their private topic and prepares the authorization cookie. `bip.mercure` configuration (disabled by default).
- **Live Components**: `LiveToastTrait` to show a toast from a `#[LiveAction]`.
- **Automatic errors**: toasts for 5xx, 401 (expired session, button to log in again) and 403 responses, network errors of Turbo forms and frames, and going offline. `bip.auto_errors` configuration (enabled by default).
- **Login and security** (`bip.security`, disabled by default): toasts for login ("Welcome, …"), logout and protected pages, and a "You are acting as …" reminder with an Exit button on every page during a `switch_user`. Stateless firewalls are ignored; "remember me" logins and two-factor authentication (scheb/2fa) are taken into account.

**Tools**

- **Test helpers**: `BipAssertionsTrait` for `WebTestCase` (`assertToastDisplayed()`, `assertNoToast()`, `assertToastCount()`, `getDisplayedToasts()`), on rendered pages as well as on Turbo Stream responses.
- **Profiler panel**: toasts displayed on the page, queued for the next page, and sent during the request with their channel (session, Turbo Stream, Live Component, Mercure); counter in the debug toolbar.

### Fixed

- Turbo navigation: the options of `{{ bip_toaster() }}` rendered for the new page are applied (the `data-turbo-permanent` container kept those of the first page). Labels follow a language change, and the Mercure subscription follows the user after a login, a logout or a `switch_user`.

### Upgrading from 0.1

- Without the Translation component (or for a language without a provided translation), the default labels are in **English** (`Close`, `Cancel`, `Confirm`…) instead of French. Install `symfony/translation` to have them in French.
- Automatic error toasts are **enabled by default**: set `auto_errors: false` to go back to the 0.1 behavior.
- `Toast::getTitle()` returns `string|TranslatableInterface`; new `Toast::getDescription()` method.
- An identical toast sent again (same id, same content) is no longer shown again: only its timer restarts.

## 0.1.1 — 2026-12-10

- Symfony UX 3.x compatibility (`symfony/stimulus-bundle` and `symfony/ux-twig-component`): the installation failed on a new Symfony 8.2 project.
- Symfony 8.2: the CSS and the Stimulus controllers are registered with AssetMapper again, now that it is a separate bundle (`AssetMapperBundle`, `asset_mapper:` key).

## 0.1.0 — 2026-12-10

First public version. Compatible with Symfony 7.4 LTS and 8.x, PHP 8.2 or later.

- Toasts: success, error, warning, info and loading types; spring animation; in-place morphing by id; actions (links or callbacks); pause on hover and focus; limit on visible toasts; 6 positions.
- Automatic conversion of regular `addFlash()` messages (can be disabled).
- PHP API: `Toast`, `Toaster`, `ToastTrait`, `ToastStream` (Turbo Stream).
- Twig functions `bip_toaster()` and `bip_toast_stream()`.
- Twig components `<twig:Bip:Alert>` and `<twig:Bip:Dialog>`.
- Stimulus controllers: toaster, dialog, confirm, alert; replacement for `data-turbo-confirm`.
- JavaScript API: `toast()`, `confirm()`, `Toaster`, `AnimatedDialog`, `Spring`.
- Light / dark theme through CSS variables; `prefers-reduced-motion` respected.
