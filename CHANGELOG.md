# Changelog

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
