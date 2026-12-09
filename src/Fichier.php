<?php
declare(strict_types=1);

namespace CamiDev\Ephemeride;

use RuntimeException;

/**
 * Stockage JSON avec écriture sous verrou et remplacement atomique.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
final class Fichier
{
    public function __construct(private readonly string $chemin)
    {
    }

    public function lire(): array
    {
        if (!is_file($this->chemin)) {
            return [];
        }
        $contenu = file_get_contents($this->chemin);
        if ($contenu === false) {
            throw new RuntimeException('Lecture impossible : ' . $this->chemin);
        }
        $data = json_decode($contenu, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Format JSON incorrect : ' . $this->chemin);
        }
        return $data;
    }

    public function modifier(callable $transformation): void
    {
        $verrou = fopen($this->chemin . '.lock', 'c');
        if ($verrou === false || !flock($verrou, LOCK_EX)) {
            throw new RuntimeException('Verrouillage impossible : ' . $this->chemin);
        }
        try {
            $data = $transformation($this->lire());
            if (!is_array($data)) {
                throw new RuntimeException('Les données doivent former un tableau.');
            }
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
            $tmp = tempnam(dirname($this->chemin), '.camidev-ephem-');
            if ($tmp === false) {
                throw new RuntimeException('Création du fichier temporaire impossible.');
            }
            try {
                if (file_put_contents($tmp, $json) !== strlen($json) || !rename($tmp, $this->chemin)) {
                    throw new RuntimeException('Enregistrement impossible : ' . $this->chemin);
                }
            } finally {
                if (is_file($tmp)) {
                    unlink($tmp);
                }
            }
        } finally {
            flock($verrou, LOCK_UN);
            fclose($verrou);
        }
    }
}
