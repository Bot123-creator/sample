// ============================================
// PawPOS - Main JavaScript
// ============================================

// Live Clock
function updateClock() {
    const el = document.getElementById('liveClock');
    if (el) {
        const now = new Date();
        el.textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
}
setInterval(updateClock, 1000);
updateClock();

// Sidebar Toggle
const sidebar = document.getElementById('sidebar');
const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
const sidebarToggle = document.getElementById('sidebarToggle');

function toggleSidebar() {
    sidebar?.classList.toggle('collapsed');
    const collapsed = sidebar?.classList.contains('collapsed');
    localStorage.setItem('sidebarCollapsed', collapsed);
}

sidebarToggleBtn?.addEventListener('click', toggleSidebar);
sidebarToggle?.addEventListener('click', toggleSidebar);

// Restore sidebar state
if (localStorage.getItem('sidebarCollapsed') === 'true') {
    sidebar?.classList.add('collapsed');
}
    
// Dark Mode
const darkToggle = document.getElementById('darkToggle');
const html = document.documentElement;

function applyTheme(theme) {
    html.setAttribute('data-theme', theme);
    if (darkToggle) {
        darkToggle.innerHTML = theme === 'dark'
            ? '<i class="fas fa-sun"></i> <span>Light Mode</span>'
            : '<i class="fas fa-moon"></i> <span>Dark Mode</span>';
    }
}

darkToggle?.addEventListener('click', () => {
    const current = html.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    localStorage.setItem('theme', next);
    applyTheme(next);
});

applyTheme(localStorage.getItem('theme') || 'light');

// Auto-dismiss alerts
setTimeout(() => {
    document.querySelectorAll('.alert.fade.show').forEach(el => {
        const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
        bsAlert?.close();
    });
}, 4000);

// Confirm delete
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
        if (!confirm(el.dataset.confirm || 'Are you sure?')) {
            e.preventDefault();
        }
    });
});

