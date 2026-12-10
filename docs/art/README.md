# Logo Bip

Symbole « le coin » : un écran, un toast qui arrive dans son coin et le précédent qui s'efface.
Le mot « bip » est en Inter 700 (vectorisé : aucune police requise).

## Coloris

| Coloris | Cadre | Accent | Cadre (sombre) | Accent (sombre) |
|---|---|---|---|---|
| `framboise/` (par défaut) | `#111827` | `#DB2777` | `#F9FAFB` | `#F472B6` |
| `indigo/` | `#111827` | `#4F46E5` | `#F9FAFB` | `#818CF8` |
| `encre/` | `#111827` | `#111827` | `#F9FAFB` | `#F9FAFB` |

## Fichiers (dans chaque dossier)

| Fichier | Usage |
|---|---|
| `bip-logo.svg` / `bip-logo-dark.svg` | Logo complet (symbole + « bip »), fonds clairs / sombres |
| `bip-symbol.svg` / `bip-symbol-dark.svg` / `bip-symbol-256.png` | Symbole seul |
| `bip-app-icon.svg` / `-512.png` / `-192.png` | Icône d'application, avatar GitHub et Packagist |
| `apple-touch-icon.png` | Icône iOS (180 px) |
| `favicon.svg` | Favicon qui suit le thème clair / sombre du navigateur |
| `favicon.ico` / `favicon-32.png` / `favicon-16.png` | Favicons classiques (version simplifiée, trait plus épais) |
| `banner-light.png` / `banner-dark.png` (+ `.svg`) | Bannière du README (2560 × 640) |

```html
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
```

Zone de protection : laisser autour du logo un espace au moins égal à la moitié de la hauteur du symbole.
Ne pas déformer, ne pas changer l'ordre des couleurs, ne pas ajouter d'ombre.
