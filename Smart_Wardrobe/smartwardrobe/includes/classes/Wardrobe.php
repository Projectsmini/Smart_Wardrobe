<?php
/**
 * SmartWardrobe AI - Wardrobe Class
 * Handles clothing item management
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

class Wardrobe {
    private $db;
    private $auth;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }
    
    /**
     * Get all categories
     */
    public function getCategories() {
        return $this->db->query(
            "SELECT * FROM categories ORDER BY sort_order ASC"
        )->fetchAll();
    }
    
    /**
     * Get category by ID
     */
    public function getCategory($categoryId) {
        return $this->db->findById('categories', $categoryId, 'category_id');
    }
    
    /**
     * Add new clothing item
     */
    public function addItem($data, $file = null) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        // Handle image upload
        $imageUrl = 'assets/uploads/clothes/default-item.svg';
        if ($file && isset($file['tmp_name']) && !empty($file['tmp_name'])) {
            $upload = uploadImage($file, 'clothes');
            if ($upload['success']) {
                $imageUrl = $upload['path'];
            }
        } elseif (!empty($data['image_url'])) {
            $imageUrl = $data['image_url'];
        }
        
        // Insert item
        $itemId = $this->db->insert('clothing_items', [
            'user_id' => $userId,
            'category_id' => (int)$data['category_id'],
            'item_name' => sanitize($data['item_name']),
            'item_description' => sanitize($data['item_description'] ?? ''),
            'color_primary' => sanitize($data['color_primary']),
            'color_secondary' => sanitize($data['color_secondary'] ?? ''),
            'material' => sanitize($data['material'] ?? ''),
            'brand' => sanitize($data['brand'] ?? ''),
            'size' => sanitize($data['size'] ?? ''),
            'image_url' => $imageUrl,
            'purchase_date' => $data['purchase_date'] ?? null,
            'purchase_price' => $data['purchase_price'] ?? null,
            'season' => $data['season'] ?? 'all',
            'occasion_type' => $data['occasion_type'] ?? 'all',
            'favorite_status' => isset($data['favorite_status']) ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($itemId) {
            return [
                'success' => true,
                'item_id' => $itemId,
                'message' => 'Item added successfully'
            ];
        }
        
        return ['success' => false, 'error' => 'Failed to add item'];
    }
    
    /**
     * Update clothing item
     */
    public function updateItem($itemId, $data, $file = null) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        // Verify ownership
        $item = $this->getItem($itemId);
        if (!$item || $item['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Item not found or access denied'];
        }
        
        $updateData = [];
        
        $fields = ['item_name', 'item_description', 'category_id', 'color_primary', 'color_secondary', 
                   'material', 'brand', 'size', 'purchase_date', 'purchase_price', 'season', 'occasion_type'];
        
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = sanitize($data[$field]);
            }
        }
        
        $updateData['favorite_status'] = isset($data['favorite_status']) ? 1 : 0;
        
        // Handle image upload
        if ($file && isset($file['tmp_name']) && !empty($file['tmp_name'])) {
            $upload = uploadImage($file, 'clothes');
            if ($upload['success']) {
                $updateData['image_url'] = $upload['path'];
            }
        }
        
        $this->db->update('clothing_items', $updateData, 'item_id = ? AND user_id = ?', [$itemId, $userId]);
        
        // Log activity
        $this->logActivity($itemId, 'edited_item', ['item_name' => $updateData['item_name'] ?? $item['item_name']]);
        
        return ['success' => true, 'message' => 'Item updated successfully'];
    }
    
    /**
     * Delete clothing item
     */
    public function deleteItem($itemId) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        // Get item before deletion for logging
        $item = $this->getItem($itemId);
        if (!$item || $item['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Item not found or access denied'];
        }
        
        // Soft delete
        $this->db->update('clothing_items', ['is_active' => 0], 'item_id = ? AND user_id = ?', [$itemId, $userId]);
        
        // Log activity
        $this->logActivity($itemId, 'deleted_item', ['item_name' => $item['item_name']]);
        
        return ['success' => true, 'message' => 'Item deleted successfully'];
    }
    
    /**
     * Get single item
     */
    public function getItem($itemId) {
        return $this->db->query(
            "SELECT ci.*, c.category_name, c.category_icon 
             FROM clothing_items ci 
             JOIN categories c ON ci.category_id = c.category_id 
             WHERE ci.item_id = ? AND ci.is_active = 1",
            [$itemId]
        )->fetch();
    }
    
    /**
     * Get all items for user
     */
    public function getItems($filters = []) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        $where = "ci.user_id = ? AND ci.is_active = 1";
        $params = [$userId];
        
        // Apply filters
        if (!empty($filters['category_id'])) {
            $where .= " AND ci.category_id = ?";
            $params[] = $filters['category_id'];
        }
        
        if (!empty($filters['season'])) {
            $where .= " AND (ci.season = ? OR ci.season = 'all')";
            $params[] = $filters['season'];
        }
        
        if (!empty($filters['occasion'])) {
            $where .= " AND (ci.occasion_type = ? OR ci.occasion_type = 'all')";
            $params[] = $filters['occasion'];
        }
        
        if (!empty($filters['color'])) {
            $where .= " AND (ci.color_primary LIKE ? OR ci.color_secondary LIKE ?)";
            $params[] = '%' . $filters['color'] . '%';
            $params[] = '%' . $filters['color'] . '%';
        }
        
        if (!empty($filters['search'])) {
            $where .= " AND (ci.item_name LIKE ? OR ci.brand LIKE ? OR ci.item_description LIKE ?)";
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }
        
        if (isset($filters['favorite'])) {
            $where .= " AND ci.favorite_status = ?";
            $params[] = $filters['favorite'] ? 1 : 0;
        }
        
        // Sorting
        $orderBy = 'ci.created_at DESC';
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'name':
                    $orderBy = 'ci.item_name ASC';
                    break;
                case 'wear_count':
                    $orderBy = 'ci.wear_count DESC';
                    break;
                case 'recently_worn':
                    $orderBy = 'ci.last_worn_date DESC';
                    break;
                case 'least_worn':
                    $orderBy = 'ci.wear_count ASC';
                    break;
            }
        }
        
        return $this->db->query(
            "SELECT ci.*, c.category_name, c.category_icon,
                    DATEDIFF(CURDATE(), ci.last_worn_date) as days_since_worn
             FROM clothing_items ci 
             JOIN categories c ON ci.category_id = c.category_id 
             WHERE {$where}
             ORDER BY {$orderBy}",
            $params
        )->fetchAll();
    }
    
    /**
     * Toggle favorite status
     */
    public function toggleFavorite($itemId) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        $item = $this->getItem($itemId);
        if (!$item || $item['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Item not found'];
        }
        
        $newStatus = $item['favorite_status'] ? 0 : 1;
        $this->db->update('clothing_items', ['favorite_status' => $newStatus], 'item_id = ?', [$itemId]);
        
        $this->logActivity($itemId, 'favorited', ['status' => $newStatus ? 'added' : 'removed']);
        
        return ['success' => true, 'favorite' => $newStatus];
    }
    
    /**
     * Mark item as worn
     */
    public function markAsWorn($itemId) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        $item = $this->getItem($itemId);
        if (!$item || $item['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Item not found'];
        }
        
        $today = date('Y-m-d');
        
        $this->db->update('clothing_items', [
            'wear_count' => $item['wear_count'] + 1,
            'last_worn_date' => $today
        ], 'item_id = ?', [$itemId]);
        
        return ['success' => true, 'message' => 'Item marked as worn today'];
    }
    
    /**
     * Get recently worn items
     */
    public function getRecentlyWorn($days = 7) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        return $this->db->query(
            "SELECT ci.*, c.category_name, DATEDIFF(CURDATE(), ci.last_worn_date) as days_since_worn
             FROM clothing_items ci
             JOIN categories c ON ci.category_id = c.category_id
             WHERE ci.user_id = ? AND ci.is_active = 1 
             AND ci.last_worn_date IS NOT NULL
             AND DATEDIFF(CURDATE(), ci.last_worn_date) <= ?
             ORDER BY ci.last_worn_date DESC",
            [$userId, $days]
        )->fetchAll();
    }
    
    /**
     * Get underused items
     */
    public function getUnderusedItems($days = 30) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        return $this->db->query(
            "SELECT ci.*, c.category_name, DATEDIFF(CURDATE(), ci.last_worn_date) as days_since_worn
             FROM clothing_items ci
             JOIN categories c ON ci.category_id = c.category_id
             WHERE ci.user_id = ? AND ci.is_active = 1
             AND (ci.last_worn_date IS NULL OR DATEDIFF(CURDATE(), ci.last_worn_date) >= ?)
             ORDER BY ci.wear_count ASC, ci.created_at DESC",
            [$userId, $days]
        )->fetchAll();
    }
    
    /**
     * Get statistics
     */
    public function getStats() {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        $stats = [];
        
        // Total items
        $stats['total_items'] = $this->db->count('clothing_items', 'user_id = ? AND is_active = 1', [$userId]);
        
        // Total outfits
        $stats['total_outfits'] = $this->db->count('outfits', 'user_id = ? AND is_active = 1', [$userId]);
        
        // Favorite items
        $stats['favorite_items'] = $this->db->count('clothing_items', 'user_id = ? AND is_active = 1 AND favorite_status = 1', [$userId]);
        
        // Total wears
        $stats['total_wears'] = (int) $this->db->query(
            "SELECT COALESCE(SUM(wear_count), 0) FROM clothing_items WHERE user_id = ? AND is_active = 1",
            [$userId]
        )->fetchColumn();
        
        // Most worn item
        $stats['most_worn'] = $this->db->query(
            "SELECT ci.*, c.category_name FROM clothing_items ci
             JOIN categories c ON ci.category_id = c.category_id
             WHERE ci.user_id = ? AND ci.is_active = 1 AND ci.wear_count > 0
             ORDER BY ci.wear_count DESC LIMIT 1",
            [$userId]
        )->fetch();
        
        // Least worn items
        $stats['least_worn'] = $this->db->query(
            "SELECT ci.*, c.category_name FROM clothing_items ci
             JOIN categories c ON ci.category_id = c.category_id
             WHERE ci.user_id = ? AND ci.is_active = 1
             ORDER BY ci.wear_count ASC LIMIT 5",
            [$userId]
        )->fetchAll();
        
        // Category breakdown
        $stats['category_breakdown'] = $this->db->query(
            "SELECT c.category_name, c.category_icon, COUNT(ci.item_id) as count
             FROM categories c
             LEFT JOIN clothing_items ci ON c.category_id = ci.category_id AND ci.user_id = ? AND ci.is_active = 1
             GROUP BY c.category_id
             HAVING count > 0
             ORDER BY count DESC",
            [$userId]
        )->fetchAll();
        
        // Recent activity
        $stats['recent_activity'] = $this->db->query(
            "SELECT * FROM wardrobe_history WHERE user_id = ? ORDER BY timestamp DESC LIMIT 10",
            [$userId]
        )->fetchAll();
        
        return $stats;
    }
    
    /**
     * Log activity
     */
    private function logActivity($itemId, $activityType, $details = []) {
        $this->db->insert('wardrobe_history', [
            'user_id' => $this->auth->getUserId(),
            'item_id' => $itemId,
            'activity_type' => $activityType,
            'activity_details' => json_encode($details)
        ]);
    }
}
