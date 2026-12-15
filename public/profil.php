<?php
session_start();
ini_set('display_errors', 5);
error_reporting(E_ALL);
require_once "../bdd/bdd.php";
require_once "../src/model/Utilisateur.php";
require_once "../src/model/Etudiant.php";
require_once "../src/model/Alumni.php";
require_once "../src/model/Professeur.php";
require_once "../src/model/Gestionnaire.php";
require_once "../src/repository/UtilisateurRepository.php";
require_once "../src/repository/ProfesseurRepository.php";
require_once "../src/repository/EtudiantRepository.php";
require_once "../src/repository/AlumniRepository.php";
require_once "../src/repository/GestionnaireRepository.php";
require_once "../src/repository/PromotionRepository.php";
require_once "../src/repository/PartenaireRepository.php";
require_once "../src/model/Promotion.php";
require_once "../src/repository/FormationRepository.php";
require_once "../src/model/Formation.php";
require_once "../src/model/Partenaire.php";


if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: connexion.php");
    exit;
}

$id_utilisateur = $_SESSION['id_utilisateur'];
$utilisateur = (new UtilisateurRepository())->getUtilisateur($id_utilisateur);
$infos = null;
$nomFormation = '';
$nomPromotion = '';
$promotionActuelle = null;

switch ($_SESSION['role']) {
    case 'etudiant':
        $infos = (new EtudiantRepository())->getEtudiant($id_utilisateur);
        $formationActuelle = $infos->getRefFormation();
        $promotionActuelle = $infos->getRefPromotion();
        if ($formationActuelle !== null) {
            $nomFormation = (new FormationRepository())->getFormation($formationActuelle)->getNomFormation();
        }
        if ($promotionActuelle !== null) {
            $nomPromotion = (new PromotionRepository())->getPromotion($promotionActuelle)->getAnnee();
        }
        break;
    case 'alumni':
        $infos = (new AlumniRepository())->getAlumni($id_utilisateur);
        break;
    case 'professeur' :
        $infos = (new ProfesseurRepository())->getProfesseur($id_utilisateur);
        break;
    case 'partenaire':
        $infos = (new PartenaireRepository())->getPartenaire($id_utilisateur);
        break;
    case 'gestionnaire':
        $infos = (new GestionnaireRepository())->getGestionnaire($id_utilisateur);

}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width,initial-scale=1" name="viewport"/>
    <title>
        LPRS - Profil
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>

