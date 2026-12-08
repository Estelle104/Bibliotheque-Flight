# Cahier des charges – Application de gestion de bibliotheque

## 1- Présentation du projet

Le projet consiste à développer une application web de gestion de bibliotheque permettant de gérer les livres, les auteurs, les membres ainsi que les opérations d'emprunt et de retour

L'application doit également assurer le suivi des retards et appliquer automatiquement des pénalisations aux membres qui ne respectent pas les délais de retour

## 2- Objectifs et regles de gestion

L'application devra respecter les regles suivantes :

- Un livre est associé à un seul auteur et possede une date de publication
- Un livre appartient à un type de livre
- Un membre ne peut emprunter qu'un seul livre à la fois
- Chaque emprunt possede une date d'emprunt et une date limite de retour
- Un membre doit retourner le livre avant ou à la date limite prévue
- En cas de retard, le membre est automatiquement pénalisé
- La durée de pénalisation est définie dans les parametres de l'application
- Un membre pénalisé ne peut effectuer un nouvel emprunt qu'apres expiration de sa période de pénalisation
- L'historique des changements d'état d'un emprunt doit être conservé

## 3- Conception de la base de données

La base de données sera organisée autour des tables suivantes :

| Table | Attributs principaux |
|---|---|
| `role_utilisateur` | id, libelle, description |
| `utilisateur` | id, nom, prenom, email, mdp, id_role |
| `auteur` | id, nom, prenom |
| `type_livre` | id, libelle, description |
| `livre` | id, nom, id_auteur, date_publication, id_type_livre, est_disponible |
| `membre` | id, nom, prenom, telephone, email, date_naissance |
| `etat_emprunt` | id, libelle, description |
| `emprunt` | id, description, id_livre, id_emprunteur, id_utilisateur, date_emprunt, date_retour, etat |
| `histo_emprunt` | id, id_emprunt, etat, date_modification |
| `conf_retard` | id, nb_jour_retard, penalisation |

## 4- Fonctionnalités attendues

### 4.1 Gestion des données
- CRUD des auteurs
- CRUD des livres
- CRUD des responsables (utilisateurs)
- CRUD des membres
- Gestion des types de livres
- Gestion des états d'emprunt

### 4.2 Gestion des emprunts et des retours
- Enregistrer un nouvel emprunt
- Vérifier automatiquement la disponibilité du livre
- Vérifier si le membre possede déjà un emprunt en cours
- Vérifier si le membre est encore sous pénalisation
- Refuser automatiquement l'emprunt si l'une des conditions n'est pas respectée
- Enregistrer le retour d'un livre
- Mettre à jour automatiquement la disponibilité du livre et l'état de l'emprunt

### 4.3 Gestion des retards et pénalisations
- Détecter les emprunts dont la date limite de retour est dépassée
- Identifier automatiquement les membres concernés
- Appliquer une pénalisation selon la configuration définie
- Empêcher les membres pénalisés d'effectuer de nouveaux emprunts
- Conserver l'historique des changements d'état des emprunts

### 4.4 Tableau de bord
Le tableau de bord devra présenter :

- Le nombre total de livres
- Le nombre de livres disponibles et empruntés
- Le nombre total de membres
- Le nombre d'emprunts en cours
- Le nombre d'emprunts en retard
- Les notifications concernant les retards et les pénalisations

### 4.5 Recherche et filtrage
Toutes les listes de données devront proposer des fonctionnalités de recherche et de filtrage afin de faciliter leur consultation

## 5- Configuration

L'application devra permettre de configurer les parametres liés aux retards :

- Nombre de jours autorisés avant de considérer un emprunt comme étant en retard
- Durée de pénalisation appliquée à un membre apres un retard

## 6- Contraintes générales

- Mettre en place un systeme d'authentification et de gestion des rôles
- Assurer la cohérence des données entre les différents modules
- Conserver un historique des opérations importantes
- Proposer une interface simple et intuitive
- Prévoir des validations pour éviter les emprunts incorrects ou les incohérences de données

## 7- Role 
- Admin : Peut voir toutes les pages et peut consulter et modifier tous les modeles
- Gestionnaite : se charge uniquement de l'emprunt et des rendus de livres ainsi que la consultation de ces historique