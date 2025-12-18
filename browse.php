<?php
/**
 * Browse / Search Page
 * Main marketplace browsing and search functionality
 */

require_once __DIR__ . '/Backend/config/config.php';

// Require login to access browse page
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    Helpers::setFlash('info', 'Please sign in to browse listings.');
    Helpers::redirect('/login.php');
}

$pageTitle = 'Browse Listings - ' . SITE_NAME;
$pageDescription = 'Browse local classifieds and find great deals near you';

// Get search parameters
$keyword = isset($_GET['q']) ? Helpers::sanitize($_GET['q']) : '';
$categorySlug = isset($_GET['category']) ? Helpers::sanitize($_GET['category']) : '';
$city = isset($_GET['city']) ? Helpers::sanitize($_GET['city']) : '';
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Get categories for sidebar
$pdo = getDBConnection();
$categoriesStmt = $pdo->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM listings l WHERE l.category_id = c.id AND l.status = 'active') as listing_count
    FROM categories c 
    WHERE c.parent_id IS NULL AND c.is_active = 1 
    ORDER BY c.sort_order
");
$categories = $categoriesStmt->fetchAll();

// Build listings query
$where = ["l.status = 'active'"];
$params = [];

if ($keyword) {
    $where[] = "MATCH(l.title, l.description) AGAINST(? IN BOOLEAN MODE)";
    $params[] = $keyword . '*';
}

if ($categorySlug) {
    $where[] = "cat.slug = ?";
    $params[] = $categorySlug;
}

if ($city) {
    $where[] = "l.city LIKE ?";
    $params[] = '%' . $city . '%';
}

if ($minPrice !== null) {
    $where[] = "l.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice !== null) {
    $where[] = "l.price <= ?";
    $params[] = $maxPrice;
}

$whereClause = implode(' AND ', $where);

