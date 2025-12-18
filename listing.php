<?php
/**
 * Listing Detail Page
 * Shows full details of a single listing
 */

require_once __DIR__ . '/Backend/config/config.php';

// Require login to view listings
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    Helpers::setFlash('info', 'Please sign in to view listing details.');
    Helpers::redirect('/login.php');
}

$currentUser = $auth->getCurrentUser();

// Get listing ID
$listingId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$listingId) {
    Helpers::setFlash('error', 'Listing not found.');
    Helpers::redirect('/browse.php');
}

$pdo = getDBConnection();

// Get listing with seller info
$stmt = $pdo->prepare("
    SELECT l.*, 
           c.name as category_name, c.slug as category_slug,
           u.id as seller_user_id, u.email as seller_email, u.created_at as seller_joined,
           p.full_name as seller_name, p.phone as seller_phone, p.city as seller_city, 
           p.province as seller_province, p.profile_picture as seller_picture,
           p.average_rating as seller_rating, p.total_ratings as seller_total_ratings
    FROM listings l
    LEFT JOIN categories c ON l.category_id = c.id
    LEFT JOIN users u ON l.user_id = u.id
    LEFT JOIN profiles p ON u.id = p.user_id
    WHERE l.id = ?
");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    Helpers::setFlash('error', 'Listing not found.');
    Helpers::redirect('/browse.php');
}

