// Configuration
const API_BASE_URL = 'http://localhost/proj/backend';

// Variables globales
let currentUser = null;
let currentSection = 'dashboard';
let users = [];
let vendors = [];
let products = [];
let orders = [];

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
            if (currentUser.role !== 'admin') {
                window.location.href = 'index.html';
                return;
            }
            loadDashboardData();
        } else {
            window.location.href = 'login.html';
        }
    } catch (error) {
        console.error('Erreur lors de la vérification de l\'authentification:', error);
        window.location.href = 'login.html';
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
            case 'users':
                loadUsers();
                break;
            case 'vendors':
                loadVendors();
                break;
            case 'products':
                loadProducts();
                break;
            case 'orders':
                loadOrders();
                break;
            case 'reports':
                loadReports();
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
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=getStats`);
        const data = await response.json();
        
        if (data.success && data.stats) {
            updateStats(data.stats);
            console.log('Statistiques mises à jour:', data.stats);
        } else {
            console.error('Erreur API:', data.message || 'Erreur inconnue');
            showNotification(data.message || 'Une erreur est survenue lors du chargement des statistiques', 'error');
        }
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        showNotification('Erreur de connexion. Vérifiez votre connexion internet.', 'error');
    }
}

// Mettre à jour les statistiques
function updateStats(stats) {
    if (document.getElementById('total-users')) {
        document.getElementById('total-users').textContent = stats.total_users || 0;
    }
    if (document.getElementById('total-vendors')) {
        document.getElementById('total-vendors').textContent = stats.total_vendors || 0;
    }
    if (document.getElementById('total-products')) {
        document.getElementById('total-products').textContent = stats.total_products || 0;
    }
    if (document.getElementById('total-orders')) {
        document.getElementById('total-orders').textContent = stats.total_orders || 0;
    }
    if (document.getElementById('total-revenue')) {
        document.getElementById('total-revenue').textContent = formatPrice(stats.total_revenue || 0);
    }
    if (document.getElementById('growth-rate')) {
        document.getElementById('growth-rate').textContent = `${stats.growth_rate || 0}%`;
    }
    if (document.getElementById('pending-vendors')) {
        document.getElementById('pending-vendors').textContent = stats.pending_vendors || 0;
    }
    if (document.getElementById('pending-orders')) {
        document.getElementById('pending-orders').textContent = stats.pending_orders || 0;
    }
    if (document.getElementById('notifications')) {
        const notif = (stats.pending_vendors || 0) + (stats.pending_orders || 0);
        document.getElementById('notifications').textContent = notif;
    }
    if (document.getElementById('users-count')) {
        document.getElementById('users-count').textContent = stats.total_users || 0;
    }
    if (document.getElementById('vendors-count')) {
        document.getElementById('vendors-count').textContent = stats.total_vendors || 0;
    }
    if (document.getElementById('products-count')) {
        document.getElementById('products-count').textContent = stats.total_products || 0;
    }
    if (document.getElementById('orders-count')) {
        document.getElementById('orders-count').textContent = stats.total_orders || 0;
    }
}

// Charger les utilisateurs
async function loadUsers() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=getUsers`);
        const data = await response.json();
        
        if (data.success) {
            users = data.users;
            displayUsersTable(users);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des utilisateurs:', error);
    }
}

// Afficher le tableau des utilisateurs
function displayUsersTable(usersToShow) {
    const tbody = document.getElementById('users-table-body');
    if (!tbody) return;
    
    if (usersToShow.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem;">Aucun utilisateur trouvé.</td></tr>';
        return;
    }
    
    const rowsHTML = usersToShow.map(user => `
        <tr>
            <td>#${user.id}</td>
            <td>${user.nom}</td>
            <td>${user.email}</td>
            <td><span class="badge badge-info">${user.role}</span></td>
            <td><span class="badge ${getStatusBadge(user.statut)}">${user.statut}</span></td>
            <td>${formatDate(user.date_inscription)}</td>
            <td>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="btn-icon" onclick="toggleUserStatus(${user.id})" title="Changer statut">
                        <i class="fas fa-toggle-${user.statut === 'actif' ? 'on' : 'off'}"></i>
                    </button>
                    <button class="btn-icon btn-danger" onclick="deleteUser(${user.id})" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    tbody.innerHTML = rowsHTML;
}

// Charger les artisans
async function loadVendors() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=getVendors`);
        const data = await response.json();
        
        if (data.success) {
            vendors = data.vendors;
            displayVendorsTable(vendors);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des artisans:', error);
    }
}

