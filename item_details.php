<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("La connexion à la base de données a échoué : " . $conn->connect_error);
}

$item = null;
$message = "";

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $item_id = intval($_GET['id']);


    $stmt = $conn->prepare("SELECT id, name, description, price, image_path, category, rating, reviews_count FROM products WHERE id = ?");
    
    if ($stmt === false) {
        $message = "Erreur lors de la préparation de la requête : " . $conn->error;
    } else {
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $item = $result->fetch_assoc();
        } else {
            $message = "Désolé, le produit avec l'ID " . htmlspecialchars($item_id) . " n'a pas été trouvé.";
        }
        $stmt->close();
    }
} else {
    $message = "Aucun produit spécifié. Veuillez sélectionner un produit depuis le menu.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de l'Article <?php echo $item ? " - " . htmlspecialchars($item['name']) : ""; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/item_details.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        .error-message {
            color: #c0392b;
            font-size: 1.2em;
            text-align: center;
            padding: 20px;
            background-color: #fce6e6;
            border: 1px solid #c0392b;
            border-radius: 5px;
            margin: 20px auto;
            max-width: 600px;
        }
        .info-message {
            color: #2c3e50;
            font-size: 1.2em;
            text-align: center;
            padding: 20px;
            background-color: #ecf0f1;
            border: 1px solid #bdc3c7;
            border-radius: 5px;
            margin: 20px auto;
            max-width: 600px;
        }

        /* Styles pour l'évaluation interactive */
        .interactive-rating .fas, .interactive-rating .far {
            cursor: pointer;
            color: #ccc; /* Gris par défaut pour les étoiles vides */
            transition: color 0.2s;
        }
        .interactive-rating .fas {
            color: #ffc107; /* Or pour les étoiles remplies */
        }
        .interactive-rating .fas:hover,
        .interactive-rating .fas.hover-active,
        .interactive-rating .far:hover,
        .interactive-rating .far.hover-active {
            color: #ffdb58; /* Or plus clair au survol */
        }
        .interactive-rating {
            margin-top: 10px;
            text-align: center;
        }

        /* NOUVEAU CSS pour l'icône du panier */
        .cart-icon-container {
            position: relative;
            cursor: pointer;
        }
        .cart-item-count {
            position: absolute;
            top: -5px;
            right: -10px;
            background-color: #e67e22; /* Couleur d'accentuation */
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.75em;
            font-weight: bold;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
    <header class="header header-small">
        <div class="top-bar">
            <div class="logo">
                <img src="http://googleusercontent.com/file_content/0" alt="Super Holding Food Logo">
            </div>
            <nav class="main-nav">
                <ul class="nav-links">
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="menu.php" class="active">Menu</a></li>
                    <li><a href="#">Contactez-nous</a></li>
                    <li><a href="#">À propos de nous</a></li>
                    <li><a href="blog.php">Blog</a></li>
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
        <div class="hero-section hero-section-small">
            <h1>Détails de l'Article</h1>
            <div class="decorative-line">
                <span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span>
            </div>
        </div>
    </header>

    <main class="item-details-page-content">
        <?php if ($item): ?>
            <section class="item-presentation">
                <div class="main-item-image">
                    <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                </div>
                <div class="item-info">
                    <h2><?php echo htmlspecialchars($item['name']); ?></h2>
                    <p class="item-description">
                        <?php echo nl2br(htmlspecialchars($item['description'])); ?>
                    </p>
                    <div class="item-quantity-price">
                        <div class="quantity-selector">
                            <button id="decreaseQuantity">-</button>
                            <span id="itemQuantity">1</span>
                            <button id="increaseQuantity">+</button>
                        </div>
                        <p class="price">$<span id="itemPrice"><?php echo htmlspecialchars(number_format($item['price'], 2, ',', ' ')); ?></span></p>
                        <div class="rating" id="staticRatingDisplay">
                            <?php
                            $full_stars = floor($item['rating']);
                            $half_star = ($item['rating'] - $full_stars) >= 0.5 ? 1 : 0;
                            $empty_stars = 5 - $full_stars - $half_star;

                            for ($i = 0; $i < $full_stars; $i++) {
                                echo '<i class="fas fa-star"></i>';
                            }
                            if ($half_star) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            }
                            for ($i = 0; $i < $empty_stars; $i++) {
                                echo '<i class="far fa-star"></i>';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="item-actions">
                        <button class="order-button">Commander Maintenant</button>
                        <button class="add-to-cart-button" id="addToCartButton" data-product-id="<?php echo htmlspecialchars($item['id']); ?>">
                            Ajouter au Panier
                        </button>
                    </div>
                </div>
            </section>

            <section class="benefits-section">
                <h2>Quels sont les avantages de cet aliment ?</h2>
                <div class="benefit-block">
                    <h3>Riche en Protéines</h3>
                    <p>Le poulet grillé fournit des protéines maigres, qui aident à construire et réparer les muscles et vous gardent rassasié plus longtemps.</p>
                </div>
                <div class="benefit-block">
                    <h3>Bonne Source de Fibres</h3>
                    <p>La laitue romaine et les autres légumes ajoutent des fibres, qui favorisent la digestion et aident à contrôler la glycémie.</p>
                </div>
                <div class="benefit-block">
                    <h3>Riche en Vitamines & Minéraux</h3>
                    <p>Contient de la Vitamine A, de la Vitamine C, du Calcium et du Fer, notamment grâce à la laitue et au fromage Parmesan.</p>
                </div>
                <div class="benefit-block">
                    <h3>Bonnes Graisses</h3>
                    <p>La vinaigrette et le fromage contiennent des graisses, qui aident à absorber les nutriments et à fournir de l'énergie. (Remarque : à consommer avec modération si vous surveillez les calories.)</p>
                </div>
                <div class="benefit-block">
                    <h3>Option Faible en Glucides (si les créations sont limitées)</h3>
                    <p>Idéal pour les régimes céto, faibles en glucides ou céto-compatibles.</p>
                </div>
                <div class="benefit-block">
                    <h3>Repas Rapide & Équilibré</h3>
                    <p>Offre un bon équilibre de protéines, de légumes et de graisses - idéal pour le déjeuner ou le dîner !</p>
                </div>
            </section>

            <section class="customer-reviews-section">
                <h2>Avis des Clients</h2>
                <div class="reviews-summary">
                    <div class="average-rating">
                        <p><span id="averageRatingDisplay"><?php echo htmlspecialchars($item['rating']); ?></span> <span>/ 5 (<span id="reviewsCountDisplay"><?php echo htmlspecialchars(number_format($item['reviews_count'], 0, ',', ' ')); ?></span> Avis)</span></p>
                    </div>
                    <div class="rating-breakdown">
                        <div class="star-row">
                            <span>5 <i class="fas fa-star"></i></span>
                            <div class="progress-bar-container"><div class="progress-bar" id="progressBar5" style="width: 100%;"></div></div>
                            <span id="starCount5">200</span>
                        </div>
                        <div class="star-row">
                            <span>4 <i class="fas fa-star"></i></span>
                            <div class="progress-bar-container"><div class="progress-bar" id="progressBar4" style="width: 80%;"></div></div>
                            <span id="starCount4">100</span>
                        </div>
                        <div class="star-row">
                            <span>3 <i class="fas fa-star"></i></span>
                            <div class="progress-bar-container"><div class="progress-bar" id="progressBar3" style="width: 40%;"></div></div>
                            <span id="starCount3">50</span>
                        </div>
                        <div class="star-row">
                            <span>2 <i class="fas fa-star"></i></span>
                            <div class="progress-bar-container"><div class="progress-bar" id="progressBar2" style="width: 10%;"></div></div>
                            <span id="starCount2">10</span>
                        </div>
                        <div class="star-row">
                            <span>1 <i class="fas fa-star"></i></span>
                            <div class="progress-bar-container"><div class="progress-bar" id="progressBar1" style="width: 2%;"></div></div>
                            <span id="starCount1">2</span>
                        </div>
                    </div>
                </div>

                <h3>Donnez votre avis sur cet article :</h3>
                <div class="interactive-rating" id="userRating">
                    <i class="far fa-star" data-value="1"></i>
                    <i class="far fa-star" data-value="2"></i>
                    <i class="far fa-star" data-value="3"></i>
                    <i class="far fa-star" data-value="4"></i>
                    <i class="far fa-star" data-value="5"></i>
                    <span id="ratingValue" style="margin-left: 10px;">0/5</span>
                </div>
                <textarea id="reviewText" placeholder="Écrivez votre avis ici..." style="width: 100%; height: 100px; padding: 10px; margin-top: 10px; border-radius: 5px; border: 1px solid #ccc; box-sizing: border-box;"></textarea>
                <button id="submitReview" style="margin-top: 10px; padding: 10px 20px; background-color: #e67e22; color: white; border: none; border-radius: 5px; cursor: pointer;">Soumettre mon Avis</button>

                <div class="review-filters">
                    <button class="filter-button active">Les plus Avisés <i class="fas fa-chevron-down"></i></button>
                    <button class="filter-button">Tous les Avis <i class="fas fa-chevron-down"></i></button>
                    <button class="filter-button">Avec Médias <i class="fas fa-chevron-down"></i></button>
                </div>

                <div class="individual-reviews" id="dynamicReviews">
                    <p style="text-align: center; padding: 20px;">Chargement des avis...</p>
                </div>
            </section>
        <?php else: ?>
            <section class="item-presentation" style="text-align: center; padding: 50px;">
                <p class="error-message"><?php echo htmlspecialchars($message); ?></p>
                <p>Veuillez retourner à la page <a href="index.php" style="color: #e67e22; text-decoration: underline;">d'accueil</a> ou à votre page de menu pour sélectionner un article.</p>
            </section>
        <?php endif; ?>
    </main>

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

    // SÉLECTION DES ÉLÉMENTS DU DOM
    // ------------------------------------
    const decreaseButton = document.getElementById('decreaseQuantity');
    const increaseButton = document.getElementById('increaseQuantity');
    const quantitySpan = document.getElementById('itemQuantity');
    const priceSpan = document.getElementById('itemPrice');
    const addToCartButton = document.getElementById('addToCartButton');
    const cartItemCountSpan = document.getElementById('cart-item-count');
    const userRatingContainer = document.getElementById('userRating');
    const stars = userRatingContainer ? userRatingContainer.querySelectorAll('.far, .fas') : [];
    const ratingValueSpan = document.getElementById('ratingValue');
    const submitReviewButton = document.getElementById('submitReview');
    const reviewTextarea = document.getElementById('reviewText');
    const dynamicReviewsContainer = document.getElementById('dynamicReviews');
    const staticRatingDisplay = document.getElementById('staticRatingDisplay');
    const averageRatingDisplay = document.getElementById('averageRatingDisplay');
    const reviewsCountDisplay = document.getElementById('reviewsCountDisplay');
    const retryReviewsButton = document.getElementById('retryReviewsButton'); // Nouveau bouton de réessai

    let currentQuantity = 1;
    const basePrice = parseFloat("<?php echo $item ? $item['price'] : 0; ?>");
    let selectedRating = 0;


    // GESTION DU SÉLECTEUR DE QUANTITÉ ET DU PRIX
    // ------------------------------------
    function formatPrice(price) {
        return `$${price.toFixed(2).replace('.', ',')}`;
    }

    function updatePriceDisplay() {
        const newPrice = (basePrice * currentQuantity);
        priceSpan.textContent = formatPrice(newPrice);
    }

    if (decreaseButton && increaseButton && quantitySpan && priceSpan) {
        decreaseButton.addEventListener('click', () => {
            if (currentQuantity > 1) {
                currentQuantity--;
                quantitySpan.textContent = currentQuantity;
                updatePriceDisplay();
            }
        });

        increaseButton.addEventListener('click', () => {
            currentQuantity++;
            quantitySpan.textContent = currentQuantity;
            updatePriceDisplay();
        });
    }

    updatePriceDisplay();


    // GESTION DU PANIER
    // ------------------------------------
    function updateCartCount() {
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cartItemCountSpan.textContent = data.total_items;
                }
            })
            .catch(error => console.error('Erreur lors de la récupération du panier:', error));
    }

    if (addToCartButton) {
        addToCartButton.addEventListener('click', () => {
            const productId = addToCartButton.dataset.productId;
            const quantity = parseInt(quantitySpan.textContent);

            if (productId && quantity > 0) {
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', quantity);

                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        updateCartCount();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur lors de la requête fetch:', error);
                    alert('Une erreur est survenue. Veuillez réessayer.');
                });
            }
        });
    }


    // GESTION DES AVIS ET ÉTOILES
    // ------------------------------------
    function generateStarHtml(rating) {
        let starsHtml = '';
        const fullStars = Math.floor(rating);
        const halfStar = (rating - fullStars) >= 0.5;
        const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);

        for (let i = 0; i < fullStars; i++) {
            starsHtml += '<i class="fas fa-star"></i>';
        }
        if (halfStar) {
            starsHtml += '<i class="fas fa-star-half-alt"></i>';
        }
        for (let i = 0; i < emptyStars; i++) {
            starsHtml += '<i class="far fa-star"></i>';
        }
        return starsHtml;
    }

    function updateStarBreakdown(starBreakdown, totalReviews) {
        for (let i = 1; i <= 5; i++) {
            const count = starBreakdown[i] || 0;
            const percentage = totalReviews > 0 ? (count / totalReviews) * 100 : 0;
            const progressBar = document.getElementById(`progressBar${i}`);
            const starCountSpan = document.getElementById(`starCount${i}`);
            if (progressBar) progressBar.style.width = `${percentage.toFixed(0)}%`;
            if (starCountSpan) starCountSpan.textContent = count;
        }
    }

    function loadDynamicReviews() {
        if (!dynamicReviewsContainer) return;
        const itemId = <?php echo $item ? $item['id'] : 'null'; ?>;
        if (!itemId) {
            dynamicReviewsContainer.innerHTML = '<p style="text-align: center; padding: 20px;">ID d\'article introuvable.</p>';
            return;
        }

        // Affichage d'un état de chargement
        dynamicReviewsContainer.innerHTML = '<p style="text-align: center; padding: 20px;">Chargement des avis... ⏳</p>';

        fetch(`get_reviews.php?item_id=${itemId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Erreur réseau : ${response.statusText}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const reviews = data.reviews;
                    dynamicReviewsContainer.innerHTML = '';
                    
                    if (reviews.length > 0) {
                        reviews.forEach(review => {
                            const reviewHtml = `
                                <div class="review-item">
                                    <div class="review-header">
                                        <img src="${review.user_avatar || 'https://via.placeholder.com/50x50?text=User'}" alt="Avatar Utilisateur">
                                        <div class="reviewer-info">
                                            <h4>${review.user_name || 'Anonyme'}</h4>
                                            <div class="rating star-small">
                                                ${generateStarHtml(review.rating)}
                                            </div>
                                        </div>
                                        <span class="review-date">${review.date || ''}</span>
                                    </div>
                                    <p class="review-text">${review.review_text || 'Aucun commentaire.'}</p>
                                    <div class="review-media">
                                        ${review.media && review.media.length > 0 ? review.media.map(media => `<img src="${media}" alt="Média Avis">`).join('') : ''}
                                    </div>
                                </div>
                            `;
                            dynamicReviewsContainer.innerHTML += reviewHtml;
                        });
                    } else {
                        dynamicReviewsContainer.innerHTML = '<p style="text-align: center; padding: 20px;">Aucun avis pour cet article pour le moment. 📝</p>';
                    }

                    if (averageRatingDisplay && reviewsCountDisplay) {
                        averageRatingDisplay.textContent = data.item_rating.toFixed(1);
                        reviewsCountDisplay.textContent = data.item_reviews_count;
                    }
                    if (staticRatingDisplay) {
                        staticRatingDisplay.innerHTML = generateStarHtml(data.item_rating);
                    }
                    updateStarBreakdown(data.star_breakdown, data.item_reviews_count);

                } else {
                    // Le serveur a répondu, mais avec une erreur logique
                    showErrorAndRetry(data.message);
                    console.error('Erreur du serveur lors du chargement des avis:', data.message);
                }
            })
            .catch(error => {
                // Problème de connexion ou de parsing JSON
                showErrorAndRetry(`Erreur de connexion : ${error.message}`);
                console.error('Erreur lors du chargement des avis :', error);
            });
    }

    function showErrorAndRetry(message) {
        dynamicReviewsContainer.innerHTML = `
            <div class="reviews-error-container" style="text-align: center; padding: 20px;">
                <p style="color: red;">Erreur lors du chargement des avis : ${message}</p>
                <p>Veuillez vérifier votre connexion internet et réessayer.</p>
                <button id="retryReviewsButton" class="btn btn-primary" style="margin-top: 10px;">Réessayer</button>
            </div>
        `;
        const retryButton = document.getElementById('retryReviewsButton');
        if (retryButton) {
            retryButton.addEventListener('click', loadDynamicReviews);
        }
    }


    if (userRatingContainer && submitReviewButton) {
        stars.forEach(star => {
            star.addEventListener('mouseover', () => {
                const value = parseInt(star.dataset.value);
                stars.forEach(s => {
                    if (parseInt(s.dataset.value) <= value) {
                        s.classList.add('fas', 'hover-active');
                        s.classList.remove('far');
                    } else {
                        s.classList.remove('fas', 'hover-active');
                        s.classList.add('far');
                    }
                });
            });

            star.addEventListener('mouseout', () => {
                stars.forEach(s => {
                    s.classList.remove('fas', 'hover-active');
                    s.classList.add('far');
                    if (parseInt(s.dataset.value) <= selectedRating) {
                        s.classList.add('fas');
                        s.classList.remove('far');
                    }
                });
            });

            star.addEventListener('click', () => {
                selectedRating = parseInt(star.dataset.value);
                ratingValueSpan.textContent = `${selectedRating}/5`;
                stars.forEach(s => {
                    if (parseInt(s.dataset.value) <= selectedRating) {
                        s.classList.add('fas');
                        s.classList.remove('far');
                    } else {
                        s.classList.remove('fas');
                        s.classList.add('far');
                    }
                });
            });
        });

        submitReviewButton.addEventListener('click', () => {
            const reviewText = reviewTextarea.value.trim();
            const itemId = <?php echo $item ? $item['id'] : 'null'; ?>;

            if (selectedRating === 0 && reviewText === '') {
                alert('Veuillez sélectionner une note ou écrire un avis avant de soumettre.');
                return;
            }

            fetch('submit_review.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ item_id: itemId, rating: selectedRating, review_text: reviewText })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Merci pour votre avis !');
                    loadDynamicReviews();
                    selectedRating = 0;
                    ratingValueSpan.textContent = "0/5";
                    reviewTextarea.value = "";
                    stars.forEach(s => { s.classList.remove('fas'); s.classList.add('far'); });
                } else {
                    alert('Erreur lors de la soumission de votre avis : ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur lors de la soumission de l\'avis :', error);
                alert('Une erreur est survenue lors de la soumission. Veuillez réessayer.');
            });
        });
    }

    // EXÉCUTION INITIALE
    // ------------------------------------
    updateCartCount();
    loadDynamicReviews();

});
    </script>
</body>
</html>