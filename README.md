# Quiz Tunisie : mini-projet HTML / CSS / JS / PHP

Quiz interactif (QCM et Vrai/Faux, chronomètre, 3 difficultés, classement en ligne).
Les questions sont stockées en base MySQL, **la correction et le score sont calculés par PHP**,
et le jeu continue en mode hors-ligne (questions de `js/questions.js`) si le serveur est absent.

## Installation automatique (Windows + XAMPP)

1. Démarrer **Apache** et **MySQL** dans le XAMPP Control Panel.
2. Extraire le zip (clic droit > Extraire tout…).
3. Double-cliquer sur **INSTALLER.bat** dans le dossier extrait.

Le script copie le projet dans `C:\xampp\htdocs\quiz_tunisie`, importe la base
et ouvre le quiz.

## Lancer le projet avec XAMPP, à la main (Windows / macOS / Linux)

1. **Copier le dossier** `quiz_tunisie` dans `htdocs` :
   - Windows : `C:\xampp\htdocs\quiz_tunisie`
   - macOS : `/Applications/XAMPP/htdocs/quiz_tunisie`
2. Ouvrir le **XAMPP Control Panel** et démarrer **Apache** et **MySQL**.
3. **Créer la base** : aller sur <http://localhost/phpmyadmin>, onglet **Importer**,
   choisir `sql/quiz_tunisie.sql`, puis **Importer**.
   (Le script crée la base `quiz_tunisie` et peut être relancé : il remet tout à zéro.)
4. **Jouer** : <http://localhost/quiz_tunisie/index.html>
   En bas de l'accueil, vous devez voir **🟢 Serveur connecté**.
5. **Administration** : <http://localhost/quiz_tunisie/php/admin/>
   Mot de passe par défaut : `admin123`.

> ⚠️ N'ouvrez pas `index.html` en double-cliquant dessus : le PHP ne s'exécute que via
> `http://localhost/...`. En double-clic, le quiz marche quand même, mais en
> **🟡 Mode hors-ligne** (scores seulement en local).

### WAMP / MAMP
Même principe (dossier `www` pour WAMP, `htdocs` pour MAMP).
Avec MAMP, le mot de passe MySQL est `root` : voir « Identifiants » ci-dessous.

### Sans XAMPP (PHP et MySQL déjà installés)
```bash
mysql -u root -p < sql/quiz_tunisie.sql
php -S localhost:8000        # à lancer dans le dossier du projet
```
Puis ouvrir <http://localhost:8000>.

## Identifiants (MySQL et mot de passe admin)
Par défaut : utilisateur `root`, mot de passe vide, admin `admin123`.
Pour changer : copier `php/config/database.local.example.php` en
`php/config/database.local.php` et modifier les valeurs (ce fichier est ignoré par Git).

## Structure
```
index.html               Interface du quiz
css/style.css            Styles
js/questions.js          Banque de questions (mode hors-ligne)
js/api.js                Appels fetch vers PHP
js/script.js             Logique du jeu (classes, chrono, localStorage)
php/config/database.php  Connexion PDO + fonctions utilitaires
php/api/get_questions.php  Envoie les questions (sans les bonnes réponses)
php/api/check_answer.php   Corrige une réponse et renvoie les points
php/api/save_score.php     Enregistre le score calculé par le serveur
php/api/get_scores.php     Classement
php/admin/index.php      Statistiques + ajout / activation / suppression de questions
sql/quiz_tunisie.sql     Création de la base + les 50 questions
```

## Dépannage
| Symptôme | Cause probable |
|---|---|
| 🟡 Mode hors-ligne alors que XAMPP tourne | Page ouverte en `file://`, MySQL arrêté, ou base non importée |
| « Connexion à la base impossible » dans l'admin | MySQL arrêté, ou mauvais identifiants (voir `database.local.php`) |
| Accents ou emojis cassés | Réimporter `sql/quiz_tunisie.sql` (il force l'utf8mb4) |
