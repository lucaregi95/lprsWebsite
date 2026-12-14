<?php
session_start();
require_once '../bdd/bdd.php';

if (!isset($_SESSION['nom']) || !isset($_SESSION['prenom'])) {
    header("location:connexion.php?page=f");
    exit();
}

$bdd = new Bdd();
$connexionBdd = $bdd->getConnexionBdd();

$id_post = (int)($_GET['id'] ?? 0);
$ref_utilisateur = $_SESSION['id_utilisateur'];

$stmt = $connexionBdd->prepare("SELECT v.*, p.* FROM post AS p INNER JOIN v_utilisateurwithrole AS v ON p.ref_utilisateur = v.id_utilisateur WHERE p.id_post = :id");
$stmt->execute(["id" => $id_post]);
$sujet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sujet) {
    header("location:forum.php");
    exit();
}

// Signalement
if (isset($_POST['ref_signale'], $_POST['titre'], $_POST['contenu'])) {
    $lien = "sujet.php?id=" . $id_post;
    if (isset($_POST['ref_reponse'])) {
        $lien .= "#reponse-" . (int)$_POST['ref_reponse'];
    }

    // Déjà signalé ?
    $check = $connexionBdd->prepare("SELECT COUNT(*) FROM signalement WHERE ref_signalant = :u AND lien = :lien");
    $check->execute(['u' => $ref_utilisateur, 'lien' => $lien]);

    if ($check->fetchColumn() > 0) {
        $resultat = "deja";
    } else {
        $query = $connexionBdd->prepare(
                "INSERT INTO signalement (ref_signalant, ref_signale, titre, contenu, date, lien)
             VALUES (:ref_signalant, :ref_signale, :titre, :contenu, NOW(), :lien)"
        );
        $query->execute([
                'ref_signalant' => $ref_utilisateur,
                'ref_signale'   => $_POST['ref_signale'],
                'titre'         => $_POST['titre'],
                'contenu'       => $_POST['contenu'],
                'lien'          => $lien
        ]);
        $resultat = "ok";
    }

    header("Location: sujet.php?id=" . $id_post . "&signal=" . $resultat);
    exit();
}

// Nouvelle réponse
if (isset($_POST['submit_btn']) && !empty(trim($_POST['contenu'] ?? ''))) {
    $query = $connexionBdd->prepare(
            "INSERT INTO reponse (contenu, datetime_reponse, ref_utilisateur, ref_post)
         VALUES (:contenu, NOW(), :ref_utilisateur, :ref_post)"
    );
    $query->execute([
            'contenu'         => trim($_POST['contenu']),
            'ref_utilisateur' => $ref_utilisateur,
            'ref_post'        => $id_post
    ]);
    header("Location: sujet.php?id=" . $id_post);
    exit();
}

$stmt2 = $connexionBdd->prepare("SELECT r.*, u.nom FROM reponse AS r INNER JOIN utilisateur AS u ON r.ref_utilisateur = u.id_utilisateur WHERE r.ref_post = :id ORDER BY r.datetime_reponse ASC");
$stmt2->execute(["id" => $id_post]);
$reponses = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($sujet['titre']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 800px;">

    <a href="forum.php" class="btn btn-outline-primary mb-3">&larr; Retour au forum</a>
    <?php if (($_GET['signal'] ?? '') === 'ok'): ?>
        <div class="alert alert-success">Votre signalement a bien été envoyé.</div>
    <?php elseif (($_GET['signal'] ?? '') === 'deja'): ?>
        <div class="alert alert-warning">Vous avez déjà signalé ce message.</div>
    <?php endif; ?>

    <!-- Sujet -->
    <div class="card border-primary shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h1 class="h4 mb-0"><?= htmlspecialchars($sujet['titre']) ?></h1>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="text-muted small">
                    Par <strong><?= htmlspecialchars($sujet['nom']) ?></strong>
                    <span class="badge bg-primary"><?= htmlspecialchars($sujet['role']) ?></span>
                </div>
                <button class="btn btn-outline-danger btn-sm" type="button"
                        data-bs-toggle="collapse" data-bs-target="#signalSujet">
                    Signaler
                </button>
            </div>

            <p class="mb-0"><?= nl2br(htmlspecialchars($sujet['contenu'])) ?></p>

            <div class="collapse mt-3" id="signalSujet">
                <form method="post" class="border border-danger rounded p-3 bg-danger-subtle">
                    <input type="hidden" name="ref_signale" value="<?= (int)$sujet['ref_utilisateur'] ?>">
                    <input type="text" name="titre" class="form-control form-control-sm mb-2" placeholder="Titre" required>
                    <textarea name="contenu" rows="2" class="form-control form-control-sm mb-2" placeholder="Contenu" required></textarea>
                    <button type="submit" class="btn btn-danger btn-sm">Envoyer le signalement</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Réponses -->
    <h2 class="h5 mb-3">Réponses <span class="badge bg-secondary"><?= count($reponses) ?></span></h2>
    <?php if (empty($reponses)): ?>
        <div class="alert alert-info">Aucune réponse pour le moment.</div>
    <?php endif; ?>

    <?php foreach ($reponses as $i => $reponse): ?>
        <div class="card shadow-sm mb-3" id="reponse-<?= (int)$reponse['id_reponse'] ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="text-muted small">
                        <strong class="text-primary"><?= htmlspecialchars($reponse['nom']) ?></strong>
                        · <?= htmlspecialchars($reponse['datetime_reponse']) ?>
                    </div>
                    <button class="btn btn-outline-danger btn-sm" type="button"
                            data-bs-toggle="collapse" data-bs-target="#signal<?= $i ?>">
                        Signaler
                    </button>
                </div>
                <p class="mb-0"><?= nl2br(htmlspecialchars($reponse['contenu'])) ?></p>

                <div class="collapse mt-3" id="signal<?= $i ?>">
                    <form method="post" class="border border-danger rounded p-3 bg-danger-subtle">
                        <input type="hidden" name="ref_signale" value="<?= $reponse['ref_utilisateur'] ?>">
                        <input type="hidden" name="ref_reponse" value="<?= $reponse['id_reponse'] ?>">
                        <input type="text" name="titre" class="form-control form-control-sm mb-2" placeholder="Titre" required>
                        <textarea name="contenu" rows="2" class="form-control form-control-sm mb-2" placeholder="Contenu" required></textarea>
                        <button type="submit" class="btn btn-danger btn-sm">Envoyer le signalement</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Formulaire de réponse -->
    <div class="card border-success shadow-sm">
        <div class="card-header bg-success text-white">Répondre</div>
        <div class="card-body">
            <form method="post">
                <textarea name="contenu" rows="4" class="form-control mb-2" placeholder="Votre réponse..." required></textarea>
                <button type="submit" name="submit_btn" class="btn btn-success">Envoyer</button>
            </form>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>