// Afficher le tableau des artisans
function displayVendorsTable(vendorsToShow) {
    const tbody = document.getElementById('vendors-table-body');
    if (!tbody) return;
    
    if (vendorsToShow.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem;">Aucun artisan trouvé.</td></tr>';
        return;
    }
    
    const rowsHTML = vendorsToShow.map(vendor => `
        <tr>
            <td>${vendor.nom}</td>
            <td>${vendor.email}</td>
            <td><span class="badge">${vendor.categorie || 'N/A'}</span></td>
            <td>${vendor.total_products || 0}</td>
            <td>${vendor.total_orders || 0}</td>
            <td><span class="badge ${getStatusBadge(vendor.statut)}">${vendor.statut}</span></td>
            <td>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="btn-icon" onclick="toggleVendorStatus(${vendor.id})" title="Changer statut">
                        <i class="fas fa-toggle-${vendor.statut === 'actif' ? 'on' : 'off'}"></i>
                    </button>
                    <button class="btn-icon btn-danger" onclick="deleteVendor(${vendor.id})" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    tbody.innerHTML = rowsHTML;
}

// Charger les produits
async function loadProducts() {
    try {
        const response = await fetch(`../get_products_direct.php`);
        const data = await response.json();
        
        if (data.success) {
            products = data.products;
            displayProductsTable(products);
            console.log('Produits chargés:', products.length);
        } else {
            console.error('Erreur API produits:', data.message);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des produits:', error);
    }
}

// Afficher le tableau des produits
function displayProductsTable(productsToShow) {
    const tbody = document.getElementById('products-table-body');
    if (!tbody) return;
    
    if (productsToShow.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem;">Aucun produit trouvé.</td></tr>';
        return;
    }
    
    const rowsHTML = productsToShow.map(product => `
        <tr>
            <td>
                <img src="${product.image || 'assets/images/placeholder.svg'}" alt="${product.nom}" 
                     style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" 
                     onerror="this.src='assets/images/placeholder.svg'">
            </td>
            <td>${product.nom}</td>
            <td>${product.artisan_nom || 'N/A'}</td>
            <td>${formatPrice(product.prix)}</td>
            <td><span class="badge badge-info">${product.categorie}</span></td>
            <td><span class="badge ${getStatusBadge(product.statut)}">${product.statut}</span></td>
            <td>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="btn-icon" onclick="toggleProductStatus(${product.id})" title="Changer statut">
                        <i class="fas fa-toggle-${product.statut === 'actif' ? 'on' : 'off'}"></i>
                    </button>
                    <button class="btn-icon btn-danger" onclick="deleteProduct(${product.id})" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    tbody.innerHTML = rowsHTML;
}

// Charger les commandes
async function loadOrders() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=getOrders`);
        const data = await response.json();
        
        if (data.success) {
            orders = data.orders;
            displayOrdersTable(orders);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des commandes:', error);
    }
}

// Afficher le tableau des commandes
function displayOrdersTable(ordersToShow) {
    const tbody = document.getElementById('orders-table-body');
    if (!tbody) return;
    
    if (ordersToShow.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 2rem;">Aucune commande trouvée.</td></tr>';
        return;
    }
    
    const rowsHTML = ordersToShow.map(order => `
        <tr>
            <td>#${order.id}</td>
            <td>${order.client_nom || 'N/A'}</td>
            <td>${order.produit_nom || 'N/A'}</td>
            <td>${order.quantite || 0}</td>
            <td>${formatPrice(order.total)}</td>
            <td><span class="badge ${getOrderStatusBadge(order.statut)}">${order.statut}</span></td>
            <td>${formatDate(order.date_commande)}</td>
            <td>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="btn-icon btn-success" onclick="updateOrder(${order.id})" title="Mettre à jour">
                        <i class="fas fa-check"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    tbody.innerHTML = rowsHTML;
}

