// Global App State
const state = {
    token: localStorage.getItem('token') || '',
    user: JSON.parse(localStorage.getItem('user')) || null,
    currentView: 'dashboard',
    posCart: [],
    products: [],
    categories: [],
    customers: [],
    suppliers: [],
    salesPagination: { page: 1, pages: 1 },
    productsPagination: { page: 1, pages: 1 }
};

// API Request Helper
async function apiRequest(url, method = 'GET', body = null, isMultipart = false) {
    const headers = {};
    
    if (state.token) {
        headers['Authorization'] = `Bearer ${state.token}`;
    }
    
    let options = { method, headers };
    
    if (body) {
        if (isMultipart) {
            options.body = body; // let browser set content-type for FormData
        } else {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
    }
    
    try {
        const response = await fetch(url, options);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error(`API Error on ${url}:`, error);
        return { status: 'error', message: 'Network request failed' };
    }
}

// Toast Notifications Helper
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    let icon = '🔔';
    if (type === 'success') icon = '✅';
    if (type === 'danger') icon = '❌';
    if (type === 'warning') icon = '⚠️';
    
    toast.innerHTML = `<span>${icon}</span> <span>${message}</span>`;
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// Navigation Router
function navigateTo(viewId) {
    if (!state.token) {
        showAuthView('login');
        return;
    }
    
    // Manage active sidebar item
    document.querySelectorAll('.sidebar-link').forEach(link => {
        if (link.getAttribute('data-view') === viewId) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
    
    // Switch views
    document.querySelectorAll('.view-section').forEach(sec => {
        sec.classList.remove('active');
    });
    
    const activeSection = document.getElementById(`${viewId}-view`);
    if (activeSection) {
        activeSection.classList.add('active');
        state.currentView = viewId;
        
        // Dynamically load data based on view
        loadViewData(viewId);
    }
}

function showAuthView(viewType) {
    document.getElementById('app-section').style.display = 'none';
    document.getElementById('auth-section').style.display = 'flex';
    
    document.getElementById('login-box').style.display = viewType === 'login' ? 'block' : 'none';
    document.getElementById('register-box').style.display = viewType === 'register' ? 'block' : 'none';
    document.getElementById('otp-box').style.display = viewType === 'otp' ? 'block' : 'none';
}

function showDashboardApp() {
    document.getElementById('auth-section').style.display = 'none';
    document.getElementById('app-section').style.display = 'flex';
    
    // Update badge details
    document.getElementById('badge-user-name').innerText = state.user?.name || 'User';
    document.getElementById('badge-user-role').innerText = state.user?.role || 'Staff';
    document.getElementById('avatar-letter').innerText = (state.user?.name || 'U').charAt(0).toUpperCase();
    
    // Hide admin sections for normal users
    if (state.user?.role !== 'admin') {
        document.querySelectorAll('.admin-only').forEach(el => el.style.display = 'none');
    } else {
        document.querySelectorAll('.admin-only').forEach(el => el.style.display = 'block');
    }
    
    navigateTo('dashboard');
}

// Init Function
document.addEventListener('DOMContentLoaded', () => {
    if (state.token && state.user) {
        showDashboardApp();
    } else {
        showAuthView('login');
    }
    
    // Sidebar Links
    document.querySelectorAll('.sidebar-link').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const targetView = link.getAttribute('data-view');
            navigateTo(targetView);
        });
    });
});

// Load View Specific Data
function loadViewData(viewId) {
    switch (viewId) {
        case 'dashboard':
            loadDashboardStats();
            break;
        case 'products':
            loadProductsList();
            loadCategoriesDropdowns();
            break;
        case 'categories':
            loadCategoriesList();
            break;
        case 'pos':
            initPOS();
            break;
        case 'sales':
            loadSalesList();
            break;
        case 'purchases':
            loadPurchasesList();
            loadSuppliersDropdown();
            loadProductsDropdown();
            break;
        case 'customers':
            loadCustomersList();
            break;
        case 'suppliers':
            loadSuppliersList();
            break;
        case 'payments':
            loadPaymentsList();
            break;
        case 'reports':
            loadReports();
            break;
    }
}

// ---------------- AUTH FLOW ----------------

async function handleLogin(e) {
    e.preventDefault();
    const email = document.getElementById('login-email').value;
    const password = document.getElementById('login-password').value;
    
    const res = await apiRequest('modules/auth/login.php', 'POST', { email, password });
    if (res.status === 'success') {
        state.token = res.data.token;
        state.user = res.data.user;
        localStorage.setItem('token', state.token);
        localStorage.setItem('user', JSON.stringify(state.user));
        showToast('Login successful!');
        showDashboardApp();
    } else {
        showToast(res.message || 'Login failed', 'danger');
    }
}

