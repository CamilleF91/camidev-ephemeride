<?php
declare(strict_types=1);

/**
 * Charge les classes du plugin et retourne une instance prête à afficher.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
require_once __DIR__ . '/src/Version.php';
require_once __DIR__ . '/src/Fichier.php';
require_once __DIR__ . '/src/Ephemeride.php';
require_once __DIR__ . '/src/Liturgie.php';
require_once __DIR__ . '/src/Plugin.php';

return new \CamiDev\Ephemeride\Plugin();
