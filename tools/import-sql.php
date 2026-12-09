<?php
declare(strict_types=1);

/**
 * Importe une fois un export phpMyAdmin de la table ephemeride
 * dans le calendrier JSON vide, sans écraser les données existantes.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
if (PHP_SAPI !== 'cli' || !isset($argv[1])) {
    fwrite(STDERR, "Usage : php tools/import-sql.php chemin/vers/ephemeride.sql\n");
    exit(1);
}
require dirname(__DIR__) . '/bootstrap.php';

use CamiDev\Ephemeride\Ephemeride;

$fichier = $argv[1];
$texte = file_get_contents($fichier);
if ($texte === false || !str_contains($texte, 'INSERT INTO `ephemeride`')) {
    fwrite(STDERR, "Export ephemeride absent ou illisible.\n");
    exit(1);
}
if (Ephemeride::tous() !== []) {
    fwrite(STDERR, "Données déjà présentes : import refusé pour ne rien écraser.\n");
    exit(1);
}

$sqlTexte = "'((?:\\\\.|[^'\\\\])*)'";
$pattern = '/^\((\d+),\s*(\d+),\s*(\d+),\s*' . $sqlTexte . ',\s*(NULL|' . $sqlTexte . '),\s*([01]),\s*([01]),\s*([01]),\s*(NULL|' . $sqlTexte . '),\s*([01]),.*\)[,;]\s*$/mu';
preg_match_all($pattern, $texte, $matches, PREG_SET_ORDER);
preg_match_all('/^\(\d+,\s*\d+,\s*\d+,/m', $texte, $candidats);
if (count($matches) === 0 || count($matches) !== count($candidats[0])) {
    fwrite(STDERR, "Import incomplet : " . count($matches) . '/' . count($candidats[0]) . " lignes déchiffrées.\n");
    foreach (preg_split('/\R/u', $texte) as $numero => $ligne) {
        if (preg_match('/^\(\d+,\s*\d+,\s*\d+,/', $ligne) && !preg_match($pattern, $ligne)) {
            fwrite(STDERR, "Ligne " . ($numero + 1) . " non reconnue : " . substr($ligne, 0, 90) . "\n");
        }
    }
    exit(1);
}
$parMois = [];
foreach ($matches as $m) {
    $mois = (int)$m[2];
    $jour = (int)$m[3];
    if (!checkdate($mois, $jour, 2024) || isset($parMois[$mois][$jour])) {
        fwrite(STDERR, "Date invalide ou en double : $mois/$jour\n");
        exit(1);
    }
    $parMois[$mois][$jour] = [
        'saint' => stripcslashes($m[4]),
        'commentaire' => $m[5] === 'NULL' ? '' : stripcslashes($m[6]),
        'est_fete' => (int)$m[7],
        'est_sainte' => (int)$m[8],
        'solennite' => (int)$m[9],
        'couleur' => $m[10] === 'NULL' ? null : stripcslashes($m[11]),
        'est_martyr' => (int)$m[12],
    ];
}
foreach ($parMois as $mois => $jours) {
    Ephemeride::updateMois((int)$mois, $jours);
}
echo count($matches) . " jours importés dans data/jours.json.\n";
