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

-- Données de départ
INSERT INTO role_utilisateur (libelle) VALUES ('admin'), ('responsable');
INSERT INTO etat_emprunt (libelle) VALUES ('en cours'), ('terminé'), ('en retard');
INSERT INTO conf_retard (nb_jour_retard, penalisation) VALUES (0, 7);