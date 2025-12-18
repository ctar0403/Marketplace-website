<?php
/**
 * Profile Page
 * Shows user profile information and their listings
 */

require_once __DIR__ . '/Backend/config/config.php';

// Require login
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    Helpers::setFlash('info', 'Please sign in to view profiles.');
    Helpers::redirect('/login.php');
}

$currentUser = $auth->getCurrentUser();
$pdo = getDBConnection();

// Get user ID from URL or show current user's profile
$userId = isset($_GET['id']) ? (int)$_GET['id'] : $currentUser['id'];
$isOwnProfile = ($userId === (int)$currentUser['id']);

// Handle profile update
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwnProfile) {
    if (!Helpers::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $fullName = Helpers::sanitize($_POST['full_name'] ?? '');
        $phone = Helpers::sanitize($_POST['phone'] ?? '');
        $city = Helpers::sanitize($_POST['city'] ?? '');
        $province = Helpers::sanitize($_POST['province'] ?? '');
        
        if (empty($fullName)) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE profiles 
                    SET full_name = ?, phone = ?, city = ?, province = ?, updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([$fullName, $phone, $city, $province, $userId]);
                $success = 'Profile updated successfully!';
                
                // Refresh current user data
                $currentUser = $auth->getCurrentUser();
            } catch (PDOException $e) {
                error_log("Profile update error: " . $e->getMessage());
                $errors[] = 'Failed to update profile. Please try again.';
            }
        }
    }
}

