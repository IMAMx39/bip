# Changelog

## 1.3.4 — 2026-12-15

### Corrections

- **Cache HTTP avec SecurityBundle** : la correction de la 1.3.3 ne suffisait pas quand SecurityBundle est installé. `{{ bip_toaster() }}` lisait l'utilisateur connecté sur chaque page, ce qui la rendait privée pour les visiteurs anonymes. L'utilisateur n'est plus lu que si une fonctionnalité en a besoin : `bip.mercure`, ou le rappel `switch_user` de `bip.security`. Avec l'une des deux, la page reste privée, car son contenu dépend de l'utilisateur ; `security: { switch_user: false }` garde les autres toasts de sécurité sans cet effet.

## 1.3.3 — 2026-12-15

### Corrections

- **Session démarrée pour les visiteurs anonymes** : `{{ bip_toaster() }}` démarrait la session sur chaque page, même sans toast à afficher. Symfony rendait alors la page privée, donc exclue du cache HTTP partagé. La session n'est plus lue que si le visiteur en a déjà une, ou si elle a été démarrée pendant la requête.
- **Toast persistant fermé tout seul** : un toast en pause (survol, focus clavier, onglet caché) remplacé par un toast persistant ou de chargement de même `id` se fermait à la reprise. Le toast « hors ligne » était concerné.
- **Toast fermé sous la souris** : un toast mis à jour pendant son survol relançait sa minuterie. Il attend désormais que la souris sorte, et garde toute sa durée. Un toast qui a le focus clavier reste aussi en pause quand la souris le quitte.
- **Confirmation perdue** : appuyer sur Échap ou cliquer sur le fond pendant l'animation de fermeture remplaçait la réponse déjà donnée ; `confirm()` renvoyait `false` après un clic sur « Confirmer ». La première réponse compte. `prompt()` et `<twig:Bip:Dialog>` sont corrigés aussi.
- **Sécurité, URL des actions** : une URL `javascript:` contenant une tabulation, un retour à la ligne ou un caractère de contrôle (`java\nscript:`) passait le filtre des actions de toast. Seules les applications qui construisent l'URL d'une action à partir d'une saisie d'utilisateur étaient exposées.

## 1.3.2 — 2026-12-14

### Corrections

- **Cookie d'autorisation Mercure impossible à créer** : quand symfony/mercure ne pouvait pas créer le cookie (hub sur un autre domaine, comme une page sur `localhost` et un hub sur `127.0.0.1`, ou cookie `__Secure-` avec un hub en HTTP), `{{ bip_toaster() }}` lançait une exception et toute la page tombait en erreur pour un utilisateur connecté. Bip journalise désormais un avertissement et affiche la page sans les toasts temps réel.

## 1.3.1 — 2026-12-14

### Corrections

- **Temps réel avec un hub Mercure 1.x** : aucun toast `ToastPublisher` ou `ToastStamp` n'arrivait. Le navigateur s'abonnait avec `topic=`, que le protocole Mercure 1.0 refuse (400) ; il utilise désormais `match=` quand le hub parle le protocole 1.0 (`protocol_version` de symfony/mercure-bundle 0.7+), et garde `topic=` pour un hub 0.x. `ToastPublisher::getProtocolVersion()` renvoie `1.0` ou `0.x`.

## 1.3.0 — 2026-12-14

### Ajouts

- **`bip.spring`** : raideur (`stiffness`) et amortissement (`damping`) du ressort qui anime les toasts, réglables dans la configuration au lieu du seul JavaScript (`new Toaster(element, { spring })`).

## 1.2.0 — 2026-12-14

### Ajouts

