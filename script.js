let usersData = [];
let adsData = [];
let sellersData = [];
let currenciesData = [];
let bmsData = [];
let viasData = [];
let filteredAdsData = [];
let totalServerRows = 0;
let totalServerBudget = 0;
let currentSortField = '';
let currentSortOrder = '';

const setting_colors = {
    // 'active': 'background-color: #d1f8ebff; color: #000000;',
    // 'paused': 'background-color: var(--warning); color: #fff;',
    // 'inactive': 'background-color: var(--gray); color: #fff;',
}

document.addEventListener('DOMContentLoaded', () => {
    const SUPABASE_URL = 'https://izgcldbedsjclzeiqkwa.supabase.co'
    const SUPABASE_KEY = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Iml6Z2NsZGJlZHNqY2x6ZWlxa3dhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzMxNzQyNTYsImV4cCI6MjA4ODc1MDI1Nn0.CKa_rrt-CKa895nORcWVsD-bfmeJx6PAVOF2EsWyuJ4'
    const supabaseClient = supabase.createClient(SUPABASE_URL, SUPABASE_KEY)

    // 2. Khởi tạo Channel
    const channel = supabaseClient.channel('room-chat')

    // 3. Lắng nghe tin nhắn (Broadcast)
    channel
        .on('broadcast', { event: 'shout' }, (payload) => {
            console.log(payload);

            filteredAdsData = filteredAdsData.map(ad => {
                if (ad.id === payload.payload.id) {
                    return payload.payload;
                }
                return ad;
            })

            renderAds();
        })
        .subscribe()
});

function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;

    let icon = 'fa-circle-check';
    if (type === 'error') icon = 'fa-circle-xmark';
    if (type === 'warning') icon = 'fa-triangle-exclamation';
    if (type === 'info') icon = 'fa-circle-info';

    toast.innerHTML = `
        <div class="toast-icon"><i class="fa-solid ${icon}"></i></div>
        <div class="toast-message">${message}</div>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('fade-out');
        setTimeout(() => {
            if (toast.parentNode) toast.remove();
        }, 300);
    }, 4000);
}

function updateSelect2(id, data) {
    const el = $(`#${id}`);
    if (!el.length) return;
    const curVal = el.val();
    let options = '<option></option>';
    options += data.map(item => `<option value="${item.id}">${item.text}</option>`).join('');
    el.html(options).val(curVal).trigger('change.select2');
}

function updateDatalist(id, data) {
    const el = document.getElementById(id);
    if (!el) return;
    el.innerHTML = data.map(item => `<option value="${item}">`).join('');
}

// Initialize application
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const path = window.location.pathname;
    let page = urlParams.get('page');

    if (!page) {
        if (path.includes('history.php')) page = 'history';
        else page = 'dashboard';
    }

    if (page === 'profile') {
        fetchProfile();
    } else if (page === 'history') {
        fetchData();
        loadStatusColors();
        // Initialize History specific filters
        $('.select2-filter').select2({
            width: '100%',
            placeholder: 'Tất cả',
            allowClear: true
        });
    } else {
        fetchData();
        loadStatusColors(); // Load status colors on initial data fetch

        // Initialize Select2 for remaining filters
        $('.select2-filter').select2({
            width: '100%',
            placeholder: 'Tất cả',
            allowClear: true
        }).on('change', function () {
            applyAdFilters();
        });

        // Simple text filter for Page
        const filterPage = document.getElementById('filter-page');
        if (filterPage) {
            // filterPage.addEventListener('enter', () => applyAdFilters());
            filterPage.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    applyAdFilters();
                }
            });
        }

        // Search trigger for BM datalist
        const filterBM = document.getElementById('filter-bm');
        if (filterBM) {
            // filterBM.addEventListener('input', () => applyAdFilters());
            filterBM.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    applyAdFilters();
                }
            });
        }

        const filterIDTK = document.getElementById('filter-idtk');
        if (filterIDTK) {
            filterIDTK.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    applyAdFilters();
                }
            });
        }
    }
});

// Fetch DATA from API
async function fetchData() {
    try {
        const response = await fetch('api.php?action=get_data');
        const res = await response.json();
        if (res.success) {
            usersData = res.users || [];
            bmsData = res.bms || [];
            viasData = res.vias || [];
            sellersData = res.sellers || [];
            currenciesData = res.currencies || [];

            // Populate Select2 Filters
            updateSelect2('filter-employee', usersData.map(u => ({ id: u.name, text: u.name })));
            updateDatalist('bm-list', bmsData);
            updateSelect2('filter-seller', sellersData.map(s => ({ id: s.name, text: s.name })));
            updateSelect2('filter-history-seller', sellersData.map(s => ({ id: s.id, text: s.name })));

            renderUsers();
            renderSellersTable(); // Refresh the dedicated management table if visible
            renderCurrencyDatalist();

            const urlParams = new URLSearchParams(window.location.search);
            const path = window.location.pathname;
            let page = urlParams.get('page');
            if (!page && path.includes('history.php')) page = 'history';
            if (!page && path.includes('vias.php')) page = 'vias';

            if (page === 'history') {
                fetchPaymentsHistory();
            } else if (page === 'vias') {
                renderViasTable();
            } else {
                await refreshAllData();
            }
        }
    } catch (e) {
        console.error("Lỗi lấy dữ liệu:", e);
    }
}

async function refreshAllData() {
    await Promise.all([
        fetchAds(),
        fetchStatistics(),
        updateDashboardStats()
    ]);
}

