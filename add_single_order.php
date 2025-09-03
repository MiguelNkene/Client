<?php
session_start();

// --- Configuration et connexion à la base de données ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]));
}

header('Content-Type: application/json');

// Vérification de la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode de requête invalide.']);
    $conn->close();
    exit();
}

// --- 1. Vérification de l'utilisateur connecté ---
// S'il n'y a pas d'ID utilisateur dans la session, refusez la commande.
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté. Veuillez vous connecter pour passer une commande.']);
    $conn->close();
    exit();
}

$user_id = $_SESSION['user_id'];
$customer_name = $_SESSION['user_name'] ?? 'Utilisateur non nommé';

// --- 2. Récupération et validation des données de commande ---
$product_id = filter_input(INPUT_POST, 'product_id', FILTER_SANITIZE_NUMBER_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_SANITIZE_NUMBER_INT);
$table_id = filter_input(INPUT_POST, 'table_id', FILTER_SANITIZE_NUMBER_INT);

if (!$product_id || !$quantity || !$table_id || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Données de commande invalides ou manquantes.']);
    $conn->close();
    exit();
}

// Récupérer le prix et le nom du produit depuis la base de données
$stmt_product = $conn->prepare("SELECT price, name FROM products WHERE id = ?");
if (!$stmt_product) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données (produit).']);
    $conn->close();
    exit();
}
$stmt_product->bind_param("i", $product_id);
$stmt_product->execute();
$result_product = $stmt_product->get_result();
$product = $result_product->fetch_assoc();
$stmt_product->close();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Produit non trouvé.']);
    $conn->close();
    exit();
}

$price_per_item = $product['price'];
$total_price = $price_per_item * $quantity;

// --- 3. Créer la nouvelle commande dans la table 'orders' ---
$payment_method = "Non payé";
$stmt_order = $conn->prepare("INSERT INTO orders (table_id, user_id, customer_name, payment_method, total_amount, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
if (!$stmt_order) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données (commande).']);
    $conn->close();
    exit();
}

// `bind_param` est très important pour la sécurité contre les injections SQL
$stmt_order->bind_param("iisds", $table_id, $user_id, $customer_name, $payment_method, $total_price);
$stmt_order->execute();
$order_id = $conn->insert_id;
$stmt_order->close();

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la création de la commande.']);
    $conn->close();
    exit();
}

// --- 4. Ajouter l'article dans la table 'order_items' ---
$stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
if (!$stmt_item) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données (détail commande).']);
    $conn->close();
    exit();
}
$stmt_item->bind_param("iiid", $order_id, $product_id, $quantity, $price_per_item);
$stmt_item->execute();
$stmt_item->close();

// --- 5. Mettre à jour le statut de la table ---
$stmt_table = $conn->prepare("UPDATE tables SET statut = 'occupé' WHERE id = ?");
if (!$stmt_table) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données (table).']);
    $conn->close();
    exit();
}
$stmt_table->bind_param("i", $table_id);
$stmt_table->execute();
$stmt_table->close();

// --- 6. Succès et fin ---
echo json_encode(['success' => true, 'message' => 'Commande validée avec succès!']);

$conn->close();
?>