</head>
<body>
<?php
// ===== Navbar (identique sur toutes les pages, seul le lien actif change) =====
$navConnecte      = isset($_SESSION['id_utilisateur']);
$navRole          = $_SESSION['role'] ?? '';
$navEstAdmin      = ($_SESSION['statut_validation'] ?? '') === 'admin';
$navEstGestion    = $navRole === 'gestionnaire';
$navEstProf       = $navRole === 'professeur';
$navPeutAdmin     = $navEstAdmin || $navEstGestion;
$navVoitEtudiants = $navEstProf || $navPeutAdmin;
$navLibelleRole = [
    'etudiant'     => 'Étudiant',
    'alumni'       => 'Alumni',
    'partenaire'   => 'Entreprise',
    'professeur'   => 'Professeur',
    'gestionnaire' => 'Gestionnaire',
][$navRole] ?? '';
if ($navEstAdmin) { $navLibelleRole = 'Administrateur'; }
?>
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="brand" href="accueil.php">
            <img class="logo" src="img/logo.png" alt="LPRS">
        </a>
        <button class="navbar-toggler" type="button" data-bs-target="#navLprs" data-bs-toggle="collapse" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navLprs">
            <ul class="navbar-nav ms-4 me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="accueil.php">Accueil</a>
                </li>

                <?php if ($navConnecte) { ?>
                    <li class="nav-item">
                        <a class="nav-link" href="evenement.php">Évènements</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="offre.php">Offres</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="forum.php">Forum</a>
                    </li>

                    <?php if ($navVoitEtudiants) { ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Annuaires</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="annuaireAlumni.php">Alumnis</a></li>
                                <li><a class="dropdown-item" href="annuaireEtudiants.php">Étudiants</a></li>
                            </ul>
                        </li>
                    <?php } else { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="annuaireAlumni.php">Annuaire</a>
                        </li>
                    <?php } ?>

                    <?php if ($navPeutAdmin) { ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Administration</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="admin.php">Validation des comptes</a></li>
                                <li><a class="dropdown-item" href="gestionnaire.php">Gestionnaires</a></li>
                                <li><a class="dropdown-item" href="formation/tabFormation.php">Formations</a></li>
                                <?php if ($navEstAdmin) { ?>
                                    <li><a class="dropdown-item" href="admin_signalement.php">Signalements</a></li>
                                <?php } ?>
                            </ul>
                        </li>
                    <?php } ?>
                <?php } ?>
            </ul>

            <?php if ($navConnecte) { ?>
                <div class="dropdown">
                    <a class="text-decoration-none text-dark d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                        <span class="avatar"><?= htmlspecialchars(mb_substr($_SESSION['prenom'] ?? '', 0, 1) . mb_substr($_SESSION['nom'] ?? '', 0, 1)) ?></span>
                        <span class="small">
                            <?= htmlspecialchars(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?>
                            <?php if ($navLibelleRole !== '') { ?>
                                <span class="badge text-bg-light border ms-1"><?= $navLibelleRole ?></span>
                            <?php } ?>
                            <i class="bi bi-chevron-down"></i>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li><a class="dropdown-item" href="mespost.php"><i class="bi bi-chat-square-text me-2"></i>Mes posts</a></li>
                        <?php if (!$navPeutAdmin) { ?>
                            <li><a class="dropdown-item" href="contact.php"><i class="bi bi-envelope me-2"></i>Contacter un gestionnaire</a></li>
                        <?php } ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="deconnexion.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                    </ul>
                </div>
            <?php } else { ?>
                <div class="d-flex gap-2">
                    <a class="nav-link" href="inscription.php">Inscription</a>
                    <a class="nav-link" href="connexion.php">Connexion</a>
                </div>
            <?php } ?>
        </div>
    </div>
</nav>
<header class="hero">
    <div class="container">
        <div class="eyebrow">LPRS · Accueil</div>
        <?php if(isset($_SESSION["id_utilisateur"])){?>
            <h1>Bonjour <?=$_SESSION["prenom"]?>, bienvenue sur ton espace LPRS.</h1>
        <?php }else{ ?>
            <h1>Créer votre compte ou connectez vous pour accéder a votre espace LPRS</h1>
        <?php }?>

        <p>Consulter votre profil et modifier des informations.</p>
    </div>
</header>
<main>

    <div class="profil-layout">



        <div class="profil-main">



            <div class="profil-box">
                <form method="POST" action="../src/traitement/modifierProfil.php" enctype="multipart/form-data">
                    <div class="col-lg-9">
                        <div class="box_profil mb-4">
                            <h6>
                                Informations personnelles
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small-t">
                                        Prénom
                                    </label>
                                    <input class="form-control form-control-sm" type="text" name='prenom' value="<?= htmlspecialchars($infos->getPrenom(), ENT_QUOTES); ?>"/>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small-t">
                                        Nom
                                    </label>
                                    <input class="form-control form-control-sm" type="text"  name='nom' value="<?= htmlspecialchars($infos->getNom(), ENT_QUOTES); ?>"/>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small-t">
                                        Adresse e-mail
                                    </label>
                                    <input class="form-control form-control-sm" type="email" name="email" readonly value="<?= htmlspecialchars($infos->getEmail(), ENT_QUOTES); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small-t">
                                        role
                                    </label>
                                    <input class="form-control form-control-sm" type="text" name="role" value="<?= $_SESSION['role'] ?>"   readonly />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small-t">
                                        Date d'inscription
                                    </label>
                                    <input class="form-control form-control-sm" type="text" name="date_inscription" value="<?= $infos->getDateInscription()  ?>"   readonly />
                                </div>
                            </div>
                            <?php if($_SESSION["role"] != 'gestionnaire'){ ?>
                                <h6 class="mt-4">
                                    Mon profil specialisé (<?=$_SESSION["role"]?>)
                                </h6>
                            <?php }

                            switch($_SESSION["role"]) {
                            case "alumni":
                                require_once "../src/model/Promotion.php";
                                require_once "../src/repository/PromotionRepository.php";
                                require_once "../src/model/Entreprise.php";
                                require_once "../src/repository/EntrepriseRepository.php";
                                $prom=new PromotionRepository();
                                $promotion=$prom->getPromotion($infos->getRefPromotion());
                                if ($infos->getRefEntreprise() != null){
                                    $etpRep=new EntrepriseRepository();
                                    $entreprise=$etpRep->getEntreprise($infos->getRefEntreprise());
                                }else{
                                    $entreprise=null;
                                }


                                ?>
                                <div class="col-12">
                                    <label class="form-label small-t">
                                        CV
                                    </label>

                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small-t" for="classe">Promotion</label>
                                    <input class="form-control form-control-sm" type="text" id="ref_promotion" value="<?= $promotion->getAnnee() ?>" readonly/>

                                </div>
                                <?php if(isset($entreprise)){?>
                                <div class="col-md-6">
                                    <label class="form-label small-t" for="classe">Entreprise</label>
                                    <input class="form-control form-control-sm" type="text" id="ref_entreprise" value="<?= $entreprise->getNomEntreprise() ?>" readonly/>

                                </div>
                            <?php }else{?>
                                <div class="col-md-6">
                                    <label class="form-label small-t" for="classe">Entreprise</label>
                                    <input class="form-control form-control-sm" type="text" id="ref_entreprise" value="Pas d'entreprise" readonly/>

                                </div>
                            <?php }
                                break;
                            case "professeur":
                            require_once "../src/model/ProfesseurFormation.php";
                            require_once "../src/repository/ProfesseurFormationRepository.php";
                            require_once "../src/model/Formation.php";
                            require_once "../src/repository/FormationRepository.php";
                            $repProfForm=new ProfesseurFormationRepository();
                            $repFormation=new FormationRepository();
                            $pf=$repProfForm->getFormationsByProfesseur($_POST["id"]);
                            if($pf!=null){
                                $idFormations=array();
                                foreach($pf as $pf2) {
                                    $idFormations[]=$pf2->getRefFormation();
                                }
                                ?>
                                <div class="col-md-6">
                                    <label class="form-label small-t" for="classe">Formation(s)</label>
                                    <?php foreach ($idFormations as $idFormation) {?>
                                        <input class="form-control form-control-sm" type="text" id="formation" value="<?= $repFormation->getFormation($idFormation)->getNomFormation() ?>" readonly/>
                                    <?php }?>
                                </div>
                            <?php }else{ ?>
                                <div class="col-md-6">
                                    <label class="form-label small-t" for="formation">Formation(s)</label>
                                    <input class="form-control form-control-sm" type="text" id="formation"
                                           readonly placeholder="Pas de formation"/>
                                </div><?php } ?>
                            <div class="col-md-6">
                                <label class="form-label small-t" for="specialite">Spécialité</label>
                                <input class="form-control form-control-sm" type="text" id="specialite"
                                       value="<?= htmlspecialchars((string) $infos->getSpecialite(), ENT_QUOTES) ?>" placeholder="Pas de spécialité"/>
                            </div>


                        </div>
                        <?php break; ?>

                        <?php case "etudiant":
                            require_once "../src/model/Formation.php";
                            require_once "../src/repository/FormationRepository.php";
                            require_once "../src/model/Promotion.php";
                            require_once "../src/repository/PromotionRepository.php";
                            $repForm=new FormationRepository();
                            $repProm=new PromotionRepository();
                            $promotion=$repProm->getPromotion($infos->getRefPromotion());
                            $formation=$repForm->getFormation($infos->getRefFormation());
                            ?>
                            <div class="col-12">
                                <?php if (!empty($infos->getCv())) { ?>
                                    <p class="small-t mb-1">
                                        CV actuel :
                                        <a href="img/cv/<?= htmlspecialchars($infos->getCv()) ?>" target="_blank">Voir le CV</a>
                                    </p>
                                <?php }else{?>
                                    <p class="small-t mb-1">
                                        Pas de CV renseigné
                                    </p>

                                <?php }?>
                                <div class="col-12">
                                <label class="form-label small-t">
                                    CV
                                </label>
                                <input class="form-control form-control-sm" type="file" name="cv" id="cv_etudiant" accept=".pdf,application/pdf"/>

                            </div>
                            </div>
                        <div class ="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small-t" for="ref_promotion">Promotion</label>
                                <input class="form-control form-control-sm" type="text" id="ref_promotion" value="<?= $promotion->getAnnee() ?>" readonly/>

                            </div>
                            <div class="col-md-6">
                                <label class="form-label small-t" for="ref_formation">Formation</label>
                                <input class="form-control form-control-sm" type="text" id="ref_formation" value="<?= $formation->getNomFormation() ?>" readonly/>

                            </div>
                    </div>

                            <?php break; case "partenaire":
                            require_once "../src/model/Entreprise.php";
                            require_once "../src/repository/EntrepriseRepository.php";
                            if ($infos->getRefEntreprise() != null){
                                $etpRep=new EntrepriseRepository();
                                $entreprise=$etpRep->getEntreprise($infos->getRefEntreprise());
                            }else{
                                $entreprise=null;
                            }?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small-t" for="poste_occupe">Poste occupé</label>
                                <input class="form-control form-control-sm" type="text" id="poste_occupe" value="<?= $infos->getPosteOccupe() ?>" readonly/>

                            </div>
                            <?php if(isset($entreprise)){?>
                            <div class="col-md-6">
                                <label class="form-label small-t" for="ref_entreprise">Entreprise</label>
                                <input class="form-control form-control-sm" type="text" id="ref_entreprise" value="<?= $entreprise->getNomEntreprise() ?>" readonly/>

                            </div>
                        <?php }else{?>
                            <div class="col-md-6">
                                <label class="form-label small-t" for="ref_entreprise">Entreprise</label>
                                <input class="form-control form-control-sm" type="text" id="ref_entreprise" value="Pas d'entreprise" readonly/>

                            </div>
                        <?php }?>

                        </div>
                            <div class="col-lg-6">
                                <label class="form-label small-t" for="poste_occupe">Motif d'inscription</label>
                                <textarea class="form-control form-control-sm" id="poste_occupe" readonly><?= $infos->getMotifInscription() ?>"</textarea></div>

                            </div>
                            <?php
                            break;


                        case "gestionnaire":
                            break;?>

                        <?php default:
                            break;?>


                        <?php } ?>
                    </div>

                            <div class="text-end mt-3">
                                <button type="submit" class="btn btn-primary">
                                    Enregistrer les modifications
                                </button>
                            </div>
                        </div>
                        <input type="hidden" name="id_utilisateur" value="<?= $_SESSION['id_utilisateur'] ?>"/>
                        <input type="hidden" name="role" value="<?= $_SESSION['role'] ?>"/>
                </form>
            </div>

        </div>
    </div>
</main>
<footer>
    <div class="container d-flex flex-wrap justify-content-between">
        <b class="text-dark">
            LPRS
        </b>
        <div>
            <a href="#">
                Aide
            </a>
            <a href="#">
                Règles de la communauté
            </a>
            <a href="#">
                Mentions légales
            </a>
            <a href="#">
                Confidentialité
            </a>
        </div>
    </div>
    <div class="container mt-2">
        © 2026 LPRS. Tous droits réservés.
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
