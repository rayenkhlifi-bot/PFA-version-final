<?php
session_start();

try {
    $conn = new PDO('mysql:host=localhost;dbname=care4u;charset=utf8', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur de connexion : ' . $e->getMessage());
}

$erreur_rdv = "";

// Fonctions depuis fiche.php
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

    $nom = $_POST['nom'];
    $prenom = $_POST['prenom']; 
    $email = $_POST['email'];
    $telephone = $_POST['telephone'];
    $age = $_POST['age'];
    $genre = $_POST['genre'];
    $probleme = $_POST['probleme'];
    $date_rdv = $_POST['date'];
    $heure_rdv = $_POST['heure'];

    // Vérifications depuis fiche.php
    if (verifierHeurePassee($date_rdv, $heure_rdv)) {
        $erreur_rdv = "❌ Impossible de réserver un rendez-vous à une heure déjà passée ! (Le " . date('d/m/Y', strtotime($date_rdv)) . " à " . $heure_rdv . ")";
    } elseif (verifierCreneauReserve($conn, $date_rdv, $heure_rdv)) {
        $erreur_rdv = "❌ Ce créneau horaire est déjà réservé pour un autre patient. Veuillez choisir une autre date ou heure.";
    } else {
        // Commencer une transaction
        $conn->beginTransaction();
        
        try {
            // 1. Insérer dans la table patients
            $sql = "INSERT INTO patients (nom, prenom, email, telephone, age, genre, descriptionmal, date_creation, statut)
                    VALUES (:nom, :prenom, :email, :telephone, :age, :genre, :descriptionmal, NOW(), 'en attente')";

            $bd = $conn->prepare($sql);
            $bd->execute([
                ':nom' => $nom,
                ':prenom' => $prenom,
                ':email' => $email,
                ':telephone' => $telephone,
                ':age' => $age,
                ':genre' => $genre,
                ':descriptionmal' => $probleme
            ]);
            
            // Récupérer l'ID du patient inséré
            $id_patients = $conn->lastInsertId();
            
            // 2. Insérer dans la table rendez_vous
            $sql2 = "INSERT INTO rendez_vous (id_patients, date_rdv, heure_rdv, statut, date_creation)
                     VALUES (:id_patients, :date_rdv, :heure_rdv, 'confirmé', NOW())";
            
            $bd2 = $conn->prepare($sql2);
            $bd2->execute([
                ':id_patients' => $id_patients,
                ':date_rdv' => $date_rdv,
                ':heure_rdv' => $heure_rdv
            ]);
            
            // Valider la transaction
            $conn->commit();
            
            // Redirection après succès
            header('Location: espace_med.php');
            exit;
            
        } catch (Exception $e) {
            // Annuler la transaction en cas d'erreur
            $conn->rollBack();
            $erreur_rdv = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fiche Patient_med</title>

<link rel="stylesheet" href="patients_med.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    .error-message {
        background: #fee2e2;
        color: #dc2626;
        padding: 10px;
        border-radius: 12px;
        font-size: 13px;
        margin-bottom: 15px;
        text-align: center;
        border: 1px solid #fecaca;
    }
</style>
</head>

<body>
<a href="espace_med.php" class="btn-back1">← Retour</a>
<div class="container">
    <form action="patients_med.php" class="carte1" method="POST">
    <h2>Fiche Patient</h2>
    <p>Merci de remplir les informations du patient</p>
    
    <?php if($erreur_rdv != ""): ?>
    <div class="error-message">
        <i class="fas fa-exclamation-triangle"></i> <?php echo $erreur_rdv; ?>
    </div>
    <?php endif; ?>
    
    <div class="box1">
        <i class="fa fa-user"></i>
        <input type="text" name="nom" placeholder="Nom" required>
    </div>
    <div class="box1">
        <i class="fa fa-user"></i>
        <input type="text" name="prenom" placeholder="Prénom" required>
    </div>
    <div class="box1">
        <i class="fa fa-envelope"></i>
        <input type="email" name="email" placeholder="Email" required>
    </div>
    <div class="box1">
        <i class="fa fa-phone"></i>
        <input type="text" name="telephone" placeholder="Téléphone" required>
    </div>
    <div class="box1">
        <i class="fa fa-calendar"></i>
        <input type="number" name="age" placeholder="Âge" required>
    </div>
    <div class="box1">
        <i class="fa fa-venus-mars"></i>
        <select name="genre" required>
            <option value="">Genre</option>
            <option value="Homme">Homme</option>
            <option value="Femme">Femme</option>
        </select>
    </div>
    
    <!-- Partie Rendez-vous remplacée par le même système que fiche.php -->
    <div class="box1">
        <i class="fa fa-calendar-alt"></i>
        <input type="date" name="date" required min="<?php echo date('Y-m-d'); ?>">
    </div>

    <div class="box1">
        <i class="fa fa-clock"></i>
        <select name="heure" required>
            <option value="">Sélectionnez une heure</option>
            <?php
            $heures = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];
            $aujourdhui = date('Y-m-d');
            $heure_actuelle = date('H:i');
            
            foreach ($heures as $heure) {
                $selected = (isset($_POST['heure']) && $_POST['heure'] == $heure) ? 'selected' : '';
                $disabled = '';
                $style = '';
                
                // Désactiver les heures déjà passées si la date est aujourd'hui
                if (isset($_POST['date']) && $_POST['date'] == $aujourdhui && $heure < $heure_actuelle) {
                    $disabled = 'disabled';
                    $style = 'style="color:#ccc; background:#f5f5f5;"';
                }
                
                echo "<option value=\"$heure\" $selected $disabled $style>$heure</option>";
            }
            ?>
        </select>
    </div>
    
    <div class="box1">
        <i class="fa fa-notes-medical"></i>
        <textarea name="probleme" placeholder="Décrivez le problème..."></textarea>
    </div>
    <button type="submit" class="btn-submit1">Enregistrer</button>
    </form>
</div>

<script>
    // Script pour mettre à jour la liste des heures désactivées quand la date change
    document.querySelector('input[name="date"]').addEventListener('change', function() {
        var selectedDate = this.value;
        var aujourdhui = '<?php echo date('Y-m-d'); ?>';
        var heureActuelle = '<?php echo date('H:i'); ?>';
        var heureSelect = document.querySelector('select[name="heure"]');
        var options = heureSelect.options;
        
        for (var i = 0; i < options.length; i++) {
            var heureValue = options[i].value;
            if (selectedDate === aujourdhui && heureValue < heureActuelle && heureValue !== '') {
                options[i].disabled = true;
                options[i].style.color = '#ccc';
                options[i].style.background = '#f5f5f5';
            } else if (heureValue !== '') {
                options[i].disabled = false;
                options[i].style.color = '';
                options[i].style.background = '';
            }
        }
    });
</script>
</body>
</html>