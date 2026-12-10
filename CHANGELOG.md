# Changelog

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
