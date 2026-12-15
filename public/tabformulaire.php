<?php
session_start();
require_once '../bdd/bdd.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("location:connexion.php");
    exit();
}

// Accès réservé aux administrateurs et gestionnaires
$estAdmin   = ($_SESSION['statut_validation'] ?? '') === 'admin';
$estGestion = ($_SESSION['role'] ?? '') === 'gestionnaire';
if (!$estAdmin && !$estGestion) {
    header("location:accueil.php");
    exit();
}


$colId          = 'id_formulaire';
$colUtilisateur = 'ref_utilisateur';
$colSujet       = 'sujet';
$colMessage     = 'message';
$colDate        = 'date';


$bdd = new Bdd();
$connexionBdd = $bdd->getConnexionBdd();


if (isset($_POST['supprimer'])) {
    $query = $connexionBdd->prepare("DELETE FROM formulaire_contact WHERE $colId = :id");
    $query->execute(['id' => (int) $_POST['id']]);
    header("Location: tabFormulaire.php?supprime=1");
    exit();
}


$query = $connexionBdd->query(
    "SELECT f.$colId AS id, f.$colSujet AS sujet, f.$colMessage AS message, f.$colDate AS date_envoi,
            u.nom, u.prenom
     FROM formulaire_contact f
     LEFT JOIN utilisateur u ON u.id_utilisateur = f.$colUtilisateur
     ORDER BY f.$colDate DESC"
);
$messages = $query->fetchAll(PDO::FETCH_ASSOC);


$navConnecte      = true;
$navRole          = $_SESSION['role'] ?? '';
$navEstAdmin      = $estAdmin;
$navEstGestion    = $estGestion;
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
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Messages de contact</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>
</head>
<body class="bg-light">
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
                <li class="nav-item"><a class="nav-link" href="accueil.php">Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="evenement.php">Évènements</a></li>
                <li class="nav-item"><a class="nav-link" href="offre.php">Offres</a></li>
                <li class="nav-item"><a class="nav-link" href="forum.php">Forum</a></li>

                <?php if ($navVoitEtudiants) { ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Annuaires</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="annuaireAlumni.php">Alumnis</a></li>
                            <li><a class="dropdown-item" href="annuaireEtudiants.php">Étudiants</a></li>
                        </ul>
                    </li>
                <?php } else { ?>
                    <li class="nav-item"><a class="nav-link" href="annuaireAlumni.php">Annuaire</a></li>
                <?php } ?>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle active" href="#" data-bs-toggle="dropdown">Administration</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="admin.php">Validation des comptes</a></li>
                        <li><a class="dropdown-item" href="gestionnaire.php">Gestionnaires</a></li>
                        <li><a class="dropdown-item" href="formation/tabFormation.php">Formations</a></li>
                        <li><a class="dropdown-item active" href="tabFormulaire.php">Messages de contact</a></li>
                        <?php if ($navEstAdmin) { ?>
                            <li><a class="dropdown-item" href="admin_signalement.php">Signalements</a></li>
                        <?php } ?>
                    </ul>
                </li>
            </ul>

            <div class="dropdown">
                <a class="text-decoration-none text-dark d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                    <span class="avatar"><?= htmlspecialchars(($_SESSION['prenom'] ?? '') . mb_substr($_SESSION['nom'] ?? '', 0, 1)) ?></span>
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
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="deconnexion.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4">
    <h1 class="h4 mb-3">Messages de contact <span class="badge text-bg-secondary"><?= count($messages) ?></span></h1>

    <?php if (isset($_GET['supprime'])): ?>
        <div class="alert alert-success">Message supprimé.</div>
    <?php endif; ?>

    <?php if (empty($messages)): ?>
        <div class="alert alert-info">Aucun message pour le moment.</div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Expéditeur</th>
                        <th>Sujet</th>
                        <th>Message</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td class="text-nowrap small">
                                <?= htmlspecialchars(date('d/m/Y H:i', strtotime($m['date_envoi']))) ?>
                            </td>
                            <td>
                                <?php if ($m['nom'] !== null): ?>
                                    <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?>
                                <?php else: ?>
                                    <span class="text-muted">Utilisateur supprimé</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold"><?= htmlspecialchars($m['sujet']) ?></td>
                            <td style="max-width: 400px;">
                                <?= nl2br(htmlspecialchars($m['message'])) ?>
                            </td>
                            <td class="text-end">
                                <form method="post" onsubmit="return confirm('Supprimer ce message ?');">
                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <button type="submit" name="supprimer" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>