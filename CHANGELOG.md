# Changelog

## 0.5 (en développement, branche feat/v0.5)

### Ajouts

- **Connexion et sécurité** (`bip.security`, désactivé par défaut) : toasts de connexion (« Bienvenue, … »), de déconnexion, de page protégée, et rappel « Vous agissez en tant que … » avec un bouton Quitter à chaque page pendant un `switch_user`. Pare-feux sans session ignorés, reconnexion « se souvenir de moi » et double authentification (scheb/2fa) prises en compte.
- **Son et vibration** (`bip.feedback`, désactivés par défaut) : un signal par type, sons générés par le navigateur ou fichiers fournis, réglables par page (`bip_toaster(sound: …, vibrate: …)`) et par toast (`->sound()`, `->vibrate()`, `->silent()`, options JS `sound` / `vibrate`). `toast.mute()` pour que l'utilisateur coupe tout.
- Nouveaux libellés traduits `bip.security.*`.

### Changements de comportement

- Un toast renvoyé à l'identique (même id, même contenu) n'est plus réaffiché : seule sa minuterie repart.

### Corrections

- Navigation Turbo : les options de `{{ bip_toaster() }}` rendues pour la nouvelle page sont appliquées (le conteneur `data-turbo-permanent` gardait celles de la première page). L'abonnement Mercure suit désormais l'utilisateur après une connexion, une déconnexion ou un `switch_user`, sans rechargement complet : après une déconnexion, les toasts privés de l'utilisateur précédent ne sont plus reçus. Les libellés suivent aussi un changement de langue. Une page sans conteneur ferme l'abonnement Mercure.
- Son demandé par un toast (`->sound()`, option JS `sound: true`) alors que `bip.feedback.sound` est désactivé : il est maintenant joué (l'audio du navigateur n'était jamais préparé). Un son qui ne peut pas partir tout de suite est abandonné plutôt que joué en retard.

## 0.4 (en développement, branche feat/v0.4)

### Ajouts

- **Panneau Profiler** : toasts affichés sur la page, en attente pour la page suivante, et envoyés pendant la requête avec leur canal (session, Turbo Stream, Live Component, Mercure) ; compteur dans la barre de débogage.
- **Barre de progression** : `Toast::progress()` et option JS `progress` (0 à 100) ; `toast.progress(id, valeur)` fait avancer la barre sans réafficher le toast. Le même toast renvoyé avec une autre progression (Mercure, Turbo Stream) ne fait qu'avancer la barre.
- **`prompt()`** : dialogue de saisie qui remplace `window.prompt()` (champ obligatoire, type, multiligne, validation).
- **Pile repliée** : option `stack: collapsed` ; la pile se déplie au survol ou au focus clavier et met les minuteries en pause.
- Nouveau libellé traduit `bip.required`.

## 0.3 (en développement, branche feat/v0.3)

### Ajouts

- **Temps réel (Mercure)** : `ToastPublisher::push($user, $toast, locale: 'fr')` affiche un toast chez un utilisateur depuis un worker Messenger ou une commande. `{{ bip_toaster() }}` abonne l'utilisateur connecté à son topic privé et prépare le cookie d'autorisation. Configuration `bip.mercure` (désactivée par défaut).
- **Live Components** : `LiveToastTrait` pour afficher un toast depuis une `#[LiveAction]`.
- **Erreurs automatiques** : toasts pour les réponses 5xx, 401 (session expirée, bouton de reconnexion), 403, les erreurs réseau des formulaires et frames Turbo, et le passage hors ligne. Configuration `bip.auto_errors` (activée par défaut).
- Nouveaux libellés traduits : `bip.error.*`, `bip.offline`, `bip.online`.
- `Toaster::normalize()` accepte une langue.

### Changements de comportement

- Les toasts d'erreur automatiques sont **activés par défaut** : `auto_errors: false` pour revenir au comportement de la 0.2.

## Non publié

### Ajouts

- **Traduction** : libellés de l'interface traduits (anglais, français, allemand, espagnol, italien, néerlandais, portugais ; domaine `bip`), selon la langue de la requête.
- `Toast` accepte un `TranslatableMessage` pour le titre et la description, traduit au moment de l'ajout.
- Option `flash_translation_domain` pour traduire les `addFlash()` convertis en toasts.
- Fonction Twig `bip_label()`.
- `ToastTrait::toastStream()` et `Toaster::streamResponse()` / `Toaster::stream()` : réponses Turbo Stream avec messages traduits.
- JavaScript : `setLabels()`, `label()`, `DEFAULT_LABELS`.
- **Actions POST dans les toasts** : `->action('Annuler', $url, method: 'POST', csrfTokenId: 'restore42')` affiche un bouton qui envoie un formulaire POST avec jeton CSRF (champ `_token`), intercepté par Turbo s'il est présent. Le jeton est généré par le `Toaster` (`symfony/security-csrf`). Côté JS : `actions: [{ label, url, method: 'POST', token }]`.
- Le libellé d'une action accepte un `TranslatableMessage`.
- **Helpers de test** : `BipAssertionsTrait` pour `WebTestCase` (`assertToastDisplayed()`, `assertNoToast()`, `assertToastCount()`, `getDisplayedToasts()`), sur les pages rendues comme sur les réponses Turbo Stream.
- **`toast.promise()`** en JavaScript : toast de chargement transformé en succès ou en erreur selon la promesse ; une `Response` non 2xx compte comme une erreur.

### Changements de comportement

- Sans le composant Translation (ou pour une langue sans traduction fournie), les libellés par défaut sont en **anglais** (`Close`, `Cancel`, `Confirm`…) au lieu du français. Installez `symfony/translation` pour les avoir en français.
- `Toast::getTitle()` renvoie `string|TranslatableInterface` ; nouvelle méthode `Toast::getDescription()`.

## 0.1.1 — 2026-12-10

- Compatibilité Symfony UX 3.x (`symfony/stimulus-bundle` et `symfony/ux-twig-component`) : l'installation échouait sur un projet Symfony 8.2 neuf.
- Symfony 8.2 : le CSS et les contrôleurs Stimulus sont de nouveau déclarés auprès d'AssetMapper, devenu un bundle à part (`AssetMapperBundle`, clé `asset_mapper:`).

## 0.1.0 — 2026-12-10

Première version publique. Compatible Symfony 7.4 LTS et 8.x, PHP 8.2 ou plus.


- Toasts : types success, error, warning, info, loading ; animation par ressorts ; transformation sur place par id ; actions (liens ou callbacks) ; pause au survol et au focus ; limite de toasts visibles ; 6 positions.
- Conversion automatique des `addFlash()` classiques (désactivable).
- API PHP : `Toast`, `Toaster`, `ToastTrait`, `ToastStream` (Turbo Stream).
- Fonctions Twig `bip_toaster()` et `bip_toast_stream()`.
- Composants Twig `<twig:Bip:Alert>` et `<twig:Bip:Dialog>`.
- Contrôleurs Stimulus : toaster, dialog, confirm, alert ; remplacement de `data-turbo-confirm`.
- API JS : `toast()`, `confirm()`, `Toaster`, `AnimatedDialog`, `Spring`.
- Thème clair / sombre via variables CSS ; `prefers-reduced-motion` respecté.
