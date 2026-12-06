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