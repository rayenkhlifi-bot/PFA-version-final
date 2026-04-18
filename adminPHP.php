<?php
$host   = "localhost";
$dbname = "care4u";
$user   = "root";
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode(["erreur" => "Connexion échouée : " . $e->getMessage()]));
}

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

$methode = $_SERVER["REQUEST_METHOD"];

if ($methode === "OPTIONS") {
    http_response_code(200);
    exit;
}

// GET — Lire tous les médecins ou un seul
if ($methode === "GET") {
    if (isset($_GET["id"])) {
        $stmt = $pdo->prepare("SELECT id_medecins as id, nom, prenom, CONCAT(nom, ' ', prenom) as nom_complet, specialite, email, phone as telephone, centre as adresse FROM medecins WHERE id_medecins = ?");
        $stmt->execute([$_GET["id"]]);
        $medecin = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($medecin ?: ["erreur" => "Médecin introuvable"]);
    } elseif (isset($_GET["specialite"])) {
        // GET par spécialité
        $stmt = $pdo->prepare("SELECT id_medecins as id, nom, prenom, CONCAT(nom, ' ', prenom) as nom_complet, specialite, email, phone as telephone, centre as adresse FROM medecins WHERE LOWER(specialite) = LOWER(?)");
        $stmt->execute([$_GET["specialite"]]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        $stmt = $pdo->query("SELECT id_medecins as id, nom, prenom, CONCAT(nom, ' ', prenom) as nom_complet, specialite, email, phone as telephone, centre as adresse FROM medecins ORDER BY nom ASC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// POST — Ajouter un médecin
elseif ($methode === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);

    if (empty($data["nom"]) || empty($data["specialite"]) || empty($data["email"]) || empty($data["motdepasse"])) {
        echo json_encode(["erreur" => "Nom, spécialité, email et mot de passe sont obligatoires."]);
        exit;
    }

    // Séparer le nom complet en nom et prénom
    $nom_complet = trim($data["nom"]);
    $parts = explode(" ", $nom_complet, 2);
    $nom = $parts[0];
    $prenom = isset($parts[1]) ? $parts[1] : "";

    $stmt = $pdo->prepare("
        INSERT INTO medecins (nom, prenom, specialite, email, mot_de_passe, phone, centre)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $nom,
        $prenom,
        trim($data["specialite"]),
        trim($data["email"]),
        trim($data["motdepasse"]),
        trim($data["telephone"] ?? ""),
        trim($data["adresse"] ?? "care4u")
    ]);

    $newId = $pdo->lastInsertId();
    
    // Récupérer le médecin ajouté
    $stmt = $pdo->prepare("SELECT id_medecins as id, nom, prenom, CONCAT(nom, ' ', prenom) as nom_complet, specialite, email, phone as telephone, centre as adresse FROM medecins WHERE id_medecins = ?");
    $stmt->execute([$newId]);
    $newMedecin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(["succes" => "Médecin ajouté.", "id" => $newId, "medecin" => $newMedecin]);
}

// PUT — Modifier un médecin
elseif ($methode === "PUT") {
    $data = json_decode(file_get_contents("php://input"), true);

    if (empty($data["id"]) || empty($data["nom"]) || empty($data["specialite"])) {
        echo json_encode(["erreur" => "ID, nom et spécialité sont obligatoires."]);
        exit;
    }

    // Séparer le nom complet en nom et prénom
    $nom_complet = trim($data["nom"]);
    $parts = explode(" ", $nom_complet, 2);
    $nom = $parts[0];
    $prenom = isset($parts[1]) ? $parts[1] : "";

    // Si le mot de passe est fourni, on le met à jour, sinon on garde l'ancien
    if (!empty($data["motdepasse"])) {
        $stmt = $pdo->prepare("
            UPDATE medecins
            SET nom = ?, prenom = ?, specialite = ?, email = ?, mot_de_passe = ?, phone = ?, centre = ?
            WHERE id_medecins = ?
        ");
        $stmt->execute([
            $nom,
            $prenom,
            trim($data["specialite"]),
            trim($data["email"]),
            trim($data["motdepasse"]),
            trim($data["telephone"] ?? ""),
            trim($data["adresse"] ?? "care4u"),
            $data["id"]
        ]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE medecins
            SET nom = ?, prenom = ?, specialite = ?, email = ?, phone = ?, centre = ?
            WHERE id_medecins = ?
        ");
        $stmt->execute([
            $nom,
            $prenom,
            trim($data["specialite"]),
            trim($data["email"]),
            trim($data["telephone"] ?? ""),
            trim($data["adresse"] ?? "care4u"),
            $data["id"]
        ]);
    }

    echo json_encode(["succes" => "Médecin mis à jour."]);
}

// DELETE — Supprimer un médecin
elseif ($methode === "DELETE") {
    $data = json_decode(file_get_contents("php://input"), true);

    if (empty($data["id"])) {
        echo json_encode(["erreur" => "ID obligatoire pour supprimer."]);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM medecins WHERE id_medecins = ?");
    $stmt->execute([$data["id"]]);

    echo json_encode(["succes" => "Médecin supprimé."]);
}

else {
    echo json_encode(["erreur" => "Méthode non supportée."]);
}

?>