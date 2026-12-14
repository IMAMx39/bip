# Feuille de route

Évolutions prévues après la 1.0.1. Tout est un **ajout** : rien ne casse l'API publique, chaque étape est une version mineure.

Effort : **S** = moins d'une journée, **M** = quelques jours, **L** = une semaine ou plus.

## 1.1 : gains rapides et filet de sécurité (publiée le 14 décembre 2026)

| | Tâche | Effort |
|---|---|---|
| [x] | Confirmation déclarative `data-bip-confirm`, sans Stimulus ni Turbo | S |
| [x] | Mettre les minuteries en pause quand l'onglet est caché | S |
| [x] | Tests E2E Playwright avec une petite application Turbo | M |
| [x] | CI : job `--prefer-lowest` et PHP-CS-Fixer | S |
| [x] | Correction : toasts d'erreur 401, 403 et 5xx perdus avec Turbo 8 (trouvée par les tests E2E) | S |

**`data-bip-confirm`.** Aujourd'hui, une confirmation sans Turbo demande `{{ stimulus_controller('imamx95/bip/confirm', {…}) }}` : il faut connaître le nom interne du contrôleur.
- Attributs `data-bip-confirm`, `-message`, `-label`, `-cancel-label`, `-danger`, sur le modèle de `data-turbo-confirm`.
- Un écouteur global posé par le toaster : couvre aussi le HTML ajouté après coup (Turbo Stream, Live Component).
- Le contrôleur `imamx95/bip/confirm` reste disponible (compatibilité 1.x).

**Pause quand l'onglet est caché.** Aujourd'hui, un toast Mercure (« Export prêt ») qui arrive dans un onglet en arrière-plan expire sans être vu.
- Écouter `visibilitychange` dans `toaster.js` : pause des minuteries quand `document.hidden`, reprise au retour.
- Réutiliser la pause existante (survol, focus).

**Tests E2E.** Les trois corrections de la 1.0.1 sont des bugs de navigation Turbo invisibles dans jsdom.
- Scénarios minimum : flash après redirection, toast qui survit à une navigation Turbo Drive, transformation chargement → succès, Turbo Stream, `data-turbo-confirm`, changement de langue.

**CI.** Le `composer.json` déclare UX `^2.20` et Twig `^3.10`, mais la CI ne teste que les dernières versions.

## 1.2 : Messenger et exceptions métier

| | Tâche | Effort |
|---|---|---|
| [ ] | `ToastStamp` : toast automatique de fin de tâche Messenger | M |
| [ ] | Exceptions métier transformées en toasts | M |
| [ ] | Commande `bin/console bip:toast` | S |
| [ ] | Balayer pour fermer sur écran tactile (reporté de la 1.1) | M |
| [ ] | Types TypeScript (`index.d.ts`) pour l'API JS (reporté de la 1.1) | S |

**`ToastStamp`.** Éviter d'appeler `ToastPublisher::push()` à la main dans chaque handler.

```php
$bus->dispatch(new ExportClients($id), [
    new ToastStamp(
        user: $user,
        id: 'export-'.$id,
        success: Toast::success('Export prêt'),
        failure: Toast::error('Export échoué'),
    ),
]);
```

- Middleware : pousse `success` après le handler, `failure` sur `WorkerMessageFailedEvent` (seulement quand il n'y a plus de nouvelle tentative).
- Stamp sérialisable : stocker l'identifiant de l'utilisateur et le toast normalisé, pas les objets.
- Locale : la passer dans le stamp (pas de requête dans un worker).
- Dépend de `bip.mercure` ; erreur claire s'il est désactivé.

**Exceptions métier.** Pour les règles métier qui lèvent des exceptions (architecture DDD).
- Interface `ToastableException` avec `toToast(): Toast`, et/ou configuration `bip.exceptions: { App\Domain\StockInsuffisant: warning }`.
- Listener `kernel.exception` : réponse Turbo Stream si la requête vient de Turbo, sinon toast en session et redirection 303 vers le referer.
- Ne s'applique qu'aux exceptions listées ; jamais aux erreurs 5xx génériques.

**Commande `bip:toast`.** `bin/console bip:toast <identifiant> "Titre" --type=success --description=…` pour tester Mercure sans écrire de code.

**Balayer pour fermer.** Le JavaScript du bundle tourne aussi sur les navigateurs mobiles, où balayer est le geste attendu pour écarter une notification ; `toaster.js` n'en gère aucun pour l'instant.
- Pointer Events sur le toast ; un seuil de distance ou de vitesse ferme le toast, sinon le ressort le ramène.
- Transmettre la vitesse du geste au ressort : c'est la promesse « animations physiques ».
- Sens du balayage selon `position` (vers la droite pour `*-right`, etc.) ; rien avec `prefers-reduced-motion` au-delà d'un fondu.
- Ne pas gêner le défilement vertical ni les boutons d'action.

**Types TypeScript.** `toast()`, `toast.promise()`, `confirm()`, `prompt()` et leurs options ; ajouter `"types"` dans `assets/package.json`.

## 1.3 : temps réel étendu

| | Tâche | Effort |
|---|---|---|
| [ ] | Diffusion Mercure à tous ou à un groupe | M |
| [ ] | Notification système quand l'onglet est caché | M |
| [ ] | Synchronisation entre onglets | M |
| [ ] | Doublons regroupés (« ×3 ») | S |

**Diffusion.** `ToastPublisher::broadcast($toast)` vers un topic public (`bip/toasts`), et `pushToTopic()` pour un groupe. Cas d'usage : « Maintenance dans 5 min », « Nouvelle version, recharger ».

**Notification système.** `->notifyWhenHidden()` côté PHP / option JS, ou `bip.desktop_notifications: true`. Demander la permission uniquement après une action de l'utilisateur.

**Entre onglets.** `BroadcastChannel` : un toast fermé dans un onglet se ferme ailleurs ; `toast.mute()` partagé.

**Doublons.** Même type, même titre, même description dans un court intervalle : un compteur « ×3 » au lieu d'une pile. Pas de son supplémentaire.

## 1.4 : adoption

| | Tâche | Effort |
|---|---|---|
| [ ] | Publier `@imamx95/bip` sur npm, support de Webpack Encore | M |
| [ ] | Thèmes Bootstrap 5 et Tailwind | M |
| [ ] | Recette Flex dans `symfony/recipes-contrib` | S |
| [ ] | Symfony Notifier : correspondance importance → type | S |
| [ ] | Raccourci clavier pour atteindre les toasts | S |

- **npm et Encore** : la doc n'annonce qu'AssetMapper ; beaucoup de projets existants sont encore sur Encore. Documenter l'installation Encore dans le README.
- **Thèmes** : feuilles `bip-bootstrap.css` et `bip-tailwind.css` qui relient les variables CSS de Bip à celles du framework.
- **Recette Flex** : crée un `config/packages/bip.yaml` commenté.
- **Notifier** : un `FlashMessageImportanceMapper` propre à Bip (urgent → erreur, high → avertissement…) et une recette dans le README.
- **Raccourci clavier** : par exemple Alt + T pour placer le focus sur la pile ; configurable, désactivable.

## 2.0 : pistes

- **Centre de notifications** : cloche avec badge et historique des toasts de la session (composant Twig + panneau).
- **Pont Hotwire Native** : toasts affichés en natif dans les applications iOS et Android.
