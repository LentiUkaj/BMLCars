<?php
require_once 'config.php';
session_start();

$id = (int)$_GET['id'];

$car = $conn->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();

// If car not found, redirect to homepage
if (!$car) {
    header("Location: user_page.php");
    exit();
}

$images = $conn->query("SELECT image FROM car_images WHERE car_id=$id");

$imgs = [];
while($i = $images->fetch_assoc()){
    $imgs[] = $i['image'];
}

// Check if car is sold
$is_sold = ($car['status'] ?? 'active') === 'sold';

// Increment view count (track unique views per session/user)
if (!isset($_SESSION['viewed_cars'])) {
    $_SESSION['viewed_cars'] = [];
}

if (!in_array($id, $_SESSION['viewed_cars'])) {
    $_SESSION['viewed_cars'][] = $id;
    $conn->query("UPDATE cars SET view_count = view_count + 1 WHERE id=$id");
    
    // Optional: Log individual views for detailed analytics
    $user_email = $_SESSION['email'] ?? 'guest';
    $user_ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $conn->query("INSERT INTO car_views (car_id, user_email, user_ip) VALUES ($id, '$user_email', '$user_ip')");
}

// Check if current user has favorited this car (user-specific)
$is_favorited = false;
$favorite_button_text = "Add to Favorites";
$favorite_button_class = "outline";

if (isset($_SESSION['email'])) {
    $user_email = $conn->real_escape_string($_SESSION['email']);
    $fav_check = $conn->query("SELECT 1 FROM favorites WHERE user_email='$user_email' AND car_id=$id LIMIT 1")->fetch_assoc();
    if ($fav_check) {
        $is_favorited = true;
        $favorite_button_text = "❤️ Remove from Favorites";
        $favorite_button_class = "primary";
    }
}

