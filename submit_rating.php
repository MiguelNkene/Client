<?php
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Connexion à la base de données échouée: ' . $conn->connect_error]);
    exit();
}

// Récupérer les données POST
$data = json_decode(file_get_contents('php://input'), true);

$item_id = isset($data['item_id']) ? intval($data['item_id']) : 0;
$rating = isset($data['rating']) ? intval($data['rating']) : 0;

if ($item_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    $conn->close();
    exit();
}

// Optionnel: Récupérer l'ID utilisateur si vous avez un système d'authentification
// $user_id = $_SESSION['user_id'] ?? null; // Exemple si l'utilisateur est connecté

try {
    // 1. Insérer la nouvelle note dans la table 'ratings'
    $stmt = $conn->prepare("INSERT INTO ratings (product_id, rating) VALUES (?, ?)");
    $stmt->bind_param("ii", $item_id, $rating);
    $stmt->execute();
    $stmt->close();

    // 2. Calculer la nouvelle moyenne et le nombre total d'avis pour le produit
    // IMPORTANT: Ceci suppose que vous voulez que la colonne 'rating' dans 'products'
    // reflète la moyenne de TOUS les avis.
    $stmt = $conn->prepare("
        SELECT AVG(rating) AS avg_rating, COUNT(id) AS total_reviews
        FROM ratings
        WHERE product_id = ?
    ");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $new_avg_rating = round($row['avg_rating'], 1); // Arrondir à 1 décimale
    $new_total_reviews = $row['total_reviews'];
    $stmt->close();

    // 3. Mettre à jour la table 'products' avec la nouvelle moyenne et le nombre d'avis
    $stmt = $conn->prepare("UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?");
    $stmt->bind_param("dii", $new_avg_rating, $new_total_reviews, $item_id); // 'd' pour double/float
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true, 'message' => 'Note soumise avec succès.', 'new_rating' => $new_avg_rating, 'new_reviews_count' => $new_total_reviews]);

} catch (mysqli_sql_exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}

$conn->close();
?>