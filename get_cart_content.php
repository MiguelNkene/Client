<?php
session_start();

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'cart_content' => [],
    'total_price' => '0.00'
];

// --- 1. Vérification de la session utilisateur ---
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Utilisateur non connecté. Impossible de récupérer le panier.';
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION['user_id'];

// --- 2. Vérification de l'existence du panier pour l'utilisateur ---
// On vérifie le panier spécifique à l'utilisateur
if (isset($_SESSION['cart'][$user_id]) && !empty($_SESSION['cart'][$user_id])) {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "restaurant";

    // Connexion à la base de données
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        $response['message'] = "Erreur de connexion à la base de données: " . $conn->connect_error;
        echo json_encode($response);
        exit;
    }

    $cart = $_SESSION['cart'][$user_id];
    $product_ids = array_keys($cart);
    
    // Pour une requête préparée plus sécurisée
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    
    $stmt = $conn->prepare("SELECT id, name, price, image_path FROM products WHERE id IN ($placeholders)");
    
    // Éviter les injections SQL en liant les paramètres
    $types = str_repeat('i', count($product_ids));
    $stmt->bind_param($types, ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();

    $cart_content = [];
    $total_price = 0;

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $product_id = $row['id'];
            // Utilisation de la quantité du panier de l'utilisateur
            $quantity = $cart[$product_id] ?? 0;
            
            if ($quantity > 0) {
                $total_item_price = $quantity * $row['price'];
                $total_price += $total_item_price;

                $cart_content[] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'price' => number_format($row['price'], 2),
                    'quantity' => $quantity,
                    'total_item_price' => number_format($total_item_price, 2),
                    'image' => $row['image_path']
                ];
            }
        }
    }
    
    $stmt->close();
    $conn->close();

    $response['success'] = true;
    $response['cart_content'] = $cart_content;
    $response['total_price'] = number_format($total_price, 2);

} else {
    // Le panier de l'utilisateur est vide
    $response['success'] = true;
    $response['message'] = 'Votre panier est vide.';
}

echo json_encode($response);
?>