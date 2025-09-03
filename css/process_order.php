<?php
header('Content-Type: application/json');
session_start();

$response = ['success' => false, 'message' => ''];

// Vérifier si la requête est de type POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = "Méthode de requête non valide.";
    echo json_encode($response);
    exit;
}

// Vérifier les données reçues
if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !isset($_POST['table_id'])) {
    $response['message'] = "Données de commande manquantes.";
    echo json_encode($response);
    exit;
}

$productId = intval($_POST['product_id']);
$quantity = intval($_POST['quantity']);
$tableId = intval($_POST['table_id']);

// Valider les données
if ($productId <= 0 || $quantity <= 0 || $tableId <= 0) {
    $response['message'] = "Données de commande invalides.";
    echo json_encode($response);
    exit;
}

// Connexion à la base de données
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    $response['message'] = "Erreur de connexion à la base de données.";
    echo json_encode($response);
    exit;
}

// Vérifier si la table est disponible
$stmt = $conn->prepare("SELECT statut FROM tables WHERE id = ?");
$stmt->bind_param("i", $tableId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $table = $result->fetch_assoc();
    if ($table['statut'] !== 'disponible') {
        $response['message'] = "Cette table est déjà occupée.";
        echo json_encode($response);
        $stmt->close();
        $conn->close();
        exit;
    }
} else {
    $response['message'] = "Table non trouvée.";
    echo json_encode($response);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Ici, vous inséreriez la logique pour enregistrer la commande dans une table "orders"
// Puis, vous mettriez à jour le statut de la table pour qu'elle devienne "occupée"
$stmt = $conn->prepare("UPDATE tables SET statut = 'occupé' WHERE id = ?");
$stmt->bind_param("i", $tableId);
$stmt->execute();
$stmt->close();

// Ajouter le produit au panier de session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (isset($_SESSION['cart'][$productId])) {
    $_SESSION['cart'][$productId] += $quantity;
} else {
    $_SESSION['cart'][$productId] = $quantity;
}

$total_items = array_sum($_SESSION['cart']);

$response['success'] = true;
$response['message'] = "Votre commande a été passée avec succès. La table est maintenant occupée.";
$response['total_items'] = $total_items;

$conn->close();
echo json_encode($response);
?>