// Number format helper
function formatCurrency(amount) {
    return '$' + parseFloat(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Image preview
document.querySelectorAll('.image-upload-input').forEach(input => {
    input.addEventListener('change', function () {
        const preview = document.getElementById(this.dataset.preview);
        if (preview && this.files[0]) {
            preview.src = URL.createObjectURL(this.files[0]);
            preview.style.display = 'block';
        }
    });
});

// ============================================
// POS System Logic
// ============================================
let cart = [];
let taxRate = parseFloat(document.getElementById('tax-rate')?.value || 12);
let discount = 0;

function addToCart(product) {
    const existing = cart.find(i => i.product_id === product.id);
    if (existing) {
        if (existing.quantity >= product.stock) {
            showToast('Not enough stock!', 'warning');
            return;
        }
        existing.quantity++;
    } else {
        if (product.stock <= 0) { showToast('Out of stock!', 'danger'); return; }
        cart.push({
            product_id: product.id,
            product_name: product.name,
            barcode: product.barcode,
            cost_price: parseFloat(product.cost_price),
            selling_price: parseFloat(product.selling_price),
            stock: parseInt(product.stock),
            quantity: 1,
        });
    }
    renderCart();
    showToast(`${product.name} added to cart`, 'success');
}

function removeFromCart(productId) {
    cart = cart.filter(i => i.product_id !== productId);
    renderCart();
}

function updateQty(productId, delta) {
    const item = cart.find(i => i.product_id === productId);
    if (!item) return;
    const newQty = item.quantity + delta;
    if (newQty <= 0) { removeFromCart(productId); return; }
    if (newQty > item.stock) { showToast('Max stock reached!', 'warning'); return; }
    item.quantity = newQty;
    renderCart();
}

function setQty(productId, qty) {
    qty = parseInt(qty);
    const item = cart.find(i => i.product_id === productId);
    if (!item) return;
    if (qty <= 0) { removeFromCart(productId); return; }
    if (qty > item.stock) { qty = item.stock; showToast('Max stock reached!', 'warning'); }
    item.quantity = qty;
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cart-items');
    const emptyMsg = document.getElementById('cart-empty');
    if (!container) return;

    if (cart.length === 0) {
        container.innerHTML = '';
        if (emptyMsg) emptyMsg.style.display = 'flex';
        updateTotals();
        return;
    }
    if (emptyMsg) emptyMsg.style.display = 'none';

    container.innerHTML = cart.map(item => `
        <div class="cart-item">
            <div class="flex-grow-1">
                <div class="cart-item-name">${escHtml(item.product_name)}</div>
                <div class="cart-item-price">${formatCurrency(item.selling_price)} each</div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button class="qty-btn" onclick="updateQty(${item.product_id}, -1)">−</button>
                <input type="number" class="qty-display form-control form-control-sm text-center"
                    value="${item.quantity}" min="1" max="${item.stock}"
                    onchange="setQty(${item.product_id}, this.value)"
                    style="width:44px;padding:2px;font-size:13px;">
                <button class="qty-btn" onclick="updateQty(${item.product_id}, 1)">+</button>
            </div>
            <div class="ms-2 text-end" style="min-width:64px">
                <div class="fw-bold" style="font-size:13px">${formatCurrency(item.selling_price * item.quantity)}</div>
                <button class="btn btn-sm text-danger p-0" onclick="removeFromCart(${item.product_id})"><i class="fas fa-times"></i></button>
            </div>
        </div>
    `).join('');

    updateTotals();
}

function updateTotals() {
    const subtotal = cart.reduce((s, i) => s + i.selling_price * i.quantity, 0);
    const disc = parseFloat(document.getElementById('discount-input')?.value || 0);
    const discountedSubtotal = Math.max(0, subtotal - disc);
    const taxAmt = discountedSubtotal * (taxRate / 100);
    const total = discountedSubtotal + taxAmt;
    const paid = parseFloat(document.getElementById('amount-paid')?.value || 0);
    const change = Math.max(0, paid - total);

    setText('subtotal-display', formatCurrency(subtotal));
    setText('tax-display', formatCurrency(taxAmt));
    setText('discount-display', formatCurrency(disc));
    setText('total-display', formatCurrency(total));
    setText('change-display', formatCurrency(change));

    // Update hidden fields for form submission
    setVal('subtotal-val', subtotal.toFixed(2));
    setVal('tax-amount-val', taxAmt.toFixed(2));
    setVal('discount-val', disc.toFixed(2));
    setVal('total-val', total.toFixed(2));
    setVal('change-val', change.toFixed(2));
    setVal('cart-data', JSON.stringify(cart));

    const payBtn = document.getElementById('pay-btn');
    if (payBtn) payBtn.disabled != cart.length === 0;
}

function setText(id, val) { const el = document.getElementById(id); if (el) el.textContent = val; }
function setVal(id, val) { const el = document.getElementById(id); if (el) el.value = val; }

document.getElementById('discount-input')?.addEventListener('input', updateTotals);
document.getElementById('amount-paid')?.addEventListener('input', updateTotals);

// Barcode scanner
let barcodeBuffer = '';
let barcodeTimer;
document.addEventListener('keydown', function (e) {
    const activeEl = document.activeElement;
    const isInput = ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeEl?.tagName) && activeEl?.id !== 'barcode-search';
    if (isInput) return;
    
    clearTimeout(barcodeTimer);
    if (e.key === 'Enter' && barcodeBuffer.length > 2) {
        searchByBarcode(barcodeBuffer.trim());
        barcodeBuffer = '';
    } else if (e.key.length === 1) {
        barcodeBuffer += e.key;
        barcodeTimer = setTimeout(() => { barcodeBuffer = ''; }, 100);
    }
});

function searchByBarcode(barcode) {
    const barcodeInput = document.getElementById('barcode-search');
    if (barcodeInput) barcodeInput.value = barcode;
    fetch(`${BASE_URL}/controllers/ProductController.php?action=search_barcode&barcode=${encodeURIComponent(barcode)}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                addToCart(data.product);
                if (barcodeInput) barcodeInput.value = '';
            } else {
                showToast('Product not found: ' + barcode, 'warning');
            }
        }).catch(() => showToast('Error searching barcode', 'danger'));
}

// Product search
let searchTimeout;
document.getElementById('product-search')?.addEventListener('input', function () {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => filterProducts(this.value), 300);
});

function filterProducts(query) {
    const cards = document.querySelectorAll('.product-card');
    query = query.toLowerCase();
    cards.forEach(card => {
        const name = card.dataset.name?.toLowerCase() || '';
        const barcode = card.dataset.barcode?.toLowerCase() || '';
        card.style.display = (name.includes(query) || barcode.includes(query)) ? '' : 'none';
    });
}

// Category filter
document.querySelectorAll('.category-filter-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.category-filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const cat = this.dataset.category;
        document.querySelectorAll('.product-card').forEach(card => {
            card.style.display = (!cat || card.dataset.category === cat) ? '' : 'none';
        });
    });
});

// Clear cart
document.getElementById('clear-cart-btn')?.addEventListener('click', () => {
    if (cart.length && confirm('Clear all items from cart?')) {
        cart = [];
        renderCart();
    }
});

// Quick amounts
document.querySelectorAll('.quick-amount').forEach(btn => {
    btn.addEventListener('click', function () {
        const total = parseFloat(document.getElementById('total-val')?.value || 0);
        const amt = this.dataset.amount;
        const input = document.getElementById('amount-paid');
        if (input) {
            if (amt === 'exact') input.value = total.toFixed(2);
            else input.value = amt;
            updateTotals();
        }
    });
});

// Toast notification
function showToast(msg, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    const id = 'toast-' + Date.now();
    const icons = { success: 'check-circle', danger: 'times-circle', warning: 'exclamation-triangle', info: 'info-circle' };
    const toast = document.createElement('div');
    toast.id = id;
    toast.className = `toast align-items-center text-bg-${type} border-0 show`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body"><i class="fas fa-${icons[type] || 'info-circle'} me-2"></i>${escHtml(msg)}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest('.toast').remove()"></button>
        </div>`;
    toastContainer.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}

function createToastContainer() {
    const c = document.createElement('div');
    c.id = 'toast-container';
    c.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    c.style.zIndex = 9999;
    document.body.appendChild(c);
    return c;
}

function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '';

// Chart.js monthly chart
function renderMonthlySalesChart(labels, data) {
    const ctx = document.getElementById('monthlySalesChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Sales ($)',
                data,
                backgroundColor: 'rgba(108,92,231,0.7)',
                borderColor: '#6c5ce7',
                borderWidth: 2,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => '$' + v.toLocaleString() } }
            }
        }
    });
}

// Print receipt
function printReceipt() {
    const receiptDiv = document.getElementById('receipt-print-area');
    if (!receiptDiv) return;
    const win = window.open('', '_blank', 'width=400,height=600');
    win.document.write(`
        <!DOCTYPE html><html><head><title>Receipt</title>
        <style>
            body { font-family: 'Courier New', monospace; font-size: 12px; padding: 20px; color: #000; }
            .divider { border-top: 1px dashed #333; margin: 6px 0; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            table { width: 100%; border-collapse: collapse; }
            td { padding: 2px 0; }
            .total-row td { font-weight: bold; font-size: 14px; }
            h3 { margin: 0; }
        </style></head><body>
        ${receiptDiv.innerHTML}
        <script>window.onload=()=>{ window.print(); window.close(); }<\/script>
        </body></html>`);
    win.document.close();
}
