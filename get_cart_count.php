<?php
session_start();

header('Content-Type: application/json');

$total_items = 0;
$response = ['success' => false, 'total_items' => 0];

// --- 1. Vérification de la session utilisateur ---
// S'il n'y a pas d'ID utilisateur, nous retournons un succès avec 0 article.
// C'est mieux que d'échouer, car un utilisateur non connecté a un panier vide.
if (!isset($_SESSION['user_id'])) {
    $response['success'] = true;
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION['user_id'];

// --- 2. Calcul du nombre d'articles dans le panier de l'utilisateur ---
// On vérifie si le panier spécifique à l'utilisateur existe.
if (isset($_SESSION['cart'][$user_id]) && !empty($_SESSION['cart'][$user_id])) {
    $total_items = array_sum($_SESSION['cart'][$user_id]);
}

$response['success'] = true;
$response['total_items'] = $total_items;

echo json_encode($response);
?>