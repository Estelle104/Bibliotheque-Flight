CREATE TABLE IF NOT EXISTS `role_utilisateur` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `utilisateur` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `mdp` VARCHAR(255) NOT NULL,
  `id_role` INT NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_utilisateur_role` FOREIGN KEY (`id_role`) REFERENCES `role_utilisateur` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `auteur` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `type_livre` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `livre` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(200) NOT NULL,
  `id_auteur` INT NOT NULL,
  `date_publication` DATE NULL,
  `id_type_livre` INT NOT NULL,
  `est_disponible` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_livre_auteur` FOREIGN KEY (`id_auteur`) REFERENCES `auteur` (`id`),
  CONSTRAINT `fk_livre_type` FOREIGN KEY (`id_type_livre`) REFERENCES `type_livre` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `membre` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `telephone` VARCHAR(20) NULL,
  `email` VARCHAR(150) NULL UNIQUE,
  `date_naissance` DATE NULL,
  `penalise_jusqua` DATE NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `etat_emprunt` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `emprunt` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `description` TEXT NULL,
  `id_livre` INT NOT NULL,
  `id_emprunter` INT NOT NULL,
  `id_utilisateur` INT NOT NULL,
  `date_emprunt` DATE NOT NULL,
  `date_retour` DATE NOT NULL,
  `id_etat` INT NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_emprunt_livre` FOREIGN KEY (`id_livre`) REFERENCES `livre` (`id`),
  CONSTRAINT `fk_emprunt_membre` FOREIGN KEY (`id_emprunter`) REFERENCES `membre` (`id`),
  CONSTRAINT `fk_emprunt_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id`),
  CONSTRAINT `fk_emprunt_etat` FOREIGN KEY (`id_etat`) REFERENCES `etat_emprunt` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `histo_emprunt` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_emprunt` INT NOT NULL,
  `id_etat` INT NOT NULL,
  `date_modification` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_histo_emprunt` FOREIGN KEY (`id_emprunt`) REFERENCES `emprunt` (`id`),
  CONSTRAINT `fk_histo_etat` FOREIGN KEY (`id_etat`) REFERENCES `etat_emprunt` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `conf_retard` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nb_jour_retard` INT NOT NULL,
  `penalisation` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `role_utilisateur` (`id`, `libelle`, `description`) VALUES
  (1, 'admin', 'Administration de la bibliothèque'),
  (2, 'responsable', 'Gestion courante des prêts');

INSERT INTO `etat_emprunt` (`id`, `libelle`, `description`) VALUES
  (1, 'en cours', 'Emprunt non encore retourné'),
  (2, 'terminé', 'Livre retourné'),
  (3, 'en retard', 'Événement de retour en retard');

INSERT INTO `conf_retard` (`nb_jour_retard`, `penalisation`) VALUES (0, 7);

INSERT INTO `auteur` (`id`, `nom`, `prenom`) VALUES
  (1, 'Hugo', 'Victor'),
  (2, 'Camus', 'Albert'),
  (3, 'Austen', 'Jane'),
  (4, 'Verne', 'Jules'),
  (5, 'Orwell', 'George');

INSERT INTO `type_livre` (`id`, `libelle`, `description`) VALUES
  (1, 'Roman', 'Œuvre de fiction en prose'),
  (2, 'Science-fiction', 'Récit de fiction spéculative'),
  (3, 'Classique', 'Œuvre reconnue du patrimoine littéraire');

INSERT INTO `livre` (`id`, `nom`, `id_auteur`, `date_publication`, `id_type_livre`, `est_disponible`) VALUES
  (1, 'Les Misérables', 1, '1862-01-01', 1, 1),
  (2, 'Notre-Dame de Paris', 1, '1831-01-01', 3, 1),
  (3, 'L’Étranger', 2, '1942-01-01', 3, 1),
  (4, 'Orgueil et Préjugés', 3, '1813-01-28', 1, 1),
  (5, 'Vingt mille lieues sous les mers', 4, '1870-01-01', 2, 1),
  (6, '1984', 5, '1949-06-08', 2, 1);

INSERT INTO `membre` (`id`, `nom`, `prenom`, `telephone`, `email`, `date_naissance`) VALUES
  (1, 'Martin', 'Camille', '0600000001', 'camille.martin@example.test', '1998-04-12'),
  (2, 'Bernard', 'Noah', '0600000002', 'noah.bernard@example.test', '2001-09-23'),
  (3, 'Dubois', 'Lina', '0600000003', 'lina.dubois@example.test', '1995-02-05'),
  (4, 'Thomas', 'Adam', '0600000004', 'adam.thomas@example.test', '2000-11-18');
