<?php
require_once __DIR__ . "/../../bdd/bdd.php";
require_once __DIR__ . "/../model/Offre.php";
class OffreRepository{

    private $connexionBdd;

    public function __construct(){
        $this->connexionBdd = (new Bdd())->getConnexionBdd();
    }

    public function getOffre($id_offre){
        $sql = "SELECT * FROM offre WHERE id_offre = :id_offre";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_offre', $id_offre);
        $req->execute();
        $result = $req->fetch();
        $offre = new Offre($result["id_offre"],$result["titre"], $result["description"], $result["mission"], $result["salaire"], $result["type_offre"], $result["etat"], $result["ref_entreprise"], $result["profil_cible"]); //ancienne presence d'un ] en trop dans id... a verifier dans tous les fichiers concernés
        return $offre;
    }

    public function getAllOffres(){
        $sql = "SELECT * FROM offre";
        $req = $this->connexionBdd->prepare($sql);
        $req->execute();
        $result = $req->fetchAll();
        $tabOffre = array();
        foreach ($result as $results) {
            $tabOffre[] = new Offre($results["id_offre"],$results["titre"], $results["description"], $results["mission"], $results["salaire"], $results["type_offre"], $results["etat"], $results["ref_entreprise"], $results["profil_cible"]);
        }
        return $tabOffre;
    }


    public function ajouterOffre(Offre $offre){
        $sql="INSERT INTO offre (titre, description, mission, salaire, type_offre, profil_cible, etat, ref_entreprise) VALUES (:titre, :description, :mission, :salaire, :type_offre, :profil_cible, :etat, :ref_entreprise)";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(":titre",$offre-> getTitre());
        $req->bindValue(":description",$offre-> getDescription());
        $req->bindValue(":mission",$offre-> getMission());
        $req->bindValue(":salaire",$offre-> getSalaire());
        $req->bindValue(":type_offre",$offre-> gettypeOffre());
        $req->bindValue(":profil_cible",$offre-> getProfilCible());
        $req->bindValue(":etat",$offre-> getEtat());
        $req->bindValue(":ref_entreprise",$offre-> getRefEntreprise());
        $req->execute();

        return $this->connexionBdd->lastInsertId();
    }

    public function modifierOffre(Offre $offre){
        $sql="UPDATE offre SET titre = :titre, description = :description, mission = :mission, salaire = :salaire, type_offre = :type_offre, profil_cible = :profil_cible, etat = :etat, ref_entreprise = :ref_entreprise WHERE id_offre = :id_offre";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':titre', $offre-> getTitre());
        $req->bindValue(':description', $offre-> getDescription());
        $req->bindValue(':mission', $offre-> getMission());
        $req->bindValue(':salaire', $offre-> getSalaire());
        $req->bindValue(':type_offre', $offre-> getTypeOffre());
        $req->bindValue(':profil_cible', $offre-> getProfilCible());
        $req->bindValue(':etat', $offre-> getEtat());
        $req->bindValue(':ref_entreprise', $offre-> getRefEntreprise());
        $req->bindValue(':id_offre', $offre-> getIdOffre());
        $req->execute();

    }

    public function supprimerOffre($id_offre){
        $sql = "DELETE FROM offre WHERE id_offre = :id_offre";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_offre', $id_offre);
        $req->execute();
    }
}