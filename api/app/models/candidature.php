<?php

class Candidature {
    private $idCandidature;
    private $id;
    private $annonce_id;
    private $date_candidature;
    private $statut; // "envoyée", "acceptée", "refusée"

    public function __construct($idCandidature, $utilisateur_id, $annonce_id, $date_candidature, $statut = "envoyée") {
        $this->idCandidature = $idCandidature;
        $this->utilisateur_id = $utilisateur_id;
        $this->annonce_id = $annonce_id;
        $this->date_candidature = $date_candidature;
        $this->statut = $statut;
    }

    public function getIdCandidature() { return $this->idCandidature; }
    public function getUtilisateurId() { return $this->utilisateur_id; }
    public function getAnnonceId() { return $this->annonce_id; }
    public function getDateCandidature() { return $this->date_candidature; }
    public function getStatut() { return $this->statut; }
}
