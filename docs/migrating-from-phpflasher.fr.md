# Migrer depuis PHPFlasher

[English](migrating-from-phpflasher.md) · **Français**

Ce guide fait passer une application Symfony de PHPFlasher 2.x à Bip.
Il a été vérifié sur PHPFlasher 2.6.3 (décembre 2026).

- [Avant de commencer](#avant-de-commencer)
- [1. Retirer PHPFlasher](#1-retirer-phpflasher)
- [2. Installer Bip](#2-installer-bip)
- [3. Flashes de session](#3-flashes-de-session)
- [4. API PHP](#4-api-php)
- [5. Twig](#5-twig)
- [6. JavaScript](#6-javascript)
- [7. SweetAlert et dialogues](#7-sweetalert-et-dialogues)
- [8. Apparence et thèmes](#8-apparence-et-thèmes)
- [9. Vérifier qu'il ne reste rien](#9-vérifier-quil-ne-reste-rien)
- [Et ensuite](#et-ensuite)

## Avant de commencer

Bip demande **PHP 8.2+, Symfony 7.4 LTS ou 8.2+ et AssetMapper**. Si votre application utilise Webpack Encore,
ou une version plus ancienne de Symfony, restez sur PHPFlasher pour l'instant.

Le modèle diffère un peu :

| | PHPFlasher | Bip |
|---|---|---|
| Texte principal | `message`, avec un `title` facultatif | `title`, avec une `description` facultative |
| Position | par notification (option `position`) | pour toute la page (configuration ou `bip_toaster()`) |
| Barre sous la notification | compte à rebours avant fermeture (`progressBar`) | avancement d'une tâche, de 0 à 100 (`progress()`) |
| Presets | `presets` dans la configuration | aucun : utilisez vos propres méthodes de fabrique ([voir plus bas](#presets)) |
| Bibliothèques | Toastr, Noty, Notyf, SweetAlert, 17 thèmes | toaster intégré, variables CSS, thèmes Bootstrap et Tailwind |

## 1. Retirer PHPFlasher

Retirez PHPFlasher **avant** d'installer Bip. Les deux convertissent les flashes de session :
si vous gardez les deux, un flash peut s'afficher deux fois, ou par un seul des deux.

```bash
composer remove php-flasher/flasher-symfony
# et chaque adaptateur installé, par exemple :
composer remove php-flasher/flasher-sweetalert-symfony
```

Supprimez ensuite :

- `config/packages/flasher.yaml` ;
- le dossier `public/vendor/flasher/`, créé par `flasher:install` ;
- les appels `{{ flasher_render() }}` dans vos templates, si vous en aviez ajouté.

Sans Symfony Flex, retirez aussi `Flasher\Symfony\FlasherSymfonyBundle` de `config/bundles.php`.

> Pour migrer pas à pas, gardez PHPFlasher mais mettez `flash_bag: false` dans `config/packages/flasher.yaml` :
> Bip prend alors en charge les flashes de session, et vos appels `flash()` fonctionnent jusqu'à ce que vous les remplaciez.

## 2. Installer Bip

```bash
composer require imamx95/bip
```

PHPFlasher injectait ses assets dans chaque réponse HTML. Bip demande un appel, une seule fois,
dans `templates/base.html.twig`, juste avant `</body>` :

```twig
    {{ bip_toaster() }}
</body>
```

Sans Symfony Flex, voir l'[installation sans Flex](../README.fr.md#installation).

## 3. Flashes de session

Vos appels `addFlash()` continuent de fonctionner, sans changement. Les types sont convertis presque de la même façon :

| Type de flash | PHPFlasher | Bip |
|---|---|---|
| `success` | success | success |
| `error`, `danger` | error | error |
| `warning` | warning | warning |
| `alarm` | warning | **info** |
| `info`, `notice`, `alert` | info | info |
| tout autre type | non converti | info |

Si vous utilisez `alarm`, renommez-le en `warning`. Bip n'a pas d'option pour changer cette correspondance :
si vous aviez une correspondance `flash_bag` personnalisée, renommez les types dans vos appels `addFlash()`.

Si vos flashes contiennent des clés de traduction, indiquez leur domaine :

```yaml
# config/packages/bip.yaml
bip:
    flash_translation_domain: messages
```

## 4. API PHP

Le helper `flash()` et `FlasherInterface` de PHPFlasher deviennent le service `Toaster`,
ou le `ToastTrait` dans un contrôleur.

```php
// Avant
use Flasher\Prime\FlasherInterface;

public function save(FlasherInterface $flasher): Response
{
    $flasher->success('Votre profil a été mis à jour.', [], 'Profil mis à jour');

    return $this->redirectToRoute('profile');
}
```

```php
// Après
use Imamx95\Bip\Toast\Toaster;

public function save(Toaster $toaster): Response
{
    $toaster->success('Profil mis à jour', 'Votre profil a été mis à jour.');

    return $this->redirectToRoute('profile');
}
```

Attention à l'ordre : PHPFlasher prend `(message, options, title)`, Bip prend `(title, description)`.
Sans titre, le message de PHPFlasher devient le titre de Bip : `flash()->success('Enregistré')` devient `$toaster->success('Enregistré')`.

| PHPFlasher | Bip |
|---|---|
| `flash()->success($message)`, `flash($message)` | `$toaster->success($message)` ou `$this->addFlash('success', $message)` |
| `->error()`, `->warning()`, `->info()` | `$toaster->error()`, `->warning()`, `->info()` |
| `->success($message, [], $title)` | `$toaster->success($title, $message)` |
| `->option('timeout', 8000)` | `$this->toast(Toast::success($title)->duration(8000))` |
| `->option('timeout', 0)` | `->persistent()` |
| `->option('position', 'top-center')` | `bip.position: top-center` dans la configuration, ou `{{ bip_toaster('top-center') }}` |
| `->preset('entity_saved')` | une méthode de fabrique ([voir plus bas](#presets)) |
| `->created()`, `->updated()`, `->saved()`, `->deleted()` | `$toaster->success('…')` avec votre propre message |
| `->translate()`, `translate: true` | un `TranslatableMessage` comme titre ou description ([Traduction](../README.fr.md#traduction)) |
| `->priority()`, `->hops()`, `->delay()`, `->keep()` | pas d'équivalent |

Pour une durée, des boutons ou un `id`, utilisez l'objet `Toast` avec le `ToastTrait`
(voir [L'objet Toast](../README.fr.md#2-lobjet-toast)) :

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;

final class InvoiceController extends AbstractController
{
    use ToastTrait;

    public function validate(Invoice $invoice): Response
    {
        // …
        $this->toast(Toast::success('Facture validée')->duration(8000));

        return $this->redirectToRoute('invoice_index');
    }
}
```

Hors d'un contrôleur, `$toaster->add(Toast::success(…)->duration(8000))` fait la même chose.

### Presets

```yaml
# Avant : config/packages/flasher.yaml
flasher:
    presets:
        entity_saved:
            type: success
            title: Enregistré
            message: ':entity a été enregistré.'
```

```php
flash()->preset('entity_saved', [':entity' => 'Le produit']);
```

Bip n'a pas de presets : écrivez une méthode de fabrique, que votre IDE complète et que PHPStan vérifie.

```php
// Après : src/Toast/AppToasts.php
namespace App\Toast;

use Imamx95\Bip\Toast\Toast;

final class AppToasts
{
    public static function entitySaved(string $entity): Toast
    {
        return Toast::success('Enregistré')->description(sprintf('%s a été enregistré.', $entity));
    }
}
```

```php
$this->toast(AppToasts::entitySaved('Le produit'));
```

## 5. Twig

| PHPFlasher | Bip |
|---|---|
| assets injectés automatiquement (`inject_assets: true`) | `{{ bip_toaster() }}` une fois, avant `</body>` |
| `{{ flasher_render() }}` | `{{ bip_toaster() }}` |

## 6. JavaScript

```js
// Avant
import flasher from '@flasher/flasher';

flasher.success('Enregistré');
flasher.error('Échec de la synchronisation');
```

```js
// Après
import { toast } from '@imamx95/bip';

toast.success('Enregistré');
toast.error('Échec de la synchronisation', { description: "Le terminal n'a pas répondu." });
```

Retirez `@flasher/flasher` de votre `importmap.php` ou de votre `package.json`.
Voir [Depuis JavaScript](../README.fr.md#4-depuis-javascript) pour `toast.loading()`, `toast.promise()` et la barre de progression.

## 7. SweetAlert et dialogues

Bip n'affiche pas de dialogue depuis PHP. Selon l'usage que vous faisiez de `sweetalert()` :

| Usage | Bip |
|---|---|
| Demander une confirmation avant une action | `data-bip-confirm` sur le formulaire ou le bouton ([Confirmations](../README.fr.md#confirmations)) ; `data-turbo-confirm` utilise aussi le dialogue de Bip |
| Demander une confirmation en JavaScript | `await confirm({ title: '…' })` |
| Afficher un message après une redirection | un toast, éventuellement `->persistent()` |
| Afficher une fenêtre modale | `<twig:Bip:Dialog>`, avec `open` pour l'ouvrir au chargement ([Dialogues](../README.fr.md#dialogues)) |

```twig
<form method="post" action="{{ path('client_delete', {id: client.id}) }}"
      data-bip-confirm="Supprimer ce client ?"
      data-bip-confirm-label="Supprimer"
      data-bip-confirm-danger>
    <input type="hidden" name="_token" value="{{ csrf_token('delete' ~ client.id) }}">
    <button class="bip-button bip-button--danger">Supprimer</button>
</form>
```

## 8. Apparence et thèmes

Les thèmes de PHPFlasher (`flash()->use('theme.amazon')`) n'ont pas d'équivalent dans Bip.
Bip propose un thème clair / sombre, des thèmes Bootstrap 5.3 et Tailwind CSS 4, et des variables CSS pour suivre votre charte :
voir [Personnaliser l'apparence](../README.fr.md#personnaliser-lapparence).

## 9. Vérifier qu'il ne reste rien

Cherchez dans le projet ce que PHPFlasher a laissé :

```bash
grep -rnE "use Flasher|flash\(\)|flasher_render|sweetalert\(|@flasher/" src templates assets config importmap.php
```

Puis vérifiez vos toasts dans vos tests fonctionnels, avec `BipAssertionsTrait` :

```php
$client->request('POST', '/profile');
$client->followRedirect();

self::assertToastDisplayed('success', 'Profil mis à jour');
```

Voir [Tests](../README.fr.md#tests).

## Et ensuite

Une fois la migration faite, Bip propose ce que PHPFlasher ne documente pas :

- des toasts depuis une réponse Turbo Stream, sans recharger la page ([Turbo Stream](../README.fr.md#3-depuis-une-réponse-turbo-stream)) ;
- des toasts depuis une action de Live Component ([Live Components](../README.fr.md#live-components)) ;
- des toasts poussés depuis un worker Messenger ou une commande ([Temps réel](../README.fr.md#temps-réel-mercure)) ;
- des exceptions métier affichées en toast ([Exceptions métier](../README.fr.md#exceptions-métier)) ;
- un panneau dans le Web Profiler ([Profiler](../README.fr.md#profiler)).
