<?php
declare(strict_types=1);

/** @var \EphemeridePlugin\Plugin $plugin */
$plugin = require dirname(__DIR__) . '/bootstrap.php';
?><!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Éphéméride — aperçu</title>
    <link rel="stylesheet" href="ephemeride.css">
</head>
<body style="margin:2rem auto;max-width:50rem;padding:0 1rem">
    <header>
        <?= $plugin->afficherPour('header') ?>
    </header>
</body>
</html>
