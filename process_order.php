<?php
session_start();

header('Content-Type: application/json');

// --- 1. Vérification de la session utilisateur ---
// S'il n'y a pas d'ID utilisateur dans la session, refusez la commande.
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté. Veuillez vous connecter pour passer une commande.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// --- 2. Vérification de la requête et du panier de l'utilisateur ---
// On vérifie que la requête est POST et que le panier de l'utilisateur n'est pas vide.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['cart'][$user_id]) || empty($_SESSION['cart'][$user_id])) {
    echo json_encode(['success' => false, 'message' => 'Panier vide ou méthode de requête invalide.']);
    exit();
}

// --- 3. Configuration et connexion à la base de données ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => "Connection failed: " . $conn->connect_error]));
}

// Récupération des données de la requête
$table_id = filter_input(INPUT_POST, 'table_id', FILTER_SANITIZE_NUMBER_INT);
$customer_name = $_SESSION['user_name'] ?? 'Utilisateur ID ' . $user_id;

if (!$table_id) {
    echo json_encode(['success' => false, 'message' => 'Veuillez sélectionner une table.']);
    $conn->close();
    exit();
}

// --- 4. Récupération des prix des produits depuis la base de données ---
// Le panier spécifique à l'utilisateur est maintenant utilisé.
$product_ids = array_keys($_SESSION['cart'][$user_id]);

// Préparation de la requête pour récupérer les prix
$placeholders = implode(',', array_fill(0, count($product_ids), '?'));
$stmt_prices = $conn->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
if (!$stmt_prices) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données (prix).']);
    $conn->close();
    exit();
}
$types = str_repeat('i', count($product_ids));
$stmt_prices->bind_param($types, ...$product_ids);
$stmt_prices->execute();
$result_prices = $stmt_prices->get_result();

$product_prices = [];
while($row = $result_prices->fetch_assoc()) {
    $product_prices[$row['id']] = $row['price'];
}
$stmt_prices->close();

// --- 5. Calcul du montant total ---
$total_price = 0;
foreach ($_SESSION['cart'][$user_id] as $product_id => $quantity) {
    if (isset($product_prices[$product_id])) {
        $total_price += $product_prices[$product_id] * $quantity;
    }
}

if ($total_price == 0) {
    echo json_encode(['success' => false, 'message' => 'Aucun produit valide dans le panier.']);
    $conn->close();
    exit();
}

// --- 6. Traitement de la transaction ---
$conn->begin_transaction();

try {
    $payment_method = "cash";
    $status = "Pending";

    // Insérer la nouvelle commande dans la table `orders`
    $stmt_order = $conn->prepare("INSERT INTO orders (table_id, user_id, customer_name, payment_method, total_amount, status) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt_order) {
        throw new Exception("Erreur de base de données (commande) : " . $conn->error);
    }
    $stmt_order->bind_param("iissds", $table_id, $user_id, $customer_name, $payment_method, $total_price, $status);
    $stmt_order->execute();
    $order_id = $conn->insert_id;
    $stmt_order->close();

    if (!$order_id) {
        throw new Exception("Erreur lors de la création de la commande.");
    }

    // Insérer chaque article du panier de l'utilisateur dans la table `order_items`
    $stmt_items = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    if (!$stmt_items) {
        throw new Exception("Erreur de base de données (détail commande) : " . $conn->error);
    }
    
    foreach ($_SESSION['cart'][$user_id] as $product_id => $quantity) {
        if (isset($product_prices[$product_id])) {
            $price_per_item = $product_prices[$product_id];
            $stmt_items->bind_param("iiid", $order_id, $product_id, $quantity, $price_per_item);
            $stmt_items->execute();
        }
    }
    $stmt_items->close();
    
    // Mettre à jour le statut de la table
    $stmt_table = $conn->prepare("UPDATE tables SET statut = 'occupé' WHERE id = ?");
    if (!$stmt_table) {
        throw new Exception("Erreur de base de données (table) : " . $conn->error);
    }
    $stmt_table->bind_param("i", $table_id);
    $stmt_table->execute();
    $stmt_table->close();

    $conn->commit();
    unset($_SESSION['cart'][$user_id]);

    echo json_encode(['success' => true, 'message' => 'Commande validée avec succès!']);

} catch (Exception $e) {
    $conn->rollback();
    error_log("Erreur de transaction: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => "Erreur lors de la création de la commande : " . $e->getMessage()]);
}

$conn->close(); 
?>