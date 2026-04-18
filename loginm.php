<?php
session_start();

try {
    $conn = new PDO('mysql:host=localhost;dbname=care4u;charset=utf8', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur de connexion : ' . $e->getMessage());
}

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $mot_de_passe = trim($_POST['mot_de_passe']);
    
    if (!empty($email) && !empty($mot_de_passe)) {
        $sql = "SELECT id_medecins, nom, prenom, email, mot_de_passe FROM medecins WHERE email = :email";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':email' => $email]);
        $medecin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($medecin && $mot_de_passe === $medecin['mot_de_passe']) {
            $_SESSION['medecin_id'] = $medecin['id_medecins'];
            $_SESSION['medecin_nom'] = $medecin['nom'];
            $_SESSION['medecin_prenom'] = $medecin['prenom'];
            $_SESSION['medecin_email'] = $medecin['email'];
            
            header('Location: espace_med.php');
            exit;
        } else {
            $erreur = "❌ Email ou mot de passe incorrect.";
        }
    } else {
        $erreur = "❌ Veuillez remplir tous les champs.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Médecin — Care4U</title>
    <style>
        /* Reset et variables - Palette unifiée */
        :root {
            --primary: #0d9488;
            --primary-dark: #0f766e;
            --primary-light: #ccfbf1;
            --primary-bg: #f0fdfa;
            --secondary: #0f172a;
            --secondary-light: #1e293b;
            --blanc: #ffffff;
            --texte: #0f172a;
            --texte-doux: #64748b;
            --gris-bord: #e2e8f0;
            --rouge: #dc2626;
            --rouge-clair: #fef2f2;
            --vert: #059669;
            --vert-clair: #d1fae5;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Décoration d'arrière-plan */
        body::before {
            content: "👨‍⚕️";
            position: absolute;
            font-size: 400px;
            opacity: 0.03;
            bottom: -100px;
            right: -100px;
            transform: rotate(-15deg);
            pointer-events: none;
        }

        body::after {
            content: "🏥";
            position: absolute;
            font-size: 300px;
            opacity: 0.03;
            top: -100px;
            left: -100px;
            transform: rotate(10deg);
            pointer-events: none;
        }

        /* Conteneur principal */
        .med-login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 460px;
            margin: 2rem;
            animation: fadeInUp 0.6s ease-out;
        }

        /* Carte de connexion */
        .med-login-card {
            background: var(--blanc);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        /* En-tête */
        .med-login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .med-login-logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: var(--primary-bg);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
        }

        .med-login-logo img {
            max-width: 60px;
            max-height: 60px;
            object-fit: contain;
        }

        .med-login-header h1 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--texte);
            margin-bottom: 0.5rem;
        }

        .med-login-header p {
            font-size: 0.875rem;
            color: var(--texte-doux);
        }

        /* Groupes d'input */
        .input-group {
            margin-bottom: 1.5rem;
        }

        .input-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--texte);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .input-icon {
            font-size: 1rem;
        }

        .input-group input {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 2px solid var(--gris-bord);
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: #fafaff;
        }

        .input-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
            background: var(--blanc);
        }

        /* Bouton de connexion */
        .login-btn {
            width: 100%;
            background: var(--primary);
            color: var(--blanc);
            border: none;
            padding: 1rem;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.2s;
            margin-top: 0.5rem;
        }

        .login-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(13, 148, 136, 0.4);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        /* Message d'erreur */
        .error-message {
            background: var(--rouge-clair);
            color: var(--rouge);
            padding: 0.75rem 1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 500;
            text-align: center;
            border-left: 4px solid var(--rouge);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* Footer */
        .med-login-footer {
            text-align: center;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gris-bord);
            margin-top: 1.5rem;
        }

        .med-login-footer p {
            font-size: 0.7rem;
            color: var(--texte-doux);
        }

        /* Bouton retour */
        .btn-back {
            position: fixed;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            z-index: 100;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-3px);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        /* Responsive */
        @media (max-width: 480px) {
            .med-login-container {
                margin: 1rem;
            }
            
            .med-login-card {
                padding: 1.8rem;
            }
            
            .med-login-header h1 {
                font-size: 1.3rem;
            }
            
            .med-login-logo {
                width: 60px;
                height: 60px;
            }
            
            .med-login-logo img {
                max-width: 45px;
                max-height: 45px;
            }

            .btn-back {
                top: 10px;
                left: 10px;
                padding: 6px 12px;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>

<a href="nouvel.html" class="btn-back">
    ← Retour à l'Accueil
</a>

<div class="med-login-container">
    <div class="med-login-card">
        <div class="med-login-header">
            <div class="med-login-logo">
                <img src="img1.png" alt="Care4U">
            </div>
            <h1>Espace Médecin</h1>
            <p>Accédez à votre espace professionnel</p>
        </div>

        <?php if($erreur != ""): ?>
        <div class="error-message">
            ⚠️ <?php echo $erreur; ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="input-group">
                <label for="email">
                    <span class="input-icon">📧</span>
                    Email professionnel
                </label>
                <input type="email" id="email" name="email" placeholder="exemple@care4u.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="input-group">
                <label for="mot_de_passe">
                    <span class="input-icon">🔒</span>
                    Mot de passe
                </label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="••••••" required>
            </div>

            <button type="submit" class="login-btn">
                🔐 Se connecter
            </button>
        </form>

        <div class="med-login-footer">
            <p>© 2026 Care4U · Accès réservé aux médecins</p>
        </div>
    </div>
</div>

<script>
    // Animation de shake en cas d'erreur
    <?php if($erreur != ""): ?>
    document.addEventListener('DOMContentLoaded', function() {
        const card = document.querySelector('.med-login-card');
        card.style.animation = 'shake 0.3s ease-in-out';
        setTimeout(() => {
            card.style.animation = '';
        }, 300);
    });
    <?php endif; ?>
</script>

</body>
</html>