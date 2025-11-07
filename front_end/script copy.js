document.addEventListener("DOMContentLoaded", () => {
// Récupérer les éléments
let desc = document.getElementById("description");
let btnVoirPlus = document.getElementById("voir-plus");
let btnRetour = document.getElementById("retour");
let btnPostuler = document.getElementById("postuler");
let divBoutonsSupp = document.getElementById("boutons-supp");

// Texte complet et tronqué
let texteComplet = desc.textContent;
let texteCourt = texteComplet.substring(0, 100) + "..."; // on garde 100 caractères

// Mettre au départ le texte tronqué
desc.textContent = texteCourt;

// Quand on clique sur "Voir plus"
btnVoirPlus.addEventListener("click", () => {
  desc.textContent = texteComplet;       // affiche le texte complet
  btnVoirPlus.style.display = "none";    // cacher le bouton "Voir plus"
  divBoutonsSupp.style.display = "block"; // afficher Retour + Postuler
});

// Quand on clique sur "Retour"
btnRetour.addEventListener("click", () => {
  desc.textContent = texteCourt;          // revenir au texte tronqué
  btnVoirPlus.style.display = "inline-block"; // réafficher "Voir plus"
  divBoutonsSupp.style.display = "none";  // cacher les boutons supplémentaires
});

// Quand on clique sur "Postuler"
btnPostuler.addEventListener("click", () => {
  alert("Merci pour votre candidature !");
});

//   /api/app/models/details.php

 

});


