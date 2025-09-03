<?php
session_start();

// --- 1. Vérification de la session utilisateur ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$message = "";
$message_type = "";

if (isset($_SESSION['add_product_message'])) {
    $message = $_SESSION['add_product_message'];
    $message_type = $_SESSION['add_product_message_type'];
    unset($_SESSION['add_product_message']);
    unset($_SESSION['add_product_message_type']);
}

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_category_slug = isset($_GET['category']) ? $_GET['category'] : 'break-fast';
$current_category = ucwords(str_replace('-', ' ', $current_category_slug));

// --------------------
// Récupérer les données
// --------------------

$products = [];
$stmt_products = $conn->prepare("SELECT id, name, price, image_path, description FROM products WHERE category = ? ORDER BY name ASC");
if ($stmt_products) {
    $stmt_products->bind_param("s", $current_category);
    $stmt_products->execute();
    $result_products = $stmt_products->get_result();
    while($row = $result_products->fetch_assoc()) {
        $products[] = $row;
    }
    $stmt_products->close();
} else {
    $message = "Erreur de base de données : " . $conn->error;
    $message_type = "error";
}

$categories = [];
$sql_categories = "SELECT name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories->num_rows > 0) {
    while($row = $result_categories->fetch_assoc()) {
        $categories[] = $row['name'];
    }
}

