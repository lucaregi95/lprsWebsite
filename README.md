# LPRSWebsite

Plateforme web du lycée LPRS dédiée aux **anciens élèves (alumni)**, aux **étudiants**, aux **professeurs** et aux **entreprises partenaires**. Elle sert à garder le lien entre l'école et son réseau : annuaires, offres de stage / alternance / emploi, événements et forum.

Projet réalisé en groupe dans le cadre du BTS SIO (option SLAM).

---

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Technologies](#technologies)
- [Structure du projet](#structure-du-projet)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Premier compte administrateur](#premier-compte-administrateur)
- [Documentation](#documentation)
- [Équipe](#équipe)

---

## Fonctionnalités

### Comptes et rôles
- Inscription selon le profil : **étudiant**, **alumni**, **professeur**, **partenaire** (entreprise).
- Chaque inscription doit être **validée par un gestionnaire** avant de pouvoir se connecter.
- Les **gestionnaires** ne peuvent être créés que par un autre gestionnaire.
- Mot de passe oublié avec **envoi d'un lien de réinitialisation par mail** (PHPMailer).
- Mots de passe hachés (`password_hash`).
- Profil modifiable, dépôt de **CV** (PDF) pour les étudiants et alumni.

### Annuaires
- Annuaire des **alumni** et annuaire des **étudiants**.
- Consultation de la fiche d'un utilisateur.

### Entreprises et offres
- Création d'une **fiche entreprise** ou rattachement à une fiche existante (le site web de l'entreprise sert de contrôle anti-doublon).
- Publication d'**offres** (stage, alternance, CDD, CDI) ouvertes ou clôturées.
- Candidature des étudiants / alumni avec lettre de motivation.

### Événements
- Création d'événements par tous les profils (sauf gestionnaires).
- Inscription / désinscription aux événements.

### Forum
- Sections **générale**, **alumni & entreprises** et **étudiants**.
- Posts, réponses, signalements.
- Page **« Mes posts »** pour retrouver ses messages.

### Administration (gestionnaires)
- Validation, modification, bannissement et suppression des utilisateurs.
- Gestion des **formations**, **promotions**, **entreprises** et **événements**.
- Formulaire de **contact** vers les gestionnaires.

---

## Structure du projet

```
lprsWebsite/
├── bdd/
│   ├── bdd.php                 # Connexion PDO à la base
│   ├── migration_cdc.sql       # Migration pour coller au cahier des charges
│   └── migrations/             # Migrations datées à appliquer dans l'ordre
├── config/
│   └── mail.php                # Config SMTP (non versionnée, à créer)
├── docs/api/                   # Documentation générée par phpDocumentor
├── public/                     # Pages accessibles depuis le navigateur
│   ├── accueil.php, connexion2.php, inscription.php, profil.php, ...
│   ├── utilisateur/  formation/  promotion/  entreprise/  evenement/
│   ├── style/style.css
│   └── img/                    # Logo et CV déposés (img/cv/)
├── src/
│   ├── model/                  # Classes métier (Utilisateur, Offre, Post...)
│   ├── repository/             # Accès à la base (requêtes SQL)
│   └── traitement/             # Scripts qui traitent les formulaires
├── scriptsReferentiels/        # Données de référence (formations)
├── lprs_test.sql               # Dump de la base
└── composer.json
```

Le code suit une organisation **Modèle / Repository / Traitement** : les pages de `public/` affichent, les formulaires sont envoyés vers `src/traitement/`, qui passent par les classes de `src/repository/` pour lire ou écrire en base.

---

## Prérequis

- Un serveur web avec **PHP 8+** et l'extension `pdo_mysql` (ex. Apache sous Debian/Ubuntu, ou XAMPP / WAMP)
- **MySQL** ou **MariaDB**
- **phpMyAdmin** (ou un autre client MySQL)
- **[Composer](https://getcomposer.org/)**
- **Git**
- Un compte mail avec **mot de passe d'application** (ex. Gmail) pour l'envoi des mails

---

## Installation

### 1. Cloner le dépôt

Dans le dossier du serveur web (par exemple `/var/www/html`) :

```bash
git clone https://github.com/lucaregi95/lprsWebsite.git
cd lprsWebsite
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Créer la base de données

1. Dans phpMyAdmin, créer une base (par exemple `lprs`) en `utf8mb4`.
2. Importer le fichier **`lprs_test.sql`**. // donner le vrai nom
3. Appliquer ensuite, dans l'onglet SQL, les fichiers de `bdd/migrations/` dans l'ordre de leur date.

### 4. Configurer la connexion à la base

Ouvrir `bdd/bdd.php` et adapter les identifiants à la configuration :

```php
private $identifiant = "root";   // utilisateur MySQL
private $motDePasse = "";        // mot de passe MySQL
private $nomBdd = "lprs";        // nom de la base créée à l'étape 3
private $host = "localhost";
```

### 5. Configurer l'envoi des mails

Créer le fichier `config/mail.php` (il est dans le `.gitignore`, il ne doit **jamais** être push sur Git) :

```php
<?php
return [
    'host'     => 'smtp.gmail.com',       // serveur SMTP
    'port'     => 587,                    // port SMTP
    'username' => 'adresse@gmail.com',    // adresse mail d'envoi
    'password' => 'xxxx xxxx xxxx xxxx',  // mot de passe d'application
    'from'     => 'adresse@gmail.com',    // expéditeur
    'fromName' => 'LPRS',                 // nom affiché
];
```

### 6. Droits sur le dossier des CV

Le serveur doit pouvoir écrire les CV déposés :

```bash
sudo chown -R www-data:www-data public/img/cv
```

### 7. Lancer le site

Ouvrir dans le navigateur :

```
http://localhost/lprsWebsite/public/accueil.php
```

---

## Premier compte administrateur

Comme un gestionnaire ne peut être créé que par un autre gestionnaire, il faut créer le premier à la main :

1. S'inscrire normalement sur le site.
2. Dans phpMyAdmin, passer ce compte en administrateur :

```sql
UPDATE utilisateur
SET statut_validation = 'admin'
WHERE email = 'votre.adresse@exemple.fr';
```

3. Se connecter : Accès disponible au tableau de bord (`admin.php`) et possibilité de créer les autres gestionnaires depuis `gestionnaire.php`.

---

## Documentation

La documentation technique des classes est générée avec **phpDocumentor** dans `docs/api/`.
Ouvir `docs/api/index.html` dans un navigateur pour la consulter.

Pour la régénérer :

```bash
phpDocumentor -d src -t docs/api
```

---

## Équipe

Projet réalisé en groupe de quatre — BTS SIO SLAM.

- Luca Regi
- Nassim Kharfouche
- William
- Prosper Fajnzyn
