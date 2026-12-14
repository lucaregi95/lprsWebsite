<?php
session_start();
require_once '../bdd/bdd.php';

if (!isset($_SESSION['nom']) || !isset($_SESSION['prenom'])) {
    header("location:connexion.php");
    exit();
}

$bdd = new Bdd();
$connexionBdd = $bdd->getConnexionBdd();

if (isset($_POST['envoyer'])) {
    $sujet = trim($_POST['sujet'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($sujet !== '' && $message !== '') {
        $query = $connexionBdd->prepare(
            "INSERT INTO contact (ref_utilisateur, sujet, message, date)
             VALUES (:u, :sujet, :message, NOW())"
        );
        $query->execute([
            'u'       => $_SESSION['id_utilisateur'],
            'sujet'   => $sujet,
            'message' => $message
        ]);
        header("Location: contact.php?envoye=1");
    } else {
        header("Location: contact.php?erreur=1");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 600px;">

    <a href="forum.php" class="btn btn-outline-primary mb-3">&larr; Retour au forum</a>

    <?php if (isset($_GET['envoye'])): ?>
        <div class="alert alert-success">Votre message a bien été envoyé.</div>
    <?php elseif (isset($_GET['erreur'])): ?>
        <div class="alert alert-danger">Veuillez remplir tous les champs.</div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">Nous contacter</div>
        <div class="card-body">
            <form method="post">
                <input type="text" name="sujet" class="form-control mb-2" placeholder="Sujet" required>
                <textarea name="message" rows="5" class="form-control mb-2" placeholder="Votre message..." required></textarea>
                <button type="submit" name="envoyer" class="btn btn-primary">Envoyer</button>
            </form>
        </div>
    </div>

</div>
</body>
</html>