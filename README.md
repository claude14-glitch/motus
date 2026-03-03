# Motus (Test Bachelor WEB)

## Lancer le projet
1. Installer XAMPP
2. Placer le projet dans `C:\xampp\htdocs\motus`
3. Démarrer Apache
4. Ouvrir `http://localhost/motus/motus.php`

## Fonctionnalités
- Mot secret choisi aléatoirement depuis `data/mots.json`
- 6 tentatives
- Première lettre affichée
- Grille 6 lignes
- Couleurs :
  - Vert = lettre bien placée
  - Jaune = lettre présente mal placée
  - Gris = lettre absente
- Gestion victoire / défaite
- POO : classe `Motus` (vérification et règles)

## Structure
- `motus.php` : page principale + gestion session / essais
- `classes/Motus.php` : logique du jeu (POO)
- `css/style.css` : design
- `data/mots.json` : mots fournis