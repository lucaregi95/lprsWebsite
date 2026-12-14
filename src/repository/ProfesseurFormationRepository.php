<?php
require_once __DIR__."/../model/ProfesseurFormation.php";

class ProfesseurFormationRepository{
    private $connexionBdd;

    public function __construct(){
        $this->connexionBdd = (new Bdd())->getconnexionBdd();
    }


    public function getProfesseursFormation($id_professeur,$id_formation){
        $sql = "SELECT * FROM professeurformation WHERE ref_professeur = :id_professeur AND ref_formation = :id_formation";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue('id_professeur', $id_professeur);
        $req->bindValue('id_formation', $id_formation);
        $req->execute();
        $resultat = $req->fetch();
        $professeurFormation = new ProfesseurFormation($resultat['ref_professeur'],$resultat['ref_formation']);
        return $professeurFormation;
    }

    public function getProfesseursFormations(){
        $sql = "SELECT * FROM professeurformation";
        $req = $this->connexionBdd->prepare($sql);
        $req->execute();
        $resultat = $req->fetchAll();
        $tabProfesseurFormation = array();
        foreach($resultat as $results) {
            $tabProfesseurFormation[] = new ProfesseurFormation($results['id_pF'], $results['ref_professeur'], $results['ref_formation']);
        }
            return $tabProfesseurFormation;
    }

    public function ajouterProfesseurFormations(ProfesseurFormation $professeurFormation){
       $sql = "INSERT INTO professeurformation VALUES (:ref_professeur,:ref_formation)";
        $req = $this->connexionBdd->prepare($sql);

        $req->bindValue('ref_professeur',$professeurFormation->getRefProfesseur());
        $req->bindValue('ref_formation',$professeurFormation-> getRefFormation());
        $req->execute();

    }



    public function supprimerProfesseurFormation($ref_professeur,$ref_formation){
        $sql = "DELETE FROM professeurformation WHERE ref_formation = :ref_formation AND ref_professeur = :ref_professeur";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue('ref_formation',$ref_formation);
        $req->bindValue('ref_professeur',$ref_professeur);
        $req->execute();
    }

    public function getFormationsByProfesseur($ref_professeur){
        $sql = "SELECT * FROM professeurformation WHERE ref_professeur = :ref_professeur";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue('ref_professeur',$ref_professeur);
        $req->execute();
        $resultat=$req->fetchAll();
        $tabProfesseurFormation = array();
        foreach($resultat as $results) {
            $tabProfesseurFormation[] = new ProfesseurFormation($results['ref_professeur'], $results['ref_formation']);
        }
        return $tabProfesseurFormation;



    }


}