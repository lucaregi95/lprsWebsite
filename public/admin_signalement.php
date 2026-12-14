<?php
require_once '../bdd/bdd.php';
session_start();

if (!isset($_SESSION['nom']) || !isset($_SESSION['prenom']) || !isset($_SESSION['statut_validation']) || $_SESSION['statut_validation'] !== 'admin') {
    header("location:connexion.php");
    exit();
}

$bdd = new Bdd();
$connexionBdd = $bdd->getConnexionBdd();

if (isset($_POST['supprimer']) && isset($_POST['id_signalement'])) {
    $req = $connexionBdd->prepare("DELETE FROM signalement WHERE id_signalement = :id");
    $req->execute(['id' => $_POST['id_signalement']]);
    header("location:admin_signalement.php?supprime=1");
    exit();
}

$recherche = $_GET['recherche'] ?? '';

$sql = "SELECT s.id_signalement, s.titre, s.contenu, s.date AS date_signalement,
               a.nom AS nom_auteur, c.nom AS nom_signale, s.lien,
               COALESCE(r.contenu, p.contenu) AS message_signale
        FROM signalement s
        INNER JOIN utilisateur a ON s.ref_signalant = a.id_utilisateur
        INNER JOIN utilisateur c ON s.ref_signale = c.id_utilisateur
        LEFT JOIN post p ON s.lien = CONCAT('sujet.php?id=', p.id_post)
        LEFT JOIN reponse r ON s.lien = CONCAT('sujet.php?id=', r.ref_post, '#reponse-', r.id_reponse)
        WHERE 1=1";
$params = [];

if ($recherche !== '') {
    $sql .= " AND (s.titre LIKE :r1 OR c.nom LIKE :r2)";
    $params['r1'] = '%' . $recherche . '%';
    $params['r2'] = '%' . $recherche . '%';
}

$sql .= " ORDER BY s.date DESC";

$req = $connexionBdd->prepare($sql);
$req->execute($params);
$signalements = $req->fetchAll(PDO::FETCH_ASSOC);

$personnesSignalement = $connexionBdd->query(
        "SELECT u.nom, COUNT(*) AS total
     FROM signalement s
     INNER JOIN utilisateur u ON s.ref_signale = u.id_utilisateur
     GROUP BY u.id_utilisateur, u.nom
     ORDER BY total DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$personnesSignalement = $connexionBdd->query(
        "SELECT u.nom, COUNT(*) AS total, MAX(s.date) AS dernier
     FROM signalement s
     INNER JOIN utilisateur u ON s.ref_signale = u.id_utilisateur
     GROUP BY u.id_utilisateur, u.nom
     ORDER BY total DESC"
)->fetchAll(PDO::FETCH_ASSOC);


?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration - Signalements</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="style/style.css" rel="stylesheet"/>
</head>
<body class="bg-light">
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
                            <a class="nav-link dropdown-toggle active" href="#" data-bs-toggle="dropdown">Administration</a>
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
<div class="container py-4">

    <a href="admin.php" class="btn btn-outline-primary mb-3">&larr; Retour à l'administration</a>

    <?php if (isset($_GET['supprime'])): ?>
        <div class="alert alert-success">Signalement supprimé.</div>
    <?php endif; ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header">Utilisateurs signalés</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Utilisateur</th>
                    <th>Nb de signalements</th>
                    <th>Dernier signalement</th>
                    <th class="text-end">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($personnesSignalement)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">Aucun utilisateur signalé</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($personnesSignalement as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['nom']) ?></td>
                            <td><span class="badge bg-danger"><?= $p['total'] ?></span></td>
                            <td class="text-muted small"><?= htmlspecialchars($p['dernier']) ?></td>
                            <td class="text-end">
                                <a href="admin_signalement.php?recherche=<?= ($p['nom']) ?>"
                                   class="btn btn-outline-primary btn-sm">Voir les signalements</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            <a href="admin_signalement.php">Voir tous les signalements</a>
        </div>
    </div>

    <div class="card border-danger shadow-sm">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <h1 class="h5 mb-0">Signalements</h1>
            <span class="badge bg-light text-danger"><?= count($signalements) ?></span>
        </div>

        <div class="card-body border-bottom">
            <form method="get" class="d-flex gap-2">
                <input type="text" name="recherche" class="form-control" placeholder="Rechercher un titre ou un utilisateur"
                       value="<?= htmlspecialchars($recherche) ?>">
                <button type="submit" class="btn btn-danger">Rechercher</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Message signalé</th>
                    <th>Utilisateur signalé</th>
                    <th>Signalé par</th>
                    <th>Titre</th>
                    <th>Motif</th>
                    <th>Date</th>
                    <th>Id</th>
                    <th class="text-end">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($signalements)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Aucun signalement</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($signalements as $signalement): ?>
                        <tr>
                            <td>
                                <?php if ($signalement['message_signale'] !== null): ?>
                                    <?= (htmlspecialchars($signalement['message_signale'])) ?>
                                    <br><a href="<?= htmlspecialchars($signalement['lien']) ?>" class="btn btn-outline-primary btn-sm mt-1">Voir le message</a>
                                <?php else: ?>
                                    <span class="text-muted">Message non disponible</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-danger"><?= htmlspecialchars($signalement['nom_signale']) ?></span></td>
                            <td><?= htmlspecialchars($signalement['nom_auteur']) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($signalement['titre']) ?></td>
                            <td><?= (htmlspecialchars($signalement['contenu'])) ?></td>
                            <td class="text-muted small"><?= htmlspecialchars($signalement['date_signalement']) ?></td>
                            <td><?= $signalement['id_signalement'] ?></td>
                            <td class="text-end">
                                <form method="post" onsubmit="return confirm('Supprimer ce signalement ?')">
                                    <input type="hidden" name="id_signalement" value="<?= $signalement['id_signalement'] ?>">
                                    <button type="submit" name="supprimer" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>