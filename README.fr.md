<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/art/indigo/banner-dark.png">
        <img src="docs/art/indigo/banner-light.png" alt="Bip, toasts, alertes et dialogues animés pour Symfony UX" width="640">
    </picture>
</p>

# Bip

[English](README.md) · **Français**

**La couche de notifications des applications Symfony UX (Turbo, Live Components, Mercure).**

Vos `addFlash()` existants deviennent des toasts, **sans toucher aux contrôleurs**.

[![Version](https://img.shields.io/packagist/v/imamx95/bip.svg)](https://packagist.org/packages/imamx95/bip)
[![Téléchargements](https://img.shields.io/packagist/dt/imamx95/bip.svg)](https://packagist.org/packages/imamx95/bip/stats)
[![PHP](https://img.shields.io/packagist/dependency-v/imamx95/bip/php.svg)](https://packagist.org/packages/imamx95/bip)
[![Licence](https://img.shields.io/packagist/l/imamx95/bip.svg)](LICENSE)
[![CI](https://github.com/IMAMx39/bip/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/IMAMx39/bip/actions/workflows/ci.yml)

**[Démo en ligne : bip-lab.imamdev.fr](https://bip-lab.imamdev.fr/)** · [Documentation](#sommaire) · [Changelog](CHANGELOG.md)

<picture>
    <source media="(prefers-reduced-motion: reduce)" srcset="docs/images/toasts.png">
    <img src="docs/images/demo.gif" alt="Trois démos de Bip Lab : un Turbo Stream ajoute une ligne et son toast sans recharger la page, une action de Live Component affiche un toast, puis un worker Messenger pousse par Mercure un toast d'import dont la barre de progression se remplit avant de passer en succès" width="800">
</picture>

## Installer en deux étapes

**1.** Installez le bundle (Symfony Flex l'active et enregistre ses contrôleurs Stimulus) :

```bash
composer require imamx95/bip
```

**2.** Placez le conteneur une seule fois dans `templates/base.html.twig`, juste avant `</body>` :

```twig
{{ bip_toaster() }}
```

Vos flashes sont désormais des toasts. Il faut PHP 8.2+, Symfony 7.4 LTS ou 8.2+ et AssetMapper ;
voir les [Prérequis](#prérequis) et l'[installation sans Flex](#installation).

## Pourquoi Bip ?

Bip est conçu pour les applications Symfony qui utilisent Hotwire : les toasts suivent vos requêtes Turbo,
vos Live Components et vos tâches de fond, avec des API PHP, Twig et JavaScript qui partagent le même modèle.
Si vous avez besoin de Laravel ou d'un large choix de bibliothèques de notifications, PHPFlasher convient mieux.

| | Bip | PHPFlasher |
|---|---|---|
| Turbo | Drive, Frames et Streams : toasts depuis une réponse Turbo Stream (`ToastStream`, `$this->toastStream()`) | Turbo Drive |
| Toasts depuis une action de Live Component (`LiveToastTrait`) | Oui | Non documenté (Livewire sous Laravel) |
| Toasts poussés depuis un worker Messenger ou une commande (`ToastPublisher` Mercure, `ToastStamp`) | Oui | Non documenté |
| Toast mis à jour sur place (même `id`, chargement → succès, `toast.promise()`) | Oui | Non documenté |
| Confirmations | `<dialog>` natif, `data-bip-confirm` déclaratif (remplace aussi `data-turbo-confirm`) | Dialogues SweetAlert |
| Tests | Assertions `assertToastDisplayed()` et panneau du Web Profiler | Non documenté |
| Installation | Un appel Twig : `{{ bip_toaster() }}` | Assets injectés automatiquement dans les réponses HTML |
| Frameworks | Symfony 7.4+ | Symfony 7+ et Laravel 11+ (2.x) ; PHP 5.3+ et Symfony 2+ avec la 1.x |
| Apparence | Toaster intégré ; thèmes clair / sombre, Bootstrap 5.3 et Tailwind CSS 4 | 4 bibliothèques (Toastr, Noty, Notyf, SweetAlert) et 17 thèmes |

<sub>Colonne PHPFlasher vérifiée sur [php-flasher.io](https://php-flasher.io/) et Packagist (version 2.6.3), décembre 2026.
« Non documenté » signifie que nous n'avons pas trouvé la fonctionnalité dans sa documentation, pas qu'elle est impossible.</sub>

Vous venez de PHPFlasher ? Le [guide de migration](docs/migrating-from-phpflasher.fr.md) fait la correspondance entre son API et celle de Bip.

### Ce que vous obtenez


- **Zéro migration** : les flashes `success`, `error`/`danger`, `warning`, `info`/`notice` s'affichent en toasts.
- **Animations physiques** (ressort masse / raideur / amortissement) : une animation interrompue garde son élan.
- **Transformation sur place** : un toast renvoyé avec le même `id` se transforme (chargement → succès).
- **Turbo** : compatible Turbo Drive, Turbo Frames et Turbo Streams ; les toasts survivent aux navigations.
- **Dialogues** sur `<dialog>` natif (focus piégé, Échap) et confirmation déclarative (`data-bip-confirm`, qui remplace aussi `data-turbo-confirm`).
- **Temps réel** : toasts poussés depuis un worker Messenger ou une commande (Mercure), et depuis une `#[LiveAction]` ;
  toast automatique de fin de tâche Messenger (`ToastStamp`) et commande `bip:toast` pour essayer.
- **Exceptions métier** : une règle métier refusée s'affiche en toast au lieu de la page d'erreur, sans `try`/`catch`.
- **Traduit** en 7 langues, avec toasts d'erreur automatiques (5xx, 401, 403, hors ligne) et toasts de connexion.
- **Thème clair / sombre**, thèmes Bootstrap 5.3 et Tailwind CSS 4, `prefers-reduced-motion` respecté,
  aucune dépendance JS hors Stimulus.

> **Statut : 1.4, stable.** L'API publique suit le [versionnage sémantique](https://semver.org/lang/fr/) ;
> les changements sont listés dans le [CHANGELOG](CHANGELOG.md) (en anglais).


## Essayer : Bip Lab

[Bip Lab](https://github.com/IMAMx39/bip-lab) est une application Symfony 8 qui montre Bip en action :
toasts, Turbo Streams, dialogues, confirmations, erreurs automatiques, exceptions métier, Mercure,
Live Components, connexion, réglages et tests. Chaque page affiche à gauche le code qui s'exécute et,
à droite, le bouton pour l'essayer.

**Démo en ligne : [bip-lab.imamdev.fr](https://bip-lab.imamdev.fr/)**. Connectez-vous avec `alice@bip.lab` et le mot de passe `demo`
pour recevoir les toasts en temps réel.

Pour le lancer sur votre machine :

```bash
git clone https://github.com/IMAMx39/bip-lab.git && cd bip-lab
composer install
docker compose up -d        # hub Mercure
symfony serve -d
```

Ouvrez ensuite http://127.0.0.1:8000. Il faut PHP 8.4+, Composer, la [Symfony CLI](https://symfony.com/download)
et Docker ; le [README du lab](https://github.com/IMAMx39/bip-lab#readme) donne le détail.

## Sommaire

- [Installer en deux étapes](#installer-en-deux-étapes)
- [Pourquoi Bip ?](#pourquoi-bip-)
- [Essayer : Bip Lab](#essayer--bip-lab)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Démarrage rapide](#démarrage-rapide)
- [Toasts](#toasts) : [flashes](#1-flashes-existants), [objet Toast](#2-lobjet-toast), [Turbo Stream](#3-depuis-une-réponse-turbo-stream), [JavaScript](#4-depuis-javascript)
- [Alertes](#alertes)
- [Dialogues](#dialogues)
- [Confirmations](#confirmations)
- [Temps réel (Mercure)](#temps-réel-mercure)
- [Live Components](#live-components)
- [Erreurs automatiques](#erreurs-automatiques)
- [Exceptions métier](#exceptions-métier)
- [Connexion et sécurité](#connexion-et-sécurité)
- [Son et vibration](#son-et-vibration)
- [Recettes](#recettes)
- [Traduction](#traduction)
- [Tests](#tests)
- [Profiler](#profiler)
- [Configuration](#configuration)
- [Personnaliser l'apparence](#personnaliser-lapparence)
- [Comment ça marche](#comment-ça-marche)
- [Contribuer](#contribuer)

## Prérequis

| | Version |
|---|---|
| PHP | 8.2 ou plus (8.4 ou plus avec Symfony 8) |
| Symfony | 7.4 LTS ou 8.2+ |
| Symfony UX | StimulusBundle et TwigComponent 2.20 ou plus, ou 3.x |
| Assets | AssetMapper |
| Turbo | facultatif (`symfony/ux-turbo`), pour les Turbo Streams et `data-turbo-confirm` |

## Installation

```bash
composer require imamx95/bip
```

> Vous venez de la 0.1 ? Quatre comportements changent en 1.0 : voir
> [Mettre à jour depuis 0.1](CHANGELOG.md#upgrading-from-01) dans le CHANGELOG.

Avec **Symfony Flex**, le bundle et ses contrôleurs Stimulus sont activés automatiquement.
Sans Flex, ajoutez-les à la main :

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

Ensuite, placez le conteneur **une seule fois** dans `templates/base.html.twig`, juste avant `</body>` :

```twig
    {{ bip_toaster() }}
</body>
```

C'est tout : vos `addFlash()` s'affichent désormais en toasts.

### API JavaScript

Avec Flex, le module `@imamx95/bip` est ajouté à `importmap.php`, et `import { toast } from '@imamx95/bip'`
fonctionne directement. Sans Flex, déclarez-le à la main :

```php
// importmap.php
return [
    // …
    '@imamx95/bip' => [
        'path' => '@imamx95/bip/index.js',
    ],
];
```

## Démarrage rapide

```php
// Un contrôleur existant, inchangé
$this->addFlash('success', 'Commande enregistrée');

return $this->redirectToRoute('order_index');
```

La page suivante affiche un toast vert « Commande enregistrée », qui disparaît au bout de 4 secondes.

## Toasts

### 1. Flashes existants

Aucune modification n'est nécessaire. Les types de flash sont convertis ainsi :

| Flash Symfony | Toast |
|---|---|
| `success` | succès (vert) |
| `error`, `danger` | erreur (rouge) |
| `warning` | avertissement (orange) |
| `info`, `notice` et tout autre type | info (bleu) |

Pour garder vos flashes affichés à l'ancienne, passez `convert_flashes: false` (voir [Configuration](#configuration)).

### 2. L'objet `Toast`

Pour une description, des boutons ou une durée précise, utilisez l'objet `Toast` avec le `ToastTrait` :

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InvoiceController extends AbstractController
{
    use ToastTrait;

    #[Route('/factures/{id}/valider', name: 'invoice_validate', methods: ['POST'])]
    public function validate(Invoice $invoice): Response
    {
        // …

        $this->toast(
            Toast::success('Facture validée')
                ->description(sprintf('Envoyée à %s', $invoice->getEmail()))
                ->action('Ouvrir', $this->generateUrl('invoice_show', ['id' => $invoice->getId()]))
                ->action('Télécharger le PDF', $this->generateUrl('invoice_pdf', ['id' => $invoice->getId()]))
        );

        return $this->redirectToRoute('invoice_index');
    }
}
```

`Toast` est immuable : chaque méthode renvoie une nouvelle instance.

| Méthode | Effet |
|---|---|
| `Toast::success()`, `::error()`, `::warning()`, `::info()`, `::loading()` | Crée un toast avec son titre |
| `Toast::create(ToastType $type, string $titre)` | Idem, avec le type en paramètre |
| `->description(?string $texte)` | Ligne secondaire sous le titre |
| `->id(?string $id)` | Si un toast visible a le même id, il se transforme sur place |
| `->duration(?int $ms)` | Durée d'affichage en millisecondes (`null` = jusqu'à fermeture) |
| `->persistent()` | Reste affiché jusqu'à fermeture |
| `->sound(?bool)`, `->vibrate(?bool)`, `->silent()` | Son et vibration de ce toast, quelle que soit la configuration (voir [Son et vibration](#son-et-vibration)) |
| `->progress(?float $pourcentage)` | Barre de progression, de 0 à 100 (voir [Import avec progression](#import-avec-progression-messenger--mercure)) |
| `->action(string $libellé, string $url)` | Bouton-lien ; le premier est mis en avant |
| `->action($libellé, $url, method: 'POST', csrfTokenId: 'id')` | Bouton qui envoie un formulaire POST, avec jeton CSRF (voir [Annuler une suppression](#supprimer-puis-annuler-depuis-le-toast)) |

#### Depuis un service

Le service `Imamx95\Bip\Toast\Toaster` est injectable partout (gestionnaire de formulaire, listener, etc.) :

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
                Toast::warning('Stock bas')
                    ->description(sprintf('Il reste %d unités de %s.', $product->getStock(), $product->getReference()))
                    ->persistent()
            );
        }
    }
}
```

Raccourcis : `$toaster->success($titre, $description)`, `->error()`, `->warning()`, `->info()`.

Les toasts sont stockés en session, comme des flashes : ils survivent à une redirection et s'affichent au prochain rendu de `{{ bip_toaster() }}`.

### 3. Depuis une réponse Turbo Stream

Pour afficher un toast **sans recharger la page** :

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;

// Dans un contrôleur qui utilise ToastTrait
#[Route('/panier/ajouter/{id}', methods: ['POST'])]
public function addToCart(Product $product): Response
{
    // …

    return $this->toastStream(Toast::success('Ajouté au panier')->description($product->getName()));
}
```

`toastStream()` accepte plusieurs toasts : `$this->toastStream($toast1, $toast2)`.
Hors contrôleur, utilisez `$toaster->streamResponse(...)` (service `Toaster`).

`ToastStream::response()` (méthode statique, sans service) fonctionne aussi, mais ne traduit pas les
messages traduisibles (voir [Traduction](#traduction)).

Dans un template `*.stream.html.twig` qui met déjà la page à jour, ajoutez simplement :

```twig
{{ bip_toast_stream(toast) }}
```

Voir la recette [Ajouter une ligne en Turbo Stream](#ajouter-une-ligne-sans-recharger-turbo-stream).

### 4. Depuis JavaScript

```js
import { toast } from '@imamx95/bip';

toast.success('Enregistré');
toast.error('Synchronisation échouée', { description: "Le terminal n'a pas répondu." });

// Objet complet
toast({ type: 'warning', title: 'Stock bas', duration: null });
```

**Chargement puis succès** : en réutilisant le même `id`, le toast se transforme au lieu d'en empiler un second.

```js
toast.loading('Génération du PDF…', { id: 'pdf-42' });

try {
    const url = await generatePdf(42);
    toast.success('PDF prêt', { id: 'pdf-42', actions: [{ label: 'Ouvrir', url }] });
} catch (e) {
    toast.error('La génération a échoué', { id: 'pdf-42' });
}
```

![Toast transformé de « chargement » en « succès »](docs/images/chargement-succes.png)

**Avec une promesse** : `toast.promise()` fait la même chose en une ligne.

```js
await toast.promise(generatePdf(42), {
    loading: 'Génération du PDF…',
    success: (url) => ({ title: 'PDF prêt', actions: [{ label: 'Ouvrir', url }] }),
    error: (e) => ({ title: 'La génération a échoué', description: e.message }),
});
```

- Chaque message est une chaîne, un objet (comme pour `toast()`) ou une fonction qui reçoit le résultat ou l'erreur.
- Sans message `success` (ou `error`), le toast de chargement se ferme simplement.
- Une `Response` de `fetch()` dont le statut n'est pas 2xx compte comme une erreur (`httpErrors: false` pour l'éviter).
- `toast.promise()` renvoie la promesse d'origine : vous gardez son résultat et ses erreurs.
- Options : `id` (sinon généré), `httpErrors` (`true` par défaut).

**Barre de progression** : `progress` (0 à 100) ajoute une barre, `toast.progress(id, valeur)` la fait avancer
sans réafficher le toast.

```js
const id = toast.loading('Import des articles…', { progress: 0 });

for (const [index, lot] of lots.entries()) {
    await importer(lot);
    toast.progress(id, ((index + 1) / lots.length) * 100);
}

toast.success(`${lots.length} lots importés`, { id });
```

Renvoyer le même toast (même `id`, même titre) avec une autre valeur de `progress` ne fait aussi qu'avancer la barre :
c'est ce qui se passe avec des mises à jour envoyées par Mercure ou en Turbo Stream.
`toast.progress(id, null)` retire la barre ; le passage en succès ou en erreur la retire aussi.

**Action côté client** :

```js
toast.info('3 lignes supprimées', {
    actions: [{ label: 'Annuler', onClick: () => restoreLines() }],
});
```

**Fermer** : `toast.dismiss(id)` ferme un toast ; `toast.clear()` les ferme tous.

**Sans import**, depuis n'importe quel script (y compris un script tiers) :

```js
window.dispatchEvent(new CustomEvent('bip:toast', {
    detail: { type: 'error', title: 'Échec de connexion' },
}));
```

| Option JS | Type | Description |
|---|---|---|
| `type` | `success`, `error`, `warning`, `info`, `loading` | Type du toast (`info` par défaut) |
| `title` | `string` | Titre (obligatoire) |
| `description` | `string` | Ligne secondaire |
| `id` | `string` | Même id qu'un toast visible = transformation sur place |
| `duration` | `number` ou `null` | Millisecondes ; `null` = jusqu'à fermeture |
| `actions` | `{ label, url?, method?, token?, onClick? }[]` | Boutons ; le premier est mis en avant. `method: 'POST'` envoie un formulaire, avec `token` dans le champ `_token` |
| `progress` | `number` ou `null` | Barre de progression, de 0 à 100 |
| `sound`, `vibrate` | `boolean` | Force (`true`) ou coupe (`false`) le son ou la vibration de ce toast |

Les toasts se mettent en pause au survol, au focus clavier, et tant que l'onglet est en arrière-plan :
un toast arrivé pendant que l'utilisateur est sur un autre onglet (fin d'export via Mercure…) l'attend.

## Alertes

Messages intégrés à la page, rendus par un composant Twig, sans JavaScript (sauf pour l'option `dismissible`) :

```twig
<twig:Bip:Alert type="warning" title="Client au-dessus de son encours">
    Encours autorisé 15 000 € · actuel 17 420 €.
</twig:Bip:Alert>

<twig:Bip:Alert type="success" compact>Enregistré automatiquement à 15:42</twig:Bip:Alert>

<twig:Bip:Alert type="info" dismissible>
    Mode brouillon : le client ne voit pas encore ce devis.
</twig:Bip:Alert>

<twig:Bip:Alert type="error" title="Paiement refusé" class="mb-4" data-testid="payment-error">
    La banque a rejeté la transaction. <a href="{{ path('checkout') }}">Réessayer</a>
</twig:Bip:Alert>
```

| Prop | Valeurs | Défaut |
|---|---|---|
| `type` | `success`, `error`, `warning`, `info` | `info` |
| `title` | texte | aucun |
| `compact` | booléen | `false` |
| `dismissible` | booléen (bouton de fermeture) | `false` |

Les autres attributs (`class`, `id`, `data-*`…) sont transmis à l'élément racine.
Les alertes `error` et `warning` reçoivent `role="alert"`, les autres `role="status"`.

## Dialogues

```twig
<button type="button" class="bip-button" data-bip-open="new-contact">Nouveau contact</button>

<twig:Bip:Dialog id="new-contact" title="Nouveau contact">
    <p class="bip-dialog__text">Le contact sera ajouté à votre carnet partagé.</p>

    <twig:block name="footer">
        <button type="button" class="bip-button" data-bip-dismiss>Annuler</button>
        <button type="button" class="bip-button bip-button--primary" data-bip-dismiss="save">Créer</button>
    </twig:block>
</twig:Bip:Dialog>
```

- Tout élément `data-bip-open="<id>"` ouvre le dialogue, avec une animation qui part du bouton.
- Tout élément `data-bip-dismiss` le ferme. Sa valeur éventuelle est transmise dans l'événement `bip:dialog:close` (`event.detail.returnValue`).
- Échap et clic sur le fond ferment aussi le dialogue ; le focus reste piégé à l'intérieur.

| Prop | Valeurs | Défaut |
|---|---|---|
| `id` | identifiant unique (**obligatoire**) | |
| `title` | texte | aucun |
| `size` | `md`, `lg` | `md` |
| `open` | booléen : ouvert dès le chargement | `false` |
| `closable` | booléen : bouton × dans l'en-tête | `true` |

Réagir à la fermeture :

```js
document.getElementById('new-contact').addEventListener('bip:dialog:close', (event) => {
    if (event.detail.returnValue === 'save') {
        // …
    }
});
```

Événements émis sur le `<dialog>` : `bip:dialog:open` et `bip:dialog:close`.

Classes de bouton fournies : `bip-button`, `bip-button--primary`, `bip-button--danger`.

## Confirmations

![Confirmation destructive en thème sombre](docs/images/confirm-sombre.png)

### Attributs `data-bip-confirm`

Sur un formulaire, un bouton d'envoi, un lien ou tout élément cliquable, **avec ou sans Turbo** :

```twig
<form method="post" action="{{ path('client_delete', {id: client.id}) }}"
      data-bip-confirm="Supprimer le client ?"
      data-bip-confirm-message="Ses devis et contacts seront supprimés."
      data-bip-confirm-label="Supprimer"
      data-bip-confirm-danger>
    <input type="hidden" name="_token" value="{{ csrf_token('delete' ~ client.id) }}">
    <button class="bip-button bip-button--danger">Supprimer</button>
</form>
```

| Attribut | Effet | Défaut |
|---|---|---|
| `data-bip-confirm` | Titre du dialogue | libellé traduit : `Confirmer ?` en français |
| `data-bip-confirm-message` | Texte sous le titre | aucun |
| `data-bip-confirm-label` | Libellé du bouton de confirmation | libellé traduit : `Confirmer` en français |
| `data-bip-confirm-cancel-label` | Libellé du bouton d'annulation | libellé traduit : `Annuler` en français |
| `data-bip-confirm-danger` | Bouton de confirmation en rouge (`="false"` pour le désactiver) | absent |

- Sur un bouton d'envoi, seul ce bouton demande confirmation ; son `name` / `value` est bien envoyé.
- La touche Entrée et `form.requestSubmit()` sont aussi interceptés.
- Les éléments ajoutés après le chargement (Turbo Stream, Live Component, JavaScript) sont pris en charge.
- Il suffit que `{{ bip_toaster() }}` soit sur la page.
- Avec Turbo, utilisez `data-bip-confirm` **ou** `data-turbo-confirm` sur un même élément, pas les deux.

### Contrôleur Stimulus

Le contrôleur `imamx95/bip/confirm` fait la même chose. Il reste disponible, mais les attributs ci-dessus sont plus simples :

```twig
<form method="post" action="…"
      {{ stimulus_controller('imamx95/bip/confirm', {
          title: 'Supprimer le client ?',
          message: 'Ses devis et contacts seront supprimés.',
          confirmLabel: 'Supprimer',
          danger: true,
      }) }}>
```

Valeurs : `title`, `message`, `confirmLabel`, `cancelLabel`, `danger`, avec les mêmes défauts que les attributs.

### Avec Turbo : `data-turbo-confirm`

Si Turbo est présent, `data-turbo-confirm` utilise automatiquement le dialogue Bip au lieu du `confirm()` du navigateur
(désactivable avec `turbo_confirm: false`) :

```twig
<form method="post" action="{{ path('quote_delete', {id: quote.id}) }}"
      data-turbo-confirm="Supprimer ce devis ?"
      data-turbo-confirm-message="Cette action est irréversible."
      data-turbo-confirm-label="Supprimer"
      data-turbo-confirm-danger>
    <button class="bip-button">Supprimer</button>
</form>
```

| Attribut | Effet |
|---|---|
| `data-turbo-confirm` | Titre du dialogue |
| `data-turbo-confirm-message` | Texte sous le titre |
| `data-turbo-confirm-label` | Libellé du bouton de confirmation |
| `data-turbo-confirm-danger` | Bouton de confirmation en rouge |

### En JavaScript

```js
import { confirm, toast } from '@imamx95/bip';

const ok = await confirm({
    title: 'Valider la facture ?',
    message: 'Elle ne pourra plus être modifiée.',
    confirmLabel: 'Valider',
});

if (ok) {
    await validateInvoice();
    toast.success('Facture validée');
}
```

`confirm()` accepte aussi `cancelLabel`, `danger` et `trigger` (l'élément d'où part l'animation).

### Saisir une valeur : `prompt()`

Remplace `window.prompt()` : renvoie la valeur saisie, ou `null` si l'utilisateur annule.

```js
import { prompt, toast } from '@imamx95/bip';

const motif = await prompt({
    title: 'Refuser le devis',
    label: 'Motif du refus',
    required: true,
    multiline: true,
});

if (motif !== null) {
    await refuserDevis(42, motif);
    toast.info('Devis refusé');
}
```

| Option | Description |
|---|---|
| `title`, `message` | Titre et texte du dialogue |
| `label`, `placeholder`, `value` | Libellé, texte indicatif et valeur initiale du champ |
| `type` | `text` (par défaut), `email`, `number`, `password`, `search`, `tel`, `url`, `date` |
| `multiline` | Zone de texte sur plusieurs lignes ; Ctrl + Entrée (⌘ + Entrée) valide |
| `required`, `maxLength` | Champ obligatoire, longueur maximale |
| `validate` | `(valeur) => message d'erreur` ; ne rien renvoyer si la valeur convient |
| `confirmLabel`, `cancelLabel`, `trigger` | Comme pour `confirm()` |

Les erreurs s'affichent sous le champ, sans fermer le dialogue :

```js
const quantite = await prompt({
    title: 'Quantité à commander',
    type: 'number',
    value: '1',
    validate: (v) => (Number(v) > 0 ? null : 'La quantité doit être positive.'),
});
```

## Temps réel (Mercure)

Afficher un toast chez un utilisateur **sans qu'il ait fait de requête** : à la fin d'un export lancé
dans un worker Messenger, d'un import, d'une synchronisation de terminaux…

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
            Toast::success('Export prêt')->id('export-'.$message->exportId)->action('Télécharger', $url),
            locale: $user->getLocale(), // pas de requête dans un worker : langue des messages traduisibles
        );
    }
}
```

Dans le contrôleur qui lance la tâche, un toast de chargement avec **le même id** se transforme
en succès à l'arrivée du message :

```php
$this->toast(Toast::loading('Export en cours…')->id('export-'.$exportId));
$bus->dispatch(new ExportClients($exportId, $user->getId()));
```

Fonctionnement :

- `{{ bip_toaster() }}` abonne automatiquement l'utilisateur connecté à **son topic privé**
  (`bip/toasts/{user}`, `{user}` étant son identifiant) et prépare le cookie d'autorisation Mercure.
  Personne d'autre ne peut lire ses toasts.
- La connexion survit aux navigations Turbo et suit l'utilisateur sans rechargement de page :
  elle s'ouvre à la connexion, change de topic avec `switch_user` et se ferme à la déconnexion. Les toasts de l'utilisateur précédent sont alors retirés.
- `push()` accepte un `Toast` ou une liste, et un utilisateur (`UserInterface`) ou son identifiant.

À savoir :

- Le hub Mercure doit être sur le même domaine que l'application (par exemple `app.exemple.fr` et `mercure.exemple.fr`) :
  c'est une condition du cookie d'autorisation.
- Les actions POST avec jeton CSRF ne sont pas possibles dans `push()` (pas de session dans un worker) :
  utilisez une action GET.
- Un utilisateur sans page ouverte ne reçoit rien : Mercure ne garde pas les messages.
- Les hubs Mercure 1.x (protocole 1.0) et 0.x sont pris en charge : Bip s'abonne avec `match=` ou `topic=`
  selon le `protocol_version` du hub dans `mercure.yaml` (1.0 par défaut depuis symfony/mercure-bundle 0.7).

```yaml
bip:
    mercure:
        enabled: true
        topic: 'bip/toasts/{user}'   # doit contenir {user}
        hub: null                    # nom du hub Mercure ; null = hub par défaut
```

### Essayer depuis la console (`bip:toast`)

Pour vérifier la configuration Mercure sans écrire de code, ouvrez une page de l'application en étant connecté,
puis envoyez-vous un toast :

```bash
bin/console bip:toast imam@exemple.fr "Export prêt" --type=success
bin/console bip:toast imam@exemple.fr "Import des articles…" --type=loading --id=import --progress=40
bin/console bip:toast imam@exemple.fr "Facture validée" -d "Envoyée au client" -a "Ouvrir=/factures/118"
```

| Option | Rôle |
|---|---|
| `--type`, `-t` | `success`, `error`, `warning`, `info` (défaut) ou `loading` |
| `--description`, `-d` | texte sous le titre |
| `--id` | un toast déjà affiché avec cet id est remplacé (relancez avec `--progress=80`, puis `--type=success`) |
| `--duration` | durée en millisecondes ; `--persistent` : jusqu'à fermeture |
| `--progress` | barre de progression, de 0 à 100 |
| `--action`, `-a` | bouton `"Libellé=/url"`, répétable |
| `--locale`, `-l` | langue des libellés traduits |

La commande indique le topic utilisé ; si le toast n'apparaît pas, comparez-le à celui auquel la page
s'abonne (clé `mercure.topic` des options du conteneur `#bip-toaster`, dans le code source de la page).

### Toast automatique de fin de tâche (`ToastStamp`)

Plutôt que d'appeler `push()` dans chaque handler, joignez un `ToastStamp` au message : Bip affiche
le toast de succès quand le message a été traité, ou celui d'échec quand le traitement a définitivement échoué.
Le handler ne change pas.

```php
use Imamx95\Bip\Messenger\ToastStamp;
use Imamx95\Bip\Toast\Toast;

$stamp = new ToastStamp(
    $this->getUser(),
    success: Toast::success('Export prêt')->action('Télécharger', $this->generateUrl('export_download', ['id' => $id])),
    failure: Toast::error('L\'export a échoué'),
    locale: $request->getLocale(),
);

$this->toast(Toast::loading('Export en cours…')->id($stamp->getId()));
$bus->dispatch(new ExportClients($id), [$stamp]);
```

Le toast de chargement se transforme en succès ou en erreur, sur la page où se trouve l'utilisateur.

| Argument | Description |
|---|---|
| `$user` | Utilisateur (`UserInterface`) ou son identifiant ; seul l'identifiant voyage avec le message |
| `success`, `failure` | Toasts à afficher ; au moins l'un des deux |
| `id` | Id commun aux toasts qui n'en ont pas (généré sinon, lisible avec `getId()`) |
| `locale` | Langue des messages traduisibles, le worker n'ayant pas de requête |

- Le middleware est ajouté à tous vos bus, sans configuration. Il faut `bip.mercure` (voir ci-dessus) et symfony/messenger.
- Worker : l'échec n'est affiché qu'à l'abandon, quand Messenger ne fera plus de nouvelle tentative.
- Transport `sync://` ou message traité sans transport : le toast part aussitôt, une seule fois.
- Une erreur de Mercure ne fait jamais échouer le message : elle est seulement journalisée.
- Le stamp est sérialisé avec le message : il fonctionne avec le sérialiseur par défaut de Messenger (PHP).
  Avec un sérialiseur JSON, les toasts ne peuvent pas être transportés.

## Live Components

Depuis une `#[LiveAction]`, avec `LiveToastTrait` :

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
        $this->toast(Toast::success('Devis enregistré'));
    }
}
```

Le toast arrive avec la réponse du composant, sans rechargement ni JavaScript.

## Erreurs automatiques

Sans rien coder, Bip affiche un toast quand une requête Turbo échoue :

| Situation | Toast |
|---|---|
| Réponse 5xx à un formulaire ou une frame Turbo | « Une erreur est survenue. Réessayez. » |
| Requête impossible (serveur injoignable) | « Connexion au serveur impossible. » |
| Réponse 401 | « Votre session a expiré. », avec un bouton « Se reconnecter » si `login_route` est défini |
| Réponse 403 | « Vous n'avez pas l'autorisation de faire cela. » |
| Passage hors ligne, puis retour | « Vous êtes hors ligne. », puis « Connexion rétablie. » |

Les navigations de page (Turbo Drive) affichent déjà leur page d'erreur : elles sont ignorées pour les erreurs HTTP,
comme les préchargements de liens. Les erreurs de validation (422) ne déclenchent rien.

Pour un formulaire ou une frame, Turbo remplacerait la page par la page d'erreur renvoyée par Symfony, et le toast
disparaîtrait avec elle. Bip garde donc la page : l'utilisateur voit le toast et retrouve ses saisies.
En mode debug, une erreur 5xx affiche quand même la page d'exception de Symfony, pour que vous voyiez l'erreur.
Réglez ce comportement avec `keep_page` :

| `keep_page` | 401 et 403 | 5xx |
|---|---|---|
| `null` (défaut) | page gardée, toast | page gardée, toast ; page d'exception en mode debug |
| `true` | page gardée, toast | page gardée, toast, même en mode debug |
| `false` | page d'erreur de Turbo, toast perdu | page d'erreur de Turbo, toast perdu |

```yaml
bip:
    auto_errors:
        server_error: true
        network: true
        forbidden: true
        session_expired: true
        login_route: app_login   # null par défaut : pas de bouton « Se reconnecter »
        offline: true
        keep_page: null          # voir le tableau ci-dessus
```

`auto_errors: false` désactive le tout. Les textes sont dans le domaine de traduction `bip`
(clés `bip.error.*`, `bip.offline`, `bip.online`).

## Exceptions métier

Une règle métier refusée (« stock insuffisant », « commande déjà expédiée ») n'a pas à afficher une page d'erreur 500 :
Bip peut la transformer en toast, sans `try`/`catch` dans les contrôleurs.

Listez les exceptions dans la configuration ; votre domaine ne dépend pas de Bip :

```yaml
# config/packages/bip.yaml
bip:
    exceptions:
        App\Domain\Stock\StockInsuffisant: warning      # titre : le message de l'exception
        App\Domain\Commande\CommandeVerrouillee:
            type: error                                 # error (défaut), warning ou info
            title: commande.verrouillee                 # null (défaut) : le message de l'exception
            translation_domain: messages                # null (défaut) : pas de traduction
```

Ou implémentez `ToastableException` pour choisir le toast vous-même :

```php
use Imamx95\Bip\Exception\ToastableException;
use Imamx95\Bip\Toast\Toast;

final class CommandeVerrouillee extends \DomainException implements ToastableException
{
    public function toToast(): Toast
    {
        return Toast::error('Commande verrouillée')->description('Elle a déjà été expédiée.');
    }
}
```

Le contrôleur lève l'exception, simplement :

```php
#[Route('/commandes/{id}/valider', methods: ['POST'])]
public function valider(Commande $commande): Response
{
    $commande->valider(); // peut lever StockInsuffisant

    return $this->redirectToRoute('commande_show', ['id' => $commande->getId()]);
}
```

| Requête | Réponse |
|---|---|
| Formulaire Turbo (la requête accepte Turbo Stream) | toast en Turbo Stream, statut 422 : la page et les saisies restent en place |
| Autre requête HTML (formulaire sans Turbo, lien) | toast en session et redirection 303 vers la page précédente |

Les exceptions sont cherchées dans l'ordre de la configuration, avec `instanceof` : une interface ou une classe parente
couvre toutes ses exceptions. Une exception enveloppée est trouvée aussi (`getPrevious()`), par exemple
dans le `HandlerFailedException` d'un bus Messenger synchrone.

Symfony garde son comportement habituel (page d'erreur, réponse JSON…) pour les autres exceptions, les requêtes JSON
et Live Components, les sous-requêtes, et quand la page précédente est inconnue ou sur un autre site.
Une exception affichée en toast est journalisée au niveau `info` et non comme une erreur.
Sans message ni `title`, le toast dit « Cette action n'a pas pu aboutir. » (clé `bip.error.action_failed`).

## Connexion et sécurité

Avec SecurityBundle, Bip peut afficher les toasts de connexion sans une ligne de code dans vos contrôleurs.
C'est désactivé par défaut :

```yaml
# config/packages/bip.yaml
bip:
    security: true
```

| Situation | Toast |
|---|---|
| Connexion réussie | ✅ « Bienvenue, imam@exemple.fr » |
| Déconnexion | ℹ️ « Vous êtes déconnecté. » |
| Page protégée sans être connecté (redirection vers la connexion) | ⚠️ « Connectez-vous pour accéder à cette page. » |
| Prise de contrôle d'un compte (`switch_user`) | ⚠️ « Vous agissez en tant que Paul Martin », avec un bouton **Quitter**, sur chaque page |
| Fin de la prise de contrôle | ℹ️ « Vous êtes de retour sur votre compte. » |

Le rappel de prise de contrôle reste affiché jusqu'à ce qu'on le ferme, et revient à chaque page tant que
le compte est pris en main : le support ne peut pas oublier qu'il agit pour un client.

```yaml
bip:
    security:
        firewalls: [main]        # pare-feux concernés ; vide = tous
        login: true
        logout: true
        login_required: true
        switch_user: true
        user_name: firstName     # « Bienvenue, Imam » : getFirstName(), firstName() ou $firstName ; null = getUserIdentifier()
        remember_me: false       # pas de « Bienvenue » à la reconnexion automatique (se souvenir de moi)
```

À savoir :

- Les pare-feux sans session (`stateless: true`, API) sont toujours ignorés.
- L'échec de connexion n'a pas de toast : le formulaire de connexion affiche déjà l'erreur.
- Avec scheb/2fa-bundle, « Bienvenue » n'apparaît qu'une fois le second facteur validé.
- « Connectez-vous… » n'apparaît que si le pare-feu redirige vers la connexion (pas pour une réponse 401 d'API).
  Symfony ne distingue pas « jamais connecté » de « session expirée » : le message reste neutre.
- Les textes sont dans le domaine `bip` (clés `bip.security.*`), à surcharger comme les autres libellés.

## Son et vibration

Chaque type de toast a son signal : un opérateur qui scanne en entrepôt entend « erreur » sans quitter le colis des yeux.
C'est désactivé par défaut.

| Type | Son | Vibration |
|---|---|---|
| succès | deux notes montantes | une impulsion brève |
| erreur | deux bips graves | trois impulsions |
| avertissement | une note | deux impulsions |
| info | un « tic » léger (si activé dans `types`) | une impulsion légère |
| chargement | aucun ; le son part quand il devient succès ou erreur | aucune |

```yaml
bip:
    feedback:
        sound: true
        vibrate: true
        volume: 0.4
        types: [error, warning, success]    # types qui sonnent et vibrent
        sounds:                             # vos fichiers à la place des sons générés (facultatif)
            error: /sons/erreur-scan.mp3
```

Pour ne l'activer que sur certaines pages ou certains appareils, passez-le à `bip_toaster()` :

```twig
{{ bip_toaster(sound: app.request.cookies.has('terminal'), vibrate: true) }}
```

Pour un toast précis, côté PHP ou JS :

```php
$this->toast(Toast::error('Code-barres inconnu')->sound()->vibrate());   // même si c'est désactivé
$this->toast(Toast::success('Colis validé')->silent());                   // jamais de son
```

```js
toast.error('Code-barres inconnu', { sound: true, vibrate: true });
toast.mute(true);   // l'utilisateur coupe tout ; gardé dans le navigateur. toast.mute() indique l'état.
```

À savoir :

- Les sons sont générés par le navigateur (Web Audio) : aucun fichier à charger.
- Les navigateurs n'autorisent le son qu'après une première interaction (clic, touche). Bip prépare l'audio à ce moment-là.
  Avec Turbo, la page n'est jamais rechargée et le son reste disponible ; sans Turbo, un toast affiché au chargement
  d'une page peut rester muet. Sur les terminaux, le navigateur peut souvent être configuré pour autoriser le son d'office.
  Un son qui ne peut pas partir tout de suite est abandonné : il n'est jamais joué en retard.
- La vibration fonctionne sur Android (dont les terminaux Zebra), pas sur iPhone ni iPad.
- Une rafale de toasts ne fait qu'un son ; l'avancée d'une barre de progression ou un toast identique renvoyé n'en font pas.
- Le son complète l'affichage, il ne le remplace pas : les lecteurs d'écran annoncent toujours le texte.

## Recettes

### Supprimer avec confirmation, puis afficher un toast

```php
#[Route('/clients/{id}', name: 'client_delete', methods: ['POST'])]
public function delete(Request $request, Client $client, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('delete'.$client->getId(), $request->getPayload()->getString('_token'))) {
        $em->remove($client);
        $em->flush();

        $this->addFlash('success', sprintf('Client « %s » supprimé', $client->getName()));
    }

    return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
}
```

Côté template, le formulaire de la section [Confirmations](#attributs-data-bip-confirm) suffit : dialogue de confirmation, puis toast après la redirection.

### Supprimer, puis annuler depuis le toast

Le toast propose un bouton **Annuler** qui envoie un POST protégé par un jeton CSRF.
Il faut le composant CSRF (`composer require symfony/security-csrf`, avec `framework.csrf_protection` activé).

```php
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;

#[Route('/clients/{id}/supprimer', name: 'client_delete', methods: ['POST'])]
public function delete(Request $request, Client $client, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('delete'.$client->getId(), $request->getPayload()->getString('_token'))) {
        $client->setDeletedAt(new \DateTimeImmutable()); // suppression douce
        $em->flush();

        $this->toast(
            Toast::success(sprintf('Client « %s » supprimé', $client->getName()))
                ->action(
                    'Annuler',
                    $this->generateUrl('client_restore', ['id' => $client->getId()]),
                    method: 'POST',
                    csrfTokenId: 'restore'.$client->getId(),
                )
                ->duration(8000)
        );
    }

    return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
}

#[Route('/clients/{id}/restaurer', name: 'client_restore', methods: ['POST'])]
public function restore(Request $request, Client $client, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('restore'.$client->getId(), $request->getPayload()->getString('_token'))) {
        $client->setDeletedAt(null);
        $em->flush();
        $this->toast(Toast::info('Suppression annulée'));
    }

    return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
}
```

- Le jeton est généré au moment de `$this->toast()` ; vérifiez-le avec le même identifiant (`'restore'.$id`).
- Avec Turbo, le formulaire du toast est envoyé en arrière-plan : répondez par une redirection `303`
  (comme ci-dessus) ou par `$this->toastStream(...)`.
- Une action POST avec jeton ne peut pas passer par la méthode statique `ToastStream::response()` :
  utilisez `$this->toastStream()` ou le service `Toaster`.

### Formulaire dans un dialogue, rouvert en cas d'erreur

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
        $this->toast(Toast::success('Contact créé')->description($contact->getEmail()));

        return $this->redirectToRoute('contact_index', [], Response::HTTP_SEE_OTHER);
    }

    // Formulaire invalide : Symfony répond en 422 et la page est réaffichée
    return $this->render('contact/index.html.twig', ['form' => $form]);
}
```

```twig
{# templates/contact/index.html.twig #}
<button type="button" class="bip-button bip-button--primary" data-bip-open="new-contact">Nouveau contact</button>

<twig:Bip:Dialog id="new-contact" title="Nouveau contact" :open="form.vars.submitted and not form.vars.valid">
    {{ form_start(form, {attr: {id: 'contact-form'}}) }}
        {{ form_widget(form) }}
    {{ form_end(form) }}

    <twig:block name="footer">
        <button type="button" class="bip-button" data-bip-dismiss>Annuler</button>
        <button type="submit" form="contact-form" class="bip-button bip-button--primary">Créer</button>
    </twig:block>
</twig:Bip:Dialog>
```

Si le formulaire contient des erreurs, le dialogue s'ouvre de lui-même avec les messages d'erreur.

### Ajouter une ligne sans recharger (Turbo Stream)

```php
use Imamx95\Bip\Toast\Toast;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/devis/{id}/lignes', name: 'quote_line_add', methods: ['POST'])]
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
                'toast' => Toast::success('Ligne ajoutée')->description($line->getLabel()),
            ]);
        }

        $this->addFlash('success', 'Ligne ajoutée');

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

### Tâche longue : chargement puis résultat

```twig
<button type="button" class="bip-button" data-controller="export" data-action="export#run">
    Exporter en CSV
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
                if (!response.ok) throw new Error('Réessayez dans quelques instants.');
                return response.json();
            }),
            {
                loading: 'Export en cours…',
                success: ({ url }) => ({ title: 'Export prêt', actions: [{ label: 'Télécharger', url }] }),
                error: (e) => ({ title: "L'export a échoué", description: e.message }),
            },
        );
    }
}
```

### Import avec progression (Messenger + Mercure)

Le contrôleur lance l'import et affiche un toast de chargement ; le worker fait avancer sa barre.
Il faut la configuration de [Temps réel (Mercure)](#temps-réel-mercure).

```php
// Contrôleur
$this->toast(Toast::loading('Import des articles…')->id('import-'.$importId)->progress(0));
$bus->dispatch(new ImportArticles($importId, $user->getId()));
```

```php
// Gestionnaire du message, dans le worker
public function __invoke(ImportArticles $message): void
{
    $user = $this->users->find($message->userId);
    $toast = Toast::loading('Import des articles…')->id('import-'.$message->importId);

    $lots = $this->reader->lots($message->importId);
    foreach ($lots as $index => $lot) {
        $this->importer->import($lot);
        $this->toasts->push($user, $toast->progress(($index + 1) / \count($lots) * 100));
    }

    $this->toasts->push($user, Toast::success(\sprintf('%d articles importés', $this->reader->count($message->importId)))->id('import-'.$message->importId));
}
```

Chaque `push()` du même toast ne fait qu'avancer la barre. Espacez-les (par lot plutôt que par ligne) :
chaque appel est une requête au hub Mercure.

## Traduction

### Libellés de l'interface

Les boutons et libellés de Bip (« Fermer », « Annuler », « Confirmer »…) suivent la langue de la requête.
Bip fournit les traductions en anglais, français, allemand, espagnol, italien, néerlandais et portugais
(domaine `bip`). Il faut le composant Translation :

```bash
composer require symfony/translation
```

Sans lui, ou pour une langue non fournie, les libellés sont en anglais.
Pour en modifier un, surchargez-le dans `translations/bip.<langue>.yaml` :

```yaml
# translations/bip.fr.yaml
bip.cancel: Retour
```

| Clé | Anglais | Français |
|---|---|---|
| `bip.close` | Close | Fermer |
| `bip.dismiss` | Dismiss | Masquer |
| `bip.confirm` | Confirm | Confirmer |
| `bip.cancel` | Cancel | Annuler |
| `bip.confirm_title` | Confirm? | Confirmer ? |
| `bip.notifications` | Notifications | Notifications |
| `bip.required` | This field is required. | Ce champ est obligatoire. |

Dans vos templates, `{{ bip_label('cancel') }}` renvoie le libellé traduit,
par exemple pour le bouton Annuler d'un `<twig:Bip:Dialog>`.

### Titres et descriptions des toasts

`Toast` accepte un message traduisible (`TranslatableMessage`) :

```php
use Symfony\Component\Translation\TranslatableMessage;

$this->toast(
    Toast::success(new TranslatableMessage('invoice.validated', ['%number%' => $invoice->getNumber()]))
        ->description(new TranslatableMessage('invoice.sent_to', ['%email%' => $invoice->getEmail()]))
);

$toaster->success(new TranslatableMessage('order.saved'));
```

Le message est traduit **au moment de l'ajout**, dans la langue de la requête en cours.

### Flashes existants

Si vos `addFlash()` contiennent des clés de traduction, indiquez leur domaine :

```yaml
# config/packages/bip.yaml
bip:
    flash_translation_domain: messages
```

```php
$this->addFlash('success', 'order.saved'); // affiché traduit
```

### Sans Symfony (JavaScript seul)

```js
import { setLabels } from '@imamx95/bip';

setLabels({ close: 'Fermer', confirm: 'Confirmer', cancel: 'Annuler', confirmTitle: 'Confirmer ?' });
```

## Tests

`BipAssertionsTrait` vérifie les toasts affichés dans vos tests fonctionnels (`WebTestCase`) :

```php
use Imamx95\Bip\Test\BipAssertionsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class InvoiceControllerTest extends WebTestCase
{
    use BipAssertionsTrait;

    public function testValidate(): void
    {
        $client = static::createClient();
        $client->request('POST', '/factures/118/valider');
        $client->followRedirect();

        self::assertToastDisplayed('success', 'Facture validée');
        self::assertToastDisplayed('success', 'Facture validée', 'Envoyée à compta@client.fr');
        self::assertToastCount(1);
        self::assertNoToast('error');
    }
}
```

| Méthode | Vérifie |
|---|---|
| `assertToastDisplayed(?type, ?titre, ?description)` | Qu'un toast correspondant est affiché (`null` = n'importe quelle valeur) |
| `assertNoToast(?type)` | Qu'aucun toast (de ce type) n'est affiché |
| `assertToastCount(n, ?type)` | Le nombre de toasts (de ce type) |
| `getDisplayedToasts(?réponse)` | Renvoie les toasts affichés, pour vos propres vérifications |

- Les assertions portent sur la **dernière réponse** du client de test : page rendue avec `{{ bip_toaster() }}`,
  ou réponse Turbo Stream. Les `addFlash()` convertis en toasts sont pris en compte.
- Les toasts s'affichent au rendu : après une redirection, appelez `$client->followRedirect()` avant de vérifier.
- En cas d'échec, le message liste les toasts réellement affichés.

## Profiler

En environnement de développement, avec le WebProfilerBundle, la barre de débogage compte les toasts de la requête
et le panneau **Bip** les détaille :

- **Affichés sur la page** : lus par `{{ bip_toaster() }}`, y compris ceux ajoutés avant une redirection et les flashes convertis ;
- **En attente pour la page suivante** : ajoutés à la session mais pas encore affichés (réponse de redirection, page sans `bip_toaster()`) ;
- **Envoyés pendant la requête**, avec leur canal : `session`, `turbo_stream`, `live_component` ou `mercure` ;
- la configuration de Bip.

Rien à configurer : le panneau apparaît dès que le Profiler est activé.

## Configuration

Toutes les clés sont facultatives ; voici les valeurs par défaut :

```yaml
# config/packages/bip.yaml
bip:
    position: bottom-right   # top-left, top-center, top-right, bottom-left, bottom-center, bottom-right
    max_visible: 5           # nombre maximal de toasts affichés en même temps
    stack: expanded          # expanded : toasts empilés ; collapsed : pile repliée, dépliée au survol
    spring:                  # ressort qui anime les toasts
        stiffness: 380       # raideur : plus haut = plus vif (1 à 10000)
        damping: 30          # amortissement : plus bas = plus de rebond (1 à 400)
    convert_flashes: true    # afficher les addFlash() classiques en toasts
    flash_translation_domain: null  # domaine pour traduire les addFlash(), par exemple messages ; null = pas de traduction
    turbo_confirm: true      # utiliser le dialogue Bip pour data-turbo-confirm
    auto_errors:             # toasts d'erreur automatiques (auto_errors: false pour tout désactiver)
        enabled: true
        server_error: true
        network: true
        forbidden: true
        session_expired: true
        login_route: null
        offline: true
        keep_page: null      # 401, 403, 5xx : garder la page plutôt que la page d'erreur (null = sauf 5xx en mode debug)
    exceptions: {}           # exceptions métier affichées en toast (voir Exceptions métier)
    mercure:                 # toasts en temps réel (voir Temps réel)
        enabled: false
        topic: 'bip/toasts/{user}'
        hub: null
    security:                # toasts de connexion (voir Connexion et sécurité)
        enabled: false
        firewalls: []
        login: true
        logout: true
        login_required: true
        switch_user: true
        user_name: null
        remember_me: false
    feedback:                # son et vibration (voir Son et vibration)
        sound: false
        vibrate: false
        volume: 0.4
        types: [error, warning, success]
        sounds: {}
    durations:               # millisecondes, null = jusqu'à fermeture
        success: 4000
        info: 4000
        warning: 6000
        error: 8000
        loading: null
```

La position peut aussi être choisie dans le template : `{{ bip_toaster('top-center') }}`.

**Pile repliée** (`stack: collapsed`) : seul le dernier toast est affiché en entier, les deux précédents
dépassent derrière lui. Au survol ou au focus clavier, la pile se déplie et toutes les minuteries
se mettent en pause ; elles repartent quand la pile se replie. En JavaScript seul :
`new Toaster(element, { stack: 'collapsed' })`.

## Personnaliser l'apparence

Toutes les couleurs et dimensions sont des variables CSS, à surcharger dans votre feuille de style :

```css
:root {
    --bip-font: 'Inter', sans-serif;
    --bip-radius: 10px;
    --bip-accent: #0f766e;
    --bip-toaster-width: 400px;
    --bip-toaster-offset: 24px;
}
```

| Variable | Rôle |
|---|---|
| `--bip-font` | Police |
| `--bip-radius` | Arrondi des toasts, alertes et dialogues |
| `--bip-accent`, `--bip-accent-contrast` | Couleur principale (bouton primaire) et texte sur cette couleur |
| `--bip-danger` | Bouton destructif |
| `--bip-surface`, `--bip-text`, `--bip-muted`, `--bip-border` | Fond, texte, texte secondaire, bordures |
| `--bip-shadow`, `--bip-scrim` | Ombre portée, fond assombri des dialogues |
| `--bip-success`, `--bip-error`, `--bip-warning`, `--bip-info` | Couleurs par type |
| `--bip-success-soft`, `--bip-error-soft`, `--bip-warning-soft`, `--bip-info-soft` | Fonds clairs par type |
| `--bip-toaster-width`, `--bip-toaster-offset` | Largeur de la pile et marge au bord de l'écran |

**Animation** : les toasts sont animés par un ressort. Réglez sa raideur et son amortissement dans la configuration :

```yaml
bip:
    spring:
        stiffness: 600   # plus vif (380 par défaut)
        damping: 22      # un peu plus de rebond (30 par défaut)
```

**Thème sombre** : il suit `prefers-color-scheme`. Pour le forcer, ajoutez `data-theme="dark"` (ou `light`) sur `<html>`.

### Thèmes Bootstrap et Tailwind

Deux feuilles de style relient les variables de Bip à celles de votre framework CSS : les toasts, alertes et dialogues
prennent sa police, ses arrondis, son ombre et ses couleurs, et suivent son mode sombre.

| Feuille | Pour | Mode sombre |
|---|---|---|
| `bip-bootstrap.css` | Bootstrap 5.3 (`--bs-*`) | celui de Bootstrap : `data-bs-theme="dark"` |
| `bip-tailwind.css` | Tailwind CSS 4 (`--font-sans`, `--radius-xl`, `--color-*`…) | celui de Tailwind (`prefers-color-scheme`), forcé par la classe `dark` ou `data-theme="dark"`, annulé par la classe `light` ou `data-theme="light"` |

Déclarez la feuille dans `importmap.php`, puis importez-la dans `assets/app.js`, en plus de `bip.css` :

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

L'ordre de chargement n'a pas d'importance : le thème pose ses variables sur les éléments de Bip, avec une spécificité nulle.
Pour en changer une, visez ces éléments plutôt que `:root` :

```css
.bip-toaster, .bip-dialog, .bip-alert {
    --bip-radius: 0;
}
```

Sans la variable du framework, une valeur de repli s'applique. Tailwind ne génère que les variables de thème qu'il voit
utilisées : pour que Bip suive un `@theme` personnalisé, déclarez-le avec `@theme static`.
Avec un mode sombre Tailwind par classe seulement, ajoutez la classe `light` sur `<html>` en mode clair,
sinon Bip suit le système.

**Animations réduites** : avec `prefers-reduced-motion: reduce`, les animations sont désactivées : toasts et dialogues apparaissent et disparaissent directement.

## Comment ça marche

- `{{ bip_toaster() }}` rend un conteneur `data-turbo-permanent` et, à côté, un `<template data-bip-payload>`
  contenant les toasts de la requête.
- Le contrôleur Stimulus `toaster` observe le document : chaque `template[data-bip-payload]` ajouté
  (rendu de page, navigation Turbo, Turbo Stream) est lu, affiché puis supprimé.
- Le conteneur étant permanent, les toasts en cours survivent aux navigations Turbo Drive.
  Ses options sont pourtant reprises de chaque nouvelle page (langue des libellés, utilisateur connecté
  pour Mercure…), juste avant que Turbo l'affiche.
- Les toasts envoyés en JavaScript avant la connexion du contrôleur sont mis en attente, puis affichés.

## Contribuer

Signalements de bugs, idées et pull requests sont les bienvenus. [CONTRIBUTING.md](CONTRIBUTING.md) (en anglais)
explique comment installer le projet, lancer les tests et nommer votre branche. Pour signaler une faille de sécurité,
voir [SECURITY.md](SECURITY.md).

## Licence

[MIT](LICENSE)