async function fetchAds() {
    const emp = document.getElementById('filter-employee') ? document.getElementById('filter-employee').value : '';
    const bm = document.getElementById('filter-bm') ? document.getElementById('filter-bm').value : '';
    const idtk = document.getElementById('filter-idtk') ? document.getElementById('filter-idtk').value : '';
    const status = document.getElementById('filter-status') ? document.getElementById('filter-status').value : '';
    const page_filter = document.getElementById('filter-page') ? document.getElementById('filter-page').value : '';
    const seller = document.getElementById('filter-seller') ? document.getElementById('filter-seller').value : '';
    const startDate = document.getElementById('filter-start-date') ? document.getElementById('filter-start-date').value : '';
    const endDate = document.getElementById('filter-end-date') ? document.getElementById('filter-end-date').value : '';

    const params = new URLSearchParams({
        action: 'get_ads',
        page: currentPage,
        limit: itemsPerPage,
        emp, bm, idtk, status, page_filter, seller,
        start_date: startDate,
        end_date: endDate,
        sort_by: currentSortField,
        sort_order: currentSortOrder
    });

    try {
        const response = await fetch(`api.php?${params.toString()}`);
        const res = await response.json();
        if (res.success) {
            adsData = res.data || [];
            totalServerRows = res.total_rows || 0;
            totalServerBudget = res.total_budget || 0;
            filteredAdsData = [...adsData];

            renderAds();
            // updateDashboardStats();
            updateSortIcons();
        }
    } catch (e) { console.error("Lỗi fetch ads:", e); }
}

function sortBy(field) {
    if (currentSortField === field) {
        currentSortOrder = (currentSortOrder === 'ASC') ? 'DESC' : 'ASC';
    } else {
        currentSortField = field;
        currentSortOrder = 'ASC';
    }
    fetchData(); // This calls fetchAds and fetchStatistics
}

function updateSortIcons() {
    const table = document.getElementById('ads-table');
    if (!table) return;
    const headers = table.querySelectorAll('th.sortable');
    headers.forEach(th => {
        th.classList.remove('sorted-asc', 'sorted-desc');
        const icon = th.querySelector('i');
        if (icon) icon.className = 'fa-solid fa-sort';

        if (th.getAttribute('onclick') && th.getAttribute('onclick').includes(`'${currentSortField}'`)) {
            th.classList.add(currentSortOrder === 'ASC' ? 'sorted-asc' : 'sorted-desc');
            if (icon) icon.className = `fa-solid fa-sort-${currentSortOrder === 'ASC' ? 'up' : 'down'}`;
        }
    });
}

async function fetchStatistics() {
    const emp = document.getElementById('filter-employee') ? document.getElementById('filter-employee').value : '';
    const seller = document.getElementById('filter-seller') ? document.getElementById('filter-seller').value : '';
    const startDate = document.getElementById('filter-start-date') ? document.getElementById('filter-start-date').value : '';
    const endDate = document.getElementById('filter-end-date') ? document.getElementById('filter-end-date').value : '';
    const bm = document.getElementById('filter-bm') ? document.getElementById('filter-bm').value : '';
    const idtk = document.getElementById('filter-idtk') ? document.getElementById('filter-idtk').value : '';
    const status = document.getElementById('filter-status') ? document.getElementById('filter-status').value : '';
    const page_filter = document.getElementById('filter-page') ? document.getElementById('filter-page').value : '';

    const params = new URLSearchParams({
        action: 'get_statistics',
        emp, seller,
        start_date: startDate,
        end_date: endDate,
        bm, idtk, status, page_filter
    });

    try {
        const response = await fetch(`api.php?${params.toString()}`);
        const res = await response.json();
        if (res.success) {
            const data = res.data;
            const total = data.total_accounts || 0;
            if (document.getElementById('stat-total-bought')) document.getElementById('stat-total-bought').textContent = total;
            if (document.getElementById('stat-total-live')) document.getElementById('stat-total-live').textContent = data.total_live || 0;
            if (document.getElementById('stat-total-die')) document.getElementById('stat-total-die').textContent = data.total_die || 0;
            if (document.getElementById('stat-total-hold')) document.getElementById('stat-total-hold').textContent = data.total_hold || 0;
            if (document.getElementById('stat-total-need')) document.getElementById('stat-total-need').textContent = data.total_need || 0;
            if (document.getElementById('stat-total-backed')) document.getElementById('stat-total-backed').textContent = data.total_backed || 0;
            if (document.getElementById('stat-total-debt')) document.getElementById('stat-total-debt').textContent = data.total_debt || 0;
            if (document.getElementById('stat-total-new')) document.getElementById('stat-total-new').textContent = data.total_new || 0;
            if (document.getElementById('stat-total-using')) document.getElementById('stat-total-using').textContent = data.total_using || 0;
            if (document.getElementById('stat-total-unused')) document.getElementById('stat-total-unused').textContent = data.total_unused || 0;
            if (document.getElementById('stat-total-used')) document.getElementById('stat-total-used').textContent = data.total_used || 0;
            if (document.getElementById('stat-total-spent')) document.getElementById('stat-total-spent').textContent = parseFloat(data.total_spent || 0).toLocaleString();
            if (document.getElementById('stat-total-unpaid')) document.getElementById('stat-total-unpaid').textContent = parseFloat(data.total_unpaid_seller || 0).toLocaleString();
            if (document.getElementById('stat-total-threshold')) document.getElementById('stat-total-threshold').textContent = parseFloat(data.total_threshold || 0).toLocaleString();
        }
    } catch (e) { console.error("Lỗi fetch statistics:", e); }
}

// --- SELLER MANAGEMENT ---

function openSellerModal(id = null) {
    const form = document.getElementById('seller-form');
    form.reset();
    document.getElementById('seller-id').value = '';
    document.getElementById('seller-modal-title').textContent = id ? 'Chỉnh Sửa Seller' : 'Thêm Seller Mới';

    if (id) {
        const seller = sellersData.find(s => s.id == id);
        if (seller) {
            document.getElementById('seller-id').value = seller.id;
            document.getElementById('seller-name').value = seller.name;
        }
    }
    openModal('seller-modal');
}

