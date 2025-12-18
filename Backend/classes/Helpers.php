<?php
/**
 * Helper Functions
 * Common utility functions used throughout the application
 */

class Helpers {
    
    /**
     * Sanitize user input
     * @param string $input
     * @return string
     */
    public static function sanitize(string $input): string {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Generate a URL-friendly slug
     * @param string $text
     * @return string
     */
    public static function slugify(string $text): string {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        return $text ?: 'n-a';
    }
    
    /**
     * Format date for display
     * @param string $date
     * @param string $format
     * @return string
     */
    public static function formatDate(string $date, string $format = 'M j, Y'): string {
        return date($format, strtotime($date));
    }
    
    /**
     * Format time ago
     * @param string $datetime
     * @return string
     */
    public static function timeAgo(string $datetime): string {
        $time = strtotime($datetime);
        $diff = time() - $time;
        
        if ($diff < 60) {
            return 'Just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 2592000) {
            $weeks = floor($diff / 604800);
            return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
        } else {
            return self::formatDate($datetime);
        }
    }
    
    /**
     * Format price for display
     * @param float|null $price
     * @param string $priceType
     * @return string
     */
    public static function formatPrice(?float $price, string $priceType = 'fixed'): string {
        switch ($priceType) {
            case 'free':
                return 'Free';
            case 'contact':
                return 'Contact for price';
            case 'negotiable':
                return '$' . number_format($price, 2) . ' (Negotiable)';
            default:
                return '$' . number_format($price, 2);
        }
    }
    
    /**
     * Generate CSRF token
     * @return string
     */
    public static function generateCSRFToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     * @param string $token
     * @return bool
     */
    public static function verifyCSRFToken(string $token): bool {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Redirect to URL
     * @param string $url (relative path like '/browse.php' or full URL)
     * @param int $statusCode
     */
    public static function redirect(string $url, int $statusCode = 302): void {
        // If URL starts with '/' and doesn't start with '//', prepend BASE_PATH
        if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
            $url = BASE_PATH . $url;
        }
        header("Location: " . $url, true, $statusCode);
        exit;
    }
    
    /**
     * Flash message system - Set message
     * @param string $type (success, error, warning, info)
     * @param string $message
     */
    public static function setFlash(string $type, string $message): void {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }
    
    /**
     * Flash message system - Get and clear message
     * @return array|null
     */
    public static function getFlash(): ?array {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
    
    /**
     * Check if flash message exists
     * @return bool
     */
    public static function hasFlash(): bool {
        return isset($_SESSION['flash']);
    }
    
    /**
     * Get file extension
     * @param string $filename
     * @return string
     */
    public static function getExtension(string $filename): string {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }
    
    /**
     * Generate unique filename
     * @param string $originalName
     * @return string
     */
    public static function generateFilename(string $originalName): string {
        $extension = self::getExtension($originalName);
        return uniqid('img_', true) . '.' . $extension;
    }
    
    /**
     * Truncate text
     * @param string $text
     * @param int $length
     * @param string $suffix
     * @return string
     */
    public static function truncate(string $text, int $length = 100, string $suffix = '...'): string {
        if (strlen($text) <= $length) {
            return $text;
        }
        return substr($text, 0, $length) . $suffix;
    }
    
    /**
     * Get star rating HTML
     * @param float $rating
     * @param bool $showNumber
     * @return string
     */
    public static function starRating(float $rating, bool $showNumber = true): string {
        $fullStars = floor($rating);
        $halfStar = ($rating - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
        
        $html = '<span class="star-rating">';
        
        for ($i = 0; $i < $fullStars; $i++) {
            $html .= '<span class="star full">★</span>';
        }
        
        if ($halfStar) {
            $html .= '<span class="star half">★</span>';
        }
        
        for ($i = 0; $i < $emptyStars; $i++) {
            $html .= '<span class="star empty">☆</span>';
        }
        
        if ($showNumber) {
            $html .= '<span class="rating-number">' . number_format($rating, 1) . '</span>';
        }
        
        $html .= '</span>';
        
        return $html;
    }
    
    /**
     * JSON response helper
     * @param array $data
     * @param int $statusCode
     */
    public static function jsonResponse(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    /**
     * Check if request is AJAX
     * @return bool
     */
    public static function isAjax(): bool {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Get current URL
     * @return string
     */
    public static function getCurrentUrl(): string {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    }
    
    /**
     * Paginate array
     * @param int $totalItems
     * @param int $currentPage
     * @param int $perPage
     * @return array
     */
    public static function paginate(int $totalItems, int $currentPage = 1, int $perPage = LISTINGS_PER_PAGE): array {
        $totalPages = ceil($totalItems / $perPage);
        $currentPage = max(1, min($currentPage, $totalPages));
        $offset = ($currentPage - 1) * $perPage;
        
        return [
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'offset' => $offset,
            'has_prev' => $currentPage > 1,
            'has_next' => $currentPage < $totalPages
        ];
    }
}

