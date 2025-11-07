document.addEventListener("DOMContentLoaded", () => {

  // --- Login ---
  const loginForm = document.getElementById("form-connexion");
  if (loginForm) {
    loginForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const formData = new FormData(loginForm);

      try {
        const res = await fetch("../api/config/connexion.php", {
          method: "POST",
          body: formData,
          credentials: "include"
        });
        const data = await res.json();
        if (data.success) {
          // redirection après login : si une cible a été sauvegardée (afterLogin), l'utiliser
          const next = sessionStorage.getItem('afterLogin');
          if (next) {
            sessionStorage.removeItem('afterLogin');
            window.location.href = next;
          } else {
            window.location.href = data.redirect;
          }
        } else {
          alert(data.message);
        }
      } catch (err) {
        console.error("Erreur fetch login :", err);
        alert("Impossible de contacter le serveur");
      }
    });
  }

  // update navigation links depending on role
  (async function updateNavByRole() {
    try {
      const res = await fetch('../api/config/check_session.php', { credentials: 'include' });
      const js = await res.json();
      // find anchors that point to monespace/candidature (robust across pages)
      // find anchors by href or data-nav; if not present, fallback to anchors whose visible text matches
      const findByText = (text) => {
        const t = (text||'').toLowerCase();
        const all = Array.from(document.querySelectorAll('a'));
        return all.find(a => (a.textContent||'').trim().toLowerCase() === t);
      };
      const monEspace = document.querySelector('a[href$="monespace.html"]') || document.querySelector('a[data-nav="monespace"]') || findByText('mon espace');
      const candidatures = document.querySelector('a[href$="candidature.html"]') || document.querySelector('a[data-nav="candidatures"]') || findByText('candidatures');
      if (!monEspace || !candidatures) return;
      // base path for front_end pages (absolute from web root)
      const base = '/front_end/';

      // remove any previously attached admin-disable handlers
      const removeAdminHandler = (el) => {
        if (!el) return;
        el.classList.remove('no-redirect-for-admin');
        el.onclick = null;
      };

      if (js.logged && js.user && js.user.role) {
        const role = (js.user.role || '').toLowerCase();
        removeAdminHandler(monEspace);
        removeAdminHandler(candidatures);
        if (role === 'organisation') {
          monEspace.href = base + 'compteOrganisation.html';
          candidatures.href = base + 'candidatureOrganisation.html';
        } else if (role === 'admin') {
          // Admin: do not redirect on click
          monEspace.href = '#';
          candidatures.href = '#';
          // visually indicate non-clickable if desired
          monEspace.classList.add('no-redirect-for-admin');
          candidatures.classList.add('no-redirect-for-admin');
          monEspace.onclick = (e) => { e.preventDefault(); };
          candidatures.onclick = (e) => { e.preventDefault(); };
        } else {
          monEspace.href = base + 'compteUtilisateur.html';
          candidatures.href = base + 'candidatureUtilisateur.html';
        }
      } else {
        removeAdminHandler(monEspace);
        removeAdminHandler(candidatures);
        monEspace.href = base + 'connexion.html';
        candidatures.href = base + 'connexion.html';
      }
    } catch (err) {
      console.error('Failed to update nav by role', err);
    }
  })();

  // Intercepteur de clics: redirige dynamiquement selon le role au moment du clic
  document.addEventListener('click', async (e) => {
    const a = e.target.closest('a');
    if (!a) return;

  // Also allow detection by link text (some templates use href="#" for the menu item)
  const txt = (a.textContent||'').trim().toLowerCase();
  const isMonEspace = a.matches('a[href$="monespace.html"]') || a.dataset.nav === 'monespace' || txt === 'mon espace';
  const isCandidatures = a.matches('a[href$="candidature.html"]') || a.dataset.nav === 'candidatures' || txt === 'candidatures';
    if (!isMonEspace && !isCandidatures) return;

    // Intercepter le clic et décider dynamiquement
    e.preventDefault();
    try {
      const res = await fetch('../api/config/check_session.php', { credentials: 'include' });
      const js = await res.json();

      if (js.logged && js.user && js.user.role) {
        const role = (js.user.role || '').toLowerCase();
        const base = '/front_end/';
        if (role === 'admin') {
          // Admin: ne pas rediriger
          return; // nothing to do
        }

        if (isMonEspace) {
          if (role === 'organisation') window.location.href = base + 'compteOrganisation.html';
          else window.location.href = base + 'compteUtilisateur.html';
          return;
        }

        if (isCandidatures) {
          if (role === 'organisation') window.location.href = base + 'candidatureOrganisation.html';
          else window.location.href = base + 'candidatureUtilisateur.html';
          return;
        }
      } else {
        // pas connecté: sauvegarder la cible et rediriger vers connexion
        const target = isMonEspace ? 'compteUtilisateur.html' : 'candidatureUtilisateur.html';
        sessionStorage.setItem('afterLogin', target);
        window.location.href = '/front_end/connexion.html';
      }
    } catch (err) {
      console.error('Erreur lors de la vérification de session au clic :', err);
      alert('Impossible de vérifier la session, réessayez');
    }
  });

  // --- Récupération annonces ---
  const annoncesContainer = document.getElementById("offres-container");
  if (annoncesContainer) {
    fetch("../api/app/controllers/annonceController.php", { credentials: "include" })
      .then(async res => {
        const ct = res.headers.get('content-type') || '';
        // Si ce n'est pas du JSON, lire le texte brut pour aider au debug
        if (!ct.includes('application/json')) {
          const text = await res.text();
          console.error('Non-JSON response for annonces:', text);
          throw new Error('Non-JSON response');
        }
        return res.json();
      })
      .then(data => {
        if (data.success) {
          annoncesContainer.innerHTML = "";
          data.data.forEach(a => {
            const col = document.createElement("div");
            col.classList.add("col-sm-6", "mb-3");
            col.innerHTML = `
              <div class="card">
                <div class="card-body">
                  <h5 class="card-title">${a.titre}</h5>
                  <h6 class="card-text">Entreprise: ${a.entreprise ? a.entreprise : 'Anonyme'}</h6>
                  <p class="card-text description">${a.description ? a.description.substring(0, 120) : ""}...</p>
                  <a href="#" class="btn btn-primary voir-plus">Details</a>
                  <div class="boutons-supp">
                    <button type="button" class="btn btn-danger retour">Retour</button>
                    <button type="button" class="btn ${a.applied ? 'btn-success' : 'btn-info'} postuler" data-annonce-id="${a.annonce_id}" ${a.applied ? 'disabled' : ''}>${a.applied ? 'Candidature envoyée' : 'Postuler'}</button>
                  </div>
                </div>
              </div>
            `;
            annoncesContainer.appendChild(col);
            // show/hide buttons and toggle full description
            const btn = col.querySelector('.voir-plus');
            const descEl = col.querySelector('.description');
            const extra = col.querySelector('.boutons-supp');
            if (btn && descEl) {
              let expanded = false;

              const expand = () => {
                const full = a.description || '';
                descEl.textContent = full;
                btn.textContent = 'Voir moins';
                btn.style.display = 'none';
                if (extra) extra.style.display = 'block';
                expanded = true;
              };

              const collapse = () => {
                const full = a.description || '';
                descEl.textContent = (full ? full.substring(0, 120) : '') + '...';
                btn.textContent = 'Details';
                btn.style.display = ''; // restore
                if (extra) extra.style.display = 'none';
                expanded = false;
              };

              btn.addEventListener('click', (e) => {
                e.preventDefault();
                if (!expanded) expand(); else collapse();
              });

              const retour = col.querySelector('.retour');
              if (retour) {
                retour.addEventListener('click', (e) => {
                  e.preventDefault();
                  if (expanded) collapse();
                });
              }
                // postuler handler
                const postuler = col.querySelector('.postuler');
                if (postuler) {
                  postuler.addEventListener('click', async (e) => {
                    e.preventDefault();
                    if (postuler.disabled) {
                      alert('Vous avez déjà postulé pour cette offre.');
                      return;
                    }
                    const annonceId = postuler.getAttribute('data-annonce-id');
                    try {
                      const res = await fetch('../api/config/check_session.php', { credentials: 'include' });
                      const json = await res.json();
                      if (json.logged) {
                        // ouvrir la page de candidature (transmettre id)
                        window.location.href = `candidatureAnnonce.html?annonce_id=${encodeURIComponent(annonceId)}`;
                      } else {
                        // sauvegarder la cible et rediriger vers connexion
                        sessionStorage.setItem('afterLogin', `candidatureAnnonce.html?annonce_id=${encodeURIComponent(annonceId)}`);
                        window.location.href = 'connexion.html';
                      }
                    } catch (err) {
                      console.error('Erreur check_session :', err);
                      alert('Impossible de vérifier la session');
                    }
                  });
                }
            }
          });
        } else {
          alert(data.message);
        }
      })
      .catch(err => {
        console.error("Erreur fetch annonces :", err);
        alert("Impossible de récupérer les annonces");
      });
  }
});