function renderSellersTable() {
    const tbody = document.getElementById('sellers-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (sellersData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Chưa có dữ liệu seller</td></tr>';
        return;
    }

    sellersData.forEach(s => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${s.id}</td>
            <td>${s.name}</td>
            <td style="color: var(--primary); font-weight: 600;">${formatNumber(s.total_purchase)}</td>
            <td style="color: var(--success); font-weight: 600;">${formatNumber(s.total_paid)}</td>
            <td style="color: var(--danger); font-weight: 600;">${formatNumber(s.total_debt)}</td>
            <td style="text-align: center">
                <button class="btn btn-primary btn-sm" style="padding: 4px 8px; font-size: 12px;" onclick="openPaymentModal(${s.id})" title="Thanh toán"><i class="fa-solid fa-money-bill-transfer"></i></button>
                <button class="btn-icon-only" title="Sửa" onclick="openSellerModal(${s.id})"><i class="fa-solid fa-pen"></i></button>
                <button class="btn-icon-only" style="color: var(--danger)" title="Xóa" onclick="deleteSeller(${s.id})"><i class="fa-solid fa-trash"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function openPaymentModal(sellerId) {
    const seller = sellersData.find(s => s.id == sellerId);
    if (!seller) return;

    document.getElementById('payment-form').reset();
    document.getElementById('payment-seller-id').value = seller.id;
    document.getElementById('payment-seller-name').value = seller.name;
    document.getElementById('payment-date').value = new Date().toLocaleDateString('en-CA')

    openModal('payment-modal');
}

async function savePayment(e) {
    e.preventDefault();
    const seller_id = document.getElementById('payment-seller-id').value;
    const amount = document.getElementById('payment-amount').value.replace(/,/g, '');
    const payment_date = document.getElementById('payment-date').value;
    const note = document.getElementById('payment-note').value;

    try {
        const response = await fetch('api.php?action=save_seller_payment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ seller_id, amount, payment_date, note })
        });
        const res = await response.json();
        if (res.success) {
            showToast("Đã ghi nhận thanh toán thành công");
            closeModal('payment-modal');
            fetchData(); // Refresh data to update debt
        } else {
            showToast(res.error || "Lỗi khi lưu thanh toán", 'error');
        }
    } catch (e) {
        showToast("Lỗi kết nối khi lưu thanh toán", 'error');
    }
}

function editSeller(id, name) {
    // This is now replaced by openSellerModal(id)
    openSellerModal(id);
}

async function saveSeller(e) {
    e.preventDefault();
    const id = document.getElementById('seller-id').value;
    const name = document.getElementById('seller-name').value;

    try {
        const response = await fetch('api.php?action=save_seller', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, name })
        });
        const res = await response.json();
        if (res.success) {
            showToast(id ? "Đã cập nhật seller thành công" : "Đã thêm seller mới thành công");
            closeModal('seller-modal');
            fetchData(); // Refresh sellers list, grid selects, and table
        } else {
            showToast(res.error || "Lỗi khi lưu seller", 'error');
        }
    } catch (e) {
        showToast("Lỗi kết nối khi lưu seller", 'error');
    }
}

