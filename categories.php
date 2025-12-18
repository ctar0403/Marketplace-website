<?php
/**
 * Categories Page
 * Display all available categories
 */

require_once __DIR__ . '/Backend/config/config.php';

// Require login to access categories page
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    Helpers::setFlash('info', 'Please sign in to browse categories.');
    Helpers::redirect('/login.php');
}

$pageTitle = 'Categories - ' . SITE_NAME;
$pageDescription = 'Browse all categories on Marketplace';

// Get all parent categories with their subcategories
$pdo = getDBConnection();
$stmt = $pdo->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM listings l WHERE l.category_id = c.id AND l.status = 'active') as listing_count
    FROM categories c 
    WHERE c.parent_id IS NULL AND c.is_active = 1 
    ORDER BY c.sort_order
");
$parentCategories = $stmt->fetchAll();

// Get subcategories
$subcategoriesStmt = $pdo->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM listings l WHERE l.category_id = c.id AND l.status = 'active') as listing_count
    FROM categories c 
    WHERE c.parent_id IS NOT NULL AND c.is_active = 1 
    ORDER BY c.sort_order
");
$allSubcategories = $subcategoriesStmt->fetchAll();

// Group subcategories by parent
$subcategories = [];
foreach ($allSubcategories as $sub) {
    $subcategories[$sub['parent_id']][] = $sub;
}

// Category icons mapping
$categoryIcons = [
    'shopping-bag' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>',
    'car' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"></path><circle cx="6.5" cy="16.5" r="2.5"></circle><circle cx="16.5" cy="16.5" r="2.5"></circle></svg>',
    'home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',
    'briefcase' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>',
    'tools' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>',
    'paw' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 10.5c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm-6-1c-.83 0-1.5.67-1.5 1.5s.67 1.5 1.5 1.5 1.5-.67 1.5-1.5-.67-1.5-1.5-1.5zm12 0c-.83 0-1.5.67-1.5 1.5s.67 1.5 1.5 1.5 1.5-.67 1.5-1.5-.67-1.5-1.5-1.5zm-6-5c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm3.5 9.5c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm-7 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"></path></svg>',
    'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',
];

include __DIR__ . '/Frontend/templates/header.php';
?>

<div class="container">
    <div class="mb-8">
        <h1 class="text-3xl font-bold mb-2">Categories</h1>
        <p class="text-secondary">Browse listings by category</p>
    </div>
    
    <!-- Main Categories Grid -->
    <div class="category-grid mb-8" style="grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));">
        <?php foreach ($parentCategories as $category): ?>
            <a href="<?= BASE_PATH ?>/browse.php?category=<?= htmlspecialchars($category['slug']) ?>" class="category-item">
                <div class="category-icon">
                    <?= $categoryIcons[$category['icon']] ?? $categoryIcons['shopping-bag'] ?>
                </div>
                <span class="category-name"><?= htmlspecialchars($category['name']) ?></span>
                <span class="category-count"><?= $category['listing_count'] ?> listings</span>
            </a>
        <?php endforeach; ?>
    </div>
    
    <!-- Categories with Subcategories -->
    <?php foreach ($parentCategories as $category): ?>
        <?php if (!empty($subcategories[$category['id']])): ?>
            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="text-xl font-semibold m-0"><?= htmlspecialchars($category['name']) ?></h2>
                </div>
                <div class="card-body">
                    <div class="listings-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
                        <?php foreach ($subcategories[$category['id']] as $sub): ?>
                            <a href="<?= BASE_PATH ?>/browse.php?category=<?= htmlspecialchars($sub['slug']) ?>" 
                               class="flex items-center gap-3 p-4 rounded-lg bg-secondary" 
                               style="transition: background-color var(--transition-fast);">
                                <span class="text-primary font-medium"><?= htmlspecialchars($sub['name']) ?></span>
                                <span class="text-muted text-sm">(<?= $sub['listing_count'] ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/Frontend/templates/footer.php'; ?>

