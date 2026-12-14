<?php
session_start();
ini_set('display_errors', 5);
error_reporting(E_ALL);
require_once "../bdd/bdd.php";
require_once "../src/model/Utilisateur.php";
require_once "../src/model/Etudiant.php";
require_once "../src/model/Alumni.php";
require_once "../src/model/Professeur.php";
require_once "../src/repository/UtilisateurRepository.php";
require_once "../src/repository/ProfesseurRepository.php";
require_once "../src/repository/EtudiantRepository.php";
require_once "../src/repository/AlumniRepository.php";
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
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width,initial-scale=1" name="viewport"/>
    <title>
        Campus - Profil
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
<main>

    <div class="profil-layout">

        <aside class="profil-sidebar">
            <div class="profil-logo"><a class="brand" href="accueil.php">
                    <img class="logo-profil" src="img/logo.png">
                </a>
            </div>
            <a href="accueil.php">
                Accueil
            </a>
            <a href="evenement.php">
                Évènement
            </a>
            <a href="forum.php">
                Forum
            </a>
            <a href="offre.php">
                Offre
            </a>
        </aside>

        <div class="profil-main">

           <div class="profil-top">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-person-circle"></i>
                    <div>
                        <?php
                        if ($_SESSION['role'] == 'partenaire') {
                            echo $infos->getPosteOccupe();
                        }else
                            echo $infos->getPrenom() . ' ' . $infos->getNom() ?>
                    </div>
                </div>
                <a class="nav-link" href="deconnexion.php">
                    Déconnexion
                </a>
            </div>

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
                                    <input class="form-control form-control-sm" type="email" name="email" value="<?= htmlspecialchars($infos->getEmail(), ENT_QUOTES); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small-t">
                                        role
                                    </label>
                                    <input class="form-control form-control-sm" type="role" name="role" value="<?= $_SESSION['role'] ?>"   readonly />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small-t">
                                        Date d'inscription
                                    </label>
                                    <input class="form-control form-control-sm" type="text" name="date_inscription" value="<?= $infos->getDateInscription()  ?>"   readonly />
                                </div>
                            </div>
                            <h6 class="mt-4">
                                Mon parcours (étudiant)
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small-t" for="classe">Formation</label>
                                    <input class="form-control form-control-sm" type="text" id="classe"
                                           value="<?= htmlspecialchars((string) $nomFormation, ENT_QUOTES) ?>" readonly/>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small-t" for="promotion">Promotion</label>
                                    <input class="form-control form-control-sm" type="text" id="promotion"
                                           value="<?= htmlspecialchars((string) $nomPromotion, ENT_QUOTES) ?>" readonly/>
                                </div>

                                <div class="col-md-6">
                                </div>
                                <?php if ($_SESSION['role'] == 'etudiant' || $_SESSION['role'] == 'alumni') { ?>
                                    <div class="col-12">
                                        <label class="form-label small-t" for="cv">CV (PDF)</label>
                                        <?php if (!empty($infos->getCv())) { ?>
                                            <p class="small-t mb-1">
                                                CV actuel :
                                                <a href="img/cv/<?= htmlspecialchars($infos->getCv()) ?>" target="_blank">Voir mon CV</a>
                                            </p>
                                        <?php } ?>
                                        <input class="form-control form-control-sm" type="file" name="cv" id="cv" accept=".pdf,application/pdf"/>
                                        <div class="form-text">Laisse vide pour conserver ton CV actuel.</div>
                                    </div>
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
        © 2026 Campus. Tous droits réservés.
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