let tempRegisterEmail = '';
async function handleRegister(e) {
    e.preventDefault();
    const name = document.getElementById('reg-name').value;
    const email = document.getElementById('reg-email').value;
    const password = document.getElementById('reg-password').value;
    
    const res = await apiRequest('modules/auth/register.php', 'POST', { name, email, password });
    if (res.status === 'success') {
        tempRegisterEmail = email;
        showToast('OTP sent successfully!');
        showAuthView('otp');
        // Render generated OTP locally in a box in case of SMTP failure
        if (res.data && res.data.otp) {
            document.getElementById('demo-otp-display').style.display = 'block';
            document.getElementById('demo-otp-code').innerText = res.data.otp;
        }
    } else {
        showToast(res.errors ? res.errors.join(', ') : (res.message || 'Registration failed'), 'danger');
    }
}

async function handleVerifyOTP(e) {
    e.preventDefault();
    const otp = document.getElementById('otp-code').value;
    
    const res = await apiRequest('modules/auth/verify_otp.php', 'POST', { email: tempRegisterEmail, otp });
    if (res.status === 'success') {
        showToast('Account verified! Please login.');
        showAuthView('login');
    } else {
        showToast(res.message || 'Verification failed', 'danger');
    }
}

async function handleLogout() {
    await apiRequest('modules/auth/logout.php', 'GET');
    state.token = '';
    state.user = null;
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    showToast('Logged out successfully.');
    showAuthView('login');
}

// ---------------- DASHBOARD MODULE ----------------

