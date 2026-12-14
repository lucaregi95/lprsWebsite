<?php
require_once __DIR__ . "/../../bdd/bdd.php";
require_once __DIR__ . "/../../src/model/Formation.php";

class FormationRepository{

    private $connexionBdd;

    public function __construct(){
        $this->connexionBdd = (new Bdd())->getConnexionBdd();
    }

    public function getFormation($id_formation){
        $sql = "SELECT * FROM formation WHERE id_formation = :id_formation";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_formation', $id_formation);
        $req->execute();
        $result = $req->fetch();
        $formation = new Formation($result["id_formation"],$result["nom_formation"]); //ancienne presence d'un ] en trop dans id... a verifier dans tous les fichiers concernés
        return $formation;
    }

    public function getAllFormations(){
        $sql = "SELECT * FROM formation";
        $req = $this->connexionBdd->prepare($sql);
        $req->execute();
        $result = $req->fetchAll();
        $tabFormation = array();
        foreach ($result as $results) {
            $tabFormation[] = new Formation($results["id_formation"],$results["nom_formation"]);
        }
        return $tabFormation;
    }


    public function ajouterFormation(Formation $formation){
        $sql="INSERT INTO formation VALUES (:id_formation,:nom_formation)";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_formation', $formation-> getIdFormation());;
        $req->bindValue(":nom_formation",$formation-> getNomFormation());
        $req->execute();
    }

    public function supprimerFormation($id_formation){
        $sql = "DELETE FROM formation WHERE id_formation = :id_formation";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_formation', $id_formation);
        $req->execute();
    }

    public function modifierFormation(Formation $formation){
        $sql="UPDATE formation SET nom_formation = :nom_formation WHERE id_formation = :id_formation";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':nom_formation', $formation-> getNomFormation());
        $req->bindValue(':id_formation',$formation-> getIdFormation());
        $req->execute();

    }


}