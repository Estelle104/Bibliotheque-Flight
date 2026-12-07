-- 1. Rôles
CREATE TABLE role_utilisateur (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  libelle   VARCHAR(50)  NOT NULL UNIQUE,  -- admin, responsable
  description TEXT
);

-- 2. Utilisateurs (responsables de la bibliothèque)
CREATE TABLE utilisateur (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  nom      VARCHAR(100) NOT NULL,
  prenom   VARCHAR(100) NOT NULL,
  email    VARCHAR(150) NOT NULL UNIQUE,
  mdp      VARCHAR(255) NOT NULL,          -- HASH bcrypt/argon2
  id_role  INT NOT NULL,
  FOREIGN KEY (id_role) REFERENCES role_utilisateur(id)
);

-- 3. Auteurs
CREATE TABLE auteur (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nom    VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL
);

-- 4. Types de livre
CREATE TABLE type_livre (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  libelle     VARCHAR(100) NOT NULL,
  description TEXT
);

-- 5. Livres
CREATE TABLE livre (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  nom               VARCHAR(200) NOT NULL,
  id_auteur         INT NOT NULL,
  date_publication  DATE,
  id_type_livre     INT NOT NULL,
  est_disponible    BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (id_auteur)     REFERENCES auteur(id),
  FOREIGN KEY (id_type_livre) REFERENCES type_livre(id)
);

-- 6. Membres (adhérents qui empruntent)
CREATE TABLE membre (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  nom             VARCHAR(100) NOT NULL,
  prenom          VARCHAR(100) NOT NULL,
  telephone       VARCHAR(20),
  email           VARCHAR(150) UNIQUE,
  date_naissance  DATE,
  penalise_jusqua DATE NULL          -- ⚠️ ajout minimal expliqué ci-dessus
);

-- 7. États d'emprunt
CREATE TABLE etat_emprunt (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  libelle     VARCHAR(50) NOT NULL UNIQUE,  -- en cours, terminé, en retard
  description TEXT
);

-- 8. Emprunts
CREATE TABLE emprunt (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  description    TEXT,
  id_livre       INT NOT NULL,
  id_emprunter   INT NOT NULL,       -- membre qui emprunte
  id_utilisateur INT NOT NULL,       -- responsable qui enregistre
  date_emprunt   DATE NOT NULL,
  date_retour    DATE NOT NULL,      -- date de retour PRÉVUE
  id_etat        INT NOT NULL,       -- ⚠️ était "etat" (texte) → FK
  FOREIGN KEY (id_livre)       REFERENCES livre(id),
  FOREIGN KEY (id_emprunter)   REFERENCES membre(id),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
  FOREIGN KEY (id_etat)        REFERENCES etat_emprunt(id)
);

-- 9. Historique
CREATE TABLE histo_emprunt (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  id_emprunt         INT NOT NULL,
  id_etat            INT NOT NULL,   -- ⚠️ était "etat" (texte)
  date_modification  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_emprunt) REFERENCES emprunt(id),
  FOREIGN KEY (id_etat)    REFERENCES etat_emprunt(id)
);

-- 10. Config retard
CREATE TABLE conf_retard (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nb_jour_retard INT NOT NULL,       -- seuil de déclenchement (ex: 0 = dès 1 jour)
  penalisation   INT NOT NULL        -- nb de jours de blocage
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
  (1, 'Les Misérables', 1, '1862-01-01', 1, TRUE),
  (2, 'Notre-Dame de Paris', 1, '1831-01-01', 3, TRUE),
  (3, 'L’Étranger', 2, '1942-01-01', 3, TRUE),
  (4, 'Orgueil et Préjugés', 3, '1813-01-28', 1, TRUE),
  (5, 'Vingt mille lieues sous les mers', 4, '1870-01-01', 2, TRUE),
  (6, '1984', 5, '1949-06-08', 2, TRUE);

INSERT INTO membre (id, nom, prenom, telephone, email, date_naissance, penalise_jusqua) VALUES
  (1, 'Martin', 'Camille', '0600000001', 'camille.martin@example.test', '1998-04-12', NULL),
  (2, 'Bernard', 'Noah', '0600000002', 'noah.bernard@example.test', '2001-09-23', NULL),
  (3, 'Dubois', 'Lina', '0600000003', 'lina.dubois@example.test', '1995-02-05', NULL),
  (4, 'Thomas', 'Adam', '0600000004', 'adam.thomas@example.test', '2000-11-18', NULL);