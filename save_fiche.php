<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=care4u;charset=utf8", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "INSERT INTO patients (nom, prenom, email, telephone, age, genre, description)
            VALUES (:nom, :prenom, :email, :telephone, :age, :genre, :description)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':nom' => $_POST['nom'],
        ':prenom' => $_POST['prenom'],
        ':email' => $_POST['email'],
        ':telephone' => $_POST['telephone'],
        ':age' => $_POST['age'],
        ':genre' => $_POST['genre'],
        ':description' => $_POST['probleme']
    ]);

    echo " OK patient ajouté";

} catch (Exception $e) {
    echo " ERREUR: " . $e->getMessage();
}
?>