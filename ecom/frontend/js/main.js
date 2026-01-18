// Configuration
const API_BASE_URL = 'http://localhost/proj/backend';

// État global de l'application
let currentUser = null;
let products = [];
let filteredProducts = [];

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            initializeApp();
            setupEventListeners();
            loadProducts();
            setupCartEventListeners();
        });

// Initialisation de l'application
function initializeApp() {
    // Vérifier si l'utilisateur est connecté
    checkAuthStatus();
    
    // Initialiser les animations
    initializeAnimations();
    
    // Configurer la recherche
    setupSearch();
    
    // Charger le panier
    loadCartCount();
}

// Vérifier le statut d'authentification
async function checkAuthStatus() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AuthController.php?action=checkAuth`);
        const data = await response.json();
        
        if (data.success && data.user) {
            currentUser = data.user;
            updateAuthUI();
        }
    } catch (error) {
        console.error('Erreur lors de la vérification de l\'authentification:', error);
    }
}

// Mettre à jour l'interface utilisateur selon l'authentification
function updateAuthUI() {
    const userActions = document.getElementById('user-actions');
    const userMenu = document.getElementById('user-menu');
    const userName = document.getElementById('user-name');
    
    if (currentUser) {
        userActions.style.display = 'none';
        userMenu.style.display = 'flex';
        userName.textContent = currentUser.nom;
    } else {
        userActions.style.display = 'flex';
        userMenu.style.display = 'none';
    }
}

// Configuration des événements
function setupEventListeners() {
    // Navigation mobile
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger) {
        hamburger.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });
    }
    
    // Filtres de catégories
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            // Retirer la classe active de tous les boutons
            filterButtons.forEach(b => b.classList.remove('active'));
            // Ajouter la classe active au bouton cliqué
            btn.classList.add('active');
            
            // Filtrer les produits
            const filter = btn.getAttribute('data-filter');
            filterProducts(filter);
        });
    });
    
    // Cartes de catégories
    const categoryCards = document.querySelectorAll('.category-card');
    categoryCards.forEach(card => {
        card.addEventListener('click', () => {
            const category = card.getAttribute('data-category');
            filterProducts(category);
            
            // Mettre à jour le bouton de filtre actif
            const filterBtn = document.querySelector(`[data-filter="${category}"]`);
            if (filterBtn) {
                filterButtons.forEach(b => b.classList.remove('active'));
                filterBtn.classList.add('active');
            }
            
            // Faire défiler vers les produits
            document.getElementById('products').scrollIntoView({ behavior: 'smooth' });
        });
    });
}

// Configuration de la recherche
function setupSearch() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        let searchTimeout;
        
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const query = e.target.value.toLowerCase();
                searchProducts(query);
            }, 300);
        });
    }
}

// Charger les produits
async function loadProducts() {
    const productsGrid = document.getElementById('productsGrid');
    if (!productsGrid) return;
    
    // Afficher le loading
    productsGrid.innerHTML = '<div class="loading"><div class="spinner"></div></div>';
    
    try {
        const response = await fetch(`../get_products_direct.php`);
        const data = await response.json();
        
        if (data.success) {
            products = data.products;
            filteredProducts = [...products];
            displayProducts(filteredProducts);
            console.log('Produits chargés:', products.length);
        } else {
            throw new Error(data.message || 'Erreur lors du chargement des produits');
        }
    } catch (error) {
        console.error('Erreur lors du chargement des produits:', error);
        productsGrid.innerHTML = `
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <p>Erreur lors du chargement des produits. Veuillez réessayer.</p>
            </div>
        `;
    }
}

// Afficher les produits
function displayProducts(productsToShow) {
    const productsGrid = document.getElementById('productsGrid');
    if (!productsGrid) return;
    
    if (productsToShow.length === 0) {
        productsGrid.innerHTML = `
            <div class="no-products">
                <i class="fas fa-search"></i>
                <h3>Aucun produit trouvé</h3>
                <p>Essayez de modifier vos critères de recherche.</p>
            </div>
        `;
        return;
    }
    
    const productsHTML = productsToShow.map(product => `
        <div class="product-card fade-in-up">
            <img src="${product.image || 'assets/images/placeholder.svg'}" alt="${product.nom}" class="product-image">
            <div class="product-info">
                <h3 class="product-title">${product.nom}</h3>
                <p class="product-artisan">Par ${product.artisan_nom}</p>
                <div class="product-price">
                    ${product.reduction > 0 ? 
                        `<span class="old-price">${formatPrice(product.prix)}</span>` : 
                        ''
                    }
                    ${formatPrice(calculateFinalPrice(product.prix, product.reduction))}
                </div>
                <div class="product-actions">
                    <a href="product.html?id=${product.id}" class="btn btn-outline">Voir détails</a>
                    <button class="btn btn-primary" onclick="addToCart(${product.id})">
                        <i class="fas fa-shopping-cart"></i>
                        Ajouter au panier
                    </button>
                </div>
            </div>
        </div>
    `).join('');
    
    productsGrid.innerHTML = productsHTML;
    
    // Ajouter les animations
    const productCards = productsGrid.querySelectorAll('.product-card');
    productCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
    });
}

// Filtrer les produits
function filterProducts(category) {
    if (category === 'all') {
        filteredProducts = [...products];
    } else {
        filteredProducts = products.filter(product => 
            product.categorie.toLowerCase() === category.toLowerCase()
        );
    }
    displayProducts(filteredProducts);
}

// Rechercher des produits
function searchProducts(query) {
    if (!query.trim()) {
        filteredProducts = [...products];
    } else {
        filteredProducts = products.filter(product => 
            product.nom.toLowerCase().includes(query) ||
            product.description.toLowerCase().includes(query) ||
            product.artisan_nom.toLowerCase().includes(query)
        );
    }
    displayProducts(filteredProducts);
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

// Initialiser les animations
function initializeAnimations() {
    // Observer pour les animations au scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
            }
        });
    }, observerOptions);
    
    // Observer les sections
    const sections = document.querySelectorAll('section');
    sections.forEach(section => {
        observer.observe(section);
    });
}

// Fonction de déconnexion
async function logout() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AuthController.php?action=logout`, {
            method: 'POST'
        });
        const data = await response.json();
        
        if (data.success) {
            currentUser = null;
            location.reload();
        }
    } catch (error) {
        console.error('Erreur lors de la déconnexion:', error);
    }
}

