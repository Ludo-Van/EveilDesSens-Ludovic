# Éveil des Sens - Restaurant

## Description
Site web pour le restaurant "Éveil des Sens" développé en PHP. Application complète de gestion de restaurant avec système de réservation et administration.

## Fonctionnalités
- **Présentation du restaurant** : Page d'accueil, galerie, menu
- **Système de réservation** : Réservation de tables en ligne
- **Gestion des menus** : Affichage des cartes (plats, boissons, desserts)
- **Authentification** : Inscription, connexion, profils utilisateurs
- **Administration** : Interface d'administration pour la gestion
- **Contact** : Formulaire de contact et informations
- **Accessibilité** : Pages dédiées aux CGU, mentions légales, accessibilité

## Technologies utilisées
- **Backend** : PHP 7.4+
- **Base de données** : MySQL
- **Frontend** : HTML5, CSS3, JavaScript
- **Email** : PHPMailer
- **Architecture** : MVC avec classes PHP
- **Gestion des dépendances** : Composer

## Structure du projet
```
├── Assets/          # Ressources CSS, JS, images
├── classes/         # Classes PHP (modèles, contrôleurs)
├── config/          # Fichiers de configuration
├── includes/        # Fichiers d'inclusion communs
├── services/        # Services et APIs
├── uploads/         # Fichiers uploadés
├── vendor/          # Dépendances Composer
├── cache/           # Cache de l'application
└── logs/            # Fichiers de logs
```

## Installation

1. **Cloner le repository**
```bash
git clone https://github.com/[votre-username]/eveil-des-sens.git
cd eveil-des-sens
```

2. **Installer les dépendances**
```bash
composer install
```

3. **Configuration de la base de données**
- Créer une base de données MySQL
- Importer le schéma depuis `install/`
- Configurer les paramètres dans `connexionbdd.php`

4. **Configuration email**
- Configurer les paramètres SMTP dans `config/mail.php`

5. **Permissions**
```bash
chmod 755 uploads/
chmod 755 cache/
chmod 755 logs/
```

6. **Déploiement**
- Déployer sur serveur web (Apache/Nginx)
- Configurer les Virtual Hosts si nécessaire

## Fonctionnalités principales

### 🍽️ Gestion Restaurant
- Affichage des menus et cartes
- Galerie photos
- Informations sur le restaurant

### 📅 Système de réservation
- Réservation de tables en ligne
- Gestion des disponibilités
- Confirmation par email

### 👥 Gestion utilisateurs
- Inscription/Connexion
- Profils personnalisés
- Récupération de mot de passe

### ⚙️ Administration
- Interface d'administration
- Gestion des réservations
- Gestion du contenu

## Configuration
Copier `config/config.example.php` vers `config/config.php` et adapter les paramètres.

## Sécurité
- Protection CSRF
- Validation des entrées
- Chiffrement des mots de passe
- Gestion des sessions sécurisée

## Auteur
**Ludovic** - Développeur Full Stack

## Licence
Tous droits réservés - Éveil des Sens Restaurant