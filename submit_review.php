<?php
session_start();
header('Content-Type: application/json');

// Afficher les erreurs PHP pour le débogage (à désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$response = ['success' => false, 'message' => 'Une erreur inattendue est survenue.'];

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Vous devez être connecté pour soumettre un avis.';
    echo json_encode($response);
    exit();
}
$user_id = $_SESSION['user_id'];

// Connexion à la base de données
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    $response['message'] = 'Erreur de connexion à la base de données: ' . $conn->connect_error;
    echo json_encode($response);
    exit();
}

// Récupération et validation des données POST
$data = json_decode(file_get_contents('php://input'), true);

$item_id = isset($data['item_id']) ? intval($data['item_id']) : 0;
$rating = isset($data['rating']) ? intval($data['rating']) : 0;
$review_text = isset($data['review_text']) ? trim($data['review_text']) : '';

if ($item_id <= 0 || ($rating < 1 && empty($review_text))) {
    $response['message'] = 'Données invalides. Veuillez fournir une note ou un avis.';
    $conn->close();
    echo json_encode($response);
    exit();
}

// Vérifier si l'utilisateur a déjà posté un avis pour cet article
$stmt_check = $conn->prepare("SELECT id FROM reviews WHERE item_id = ? AND user_id = ?");
if ($stmt_check === false) {
    $response['message'] = "Erreur de préparation de la requête de vérification: " . $conn->error;
    $conn->close();
    echo json_encode($response);
    exit();
}
$stmt_check->bind_param("ii", $item_id, $user_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    $response['message'] = 'Vous avez déjà laissé un avis pour cet article.';
    $stmt_check->close();
    $conn->close();
    echo json_encode($response);
    exit();
}
$stmt_check->close();

// Début de la transaction
$conn->begin_transaction();

try {
    // Insérer le nouvel avis
    $date = date("Y-m-d H:i:s");
    $stmt_insert = $conn->prepare("INSERT INTO reviews (item_id, user_id, rating, review_text, date) VALUES (?, ?, ?, ?, ?)");
    if ($stmt_insert === false) {
        throw new Exception("Erreur de préparation de la requête d'insertion: " . $conn->error);
    }
    $stmt_insert->bind_param("iiiss", $item_id, $user_id, $rating, $review_text, $date);
    $stmt_insert->execute();
    $stmt_insert->close();

    // Calculer le nouvel avis moyen et le nombre total d'avis
    $stmt_avg = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE item_id = ?");
    if ($stmt_avg === false) {
        throw new Exception("Erreur de préparation de la requête de calcul: " . $conn->error);
    }
    $stmt_avg->bind_param("i", $item_id);
    $stmt_avg->execute();
    $result_avg = $stmt_avg->get_result();
    $updated_data = $result_avg->fetch_assoc();
    $new_avg_rating = round($updated_data['avg_rating'], 1);
    $new_total_reviews = $updated_data['total_reviews'];
    $stmt_avg->close();

    // Mettre à jour la table des produits
    $stmt_update = $conn->prepare("UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?");
    if ($stmt_update === false) {
        throw new Exception("Erreur de préparation de la requête de mise à jour: " . $conn->error);
    }
    $stmt_update->bind_param("dii", $new_avg_rating, $new_total_reviews, $item_id);
    $stmt_update->execute();
    $stmt_update->close();

    // Valider la transaction
    $conn->commit();

    $response['success'] = true;
    $response['message'] = 'Avis soumis avec succès.';
    $response['new_rating'] = $new_avg_rating;
    $response['new_reviews_count'] = $new_total_reviews;

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $conn->rollback();
    $response['message'] = 'Erreur lors de la soumission de l\'avis: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>