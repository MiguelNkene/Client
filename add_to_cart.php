<?php
session_start();

header('Content-Type: application/json');

// --- 1. Vérification de la session utilisateur ---
// S'il n'y a pas d'utilisateur connecté, refusez l'ajout au panier.
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté. Veuillez vous connecter pour ajouter des articles au panier.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Vérifiez si la requête est bien de type POST et si l'ID du produit est présent
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Requête invalide.']);
    exit();
}

$product_id = intval($_POST['product_id']);
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

// Vérification de base des données
if ($product_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Données de produit ou de quantité invalides.']);
    exit();
}

// --- 2. Initialisation du panier pour cet utilisateur spécifique ---
// L'idée est d'avoir un tableau de paniers, indexé par l'ID de l'utilisateur.
// Par exemple: $_SESSION['carts'] = [ 'user1_id' => [...], 'user2_id' => [...] ]
if (!isset($_SESSION['cart'][$user_id])) {
    $_SESSION['cart'][$user_id] = [];
}

// Récupérer le panier de l'utilisateur courant pour plus de clarté
$user_cart = &$_SESSION['cart'][$user_id];

// --- 3. Logique du panier spécifique à l'utilisateur ---
if (isset($user_cart[$product_id])) {
    // Si le produit existe déjà pour cet utilisateur, incrémentez la quantité
 //   $user_cart[$product_id] += $quantity;
   // $message = "Quantité du produit mise à jour dans le panier.";
     $message = "Le produit existe déjà dans le panier.";
} else {
    // Sinon, ajoutez le produit au panier de cet utilisateur
    $user_cart[$product_id] = $quantity;
    $message = "Produit ajouté au panier.";
}

// Calculez le nombre total d'articles pour CET utilisateur
$total_items = array_sum($user_cart);

// Renvoyer une réponse JSON au navigateur
echo json_encode([
    'success' => true,
    'total_items' => $total_items,
    'message' => $message
]);
?>