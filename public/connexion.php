<?php


ini_set('display_errors', 5);
error_reporting(E_ALL);

$bdd = null;
require_once('../bdd/bdd.php');

$nom=null;
$prenom=null;
$email=null;
if(isset($_POST['email'])){
    $email=$_POST['email'];
}
$erreur=null;
$inscription=null;
if(isset($_GET['erreur'])){
    if ($_GET['erreur']=='unknown'){
        $erreur="Identifiants inexistants";
    }
    if ($_GET['erreur']=='incorrect'){
        $erreur="Identifiants incorrects";
    }
    if ($_GET['erreur']=='attente'){
        $erreur="Votre profil est en cours de validation";
    }

}

if(isset($_GET['page'])){
    $page=$_GET['page'];

}
$inscription="Pas de compte ? Inscrivez-vous";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width,initial-scale=1" name="viewport"/>
    <title>
        Campus - Connexion
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>

</head>
<body class="body_connexion">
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
                    <a class="nav-link active" href="connexion.php">Connexion</a>
                </div>
            <?php } ?>
        </div>
    </div>
</nav>
<main class="container mt-5">
    <div class="auth-wrapper">
        <div class="auth">
            <div class="p-4 p-lg-4">
                <div class="auth-form">
                    <h4 class="fw-bold text-center">Connexion</h4>
                    <p class="muted small-t text-center">Renseigne tes informations.</p>

                    <form method="POST" action="connexion2.php" autocomplete="off">
                        <div class="mb-3">
                        <label for="email">Adresse e-mail :</label>
                        <input class="form-control form-control-sm" type="email" id="email" name="email" value="<?=$email?>" autocomplete="off" required>
                        </div>

                        <div class="mb-3">
                        <label for="mdp">Mot de Passe :</label>
                        <input class="form-control form-control-sm" type="password" id="mdp" name="mdp" autocomplete="new-password" required>
                        </div>

                        <div class="mb-3">
                        <?php if (isset($page)) {?>
                            <input class="form-control form-control-sm" type="hidden" value="<?=$page?>" name="page">
                        <?php } ?>
                        <h6 class="text-danger"><?=$erreur?></h6>
                        </div>

                        <button class="btn btn-primary w-100"  type="submit">Connectez-vous !</button>
                        <p class="small-t text-center mt-2 mb-0"><a href="mdp_oublie.php">Mot de passe oublié ?</a></p>
                    </form>

                    <p class="small-t text-center mt-3 mb-0">
                        Pas encore de compte ?
                    <div class="small-t text-center mt-3 mb-0">
                        <a style="text-align: center !important;" href="inscription.php"><?=$inscription?></a>
                    </div>
                    </p>
                </div>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>
</body>
</html>