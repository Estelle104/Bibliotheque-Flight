# Droits des rôles

Ce tableau décrit les droits **actuellement appliqués par l’application**. Il ne
décrit pas forcément les droits prévus à terme.

| Fonctionnalité / routes | Administrateur (`admin`, rôle 1) | Responsable (`responsable`, rôle 2) | Accès sans connexion |
|---|---|---|---|
| Page d’accueil (`GET /`) | Oui | Oui | Oui |
| Connexion (`POST /login`) | Oui | Oui | Oui |
| Déconnexion (`POST /logout`) | Oui | Oui | Oui |
| Livres (`/livres`) : lister, consulter un livre, créer, modifier et supprimer | Oui | Oui | Non |
| Auteurs (`/auteurs`) : lister, consulter un auteur, créer, modifier et supprimer | Oui | Oui | Non |
| Membres (`/membres`) : lister, consulter un membre, créer, modifier et supprimer | Oui | Oui | Non |
| Emprunts (`/emprunts`) : lister, créer un emprunt et enregistrer un retour | Oui | Oui | Non |
| Interface responsable (`/responsable/emprunts/*`) : créer un prêt, gérer les prêts en cours, retards et historique | Oui | Oui | Non |
| Retards (`GET /api/dashboard/retards`) : consulter les notifications | Oui | Oui | Non |
| Interface des retards (`GET /admin/retards`) | Oui | Non | Non |
| Paramètres des pénalités (`GET /admin/parametres`, `POST /api/admin/config-retard`) | Oui | Non | Non |
| Gestion des responsables (`/api/admin/responsables`) : lister, consulter, créer, modifier et supprimer des comptes | Oui | Non | Non |

## Détail des routes

Les routes de gestion des livres, auteurs et membres acceptent `GET` pour les
listes et détails, `POST` pour la création, `PUT` pour la modification et
`DELETE` pour la suppression. Les détails utilisent une URL de la forme
`/{id}`.

Pour les emprunts, `GET /emprunts` liste les emprunts, `POST /emprunts` en crée
un et `POST /emprunts/{id}/retour` enregistre le retour.

Pour les responsables, les opérations CRUD sont disponibles sous
`/api/admin/responsables` : `GET` liste, `GET /{id}` consulte, `POST` crée,
`PUT /{id}` modifie et `DELETE /{id}` supprime.

## Règles d’accès à retenir

- Toute route protégée nécessite une session ouverte. Sans connexion, l’API
  répond normalement avec le statut `401`.
- La création d’un emprunt et l’enregistrement d’un retour exigent également
  le jeton CSRF de la session, transmis par l’interface responsable.
- L’interface responsable sépare les prêts en cours, la création d’un prêt,
  les retards et l’historique; les listes sont paginées et filtrables.
- La gestion des responsables exige en plus le rôle `admin`. Un responsable
  connecté qui tente ces routes reçoit normalement `403`.
- L’interface de consultation des retards et la configuration des pénalités
  sont réservées à l’administrateur. La modification des paramètres vérifie un
  jeton CSRF associé à la session.
- **Dans le code actuel, administrateur et responsable ont les mêmes droits
  sur les livres, auteurs, membres, emprunts et notifications de retard.**
  Seule la gestion des comptes responsables est réservée à l’administrateur.
- La connexion et la déconnexion sont accessibles sans authentification. La
  déconnexion efface la session si elle existe.
- Les formulaires de connexion et de déconnexion exigent un jeton CSRF obtenu
  depuis la page de connexion.
- Les routes de gestion ne sont enregistrées que si une base de données est
  activée.

Les rôles initiaux sont définis par les migrations. Le contrôle
administrateur utilise le libellé `admin` en base, plutôt que de supposer que
son identifiant est toujours `1`.