- **`ToastStamp`** (Messenger) : joint à un message, il affiche un toast de succès quand le message a été traité, ou d'échec quand son traitement a définitivement échoué, par Mercure. Le middleware est ajouté à tous les bus sans configuration ; un toast de chargement de même id (`$stamp->getId()`) se transforme en succès ou en erreur.
- **Exceptions métier en toasts** : une exception listée dans `bip.exceptions` (`App\Domain\StockInsuffisant: warning`) ou qui implémente `ToastableException` s'affiche en toast au lieu de la page d'erreur. Un formulaire Turbo reçoit un Turbo Stream (422) et garde sa page ; les autres requêtes HTML reviennent sur la page précédente (303). Les exceptions enveloppées (`getPrevious()`, bus Messenger synchrone) sont trouvées, et l'exception est journalisée en `info` et non en erreur.
- **Commande `bip:toast`** : `bin/console bip:toast <utilisateur> "Titre" --type=success` envoie un toast par Mercure, pour essayer la configuration sans écrire de code (options `--description`, `--id`, `--duration`, `--persistent`, `--progress`, `--action`, `--locale`).
- **Thèmes Bootstrap et Tailwind** : `bip-bootstrap.css` (Bootstrap 5.3) et `bip-tailwind.css` (Tailwind CSS 4) relient les variables de Bip à celles du framework : police, arrondis, ombre, couleurs et mode sombre (`data-bs-theme`, classe `dark`).
- `Toast::getId()`.

## 1.1.0 — 2026-12-14

### Corrections