// Count total listings
$countStmt = $pdo->prepare("
    SELECT COUNT(*) FROM listings l
    LEFT JOIN categories cat ON l.category_id = cat.id
    WHERE {$whereClause}
");
$countStmt->execute($params);
$totalListings = $countStmt->fetchColumn();

// Get pagination
$pagination = Helpers::paginate($totalListings, $page);

// Get listings
$listingsStmt = $pdo->prepare("
    SELECT l.*, 
           cat.name as category_name, cat.slug as category_slug,
           p.full_name as seller_name,
           (SELECT image_path FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) as primary_image
    FROM listings l
    LEFT JOIN categories cat ON l.category_id = cat.id
    LEFT JOIN profiles p ON l.user_id = p.user_id
    WHERE {$whereClause}
    ORDER BY l.created_at DESC
    LIMIT ? OFFSET ?
");
$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];
$listingsStmt->execute($params);
$listings = $listingsStmt->fetchAll();

include __DIR__ . '/Frontend/templates/header.php';
?>

<div class="container">
    <!-- Search Bar -->
    <div class="search-container mb-8">
        <form action="<?= BASE_PATH ?>/browse.php" method="GET" class="search-form">
            <div class="search-input-group">
                <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input 
                    type="text" 
                    name="q" 
                    class="search-input" 
                    placeholder="Search..." 
                    value="<?= htmlspecialchars($keyword) ?>"
                >
            </div>
            <div class="search-divider"></div>
            <div class="search-input-group">
                <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
                <input 
                    type="text" 
                    name="city" 
                    class="search-input" 
                    placeholder="Location" 
                    value="<?= htmlspecialchars($city) ?>"
                >
            </div>
            <button type="submit" class="btn btn-primary search-btn">
                Search
            </button>
        </form>
    </div>
    
    <div class="layout-two-col">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-section">
                <h3 class="sidebar-title">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    Categories
                </h3>
                <nav class="sidebar-nav">
                    <a href="<?= BASE_PATH ?>/browse.php" class="sidebar-link <?= !$categorySlug ? 'active' : '' ?>">
                        All Categories
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= BASE_PATH ?>/browse.php?category=<?= htmlspecialchars($cat['slug']) ?>" 
                           class="sidebar-link <?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            
            <!-- Price Filter -->
            <div class="sidebar-section">
                <h3 class="sidebar-title">Price Range</h3>
                <form action="<?= BASE_PATH ?>/browse.php" method="GET">
                    <?php if ($keyword): ?>
                        <input type="hidden" name="q" value="<?= htmlspecialchars($keyword) ?>">
                    <?php endif; ?>
                    <?php if ($categorySlug): ?>
                        <input type="hidden" name="category" value="<?= htmlspecialchars($categorySlug) ?>">
                    <?php endif; ?>
                    <?php if ($city): ?>
                        <input type="hidden" name="city" value="<?= htmlspecialchars($city) ?>">
                    <?php endif; ?>
                    
                    <div class="flex gap-2 mb-3">
                        <input 
                            type="number" 
                            name="min_price" 
                            class="form-input" 
                            placeholder="Min" 
                            value="<?= $minPrice ?>"
                            min="0"
                        >
                        <input 
                            type="number" 
                            name="max_price" 
                            class="form-input" 
                            placeholder="Max" 
                            value="<?= $maxPrice ?>"
                            min="0"
                        >
                    </div>
                    <button type="submit" class="btn btn-secondary btn-block btn-sm">Apply Filter</button>
                </form>
            </div>
        </aside>
        
        <!-- Main Content -->
        <div class="main-listings">
            <!-- Results Header -->
            <div class="results-header mb-6">
                <h2 class="results-count">
                    <span class="count-number"><?= $totalListings ?></span> Results
                    <?php if ($keyword): ?>
                        <span class="results-for">for "<?= htmlspecialchars($keyword) ?>"</span>
                    <?php endif; ?>
                </h2>
            </div>
            
            <?php if (empty($listings)): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <h3 class="empty-state-title">No listings found</h3>
                    <p class="empty-state-text">
                        <?php if ($keyword || $categorySlug || $city): ?>
                            Try adjusting your search or filters to find what you're looking for.
                        <?php else: ?>
                            Be the first to post a listing!
                        <?php endif; ?>
                    </p>
                    <a href="<?= BASE_PATH ?>/post-listing.php" class="btn btn-primary">Post a Listing</a>
                </div>
            <?php else: ?>
                <!-- Listings Grid -->
                <div class="listings-grid">
                    <?php foreach ($listings as $listing): ?>
                        <a href="<?= BASE_PATH ?>/listing.php?id=<?= $listing['id'] ?>" class="card card-clickable listing-card">
                            <div class="listing-card-image">
                                <?php if ($listing['primary_image']): ?>
                                    <img src="<?= BASE_PATH ?>/uploads/listings/<?= htmlspecialchars($listing['primary_image']) ?>" 
                                         alt="<?= htmlspecialchars($listing['title']) ?>">
                                <?php else: ?>
                                    <div class="flex items-center justify-center h-full text-muted">
                                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                            <polyline points="21 15 16 10 5 21"></polyline>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($listing['is_featured']): ?>
                                    <span class="listing-card-badge">Featured</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="listing-card-content">
                                <h3 class="listing-card-title"><?= htmlspecialchars($listing['title']) ?></h3>
                                <p class="listing-card-price"><?= Helpers::formatPrice($listing['price'], $listing['price_type']) ?></p>
                                <div class="listing-card-meta">
                                    <span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                            <circle cx="12" cy="10" r="3"></circle>
                                        </svg>
                                        <?= htmlspecialchars($listing['city']) ?>
                                    </span>
                                    <span><?= Helpers::timeAgo($listing['created_at']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['has_prev']): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] - 1])) ?>" 
                               class="pagination-item">
                                ←
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                               class="pagination-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination['current_page'] + 1])) ?>" 
                               class="pagination-item">
                                →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/Frontend/templates/footer.php'; ?>