async function deleteSeller(id) {
    if (!confirm("Bạn có chắc chắn muốn xóa seller này?")) return;

    try {
        const response = await fetch('api.php?action=delete_seller', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const res = await response.json();
        if (res.success) {
            showToast("Đã xóa seller thành công");
            fetchData();
        } else {
            showToast(res.error || "Lỗi khi xóa seller", 'error');
        }
    } catch (e) {
        showToast("Lỗi kết nối khi xóa seller", 'error');
    }
}

// --- PAYMENT HISTORY ---
let historyCurrentPage = 1;
let historyTotalRows = 0;
const historyItemsPerPage = 20;

async function fetchPaymentsHistory() {
    const seller_id = document.getElementById('filter-history-seller') ? document.getElementById('filter-history-seller').value : '';
    const startDate = document.getElementById('filter-history-start-date') ? document.getElementById('filter-history-start-date').value : '';
    const endDate = document.getElementById('filter-history-end-date') ? document.getElementById('filter-history-end-date').value : '';

    const params = new URLSearchParams({
        action: 'get_payments',
        seller_id,
        start_date: startDate,
        end_date: endDate,
        page: historyCurrentPage,
        limit: historyItemsPerPage
    });

    try {
        const response = await fetch(`api.php?${params.toString()}`);
        const res = await response.json();
        if (res.success) {
            historyTotalRows = res.total_rows || 0;
            renderPaymentsHistoryTable(res.data || []);
            renderHistoryPagination();
        }
    } catch (e) { console.error("Lỗi fetch history:", e); }
}

function renderPaymentsHistoryTable(payments) {
    const tbody = document.getElementById('history-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (payments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Chưa có lịch sử thanh toán</td></tr>';
        return;
    }

    payments.forEach(p => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${p.id}</td>
            <td><strong>${p.seller_name}</strong></td>
            <td style="color: var(--primary); font-weight: 600;">${formatNumber(p.amount)}</td>
            <td>${p.payment_date}</td>
            <td>${p.note || '-'}</td>
            <td style="font-size: 11px; color: var(--text-muted)">${p.created_at}</td>
        `;
        tbody.appendChild(tr);
    });
}

function renderHistoryPagination() {
    const container = document.getElementById('history-pagination');
    if (!container) return;
    container.innerHTML = '';

    const totalPages = Math.ceil(historyTotalRows / historyItemsPerPage);
    if (totalPages <= 1) return;

    // Previous Button
    const prevBtn = document.createElement('button');
    prevBtn.className = 'btn';
    prevBtn.disabled = historyCurrentPage === 1;
    prevBtn.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
    prevBtn.onclick = () => {
        if (historyCurrentPage > 1) {
            historyCurrentPage--;
            fetchPaymentsHistory();
        }
    };
    container.appendChild(prevBtn);

    // Current Page Info
    const pageInfo = document.createElement('span');
    pageInfo.innerText = `Trang ${historyCurrentPage} / ${totalPages}`;
    pageInfo.style.fontWeight = '600';
    pageInfo.style.margin = '0 10px';
    container.appendChild(pageInfo);

    // Next Button
    const nextBtn = document.createElement('button');
    nextBtn.className = 'btn';
    nextBtn.disabled = historyCurrentPage === totalPages;
    nextBtn.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
    nextBtn.onclick = () => {
        if (historyCurrentPage < totalPages) {
            historyCurrentPage++;
            fetchPaymentsHistory();
        }
    };
    container.appendChild(nextBtn);
}

function clearHistoryFilters() {
    const now = new Date();
    if (document.getElementById('filter-history-seller')) $('#filter-history-seller').val('').trigger('change');
    if (document.getElementById('filter-history-start-date')) document.getElementById('filter-history-start-date').value = new Date(now.getFullYear(), now.getMonth(), 1).toLocaleDateString('en-CA');
    if (document.getElementById('filter-history-end-date')) document.getElementById('filter-history-end-date').value = now.toLocaleDateString('en-CA');
    historyCurrentPage = 1;
    fetchPaymentsHistory();
}

// Helpers
function renderCurrencyDatalist() {
    const datalist = document.getElementById('currency-list');
    if (!datalist) return;
    datalist.innerHTML = currenciesData.map(c => `<option value="${c}">`).join('');
}

const formatRole = (role) => {
    if (role == 1) return 'Quản trị viên';
    if (role == 2) return 'Quản lý';
    return 'Người dùng';
};

const formatPlatform = (p) => {
    if (p === 'fb') return 'Facebook Ads';
    if (p === 'gg') return 'Google Ads';
    return 'TikTok Ads';
};

const formatCurrency = (val) => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(val);

const formatNumber = (val) => {
    if (val === null || val === undefined || val === '') return '';
    let value = String(val).replace(/,/g, '');
    let num = parseFloat(value);
    if (isNaN(num)) return val;
    return num.toLocaleString('en-US');
};

const formatNumberInput = (input) => {
    let value = input.value.replace(/,/g, '');
    if (value !== '') {
        let selectionStart = input.selectionStart;
        let oldLength = input.value.length;

        input.value = parseFloat(value).toLocaleString('en-US');

        let newLength = input.value.length;
        selectionStart = selectionStart + (newLength - oldLength);
        input.setSelectionRange(selectionStart, selectionStart);
    }
};

// Status Colors management
let currentStatusColors = {};

async function loadStatusColors() {
    try {
        const response = await fetch('api.php?action=get_status_colors');
        const result = await response.json();
        if (result.success) {
            currentStatusColors = result.colors;
            applyStatusColors(currentStatusColors);
            renderStatusColorsSettings();
        } else {
            console.error('API trả về lỗi khi tải màu:', result.error);
        }
    } catch (e) {
        console.error('Lỗi fetch màu trạng thái:', e);
    }
}

function ensureRgba(color, alpha) {
    if (!color) return `rgba(0,0,0,${alpha})`;
    if (color.startsWith('#')) {
        const r = parseInt(color.slice(1, 3), 16);
        const g = parseInt(color.slice(3, 5), 16);
        const b = parseInt(color.slice(5, 7), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }
    if (color.startsWith('rgb')) {
        if (color.startsWith('rgba')) {
            return color.replace(/[\d.]+\)$/g, `${alpha})`);
        }
        return color.replace('rgb', 'rgba').replace(')', `, ${alpha})`);
    }
    return color;
}

function applyStatusColors(colors) {
    const styleEl = document.getElementById('dynamic-status-colors');
    if (!styleEl) return;

    let css = ':root {\n';
    for (const [status, color] of Object.entries(colors)) {
        const base = color.substring(0, 7);
        css += `  --status-${status}-color: ${base};\n`;
        css += `  --status-${status}-bg: ${ensureRgba(base, 1)};\n`;
        css += `  --status-${status}-hover: ${ensureRgba(base, 0.7)};\n`;
    }
    css += '}';
    styleEl.textContent = css;
}

function renderStatusColorsSettings() {
    const container = document.getElementById('status-colors-form');
    if (!container) {
        console.warn('Không tìm thấy #status-colors-form để render');
        return;
    }

    const statuses = [
        { id: 'new', label: 'New' },
        { id: 'using', label: 'Using' },
        { id: 'live', label: 'Live' },
        { id: 'die', label: 'Die' },
        { id: 'hold', label: 'Hold' },
        { id: 'need', label: 'Need' },
        { id: 'backed', label: 'Backed' },
        { id: 'debt', label: 'Nợ' }
    ];

    // Default fallback colors if currentStatusColors is empty or missing a key
    const defaults = {
        'live': '#10b9810d',
        'die': '#ef44440d',
        'hold': '#f59e0b0d',
        'need': '#3b82f60d',
        'backed': '#6366f10d',
        'debt': '#6b72800d',
        'new': '#e0f2fe',
        'using': '#fef9c3'
    };

    let html = '<div style="display: grid; gap: 16px;">';
    statuses.forEach(s => {
        const currentColor = currentStatusColors[s.id] || defaults[s.id] || '#0000000d';
        const baseColor = currentColor.substring(0, 7);
        const baseColorBg = ensureRgba(baseColor, 1);
        const baseColorHover = ensureRgba(baseColor, 0.7);

        html += `
            <div style="display: flex; align-items: center; gap: 12px; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px;">
                <div style="flex: 1;">
                    <label style="display: block; font-weight: 600; font-size: 13px; margin-bottom: 4px;">${s.label}</label>
                    <input type="color" class="status-color-picker" data-status="${s.id}" value="${baseColor}" oninput="updateStatusColorPreview(this)" style="width: 100%; height: 30px; cursor: pointer;">
                </div>
                <div style="flex: 1;">
                    <label style="display: block; font-weight: 600; font-size: 13px; margin-bottom: 4px;">Màu nền</label>
                    <div class="status-bg-color-preview" style="height: 30px; padding: 4px; font-size: 13px; border-radius: 4px; background: ${baseColorBg}; border: 1px solid #ddd;">Màu nền</div>
                </div>
                <div style="flex: 1;">
                    <label style="display: block; font-weight: 600; font-size: 13px; margin-bottom: 4px;">Màu hover</label>
                    <div class="status-hover-color-preview" style="height: 30px; padding: 4px; font-size: 13px; border-radius: 4px; background: ${baseColorHover}; border: 1px solid #ddd;">Màu hover</div>
                </div>
                
            </div>
        `;
    });
    html += '</div>';
    container.innerHTML = html;
}

window.updateStatusColorPreview = function (input) {
    const status = input.getAttribute('data-status');
    const color = input.value; // May be hex or rgb

    currentStatusColors[status] = color;
    applyStatusColors(currentStatusColors);

    const previewbg = input.closest('div').parentElement.querySelector('.status-bg-color-preview');
    const previewhover = input.closest('div').parentElement.querySelector('.status-hover-color-preview');
    if (previewbg) previewbg.style.background = ensureRgba(color, 1);
    if (previewhover) previewhover.style.background = ensureRgba(color, 0.7);
};

async function saveStatusColors() {
    try {
        const response = await fetch('api.php?action=save_status_colors', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(currentStatusColors)
        });
        const result = await response.json();
        if (result.success) {
            showToast('Đã lưu cấu hình màu sắc', 'success');
        } else {
            showToast('Lỗi: ' + result.error, 'error');
        }
    } catch (e) {
        showToast('Lỗi kết nối khi lưu màu', 'error');
    }
}





// Render Users Data
function renderUsers() {
    const tbody = document.getElementById('users-table-body');
    if (!tbody) return;

    tbody.innerHTML = '';

    if (usersData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Chưa có dữ liệu</td></tr>';
        return;
    }

    usersData.forEach(user => {
        const tr = document.createElement('tr');

        const statusClass = user.status === 'active' ? 'status-active' : 'status-inactive';
        const statusText = user.status === 'active' ? 'Hoạt động' : 'Tạm khóa';
        const roleClass = user.role == 1 ? 'role-admin' : '';
        const avatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(user.name)}&background=random`;

        tr.innerHTML = `
            <td><strong>${user.id}</strong></td>
            <td>
                <div class="user-info">
                    <img src="${avatar}" alt="${user.name}">
                    <div class="user-details">
                        <h4>${user.name}</h4>
                        <span>${user.email}</span>
                    </div>
                </div>
            </td>
            <td><span class="role-badge ${roleClass}">${formatRole(user.role)}</span></td>
            <td><span class="status-badge ${statusClass}">${statusText}</span></td>
            <td>${user.date}</td>
            <td style="text-align: center;">
                <button class="btn-icon-only" title="Chỉnh sửa" onclick="openUserModal('${user.id}')"><i class="fa-solid fa-pen"></i></button>
                <button class="btn-icon-only" style="color: var(--danger)" title="Xóa" onclick="deleteUser('${user.id}')"><i class="fa-solid fa-trash"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

// Render Ads Data
let currentPage = 1;
const itemsPerPage = 20;

function renderAds() {
    const tbody = document.getElementById('ads-table-body');
    if (!tbody) return;

    renderPagination(); // Clear existing pagination or rerender empty

    const buildSellerOptions = (val) => {
        return sellersData.map(s => `<option value="${s.name}" ${val == s.name ? 'selected' : ''}>${s.name}</option>`).join('');
    };
    const buildUserOptions = (val) => {
        return usersData.map(u => `<option value="${u.id}" ${val == u.id ? 'selected' : ''}>${u.name}</option>`).join('');
    };
    const buildViaOptions = (val) => {
        const selectedVias = val ? String(val).split(',').map(v => v.trim()) : [];
        return viasData.map(v => `<option value="${v.name}" ${selectedVias.includes(v.name) ? 'selected' : ''}>${v.name}</option>`).join('');
    };

    let newHtml = '';
    if (filteredAdsData.length === 0) {
        newHtml = '<tr><td colspan="19" style="text-align: center;">Chưa có dữ liệu lọc</td></tr>';
    } else {
        newHtml = filteredAdsData.map(ad => {
            return `
                <tr id="ad-row-${ad.id}" class="${ad.status}" data-id="${ad.id}">
                    <td><input type="date" class="grid-input" value="${ad.purchase_date || ''}" onchange="updateAdField('${ad.id}', 'purchase_date', this.value)"></td>
                    <td><input type="text" class="grid-input" value="${ad.bm || ''}" placeholder="-" onchange="updateAdField('${ad.id}', 'bm', this.value)"></td>
                    <td><input type="text" class="grid-input" value="${ad.idtk || ''}" placeholder="-" onchange="updateAdField('${ad.id}', 'idtk', this.value)"></td>
                    <td><input type="text" list="currency-list" class="grid-input" value="${ad.country_currency || ''}" placeholder="-" onchange="updateAdField('${ad.id}', 'country_currency', this.value)"></td>
                    <td><input type="text" class="grid-input" value="${ad.threshold || ''}" placeholder="-" onchange="updateAdField('${ad.id}', 'threshold', this.value)"></td>
                    <td><input type="text" class="grid-input" value="${ad.limit || ''}" placeholder="-" onchange="updateAdField('${ad.id}', 'limit', this.value)"></td>
                    <td><input type="text" class="grid-input" value="${ad.billing_date || ''}" onchange="updateAdField('${ad.id}', 'billing_date', this.value)"></td>
                    <td><input type="text" class="grid-input" value="${ad.last_bill || ''}" placeholder="-" onchange="updateAdField('${ad.id}', 'last_bill', this.value)"></td>
                    <td>
                        <div style="display: flex; gap: 4px; align-items: center;">
                            <select class="grid-select" onchange="updateAdField('${ad.id}', 'seller', this.value)" style="flex: 1; min-width: 100px;">
                                <option value="">-</option>
                                ${buildSellerOptions(ad.seller)}
                            </select>
                        </div>
                    </td>
                    <td><input type="text" class="grid-input" style="width: 100px;" value="${formatNumber(ad.price)}" oninput="formatNumberInput(this)" onchange="updateAdField('${ad.id}', 'price', this.value)"></td>
                    
                    <td><input type="text" class="grid-input" value="${ad.page_used || ''}" placeholder="-" onchange="updateAdField('${ad.id}', 'page_used', this.value)"></td>
                    <td>
                        <div style="position: relative; height: 36px; max-width: 200px;">
                            <div contenteditable="true" class="grid-input note-contenteditable" onblur="updateAdField('${ad.id}', 'note1', this.innerText)" placeholder="-">${ad.note1 || ''}</div>
                        </div>
                    </td>
                    <td>
                        <div style="position: relative; height: 36px; max-width: 200px;">
                            <div contenteditable="true" class="grid-input note-contenteditable" onblur="updateAdField('${ad.id}', 'note2', this.innerText)" placeholder="-">${ad.note2 || ''}</div>
                        </div>
                    </td>
                    <td>
                        <select id="status-${ad.id}" class="grid-select" onchange="updateAdField('${ad.id}', 'status', this.value)" 
                                style="font-weight: 600;">
                            <option value="new" ${ad.status === 'new' ? 'selected' : ''}>New</option>
                            <option value="using" ${ad.status === 'using' ? 'selected' : ''}>Using</option>
                            <option value="live" ${ad.status === 'live' ? 'selected' : ''}>Live</option>
                            <option value="die" ${ad.status === 'die' ? 'selected' : ''}>Die</option>
                            <option value="hold" ${ad.status === 'hold' ? 'selected' : ''}>Hold</option>
                            <option value="need" ${ad.status === 'need' ? 'selected' : ''}>Need</option>
                            <option value="backed" ${ad.status === 'backed' ? 'selected' : ''}>Backed</option>
                            <option value="debt" ${ad.status === 'debt' ? 'selected' : ''}>Nợ</option>
                        </select>
                    </td>
                    <td>
                        <select class="grid-select confirm-status-select" onchange="updateConfirmStatusStyle(this); updateAdField('${ad.id}', 'confirm_status', this.value)"
                                data-value="${ad.confirm_status || 'pending'}"
                                style="font-weight: 600;">
                            <option value="pending" ${(ad.confirm_status || 'pending') === 'pending' ? 'selected' : ''}>⏳ Pending</option>
                            <option value="approved" ${ad.confirm_status === 'approved' ? 'selected' : ''}>✅ Approved</option>
                            <option value="cancel" ${ad.confirm_status === 'cancel' ? 'selected' : ''}>❌ Cancel</option>
                        </select>
                    </td>
                    <td>
                        <select class="grid-select select2-via-multiple" multiple onchange="updateAdField('${ad.id}', 'via', $(this).val())" style="width: 100%;">
                            ${buildViaOptions(ad.via)}
                        </select>
                    </td>
                    <td>
                        <select class="grid-select" onchange="updateAdField('${ad.id}', 'user_using_id', this.value)" style="width: 100%; min-width: 100px;">
                            <option value="">-</option>
                            ${buildUserOptions(ad.user_using_id)}
                        </select>
                    </td>
                    ${window.isAdmin ? `
                    <td>
                        <div style="padding: 4px 8px; font-size: 13px;">
                            ${(usersData.find(u => String(u.id) === String(ad.employee)) || {}).name || ad.employee || '-'}
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <input type="checkbox" ${ad.is_paid_seller ? 'checked' : ''} onchange="updateAdField('${ad.id}', 'is_paid_seller', this.checked ? 1 : 0)">
                    </td>
                    <td style="text-align: center;">
                        <button class="btn-icon-only" style="color: var(--danger);" title="Xóa" onclick="deleteAd('${ad.id}')"><i class="fa-solid fa-trash"></i></button>
                    </td>
                    ` : ''}
                </tr>
            `;
        }).join('');
    }

    const tempTbody = document.createElement('tbody');
    tempTbody.id = 'ads-table-body';
    tempTbody.innerHTML = newHtml;

    morphdom(tbody, tempTbody, {
        childrenOnly: true,
        onBeforeElUpdated: function (fromEl, toEl) {
            if (fromEl.isEqualNode(toEl)) {
                return false;
            }
            if (fromEl === document.activeElement && (fromEl.tagName === 'INPUT' || fromEl.tagName === 'SELECT' || fromEl.isContentEditable)) {
                // Only skip update if the target element represents the same data record
                if (fromEl.id === toEl.id || (fromEl.closest('tr')?.dataset.id === toEl.closest('tr')?.dataset.id)) {
                    return false;
                }
            }
            return true;
        }
    });

    // Initialize Select2 for multi-vias only if they are not already select2-ified or if we want to refresh
    // actually, morphdom might destroy select2 if it changes the element. 
    // We should better re-init only the ones that changed.
    $('.select2-via-multiple').select2({
        placeholder: "Chọn via...",
        allowClear: true
    });

    // Apply confirm status colors after render
    document.querySelectorAll('.confirm-status-select').forEach(sel => {
        updateConfirmStatusStyle(sel);
    });

    renderPagination();
}

function updateConfirmStatusStyle(selectEl) {
    const val = selectEl.value || 'pending';
    selectEl.setAttribute('data-value', val);
    const colorMap = {
        pending:  { bg: '#fef3c7', color: '#b45309' },
        approved: { bg: '#d1fae5', color: '#065f46' },
        cancel:   { bg: '#fee2e2', color: '#991b1b' }
    };
    const style = colorMap[val] || colorMap.pending;
    selectEl.style.backgroundColor = style.bg;
    selectEl.style.color = style.color;
}

function openPaymentModalByName(name) {
    if (!name) return;
    const seller = sellersData.find(s => s.name == name);
    if (seller) {
        openPaymentModal(seller.id);
    } else {
        showToast("Không tìm thấy thông tin seller để thanh toán", 'warning');
    }
}

function renderPagination() {
    let container = document.getElementById('pagination-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'pagination-container';
        container.className = 'pagination';
        container.style.display = 'flex';
        container.style.justifyContent = 'center';
        container.style.alignItems = 'center';
        container.style.gap = '8px';
        container.style.padding = '15px';
        container.style.flexWrap = 'wrap';

        const adsView = document.getElementById('ads-view');
        if (adsView) {
            const tableContainer = adsView.querySelector('.data-card');
            if (tableContainer) tableContainer.appendChild(container);
        }
    }

    container.innerHTML = '';

    const totalPages = Math.ceil(totalServerRows / itemsPerPage);
    if (totalPages <= 1) return;

    // Prev Button
    const prevBtn = document.createElement('button');
    prevBtn.className = 'btn';
    prevBtn.style.padding = '4px 10px';
    prevBtn.style.background = 'var(--light)';
    prevBtn.style.color = 'var(--dark)';
    prevBtn.disabled = currentPage === 1;
    prevBtn.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
    prevBtn.title = 'Trang trước';
    prevBtn.onclick = () => {
        if (currentPage > 1) {
            currentPage--;
            fetchAds();
        }
    };
    container.appendChild(prevBtn);

    // Page Selector
    const pageSelect = document.createElement('select');
    pageSelect.className = 'form-control';
    pageSelect.style.width = 'auto';
    pageSelect.style.padding = '4px 12px';
    for (let i = 1; i <= totalPages; i++) {
        const opt = document.createElement('option');
        opt.value = i;
        opt.textContent = `Trang ${i} / ${totalPages}`;
        if (i === currentPage) opt.selected = true;
        pageSelect.appendChild(opt);
    }
    pageSelect.onchange = (e) => {
        currentPage = parseInt(e.target.value);
        fetchAds();
    };
    container.appendChild(pageSelect);

    // Next Button
    const nextBtn = document.createElement('button');
    nextBtn.className = 'btn';
    nextBtn.style.padding = '4px 10px';
    nextBtn.style.background = 'var(--light)';
    nextBtn.style.color = 'var(--dark)';
    nextBtn.disabled = currentPage === totalPages;
    nextBtn.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
    nextBtn.title = 'Trang tiếp';
    nextBtn.onclick = () => {
        if (currentPage < totalPages) {
            currentPage++;
            fetchAds();
        }
    };
    container.appendChild(nextBtn);
}

// Update Dashboard Statistics
async function updateDashboardStats() {
    try {
        const response = await fetch('api.php?action=get_statistics');
        const res = await response.json();
        if (res.success) {
            const data = res.data;
            const elTotal = document.getElementById('dashboard-total-accounts');
            const elLive = document.getElementById('dashboard-total-live');
            const elDie = document.getElementById('dashboard-total-die');
            const elHold = document.getElementById('dashboard-total-hold');
            const elNeed = document.getElementById('dashboard-total-need');
            const elBacked = document.getElementById('dashboard-total-backed');
            const elDebt = document.getElementById('dashboard-total-debt');
            const elUsed = document.getElementById('dashboard-total-used');
            const elUnused = document.getElementById('dashboard-total-unused');

            if (elTotal) elTotal.textContent = (data.total_accounts || 0).toLocaleString();
            if (elLive) elLive.textContent = (data.total_live || 0).toLocaleString();
            if (elDie) elDie.textContent = (data.total_die || 0).toLocaleString();
            if (elHold) elHold.textContent = (data.total_hold || 0).toLocaleString();
            if (elNeed) elNeed.textContent = (data.total_need || 0).toLocaleString();
            if (elBacked) elBacked.textContent = (data.total_backed || 0).toLocaleString();
            if (elDebt) elDebt.textContent = (data.total_debt || 0).toLocaleString();
            const elNew = document.getElementById('dashboard-total-new');
            const elUsing = document.getElementById('dashboard-total-using');
            if (elNew) elNew.textContent = (data.total_new || 0).toLocaleString();
            if (elUsing) elUsing.textContent = (data.total_using || 0).toLocaleString();
            if (elUsed) elUsed.textContent = (data.total_used || 0).toLocaleString();
            if (elUnused) elUnused.textContent = (data.total_unused || 0).toLocaleString();
            const elThreshold = document.getElementById('dashboard-total-threshold');
            if (elThreshold) elThreshold.textContent = parseFloat(data.total_threshold || 0).toLocaleString();
        }
    } catch (e) { console.error("Lỗi fetch dashboard stats:", e); }
}

// --- MODALS AND CRUD LOGIC ---

function openModal(id) {
    document.getElementById(id).style.display = 'flex';
}
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

// User CRUD
function openUserModal(id = null) {
    const form = document.getElementById('user-form');
    form.reset();
    document.getElementById('user-id').value = '';
    document.getElementById('user-password').value = '';
    document.getElementById('user-modal-title').textContent = 'Thêm Người Dùng';

    if (id) {
        const user = usersData.find(u => String(u.id) === String(id));
        if (user) {
            document.getElementById('user-modal-title').textContent = 'Sửa Người Dùng';
            document.getElementById('user-id').value = user.id;
            document.getElementById('user-name').value = user.name;
            document.getElementById('user-email').value = user.email;
            document.getElementById('user-role').value = user.role;
            document.getElementById('user-status').value = user.status;
        }
    }
    openModal('user-modal');
}

async function saveUser(e) {
    e.preventDefault();
    const payload = {
        id: document.getElementById('user-id').value,
        name: document.getElementById('user-name').value,
        email: document.getElementById('user-email').value,
        password: document.getElementById('user-password').value,
        role: document.getElementById('user-role').value,
        status: document.getElementById('user-status').value
    };

    const response = await fetch('api.php?action=save_user', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const res = await response.json();
    if (res.success) {
        closeModal('user-modal');
        fetchData();
    }
}

async function deleteUser(id) {
    if (!confirm('Bạn có chắc chắn muốn xóa người dùng này?')) return;
    const response = await fetch('api.php?action=delete_user', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    });
    const res = await response.json();
    if (res.success) fetchData();
}

async function deleteAd(id) {
    if (!confirm('Bạn có chắc chắn muốn xóa quảng cáo này?')) return;
    const response = await fetch('api.php?action=delete_ad', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    });
    const res = await response.json();
    if (res.success) fetchData();
}

// Inline Editing Logic
async function createNewAdRow() {
    const newId = 'CMP-' + Date.now().toString().slice(-6); // Simple random ID
    const newAd = {
        id: '',
        purchase_date: new Date().toLocaleDateString('en-CA'),
        bm: '',
        status: 'new',
        confirm_status: 'pending',
        idtk: '',
        country_currency: '',
        threshold: '',
        limit: '',
        billing_date: '',
        last_bill: '',
        seller: '',
        price: '',
        page_used: '',
        employee: '',
        via: viasData.filter(v => v.status === 'active').map(v => v.name).join(', '),
        note1: '',
        note2: ''
    };

    try {
        const response = await fetch('api.php?action=save_ad', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(newAd)
        });
        const res = await response.json();
        if (res.success) {
            clearAdFilters();
            showToast("Đã tạo dòng mới thành công");
        } else {
            showToast("Lỗi khi tạo dòng mới: " + (res.error || "Không xác định"), 'error');
        }
    } catch (e) {
        showToast("Lỗi kết nối khi tạo dòng mới", 'error');
    }
}

function updateAdField(id, field, value) {
    const ad = adsData.find(a => a.id === id);
    if (ad) {
        let finalValue = value;
        if (field === 'price') {
            finalValue = value.replace(/,/g, '');
        }
        if (field === 'via' && Array.isArray(value)) {
            finalValue = value.join(', ');
        }
        ad[field] = finalValue;
        // background auto-save full object
        fetch('api.php?action=save_ad', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(ad)
        }).then(res => res.json()).then(res => {
            if (!res.success) {
                showToast("Lỗi cập nhật: " + (res.error || "Không xác định"), 'error');
                fetchAds();
            } else {
                showToast("Đã lưu thay đổi", 'success');

                const statFields = ['status', 'price', 'is_paid_seller', 'page_used', 'purchase_date'];
                if (statFields.includes(field)) {
                    refreshAllData();
                }
            }
        }).catch(err => {
            console.error(err);
            showToast("Lỗi kết nối máy chủ", 'error');
            fetchAds();
        });
    }
}

// Filters logic


function applyAdFilters() {
    currentPage = 1;
    refreshAllData();
}

function clearAdFilters() {
    const selects = ['filter-employee', 'filter-bm', 'filter-status', 'filter-seller'];
    selects.forEach(id => {
        const el = $(`#${id}`);
        if (el.length) el.val(null).trigger('change.select2');
    });

    const inputs = ['filter-idtk', 'filter-page'];
    inputs.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });

    // Reset default date range
    const now = new Date();
    const first30Day = new Date();
    first30Day.setDate(now.getDate() - 30);
    const firstDay = first30Day.toLocaleDateString('en-CA');
    const today = now.toLocaleDateString('en-CA');

    if (document.getElementById('filter-start-date')) document.getElementById('filter-start-date').value = firstDay;
    if (document.getElementById('filter-end-date')) document.getElementById('filter-end-date').value = today;

    currentSortField = '';
    currentSortOrder = '';
    updateSortIcons();

    applyAdFilters();
}