// Utilitaires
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
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// Gestion des erreurs globales
window.addEventListener('error', (event) => {
    console.error('Erreur JavaScript:', event.error);
    showNotification('Une erreur est survenue. Veuillez réessayer.', 'error');
});

// Gestion des erreurs de fetch
function handleFetchError(error) {
    console.error('Erreur de requête:', error);
    showNotification('Erreur de connexion. Vérifiez votre connexion internet.', 'error');
}

// Charger le compteur du panier
async function loadCartCount() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/CartController.php?action=get`);
        const data = await response.json();
        
        if (data.success) {
            updateCartCount(data.total_quantity || 0);
        }
    } catch (error) {
        console.error('Erreur lors du chargement du panier:', error);
    }
}

// Mettre à jour le compteur du panier
function updateCartCount(count) {
    const cartCount = document.getElementById('cart-count');
    if (cartCount) {
        cartCount.textContent = count;
    }
}

// Ajouter au panier
async function addToCart(productId) {
    if (!currentUser) {
        showNotification('Veuillez vous connecter pour ajouter des articles au panier', 'error');
        setTimeout(() => {
            window.location.href = 'login.html';
        }, 2000);
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/CartController.php?action=add`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: 1
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Produit ajouté au panier !', 'success');
            updateCartCount(data.cart_count);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Erreur lors de l\'ajout au panier:', error);
        showNotification(error.message || 'Erreur lors de l\'ajout au panier', 'error');
    }
}

// Déconnexion
async function logout() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AuthController.php?action=logout`, {
            method: 'POST'
        });
        const data = await response.json();
        
        if (data.success) {
            currentUser = null;
            location.reload();
        }
    } catch (error) {
        console.error('Erreur lors de la déconnexion:', error);
    }
}

// Configuration des événements pour le panier
function setupCartEventListeners() {
    // Bouton de déconnexion
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', logout);
    }
}

// Export des fonctions pour utilisation globale
window.Artisans237 = {
    loadProducts,
    filterProducts,
    searchProducts,
    addToCart,
    logout,
    showNotification
};