// Get user profile
$stmt = $pdo->prepare("
    SELECT u.id, u.email, u.created_at as joined_date, u.status,
           p.full_name, p.phone, p.city, p.province, p.profile_picture,
           p.average_rating, p.total_ratings
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$profile = $stmt->fetch();

if (!$profile) {
    Helpers::setFlash('error', 'User not found.');
    Helpers::redirect('/browse.php');
}

// Get user's active listings
$listingsStmt = $pdo->prepare("
    SELECT l.*, 
           c.name as category_name,
           (SELECT image_path FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) as primary_image
    FROM listings l
    LEFT JOIN categories c ON l.category_id = c.id
    WHERE l.user_id = ? AND l.status = 'active'
    ORDER BY l.created_at DESC
    LIMIT 12
");
$listingsStmt->execute([$userId]);
$listings = $listingsStmt->fetchAll();

// Get listing count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM listings WHERE user_id = ? AND status = 'active'");
$countStmt->execute([$userId]);
$listingCount = $countStmt->fetchColumn();

// Get user's reviews
$reviewsStmt = $pdo->prepare("
    SELECT r.*, 
           p.full_name as reviewer_name, p.profile_picture as reviewer_picture,
           u.email as reviewer_email
    FROM reviews r
    LEFT JOIN users u ON r.reviewer_id = u.id
    LEFT JOIN profiles p ON u.id = p.user_id
    WHERE r.reviewed_id = ? AND r.is_visible = 1
    ORDER BY r.created_at DESC
    LIMIT 5
");
$reviewsStmt->execute([$userId]);
$reviews = $reviewsStmt->fetchAll();

$pageTitle = ($profile['full_name'] ?? 'User Profile') . ' - ' . SITE_NAME;

include __DIR__ . '/Frontend/templates/header.php';
?>

<div class="container">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar">
            <?php if ($profile['profile_picture']): ?>
                <img src="<?= BASE_PATH ?>/uploads/profiles/<?= htmlspecialchars($profile['profile_picture']) ?>" 
                     alt="<?= htmlspecialchars($profile['full_name']) ?>">
            <?php else: ?>
                <?= strtoupper(substr($profile['full_name'] ?? $profile['email'], 0, 1)) ?>
            <?php endif; ?>
        </div>
        
        <div class="profile-info">
            <h1><?= htmlspecialchars($profile['full_name'] ?? 'User') ?></h1>
            
            <div class="profile-meta">
                <?php if ($profile['city']): ?>
                    <span class="profile-meta-item">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <?= htmlspecialchars($profile['city']) ?><?= $profile['province'] ? ', ' . htmlspecialchars($profile['province']) : '' ?>
                    </span>
                <?php endif; ?>
                
                <span class="profile-meta-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    Member since <?= Helpers::formatDate($profile['joined_date'], 'F Y') ?>
                </span>
                
                <span class="profile-meta-item">
                    <?= Helpers::starRating($profile['average_rating'] ?? 0) ?>
                    <span class="text-secondary">(<?= $profile['total_ratings'] ?? 0 ?> reviews)</span>
                </span>
            </div>
        </div>
        
        <?php if ($isOwnProfile): ?>
            <div class="profile-actions">
                <button class="btn btn-secondary" onclick="document.getElementById('editProfileModal').classList.add('active')">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    Edit Profile
                </button>
            </div>
        <?php else: ?>
            <div class="profile-actions">
                <a href="<?= BASE_PATH ?>/messages.php?user=<?= $profile['id'] ?>" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Send Message
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Profile Content -->
    <div class="profile-content">
        <!-- Profile Stats -->
        <div class="stats-grid mb-8">
            <div class="stat-card">
                <div class="stat-number"><?= $listingCount ?></div>
                <div class="stat-label">Active Listings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= number_format($profile['average_rating'] ?? 0, 1) ?></div>
                <div class="stat-label">Average Rating</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $profile['total_ratings'] ?? 0 ?></div>
                <div class="stat-label">Reviews</div>
            </div>
        </div>

        <!-- User's Listings -->
        <section class="profile-section mb-8">
            <div class="section-header">
                <h2><?= $isOwnProfile ? 'My Listings' : 'Listings' ?></h2>
                <?php if ($isOwnProfile): ?>
                    <a href="<?= BASE_PATH ?>/post-listing.php" class="btn btn-primary btn-sm">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Post New Ad
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($listings)): ?>
                <div class="empty-state-small">
                    <p><?= $isOwnProfile ? 'You haven\'t posted any listings yet.' : 'No active listings.' ?></p>
                    <?php if ($isOwnProfile): ?>
                        <a href="<?= BASE_PATH ?>/post-listing.php" class="btn btn-primary mt-4">Post Your First Ad</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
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
                            </div>
                            <div class="listing-card-content">
                                <h3 class="listing-card-title"><?= htmlspecialchars($listing['title']) ?></h3>
                                <p class="listing-card-price"><?= Helpers::formatPrice($listing['price'], $listing['price_type']) ?></p>
                                <div class="listing-card-meta">
                                    <span><?= htmlspecialchars($listing['city']) ?></span>
                                    <span><?= Helpers::timeAgo($listing['created_at']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Reviews Section -->
        <section class="profile-section">
            <div class="section-header">
                <h2>Reviews</h2>
            </div>
            
            <?php if (empty($reviews)): ?>
                <div class="empty-state-small">
                    <p>No reviews yet.</p>
                </div>
            <?php else: ?>
                <div class="reviews-list">
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div class="avatar avatar-sm">
                                    <?php if ($review['reviewer_picture']): ?>
                                        <img src="<?= BASE_PATH ?>/uploads/profiles/<?= htmlspecialchars($review['reviewer_picture']) ?>" alt="">
                                    <?php else: ?>
                                        <?= strtoupper(substr($review['reviewer_name'] ?? $review['reviewer_email'], 0, 1)) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="review-meta">
                                    <span class="reviewer-name"><?= htmlspecialchars($review['reviewer_name'] ?? 'User') ?></span>
                                    <span class="review-date"><?= Helpers::timeAgo($review['created_at']) ?></span>
                                </div>
                                <div class="review-rating">
                                    <?= Helpers::starRating($review['rating'], false) ?>
                                </div>
                            </div>
                            <?php if ($review['comment']): ?>
                                <p class="review-comment"><?= htmlspecialchars($review['comment']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php if ($isOwnProfile): ?>
<!-- Edit Profile Modal -->
<div class="modal-backdrop" id="editProfileModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Edit Profile</h3>
            <button class="modal-close" onclick="document.getElementById('editProfileModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" action="<?= BASE_PATH ?>/profile.php">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= Helpers::generateCSRFToken() ?>">
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error mb-4">
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success mb-4">
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="full_name" class="form-label required">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" 
                           value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" class="form-input" 
                           value="<?= htmlspecialchars($profile['email']) ?>" disabled>
                    <p class="form-hint">Email cannot be changed</p>
                </div>
                
                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-input" 
                           value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="city" class="form-label">City</label>
                        <input type="text" id="city" name="city" class="form-input" 
                               value="<?= htmlspecialchars($profile['city'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="province" class="form-label">Province</label>
                        <select id="province" name="province" class="form-input">
                            <option value="">Select Province</option>
                            <?php 
                            $provinces = ['AB' => 'Alberta', 'BC' => 'British Columbia', 'MB' => 'Manitoba', 
                                         'NB' => 'New Brunswick', 'NL' => 'Newfoundland and Labrador', 
                                         'NS' => 'Nova Scotia', 'NT' => 'Northwest Territories', 
                                         'NU' => 'Nunavut', 'ON' => 'Ontario', 'PE' => 'Prince Edward Island', 
                                         'QC' => 'Quebec', 'SK' => 'Saskatchewan', 'YT' => 'Yukon'];
                            foreach ($provinces as $code => $name): ?>
                                <option value="<?= $code ?>" <?= ($profile['province'] ?? '') === $code ? 'selected' : '' ?>>
                                    <?= $name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" 
                        onclick="document.getElementById('editProfileModal').classList.remove('active')">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($errors) || $success): ?>
<script>
    document.getElementById('editProfileModal').classList.add('active');
</script>
<?php endif; ?>
<?php endif; ?>

<style>
.profile-header {
    display: flex;
    align-items: center;
    gap: var(--space-6);
    padding: var(--space-8);
    background-color: var(--bg-card);
    border: var(--border-width) solid var(--border-primary);
    border-radius: var(--radius-lg);
    margin-bottom: var(--space-8);
}

@media (max-width: 768px) {
    .profile-header {
        flex-direction: column;
        text-align: center;
    }
    
    .profile-actions {
        width: 100%;
    }
    
    .profile-actions .btn {
        width: 100%;
    }
}

.profile-meta-item {
    display: inline-flex;
    align-items: center;
    gap: var(--space-1);
}

.profile-actions {
    margin-left: auto;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--space-4);
}

@media (max-width: 640px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

.stat-card {
    background-color: var(--bg-card);
    border: var(--border-width) solid var(--border-primary);
    border-radius: var(--radius-lg);
    padding: var(--space-5);
    text-align: center;
}

.stat-number {
    font-size: var(--text-3xl);
    font-weight: var(--font-bold);
    color: var(--color-accent);
    margin-bottom: var(--space-1);
}

.stat-label {
    color: var(--text-secondary);
    font-size: var(--text-sm);
}

.profile-section {
    background-color: var(--bg-card);
    border: var(--border-width) solid var(--border-primary);
    border-radius: var(--radius-lg);
    padding: var(--space-6);
}

.section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--space-6);
    padding-bottom: var(--space-4);
    border-bottom: var(--border-width) solid var(--border-primary);
}

.section-header h2 {
    margin: 0;
    font-size: var(--text-xl);
}

.empty-state-small {
    text-align: center;
    padding: var(--space-8);
    color: var(--text-secondary);
}

.reviews-list {
    display: flex;
    flex-direction: column;
    gap: var(--space-4);
}

.review-card {
    padding: var(--space-4);
    background-color: var(--bg-secondary);
    border-radius: var(--radius-md);
}

.review-header {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    margin-bottom: var(--space-3);
}

.review-meta {
    flex: 1;
}

.reviewer-name {
    display: block;
    font-weight: var(--font-medium);
    color: var(--text-primary);
}

.review-date {
    font-size: var(--text-xs);
    color: var(--text-tertiary);
}

.review-comment {
    color: var(--text-secondary);
    margin: 0;
    line-height: var(--leading-relaxed);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
}

@media (max-width: 480px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include __DIR__ . '/Frontend/templates/footer.php'; ?>

