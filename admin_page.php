<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

/* UPDATE CAR STATUS */
if (isset($_POST['update_status'])) {
    $id = (int)$_POST['car_id'];
    $status = $conn->real_escape_string($_POST['status']);
    
    $conn->query("UPDATE cars SET status='$status' WHERE id=$id");
    
    // Mark notification as read when status is changed
    $conn->query("UPDATE admin_notifications SET is_read=1 WHERE car_id=$id AND notification_type='old_listing'");
    
    header("Location: admin_page.php?tab=cars");
    exit();
}

/* DELETE */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $conn->query("DELETE FROM car_images WHERE car_id=$id");
    $conn->query("DELETE FROM cars WHERE id=$id");

    header("Location: admin_page.php");
    exit();
}

/* ADD CAR */
if (isset($_POST['add_car'])) {

    $name = $conn->real_escape_string($_POST['name']);
    $model = $conn->real_escape_string($_POST['model']);
    $price = (float)$_POST['price'];
    $year = (int)$_POST['year'];
    $description = $conn->real_escape_string($_POST['description']);

    $conn->query("INSERT INTO cars (name, model, price, year, description, view_count, favorite_count)
    VALUES ('$name','$model','$price','$year','$description', 0, 0)");

    $car_id = $conn->insert_id;

    /* images */
    if (!empty($_FILES['images']['name'][0])) {

        foreach ($_FILES['images']['name'] as $key => $img) {

            $tmp = $_FILES['images']['tmp_name'][$key];

            $newName = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $img);

            move_uploaded_file($tmp, "uploads/" . $newName);

            $conn->query("INSERT INTO car_images (car_id, image)
            VALUES ('$car_id','$newName')");
        }
    }

    header("Location: admin_page.php");
    exit();
}

/* UPDATE CAR */
if (isset($_POST['update_car'])) {

    $id = (int)$_POST['car_id'];
    $name = $conn->real_escape_string($_POST['name']);
    $model = $conn->real_escape_string($_POST['model']);
    $price = (float)$_POST['price'];
    $year = (int)$_POST['year'];
    $description = $conn->real_escape_string($_POST['description']);

    $conn->query("UPDATE cars SET name='$name', model='$model', price='$price', year='$year', description='$description' WHERE id=$id");

    /* images */
    if (!empty($_FILES['images']['name'][0])) {
        // Delete old images
        $old_images = $conn->query("SELECT image FROM car_images WHERE car_id=$id");
        while($old_img = $old_images->fetch_assoc()) {
            @unlink("uploads/" . $old_img['image']);
        }
        $conn->query("DELETE FROM car_images WHERE car_id=$id");

        // Add new images
        foreach ($_FILES['images']['name'] as $key => $img) {
            $tmp = $_FILES['images']['tmp_name'][$key];
            $newName = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $img);
            move_uploaded_file($tmp, "uploads/" . $newName);
            $conn->query("INSERT INTO car_images (car_id, image) VALUES ($id, '$newName')");
        }
    }

    header("Location: admin_page.php?tab=cars");
    exit();
}

/* LOAD FOR EDIT */
$editCar = null;

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $editCar = $conn->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();
}

/* GET DASHBOARD DATA */
$total_cars = $conn->query("SELECT COUNT(*) as count FROM cars")->fetch_assoc()['count'];
$total_views = $conn->query("SELECT SUM(view_count) as total FROM cars")->fetch_assoc()['total'] ?? 0;

// Count total unique favorites (not the sum, but COUNT from favorites table)
$total_fav_result = $conn->query("SELECT COUNT(*) as total FROM favorites");
$total_favorites = $total_fav_result->fetch_assoc()['total'] ?? 0;

// Top 5 Most Viewed Cars
$top_viewed = $conn->query("SELECT id, name, view_count FROM cars WHERE view_count > 0 ORDER BY view_count DESC LIMIT 5");
$top_viewed_data = [];
while($row = $top_viewed->fetch_assoc()) {
    $top_viewed_data[] = $row;
}