async function loadDashboardStats() {
    // If admin, load reports dashboard. If staff, load standard dashboard summary
    const isAdmin = state.user?.role === 'admin';
    const endpoint = isAdmin ? 'modules/reports/dashboard.php' : 'modules/dashboard/summary.php?type=json';
    
    const res = await apiRequest(endpoint, 'GET');
    if (res.status === 'success') {
        const d = res.data;
        if (isAdmin) {
            document.getElementById('stat-total-sales').innerText = `$${d.total_sales.toFixed(2)}`;
            document.getElementById('stat-total-purchases').innerText = `$${d.total_purchases.toFixed(2)}`;
            document.getElementById('stat-profit').innerText = `$${(d.total_sales - d.total_purchases).toFixed(2)}`;
            document.getElementById('stat-available-stock').innerText = d.total_products;
            
            document.getElementById('card-4-title').innerText = 'TOTAL PRODUCTS';
            document.getElementById('card-3-title').innerText = 'NET INCOME';
            document.getElementById('card-2-title').innerText = 'TOTAL PURCHASED';
            
            // Render low stock warning
            document.getElementById('dash-low-stock-count').innerText = d.low_stock_items;
            document.getElementById('dash-low-stock-alert').className = d.low_stock_items > 0 ? 'badge badge-danger' : 'badge badge-success';
        } else {
            // Staff summary response
            document.getElementById('stat-total-sales').innerText = `$${parseFloat(d.sales.total_sales_amount || 0).toFixed(2)}`;
            document.getElementById('stat-total-purchases').innerText = `$${parseFloat(d.purchase.total_purchase_amount || 0).toFixed(2)}`;
            document.getElementById('stat-profit').innerText = `$${parseFloat(d.profit || 0).toFixed(2)}`;
            document.getElementById('stat-available-stock').innerText = d.stock || 0;
            
            document.getElementById('card-4-title').innerText = 'STOCK ITEMS';
            document.getElementById('card-3-title').innerText = 'TOTAL PROFIT';
            document.getElementById('card-2-title').innerText = 'TOTAL PURCHASES';
            
            // Low stock alerts
            document.getElementById('dash-low-stock-count').innerText = d.supplier_due ? `$${parseFloat(d.supplier_due).toFixed(2)}` : '$0';
            document.getElementById('dash-low-stock-alert').innerText = 'SUPPLIER DUE';
            document.getElementById('dash-low-stock-alert').className = 'badge badge-warning';
        }
    }
    
    // Load recent activity (sales list)
    const salesRes = await apiRequest('modules/sales/list.php?limit=5', 'GET');
    const tbody = document.getElementById('recent-sales-tbody');
    tbody.innerHTML = '';
    if (salesRes.status === 'success' && salesRes.data) {
        salesRes.data.forEach(sale => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>#${sale.id}</td>
                <td>$${parseFloat(sale.total).toFixed(2)}</td>
                <td>$${parseFloat(sale.paid).toFixed(2)}</td>
                <td><span class="badge badge-${sale.status === 'paid' ? 'success' : 'warning'}">${sale.status}</span></td>
                <td>${new Date(sale.created_at).toLocaleDateString()}</td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No recent sales</td></tr>';
    }
}

// ---------------- PRODUCTS MODULE ----------------

let currentProductPage = 1;
async function loadProductsList() {
    const search = document.getElementById('prod-search').value;
    const catId = document.getElementById('prod-filter-category').value;
    const status = document.getElementById('prod-filter-status').value;
    
    const res = await apiRequest(`modules/product/list.php?search=${search}&category_id=${catId}&status=${status}&page=${currentProductPage}&limit=10`);
    const tbody = document.getElementById('products-tbody');
    tbody.innerHTML = '';
    
    if (res.status === 'success' && res.data) {
        state.products = res.data;
        res.data.forEach(p => {
            const imgHtml = p.image ? `<img src="uploads/${p.image}" style="width: 40px; height: 40px; border-radius: 4px; object-fit: cover;">` : '<span style="color:var(--text-secondary)">No img</span>';
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${p.id}</td>
                <td>${imgHtml}</td>
                <td><strong>${p.name}</strong></td>
                <td>$${parseFloat(p.price).toFixed(2)}</td>
                <td>${p.quantity}</td>
                <td><code>${p.barcode || 'N/A'}</code></td>
                <td><span class="badge badge-${p.status === 'available' ? 'success' : 'danger'}">${p.status}</span></td>
                <td>
                    <button class="btn btn-secondary btn-sm" onclick="openEditProductModal(${p.id})">Edit</button>
                    <button class="btn btn-success btn-sm admin-only" onclick="openRestockModal(${p.id}, '${p.name}')">Restock</button>
                    <button class="btn btn-danger btn-sm admin-only" onclick="deleteProduct(${p.id})">Delete</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
        
        // Pagination details
        document.getElementById('prod-page-info').innerText = `Page ${res.pagination.page} of ${res.pagination.pages}`;
        document.getElementById('prod-prev-btn').disabled = res.pagination.page === 1;
        document.getElementById('prod-next-btn').disabled = res.pagination.page === res.pagination.pages;
        state.productsPagination = res.pagination;
    } else {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;color:var(--color-danger)">${res.message || 'Failed to load products'}</td></tr>`;
    }
}

function changeProductPage(direction) {
    if (direction === 'prev' && currentProductPage > 1) {
        currentProductPage--;
        loadProductsList();
    } else if (direction === 'next' && currentProductPage < state.productsPagination.pages) {
        currentProductPage++;
        loadProductsList();
    }
}

async function loadCategoriesDropdowns() {
    const res = await apiRequest('modules/category/list.php', 'GET');
    if (res.status === 'success' && res.data) {
        state.categories = res.data;
        const filterDropdown = document.getElementById('prod-filter-category');
        const modalDropdown = document.getElementById('prod-category');
        
        // Preserve first option in filters
        filterDropdown.innerHTML = '<option value="">All Categories</option>';
        modalDropdown.innerHTML = '<option value="">Select Category</option>';
        
        res.data.forEach(cat => {
            filterDropdown.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
            modalDropdown.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
        });
    }
}

function openAddProductModal() {
    document.getElementById('prod-modal-title').innerText = 'Add New Product';
    document.getElementById('prod-form').reset();
    document.getElementById('prod-id').value = '';
    openModal('product-modal');
}

function openEditProductModal(id) {
    const p = state.products.find(prod => prod.id == id);
    if (!p) return;
    
    document.getElementById('prod-modal-title').innerText = 'Edit Product';
    document.getElementById('prod-id').value = p.id;
    document.getElementById('prod-name').value = p.name;
    document.getElementById('prod-category').value = p.category_id;
    document.getElementById('prod-price').value = p.price;
    document.getElementById('prod-min-stock').value = p.min_stock;
    
    openModal('product-modal');
}

async function saveProduct(e) {
    e.preventDefault();
    const id = document.getElementById('prod-id').value;
    const name = document.getElementById('prod-name').value;
    const category_id = document.getElementById('prod-category').value;
    const price = document.getElementById('prod-price').value;
    const min_stock = document.getElementById('prod-min-stock').value;
    const imageInput = document.getElementById('prod-image');
    
    const formData = new FormData();
    if (id) formData.append('id', id);
    formData.append('name', name);
    formData.append('category_id', category_id);
    formData.append('price', price);
    formData.append('min_stock', min_stock);
    if (imageInput.files[0]) {
        formData.append('image', imageInput.files[0]);
    }
    
    const endpoint = id ? 'modules/product/update.php' : 'modules/product/add.php';
    const res = await apiRequest(endpoint, 'POST', formData, true);
    
    if (res.status === 'success') {
        showToast(res.message || 'Product saved successfully!');
        closeModal('product-modal');
        loadProductsList();
    } else {
        showToast(res.errors ? res.errors.join(', ') : (res.message || 'Save failed'), 'danger');
    }
}

function openRestockModal(id, name) {
    document.getElementById('restock-product-id').value = id;
    document.getElementById('restock-product-name').innerText = name;
    document.getElementById('restock-quantity').value = 10;
    openModal('restock-modal');
}

async function submitRestock(e) {
    e.preventDefault();
    const product_id = document.getElementById('restock-product-id').value;
    const quantity = document.getElementById('restock-quantity').value;
    
    const res = await apiRequest('modules/product/restock.php', 'POST', { product_id, quantity });
    if (res.status === 'success') {
        showToast('Restocked successfully!');
        closeModal('restock-modal');
        loadProductsList();
    } else {
        showToast(res.message || 'Restock failed', 'danger');
    }
}

async function deleteProduct(id) {
    if (!confirm('Are you sure you want to delete this product?')) return;
    
    const res = await apiRequest(`modules/product/delete.php?id=${id}`, 'POST');
    if (res.status === 'success') {
        showToast('Product deleted successfully');
        loadProductsList();
    } else {
        showToast(res.errors ? res.errors.join(', ') : 'Delete failed', 'danger');
    }
}

// ---------------- CATEGORIES MODULE ----------------

async function loadCategoriesList() {
    const res = await apiRequest('modules/category/list.php', 'GET');
    const tbody = document.getElementById('categories-tbody');
    tbody.innerHTML = '';
    
    if (res.status === 'success' && res.data) {
        res.data.forEach(cat => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${cat.id}</td>
                <td><strong>${cat.name}</strong></td>
                <td>
                    <button class="btn btn-danger btn-sm admin-only" onclick="deleteCategory(${cat.id})">Delete</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">No categories loaded</td></tr>';
    }
}

async function saveCategory(e) {
    e.preventDefault();
    const name = document.getElementById('cat-name').value;
    
    const res = await apiRequest('modules/category/add.php', 'POST', { name });
    if (res.status === 'success') {
        showToast('Category created successfully!');
        document.getElementById('cat-name').value = '';
        loadCategoriesList();
    } else {
        showToast(res.message || 'Failed to create category', 'danger');
    }
}

async function deleteCategory(id) {
    if (!confirm('Delete this category?')) return;
    const res = await apiRequest(`modules/category/delete.php?id=${id}`, 'POST');
    if (res.status === 'success') {
        showToast('Category deleted');
        loadCategoriesList();
    } else {
        showToast(res.errors ? res.errors.join(', ') : 'Delete failed', 'danger');
    }
}

// ---------------- CUSTOMERS MODULE ----------------

async function loadCustomersList() {
    const res = await apiRequest('modules/customer/list.php', 'GET');
    const tbody = document.getElementById('customers-tbody');
    tbody.innerHTML = '';
    
    if (res.status === 'success' && res.data) {
        state.customers = res.data;
        res.data.forEach(c => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${c.id}</td>
                <td><strong>${c.name}</strong></td>
                <td>${c.phone}</td>
                <td>${c.email}</td>
                <td>${c.address || 'N/A'}</td>
                <td>
                    <button class="btn btn-secondary btn-sm" onclick="openEditCustomerModal(${c.id})">Edit</button>
                    <button class="btn btn-danger btn-sm admin-only" onclick="deleteCustomer(${c.id})">Delete</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No customers found</td></tr>';
    }
}

function openAddCustomerModal() {
    document.getElementById('cust-modal-title').innerText = 'Add Customer';
    document.getElementById('cust-form').reset();
    document.getElementById('cust-id').value = '';
    openModal('customer-modal');
}

function openEditCustomerModal(id) {
    const c = state.customers.find(cust => cust.id == id);
    if (!c) return;
    
    document.getElementById('cust-modal-title').innerText = 'Edit Customer';
    document.getElementById('cust-id').value = c.id;
    document.getElementById('cust-name').value = c.name;
    document.getElementById('cust-phone').value = c.phone;
    document.getElementById('cust-email').value = c.email;
    document.getElementById('cust-address').value = c.address;
    
    openModal('customer-modal');
}

async function saveCustomer(e) {
    e.preventDefault();
    const id = document.getElementById('cust-id').value;
    const name = document.getElementById('cust-name').value;
    const phone = document.getElementById('cust-phone').value;
    const email = document.getElementById('cust-email').value;
    const address = document.getElementById('cust-address').value;
    
    const payload = { name, phone, email, address };
    if (id) payload.id = id;
    
    const endpoint = id ? 'modules/customer/update.php' : 'modules/customer/add.php';
    const res = await apiRequest(endpoint, 'POST', payload);
    
    if (res.status === 'success') {
        showToast('Customer saved successfully!');
        closeModal('customer-modal');
        loadCustomersList();
    } else {
        showToast(res.errors ? res.errors.join(', ') : (res.message || 'Save failed'), 'danger');
    }
}

async function deleteCustomer(id) {
    if (!confirm('Are you sure you want to delete this customer?')) return;
    const res = await apiRequest(`modules/customer/delete.php?id=${id}`, 'POST');
    if (res.status === 'success') {
        showToast('Customer deleted');
        loadCustomersList();
    } else {
        showToast(res.errors ? res.errors.join(', ') : 'Delete failed', 'danger');
    }
}

// ---------------- SUPPLIERS MODULE ----------------

async function loadSuppliersList() {
    const res = await apiRequest('modules/supplier/list.php', 'GET');
    const tbody = document.getElementById('suppliers-tbody');
    tbody.innerHTML = '';
    
    if (res.status === 'success' && res.data) {
        state.suppliers = res.data;
        res.data.forEach(s => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${s.id}</td>
                <td><strong>${s.name}</strong></td>
                <td>${s.phone}</td>
                <td>${s.email}</td>
                <td>
                    <button class="btn btn-secondary btn-sm" onclick="openEditSupplierModal(${s.id})">Edit</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No suppliers found</td></tr>';
    }
}

function openAddSupplierModal() {
    document.getElementById('supplier-modal-title').innerText = 'Add Supplier';
    document.getElementById('supplier-form').reset();
    document.getElementById('supplier-id').value = '';
    openModal('supplier-modal');
}

function openEditSupplierModal(id) {
    const s = state.suppliers.find(sup => sup.id == id);
    if (!s) return;
    
    document.getElementById('supplier-modal-title').innerText = 'Edit Supplier';
    document.getElementById('supplier-id').value = s.id;
    document.getElementById('supplier-name').value = s.name;
    document.getElementById('supplier-phone').value = s.phone;
    document.getElementById('supplier-email').value = s.email;
    
    openModal('supplier-modal');
}

async function saveSupplier(e) {
    e.preventDefault();
    const id = document.getElementById('supplier-id').value;
    const name = document.getElementById('supplier-name').value;
    const phone = document.getElementById('supplier-phone').value;
    const email = document.getElementById('supplier-email').value;
    
    const payload = { name, phone, email };
    if (id) payload.id = id;
    
    const endpoint = id ? 'modules/supplier/update.php' : 'modules/supplier/add.php';
    const res = await apiRequest(endpoint, 'POST', payload);
    
    if (res.status === 'success') {
        showToast('Supplier saved successfully!');
        closeModal('supplier-modal');
        loadSuppliersList();
    } else {
        showToast(res.errors ? res.errors.join(', ') : (res.message || 'Save failed'), 'danger');
    }
}

// ---------------- POS / SALES ENGINE ----------------

async function initPOS() {
    state.posCart = [];
    renderCart();
    
    // Load customers dropdown
    const custRes = await apiRequest('modules/customer/list.php', 'GET');
    const custDropdown = document.getElementById('pos-customer');
    custDropdown.innerHTML = '<option value="">Walk-in Customer</option>';
    if (custRes.status === 'success' && custRes.data) {
        custRes.data.forEach(c => {
            custDropdown.innerHTML += `<option value="${c.id}">${c.name} (${c.phone})</option>`;
        });
    }
    
    // Load products selection dropdown
    const prodRes = await apiRequest('modules/product/list.php?limit=100', 'GET');
    const prodDropdown = document.getElementById('pos-product-select');
    prodDropdown.innerHTML = '<option value="">-- Choose Product --</option>';
    if (prodRes.status === 'success' && prodRes.data) {
        prodRes.data.forEach(p => {
            if (p.quantity > 0) {
                prodDropdown.innerHTML += `<option value="${p.id}">${p.name} - $${parseFloat(p.price).toFixed(2)} (${p.quantity} avail)</option>`;
            }
        });
    }
    
    document.getElementById('pos-barcode-select').innerHTML = '<option value="">-- Select Barcode --</option>';
}

async function handlePOSProductChange() {
    const prodId = document.getElementById('pos-product-select').value;
    const barcodeDropdown = document.getElementById('pos-barcode-select');
    barcodeDropdown.innerHTML = '<option value="">Loading barcodes...</option>';
    
    if (!prodId) {
        barcodeDropdown.innerHTML = '<option value="">-- Select Barcode --</option>';
        return;
    }
    
    const res = await apiRequest(`modules/stock/barcodes.php?product_id=${prodId}`, 'GET');
    barcodeDropdown.innerHTML = '<option value="">-- Select Barcode --</option>';
    
    if (res.status === 'success' && res.barcodes) {
        if (res.barcodes.length === 0) {
            barcodeDropdown.innerHTML = '<option value="">No active barcodes in stock</option>';
        } else {
            res.barcodes.forEach(bc => {
                barcodeDropdown.innerHTML += `<option value="${bc}">${bc}</option>`;
            });
        }
    } else {
        barcodeDropdown.innerHTML = '<option value="">Failed to load barcodes</option>';
    }
}

function addBarcodeToPOSCart() {
    const prodId = document.getElementById('pos-product-select').value;
    const barcode = document.getElementById('pos-barcode-select').value;
    
    if (!prodId || !barcode) {
        showToast('Please select a product and barcode', 'warning');
        return;
    }
    
    // Check duplicate in cart
    if (state.posCart.some(item => item.barcode === barcode)) {
        showToast('Barcode already added to cart', 'warning');
        return;
    }
    
    // Fetch product details to add
    const dropdown = document.getElementById('pos-product-select');
    const name = dropdown.options[dropdown.selectedIndex].text.split(' - ')[0];
    const priceStr = dropdown.options[dropdown.selectedIndex].text.split(' - $')[1].split(' ')[0];
    const price = parseFloat(priceStr);
    
    state.posCart.push({
        product_id: parseInt(prodId),
        name,
        barcode,
        price,
        qty: 1, // POS sells individual barcode items
        gst_percent: 18,
        gst_amount: (price * 18) / 100,
        total: price + ((price * 18) / 100)
    });
    
    showToast('Item added to cart');
    renderCart();
    
    // Reset selections
    document.getElementById('pos-product-select').value = '';
    document.getElementById('pos-barcode-select').innerHTML = '<option value="">-- Select Barcode --</option>';
}

function removeCartItem(index) {
    state.posCart.splice(index, 1);
    renderCart();
}

function renderCart() {
    const tbody = document.getElementById('pos-cart-tbody');
    tbody.innerHTML = '';
    
    let subtotal = 0;
    let gst = 0;
    
    state.posCart.forEach((item, index) => {
        subtotal += item.price;
        gst += item.gst_amount;
        
        const tr = document.createElement('tr');
        tr.className = 'cart-item';
        tr.innerHTML = `
            <td>
                <strong>${item.name}</strong><br>
                <small class="text-secondary">${item.barcode}</small>
            </td>
            <td>$${item.price.toFixed(2)}</td>
            <td>$${item.gst_amount.toFixed(2)} (${item.gst_percent}%)</td>
            <td><strong>$${item.total.toFixed(2)}</strong></td>
            <td>
                <button class="btn btn-danger btn-sm" onclick="removeCartItem(${index})">×</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
    
    const grandTotal = subtotal + gst;
    
    document.getElementById('pos-subtotal').innerText = `$${subtotal.toFixed(2)}`;
    document.getElementById('pos-gst').innerText = `$${gst.toFixed(2)}`;
    document.getElementById('pos-grand-total').innerText = `$${grandTotal.toFixed(2)}`;
    
    // Auto-fill pay amount
    const paidInput = document.getElementById('pos-paid-amount');
    paidInput.value = grandTotal.toFixed(2);
    updatePOSChange();
}

function updatePOSChange() {
    const totalStr = document.getElementById('pos-grand-total').innerText.replace('$', '');
    const grandTotal = parseFloat(totalStr) || 0;
    const paid = parseFloat(document.getElementById('pos-paid-amount').value) || 0;
    
    const balance = grandTotal - paid;
    document.getElementById('pos-balance').innerText = `$${Math.max(0, balance).toFixed(2)}`;
}

async function submitPOSSale() {
    const customer_id = document.getElementById('pos-customer').value;
    const paid = parseFloat(document.getElementById('pos-paid-amount').value) || 0;
    
    if (!customer_id) {
        showToast('Please select a customer first.', 'warning');
        return;
    }
    
    if (state.posCart.length === 0) {
        showToast('POS Cart is empty.', 'warning');
        return;
    }
    
    const items = state.posCart.map(item => ({ barcode: item.barcode }));
    
    const res = await apiRequest('modules/sales/create.php', 'POST', {
        customer_id: parseInt(customer_id),
        paid,
        items
    });
    
    if (res.status === 'success') {
        showToast('Sale completed successfully!');
        const saleId = res.data.sale_id;
        
        // Generate Invoice PDF
        const invRes = await apiRequest(`modules/invoice/generate.php?sale_id=${saleId}`, 'GET');
        if (invRes.status === 'success') {
            showInvoiceModal(invRes.pdf_url);
        } else {
            showToast('Sale saved but invoice PDF generation failed', 'warning');
        }
        
        initPOS(); // clear cart & refresh POS
    } else {
        showToast(res.errors ? res.errors.join(', ') : (res.message || 'POS Checkout failed'), 'danger');
    }
}

function showInvoiceModal(pdfUrl) {
    document.getElementById('invoice-iframe').src = pdfUrl;
    document.getElementById('invoice-download-link').href = pdfUrl;
    openModal('invoice-modal');
}

// ---------------- SALES & PURCHASES LIST ----------------

async function loadSalesList() {
    const res = await apiRequest('modules/sales/list.php', 'GET');
    const tbody = document.getElementById('sales-tbody');
    tbody.innerHTML = '';
    
    if (res.status === 'success' && res.data) {
        res.data.forEach(sale => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>#${sale.id}</td>
                <td>Customer ID: ${sale.customer_id}</td>
                <td>$${parseFloat(sale.total).toFixed(2)}</td>
                <td>$${parseFloat(sale.paid).toFixed(2)}</td>
                <td>$${parseFloat(sale.balance).toFixed(2)}</td>
                <td><span class="badge badge-${sale.status === 'paid' ? 'success' : (sale.status === 'partial' ? 'warning' : 'danger')}">${sale.status}</span></td>
                <td>${new Date(sale.created_at).toLocaleString()}</td>
                <td>
                    <button class="btn btn-secondary btn-sm" onclick="triggerPDFRegen(${sale.id})">Invoice</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No sales records found</td></tr>';
    }
}

async function triggerPDFRegen(saleId) {
    const res = await apiRequest(`modules/invoice/generate.php?sale_id=${saleId}`, 'GET');
    if (res.status === 'success') {
        showInvoiceModal(res.pdf_url);
    } else {
        showToast('Failed to regenerate invoice PDF', 'danger');
    }
}

async function loadPurchasesList() {
    const res = await apiRequest('modules/purchase/list.php', 'GET');
    const tbody = document.getElementById('purchases-tbody');
    tbody.innerHTML = '';
    
    if (res.status === 'success' && res.data) {
        res.data.forEach(p => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>#${p.id}</td>
                <td>Supplier ID: ${p.supplier_id}</td>
                <td>$${parseFloat(p.total).toFixed(2)}</td>
                <td>$${parseFloat(p.paid).toFixed(2)}</td>
                <td>$${parseFloat(p.balance).toFixed(2)}</td>
                <td><span class="badge badge-${p.status === 'paid' ? 'success' : 'warning'}">${p.status}</span></td>
                <td>${new Date(p.created_at).toLocaleString()}</td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No purchases records found</td></tr>';
    }
}

async function loadSuppliersDropdown() {
    const res = await apiRequest('modules/supplier/list.php', 'GET');
    const select = document.getElementById('pur-supplier');
    select.innerHTML = '<option value="">-- Choose Supplier --</option>';
    if (res.status === 'success' && res.data) {
        res.data.forEach(sup => {
            select.innerHTML += `<option value="${sup.id}">${sup.name}</option>`;
        });
    }
}

async function loadProductsDropdown() {
    const res = await apiRequest('modules/product/list.php?limit=100', 'GET');
    const select = document.getElementById('pur-product');
    select.innerHTML = '<option value="">-- Choose Product --</option>';
    if (res.status === 'success' && res.data) {
        res.data.forEach(p => {
            select.innerHTML += `<option value="${p.id}">${p.name} ($${parseFloat(p.price).toFixed(2)})</option>`;
        });
    }
}

async function submitNewPurchase(e) {
    e.preventDefault();
    const supplier_id = document.getElementById('pur-supplier').value;
    const product_id = document.getElementById('pur-product').value;
    const qty = parseInt(document.getElementById('pur-qty').value) || 0;
    const paid = parseFloat(document.getElementById('pur-paid').value) || 0;
    
    if (!supplier_id || !product_id || qty <= 0) {
        showToast('Please verify all purchase fields.', 'warning');
        return;
    }
    
    const items = [{ product_id: parseInt(product_id), qty }];
    
    const res = await apiRequest('modules/purchase/create.php', 'POST', {
        supplier_id: parseInt(supplier_id),
        paid,
        items
    });
    
    if (res.status === 'success') {
        showToast('Purchase stock recorded successfully!');
        document.getElementById('purchase-form').reset();
        loadPurchasesList();
    } else {
        showToast(res.errors ? res.errors.join(', ') : (res.message || 'Failed to create purchase'), 'danger');
    }
}

// ---------------- PAYMENTS MODULE ----------------

async function loadPaymentsList() {
    const res = await apiRequest('modules/payment/history.php', 'GET');
    const tbody = document.getElementById('payments-tbody');
    tbody.innerHTML = '';
    
    if (res.status === 'success' && res.data) {
        res.data.forEach(pay => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>#${pay.id}</td>
                <td>Sale ID: #${pay.sale_id}</td>
                <td>Customer ID: ${pay.customer_id}</td>
                <td><strong>$${parseFloat(pay.amount).toFixed(2)}</strong></td>
                <td><span class="badge badge-success">${pay.method}</span></td>
                <td>${new Date(pay.created_at).toLocaleString()}</td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No payment history found</td></tr>';
    }
    
    // Load sales with balances to pay in dropdown
    const salesRes = await apiRequest('modules/sales/list.php', 'GET');
    const paySelect = document.getElementById('pay-sale-id');
    paySelect.innerHTML = '<option value="">-- Select Balance Sale Invoice --</option>';
    if (salesRes.status === 'success' && salesRes.data) {
        salesRes.data.forEach(s => {
            if (parseFloat(s.balance) > 0) {
                paySelect.innerHTML += `<option value="${s.id}" data-balance="${s.balance}">Invoice #${s.id} - Bal: $${parseFloat(s.balance).toFixed(2)}</option>`;
            }
        });
    }
}

function handlePaySaleChange() {
    const select = document.getElementById('pay-sale-id');
    const option = select.options[select.selectedIndex];
    if (option && option.value) {
        const balance = option.getAttribute('data-balance');
        document.getElementById('pay-amount').value = parseFloat(balance).toFixed(2);
    } else {
        document.getElementById('pay-amount').value = '';
    }
}

async function recordPayment(e) {
    e.preventDefault();
    const sale_id = document.getElementById('pay-sale-id').value;
    const amount = parseFloat(document.getElementById('pay-amount').value) || 0;
    const method = document.getElementById('pay-method').value;
    
    if (!sale_id || amount <= 0) {
        showToast('Please select invoice and valid amount', 'warning');
        return;
    }
    
    const res = await apiRequest('modules/payment/pay.php', 'POST', {
        sale_id: parseInt(sale_id),
        amount,
        method
    });
    
    if (res.status === 'success') {
        showToast('Payment recorded successfully!');
        document.getElementById('payment-record-form').reset();
        loadPaymentsList();
    } else {
        showToast(res.message || 'Payment recording failed', 'danger');
    }
}

// ---------------- REPORTS MODULE ----------------

async function loadReports() {
    // Load stock reports
    const stockRes = await apiRequest('modules/reports/stock_report.php', 'GET');
    const sBody = document.getElementById('report-stock-tbody');
    sBody.innerHTML = '';
    if (stockRes.status === 'success' && stockRes.data) {
        stockRes.data.forEach(stock => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${stock.product_id}</td>
                <td><strong>${stock.product_name}</strong></td>
                <td>${stock.quantity} units</td>
                <td><span class="badge badge-${stock.quantity < 5 ? 'danger' : 'success'}">${stock.quantity < 5 ? 'Low Stock' : 'Good'}</span></td>
            `;
            sBody.appendChild(tr);
        });
    }
    
    // Load sales reports with filters
    triggerSalesReportFilter();
}

async function triggerSalesReportFilter() {
    const from = document.getElementById('rep-from-date').value;
    const to = document.getElementById('rep-to-date').value;
    
    const res = await apiRequest(`modules/reports/sales_report.php?from_date=${from}&to_date=${to}`, 'GET');
    const tbody = document.getElementById('report-sales-tbody');
    tbody.innerHTML = '';
    
    let totalRev = 0;
    
    if (res.status === 'success' && res.data) {
        res.data.forEach(s => {
            totalRev += s.total_amount;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>#${s.sale_id}</td>
                <td>Cust: #${s.customer_id}</td>
                <td><strong>$${s.total_amount.toFixed(2)}</strong></td>
                <td>$${s.paid.toFixed(2)}</td>
                <td>$${s.balance.toFixed(2)}</td>
                <td>${new Date(s.created_at).toLocaleDateString()}</td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No reports for selected date range</td></tr>';
    }
    
    document.getElementById('report-revenue').innerText = `$${totalRev.toFixed(2)}`;
}

// ---------------- MODAL UTILITIES ----------------

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}
