<?php
header('Content-Type: application/json');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Initialisation de la réponse par défaut en cas d'erreur
$response = [
    'success' => false,
    'message' => 'Une erreur inattendue est survenue.',
    'reviews' => [],
    'item_rating' => 0,
    'item_reviews_count' => 0,
    'star_breakdown' => [
        '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0,
    ]
];

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    $response['message'] = 'Échec de la connexion à la base de données: ' . $conn->connect_error;
    echo json_encode($response);
    exit;
}

if (!isset($_GET['item_id']) || !is_numeric($_GET['item_id'])) {
    $response['message'] = 'ID d\'article manquant ou invalide.';
    echo json_encode($response);
    $conn->close();
    exit;
}

$item_id = intval($_GET['item_id']);

// --- Étape 1: Récupérer les avis individuels ---
$sql_reviews = "
    SELECT 
        r.rating, 
        r.review_text, 
        r.date,
        u.name as user_name,
        u.avatar_path as user_avatar
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.item_id = ? 
    ORDER BY r.date DESC
";
$stmt_reviews = $conn->prepare($sql_reviews);

if ($stmt_reviews === false) {
    $response['message'] = "Erreur de préparation de la requête des avis: " . $conn->error;
    echo json_encode($response);
    $conn->close();
    exit;
}

$stmt_reviews->bind_param("i", $item_id);
$stmt_reviews->execute();
$result_reviews = $stmt_reviews->get_result();

if ($result_reviews->num_rows > 0) {
    $reviews = [];
    while ($row = $result_reviews->fetch_assoc()) {
        $reviews[] = [
            'rating' => (int)$row['rating'], // Cast en int pour un JSON propre
            'review_text' => htmlspecialchars($row['review_text']),
            'date' => date('d/m/Y', strtotime($row['date'])),
            'user_name' => htmlspecialchars($row['user_name'] ?? 'Anonyme'),
            'user_avatar' => htmlspecialchars($row['user_avatar'] ?? 'https://via.placeholder.com/50x50?text=User')
        ];
    }
    $response['reviews'] = $reviews;
}
$stmt_reviews->close();

// --- Étape 2: Calculer la note moyenne et la répartition des étoiles ---
$sql_stats = "SELECT rating, COUNT(*) as count FROM reviews WHERE item_id = ? GROUP BY rating";
$stmt_stats = $conn->prepare($sql_stats);

if ($stmt_stats === false) {
    $response['message'] = "Erreur de préparation de la requête des statistiques: " . $conn->error;
    echo json_encode($response);
    $conn->close();
    exit;
}

$stmt_stats->bind_param("i", $item_id);
$stmt_stats->execute();
$result_stats = $stmt_stats->get_result();

$total_rating_sum = 0;
$total_reviews_count = 0;

while ($row = $result_stats->fetch_assoc()) {
    $rating = (int)$row['rating'];
    $count = (int)$row['count'];
    $response['star_breakdown'][$rating] = $count;
    $total_rating_sum += $rating * $count;
    $total_reviews_count += $count;
}

$response['item_reviews_count'] = $total_reviews_count;
if ($total_reviews_count > 0) {
    $response['item_rating'] = round($total_rating_sum / $total_reviews_count, 1);
}

$stmt_stats->close();
$conn->close();

// Si nous sommes arrivés ici, tout s'est bien passé
$response['success'] = true;
$response['message'] = ''; // Vider le message d'erreur si tout est OK
echo json_encode($response);

?>