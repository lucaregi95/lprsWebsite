<?php
require_once '../bdd/bdd.php';
session_start();

if (!isset($_SESSION['nom']) || !isset($_SESSION['prenom']) || !isset($_SESSION['statut_validation']) || $_SESSION['statut_validation'] !== 'admin') {
    header("location:connexion.php");
    exit();
}

$bdd = new Bdd();
$connexionBdd = $bdd->getConnexionBdd();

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
    <title>Administration - Utilisateurs signalés</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">

    <a href="admin_signalement.php" class="btn btn-outline-primary mb-3">&larr; Retour aux signalements</a>

    <div class="card shadow-sm">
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
                            <td><span class="badge bg-danger"><?= (int)$p['total'] ?></span></td>
                            <td class="text-muted small"><?= htmlspecialchars($p['dernier']) ?></td>
                            <td class="text-end">
                                <a href="admin_signalement.php?recherche=<?= urlencode($p['nom']) ?>"
                                   class="btn btn-outline-primary btn-sm">Voir les signalements</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>