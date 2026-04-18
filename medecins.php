<?php
// connexion à la base
try {
    $conn = new PDO(
        "mysql:host=localhost;dbname=care4u;charset=utf8mb4",
        "root", ""
    );
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données.");
}

// récupérer la spécialité depuis l'URL
$specialite = $_GET['specialite'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Médecins - <?php echo htmlspecialchars($specialite); ?></title>
<link rel="stylesheet" href="stylen.css">
<style>
    /* Styles supplémentaires pour le chargement dynamique */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    .loading-spinner {
        background: white;
        padding: 20px;
        border-radius: 10px;
        text-align: center;
    }
    .spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #7c3aed;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
        margin: 0 auto 10px;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .toast-notification {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #10b981;
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        display: none;
        z-index: 10000;
        animation: slideIn 0.3s ease;
    }
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    .refresh-btn {
        background: #7c3aed;
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
        margin-left: 10px;
        font-size: 14px;
    }
    .refresh-btn:hover {
        background: #6d28d9;
    }
    .header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
</style>
</head>
<body>

<header class="navbar" id="navbar">
    <div class="nav-container">
        <div class="logo-icon">
            <img src="img1.png" alt="" width="150px" height="100px">
        </div>
        <nav class="nav-links">
            <a href="nouvel.html">Accueil</a>
            <a href="loginm.php">Espace Médecin</a>
            <a href="login_admin.html" class="espmed">Espace Admin</a>
        </nav>
    </div>
</header>

<div class="retour">
    <a href="nouvel.html" class="btn-back">Retour aux spécialités</a>
</div>



<div class="doctor-cards-container" id="doctorCardsContainer">
    <div class="loading-message">Chargement des médecins...</div>
</div>

<footer class="footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <p>Votre santé, notre priorité. Découvrez nos spécialistes et prenez rendez-vous facilement pour un suivi médical de qualité.</p>
            <div class="footer-contacts">
                <div>&#128222; +216 71 123 456</div>
                <div>&#9993; contact@Care4U.tn</div>
                <div>&#128205; Centre Médical, Tunis, Tunisie</div>
            </div>
        </div>
        <div class="footer-col">
            <h4>Liens Rapides</h4><br><br>
            <ul>
                <li><a href="nouvel.html">Accueil</a></li>
                <li><a href="loginm.php">Espace Médecin</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-row">
            <p>© Care4U, Tous droits réservés.</p>
            <button onclick="window.scrollTo({top:0, behavior:'smooth'})" class="to-top"></button>
        </div>
    </div>
</footer>

<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner">
        <div class="spinner"></div>
        <p>Mise à jour...</p>
    </div>
</div>

<div class="toast-notification" id="toastNotification">
    <span id="toastMessage"></span>
</div>

<script>
    const specialite = <?php echo json_encode($specialite); ?>;
    const API_URL = "adminPHP.php";
    
    // Écouter les messages depuis l'admin (si la page est ouverte dans un autre onglet)
    window.addEventListener('storage', function(e) {
        if (e.key === 'medecin_added' || e.key === 'medecin_updated' || e.key === 'medecin_deleted') {
            console.log('Changement détecté, rafraîchissement...');
            rafraichirMedecins();
        }
    });
    
    // Fonction pour charger les médecins dynamiquement
    function chargerMedecins() {
        const container = document.getElementById("doctorCardsContainer");
        container.innerHTML = '<div class="loading-message">Chargement des médecins...</div>';
        
        fetch(`${API_URL}?specialite=${encodeURIComponent(specialite)}`)
            .then(response => response.json())
            .then(medecins => {
                afficherCartes(medecins);
            })
            .catch(error => {
                console.error('Erreur:', error);
                container.innerHTML = '<p class="error-message">Erreur lors du chargement des médecins. Veuillez réessayer.</p>';
            });
    }
    
    // Fonction pour afficher les cartes des médecins
    function afficherCartes(medecins) {
        const container = document.getElementById("doctorCardsContainer");
        
        if (!medecins || medecins.length === 0) {
            container.innerHTML = '<p class="empty-message">Aucun médecin trouvé pour cette spécialité pour le moment.</p>';
            return;
        }
        
        let cartesHTML = '';
        medecins.forEach(med => {
            const nomComplet = med.nom_complet || `${med.prenom} ${med.nom}`;
            const initiale = med.prenom ? med.prenom.charAt(0).toUpperCase() : (med.nom ? med.nom.charAt(0).toUpperCase() : '?');
            
            cartesHTML += `
                <div class="doctor-card" data-id="${med.id}">
                    <div class="doctor-header">
                        <div class="doctor-avatar">${initiale}</div>
                        <div class="doctor-info">
                            <h3>Dr. ${escapeHtml(nomComplet)}</h3>
                            <span class="spec-badge">${escapeHtml(med.specialite)}</span>
                        </div>
                    </div>
                    <p class="doctor-desc">
                        Médecin expérimenté en ${escapeHtml(med.specialite)}.
                    </p>
                    <div class="info-box">
                        <div class="info-item">
                            <div class="icon">📞</div>
                            <span>${escapeHtml(med.telephone || 'Non renseigné')}</span>
                        </div>
                        <div class="info-item">
                            <div class="icon">📍</div>
                            <span>${escapeHtml(med.adresse || 'care4u')}</span>
                        </div>
                    </div>
                    <a href="fiche.php?medecin_id=${med.id}">
                        <button class="btn-booking">Prendre RDV</button>
                    </a>
                </div>
            `;
        });
        
        container.innerHTML = cartesHTML;
    }
    
    // Fonction pour rafraîchir les médecins (utilisée par le bouton)
    function rafraichirMedecins() {
        showLoading();
        fetch(`${API_URL}?specialite=${encodeURIComponent(specialite)}`)
            .then(response => response.json())
            .then(medecins => {
                afficherCartes(medecins);
                showToast("Liste des médecins mise à jour !");
                hideLoading();
            })
            .catch(error => {
                console.error('Erreur:', error);
                showToast("Erreur lors de la mise à jour", "error");
                hideLoading();
            });
    }
    
    // Vérifier périodiquement les changements (polling toutes les 10 secondes)
    let dernierCompteur = 0;
    function verifierChangements() {
        fetch(`${API_URL}?specialite=${encodeURIComponent(specialite)}`)
            .then(response => response.json())
            .then(medecins => {
                const nouveauCompteur = medecins.length;
                if (dernierCompteur !== 0 && nouveauCompteur !== dernierCompteur) {
                    // Il y a eu un changement
                    afficherCartes(medecins);
                    const message = nouveauCompteur > dernierCompteur ? 
                        "Nouveau médecin ajouté !" : 
                        "Un médecin a été supprimé.";
                    showToast(message);
                }
                dernierCompteur = nouveauCompteur;
            })
            .catch(error => console.error('Erreur polling:', error));
    }
    
    // Utilitaires
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }
    
    function showLoading() {
        document.getElementById("loadingOverlay").style.display = "flex";
    }
    
    function hideLoading() {
        document.getElementById("loadingOverlay").style.display = "none";
    }
    
    function showToast(message, type = "success") {
        const toast = document.getElementById("toastNotification");
        const toastMessage = document.getElementById("toastMessage");
        toastMessage.textContent = message;
        toast.style.backgroundColor = type === "success" ? "#10b981" : "#ef4444";
        toast.style.display = "block";
        setTimeout(() => {
            toast.style.display = "none";
        }, 3000);
    }
    
    // Initialisation
    chargerMedecins();
    
    // Démarrer le polling toutes les 10 secondes
    setInterval(verifierChangements, 10000);
</script>

</body>
</html>