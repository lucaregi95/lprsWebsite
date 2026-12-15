<?php
if (!defined('DOSSIER_CV')) {
    define('DOSSIER_CV', __DIR__ . '/img/cv/');
}
/**
 * Enregistre le CV envoyé et retourne son nom de fichier.
 * Retourne null si aucun fichier n'a été envoyé.
 * Lance une RuntimeException avec un code d'erreur si le fichier est refusé.
 */
function uploadCv(string $champ, string $dossier): ?string
{
    if (!isset($_FILES[$champ]) || $_FILES[$champ]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // le CV est facultatif
    }

    $f = $_FILES[$champ];

    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('cv_trop_gros');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('cv_erreur');
    }
    if ($f['size'] > 5 * 1024 * 1024) { // 5 Mo
        throw new RuntimeException('cv_trop_gros');
    }

    // On vérifie le vrai type du fichier, pas juste l'extension envoyée par le client
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if ($finfo->file($f['tmp_name']) !== 'application/pdf') {
        throw new RuntimeException('cv_format');
    }

    if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
        throw new RuntimeException('cv_erreur');
    }

    // Nom aléatoire : on n'utilise jamais le nom d'origine (collisions, caractères spéciaux, sécurité)
    $nom = bin2hex(random_bytes(16)) . '.pdf';

    if (!move_uploaded_file($f['tmp_name'], rtrim($dossier, '/\\') . DIRECTORY_SEPARATOR . $nom)) {
        throw new RuntimeException('cv_erreur');
    }

    return $nom;
}
