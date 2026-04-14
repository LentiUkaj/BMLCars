<?php
require_once 'config.php';
session_start();

$user_email = $_SESSION['email'] ?? null;

$fav_ids = [];
if ($user_email) {
    $res = $conn->query("SELECT car_id FROM favorites WHERE user_email='".$conn->real_escape_string($user_email)."'");
    while ($f = $res->fetch_assoc()) {
        $fav_ids[] = (int)$f['car_id'];
    }
}

$filter = $_GET['filter'] ?? 'all';
$filter_favorite = $_GET['filter_favorite'] ?? 'all';
$where = "1=1";

if ($filter === 'active') {
    $where .= " AND (status IS NULL OR status != 'sold')";
} elseif ($filter === 'sold') {
    $where .= " AND status = 'sold'";
}

if ($filter_favorite === 'fav' && $user_email) {
    $car_ids = implode(',', $fav_ids);
    if (!empty($car_ids)) {
        $where .= " AND id IN ($car_ids)";
    } else {
        $where .= " AND id = 0";
    }
}

if (!empty($_GET['search'])) {
    $s = $conn->real_escape_string($_GET['search']);
    $where .= " AND (name LIKE '%$s%' OR model LIKE '%$s%')";
}

if (!empty($_GET['min_price']) && !empty($_GET['max_price'])) {
    $min = (int)$_GET['min_price'];
    $max = (int)$_GET['max_price'];
    $where .= " AND price BETWEEN $min AND $max";
}

$sort_by = $_GET['sort_by'] ?? 'newest';
$order_by = "ORDER BY id DESC";
if ($sort_by === 'price-asc') {
    $order_by = "ORDER BY price ASC";
} elseif ($sort_by === 'price-desc') {
    $order_by = "ORDER BY price DESC";
}

$cars = $conn->query("SELECT * FROM cars WHERE $where $order_by");

// Check if ANY filter is actually active (non-default values)
$has_active_filters = false;

// Check search filter
if (!empty($_GET['search'])) {
    $has_active_filters = true;
}

// Check price range filter
if (!empty($_GET['min_price']) && !empty($_GET['max_price'])) {
    $has_active_filters = true;
}

// Check favorite filter (only 'fav' is active, not 'all')
if ($filter_favorite === 'fav') {
    $has_active_filters = true;
}

// Check sort by (only if not 'newest')
if ($sort_by !== 'newest') {
    $has_active_filters = true;
}

// Check status filter (only if not 'all')
if ($filter !== 'all') {
    $has_active_filters = true;
}

