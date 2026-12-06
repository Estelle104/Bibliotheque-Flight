# Application de gestion de bibliotheque

## Quoi?
- on gere l'emprunt de livre
- quand il fait les retourner
- un livre a un auteur et une date de publication
- une personne peut emprunter 1 seule livre pour le moment
- un emprunt a une date d'emprunt et une date de retour et cette date de retout  doit etre respecté sinon, si la date est depassé on penalise cette personne et il ne peut pas umprunter une livre qu'apres un temps dans la configuration

## COnception
**- role_utilisateur :** id, libelle, desc 
**- utilisateur :** id, nom, prenom, email, mdp, id_role 
**- auteur :** id, nom, prenom 
**- type_livre :** id, libelle, desc 
**- livre :** id, nom, id_auteur, date_publication, id_type_livre, est_disponible
**- membre :** id, nom, prenom, telephone, email, date_naissance 
**- etat_emprunt :** id, libelle, desc (en cours, terminé, en retard)
**- emprunt :** id, desc, id_livre, id_emprunter, id_utilisateur, date_emprunt, date_retour, etat
**- histo_emprunt :** id, id_emprunt, etat, date_modification 
**- conf_retard :** id, nb_jour_retard, penalisation (nb de jour avant que la personne puissent emprunter a nouveau)


## Fonctionnalites attendu
- crud auteur
- crud livre
- crud responsable
- crud membre
- crud emprunt
- gerer lors de l'emprunt si une personne avait un retard avant d'inserer, dans ce cas, l'emprunt ne se creera pas
- quand un epmrunt est en retard, on ajoute une sorte de notifications dans le tableau de bord 
- Les listes doivent tujours etre avec des filtres
- suivre les consignes dans le fichier