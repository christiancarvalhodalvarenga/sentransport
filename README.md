# SenTransport

**Réservation de billets de car interurbains au Sénégal.**
Dakar, Saint-Louis, Touba, Kaolack… choisissez votre départ, votre siège, et payez par Wave ou Orange Money. Le billet est prêt avant d'arriver à la gare.

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=flat&logo=xampp&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat&logo=javascript&logoColor=black)

<!-- Ajouter une capture : ![Aperçu](docs/apercu.png) -->

---

## Fonctionnalités

**Côté voyageur**
- Recherche de départs par ville et par date, calendrier des voyages
- Fiche de voyage avec choix du siège
- Création de compte et connexion par numéro de téléphone
- Paiement Wave, Orange Money ou espèces au guichet
- Espace « Mes billets » et billet numéroté consultable en ligne

**Côté administration**
- Tableau de bord
- Gestion des voyages, des lignes, des cars et des chauffeurs
- Suivi des réservations et des paiements
- Liste des clients
- Rôles : client, agent, administrateur

## Base de données

Modèle relationnel MySQL (`sql/bd_sentransport.sql`) :

| Table | Rôle |
|---|---|
| `CLIENT` | voyageurs et comptes |
| `LIGNE` | trajets (ville de départ, ville d'arrivée, distance) |
| `CAR` | véhicules |
| `CHAUFFEUR` | conducteurs |
| `VOYAGE` | départs datés d'une ligne, avec prix |
| `CONDUIRE` | affectation chauffeur ↔ voyage |
| `RESERVATION` | sièges réservés |
| `PAIEMENT` | paiements (Wave, Orange Money, espèces) |
| vue `v_reste_a_payer` | solde restant par réservation |

## Installation (XAMPP)

1. Installer [XAMPP](https://www.apachefriends.org/) et démarrer **Apache** et **MySQL**.
2. Copier le dossier `sentransport` dans `C:\xampp\htdocs\`.
3. Ouvrir phpMyAdmin (`http://localhost/phpmyadmin`) → **Importer** → `sql/bd_sentransport.sql`.
   La base `bd_sentransport`, ses tables, sa vue et des données de démonstration sont créées.
4. Si votre MySQL n'utilise pas la configuration par défaut de XAMPP (`root`, sans mot de passe), modifier `DB_USER` et `DB_PASS` dans `config.php`.
5. Ouvrir http://localhost/sentransport/

Comptes de démonstration (mot de passe `sentransport`) :

| Rôle | Téléphone |
|---|---|
| Client | +221 77 123 45 67 |
| Administrateur | +221 77 000 00 00 |
| Agent | +221 77 000 00 01 |

## Structure

```
sentransport/
├── index.php            accueil et recherche
├── voyages.php          liste des départs
├── voyage.php           fiche d'un départ, choix du siège
├── calendrier.php       calendrier des voyages
├── billet.php           billet numéroté
├── compte.php           mes billets, paiement
├── connexion.php / inscription.php / profil.php
├── admin/               tableau de bord, voyages, réservations, clients
├── inc/                 en-tête, pied de page, éléments communs
├── assets/              CSS, JavaScript, vidéo de présentation
└── sql/                 script de création de la base
```

## Auteur

**Christian Carvalho d'Alvarenga** · [GitHub](https://github.com/christiancarvalhodalvarenga)
