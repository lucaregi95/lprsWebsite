<?php

require_once __DIR__ . "/../../bdd/bdd.php";
require_once __DIR__ . "/../model/OffreUtilisateur.php";
Class OffreUtilisateurRepository{
    private $connexionBdd;
    public function __construct()
    {
        $this->connexionBdd = (new Bdd())->getConnexionBdd();
    }

    public function getOffreUtilisateur($ref_utilisateur, $ref_offre){
        $sql = "SELECT * FROM offreutilisateur WHERE ref_utilisateur = :ref_utilisateur AND ref_offre = :ref_offre";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':ref_utilisateur', $ref_utilisateur);
        $req->bindValue(':ref_offre', $ref_offre);
        $req->execute();
        $result = $req->fetch(PDO::FETCH_ASSOC);

        if ($result === false) {
            return null; // aucune candidature / aucun lien pour cette offre
        }

        return new OffreUtilisateur($result['ref_offre'], $result['ref_utilisateur'], $result['est_orga'], $result['motivation']);
    }

    public function getAllOffreUtilisateur(){
        $sql = "SELECT * FROM offreutilisateur";
        $req = $this->connexionBdd->prepare($sql);
        $req->execute();
        $result = $req->fetchAll();
        $tabOu=array();
        foreach($result as $results){
            $oU = new OffreUtilisateur($results['ref_offre'],$results['ref_utilisateur'],$results['est_orga'], $results['motivation']);
        $tabOu[]= $oU;
        }
        return $tabOu;
    }

    public function ajouterOffreUtilisateur(OffreUtilisateur $oU){
        $sql = "INSERT INTO offreutilisateur (ref_offre,ref_utilisateur,est_orga,motivation) VALUES (:ref_offre,:ref_utilisateur,:est_orga,:motivation)";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':ref_offre', $oU->getIdOffre());
        $req->bindValue(':ref_utilisateur', $oU->getIdUtilisateur());
        $req->bindValue(':est_orga', $oU->getEstOrga());
        $req->bindValue(':motivation', $oU->getMotivation());
        $req -> execute();
    }

    public function supprimerOffreUtilisateur($ref_offre, $ref_utilisateur){
        $sql = "DELETE FROM offreutilisateur WHERE ref_offre = :ref_offre AND ref_utilisateur = :ref_utilisateur";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':ref_offre', $ref_offre);
        $req->bindValue(':ref_utilisateur',$ref_utilisateur);
        $req->execute();
    }

    /**
     * Renvoie l'id de l'utilisateur qui a créé l'offre (est_orga = 2), ou null.
     */
    public function getAuteurOffre($ref_offre){
        $sql = "SELECT ref_utilisateur FROM offreutilisateur WHERE ref_offre = :ref_offre AND est_orga = 2";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':ref_offre', $ref_offre);
        $req->execute();
        $result = $req->fetch(PDO::FETCH_ASSOC);

        if ($result === false) {
            return null;
        }
        return $result['ref_utilisateur'];
    }

    /**
     * Renvoie les candidats d'une offre (est_orga = 1) avec leurs infos.
     * Chaque ligne : ref_utilisateur, nom, prenom, email, motivation
     */
    public function getCandidatsOffre($ref_offre){
        $sql = "SELECT ou.ref_utilisateur, u.nom, u.prenom, u.email, ou.motivation
                FROM offreutilisateur ou
                INNER JOIN utilisateur u ON u.id_utilisateur = ou.ref_utilisateur
                WHERE ou.ref_offre = :ref_offre AND ou.est_orga = 1";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':ref_offre', $ref_offre);
        $req->execute();
        return $req->fetchAll(PDO::FETCH_ASSOC);
    }
}
