<?php
require_once 'app/models/User.php';

class Organisation extends User {
    private $secteur_id;
    private $description;
    private $raisonsociale;

    public function __construct($id, $nom, $email, $mot_de_passe, $date_creation, $secteur_id, $description) {
        parent::__construct($id, $nom, $email, $mot_de_passe, "organisation", $date_creation);
        $this->secteur_id = $secteur_id;
        $this->description = $description;
    }

    public function getSecteurId() { return $this->secteur_id; }
    public function getDescription() { return $this->description; }

    public function publierAnnonce(Annonce $annonce) {
    }
}