$tables = [];
$sql_tables = "SELECT id, numero, statut FROM tables WHERE statut = 'disponible' ORDER BY numero";
$result_tables = $conn->query($sql_tables);
if ($result_tables->num_rows > 0) {
    while($row = $result_tables->fetch_assoc()) {
        $tables[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($current_category); ?> Items - Super Holding Food</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Styles pour les pop-ups et les notifications */
        .notification-message { padding: 10px; margin: 15px auto; border-radius: 5px; font-weight: bold; text-align: center; max-width: 800px; }
        .notification-message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .notification-message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .cart-icon-container { position: relative; cursor: pointer; }
        .cart-item-count { position: absolute; top: -5px; right: -10px; background-color: #e67e22; color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.75em; font-weight: bold; line-height: 1; display: flex; align-items: center; justify-content: center; }
        .order-popup-overlay, .cart-popup-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.7); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .order-popup-content, .cart-popup-content { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3); width: 90%; max-width: 450px; position: relative; text-align: center; }
        .close-button { position: absolute; top: 10px; right: 20px; font-size: 2em; font-weight: bold; cursor: pointer; color: #888; }
        #popup-product-details { margin-bottom: 20px; }
        #popup-product-image { width: 150px; height: auto; border-radius: 8px; margin-bottom: 10px; }
        .form-group { margin-bottom: 15px; text-align: left; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 8px; box-sizing: border-box; }
        .validate-order-button, .validate-cart-button { width: 100%; padding: 12px; background-color: #4CAF50; color: white; border: none; border-radius: 5px; font-size: 1.1em; cursor: pointer; margin-top: 20px; }
        .validate-order-button:hover, .validate-cart-button:hover { background-color: #45a049; }
        .cart-items-list { max-height: 300px; overflow-y: auto; margin-bottom: 20px; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #eee; }
        .cart-total-container { font-size: 1.2em; font-weight: bold; text-align: right; padding-top: 10px; border-top: 2px solid #ddd; }
    </style>
</head>
<body>
    <header class="header">
        <div class="top-bar">
            <div class="logo">
                <img src="http://googleusercontent.com/file_content/0" alt="Super Holding Logo">
            </div>
            <nav class="main-nav">
                <ul class="nav-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="menu.php" class="active">Menu</a></li>
                    <li><a href="#">Contact Us</a></li>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Blog</a></li>
                </ul>
            </nav>
            <div class="header-icons">
                <i class="fas fa-search"></i>
                <div class="cart-icon-container">
                    <i class="fas fa-shopping-bag" id="cart-icon"></i>
                    <span class="cart-item-count" id="cart-item-count">0</span>
                </div>
            </div>
        </div>
        <div class="hero-section">
            <h1><?php echo htmlspecialchars($current_category); ?> Items</h1>
            <div class="decorative-line">
                <span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span>
            </div>
        </div>
    </header>

    <section class="menu-categories">
        <ul class="category-tabs">
            <?php foreach ($categories as $cat_tab):
                $cat_slug = strtolower(str_replace(' ', '-', $cat_tab));
                $is_active = ($current_category_slug == $cat_slug) ? 'class="active"' : '';
            ?>
                <li><a href="menu.php?category=<?php echo $cat_slug; ?>" <?php echo $is_active; ?>>
                    <?php echo htmlspecialchars($cat_tab); ?>
                </a></li>
            <?php endforeach; ?>
        </ul>
        <div class="category-dropdown-container">
            <select class="category-dropdown" onchange="window.location.href='menu.php?category=' + this.value">
                <?php foreach ($categories as $cat_option):
                    $cat_slug = strtolower(str_replace(' ', '-', $cat_option));
                    $is_selected = ($current_category_slug == $cat_slug) ? 'selected' : '';
                ?>
                    <option value="<?php echo $cat_slug; ?>" <?php echo $is_selected; ?>>
                        <?php echo htmlspecialchars($cat_option); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </section>

    <?php if (!empty($message)): ?>
        <div class="notification-message <?php echo $message_type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <section class="menu-items-grid">
        <?php if (count($products) > 0): ?>
            <?php foreach ($products as $item): ?>
                <div class="menu-item">
                    <a href="item_details.php?id=<?php echo htmlspecialchars($item['id']); ?>" class="image-link">
                        <img src="<?php echo htmlspecialchars($item['image_path'] ?? 'images/placeholder.png'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    </a>
                    <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                    <div class="rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                    </div>
                    <p>$<?php echo htmlspecialchars(number_format($item['price'], 2)); ?></p>
                    <div class="item-actions">
                        <button class="order-button" data-product-id="<?php echo htmlspecialchars($item['id']); ?>" data-product-name="<?php echo htmlspecialchars($item['name']); ?>" data-product-price="<?php echo htmlspecialchars($item['price']); ?>" data-product-image="<?php echo htmlspecialchars($item['image_path'] ?? 'images/placeholder.png'); ?>">Order Now</button>
                        <i class="fas fa-shopping-bag cart-icon" data-product-id="<?php echo htmlspecialchars($item['id']); ?>"></i>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; width: 100%; grid-column: 1 / -1;">
                Aucun article trouvé dans la catégorie <?php echo htmlspecialchars($current_category); ?> pour le moment.
            </p>
        <?php endif; ?>
    </section>

    <div class="view-all-button-container">
        <button class="view-all-button">See all Items</button>
    </div>

    <div id="order-popup" class="order-popup-overlay">
        <div class="order-popup-content">
            <span class="close-button">&times;</span>
            <h2 id="popup-title">Passer une commande</h2>
            <div id="popup-product-details">
                <img id="popup-product-image" src="" alt="Produit sélectionné">
                <h3 id="popup-product-name"></h3>
                <p>Prix unitaire : <span id="unit-price"></span></p>
                <p>Prix total : <span id="total-price"></span></p>
            </div>
            <form id="order-form">
                <input type="hidden" id="popup-product-id" name="product_id">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">
                <div class="form-group">
                    <label for="quantity">Quantité :</label>
                    <input type="number" id="quantity" name="quantity" min="1" value="1" required>
                </div>
                <div class="form-group">
                    <label for="table">Sélectionner la table :</label>
                    <select id="table" name="table_id" required>
                        <option value="">-- Choisir une table --</option>
                        <?php foreach ($tables as $table): ?>
                            <option value="<?php echo htmlspecialchars($table['id']); ?>">T-<?php echo htmlspecialchars($table['numero']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="validate-order-button">Valider la commande</button>
            </form>
        </div>
    </div>

    <div id="cart-popup" class="cart-popup-overlay">
        <div class="cart-popup-content">
            <span class="close-button-cart close-button">&times;</span>
            <h2>Mon panier</h2>
            <div id="cart-items-container" class="cart-items-list">
                </div>
            <div class="cart-total-container">
                <p>Total : <span id="cart-total-price">$0.00</span></p>
            </div>
            <div class="form-group">
                <label for="cart-table">Sélectionner la table :</label>
                <select id="cart-table" name="table_id" required>
                    <option value="">-- Choisir une table --</option>
                    <?php foreach ($tables as $table): ?>
                        <option value="<?php echo htmlspecialchars($table['id']); ?>">T-<?php echo htmlspecialchars($table['numero']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="validate-cart-button">Valider mes commandes</button>
        </div>
    </div>

    <section class="contact-section">
           <div class="contact-content">
             <div class="contact-text">
                <h2>Rapprocher les gens autour de bonne nourriture</h2>
                <p>
                    Lorem ipsum dolor sit amet consectetur adipisicing elit. Nostrum, quisquam.
                    Quibusdam, quidem. Commodi, sequi. Lorem ipsum dolor sit amet consectetur
                    adipisicing elit. Lorem ipsum dolor sit amet consectetur adipisicing elit.
                    Nesciunt, magni.
                </p>
            </div>
            <div class="contact-form">
                <form>
                    <div class="form-row">
                        <input type="text" placeholder="Prénom*">
                        <input type="text" placeholder="Nom de famille*">
                    </div>
                    <div class="form-row">
                        <input type="email" placeholder="Email*">
                        <input type="text" placeholder="Numéro de Téléphone*">
                    </div>
                    <textarea placeholder="Message*"></textarea>
                    <button type="submit" class="send-message-button">Envoyer un Message</button>
                </form>
            </div>
        </div>
        </section>
    <footer class="footer">
           <div class="footer-logo">
             <img src="http://googleusercontent.com/file_content/0" alt="Logo Super Holding Food">
        </div>
        <p>© 2025 Lift Media. Tous droits réservés.</p>
        <div class="social-icons-footer">
            <a href="#" class="social-icon-circle"><i class="fab fa-facebook-f"></i></a>
            <a href="#" class="social-icon-circle"><i class="fab fa-youtube"></i></a>
            <a href="#" class="social-icon-circle"><i class="fab fa-twitter"></i></a>
            <a href="#" class="social-icon-circle"><i class="fab fa-instagram"></i></a>
            <a href="#" class="social-icon-circle"><i class="fab fa-whatsapp"></i></a>
        </div>
        </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {

            // --- ÉLÉMENTS DU DOM ---
            const orderPopup = document.getElementById('order-popup');
            const orderForm = document.getElementById('order-form');
            const orderPopupName = document.getElementById('popup-product-name');
            const orderPopupImage = document.getElementById('popup-product-image');
            const unitPriceSpan = document.getElementById('unit-price');
            const totalPriceSpan = document.getElementById('total-price');
            const quantityInput = document.getElementById('quantity');
            const tableSelect = document.getElementById('table');
            const hiddenProductId = document.getElementById('popup-product-id');
            const orderButtons = document.querySelectorAll('.order-button');
            const closeButtons = document.querySelectorAll('.close-button');

            const cartPopup = document.getElementById('cart-popup');
            const cartItemsContainer = document.getElementById('cart-items-container');
            const cartTotalPriceSpan = document.getElementById('cart-total-price');
            const headerCartIcon = document.getElementById('cart-icon');
            const cartItemCountSpan = document.getElementById('cart-item-count');
            const cartIcons = document.querySelectorAll('.cart-icon');
            const validateCartButton = document.querySelector('.validate-cart-button');
            const cartTableSelect = document.getElementById('cart-table');

            let selectedProduct = {};

            // --- FONCTIONS DE GESTION DES POP-UPS ---
            function openOrderPopup(product) {
                selectedProduct = product;
                orderPopupName.textContent = product.name;
                orderPopupImage.src = product.image;
                unitPriceSpan.textContent = `$${parseFloat(product.price).toFixed(2)}`;
                hiddenProductId.value = product.id;
                quantityInput.value = 1;
                updateTotalPrice();
                orderPopup.style.display = 'flex';
            }

            function closeAllPopups() {
                orderPopup.style.display = 'none';
                cartPopup.style.display = 'none';
            }

            // --- FONCTIONS DE GESTION DU PANIER ---
            function updateCartCount() {
                fetch('get_cart_count.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            cartItemCountSpan.textContent = data.total_items;
                        }
                    })
                    .catch(error => console.error('Erreur de récupération du panier:', error));
            }

           function updateTotalPrice() {
    // 1. Récupérer le prix unitaire en enlevant le '$' et en le convertissant en nombre
    const unitPriceText = unitPriceSpan.textContent;
    const unitPrice = parseFloat(unitPriceText.replace('$', ''));
    
    const quantity = parseInt(quantityInput.value);
    const totalPrice = unitPrice * quantity;
    
    // 2. Afficher le prix total au bon format
    totalPriceSpan.textContent = `$${totalPrice.toFixed(2)}`;
}

function showCartContent() {
    fetch('get_cart_content.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cartItemsContainer.innerHTML = '';
                if (data.cart_content.length > 0) {
                    data.cart_content.forEach(item => {
                        const itemElement = document.createElement('div');
                        itemElement.classList.add('cart-item');
                        
                        // 1. Convertir la chaîne 'price' en nombre pour le calcul
                        const itemPrice = parseFloat(item.price);
                        const totalItemPrice = item.quantity * itemPrice;

                        itemElement.innerHTML = `
                            <h4>${item.name}</h4>
                            <p>Quantité: ${item.quantity}</p>
                            <p>Prix: $${totalItemPrice.toFixed(2)}</p>
                        `;
                        cartItemsContainer.appendChild(itemElement);
                    });
                    // Le prix total du panier est correctement formaté par le PHP
                    cartTotalPriceSpan.textContent = `$${data.total_price}`;
                } else {
                    cartItemsContainer.innerHTML = '<p>Votre panier est vide.</p>';
                    cartTotalPriceSpan.textContent = '$0.00';
                }
                cartPopup.style.display = 'flex';
            } else {
                alert('Impossible de récupérer le contenu du panier.');
            }
        });
}

// Assurez-vous d'ajouter un écouteur d'événement pour mettre à jour le prix total
// en cas de changement de quantité
quantityInput.addEventListener('input', updateTotalPrice);

            // --- GESTIONNAIRES D'ÉVÉNEMENTS ---
            // Au clic sur "Order Now"
            orderButtons.forEach(button => {
                button.addEventListener('click', (e) => {
                    const productDetails = {
                        id: e.target.dataset.productId,
                        name: e.target.dataset.productName,
                        price: e.target.dataset.productPrice,
                        image: e.target.dataset.productImage
                    };
                    openOrderPopup(productDetails);
                });
            });

            // Au clic sur le sac dans la carte produit
            cartIcons.forEach(icon => {
                icon.addEventListener('click', (e) => {
                    const productId = e.target.dataset.productId;
                    const formData = new FormData();
                    formData.append('product_id', productId);
                    formData.append('quantity', 1);

                    fetch('add_to_cart.php', { method: 'POST', body: formData })
                        .then(response => response.json())
                        .then(data => {
                            alert(data.message);
                            if (data.success) {
                                updateCartCount();
                            }
                        })
                        .catch(error => alert('Une erreur est survenue lors de l\'ajout au panier.'));
                });
            });

            // Au clic sur l'icône du panier en haut du header
            headerCartIcon.addEventListener('click', showCartContent);

            // Mise à jour du prix total lors du changement de la quantité
            quantityInput.addEventListener('input', updateTotalPrice);

            // Fermeture des pop-ups
            closeButtons.forEach(button => {
                button.addEventListener('click', closeAllPopups);
            });

            // Soumission du formulaire de commande (pop-up "Order Now")
            orderForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const quantity = quantityInput.value;
                const tableId = tableSelect.value;
                const productId = hiddenProductId.value;

                if (!tableId) {
                    alert("Veuillez sélectionner une table.");
                    return;
                }

                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', quantity);
                formData.append('table_id', tableId);
                // 3. Envoyer l'ID de l'utilisateur avec la commande
                formData.append('user_id', '<?php echo $_SESSION['user_id']; ?>');

                fetch('add_single_order.php', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message);
                        if (data.success) {
                            closeAllPopups();
                            updateCartCount();
                            window.location.reload();
                        }
                    })
                    .catch(error => alert('Erreur lors de la commande.'));
            });

            // Soumission du formulaire de validation du panier (pop-up du panier)
            validateCartButton.addEventListener('click', () => {
                const tableId = cartTableSelect.value;
                if (!tableId) {
                    alert('Veuillez sélectionner une table pour valider la commande.');
                    return;
                }

                const formData = new FormData();
                formData.append('table_id', tableId);
                // 3. Envoyer l'ID de l'utilisateur avec la commande
                formData.append('user_id', '<?php echo $_SESSION['user_id']; ?>');


                fetch('process_order.php', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message);
                        if (data.success) {
                            closeAllPopups();
                            updateCartCount();
                            window.location.reload();
                        }
                    })
                    .catch(error => alert('Erreur lors de la validation du panier.'));
            });

            // Initialisation
            updateCartCount();
        });
    </script>
</body>
</html>