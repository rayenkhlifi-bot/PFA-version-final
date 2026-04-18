<?php
session_start();
try {

    $conn = new PDO('mysql:host=localhost;dbname=care4u;charset=utf8', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur de connexion : ' . $e->getMessage());
}

$current_step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// Fonction pour vérifier si l'heure est déjà passée
function verifierHeurePassee($date, $heure) {
    $datetime_rdv = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $heure);
    $maintenant = new DateTime();
    
    if ($datetime_rdv < $maintenant) {
        return true;
    }
    return false;
}

function verifierCreneauReserve($conn, $date, $heure) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM rendez_vous WHERE date_rdv = ? AND heure_rdv = ?");
    $stmt->execute([$date, $heure]);
    return $stmt->fetchColumn() > 0;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    if (isset($_POST['save_fiche'])) {
        $_SESSION['patient_data'] = [
            'nom' => trim($_POST['nom']),
            'prenom' => trim($_POST['prenom']),
            'email' => trim($_POST['email']),
            'telephone' => trim($_POST['telephone']),
            'age' => (int)$_POST['age'],
            'genre' => $_POST['genre'],
            'descriptionmal' => trim($_POST['probleme'])
        ];
        
        header('Location: fiche.php?step=2');
        exit();
    }
    
    if (isset($_POST['save_rdv'])) {
        $date_rdv = $_POST['date'];
        $heure_rdv = $_POST['heure'];
        
        if (verifierHeurePassee($date_rdv, $heure_rdv)) {
            $_SESSION['erreur_message'] = "❌ Impossible de réserver un rendez-vous à une heure déjà passée ! (Le " . date('d/m/Y', strtotime($date_rdv)) . " à " . $heure_rdv . ")";
            header('Location: fiche.php?step=2');
            exit();
        }
        
        if (verifierCreneauReserve($conn, $date_rdv, $heure_rdv)) {
            $_SESSION['erreur_message'] = "❌ Désolé, le créneau du " . date('d/m/Y', strtotime($date_rdv)) . " à " . $heure_rdv . " est déjà réservé. Veuillez choisir une autre heure.";
            header('Location: fiche.php?step=2');
            exit();
        }
        
        $_SESSION['rdv_data'] = [
            'date' => $date_rdv,
            'heure' => $heure_rdv
        ];
        
        header('Location: fiche.php?step=3');
        exit();
    }
    
    if (isset($_POST['confirm'])) {
        try {

            if (!isset($_SESSION['patient_data']) || !isset($_SESSION['rdv_data'])) {
                throw new Exception("Données manquantes. Veuillez recommencer.");
            }
            
            $patient = $_SESSION['patient_data'];
            $rdv = $_SESSION['rdv_data'];
            
            // Vérifier à nouveau avant insertion finale
            if (verifierHeurePassee($rdv['date'], $rdv['heure'])) {
                $_SESSION['erreur_message'] = "❌ Désolé, l'heure que vous avez choisie est maintenant passée. Veuillez sélectionner une nouvelle heure.";
                unset($_SESSION['rdv_data']);
                header('Location: fiche.php?step=2');
                exit();
            }
            
            if (verifierCreneauReserve($conn, $rdv['date'], $rdv['heure'])) {
                $_SESSION['erreur_message'] = "❌ Désolé, le créneau que vous avez choisi a été réservé par quelqu'un d'autre. Veuillez choisir une autre heure.";
                unset($_SESSION['rdv_data']);
                header('Location: fiche.php?step=2');
                exit();
            }
            
            // Commencer une transaction
            $conn->beginTransaction();
            
            // 1. Insérer dans la table patients (corrigé)
            $sql_patient = "INSERT INTO patients (nom, prenom, email, telephone, age, genre, descriptionmal, date_creation, statut, date_rdv, heure_rdv)
                            VALUES (:nom, :prenom, :email, :telephone, :age, :genre, :descriptionmal, NOW(), 'en attente', :date_rdv, :heure_rdv)";
            
            $stmt_patient = $conn->prepare($sql_patient);
            $stmt_patient->execute([
                ':nom' => $patient['nom'],
                ':prenom' => $patient['prenom'],
                ':email' => $patient['email'],
                ':telephone' => $patient['telephone'],
                ':age' => $patient['age'],
                ':genre' => $patient['genre'],
                ':descriptionmal' => $patient['descriptionmal'],
                ':date_rdv' => $rdv['date'],
                ':heure_rdv' => $rdv['heure']
            ]);
            
            // Récupérer l'ID du patient inséré
            $id_patients = $conn->lastInsertId();
            
            // 2. Insérer dans la table rendez_vous
            $sql_rdv = "INSERT INTO rendez_vous (id_patients, date_rdv, heure_rdv, statut, date_creation)
                        VALUES (:id_patients, :date_rdv, :heure_rdv, 'confirmé', NOW())";
            
            $stmt_rdv = $conn->prepare($sql_rdv);
            $stmt_rdv->execute([
                ':id_patients' => $id_patients,
                ':date_rdv' => $rdv['date'],
                ':heure_rdv' => $rdv['heure']
            ]);
            
            // Valider la transaction
            $conn->commit();
            
            $_SESSION['rdv_id'] = $id_patients;
            
            header('Location: fiche.php?step=4');
            exit();
            
        } catch (Exception $e) {
            // Annuler la transaction en cas d'erreur
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error_message = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rendez-vous Care4U</title>

<link rel="stylesheet" href="fiche.css">
<link rel="stylesheet" href="stylen.css">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>
<header class="navbar" id="navbar">
    <div class="nav-container">
        <div class="logo-icon"> <img src="img1.png" alt="" width="150px" height="100px"></div>

        <nav class="nav-links">
            <a href="nouvel.html">Accueil</a>
            <a href="loginm.php">Espace Médecin</a>
            <a href="espace admin.html" class="espmed">Espace Admin</a>
        </nav>
    </div>
</header>


<div class="steps-container">
    <div class="step-item <?php echo $current_step >= 1 ? 'completed' : ''; ?> <?php echo $current_step == 1 ? 'current' : ''; ?>">
        <div class="step-circle">1</div>
        <span class="step-label">Fiche Patient</span>
    </div>
    
    <div class="step-arrow <?php echo $current_step >= 2 ? 'active' : ''; ?>">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
        </svg>
    </div>
    
    <div class="step-item <?php echo $current_step >= 2 ? 'completed' : ''; ?> <?php echo $current_step == 2 ? 'current' : ''; ?>">
        <div class="step-circle">2</div>
        <span class="step-label">Date/Heure</span>
    </div>
    
    <div class="step-arrow <?php echo $current_step >= 3 ? 'active' : ''; ?>">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
        </svg>
    </div>
    
    <div class="step-item <?php echo $current_step >= 3 ? 'completed' : ''; ?> <?php echo $current_step == 3 ? 'current' : ''; ?>">
        <div class="step-circle">3</div>
        <span class="step-label">Confirmation</span>
    </div>
    
    <div class="step-arrow <?php echo $current_step >= 4 ? 'active' : ''; ?>">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
        </svg>
    </div>
    
    <div class="step-item <?php echo $current_step >= 4 ? 'completed' : ''; ?> <?php echo $current_step == 4 ? 'current' : ''; ?>">
        <div class="step-circle">4</div>
        <span class="step-label">Succès</span>
    </div>
</div>

<div class="patient-fiche">
    <?php if (isset($error_message)): ?>
        <div class="carte" style="border: 2px solid #ef4444;">
            <p style="color: #ef4444;"><?php echo htmlspecialchars($error_message); ?></p>
            <a href="fiche.php?step=1" class="btn-submit" style="display: inline-block; text-decoration: none;">Recommencer</a>
        </div>
    <?php elseif ($current_step == 1): ?>

    <form class="carte" method="post">
        <h2>Fiche Patient</h2>
        <p>Merci de remplir vos informations et votre problème de santé</p>

        <div class="box">
            <i class="fa fa-user"></i>
            <input type="text" name="nom" placeholder="Votre nom" required value="<?php echo isset($_SESSION['patient_data']['nom']) ? htmlspecialchars($_SESSION['patient_data']['nom']) : ''; ?>">
        </div>

        <div class="box">
            <i class="fa fa-user"></i>
            <input type="text" name="prenom" placeholder="Votre prénom" required value="<?php echo isset($_SESSION['patient_data']['prenom']) ? htmlspecialchars($_SESSION['patient_data']['prenom']) : ''; ?>">
        </div>

        <div class="box">
            <i class="fa fa-envelope"></i>
            <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_SESSION['patient_data']['email']) ? htmlspecialchars($_SESSION['patient_data']['email']) : ''; ?>">
        </div>

        <div class="box">
            <i class="fa fa-phone"></i>
            <input type="tel" name="telephone" placeholder="Téléphone" required value="<?php echo isset($_SESSION['patient_data']['telephone']) ? htmlspecialchars($_SESSION['patient_data']['telephone']) : ''; ?>">
        </div>

        <div class="box">
            <i class="fa fa-calendar"></i>
            <input type="number" name="age" placeholder="Âge" required value="<?php echo isset($_SESSION['patient_data']['age']) ? htmlspecialchars($_SESSION['patient_data']['age']) : ''; ?>">
        </div>

        <div class="box">
            <i class="fa fa-venus-mars"></i>
            <select name="genre" required>
                <option value="">Genre</option>
                <option value="homme" <?php echo (isset($_SESSION['patient_data']['genre']) && $_SESSION['patient_data']['genre'] == 'homme') ? 'selected' : ''; ?>>Homme</option>
                <option value="femme" <?php echo (isset($_SESSION['patient_data']['genre']) && $_SESSION['patient_data']['genre'] == 'femme') ? 'selected' : ''; ?>>Femme</option>
            </select>
        </div>

        <div class="box">
            <i class="fa fa-notes-medical"></i>
            <textarea name="probleme" placeholder="Décrivez votre problème..." required><?php echo isset($_SESSION['patient_data']['descriptionmal']) ? htmlspecialchars($_SESSION['patient_data']['descriptionmal']) : ''; ?></textarea>
        </div>
        
        <button class="btn-submit" type="submit" name="save_fiche">Suivant</button>
    </form>

    <?php elseif ($current_step == 2): ?>

    <form class="carte" method="post">
        <h2>Choisissez votre rendez-vous</h2>
        <p>Sélectionnez la date et l'heure qui vous conviennent</p>

        <?php if (isset($_SESSION['erreur_message'])): ?>
            <div style="background: #fee2e2; border: 2px solid #ef4444; border-radius: 12px; padding: 15px; margin-bottom: 20px;">
                <p style="color: #991b1b; margin: 0; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 20px;">⚠️</span> 
                    <?php 
                        echo htmlspecialchars($_SESSION['erreur_message']);
                        unset($_SESSION['erreur_message']);
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="box">
            <i class="fa fa-calendar-alt"></i>
            <input type="date" name="date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_SESSION['rdv_data']['date']) ? $_SESSION['rdv_data']['date'] : ''; ?>">
        </div>

        <div class="box">
            <i class="fa fa-clock"></i>
            <select name="heure" required>
                <option value="">Sélectionnez une heure</option>
                <?php
                $heures = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];
                $aujourdhui = date('Y-m-d');
                $heure_actuelle = date('H:i');
                
                foreach ($heures as $heure) {
                    $selected = (isset($_SESSION['rdv_data']['heure']) && $_SESSION['rdv_data']['heure'] == $heure) ? 'selected' : '';
                    $disabled = '';
                    $style = '';
                    
                    $date_selected = isset($_POST['date']) ? $_POST['date'] : (isset($_SESSION['rdv_data']['date']) ? $_SESSION['rdv_data']['date'] : '');
                    if ($date_selected == $aujourdhui && $heure < $heure_actuelle) {
                        $disabled = 'disabled';
                        $style = 'style="color:#ccc; background:#f5f5f5;"';
                    }
                    
                    echo "<option value=\"$heure\" $selected $disabled $style>$heure</option>";
                }
                ?>
            </select>
        </div>
        
        <button class="btn-submit" type="submit" name="save_rdv">Suivant</button>
    </form>
    
    <?php elseif ($current_step == 3): ?>

    <div class="carte">
        <h2>Confirmation du rendez-vous</h2>
        <p>Vérifiez vos informations avant de confirmer</p>
        
        <div style="text-align: left; background: #f8f9fc; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
            <h3 style="color: #0d9488; margin-bottom: 15px;">📋 Informations patient</h3>
            <p><strong>Nom :</strong> <?php echo htmlspecialchars($_SESSION['patient_data']['nom'] ?? ''); ?></p>
            <p><strong>Prénom :</strong> <?php echo htmlspecialchars($_SESSION['patient_data']['prenom'] ?? ''); ?></p>
            <p><strong>Email :</strong> <?php echo htmlspecialchars($_SESSION['patient_data']['email'] ?? ''); ?></p>
            <p><strong>Téléphone :</strong> <?php echo htmlspecialchars($_SESSION['patient_data']['telephone'] ?? ''); ?></p>
            <p><strong>Âge :</strong> <?php echo htmlspecialchars($_SESSION['patient_data']['age'] ?? ''); ?> ans</p>
            <p><strong>Genre :</strong> <?php echo htmlspecialchars($_SESSION['patient_data']['genre'] ?? ''); ?></p>
            
            <h3 style="color: #0d9488; margin: 15px 0 10px;">📅 Rendez-vous</h3>
            <p><strong>Date :</strong> <?php echo date('d/m/Y', strtotime($_SESSION['rdv_data']['date'] ?? '')); ?></p>
            <p><strong>Heure :</strong> <?php echo htmlspecialchars($_SESSION['rdv_data']['heure'] ?? ''); ?></p>
            
            <h3 style="color: #0d9488; margin: 15px 0 10px;">🩺 Problème décrit</h3>
            <p><?php echo nl2br(htmlspecialchars($_SESSION['patient_data']['descriptionmal'] ?? '')); ?></p>
        </div>
        
        <form method="post">
            <button class="btn-submit" type="submit" name="confirm" style="background: #10b981;">✓ Confirmer le rendez-vous</button>
        </form>
        
        <div style="margin-top: 15px;">
            <a href="fiche.php?step=2" style="color: #0d9488; text-decoration: none; font-size: 14px;">Modifier la date/heure</a>
            <a href="fiche.php?step=1" style="color: #0d9488; text-decoration: none; font-size: 14px;">Modifier mes informations</a>
        </div>
    </div>
    <style>
        div[style*="margin-top: 15px"]{
            display:flex;
            justify-content:center;
            align-items:center;
            gap:15px;
            margin-top:25px;
        }

        div[style*="margin-top: 15px"] a{
            color:#0d9488 !important;
            text-decoration:none !important;
            font-size:14px !important;
            padding:8px 18px;
            border:1px solid #0d9488;
            border-radius:25px;
            transition:0.3s;
        }

        div[style*="margin-top: 15px"] a:hover{
            background: #10b981;
            color:white !important;
        }
    </style>

    <?php elseif ($current_step == 4): ?>

    <div class="carte">
        <div style="font-size: 70px; color: #10b981; margin-bottom: 20px;">✓</div>
        <h2>Rendez-vous confirmé !</h2>
        <p>Votre rendez-vous a été enregistré avec succès</p>
        
        <div style="background: #f0fdf4; padding: 20px; border-radius: 12px; margin: 20px 0; border: 1px solid #d1fae5;">
            <h3 style="color: #065f46; margin-bottom: 15px;">Récapitulatif de votre rendez-vous</h3>
            <p style="margin: 8px 0;"><strong>👤 Patient :</strong> <?php echo htmlspecialchars($_SESSION['patient_data']['prenom'] ?? '') . ' ' . htmlspecialchars($_SESSION['patient_data']['nom'] ?? ''); ?></p>
            <p style="margin: 8px 0;"><strong>📅 Date :</strong> <?php echo date('d/m/Y', strtotime($_SESSION['rdv_data']['date'] ?? '')); ?></p>
            <p style="margin: 8px 0;"><strong>⏰ Heure :</strong> <?php echo htmlspecialchars($_SESSION['rdv_data']['heure'] ?? ''); ?></p>
            <p style="margin: 8px 0;"><strong>🆔 N° dossier :</strong> #<?php echo $_SESSION['rdv_id'] ?? '0000'; ?></p>
        </div>
        
        <p style="color: #64748b; font-size: 14px;">Un email de confirmation vous a été envoyé à l'adresse :<br>
        <strong><?php echo htmlspecialchars($_SESSION['patient_data']['email'] ?? ''); ?></strong></p>
        
        <a href="nouvel.html" class="btn-submit" style="display: inline-block; text-decoration: none; margin-top: 15px;">
            Retour à l'accueil
        </a>
    </div>
    <?php 
    // Nettoyer les données de session après affichage
    unset($_SESSION['patient_data']);
    unset($_SESSION['rdv_data']);
    unset($_SESSION['rdv_id']);
    ?>
    <?php endif; ?>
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

</body>
</html>