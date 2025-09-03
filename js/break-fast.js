document.addEventListener('DOMContentLoaded', () => {
    // Éléments du panier et du header
    const cartIcons = document.querySelectorAll('.cart-icon');
    const orderButtons = document.querySelectorAll('.order-button');
    const cartItemCountSpan = document.getElementById('cart-item-count');

    // Éléments du pop-up
    const popup = document.getElementById('order-popup');
    const popupImage = document.getElementById('popup-product-image');
    const popupName = document.getElementById('popup-product-name');
    const unitPriceSpan = document.getElementById('unit-price');
    const totalPriceSpan = document.getElementById('total-price');
    const quantityInput = document.getElementById('quantity');
    const tableSelect = document.getElementById('table');
    const orderForm = document.getElementById('order-form');
    const hiddenProductId = document.getElementById('popup-product-id');
    const closeButton = document.querySelector('.close-button');


    let selectedProduct = {};

    // Fonction pour mettre à jour le compteur du panier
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

    // Fonction pour ouvrir le pop-up (déclenché par "Order Now")
    function openPopup(product) {
        selectedProduct = product;
        
        popupImage.src = product.image;
        popupImage.alt = product.name;
        popupName.textContent = product.name;
        unitPriceSpan.textContent = `$${parseFloat(product.price).toFixed(2)}`;
        // Assurez-vous que l'élément hiddenProductId existe dans votre HTML
        // et qu'il est correctement ciblé
        hiddenProductId.value = product.id;

        quantityInput.value = 1;
        updateTotalPrice();
        
        popup.style.display = 'flex';
    }

    // Fonction pour fermer le pop-up
    function closePopup() {
        popup.style.display = 'none';
    }

    // Fonction pour mettre à jour le prix total en fonction de la quantité
    function updateTotalPrice() {
        const unitPrice = parseFloat(selectedProduct.price);
        const quantity = parseInt(quantityInput.value);
        const totalPrice = unitPrice * quantity;
        totalPriceSpan.textContent = `$${totalPrice.toFixed(2)}`;
    }

    // Fonction pour ajouter un produit au panier via une requête AJAX (déclenché par l'icône de panier)
    function addToCart(productId) {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', 1); // Toujours 1 pour un ajout direct
        formData.append('table_id', ''); // Pas de table pour cette action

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
            console.error('Erreur lors de l\'ajout au panier:', error);
            alert('Une erreur est survenue lors de l\'ajout au panier. Veuillez réessayer.');
        });
    }

    // Initialisation du compteur au chargement
    updateCartCount();

    /* --- Écouteurs d'événements pour les deux actions --- */

    // 1. Bouton "Order Now" : Ouvre le pop-up
    orderButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            const menuItem = e.target.closest('.menu-item');
            const productId = menuItem.querySelector('.cart-icon').dataset.productId;
            const productName = menuItem.querySelector('h3').textContent;
            // Assurez-vous que le prix est correctement extrait du paragraphe
            const productPriceText = menuItem.querySelector('p').textContent;
            const productPrice = productPriceText.replace('$', '').replace(',', '.');
            const productImage = menuItem.querySelector('img').src;

            const productDetails = {
                id: productId,
                name: productName,
                price: productPrice,
                image: productImage
            };

            openPopup(productDetails);
        });
    });

    // 2. Icône de panier : Ajoute directement le produit au panier
    cartIcons.forEach(icon => {
        icon.addEventListener('click', (e) => {
            const productId = e.target.dataset.productId;
            addToCart(productId);
        });
    });
    
    // Écouteur pour la quantité dans le pop-up
    quantityInput.addEventListener('input', updateTotalPrice);

    // Écouteur pour la soumission du formulaire dans le pop-up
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
        
        fetch('process_order.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closePopup();
                updateCartCount();
            } else {
                alert(data.message);
            }
        })
        .catch(error => {
            console.error('Erreur lors de la requête fetch:', error);
            alert('Une erreur est survenue lors de la commande. Veuillez réessayer.');
        });
    });
    // Ajoutez un écouteur d'événement pour le bouton de fermeture
    closeButton.addEventListener('click', closePopup);
});