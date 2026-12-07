-- migrations/001_init.sql
PRAGMA foreign_keys = ON;

CREATE TABLE role_utilisateur (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  libelle     TEXT NOT NULL UNIQUE,
  description TEXT
);

CREATE TABLE utilisateur (
  id      INTEGER PRIMARY KEY AUTOINCREMENT,
  nom     TEXT NOT NULL,
  prenom  TEXT NOT NULL,
  email   TEXT NOT NULL UNIQUE,
  mdp     TEXT NOT NULL,              -- HASH (bcrypt/argon2)
  id_role INTEGER NOT NULL REFERENCES role_utilisateur(id)
);

CREATE TABLE auteur (
  id     INTEGER PRIMARY KEY AUTOINCREMENT,
  nom    TEXT NOT NULL,
  prenom TEXT NOT NULL
);

CREATE TABLE type_livre (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  libelle     TEXT NOT NULL,
  description TEXT
);

CREATE TABLE livre (
  id               INTEGER PRIMARY KEY AUTOINCREMENT,
  nom              TEXT NOT NULL,
  id_auteur        INTEGER NOT NULL REFERENCES auteur(id),
  date_publication TEXT,
  id_type_livre    INTEGER NOT NULL REFERENCES type_livre(id),
  est_disponible   INTEGER NOT NULL DEFAULT 1 CHECK (est_disponible IN (0,1))
);

CREATE TABLE membre (
  id              INTEGER PRIMARY KEY AUTOINCREMENT,
  nom             TEXT NOT NULL,
  prenom          TEXT NOT NULL,
  telephone       TEXT,
  email           TEXT UNIQUE,
  date_naissance  TEXT,
  penalise_jusqua TEXT NULL            -- format YYYY-MM-DD
);

CREATE TABLE etat_emprunt (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  libelle     TEXT NOT NULL UNIQUE,
  description TEXT
);

CREATE TABLE emprunt (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  description    TEXT,
  id_livre       INTEGER NOT NULL REFERENCES livre(id),
  id_emprunter   INTEGER NOT NULL REFERENCES membre(id),
  id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id),
  date_emprunt   TEXT NOT NULL,
  date_retour    TEXT NOT NULL,
  id_etat        INTEGER NOT NULL REFERENCES etat_emprunt(id)
);

CREATE TABLE histo_emprunt (
  id                INTEGER PRIMARY KEY AUTOINCREMENT,
  id_emprunt        INTEGER NOT NULL REFERENCES emprunt(id),
  id_etat           INTEGER NOT NULL REFERENCES etat_emprunt(id),
  date_modification TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE conf_retard (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  nb_jour_retard INTEGER NOT NULL,
  penalisation   INTEGER NOT NULL
);

-- Données de démonstration (aucun compte avec mot de passe par défaut).
INSERT INTO role_utilisateur (id, libelle, description) VALUES
  (1, 'admin', 'Administration de la bibliothèque'),
  (2, 'responsable', 'Gestion courante des prêts');

INSERT INTO etat_emprunt (id, libelle, description) VALUES
  (1, 'en cours', 'Emprunt non encore retourné'),
  (2, 'terminé', 'Livre retourné'),
  (3, 'en retard', 'Événement de retour en retard');

INSERT INTO conf_retard (nb_jour_retard, penalisation) VALUES (0, 7);

INSERT INTO auteur (id, nom, prenom) VALUES
  (1, 'Hugo', 'Victor'),
  (2, 'Camus', 'Albert'),
  (3, 'Austen', 'Jane'),
  (4, 'Verne', 'Jules'),
  (5, 'Orwell', 'George');

INSERT INTO type_livre (id, libelle, description) VALUES
  (1, 'Roman', 'Œuvre de fiction en prose'),
  (2, 'Science-fiction', 'Récit de fiction spéculative'),
  (3, 'Classique', 'Œuvre reconnue du patrimoine littéraire');

INSERT INTO livre (id, nom, id_auteur, date_publication, id_type_livre, est_disponible) VALUES
  (1, 'Les Misérables', 1, '1862-01-01', 1, 1),
  (2, 'Notre-Dame de Paris', 1, '1831-01-01', 3, 1),
  (3, 'L’Étranger', 2, '1942-01-01', 3, 1),
  (4, 'Orgueil et Préjugés', 3, '1813-01-28', 1, 1),
  (5, 'Vingt mille lieues sous les mers', 4, '1870-01-01', 2, 1),
  (6, '1984', 5, '1949-06-08', 2, 1);

INSERT INTO membre (id, nom, prenom, telephone, email, date_naissance, penalise_jusqua) VALUES
  (1, 'Martin', 'Camille', '0600000001', 'camille.martin@example.test', '1998-04-12', NULL),
  (2, 'Bernard', 'Noah', '0600000002', 'noah.bernard@example.test', '2001-09-23', NULL),
  (3, 'Dubois', 'Lina', '0600000003', 'lina.dubois@example.test', '1995-02-05', NULL),
  (4, 'Thomas', 'Adam', '0600000004', 'adam.thomas@example.test', '2000-11-18', NULL);