- Erreurs automatiques : le toast d'une réponse 401, 403 ou 5xx à un formulaire ou une frame Turbo n'apparaissait pas quand la réponse était du HTML (le cas normal avec Symfony). Turbo 8 remplaçait la page par la page d'erreur, et le toast avec elle. Bip garde désormais la page (et les saisies) et affiche le toast ; en mode debug, une 5xx affiche toujours la page d'exception. Nouvelle option `auto_errors.keep_page` (`null` par défaut, `true`, `false` pour l'ancien comportement).

### Ajouts

- **`data-bip-confirm`** : confirmation déclarative sur un formulaire, un bouton d'envoi, un lien ou tout élément cliquable, avec ou sans Turbo (`data-bip-confirm-message`, `-label`, `-cancel-label`, `-danger`). Plus besoin de `{{ stimulus_controller('imamx95/bip/confirm', …) }}`, qui reste disponible. Les éléments ajoutés après le chargement (Turbo Stream, Live Component) sont pris en charge.
- **Tests de bout en bout** (Playwright) : une petite application Symfony avec Turbo, dans Chromium, vérifie les toasts après redirection, les navigations Turbo, les Turbo Streams, les confirmations et les corrections de la 1.0.1.
- **Pause quand l'onglet est caché** : les toasts ne se ferment plus tant que l'onglet est en arrière-plan. Un toast reçu pendant ce temps (Mercure, Turbo Stream) garde toute sa durée pour le retour de l'utilisateur.

## 1.0.1 — 2026-12-11

### Corrections

- Les liens d'action des toasts ne sont plus préchargés par Turbo au survol (`data-turbo-prefetch="false"`). Survoler le bouton « Quitter » du rappel `switch_user` suffisait à quitter le compte pris en main.
- Navigation Turbo : le premier toast de la nouvelle page a les libellés de cette page (après un changement de langue, il gardait ceux de la page précédente). Les options sont maintenant appliquées dès `turbo:before-render`.
- Navigation Turbo : un toast reçu pendant le rendu (flash de connexion, de déconnexion…) pouvait s'afficher tronqué. Turbo sort un instant le conteneur permanent de la page, et le toast y était mesuré à une hauteur nulle. Il attend désormais que le conteneur soit revenu.

## 1.0.0 — 2026-12-11

Première version stable : l'API publique (PHP, Twig, JavaScript, configuration) suit désormais le versionnage sémantique.
Les classes et méthodes marquées `@internal` n'en font pas partie.

### Ajouts

**Traduction**

- Libellés de l'interface traduits (anglais, français, allemand, espagnol, italien, néerlandais, portugais ; domaine `bip`), selon la langue de la requête. Fonction Twig `bip_label()`.
- `Toast` accepte un `TranslatableMessage` pour le titre, la description et le libellé des actions, traduit au moment de l'ajout.
- Option `flash_translation_domain` pour traduire les `addFlash()` convertis en toasts.
- `ToastTrait::toastStream()`, `Toaster::streamResponse()` et `Toaster::stream()` : réponses Turbo Stream avec messages traduits.
- JavaScript : `setLabels()`, `label()`, `DEFAULT_LABELS`.

**Toasts**

- **Actions POST** : `->action('Annuler', $url, method: 'POST', csrfTokenId: 'restore42')` affiche un bouton qui envoie un formulaire POST avec jeton CSRF (champ `_token`), intercepté par Turbo s'il est présent. Le jeton est généré par le `Toaster` (`symfony/security-csrf`). Côté JS : `actions: [{ label, url, method: 'POST', token }]`.
- **Barre de progression** : `Toast::progress()` et option JS `progress` (0 à 100) ; `toast.progress(id, valeur)` fait avancer la barre sans réafficher le toast. Le même toast renvoyé avec une autre progression (Mercure, Turbo Stream) ne fait qu'avancer la barre.
- **`toast.promise()`** en JavaScript : toast de chargement transformé en succès ou en erreur selon la promesse ; une `Response` non 2xx compte comme une erreur.
- **Pile repliée** : option `stack: collapsed` ; la pile se déplie au survol ou au focus clavier et met les minuteries en pause.
- **Son et vibration** (`bip.feedback`, désactivés par défaut) : un signal par type, sons générés par le navigateur ou fichiers fournis, réglables par page (`bip_toaster(sound: …, vibrate: …)`) et par toast (`->sound()`, `->vibrate()`, `->silent()`, options JS `sound` / `vibrate`). `toast.mute()` pour que l'utilisateur coupe tout.

**Dialogues**

- **`prompt()`** : dialogue de saisie qui remplace `window.prompt()` (champ obligatoire, type, multiligne, validation).

**Intégrations**

- **Temps réel (Mercure)** : `ToastPublisher::push($user, $toast, locale: 'fr')` affiche un toast chez un utilisateur depuis un worker Messenger ou une commande. `{{ bip_toaster() }}` abonne l'utilisateur connecté à son topic privé et prépare le cookie d'autorisation. Configuration `bip.mercure` (désactivée par défaut).
- **Live Components** : `LiveToastTrait` pour afficher un toast depuis une `#[LiveAction]`.
- **Erreurs automatiques** : toasts pour les réponses 5xx, 401 (session expirée, bouton de reconnexion), 403, les erreurs réseau des formulaires et frames Turbo, et le passage hors ligne. Configuration `bip.auto_errors` (activée par défaut).
- **Connexion et sécurité** (`bip.security`, désactivé par défaut) : toasts de connexion (« Bienvenue, … »), de déconnexion, de page protégée, et rappel « Vous agissez en tant que … » avec un bouton Quitter à chaque page pendant un `switch_user`. Pare-feux sans session ignorés, reconnexion « se souvenir de moi » et double authentification (scheb/2fa) prises en compte.

**Outils**

- **Helpers de test** : `BipAssertionsTrait` pour `WebTestCase` (`assertToastDisplayed()`, `assertNoToast()`, `assertToastCount()`, `getDisplayedToasts()`), sur les pages rendues comme sur les réponses Turbo Stream.
- **Panneau Profiler** : toasts affichés sur la page, en attente pour la page suivante, et envoyés pendant la requête avec leur canal (session, Turbo Stream, Live Component, Mercure) ; compteur dans la barre de débogage.

### Corrections

- Navigation Turbo : les options de `{{ bip_toaster() }}` rendues pour la nouvelle page sont appliquées (le conteneur `data-turbo-permanent` gardait celles de la première page). Les libellés suivent un changement de langue, et l'abonnement Mercure suit l'utilisateur après une connexion, une déconnexion ou un `switch_user`.

### Mettre à jour depuis 0.1

- Sans le composant Translation (ou pour une langue sans traduction fournie), les libellés par défaut sont en **anglais** (`Close`, `Cancel`, `Confirm`…) au lieu du français. Installez `symfony/translation` pour les avoir en français.
- Les toasts d'erreur automatiques sont **activés par défaut** : `auto_errors: false` pour revenir au comportement de la 0.1.
- `Toast::getTitle()` renvoie `string|TranslatableInterface` ; nouvelle méthode `Toast::getDescription()`.
- Un toast renvoyé à l'identique (même id, même contenu) n'est plus réaffiché : seule sa minuterie repart.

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
