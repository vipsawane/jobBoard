<?php

class SecteurActivite {
    private $idSecteur;
    private $nomSecteur;

    public function __construct($idSecteur, $nomSecteur) {
        $this->idSecteur = $idSecteur;
        $this->nomSecteur = $nomSecteur;
    }

    public function getIdSecteur() { return $this->idSecteur; }
    public function getNomSecteur() { return $this->nomSecteur; }
}
