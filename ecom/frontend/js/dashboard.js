// Configuration
const API_BASE_URL = 'http://localhost/proj/backend';

// Variables globales
let currentUser = null;
let products = [];
let orders = [];
let currentSection = 'dashboard';

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    checkAuthStatus();
    setupEventListeners();
    updateDate();
});

// Afficher la date actuelle
function updateDate() {
    const dateEl = document.getElementById('current-date');
    if (dateEl) {
        const date = new Date();
        dateEl.textContent = date.toLocaleDateString('fr-FR', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
}

// Vérifier le statut d'authentification
async function checkAuthStatus() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AuthController.php?action=checkAuth`);
        const data = await response.json();
        
        if (data.success && data.user) {
            currentUser = data.user;
            if (currentUser.role !== 'vendeur') {
                window.location.href = 'index.html';
                return;
            }
            displayUserInfo();
            loadDashboardData();
        } else {
            window.location.href = 'login.html';
        }
    } catch (error) {
        console.error('Erreur lors de la vérification de l\'authentification:', error);
        window.location.href = 'login.html';
    }
}

// Afficher les infos utilisateur
function displayUserInfo() {
    if (!currentUser) return;
    
    const userName = document.getElementById('user-name');
    const userEmail = document.getElementById('user-email');
    const userAvatar = document.getElementById('user-avatar');
    
    if (userName) userName.textContent = currentUser.nom;
    if (userEmail) userEmail.textContent = currentUser.email;
    if (userAvatar) {
        const initials = currentUser.nom.substring(0, 2).toUpperCase();
        userAvatar.textContent = initials;
    }
}

// Configuration des événements
function setupEventListeners() {
    // Navigation sidebar
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a[data-section]');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const section = link.getAttribute('data-section');
            showSection(section);
            
            // Mettre à jour l'état actif
            sidebarLinks.forEach(l => l.classList.remove('active'));
            link.classList.add('active');
        });
    });
    
    // Bouton logout
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            logout();
        });
    }
    
    // Formulaire de produit
    const productForm = document.getElementById('productForm');
    if (productForm) {
        productForm.addEventListener('submit', handleProductSubmit);
    }
    
    // Fermer modal en cliquant en dehors
    const modal = document.getElementById('productModal');
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
    }
}

// Afficher une section
function showSection(sectionName) {
    // Masquer toutes les sections
    const sections = document.querySelectorAll('.dashboard-section');
    sections.forEach(section => {
        section.classList.add('hidden');
    });
    
    // Afficher la section demandée
    const targetSection = document.getElementById(`${sectionName}-section`);
    if (targetSection) {
        targetSection.classList.remove('hidden');
        currentSection = sectionName;
        
        // Charger les données de la section
        switch(sectionName) {
            case 'dashboard':
                loadDashboardData();
                break;
            case 'products':
                loadProducts();
                break;
            case 'orders':
                loadOrders();
                break;
            case 'analytics':
                loadAnalytics();
                break;
            case 'settings':
                loadSettings();
                break;
        }
    }
}

// Charger les données du tableau de bord
async function loadDashboardData() {
    try {
        // Charger les statistiques
        const statsResponse = await fetch(`${API_BASE_URL}/controllers/VendorController.php?action=getStats`);
        const statsData = await statsResponse.json();
        
        if (statsData.success) {
            updateStats(statsData.stats);
        }
        
        // Charger les produits récents
        if (currentUser && currentUser.id) {
            const productsResponse = await fetch(`${API_BASE_URL}/controllers/ProductController.php?action=getByVendor&vendor_id=${currentUser.id}&limit=6`);
            const productsData = await productsResponse.json();
            
            if (productsData.success) {
                displayRecentProducts(productsData.products);
            }
        }
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        showNotification('Erreur lors du chargement des données', 'error');
    }
}

// Mettre à jour les statistiques
function updateStats(stats) {
    if (document.getElementById('total-products')) {
        document.getElementById('total-products').textContent = stats.total_products || 0;
    }
    if (document.getElementById('total-orders')) {
        document.getElementById('total-orders').textContent = stats.total_orders || 0;
    }
    if (document.getElementById('total-revenue')) {
        document.getElementById('total-revenue').textContent = formatPrice(stats.total_revenue || 0);
    }
    if (document.getElementById('pending-orders')) {
        document.getElementById('pending-orders').textContent = stats.pending_orders || 0;
    }
    if (document.getElementById('products-count')) {
        document.getElementById('products-count').textContent = stats.total_products || 0;
    }
    if (document.getElementById('orders-count')) {
        document.getElementById('orders-count').textContent = stats.total_orders || 0;
    }
}

// Afficher les produits récents
function displayRecentProducts(products) {
    const container = document.getElementById('recent-products');
    if (!container) return;
    
    if (products.length === 0) {
        container.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #7F8C8D;"><i class="fas fa-box-open" style="font-size: 3rem; margin-bottom: 1rem;"></i><p>Aucun produit trouvé. Ajoutez votre premier produit !</p></div>';
        return;
    }
    
    const productsHTML = products.map(product => `
        <div class="product-card">
            <img src="${product.image || 'assets/images/placeholder.jpg'}" alt="${product.nom}" class="product-card-img" onerror="this.src='assets/images/placeholder.jpg'">
            <div class="product-card-body">
                <h3 class="product-card-title">${product.nom}</h3>
                <p class="product-card-category">${product.categorie}</p>
                <div class="product-card-footer">
                    <div class="product-price">${formatPrice(product.prix)}</div>
                    <div class="product-actions">
                        <button class="btn-icon btn-edit" onclick="editProduct(${product.id})" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-icon btn-delete" onclick="deleteProduct(${product.id})" title="Supprimer">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
    
    container.innerHTML = productsHTML;
}

// Charger les produits
async function loadProducts() {
    try {
        if (!currentUser || !currentUser.id) return;
        
        const response = await fetch(`${API_BASE_URL}/controllers/ProductController.php?action=getByVendor&vendor_id=${currentUser.id}`);
        const data = await response.json();
        
        if (data.success) {
            products = data.products;
            displayProductsList(products);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des produits:', error);
        showNotification('Erreur lors du chargement des produits', 'error');
    }
}

// Afficher la liste des produits
function displayProductsList(products) {
    const container = document.getElementById('products-list');
    if (!container) return;
    
    if (products.length === 0) {
        container.innerHTML = '<div style="text-align: center; padding: 3rem;"><i class="fas fa-box-open" style="font-size: 4rem; color: #BDC3C7; margin-bottom: 1rem;"></i><p style="color: #7F8C8D;">Aucun produit trouvé. Ajoutez votre premier produit !</p></div>';
        return;
    }
    
    const productsHTML = products.map(product => `
        <div class="product-card">
            <img src="${product.image || 'assets/images/placeholder.jpg'}" alt="${product.nom}" class="product-card-img" onerror="this.src='assets/images/placeholder.jpg'">
            <div class="product-card-body">
                <h3 class="product-card-title">${product.nom}</h3>
                <p class="product-card-category">${product.categorie}</p>
                <div class="product-card-footer">
                    <div class="product-price">${formatPrice(product.prix)}</div>
                    <div class="product-actions">
                        <button class="btn-icon btn-edit" onclick="editProduct(${product.id})" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-icon btn-delete" onclick="deleteProduct(${product.id})" title="Supprimer">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
    
    container.innerHTML = productsHTML;
}

// Charger les commandes
async function loadOrders() {
    try {
        if (!currentUser || !currentUser.id) return;
        
        const response = await fetch(`${API_BASE_URL}/controllers/VendorController.php?action=getOrders`);
        const data = await response.json();
        
        if (data.success) {
            orders = data.orders || [];
            displayOrders(orders);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des commandes:', error);
        showNotification('Erreur lors du chargement des commandes', 'error');
    }
}

// Afficher les commandes
function displayOrders(orders) {
    const container = document.getElementById('orders-list');
    if (!container) return;
    
    if (orders.length === 0) {
        container.innerHTML = '<div style="text-align: center; padding: 3rem;"><i class="fas fa-shopping-cart" style="font-size: 4rem; color: #BDC3C7; margin-bottom: 1rem;"></i><p style="color: #7F8C8D;">Aucune commande trouvée.</p></div>';
        return;
    }
    
    // Afficher les commandes avec un format moderne
    const ordersHTML = orders.map(order => `
        <div style="background: #F8F9FA; border: 1px solid #E0E0E0; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                <div>
                    <h3 style="color: #2C3E50; margin-bottom: 0.5rem;">Commande #${order.id}</h3>
                    <p style="color: #7F8C8D; font-size: 0.9rem;">${formatDate(order.date_commande || new Date())}</p>
                </div>
                <span class="badge">${order.statut || 'En attente'}</span>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                <div>
                    <p style="color: #7F8C8D; margin-bottom: 0.3rem;">Client</p>
                    <p style="color: #2C3E50; font-weight: 600;">${order.client_nom || 'N/A'}</p>
                </div>
                <div>
                    <p style="color: #7F8C8D; margin-bottom: 0.3rem;">Produit</p>
                    <p style="color: #2C3E50; font-weight: 600;">${order.produit_nom || 'N/A'}</p>
                </div>
                <div>
                    <p style="color: #7F8C8D; margin-bottom: 0.3rem;">Quantité</p>
                    <p style="color: #2C3E50; font-weight: 600;">${order.quantite || 0}</p>
                </div>
                <div>
                    <p style="color: #7F8C8D; margin-bottom: 0.3rem;">Total</p>
                    <p style="color: #FF6600; font-weight: 700; font-size: 1.2rem;">${formatPrice(order.total || 0)}</p>
                </div>
            </div>
        </div>
    `).join('');
    
    container.innerHTML = ordersHTML;
}

// Charger les analytics
function loadAnalytics() {
    const container = document.getElementById('analytics-content');
    if (!container) return;
    container.innerHTML = '<p style="text-align: center; color: #7F8C8D; padding: 2rem;">Fonctionnalité Analytics en cours de développement...</p>';
}

// Charger les paramètres
function loadSettings() {
    const container = document.getElementById('settings-content');
    if (!container) return;
    container.innerHTML = '<p style="text-align: center; color: #7F8C8D; padding: 2rem;">Fonctionnalité Paramètres en cours de développement...</p>';
}

// Afficher le modal d'ajout de produit
function showAddProductModal() {
    const modal = document.getElementById('productModal');
    const form = document.getElementById('productForm');
    const title = document.getElementById('modal-title');
    
    if (!modal || !form || !title) {
        console.error('Modal elements not found');
        return;
    }
    
    title.textContent = 'Ajouter un produit';
    form.reset();
    form.removeAttribute('data-edit-id');
    modal.classList.add('show');
}

// Fermer le modal
function closeModal() {
    const modal = document.getElementById('productModal');
    if (modal) {
        modal.classList.remove('show');
    }
}

// Gestion de la soumission du formulaire de produit
async function handleProductSubmit(event) {
    event.preventDefault();
    
    if (!currentUser || !currentUser.id) {
        showNotification('Erreur: Utilisateur non authentifié', 'error');
        return;
    }
    
    const form = event.target;
    const formData = new FormData(form);
    
    // Ajouter vendeur_id pour que le backend puisse vérifier les permissions
    formData.append('vendeur_id', currentUser.id);
    
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/ProductController.php?action=create`, {
            method: 'POST',
            body: formData  // Envoyer FormData directement pour gérer les fichiers
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Produit ajouté avec succès !', 'success');
            closeModal();
            form.reset();
            await loadProducts();
            await loadDashboardData();
        } else {
            throw new Error(data.message || 'Erreur lors de l\'ajout du produit');
        }
    } catch (error) {
        console.error('Erreur lors de l\'ajout du produit:', error);
        showNotification(error.message || 'Erreur lors de l\'ajout du produit', 'error');
    }
}

// Modifier un produit
function editProduct(productId) {
    const product = products.find(p => p.id === productId);
    if (!product) {
        showNotification('Produit non trouvé', 'error');
        return;
    }
    
    const modal = document.getElementById('productModal');
    const form = document.getElementById('productForm');
    const title = document.getElementById('modal-title');
    
    if (!modal || !form || !title) return;
    
    title.textContent = 'Modifier le produit';
    form.setAttribute('data-edit-id', productId);
    
    // Remplir le formulaire
    document.getElementById('product-name').value = product.nom || '';
    document.getElementById('product-price').value = product.prix || '';
    document.getElementById('product-category').value = product.categorie || '';
    document.getElementById('product-discount').value = product.reduction || 0;
    document.getElementById('product-description').value = product.description || '';
    
    modal.classList.add('show');
}

// Supprimer un produit
async function deleteProduct(productId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/ProductController.php?action=delete&id=${productId}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Produit supprimé avec succès !', 'success');
            await loadProducts();
            await loadDashboardData();
        } else {
            throw new Error(data.message || 'Erreur lors de la suppression du produit');
        }
    } catch (error) {
        console.error('Erreur lors de la suppression du produit:', error);
        showNotification(error.message || 'Erreur lors de la suppression du produit', 'error');
    }
}

// Déconnexion
async function logout() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AuthController.php?action=logout`, {
            method: 'POST'
        });
        
        const data = await response.json();
        
        // Rediriger vers la page d'accueil dans tous les cas
        window.location.href = 'index.html';
    } catch (error) {
        console.error('Erreur lors de la déconnexion:', error);
        // Rediriger même en cas d'erreur
        window.location.href = 'index.html';
    }
}

// Formater le prix
function formatPrice(price) {
    return new Intl.NumberFormat('fr-CM', {
        style: 'currency',
        currency: 'XAF'
    }).format(price);
}

// Formater la date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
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
