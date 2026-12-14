<?php
require_once __DIR__ . "/../../bdd/bdd.php";
require_once __DIR__ . "/../model/Entreprise.php";

class EntrepriseRepository{

    private $connexionBdd;

    public function __construct(){
        $this->connexionBdd = (new Bdd())->getConnexionBdd();
    }

    public function getEntreprise($id_entreprise){
        $sql = "SELECT * FROM entreprise WHERE id_entreprise = :id_entreprise";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_entreprise', $id_entreprise);
        $req->execute();
        $result = $req->fetch();
        $entreprise = new Entreprise($result["id_entreprise"],$result["adresse"],$result['nom_entreprise'],$result['site_web']);
        return $entreprise;
    }

    public function getAllEntreprises(){
        $sql = "SELECT * FROM entreprise";
        $req = $this->connexionBdd->prepare($sql);
        $req->execute();
        $result = $req->fetchAll();
        $tabEntreprise = array();
        foreach ($result as $results) {
            $tabEntreprise[] = new Entreprise($results["id_entreprise"],$results["adresse"],$results['nom_entreprise'],$results['site_web']);
        }
        return $tabEntreprise;
    }


    public function ajouterEntreprise(Entreprise $entreprise){
        $sql="INSERT INTO entreprise VALUES (:id_entreprise,:adresse,:nom_entreprise,:site_web)";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_entreprise', $entreprise-> getidEntreprise());;
        $req->bindValue(":adresse",$entreprise-> getAdresse());
        $req->bindValue(":nom_entreprise",$entreprise-> getNomEntreprise());
        $req->bindValue(":site_web",$entreprise-> getSiteWeb());
        $req->execute();
        return (int) $this->connexionBdd->lastInsertId();
    }

    /**
     * Met une adresse web sous une forme comparable :
     * "https://www.Exemple.com/" et "exemple.com" donnent tous les deux "exemple.com"
     */
    public static function normaliserSiteWeb($site){
        $site = strtolower(trim($site));
        $site = preg_replace('#^https?://#', '', $site);
        $site = preg_replace('#^www\.#', '', $site);
        return rtrim($site, '/');
    }

    /**
     * Cherche une entreprise par son site web (sert de contrôle anti-doublon).
     * Retourne l'Entreprise trouvée ou null.
     */
    public function getEntrepriseParSiteWeb($site_web){
        $cherche = self::normaliserSiteWeb($site_web);
        foreach ($this->getAllEntreprises() as $entreprise) {
            if (self::normaliserSiteWeb($entreprise->getSiteWeb()) === $cherche) {
                return $entreprise;
            }
        }
        return null;
    }

    public function modifierEntreprise(Entreprise $entreprise){
        $sql="UPDATE entreprise SET adresse = :addresse, nom_entreprise =:nom_entreprise, site_web=:site_web WHERE id_entreprise = :id_entreprise";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':addresse', $entreprise-> getAdresse());
        $req->bindValue(':nom_entreprise',$entreprise-> getNomEntreprise());
        $req->bindValue(':site_web',$entreprise-> getSiteWeb());
        $req->bindValue(':id_entreprise',$entreprise-> getidEntreprise());
        $req->execute();
    }

    public function supprimerEntreprise($id_entreprise){
        $sql = "DELETE FROM entreprise WHERE id_entreprise = :id_entreprise";
        $req = $this->connexionBdd->prepare($sql);
        $req->bindValue(':id_entreprise', $id_entreprise);
        $req->execute();
    }
}