// Get listing images
$imagesStmt = $pdo->prepare("
    SELECT * FROM listing_images 
    WHERE listing_id = ? 
    ORDER BY is_primary DESC, sort_order ASC
");
$imagesStmt->execute([$listingId]);
$images = $imagesStmt->fetchAll();

// Increment view count
$pdo->prepare("UPDATE listings SET views = views + 1 WHERE id = ?")->execute([$listingId]);

$pageTitle = $listing['title'] . ' - ' . SITE_NAME;
$pageDescription = Helpers::truncate(strip_tags($listing['description']), 160);

include __DIR__ . '/Frontend/templates/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav class="breadcrumb mb-6">
        <a href="<?= BASE_PATH ?>/browse.php" class="breadcrumb-link">Browse</a>
        <span class="breadcrumb-separator">›</span>
        <a href="<?= BASE_PATH ?>/browse.php?category=<?= htmlspecialchars($listing['category_slug']) ?>" class="breadcrumb-link">
            <?= htmlspecialchars($listing['category_name']) ?>
        </a>
        <span class="breadcrumb-separator">›</span>
        <span class="breadcrumb-current"><?= htmlspecialchars(Helpers::truncate($listing['title'], 40)) ?></span>
    </nav>

    <div class="listing-detail">
        <!-- Main Content -->
        <div class="listing-main">
            <!-- Image Gallery -->
            <div class="listing-gallery card">
                <div class="listing-main-image">
                    <?php if (!empty($images)): ?>
                        <img src="<?= BASE_PATH ?>/uploads/listings/<?= htmlspecialchars($images[0]['image_path']) ?>" 
                             alt="<?= htmlspecialchars($listing['title']) ?>"
                             id="mainImage">
                    <?php else: ?>
                        <div class="flex items-center justify-center h-full text-muted" style="min-height: 400px;">
                            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (count($images) > 1): ?>
                    <div class="listing-thumbnails">
                        <?php foreach ($images as $index => $image): ?>
                            <div class="listing-thumbnail <?= $index === 0 ? 'active' : '' ?>" 
                                 onclick="changeImage('<?= htmlspecialchars($image['image_path']) ?>', this)">
                                <img src="<?= BASE_PATH ?>/uploads/listings/<?= htmlspecialchars($image['image_path']) ?>" 
                                     alt="Thumbnail <?= $index + 1 ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Listing Info -->
            <div class="card mt-4">
                <div class="listing-info">
                    <h1 class="listing-title"><?= htmlspecialchars($listing['title']) ?></h1>
                    <p class="listing-price"><?= Helpers::formatPrice($listing['price'], $listing['price_type']) ?></p>
                    
                    <div class="listing-meta">
                        <span class="listing-meta-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <?= htmlspecialchars($listing['city']) ?><?= $listing['province'] ? ', ' . htmlspecialchars($listing['province']) : '' ?>
                        </span>
                        <span class="listing-meta-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            Posted <?= Helpers::timeAgo($listing['created_at']) ?>
                        </span>
                        <span class="listing-meta-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <?= number_format($listing['views']) ?> views
                        </span>
                    </div>
                    
                    <div class="listing-description">
                        <h3 class="text-lg font-semibold mb-4">Description</h3>
                        <?= nl2br(htmlspecialchars($listing['description'])) ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Seller Sidebar -->
        <aside class="seller-card">
            <div class="seller-info">
                <div class="avatar avatar-lg">
                    <?php if ($listing['seller_picture']): ?>
                        <img src="<?= BASE_PATH ?>/uploads/profiles/<?= htmlspecialchars($listing['seller_picture']) ?>" 
                             alt="<?= htmlspecialchars($listing['seller_name']) ?>">
                    <?php else: ?>
                        <?= strtoupper(substr($listing['seller_name'] ?? $listing['seller_email'], 0, 1)) ?>
                    <?php endif; ?>
                </div>
                <div class="seller-details">
                    <a href="<?= BASE_PATH ?>/profile.php?id=<?= $listing['seller_user_id'] ?>" class="seller-name">
                        <?= htmlspecialchars($listing['seller_name'] ?? 'User') ?>
                    </a>
                    <p class="seller-location">
                        <?= htmlspecialchars($listing['seller_city']) ?><?= $listing['seller_province'] ? ', ' . htmlspecialchars($listing['seller_province']) : '' ?>
                    </p>
                </div>
            </div>
            
            <div class="seller-stats">
                <div>
                    <?= Helpers::starRating($listing['seller_rating'] ?? 0) ?>
                    <span class="text-sm text-secondary">(<?= $listing['seller_total_ratings'] ?? 0 ?> reviews)</span>
                </div>
            </div>
            
            <div class="seller-meta mb-5">
                <p class="text-sm text-secondary">
                    Member since <?= Helpers::formatDate($listing['seller_joined'], 'F Y') ?>
                </p>
            </div>
            
            <?php if ($listing['seller_user_id'] !== $currentUser['id']): ?>
                <a href="<?= BASE_PATH ?>/messages.php?listing=<?= $listing['id'] ?>" class="btn btn-primary btn-block btn-lg mb-3">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Message Seller
                </a>
                
                <?php if ($listing['seller_phone']): ?>
                    <a href="tel:<?= htmlspecialchars($listing['seller_phone']) ?>" class="btn btn-secondary btn-block">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                        Show Phone Number
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= BASE_PATH ?>/edit-listing.php?id=<?= $listing['id'] ?>" class="btn btn-primary btn-block btn-lg mb-3">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    Edit Listing
                </a>
            <?php endif; ?>
            
            <div class="flex gap-2 mt-4">
                <button class="btn btn-ghost btn-sm flex-1" onclick="saveListing(<?= $listing['id'] ?>)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Save
                </button>
                <button class="btn btn-ghost btn-sm flex-1" onclick="shareListing()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="18" cy="5" r="3"></circle>
                        <circle cx="6" cy="12" r="3"></circle>
                        <circle cx="18" cy="19" r="3"></circle>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                    </svg>
                    Share
                </button>
                <button class="btn btn-ghost btn-sm" onclick="reportListing(<?= $listing['id'] ?>)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                        <line x1="4" y1="22" x2="4" y2="15"></line>
                    </svg>
                </button>
            </div>
        </aside>
    </div>
</div>

<style>
.breadcrumb {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    font-size: var(--text-sm);
}

.breadcrumb-link {
    color: var(--text-secondary);
}

.breadcrumb-link:hover {
    color: var(--color-accent);
}

.breadcrumb-separator {
    color: var(--text-muted);
}

.breadcrumb-current {
    color: var(--text-tertiary);
}

.listing-main {
    min-width: 0;
}

.seller-meta {
    padding-bottom: var(--space-4);
    border-bottom: var(--border-width) solid var(--border-primary);
}
</style>

<script>
function changeImage(imagePath, element) {
    document.getElementById('mainImage').src = '<?= BASE_PATH ?>/uploads/listings/' + imagePath;
    document.querySelectorAll('.listing-thumbnail').forEach(t => t.classList.remove('active'));
    element.classList.add('active');
}

function saveListing(id) {
    alert('Listing saved to your favorites!');
}

function shareListing() {
    if (navigator.share) {
        navigator.share({
            title: '<?= addslashes($listing['title']) ?>',
            url: window.location.href
        });
    } else {
        navigator.clipboard.writeText(window.location.href);
        alert('Link copied to clipboard!');
    }
}

function reportListing(id) {
    if (confirm('Are you sure you want to report this listing?')) {
        alert('Report submitted. Thank you for helping keep our community safe.');
    }
}
</script>

<?php include __DIR__ . '/Frontend/templates/footer.php'; ?>

