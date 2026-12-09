<?php
declare(strict_types=1);

/**
 * Aperçu public du widget CamiDev Éphéméride.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
/** @var \CamiDev\Ephemeride\Plugin $plugin */
$plugin = require dirname(__DIR__) . '/bootstrap.php';
?><!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CamiDev Éphéméride — aperçu</title>
    <link rel="stylesheet" href="camidev-ephemeride.css">
</head>
<body style="margin:2rem auto;max-width:50rem;padding:0 1rem">
    <header>
        <?= $plugin->afficherPour('header') ?>
    </header>
</body>
</html>
