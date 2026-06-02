<?php
/**
 * SmartWardrobe AI - Outfit Class
 * Handles outfit management and AI recommendations
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

class Outfit {
    private $db;
    private $auth;
    private $wardrobe;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
        $this->wardrobe = new Wardrobe();
    }
    
    /**
     * Create new outfit
     */
    public function createOutfit($data) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        // Decode JSON string if needed (JS sends it as a JSON string)
        $itemIds = $data['item_ids'] ?? [];
        if (is_string($itemIds)) {
            $itemIds = json_decode($itemIds, true) ?? [];
        }
        
        if (count($itemIds) < 2) {
            return ['success' => false, 'error' => 'An outfit must have at least 2 items'];
        }
        
        // Create outfit
        $outfitId = $this->db->insert('outfits', [
            'user_id' => $userId,
            'outfit_name' => sanitize($data['outfit_name']),
            'outfit_description' => sanitize($data['outfit_description'] ?? ''),
            'occasion' => $data['occasion'] ?? 'casual',
            'season' => $data['season'] ?? 'all',
            'ai_generated' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($outfitId) {
            // Add items to outfit
            $sortOrder = 1;
            foreach ($itemIds as $itemId) {
                $this->db->insert('outfit_items', [
                    'outfit_id' => $outfitId,
                    'item_id' => (int)$itemId,
                    'sort_order' => $sortOrder++
                ]);
            }
            
            return [
                'success' => true,
                'outfit_id' => $outfitId,
                'message' => 'Outfit created successfully'
            ];
        }
        
        return ['success' => false, 'error' => 'Failed to create outfit'];
    }
    
    /**
     * Update outfit
     */
    public function updateOutfit($outfitId, $data) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        $outfit = $this->getOutfit($outfitId);
        
        if (!$outfit || $outfit['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Outfit not found or access denied'];
        }
        
        $updateData = [];
        $fields = ['outfit_name', 'outfit_description', 'occasion', 'season'];
        
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = sanitize($data[$field]);
            }
        }
        
        if (!empty($updateData)) {
            $this->db->update('outfits', $updateData, 'outfit_id = ? AND user_id = ?', [$outfitId, $userId]);
        }
        
        // Update items if provided
        if (isset($data['item_ids'])) {
            $itemIds = $data['item_ids'];
            if (is_string($itemIds)) {
                $itemIds = json_decode($itemIds, true) ?? [];
            }

            // Remove existing items
            $this->db->query("DELETE FROM outfit_items WHERE outfit_id = ?", [$outfitId]);
            
            // Add new items
            $sortOrder = 1;
            foreach ($itemIds as $itemId) {
                $this->db->insert('outfit_items', [
                    'outfit_id' => $outfitId,
                    'item_id' => (int)$itemId,
                    'sort_order' => $sortOrder++
                ]);
            }
        }
        
        return ['success' => true, 'message' => 'Outfit updated successfully'];
    }
    
    /**
     * Delete outfit
     */
    public function deleteOutfit($outfitId) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        // Soft delete
        $this->db->update('outfits', ['is_active' => 0], 'outfit_id = ? AND user_id = ?', [$outfitId, $userId]);
        
        return ['success' => true, 'message' => 'Outfit deleted successfully'];
    }
    
    /**
     * Get single outfit with items
     */
    public function getOutfit($outfitId) {
        $outfit = $this->db->query(
            "SELECT o.*, 
                    DATEDIFF(CURDATE(), o.last_worn_date) as days_since_worn
             FROM outfits o
             WHERE o.outfit_id = ? AND o.is_active = 1",
            [$outfitId]
        )->fetch();
        
        if ($outfit) {
            $outfit['items'] = $this->getOutfitItems($outfitId);
        }
        
        return $outfit;
    }
    
    /**
     * Get items in outfit
     */
    public function getOutfitItems($outfitId) {
        // FIXED: Using 'clothing_items' as per your actual database schema
        return $this->db->query(
            "SELECT ci.*, c.category_name, c.category_icon, oi.sort_order,
                    DATEDIFF(CURDATE(), ci.last_worn_date) as days_since_worn
             FROM outfit_items oi
             JOIN clothing_items ci ON oi.item_id = ci.item_id
             JOIN categories c ON ci.category_id = c.category_id
             WHERE oi.outfit_id = ? AND ci.is_active = 1
             ORDER BY oi.sort_order ASC",
            [$outfitId]
        )->fetchAll();
    }
    
    /**
     * Get all outfits for user
     */
    public function getOutfits($filters = []) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        $where = "o.user_id = ? AND o.is_active = 1";
        $params = [$userId];
        
        if (!empty($filters['occasion'])) {
            $where .= " AND (o.occasion = ? OR o.occasion = 'all')";
            $params[] = $filters['occasion'];
        }
        
        if (!empty($filters['season'])) {
            $where .= " AND (o.season = ? OR o.season = 'all')";
            $params[] = $filters['season'];
        }
        
        if (isset($filters['favorite'])) {
            $where .= " AND o.favorite_status = ?";
            $params[] = $filters['favorite'] ? 1 : 0;
        }
        
        if (isset($filters['ai_generated'])) {
            $where .= " AND o.ai_generated = ?";
            $params[] = $filters['ai_generated'] ? 1 : 0;
        }
        
        $orderBy = 'o.created_at DESC';
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'name':
                    $orderBy = 'o.outfit_name ASC';
                    break;
                case 'wear_count':
                    $orderBy = 'o.wear_count DESC';
                    break;
                case 'recently_worn':
                    $orderBy = 'o.last_worn_date DESC';
                    break;
            }
        }
        
        $outfits = $this->db->query(
            "SELECT o.*, 
                    DATEDIFF(CURDATE(), o.last_worn_date) as days_since_worn,
                    (SELECT COUNT(*) FROM outfit_items WHERE outfit_id = o.outfit_id) as item_count
             FROM outfits o
             WHERE {$where}
             ORDER BY {$orderBy}",
            $params
        )->fetchAll();
        
        // Add items to each outfit
        foreach ($outfits as &$outfit) {
            $outfit['items'] = $this->getOutfitItems($outfit['outfit_id']);
        }
        
        return $outfits;
    }
    
    /**
     * Mark outfit as worn
     */
    public function markAsWorn($outfitId, $occasion = '') {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        $outfit = $this->getOutfit($outfitId);
        
        if (!$outfit || $outfit['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Outfit not found'];
        }
        
        $today = date('Y-m-d');
        
        // Check repetition warning
        $repetitionWarning = null;
        if ($outfit['last_worn_date'] == $today) {
            $repetitionWarning = 'This outfit was already worn today!';
        } elseif ($outfit['days_since_worn'] !== null && $outfit['days_since_worn'] <= 3) {
            $repetitionWarning = "This outfit was worn {$outfit['days_since_worn']} day(s) ago";
        }
        
        // Update outfit
        $this->db->update('outfits', [
            'wear_count' => $outfit['wear_count'] + 1,
            'last_worn_date' => $today
        ], 'outfit_id = ?', [$outfitId]);
        
        // Update all items in outfit (FIXED: Using 'clothing_items' as per your database)
        foreach ($outfit['items'] as $item) {
            $this->db->query(
                "UPDATE clothing_items 
                 SET wear_count = wear_count + 1, last_worn_date = ? 
                 WHERE item_id = ?",
                [$today, $item['item_id']]
            );
        }
        
        // Log activity
        $this->db->insert('wardrobe_history', [
            'user_id' => $userId,
            'outfit_id' => $outfitId,
            'activity_type' => 'wore_outfit',
            'activity_details' => json_encode([
                'occasion' => $occasion,
                'date' => $today,
                'repetition_warning' => $repetitionWarning
            ])
        ]);
        
        return [
            'success' => true,
            'message' => 'Outfit marked as worn',
            'warning' => $repetitionWarning
        ];
    }
    
    /**
     * Toggle favorite
     */
    public function toggleFavorite($outfitId) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        $outfit = $this->getOutfit($outfitId);
        
        if (!$outfit || $outfit['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Outfit not found'];
        }
        
        $newStatus = $outfit['favorite_status'] ? 0 : 1;
        $this->db->update('outfits', ['favorite_status' => $newStatus], 'outfit_id = ?', [$outfitId]);
        
        return ['success' => true, 'favorite' => $newStatus];
    }
    
    /**
     * Check for outfit repetition
     */
    public function checkRepetition($outfitId) {
        $outfit = $this->getOutfit($outfitId);
        
        if (!$outfit) {
            return ['status' => 'not_found'];
        }
        
        $daysSince = $outfit['days_since_worn'];
        
        if ($daysSince === null) {
            return ['status' => 'never_worn', 'message' => 'This outfit has never been worn'];
        }
        
        if ($daysSince == 0) {
            return ['status' => 'worn_today', 'message' => 'This outfit was worn today!', 'warning' => true];
        }
        
        if ($daysSince <= 3) {
            return ['status' => 'recently_worn', 'message' => "Worn {$daysSince} day(s) ago", 'warning' => true];
        }
        
        if ($daysSince <= 7) {
            return ['status' => 'this_week', 'message' => "Worn {$daysSince} days ago", 'info' => true];
        }
        
        return ['status' => 'safe', 'message' => "Last worn {$daysSince} days ago"];
    }
    
    /**
     * Check for item conflicts in proposed outfit
     */
    public function checkItemConflicts($itemIds) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $conflicts = [];
        $today = date('Y-m-d');
        
        foreach ($itemIds as $itemId) {
            $item = $this->wardrobe->getItem($itemId);
            
            if ($item) {
                if ($item['last_worn_date'] == $today) {
                    $conflicts[] = [
                        'item_id' => $itemId,
                        'item_name' => $item['item_name'],
                        'type' => 'worn_today',
                        'message' => "{$item['item_name']} was worn today!"
                    ];
                } elseif ($item['days_since_worn'] !== null && $item['days_since_worn'] <= 2) {
                    $conflicts[] = [
                        'item_id' => $itemId,
                        'item_name' => $item['item_name'],
                        'type' => 'recently_worn',
                        'message' => "{$item['item_name']} was worn {$item['days_since_worn']} day(s) ago"
                    ];
                }
            }
        }
        
        return $conflicts;
    }
}