$panel_open = $has_active_filters || (isset($_GET['filter_panel_open']) && $_GET['filter_panel_open'] === '1');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>BML Cars - Modern Search</title>
<style>
    /* RESET & BASE */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html, body {
        height: 100%;
    }

    body {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, sans-serif;
        background: #f8fafc;
        color: #0f172a;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }

    /* MODERN NAVBAR */
    .navbar {
        background: #0f172a;
        backdrop-filter: blur(12px);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03), 0 1px 2px rgba(0, 0, 0, 0.05);
        padding: 12px 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        position: sticky;
        top: 0;
        z-index: 100;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
    }

    .nav-left {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 1.35rem;
        font-weight: 700;
        background: #e2e6ed;
        background-clip: text;
        -webkit-background-clip: text;
        color: transparent;
        letter-spacing: -0.3px;
    }
    .nav-left img {
        width: 38px;
        height: 38px;
        border-radius: 14px;
        object-fit: cover;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    }

    /* ---------- MODERN SEARCH WRAPPER (ULTRA MODERN) ---------- */
    .search-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        transition: all 0.25s ease;
    }

    /* The actual input — glassmorphism + floating effect */
    .modern-search {
        width: 320px;
        padding: 14px 48px 14px 48px;
        font-size: 0.95rem;
        font-weight: 500;
        border: 1.5px solid #dfe4e9;
        border-radius: 60px;
        background: #0f172a;
        backdrop-filter: blur(4px);
        color: #cdcfd3;
        transition: all 0.3s cubic-bezier(0.2, 0.9, 0.4, 1.1);
        outline: none;
        box-shadow: 0 1px 2px rgba(226, 222, 222, 0.02);
        letter-spacing: -0.2px;
    }

    .modern-search::placeholder {
        color: #c7cbcf;
        font-weight: 450;
        letter-spacing: -0.2px;
    }

    .modern-search:focus {
        width: 400px;
        border-color: #0ea5a4;
        background: #413e3e;
        box-shadow: 0 10px 25px -5px rgba(14, 165, 164, 0.2), 0 0 0 4px rgba(14, 165, 164, 0.15);
        transform: scale(1.01);
    }

    /* animated search icon (left) */
    .search-icon {
        position: absolute;
        left: 18px;
        color: #c2c2c2;
        font-size: 1.2rem;
        pointer-events: none;
        transition: all 0.2s ease;
    }

    .modern-search:focus ~ .search-icon {
        color: #0ea5a4;
        transform: scale(1.05);
    }

    /* clear button (right) — modern pill style */
    .clear-search {
        position: absolute;
        right: 14px;
        background: #f1f5f9;
        border: none;
        width: 26px;
        height: 26px;
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #475569;
        font-size: 0.85rem;
        font-weight: 700;
        transition: all 0.2s ease;
        opacity: 0;
        visibility: hidden;
        transform: scale(0.9);
    }

    .modern-search:not(:placeholder-shown) ~ .clear-search {
        opacity: 1;
        visibility: visible;
        transform: scale(1);
    }

    .clear-search:hover {
        background: #e2e8f0;
        color: #0f172a;
        transform: scale(1.05);
    }

    /* BUTTONS MODERN */
    .toggle-filter-btn, .btn-filter, .btn-reset {
        font-family: inherit;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 10px 20px;
        border-radius: 40px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
    }

    .toggle-filter-btn {
        background: #f1f5f9;
        color: #1e293b;
        border: 1px solid #e2e8f0;
    }

    .toggle-filter-btn.active {
        background: #0ea5a4;
        color: white;
        border-color: #0ea5a4;
        box-shadow: 0 6px 14px rgba(14, 165, 164, 0.25);
    }

    .btn-filter {
        background: #0ea5a4;
        color: white;
        box-shadow: 0 2px 6px rgba(14, 165, 164, 0.2);
    }

    .btn-filter:hover {
        background: #0c8b8a;
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(14, 165, 164, 0.3);
    }

    .btn-reset {
        background: white;
        color: #334155;
        border: 1px solid #cbd5e1;
    }

    .btn-reset:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        transform: translateY(-1px);
    }

    /* FILTER PANEL MODERN */
    .filter-panel {
        display: none;
        max-width: 1300px;
        margin: 20px auto 24px auto;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(8px);
        padding: 24px 28px;
        border-radius: 28px;
        box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.08), 0 0 0 1px rgba(0, 0, 0, 0.02);
        border: 1px solid rgba(226, 232, 240, 0.7);
    }
    .filter-panel.show {
        display: block;
        animation: fadeSlide 0.35s ease;
    }
    @keyframes fadeSlide {
        0% { opacity: 0; transform: translateY(-12px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 24px;
    }
    .filter-group {
        flex: 1;
        min-width: 160px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .filter-group label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #475569;
    }
    .filter-group input, .filter-group select {
        padding: 12px 14px;
        border-radius: 20px;
        border: 1.5px solid #e2e8f0;
        background: white;
        font-size: 0.9rem;
        transition: 0.2s;
    }
    .filter-group input:focus, .filter-group select:focus {
        border-color: #0ea5a4;
        outline: none;
        box-shadow: 0 0 0 3px rgba(14, 165, 164, 0.2);
    }

    .status-filters {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        padding-top: 12px;
        border-top: 1px solid #eef2ff;
    }
    .status-badge {
        padding: 8px 24px;
        border-radius: 40px;
        font-weight: 600;
        font-size: 0.85rem;
        background: #f1f5f9;
        color: #1e293b;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
    }
    .status-badge.active, .status-badge.active-status {
        background: #f1f5f9;
        color: #1e293b;
        box-shadow: 0 4px 10px rgba(14,165,164,0.2);
    }
    .status-badge.all.active {
        background: #0ea5a4;
        color: #1e293b;
    }
    .status-badge.active.active-status {
        background: #16a34a;
    }
    .status-badge.sold.active-status {
        background: #dc2626;
    }
    .status-badge:hover {
        transform: translateY(-2px);
    }

    .active-filter-badge {
        background: #fef9c3;
        color: #854d0e;
        font-size: 0.7rem;
        padding: 3px 10px;
        border-radius: 40px;
        font-weight: 700;
    }

    /* CARD GRID (vertical but modern) */
    .container-cars {
        max-width: 100%;
        width: 80%;
        margin: 0 auto;
        padding: 20px 40px;
        display: flex;
        flex-direction: column;
        gap: 28px;
        flex: 1;
    }
    .card {
        background: white;
        border-radius: 28px;
        overflow: hidden;
        display: flex;
        flex-wrap: wrap;
        box-shadow: 0 12px 30px -12px rgba(0, 0, 0, 0.08);
        transition: all 0.3s;
        border: 1px solid #eef2ff;
        position: relative;
    }
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 25px 35px -16px rgba(0, 0, 0, 0.15);
    }
    .card img {
        width: 280px;
        height: 200px;
        object-fit: cover;
        transition: 0.3s;
    }
    .card-content {
        flex: 1;
        padding: 22px 28px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .card-title {
        font-size: 1.65rem;
        font-weight: 700;
        letter-spacing: -0.3px;
    }
    .meta {
        color: #475569;
        font-weight: 500;
        background: #f8fafc;
        display: inline-block;
        width: fit-content;
        padding: 4px 14px;
        border-radius: 30px;
        font-size: 0.8rem;
    }
    .price {
        font-size: 1.7rem;
        font-weight: 800;
        color: #0f172a;
    }
    .card-actions {
        display: flex;
        gap: 14px;
        margin-top: 12px;
    }
    .btn.primary {
        background: #0ea5a4;
        padding: 10px 22px;
        border-radius: 40px;
        color: white;
        text-decoration: none;
        font-weight: 600;
        transition: 0.2s;
    }
    .save-link {
        background: #f1f5f9;
        padding: 10px 22px;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 600;
        color: #1e293b;
    }
    .save-link.saved {
        background: #fee2e2;
        color: #b91c1c;
    }

    footer {
        background: #0f172a;
        color: #cbd5e1;
        padding: 40px 28px 20px;
        margin-top: 60px;
        border-radius: 32px 32px 0 0;
        flex-shrink: 0;
    }
    .footer-content {
        max-width: 1300px;
        margin: auto;
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
    }
    .footer-social-link {
        font-size: 1.6rem;
        text-decoration: none;
        margin-left: 20px;
        transition: 0.2s;
    }
    @media (max-width: 800px) {
        .navbar { flex-direction: column; align-items: stretch; }
        .nav-filters { flex-wrap: wrap; }
        .modern-search:focus { width: 100%; }
        .card img { width: 100%; height: 200px; }
        .card { flex-direction: column; }
    }
</style>
</head>
<body>

<div class="navbar">
    <div class="nav-left">
        <img src="assets/logo.jpeg" alt="BML">
        <b>BML Cars</b>
    </div>

    <form method="GET" class="nav-filters" id="mainFilterForm" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        <!-- 🌟 MODERN SEARCH WRAPPER — glass morphism, floating effect, smooth expand -->
        <div class="search-wrapper">
            <span class="search-icon">🔍</span>
            <input type="text" name="search" class="modern-search" placeholder="Find your dream car..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" id="searchInput" autocomplete="off">
            <button type="button" class="clear-search" id="clearSearchBtn" aria-label="Clear">✕</button>
        </div>

        <button type="button" id="toggleFilterBtn" class="toggle-filter-btn <?= $panel_open ? 'active' : '' ?>">
            <span>⚙️</span> Filters
            <?php if ($has_active_filters): ?>
                <span class="active-filter-badge">Active</span>
            <?php endif; ?>
        </button>
        
        <button type="submit" class="btn-filter">Search</button>
        <button type="button" id="clear-filters" class="btn-reset">Reset</button>
    </form>

    <div class="nav-right" style="display: flex; gap: 18px;">
        <a href="logout.php" style="text-decoration: none; font-weight: 600; color:white">🚪 Logout</a>
    </div>
</div>

<div id="filterPanel" class="filter-panel <?= $panel_open ? 'show' : '' ?>">
    <div class="filter-row">
        <div class="filter-group">
            <label>💰 MIN PRICE (€)</label>
            <input type="number" name="min_price" form="mainFilterForm" placeholder="0" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
        </div>
        <div class="filter-group">
            <label>💰 MAX PRICE (€)</label>
            <input type="number" name="max_price" form="mainFilterForm" placeholder="Any" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
        </div>
        <div class="filter-group">
            <label>⭐ FAVORITES</label>
            <select name="filter_favorite" form="mainFilterForm">
                <option value="all" <?= ($filter_favorite === 'all') ? 'selected' : ''; ?>>All Cars</option>
                <option value="fav" <?= ($filter_favorite === 'fav') ? 'selected' : ''; ?>>❤️ Only Favorites</option>
            </select>
        </div>
        <div class="filter-group">
            <label>📊 SORT BY</label>
            <select name="sort_by" form="mainFilterForm">
                <option value="newest" <?= ($sort_by === 'newest') ? 'selected' : ''; ?>>Newest First</option>
                <option value="price-asc" <?= ($sort_by === 'price-asc') ? 'selected' : ''; ?>>Price: Low → High</option>
                <option value="price-desc" <?= ($sort_by === 'price-desc') ? 'selected' : ''; ?>>Price: High → Low</option>
            </select>
        </div>
    </div>
    <div class="status-filters">
        <a href="javascript:void(0)" onclick="setStatusFilter('all')" class="status-badge all <?= ($filter === 'all') ? 'active' : ''; ?>">🚗 All Cars</a>
        <a href="javascript:void(0)" onclick="setStatusFilter('active')" class="status-badge active <?= ($filter === 'active') ? 'active-status' : ''; ?>">🟢 Active</a>
        <a href="javascript:void(0)" onclick="setStatusFilter('sold')" class="status-badge sold <?= ($filter === 'sold') ? 'active-status' : ''; ?>">🔴 Sold</a>
    </div>
</div>

<div class="container-cars">
<?php if ($cars->num_rows == 0): ?>
    <p style="padding: 40px; text-align: center; background: white; border-radius: 32px;">✨ No cars match your filters. Try adjusting ✨</p>
<?php endif; ?>

<?php while($row = $cars->fetch_assoc()):
    $img_res = $conn->query("SELECT image FROM car_images WHERE car_id=".$row['id']." LIMIT 1");
    $img_data = $img_res->fetch_assoc();
    $image = $img_data['image'] ?? 'default.jpg';
    $is_sold = ($row['status'] ?? 'active') === 'sold';
?>
    <div class="card" data-id="<?= $row['id']; ?>">
        <img src="uploads/<?= htmlspecialchars($image); ?>" alt="<?= htmlspecialchars($row['name']); ?>" style="<?= $is_sold ? 'opacity: 0.7; filter: grayscale(0.3);' : ''; ?>">
        <?php if($is_sold): ?>
            <div style="position: absolute; top: 20px; left: 20px; background: #dc2626; color: white; padding: 6px 18px; border-radius: 40px; font-weight: 800; font-size: 0.8rem;">SOLD</div>
        <?php endif; ?>
        <div class="card-content">
            <h3 class="card-title"><?= htmlspecialchars($row['name']); ?></h3>
            <div class="meta"><?= htmlspecialchars($row['model']); ?></div>
            <div class="price"><?= number_format($row['price'], 0, ',', '.'); ?> €</div>
            <div class="card-actions">
                <a href="car_details.php?id=<?= $row['id']; ?>" class="btn primary">View Details →</a>
                <?php 
                $query_params = $_GET;
                $query_params['filter'] = $filter;
                $ret = urlencode('user_page.php?' . http_build_query($query_params));
                ?>
                <a href="favorite.php?car_id=<?= $row['id']; ?>&return=<?= $ret ?>" class="save-link <?= in_array((int)$row['id'],$fav_ids) ? 'saved' : '' ?>">
                    <?= in_array((int)$row['id'],$fav_ids) ? '💖 Unsave' : '🤍 Save' ?>
                </a>
            </div>
        </div>
    </div>
<?php endwhile; ?>
</div>

<footer class="footer">
    <div class="footer-content">
        <div class="footer-brand">
            <img src="assets/logo.jpeg" alt="logo" style="width: 44px; border-radius: 12px;">
            <strong style="font-size: 1.4rem;">BML Cars</strong>
            <p style="margin-top: 6px;">Premium car marketplace</p>
        </div>
        <div class="footer-socials">
            <a href="https://www.instagram.com/lentiukaj/" target="_blank" class="footer-social-link">📷</a>
            <a href="https://www.tiktok.com/@bml.cars0" target="_blank" class="footer-social-link">🎵</a>
            <a href="https://wa.me/38349727260" target="_blank" class="footer-social-link">💬</a>
        </div>
    </div>
    <div class="footer-bottom" style="text-align: center; margin-top: 28px;">&copy; 2026 BML Cars. All rights reserved.</div>
</footer>

<script>
// Toggle filter panel with state saved
const toggleBtn = document.getElementById('toggleFilterBtn');
const filterPanel = document.getElementById('filterPanel');
const hasActiveFilters = <?= json_encode($has_active_filters) ?>;

function savePanelState(isOpen) {
    const url = new URL(window.location.href);
    if (isOpen) {
        url.searchParams.set('filter_panel_open', '1');
    } else {
        url.searchParams.delete('filter_panel_open');
    }
    window.history.replaceState({}, '', url);
}

function updateToggleButtonText() {
    const isOpen = filterPanel.classList.contains('show');
    if (isOpen) {
        if (hasActiveFilters) {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters <span class="active-filter-badge">Active</span>';
        } else {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters';
        }
    } else {
        if (hasActiveFilters) {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters <span class="active-filter-badge">Active</span>';
        } else {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters';
        }
    }
}

toggleBtn.addEventListener('click', (e) => {
    e.preventDefault();
    filterPanel.classList.toggle('show');
    toggleBtn.classList.toggle('active');
    const isOpen = filterPanel.classList.contains('show');
    savePanelState(isOpen);
    updateToggleButtonText();
});

// Clear search button
const searchInput = document.getElementById('searchInput');
const clearBtn = document.getElementById('clearSearchBtn');

clearBtn.addEventListener('click', () => {
    searchInput.value = '';
    searchInput.dispatchEvent(new Event('input'));
    document.getElementById('mainFilterForm').submit();
});
searchInput.addEventListener('input', () => {
    clearBtn.style.opacity = searchInput.value ? '1' : '0';
    clearBtn.style.visibility = searchInput.value ? 'visible' : 'hidden';
});
clearBtn.style.opacity = searchInput.value ? '1' : '0';
clearBtn.style.visibility = searchInput.value ? 'visible' : 'hidden';

// Reset all
document.getElementById('clear-filters').addEventListener('click', () => {
    window.location.href = 'user_page.php?filter=all';
});

function setStatusFilter(status) {
    const urlParams = new URLSearchParams(window.location.search);
    let newUrl = 'user_page.php?filter=' + status;
    const searchVal = urlParams.get('search');
    const minP = urlParams.get('min_price');
    const maxP = urlParams.get('max_price');
    const favF = urlParams.get('filter_favorite');
    const sort = urlParams.get('sort_by');
    const panelOpen = urlParams.get('filter_panel_open');
    if (searchVal) newUrl += '&search=' + encodeURIComponent(searchVal);
    if (minP) newUrl += '&min_price=' + minP;
    if (maxP) newUrl += '&max_price=' + maxP;
    if (favF && favF !== 'all') newUrl += '&filter_favorite=' + favF;
    if (sort && sort !== 'newest') newUrl += '&sort_by=' + sort;
    if (panelOpen === '1') newUrl += '&filter_panel_open=1';
    window.location.href = newUrl;
}

// auto-submit when select changes
document.querySelectorAll('select[form="mainFilterForm"]').forEach(select => {
    select.addEventListener('change', function() {
        const form = document.getElementById('mainFilterForm');
        const panelOpen = filterPanel.classList.contains('show');
        if (panelOpen) {
            let input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'filter_panel_open';
            input.value = '1';
            form.appendChild(input);
        }
        form.submit();
    });
});

const mainForm = document.getElementById('mainFilterForm');
mainForm.addEventListener('submit', function() {
    const panelOpen = filterPanel.classList.contains('show');
    if (panelOpen) {
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'filter_panel_open';
        input.value = '1';
        this.appendChild(input);
    }
});

// Initial update for toggle button text
updateToggleButtonText();
</script>
</body>
</html>