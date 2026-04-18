<?php
session_start();
if (!isset($_SESSION['medecin_id'])) {
    header('Location: loginm.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> 
  <title>Espace Médecin</title>

  <!-- FONT AWESOME (ICONS) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- TON CSS -->
  <link rel="stylesheet" href="espace_med.css" />
</head>

<body>
  <!-- ===== CONTENU PRINCIPAL ===== -->
  <div class="main-content">

    <header class="topbar">

      <!-- LEFT -->
      <div class="nav-left">
        <div class="logo"><img src="img1.png" alt="" width="130px" height="80px"></div>
        <div class="doctor-name">Dr. <?php echo htmlspecialchars($_SESSION['medecin_prenom'] . ' ' . $_SESSION['medecin_nom']); ?></div>
        <nav class="nav-links">
          <a href="#dashboard">
            <i class="fa-solid fa-chart-line"></i> Tableau de bord
          </a>
          <a href="#patients">
            <i class="fa-solid fa-user-injured"></i> Patients
          </a>
        </nav>
      </div>

      <!-- RIGHT -->
      <div class="nav-right">
        <div class="search-box">
          <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="6.5" cy="6.5" r="4"/>
            <path d="M11 11l3 3"/>
          </svg>
          <input type="text" placeholder="Rechercher un patient…" />
        </div>

        <button class="btn-logout" onclick="window.location.href='nouvel.html'"> Déconnexion</button>
      </div>

    </header>

    <!-- PAGE CONTENT -->
    <main class="page-content">

      <!-- STATISTIQUES -->
      <div class="stats-grid" id="dashboard">

        <div class="stat-card">
          <div class="stat-label">Total patients</div>
          <div class="stat-value">248</div>
          <div class="stat-trend up">+12 ce mois</div>
        </div>

        <div class="stat-card">
          <div class="stat-label">RDV aujourd'hui</div>
          <div class="stat-value">9</div>
          <div class="stat-trend up">3 restants</div>
        </div>

        <div class="stat-card">
          <div class="stat-label">Nouveaux patients</div>
          <div class="stat-value">34</div>
          <div class="stat-trend up">+8% ce mois</div>
        </div>
      </div>

      <!-- GRAPHIQUE CONSULTATIONS staistique-->
      <div class="chart-card">
        <h3>Consultations par mois</h3>

        <div class="bar-row">
          <div class="bar-label">Janvier</div>
          <div class="bar-bg"><div class="bar-fill" style="width:65%"></div></div>
          <div class="bar-val">52</div>
        </div>

        <div class="bar-row">
          <div class="bar-label">Février</div>
          <div class="bar-bg"><div class="bar-fill" style="width:50%"></div></div>
          <div class="bar-val">40</div>
        </div>

        <div class="bar-row">
          <div class="bar-label">Mars</div>
          <div class="bar-bg"><div class="bar-fill" style="width:80%"></div></div>
          <div class="bar-val">64</div>
        </div>

        <div class="bar-row">
          <div class="bar-label">Avril</div>
          <div class="bar-bg"><div class="bar-fill light" style="width:55%"></div></div>
          <div class="bar-val">44</div>
        </div>

      </div>

      <!-- LISTE PATIENTS -->
      <div class="section-header" id="patients">
        <h3>Liste des patients</h3>
        <div class="actions-group">
          <button class="btn btn-primary" onclick="window.location.href='patients_med.php'"> <i class="fa-solid fa-plus"></i> 
            Ajouter un patient
          </button>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Patient</th>
              <th>Âge</th>
              <th>Dernier RDV</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="patient-table"></tbody>
        </table>
      </div>

    </main>
  </div>
</div>


<!-- ===== MODAL : AJOUTER PATIENT ===== -->
<div id="modal-add" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.45);z-index:999;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:20px;padding:32px;width:420px;box-shadow:0 20px 60px rgba(0,0,0,0.15)">
    <h3 style="font-size:17px;font-weight:700;color:#0f172a;margin-bottom:20px">Ajouter un patient</h3>

    <label style="font-size:12px;color:#64748b;font-weight:600;display:block;margin-bottom:5px">Nom complet</label>
    <input id="new-name" type="text" placeholder="Ex: Sana Ayachi" style="width:100%;padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;margin-bottom:14px;outline:none;color:#0f172a">

    <label style="font-size:12px;color:#64748b;font-weight:600;display:block;margin-bottom:5px">Âge</label>
    <input id="new-age" type="number" placeholder="Ex: 34" style="width:100%;padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;margin-bottom:14px;outline:none;color:#0f172a">

    <label style="font-size:12px;color:#64748b;font-weight:600;display:block;margin-bottom:5px">Statut</label>
    <select id="new-status" style="width:100%;padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;margin-bottom:20px;outline:none;color:#0f172a;background:#fff">
      <option value="Actif">Actif</option>
      <option value="En attente">En attente</option>
      <option value="Inactif">Inactif</option>
    </select>

    <div style="display:flex;gap:10px">
      <button onclick="addPatient()" style="flex:1;padding:11px;background:#0d7a6b;color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer">Ajouter</button>
      <button onclick="document.getElementById('modal-add').style.display='none'" style="flex:1;padding:11px;background:#f1f5f9;color:#64748b;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer">Annuler</button>
    </div>
  </div>
</div>

<script>
  let patients = [];

  // ========== FONCTIONS UTILITAIRES ==========
  function badgeClass(s) {
    if (s === "Actif")      return "badge-green";
    if (s === "En attente") return "badge-amber";
    return "badge-red";
  }

  function formatDate(dateStr) {
    if (!dateStr) return "Non planifié";
    let d = new Date(dateStr);
    return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
  }

  function getInitials(prenom, nom) {
    if (prenom && nom) return (prenom[0] + nom[0]).toUpperCase();
    if (prenom) return prenom[0].toUpperCase();
    if (nom) return nom[0].toUpperCase();
    return "P";
  }

  // ========== CHARGER LES PATIENTS ==========
  async function loadPatients() {
    try {
      let response = await fetch('get_patients.php');
      let data = await response.json();
      
      if (data.success) {
        patients = data.patients;
        renderTable();
        updateStats();
      } else {
        console.error("Erreur:", data.error);
      }
    } catch(e) {
      console.error('Erreur chargement:', e);
    }
  }

  // ========== STATISTIQUES ==========
  function updateStats() {
    let total = patients.length;
    document.querySelector('.stat-card:first-child .stat-value').innerText = total;
    
    let today = new Date().toISOString().split('T')[0];
    let todayRdvs = patients.filter(p => p.rdv_date === today).length;
    document.querySelector('.stat-card:nth-child(2) .stat-value').innerText = todayRdvs;
    
    let thirtyDaysAgo = new Date();
    thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
    let newPatients = patients.filter(p => {
      if (!p.created_at) return false;
      return new Date(p.created_at) > thirtyDaysAgo;
    }).length;
    document.querySelector('.stat-card:nth-child(3) .stat-value').innerText = newPatients;
  }

  // ========== AFFICHAGE TABLEAU ==========
  function renderTable() {
    let tb = document.getElementById("patient-table");
    if (!tb) return;
    
    tb.innerHTML = patients.map(function(p) {
      let fullName = (p.prenom || '') + ' ' + (p.nom || '');
      let initials = getInitials(p.prenom, p.nom);
      let rdvDisplay = formatDate(p.rdv_date);
      if (p.rdv_heure) rdvDisplay += ' à ' + p.rdv_heure;
      
      return '<tr>' +
        '<td><div class="patient-cell"><div class="p-avatar">' + initials + '</div>' + fullName + '</div></td>' +
        '<td>' + (p.age || '?') + ' ans</td>' +
        '<td>' + rdvDisplay + '</td>' +
        '<td><span class="badge ' + badgeClass(p.status || 'Actif') + '">' + (p.status || 'Actif') + '</span></td>' +
        '<td><div class="row-actions">' +
          '<button class="mini-btn edit" title="Modifier" onclick="editPatient(' + p.id + ')">' +
            '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M11 2l3 3-8 8H3v-3L11 2z"/></svg>' +
          '</button>' +
          '<button class="mini-btn msg" title="Message" onclick="sendMessage(' + p.id + ', \'' + fullName.replace(/'/g, "\\'") + '\')">' +
            '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 3h12a1 1 0 011 1v7a1 1 0 01-1 1H5l-3 2V4a1 1 0 011-1z"/></svg>' +
          '</button>' +
          '<button class="mini-btn del" title="Supprimer" onclick="deletePatient(' + p.id + ')">' +
            '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 4h10M6 4V2h4v2M5 4l.5 9h5L11 4"/></svg>' +
          '</button>' +
        '</div></td>' +
      '</tr>';
    }).join("");
  }

  // ========== AJOUTER PATIENT ==========
  function addPatient() {
    let name = document.getElementById("new-name").value.trim();
    let age = parseInt(document.getElementById("new-age").value);
    
    if (!name || !age) { 
      alert("Veuillez remplir tous les champs."); 
      return; 
    }
    
    window.location.href = 'patients_med.php';
  }

  // ========== SUPPRIMER PATIENT ==========
  async function deletePatient(id) {
    if (!confirm("Supprimer ce patient ?")) return;
    
    try {
      let response = await fetch('delete_patient.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
      });
      let data = await response.json();
      
      if (data.success) {
        loadPatients();
      } else {
        alert('Erreur: ' + (data.error || 'Suppression impossible'));
      }
    } catch(e) {
      alert('Erreur lors de la suppression');
    }
  }

  // ========== MODIFIER PATIENT ==========
  function editPatient(id) {
    window.location.href = 'edit_patient.php?id=' + id;
  }

  // ========== ENVOYER MESSAGE ==========
  function sendMessage(id, name) {
    alert('📧 Message envoyé à ' + name);
  }

  // ========== INITIALISATION ==========
  loadPatients();
</script>

</body>
</html>