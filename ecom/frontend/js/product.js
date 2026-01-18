// Configuration
const API_BASE_URL = 'http://localhost/proj/backend';

// Variables globales
let currentProduct = null;
let relatedProducts = [];

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const productId = urlParams.get('id');
    
    if (productId) {
        loadProductDetails(productId);
    } else {
        showError('ID du produit manquant');
    }
});

// Charger les détails du produit
async function loadProductDetails(productId) {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/ProductController.php?action=getById&id=${productId}`);
        const data = await response.json();
        
        if (data.success && data.product) {
            currentProduct = data.product;
            displayProductDetails(currentProduct);
            loadRelatedProducts(currentProduct.categorie, productId);
        } else {
            throw new Error(data.message || 'Produit non trouvé');
        }
    } catch (error) {
        console.error('Erreur lors du chargement du produit:', error);
        showError('Erreur lors du chargement du produit');
    }
}

// Afficher les détails du produit
function displayProductDetails(product) {
    const productContent = document.getElementById('productContent');
    const categoryElement = document.getElementById('product-category');
    
    if (categoryElement) {
        categoryElement.textContent = product.categorie;
    }
    
    const finalPrice = calculateFinalPrice(product.prix, product.reduction);
    
    productContent.innerHTML = `
        <div class="product-detail-container">
            <div class="product-images">
                <div class="main-image">
                    <img src="${product.image || 'assets/images/placeholder.jpg'}" alt="${product.nom}" id="mainImage">
                </div>
                <div class="image-thumbnails">
                    <img src="${product.image || 'assets/images/placeholder.jpg'}" alt="${product.nom}" class="thumbnail active" onclick="changeMainImage(this.src)">
                </div>
            </div>
            
            <div class="product-info">
                <div class="product-header">
                    <h1 class="product-title">${product.nom}</h1>
                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="rating-text">(4.8) - 24 avis</span>
                    </div>
                </div>
                
                <div class="product-artisan">
                    <i class="fas fa-user"></i>
                    <span>Artisan: <strong>${product.artisan_nom}</strong></span>
                </div>
                
                <div class="product-category">
                    <i class="fas fa-tag"></i>
                    <span>Catégorie: <strong>${product.categorie}</strong></span>
                </div>
                
                <div class="product-price-section">
                    <div class="price-container">
                        <span class="current-price">${formatPrice(finalPrice)}</span>
                        ${product.reduction > 0 ? 
                            `<span class="old-price">${formatPrice(product.prix)}</span>
                             <span class="discount-badge">-${product.reduction}%</span>` : ''
                        }
                    </div>
                </div>
                
                <div class="product-description">
                    <h3>Description</h3>
                    <p>${product.description || 'Aucune description disponible.'}</p>
                </div>
                
                <div class="product-specifications">
                    <h3>Caractéristiques</h3>
                    <ul>
                        <li><strong>Matériau:</strong> ${product.materiau || 'Non spécifié'}</li>
                        <li><strong>Dimensions:</strong> ${product.dimensions || 'Non spécifiées'}</li>
                        <li><strong>Poids:</strong> ${product.poids || 'Non spécifié'}</li>
                        <li><strong>Couleur:</strong> ${product.couleur || 'Non spécifiée'}</li>
                    </ul>
                </div>
                
                <div class="product-actions">
                    <div class="quantity-selector">
                        <label for="quantity">Quantité:</label>
                        <div class="quantity-controls">
                            <button type="button" onclick="decreaseQuantity()">-</button>
                            <input type="number" id="quantity" value="1" min="1" max="10">
                            <button type="button" onclick="increaseQuantity()">+</button>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <button class="btn btn-primary btn-large" onclick="addToCart()">
                            <i class="fas fa-shopping-cart"></i>
                            Ajouter au panier
                        </button>
                        <button class="btn btn-secondary btn-large" onclick="buyNow()">
                            <i class="fas fa-bolt"></i>
                            Acheter maintenant
                        </button>
                    </div>
                </div>
                
                <div class="product-shipping">
                    <div class="shipping-info">
                        <i class="fas fa-truck"></i>
                        <div>
                            <strong>Livraison gratuite</strong>
                            <p>Livraison dans tout le Cameroun</p>
                        </div>
                    </div>
                    <div class="shipping-info">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <strong>Garantie qualité</strong>
                            <p>Produit artisanal authentique</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Charger les produits similaires
async function loadRelatedProducts(category, excludeId) {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/ProductController.php?action=getByCategory&category=${encodeURIComponent(category)}&exclude=${excludeId}&limit=4`);
        const data = await response.json();
        
        if (data.success && data.products) {
            relatedProducts = data.products;
            displayRelatedProducts(relatedProducts);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des produits similaires:', error);
    }
}

// Afficher les produits similaires
function displayRelatedProducts(products) {
    const relatedProductsContainer = document.getElementById('relatedProducts');
    
    if (products.length === 0) {
        relatedProductsContainer.innerHTML = '<p>Aucun produit similaire trouvé.</p>';
        return;
    }
    
    const productsHTML = products.map(product => `
        <div class="product-card">
            <img src="${product.image || 'assets/images/placeholder.jpg'}" alt="${product.nom}" class="product-image">
            <div class="product-info">
                <h3 class="product-title">${product.nom}</h3>
                <p class="product-artisan">Par ${product.artisan_nom}</p>
                <div class="product-price">
                    ${formatPrice(calculateFinalPrice(product.prix, product.reduction))}
                </div>
                <a href="product.html?id=${product.id}" class="btn btn-primary">Voir détails</a>
            </div>
        </div>
    `).join('');
    
    relatedProductsContainer.innerHTML = productsHTML;
}

// Changer l'image principale
function changeMainImage(imageSrc) {
    const mainImage = document.getElementById('mainImage');
    if (mainImage) {
        mainImage.src = imageSrc;
    }
    
    // Mettre à jour les miniatures actives
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    event.target.classList.add('active');
}

// Gestion de la quantité
function increaseQuantity() {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    if (currentValue < 10) {
        quantityInput.value = currentValue + 1;
    }
}

function decreaseQuantity() {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    if (currentValue > 1) {
        quantityInput.value = currentValue - 1;
    }
}

// Ajouter au panier
async function addToCart() {
    if (!currentProduct) return;
    
    const quantity = parseInt(document.getElementById('quantity').value);
    
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/ProductController.php?action=addToCart`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: currentProduct.id,
                quantity: quantity
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Produit ajouté au panier !', 'success');
        } else {
            throw new Error(data.message || 'Erreur lors de l\'ajout au panier');
        }
    } catch (error) {
        console.error('Erreur lors de l\'ajout au panier:', error);
        showNotification('Erreur lors de l\'ajout au panier', 'error');
    }
}

// Acheter maintenant
function buyNow() {
    if (!currentProduct) return;
    
    const quantity = parseInt(document.getElementById('quantity').value);
    
    // Rediriger vers la page de commande avec les paramètres
    const params = new URLSearchParams({
        product_id: currentProduct.id,
        quantity: quantity
    });
    
    window.location.href = `checkout.html?${params.toString()}`;
}

// Calculer le prix final avec réduction
function calculateFinalPrice(price, discount) {
    if (discount > 0) {
        return price * (1 - discount / 100);
    }
    return price;
}

// Formater le prix
function formatPrice(price) {
    return new Intl.NumberFormat('fr-CM', {
        style: 'currency',
        currency: 'XAF'
    }).format(price);
}

// Afficher une erreur
function showError(message) {
    const productContent = document.getElementById('productContent');
    productContent.innerHTML = `
        <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>Erreur</h3>
            <p>${message}</p>
            <a href="index.html" class="btn btn-primary">Retour à l'accueil</a>
        </div>
    `;
}

// Afficher une notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            if (document.body.contains(notification)) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 3000);
}