// Charger les rapports
function loadReports() {
    const container = document.getElementById('reports-content');
    if (!container) return;
    container.innerHTML = '<p style="text-align: center; color: #7F8C8D; padding: 2rem;">Fonctionnalité rapports en développement...</p>';
}

// Charger les paramètres
function loadSettings() {
    const container = document.getElementById('settings-content');
    if (!container) return;
    container.innerHTML = '<p style="text-align: center; color: #7F8C8D; padding: 2rem;">Fonctionnalité paramètres en développement...</p>';
}

// Obtenir la classe badge pour le statut
function getStatusBadge(status) {
    switch(status) {
        case 'actif':
            return 'badge-success';
        case 'en_attente':
            return 'badge-warning';
        case 'suspendu':
        case 'inactif':
            return 'badge-danger';
        default:
            return 'badge-info';
    }
}

// Obtenir la classe badge pour le statut de commande
function getOrderStatusBadge(status) {
    switch(status.toLowerCase()) {
        case 'livre':
        case 'confirme':
            return 'badge-success';
        case 'en_attente':
            return 'badge-warning';
        case 'annule':
            return 'badge-danger';
        default:
            return 'badge-info';
    }
}

// Actions sur les utilisateurs
async function toggleUserStatus(userId) {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=toggleUserStatus`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, status: 'actif' })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Statut mis à jour avec succès', 'success');
            loadUsers();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Erreur:', error);
        showNotification('Erreur lors de la mise à jour', 'error');
    }
}

async function deleteUser(userId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')) return;
    
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=deleteUser&id=${userId}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Utilisateur supprimé', 'success');
            loadUsers();
        }
    } catch (error) {
        showNotification('Erreur lors de la suppression', 'error');
    }
}

// Actions sur les artisans
async function toggleVendorStatus(vendorId) {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=toggleVendorStatus`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ vendor_id: vendorId, status: 'actif' })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Statut mis à jour', 'success');
            loadVendors();
        }
    } catch (error) {
        showNotification('Erreur', 'error');
    }
}

async function deleteVendor(vendorId) {
    if (!confirm('Supprimer cet artisan ?')) return;
    
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=deleteVendor&id=${vendorId}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Artisan supprimé', 'success');
            loadVendors();
        }
    } catch (error) {
        showNotification('Erreur', 'error');
    }
}

// Actions sur les produits
async function toggleProductStatus(productId) {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=toggleProductStatus`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, status: 'actif' })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Statut mis à jour', 'success');
            loadProducts();
        }
    } catch (error) {
        showNotification('Erreur', 'error');
    }
}

async function deleteProduct(productId) {
    if (!confirm('Supprimer ce produit ?')) return;
    
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AdminController.php?action=deleteProduct&id=${productId}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Produit supprimé', 'success');
            loadProducts();
        }
    } catch (error) {
        showNotification('Erreur', 'error');
    }
}

// Actions sur les commandes
async function updateOrder(orderId) {
    showNotification('Fonctionnalité en développement', 'info');
}

// Actualiser les données
function refreshData() {
    loadDashboardData();
    showNotification('Données actualisées', 'success');
}

// Déconnexion
async function logout() {
    try {
        const response = await fetch(`${API_BASE_URL}/controllers/AuthController.php?action=logout`, {
            method: 'POST'
        });
        
        window.location.href = 'index.html';
    } catch (error) {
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
        month: 'short',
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