// WhatsApp contact message (phone must be in international format without +)
$wa_phone = '38349727260';
$wa_message = rawurlencode("Hello, I'm interested in " . ($car['name'] ?? '') . " (Model: " . ($car['model'] ?? '') . "). Is it available?");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Details - <?= htmlspecialchars($car['name']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <div class="nav-left">
        <img src="assets/logo.jpeg" alt="logo">
        <div class="brand">
            <strong>BML Cars</strong>
        </div>
    </div>
    <nav class="nav-right">
        <a href="index.php">Home</a>
        <a href="user_page.php">My Account</a>
    </nav>
</header>

<main class="container container-details">
    <!-- Modal overlay: details shown as popup -->
    <div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true">
        <div class="modal" role="document">
            <button class="modal-close" id="modalClose" aria-label="Close">×</button>

            <section class="card detail-card modal-body">
                <div class="gallery">
                    <div class="media carousel">
                        <button class="btn-circle btn-prev" aria-label="Previous">‹</button>
                        <img id="slide" src="uploads/<?= htmlspecialchars($imgs[0] ?? 'placeholder.png'); ?>" alt="<?= htmlspecialchars($car['name']); ?>">
                        <button class="btn-circle btn-next" aria-label="Next">›</button>
                        <div class="badge price"><?= htmlspecialchars($car['price']); ?> €</div>
                    </div>

                    <div class="thumbs" id="thumbs">
                        <?php foreach($imgs as $k => $img): ?>
                            <button class="thumb" data-index="<?= $k; ?>">
                                <img src="uploads/<?= htmlspecialchars($img); ?>" alt="thumb">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <aside class="details-panel">
                    <h1 class="title"><?= htmlspecialchars($car['name']); ?></h1>
                    
                    <!-- View and Favorite Badges -->
                    <div style="display: flex; gap: 10px; margin-bottom: 12px;">
                        <span style="background: #f0f9ff; color: #0ea5a4; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">👀 <?= ($car['view_count'] ?? 0); ?> Views</span>
                        <span style="background: #fce7f3; color: #db2777; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">❤️ <?= ($car['favorite_count'] ?? 0); ?> Favorites</span>
                        <?php if($is_sold): ?>
                            <span style="background: #fee2e2; color: #991b1b; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">❌ SOLD</span>
                        <?php endif; ?>
                    </div>
                    
                    <table class="details-table">
                        <tr>
                            <td><strong>Model</strong></td>
                            <td><?= htmlspecialchars($car['model']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Year</strong></td>
                            <td><?= htmlspecialchars($car['year']); ?></td>
                        </tr>
                    </table>
                    <p class="description"><?= nl2br(htmlspecialchars($car['description'])); ?></p>

                    <div class="actions">
                        <?php if($is_sold): ?>
                            <div style="background: #fef2f2; border: 2px solid #dc2626; border-radius: 10px; padding: 16px; text-align: center; margin-bottom: 16px;">
                                <p style="color: #991b1b; font-size: 18px; font-weight: 700; margin: 0;">❌ This Car Has Been Sold</p>
                                <p style="color: #6b7280; font-size: 13px; margin: 8px 0 0 0;">This vehicle is no longer available for purchase.</p>
                            </div>
                        <?php else: ?>
                            <a href="https://wa.me/<?= $wa_phone ?>?text=<?= $wa_message ?>" class="btn primary" target="_blank" rel="noopener">Contact Seller</a>
                        <?php endif; ?>
                        
                        <?php $retUrl = urlencode('car_details.php?id=' . $id); ?>
                        <?php if (isset($_SESSION['email'])): ?>
                            <button id="favBtn" class="btn <?= $favorite_button_class; ?>" data-car-id="<?= $id; ?>" data-favorited="<?= $is_favorited ? 'true' : 'false'; ?>" style="cursor: pointer; border: none; background: inherit; padding: 10px 14px; border-radius: 10px;" onclick="toggleFavorite(event)">
                                <?= $favorite_button_text; ?>
                            </button>
                        <?php else: ?>
                            <a href="login_register.php" class="btn outline">Login to Add Favorites</a>
                        <?php endif; ?>
                    </div>
                </aside>
            </section>
        </div>
    </div>
</main>

<script>
const images = <?= json_encode($imgs); ?> || [];
let idx = 0;
const slide = document.getElementById('slide');
const thumbs = document.getElementById('thumbs');
const overlay = document.getElementById('modalOverlay');
const closeBtn = document.getElementById('modalClose');

function show(index){
    if(!slide) return;
    if(!images.length){ slide.src = 'uploads/placeholder.png'; return; }
    idx = (index + images.length) % images.length;
    // fade transition
    try{ slide.classList.remove('fade-in'); }catch(e){}
    void slide.offsetWidth;
    slide.src = 'uploads/' + images[idx];
    slide.classList.add('fade-in');
    updateActiveThumb();
}

function updateActiveThumb(){
    const buttons = thumbs ? Array.from(thumbs.querySelectorAll('.thumb')) : [];
    buttons.forEach((b, i) => b.classList.toggle('active', i === idx));
}

document.querySelectorAll('.btn-next').forEach(b=>b.addEventListener('click', ()=> show(idx+1)));
document.querySelectorAll('.btn-prev').forEach(b=>b.addEventListener('click', ()=> show(idx-1)));

if(thumbs){
    thumbs.addEventListener('click', e =>{
        const t = e.target.closest('.thumb');
        if(!t) return;
        show(Number(t.dataset.index));
    });
}

// modal open/close
function openModal(){ if(overlay) overlay.classList.add('open'); document.body.style.overflow = 'hidden'; }
function closeModal(){ if(overlay) overlay.classList.remove('open'); document.body.style.overflow = ''; }
if(closeBtn) closeBtn.addEventListener('click', ()=>{ window.location.href = 'user_page.php'; });
if(overlay) overlay.addEventListener('click', e => { if(e.target === overlay) window.location.href = 'user_page.php'; });
document.addEventListener('keydown', e => { if(e.key === 'Escape') closeModal(); if(e.key === 'ArrowRight') show(idx+1); if(e.key === 'ArrowLeft') show(idx-1); });

// Per-user Favorite Toggle via AJAX
function toggleFavorite(event) {
    event.preventDefault();
    
    const favBtn = document.getElementById('favBtn');
    const carId = favBtn.dataset.carId;
    const isFavorited = favBtn.dataset.favorited === 'true';
    
    // Disable button during request
    favBtn.disabled = true;
    
    // Send AJAX request
    fetch('toggle_favorite.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'car_id=' + carId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update button state
            favBtn.textContent = data.button_text;
            favBtn.className = 'btn ' + data.button_class;
            favBtn.dataset.favorited = data.is_favorited ? 'true' : 'false';
            
            // Update favorite count badge
            const favBadge = document.querySelector('span:last-of-type');
            if (favBadge) {
                favBadge.textContent = '❤️ ' + data.favorite_count + ' Favorites';
            }
            
            console.log(data.message);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating your favorite');
    })
    .finally(() => {
        favBtn.disabled = false;
    });
}

// init: show modal when opened as standalone page
openModal();
show(0);
</script>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-brand">
            <img src="assets/logo.jpeg" alt="BML Cars Logo">
            <strong>BML Cars</strong>
            <p class="footer-text">Premium car marketplace</p>
        </div>
        
        <div class="footer-socials">
            <a href="https://www.instagram.com/lentiukaj/" target="_blank" rel="noopener" class="footer-social-link" title="Instagram">📷</a>
            <a href="https://www.tiktok.com/@bml.cars0" target="_blank" rel="noopener" class="footer-social-link" title="TikTok">🎵</a>
            <a href="https://wa.me/38349727260" target="_blank" rel="noopener" class="footer-social-link" title="WhatsApp">💬</a>
        </div>
    </div>
    
    <div class="footer-bottom">
        <p>&copy; 2026 BML Cars. All rights reserved.</p>
    </div>
</footer>

</body>
</html>