// Profile Logic
async function fetchProfile() {
    try {
        const response = await fetch('api.php?action=get_profile');
        const res = await response.json();
        if (res.success && res.data) {
            document.getElementById('profile-name').value = res.data.name;
            document.getElementById('profile-email').value = res.data.email;
        }
    } catch (e) {
        console.error("Lỗi lấy hồ sơ:", e);
    }
}

async function saveProfile(e) {
    e.preventDefault();
    const btn = document.getElementById('profile-submit-btn');
    const msg = document.getElementById('profile-message');
    btn.disabled = true;
    btn.textContent = 'Đang lưu...';

    const payload = {
        name: document.getElementById('profile-name').value,
        password: document.getElementById('profile-password').value
    };

    try {
        const response = await fetch('api.php?action=save_profile', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const res = await response.json();
        if (res.success) {
            msg.style.color = 'var(--success)';
            msg.textContent = 'Cập nhật thành công! Trang sẽ tải lại sau 1s.';
            document.getElementById('profile-password').value = '';
            setTimeout(() => window.location.reload(), 1000);
        } else {
            msg.style.color = 'var(--danger)';
            msg.textContent = res.error || 'Cập nhật thất bại';
        }
    } catch (err) {
        msg.style.color = 'var(--danger)';
        msg.textContent = 'Lỗi kết nối';
    }
    btn.disabled = false;
    btn.textContent = 'Cập nhật hồ sơ';
}

// UI logic for views and modals remains here...

// --- VIA MANAGEMENT ---
function renderViasTable() {
    const tbody = document.getElementById('vias-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (viasData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">Chưa có dữ liệu Via</td></tr>';
        return;
    }

    viasData.forEach(via => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${via.id}</td>
            <td><strong>${via.name}</strong></td>
            <td><span class="status-badge ${via.status === 'active' ? 'status-active' : 'status-inactive'}">${via.status === 'active' ? 'Hoạt động' : 'Tạm dừng'}</span></td>
            <td style="text-align: right;">
                <button class="btn-icon-only" title="Sửa" onclick="openViaModal(${via.id})"><i class="fa-solid fa-pen"></i></button>
                <button class="btn-icon-only" style="color: var(--danger)" title="Xóa" onclick="deleteVia(${via.id})"><i class="fa-solid fa-trash"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function openViaModal(id = null) {
    const form = document.getElementById('via-form');
    form.reset();
    document.getElementById('via-id').value = '';
    document.getElementById('via-modal-title').textContent = 'Thêm Via Mới';

    if (id) {
        const via = viasData.find(v => v.id == id);
        if (via) {
            document.getElementById('via-modal-title').textContent = 'Sửa Via';
            document.getElementById('via-id').value = via.id;
            document.getElementById('via-name').value = via.name;
            document.getElementById('via-status').value = via.status;
        }
    }
    openModal('via-modal');
}

async function saveVia() {
    const payload = {
        id: document.getElementById('via-id').value,
        name: document.getElementById('via-name').value,
        status: document.getElementById('via-status').value
    };

    if (!payload.name) {
        showToast("Tên Via không được để trống", 'warning');
        return;
    }

    const response = await fetch('api.php?action=save_via', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const res = await response.json();
    if (res.success) {
        closeModal('via-modal');
        fetchData();
        showToast("Đã lưu Via thành công");
    } else {
        showToast("Lỗi: " + res.error, 'error');
    }
}

async function deleteVia(id) {
    if (!confirm('Bạn có chắc chắn muốn xóa Via này?')) return;
    const response = await fetch('api.php?action=delete_via', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    });
    const res = await response.json();
    if (res.success) {
        fetchData();
        showToast("Đã xóa Via");
    } else {
        showToast("Lỗi: " + res.error, 'error');
    }
}

async function setViaDefault(id) {
    const response = await fetch('api.php?action=set_default_via', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    });
    const res = await response.json();
    if (res.success) {
        fetchData();
        showToast("Đã đặt Via mặc định thành công");
    } else {
        showToast("Lỗi: " + res.error, 'error');
    }
}