// Top 5 Most Favorited Cars (count actual favorites per car)
$top_favorited = $conn->query("
    SELECT c.id, c.name, COUNT(f.id) as favorite_count 
    FROM cars c 
    LEFT JOIN favorites f ON c.id = f.car_id 
    GROUP BY c.id 
    HAVING COUNT(f.id) > 0
    ORDER BY favorite_count DESC 
    LIMIT 5
");
$top_favorited_data = [];
while($row = $top_favorited->fetch_assoc()) {
    $top_favorited_data[] = $row;
}

// Daily Views (Last 7 days)
$daily_views = $conn->query("
    SELECT DATE(viewed_at) as date, COUNT(*) as count 
    FROM car_views 
    WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(viewed_at)
    ORDER BY date ASC
");
$daily_views_data = [];
while($row = $daily_views->fetch_assoc()) {
    $daily_views_data[] = $row;
}

/* GET NOTIFICATIONS FOR CARS OLDER THAN 100 DAYS */
$old_cars = $conn->query("
    SELECT c.id, c.name, c.price, c.created_at, 
    DATEDIFF(NOW(), c.created_at) as days_old
    FROM cars c 
    WHERE c.status = 'active' 
    AND DATEDIFF(NOW(), c.created_at) > 100
    ORDER BY c.created_at ASC
");
$old_cars_data = [];
while($row = $old_cars->fetch_assoc()) {
    $old_cars_data[] = $row;
}

/* UNREAD NOTIFICATIONS COUNT */
$unread_notifications = $conn->query("
    SELECT COUNT(*) as count FROM admin_notifications 
    WHERE is_read=0
")->fetch_assoc()['count'] ?? 0;

/* Determine active tab */
$activeTab = $_GET['tab'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - BML Cars</title>
<link rel="stylesheet" href="style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<style>
    .admin-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .admin-tabs a {
        padding: 12px 20px;
        text-decoration: none;
        color: #6b7280;
        border-bottom: 3px solid transparent;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .admin-tabs a.active {
        color: #0ea5a4;
        border-bottom-color: #0ea5a4;
        font-weight: 600;
    }
    
    .admin-tabs a:hover {
        color: #0ea5a4;
    }
    
    .tab-content {
        display: none;
    }
    
    .tab-content.active {
        display: block;
    }
    
    /* Dashboard Stats */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border-left: 4px solid #0ea5a4;
    }
    
    .stat-card h3 {
        font-size: 14px;
        color: #6b7280;
        margin-bottom: 10px;
        font-weight: 500;
    }
    
    .stat-card .number {
        font-size: 32px;
        font-weight: 700;
        color: #111827;
    }
    
    /* Charts Container */
    .charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 25px;
        margin-bottom: 30px;
    }
    
    .chart-container {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .chart-container h3 {
        margin-top: 0;
        margin-bottom: 20px;
        font-size: 18px;
        color: #111827;
        border-bottom: 1px solid #e5e7eb;
        padding-bottom: 10px;
    }
    
    .chart-wrapper {
        position: relative;
        height: 300px;
    }
    
    /* Top Lists */
    .lists-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 25px;
    }
    
    .list-container {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .list-container h3 {
        margin-top: 0;
        margin-bottom: 15px;
        font-size: 18px;
        color: #111827;
    }
    
    .list-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .list-item:last-child {
        border-bottom: none;
    }
    
    .list-item-name {
        flex: 1;
        font-weight: 500;
        color: #111827;
    }
    
    .list-item-count {
        background: #f3f4f6;
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: 600;
        color: #0ea5a4;
        min-width: 60px;
        text-align: center;
    }
    
    /* Car Management Form Styling */
    .car-form {
        background: white;
        border-radius: 12px;
        padding: 25px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 10px;
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }
    
    .car-form input[type="text"],
    .car-form input[type="number"],
    .car-form input[type="file"],
    .car-form textarea {
        padding: 12px 15px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
    }
    
    .car-form input[type="text"]:focus,
    .car-form input[type="number"]:focus,
    .car-form textarea:focus {
        outline: none;
        border-color: #0ea5a4;
        box-shadow: 0 0 0 3px rgba(14, 165, 164, 0.1);
    }
    
    .car-form textarea {
        grid-column: 1 / -1;
        min-height: 120px;
        resize: vertical;
        font-family: inherit;
    }
    
    .btn-submit {
        background: #0ea5a4;
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-block;
    }
    
    .btn-submit:hover {
        background: #0d9291;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(14, 165, 164, 0.3);
    }
    
    /* Cars Table Styling */
    .cars-table-wrapper {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow-x: auto;
    }
    
    .cars-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .cars-table thead {
        background: #f9fafb;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .cars-table th {
        padding: 16px;
        text-align: left;
        font-weight: 600;
        color: #374151;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .cars-table tbody tr {
        border-bottom: 1px solid #e5e7eb;
        transition: all 0.2s;
    }
    
    .cars-table tbody tr:hover {
        background: #f9fafb;
    }
    
    .cars-table td {
        padding: 16px;
        font-size: 14px;
        color: #374151;
    }
    
    .car-thumb {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #e5e7eb;
    }
    
    .price-cell {
        font-weight: 600;
        color: #0ea5a4;
        font-size: 15px;
    }
    
    .badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .badge-views {
        background: #e0f2f1;
        color: #00897b;
    }
    
    .badge-fav {
        background: #fce4ec;
        color: #c2185b;
    }
    
    .actions-cell {
        display: flex;
        gap: 8px;
    }
    
    .btn-action {
        display: inline-block;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
    }
    
    .btn-edit {
        background: #dbeafe;
        color: #1e40af;
    }
    
    .btn-edit:hover {
        background: #bfdbfe;
        transform: translateY(-1px);
    }
    
    .btn-delete {
        background: #fee2e2;
        color: #991b1b;
    }
    
    .btn-delete:hover {
        background: #fecaca;
        transform: translateY(-1px);
    }
    
    /* Modal Styles */
    .modal-overlay {
        display: none !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        background: rgba(0, 0, 0, 0.5) !important;
        z-index: 10000 !important;
        align-items: center !important;
        justify-content: center !important;
        visibility: hidden !important;
        opacity: 0 !important;
        transition: opacity 0.3s ease, visibility 0.3s ease !important;
    }
    
    .modal-overlay.active {
        display: flex !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .modal {
        background: white;
        border-radius: 14px;
        padding: 35px;
        max-width: 750px;
        width: 92%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        position: relative;
        animation: slideIn 0.3s ease-out;
    }
    
    @keyframes slideIn {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 18px;
    }
    
    .modal-header h2 {
        margin: 0;
        font-size: 24px;
        color: #111827;
        font-weight: 700;
    }
    
    .modal-close {
        background: #f3f4f6;
        border: none;
        font-size: 28px;
        color: #6b7280;
        cursor: pointer;
        padding: 0;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        border-radius: 8px;
    }
    
    .modal-close:hover {
        background: #e5e7eb;
        color: #111827;
        transform: rotate(90deg);
    }
    
    .modal-body {
        margin-bottom: 25px;
    }
    
    .form-group {
        margin-bottom: 18px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #374151;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .modal-footer {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        padding-top: 20px;
        border-top: 2px solid #f0f0f0;
    }
    
    .btn-modal {
        padding: 11px 24px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
        font-size: 14px;
    }
    
    .btn-modal-primary {
        background: #0ea5a4;
        color: white;
    }
    
    .btn-modal-primary:hover {
        background: #0d9291;
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(14, 165, 164, 0.3);
    }
    
    .btn-modal-secondary {
        background: #f3f4f6;
        color: #374151;
    }
    
    .btn-modal-secondary:hover {
        background: #e5e7eb;
        transform: translateY(-2px);
    }
    
    .btn-modal-danger {
        background: #fee2e2;
        color: #991b1b;
    }
    
    .btn-modal-danger:hover {
        background: #fecaca;
        transform: translateY(-2px);
    }
    
    .modal-form input,
    .modal-form textarea,
    .modal-form select {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        font-size: 14px;
        font-family: inherit;
        transition: all 0.3s ease;
        background: #fafbfc;
    }
    
    .modal-form input:hover,
    .modal-form textarea:hover,
    .modal-form select:hover {
        border-color: #9ca3af;
        background: #ffffff;
    }
    
    .modal-form input:focus,
    .modal-form textarea:focus,
    .modal-form select:focus {
        outline: none;
        border-color: #0ea5a4;
        box-shadow: 0 0 0 4px rgba(14, 165, 164, 0.15);
        background: #ffffff;
    }
    
    .modal-form textarea {
        resize: vertical;
        min-height: 110px;
    }
    
    @media (max-width: 768px) {
        .cars-table {
            font-size: 12px;
        }
        
        .cars-table th,
        .cars-table td {
            padding: 12px 8px;
        }
        
        .car-thumb {
            width: 40px;
            height: 40px;
        }
        
        .actions-cell {
            flex-direction: column;
        }
        
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
</head>

<body>

<div class="navbar">
   <div class="nav-left">
        <img src="assets/logo.jpeg" alt="logo">
        <div class="brand">
            <strong>BML Cars</strong>
        </div>
    </div>
    <div>
        <a href="admin_page.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="admin-box">

    <h2>🚗 Admin Panel</h2>
    
    <!-- Tab Navigation -->
    <div class="admin-tabs">
        <a href="admin_page.php?tab=dashboard" class="<?= $activeTab === 'dashboard' ? 'active' : ''; ?>">📊 Dashboard</a>
        <a href="admin_page.php?tab=cars" class="<?= $activeTab === 'cars' ? 'active' : ''; ?>">🚗 Manage Cars</a>
    </div>

    <!-- DASHBOARD TAB -->
    <div id="dashboard" class="tab-content <?= $activeTab === 'dashboard' ? 'active' : ''; ?>">
        
        <!-- ALERTS SECTION: Old Cars Needing Price Update -->
        <?php if(count($old_cars_data) > 0): ?>
        <div style="background: #fef2f2; border-left: 4px solid #dc2626; border-radius: 8px; padding: 20px; margin-bottom: 25px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0; color: #7f1d1d; font-size: 18px;">⚠️ <?= count($old_cars_data); ?> Car(s) Older Than 100 Days</h3>
                <span style="background: #dc2626; color: white; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">ACTION NEEDED</span>
            </div>
            <p style="color: #6b7280; font-size: 14px; margin: 0 0 15px 0;">These listings are older than 100 days. Consider updating the price or marking them as sold to keep your inventory fresh.</p>
            
            <div style="display: grid; gap: 10px;">
                <?php foreach($old_cars_data as $old_car): ?>
                <div style="background: white; padding: 15px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; border-left: 3px solid #f97316;">
                    <div>
                        <strong style="color: #111827; font-size: 15px;"><?= htmlspecialchars($old_car['name']); ?></strong>
                        <span style="color: #9ca3af; font-size: 13px; margin-left: 8px;">
                            Posted <?= $old_car['days_old']; ?> days ago | Price: <?= $old_car['price']; ?> €
                        </span>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button onclick="editPriceFor(<?= $old_car['id']; ?>)" style="background: #3b82f6; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 12px;">💰 Update Price</button>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="car_id" value="<?= $old_car['id']; ?>">
                            <input type="hidden" name="status" value="sold">
                            <input type="hidden" name="update_status" value="1">
                            <button type="submit" style="background: #ef4444; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 12px;">✔️ Mark Sold</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Cars</h3>
                <div class="number"><?= $total_cars; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Views</h3>
                <div class="number"><?= number_format($total_views); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Favorites</h3>
                <div class="number"><?= number_format($total_favorites); ?></div>
            </div>
            <div class="stat-card">
                <h3>Avg Views per Car</h3>
                <div class="number"><?= $total_cars > 0 ? round($total_views / $total_cars) : 0; ?></div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="charts-grid">
            <!-- Daily Views Chart -->
            <div class="chart-container">
                <h3>📈 Views Last 7 Days</h3>
                <div class="chart-wrapper">
                    <canvas id="dailyViewsChart"></canvas>
                </div>
            </div>
            
            <!-- Top Viewed vs Top Favorited Comparison -->
            <div class="chart-container">
                <h3>🏆 Top 5 - Views vs Favorites</h3>
                <div class="chart-wrapper">
                    <canvas id="topComparison"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Top Lists -->
        <div class="lists-grid">
            <!-- Top Viewed Cars -->
            <div class="list-container">
                <h3>👀 Top 5 Viewed Cars</h3>
                <?php if(count($top_viewed_data) > 0): ?>
                    <?php foreach($top_viewed_data as $index => $car): ?>
                        <div class="list-item">
                            <span class="list-item-name"><?= ($index + 1) . ". " . htmlspecialchars($car['name']); ?></span>
                            <span class="list-item-count"><?= $car['view_count']; ?> views</span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #9ca3af; text-align: center;">No views yet</p>
                <?php endif; ?>
            </div>
            
            <!-- Top Favorited Cars -->
            <div class="list-container">
                <h3>❤️ Top 5 Favorited Cars</h3>
                <?php if(count($top_favorited_data) > 0): ?>
                    <?php foreach($top_favorited_data as $index => $car): ?>
                        <div class="list-item">
                            <span class="list-item-name"><?= ($index + 1) . ". " . htmlspecialchars($car['name']); ?></span>
                            <span class="list-item-count"><?= $car['favorite_count']; ?> ❤️</span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #9ca3af; text-align: center;">No favorites yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- CARS MANAGEMENT TAB -->
    <div id="cars" class="tab-content <?= $activeTab === 'cars' ? 'active' : ''; ?>">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h3 style="margin: 0; color: #111827;">All Cars</h3>
            <button class="btn-submit" onclick="openAddModal()" style="margin: 0;">➕ Add New Car</button>
        </div>

        <div class="cars-table-wrapper">
            <table class="cars-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Model</th>
                    <th>Price</th>
                    <th>Year</th>
                    <th>Status</th>
                    <th>Age (Days)</th>
                    <th>Views</th>
                    <th>Favorites</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>

            <?php 
            // Refresh cars query for this tab
            $cars = $conn->query("SELECT * FROM cars ORDER BY id DESC");
            while($row = $cars->fetch_assoc()):

            $img = $conn->query("SELECT image FROM car_images WHERE car_id=".$row['id']." LIMIT 1")->fetch_assoc();
            $image = $img['image'] ?? 'default.jpg';
            
            // Count actual favorites for this car from favorites table
            $fav_count = $conn->query("SELECT COUNT(*) as count FROM favorites WHERE car_id=".$row['id'])->fetch_assoc()['count'];
            
            // Calculate days old
            $created = new DateTime($row['created_at']);
            $now = new DateTime();
            $days_old = $now->diff($created)->days;
            
            // Set status color
            $status_color = '';
            $status_label = ucfirst($row['status'] ?? 'active');
            switch($row['status']) {
                case 'sold':
                    $status_color = 'color: #dc2626;';
                    break;
                case 'active':
                    $status_color = 'color: #16a34a;';
                    break;
                default:
                    $status_color = 'color: #6b7280;';
            }
            ?>

            <tr>
                <td><img src="uploads/<?= $image; ?>" class="car-thumb"></td>
                <td><strong><?= htmlspecialchars($row['name']); ?></strong></td>
                <td><?= htmlspecialchars($row['model']); ?></td>
                <td class="price-cell"><?= $row['price']; ?> €</td>
                <td><?= $row['year']; ?></td>
                <td><span style="font-weight: 600; <?= $status_color; ?>"><?= $status_label; ?></span></td>
                <td><span style="<?= ($days_old > 100) ? 'color: #dc2626; font-weight: bold;' : ''; ?>"><?= $days_old; ?></span></td>
                <td><span class="badge badge-views">👀 <?= $row['view_count'] ?? 0; ?></span></td>
                <td><span class="badge badge-fav">❤️ <?= $fav_count; ?></span></td>

                <td class="actions-cell">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="car_id" value="<?= $row['id']; ?>">
                        <select name="status" onchange="this.form.submit();" style="padding: 6px 8px; border-radius: 4px; border: 1px solid #e5e7eb; font-size: 12px; cursor: pointer;">
                            <option value="">-- Change Status --</option>
                            <option value="active" <?= ($row['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="sold">Mark as Sold</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <input type="hidden" name="update_status" value="1">
                    </form>
                    <button class="btn-action btn-edit" onclick="openEditModal(<?= $row['id']; ?>, '<?= htmlspecialchars($row['name']); ?>', '<?= htmlspecialchars($row['model']); ?>', <?= $row['price']; ?>, <?= $row['year']; ?>, '<?= htmlspecialchars($row['description']); ?>')">✏️ Edit</button>
                    <button class="btn-action btn-delete" onclick="openDeleteModal(<?= $row['id']; ?>, '<?= htmlspecialchars($row['name']); ?>')">🗑️ Delete</button>
                </td>
            </tr>

            <?php endwhile; ?>

            </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ADD/EDIT CAR MODAL -->
<div id="carModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2 id="modalTitle">➕ Add New Car</h2>
            <button class="modal-close" onclick="closeCarModal()">&times;</button>
        </div>
        
        <form method="POST" enctype="multipart/form-data" id="carForm" class="modal-form">
            <input type="hidden" name="car_id" id="carId" value="">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="carName">Car Name</label>
                    <input type="text" name="name" id="carName" placeholder="e.g., BMW 320i" required>
                </div>
                
                <div class="form-group">
                    <label for="carModel">Model</label>
                    <input type="text" name="model" id="carModel" placeholder="e.g., 320i Sport" required>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="carPrice">Price (€)</label>
                        <input type="number" name="price" id="carPrice" placeholder="e.g., 25000" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="carYear">Year</label>
                        <input type="number" name="year" id="carYear" placeholder="e.g., 2022" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="carDescription">Description</label>
                    <textarea name="description" id="carDescription" placeholder="Enter car details, features, condition, etc..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="carImages">Upload Images</label>
                    <input type="file" name="images[]" id="carImages" multiple accept="image/*">
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeCarModal()">Cancel</button>
                <button type="submit" name="add_car" id="submitBtn" class="btn-modal btn-modal-primary">➕ Add Car</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE CAR MODAL -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2>⚠️ Delete Car</h2>
            <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
        </div>
        
        <div class="modal-body">
            <p style="font-size: 16px; color: #6b7280; line-height: 1.6;">
                Are you sure you want to delete <strong id="deletCarName"></strong>? 
                <br><br>
                <strong style="color: #dc2626;">This action cannot be undone.</strong>
            </p>
        </div>
        
        <div class="modal-footer">
            <button class="btn-modal btn-modal-secondary" onclick="closeDeleteModal()">❌ Cancel</button>
            <a id="deleteLink" href="#" class="btn-modal btn-modal-danger" style="text-decoration: none; display: inline-block;">🗑️ Delete Permanently</a>
        </div>
    </div>
</div>

<script>
    let chartsInitialized = false;
    let chartInstances = {};
    
    function initializeCharts() {
        if (chartsInitialized) return; // Only initialize once
        
        // Chart 1: Daily Views (Last 7 days)
        const dailyViewsCtx = document.getElementById('dailyViewsChart');
        if (dailyViewsCtx) {
            const dailyData = <?= json_encode($daily_views_data); ?>;
            const dates = dailyData.length > 0 ? dailyData.map(d => d.date) : [];
            const views = dailyData.length > 0 ? dailyData.map(d => parseInt(d.count)) : [];
            
            // Fill in missing dates with 0 for smoother chart
            if (dates.length === 0) {
                const today = new Date();
                for (let i = 6; i >= 0; i--) {
                    const d = new Date(today);
                    d.setDate(d.getDate() - i);
                    dates.push(d.toISOString().split('T')[0]);
                    views.push(0);
                }
            }
            
            chartInstances.dailyViews = new Chart(dailyViewsCtx, {
                type: 'line',
                data: {
                    labels: dates,
                    datasets: [{
                        label: 'Daily Views',
                        data: views,
                        borderColor: '#0ea5a4',
                        backgroundColor: 'rgba(14, 165, 164, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#0ea5a4',
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }

        // Chart 2: Top 5 Views vs Favorites Comparison
        const topComparisonCtx = document.getElementById('topComparison');
        if (topComparisonCtx) {
            const topViewed = <?= json_encode($top_viewed_data); ?>;
            const names = topViewed.map(car => car.name.substring(0, 12));
            const viewCounts = topViewed.map(car => parseInt(car.view_count));
            
            const topFavorited = <?= json_encode($top_favorited_data); ?>;
            const favCounts = topViewed.map((car, idx) => {
                const fav = topFavorited.find(f => f.id === car.id);
                return fav ? parseInt(fav.favorite_count) : 0;
            });
            
            chartInstances.comparison = new Chart(topComparisonCtx, {
                type: 'bar',
                data: {
                    labels: names,
                    datasets: [
                        {
                            label: 'Views',
                            data: viewCounts,
                            backgroundColor: '#0ea5a4',
                            borderRadius: 6,
                            borderSkipped: false
                        },
                        {
                            label: 'Favorites',
                            data: favCounts,
                            backgroundColor: '#f43f5e',
                            borderRadius: 6,
                            borderSkipped: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                boxWidth: 12,
                                font: {
                                    size: 12
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        chartsInitialized = true;
    }
    
    // Tab switching functionality
    document.querySelectorAll('.admin-tabs a').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const tabName = this.href.split('tab=')[1];
            const tabContent = document.getElementById(tabName);
            
            // Update active tab styling
            document.querySelectorAll('.admin-tabs a').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
            
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab
            if (tabContent) {
                tabContent.classList.add('active');
                
                // Initialize charts when dashboard tab is shown
                if (tabName === 'dashboard') {
                    setTimeout(() => {
                        initializeCharts();
                    }, 100);
                }
            }
            
            // Update URL
            window.history.pushState({}, '', 'admin_page.php?tab=' + tabName);
        });
    });
    
    // Initialize charts on page load if dashboard tab is active
    window.addEventListener('load', function() {
        const dashboardTab = document.getElementById('dashboard');
        if (dashboardTab && dashboardTab.classList.contains('active')) {
            setTimeout(() => {
                initializeCharts();
            }, 100);
        }
        
        // Auto-open edit modal if edit parameter in URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('edit')) {
            const editId = urlParams.get('edit');
            // Fetch car data and open modal
            fetch('get_car_data.php?id=' + editId)
                .then(response => response.json())
                .then(data => {
                    openEditModal(data.id, data.name, data.model, data.price, data.year, data.description);
                })
                .catch(err => console.error('Error loading car data:', err));
        }
    });

    // Modal Management Functions
    function openAddModal() {
        const modal = document.getElementById('carModal');
        const form = document.getElementById('carForm');
        const modalTitle = document.getElementById('modalTitle');
        
        console.log('Opening Add Modal', modal);
        
        modalTitle.textContent = '➕ Add New Car';
        document.getElementById('submitBtn').textContent = '➕ Add Car';
        document.getElementById('submitBtn').name = 'add_car';
        form.reset();
        document.getElementById('carId').value = '';
        
        modal.classList.add('active');
        console.log('Modal classList:', modal.classList);
    }

    function openEditModal(carId, name, model, price, year, description) {
        const modal = document.getElementById('carModal');
        const form = document.getElementById('carForm');
        const modalTitle = document.getElementById('modalTitle');
        
        modalTitle.textContent = '✏️ Edit Car';
        document.getElementById('submitBtn').textContent = '💾 Update Car';
        document.getElementById('submitBtn').name = 'update_car';
        
        // Populate form fields with car data
        document.getElementById('carId').value = carId;
        document.getElementById('carName').value = name;
        document.getElementById('carModel').value = model;
        document.getElementById('carPrice').value = price;
        document.getElementById('carYear').value = year;
        document.getElementById('carDescription').value = description;
        
        modal.classList.add('active');
    }

    function closeCarModal() {
        const modal = document.getElementById('carModal');
        modal.classList.remove('active');
    }

    function openDeleteModal(carId, carName) {
        const modal = document.getElementById('deleteModal');
        document.getElementById('deletCarName').textContent = carName;
        document.getElementById('deleteLink').href = '?delete=' + carId;
        modal.classList.add('active');
    }

    function closeDeleteModal() {
        const modal = document.getElementById('deleteModal');
        modal.classList.remove('active');
    }

    // Function to edit price for old cars from the notification alert
    function editPriceFor(carId) {
        // Load car data via AJAX or redirect with edit parameter
        window.location.href = 'admin_page.php?tab=cars&edit=' + carId;
    }

    // Close modal when clicking on the overlay (outside the modal content)
    document.getElementById('carModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCarModal();
        }
    });

    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeleteModal();
        }
    });
</script>

</body>
</html>