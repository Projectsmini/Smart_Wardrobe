<?php
/**
 * SmartWardrobe AI - History Class
 * Tracks and manages user activity history
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

class History {
    private $db;
    private $auth;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }
    
    /**
     * Get all history for user
     */
    public function getHistory($limit = 50, $offset = 0) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        return $this->db->query(
            "SELECT wh.*, 
                    o.outfit_name, o.ai_generated,
                    ci.item_name, ci.image_url,
                    c.category_name
             FROM wardrobe_history wh
             LEFT JOIN outfits o ON wh.outfit_id = o.outfit_id
             LEFT JOIN clothing_items ci ON wh.item_id = ci.item_id
             LEFT JOIN categories c ON ci.category_id = c.category_id
             WHERE wh.user_id = ?
             ORDER BY wh.timestamp DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        )->fetchAll();
    }
    
    /**
     * Get history by type
     */
    public function getByType($activityType, $limit = 20) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        return $this->db->query(
            "SELECT wh.*, o.outfit_name, ci.item_name
             FROM wardrobe_history wh
             LEFT JOIN outfits o ON wh.outfit_id = o.outfit_id
             LEFT JOIN clothing_items ci ON wh.item_id = ci.item_id
             WHERE wh.user_id = ? AND wh.activity_type = ?
             ORDER BY wh.timestamp DESC
             LIMIT ?",
            [$userId, $activityType, $limit]
        )->fetchAll();
    }
    
    /**
     * Get outfit wear history
     */
    public function getOutfitWearHistory($outfitId) {
        return $this->db->query(
            "SELECT * FROM wardrobe_history 
             WHERE outfit_id = ? AND activity_type = 'wore_outfit'
             ORDER BY timestamp DESC",
            [$outfitId]
        )->fetchAll();
    }
    
    /**
     * Get item wear history
     */
    public function getItemWearHistory($itemId) {
        return $this->db->query(
            "SELECT wh.*, o.outfit_name
             FROM wardrobe_history wh
             LEFT JOIN outfits o ON wh.outfit_id = o.outfit_id
             WHERE wh.item_id = ? AND wh.activity_type = 'wore_outfit'
             ORDER BY wh.timestamp DESC",
            [$itemId]
        )->fetchAll();
    }
    
    /**
     * Get activity statistics
     */
    public function getActivityStats($days = 30) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        $stats = [];
        
        // Total activities
        $stats['total_activities'] = $this->db->count(
            'wardrobe_history',
            'user_id = ? AND timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)',
            [$userId, $days]
        );
        
        // Outfits worn
        $stats['outfits_worn'] = $this->db->count(
            'wardrobe_history',
            'user_id = ? AND activity_type = ? AND timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)',
            [$userId, 'wore_outfit', $days]
        );
        
        // Items added
        $stats['items_added'] = $this->db->count(
            'wardrobe_history',
            'user_id = ? AND activity_type = ? AND timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)',
            [$userId, 'uploaded_item', $days]
        );
        
        // Outfits created
        $stats['outfits_created'] = $this->db->count(
            'wardrobe_history',
            'user_id = ? AND (activity_type = ? OR activity_type = ?) AND timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)',
            [$userId, 'created_outfit', 'ai_generated_outfit', $days]
        );
        
        // Activity by day
        $stats['daily_activity'] = $this->db->query(
            "SELECT DATE(timestamp) as date, COUNT(*) as count
             FROM wardrobe_history
             WHERE user_id = ? AND timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)
             GROUP BY DATE(timestamp)
             ORDER BY date DESC",
            [$userId, $days]
        )->fetchAll();
        
        // Most worn outfits
        $stats['most_worn_outfits'] = $this->db->query(
            "SELECT o.outfit_id, o.outfit_name, COUNT(*) as wear_count
             FROM wardrobe_history wh
             JOIN outfits o ON wh.outfit_id = o.outfit_id
             WHERE wh.user_id = ? AND wh.activity_type = 'wore_outfit'
             AND wh.timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)
             GROUP BY o.outfit_id
             ORDER BY wear_count DESC
             LIMIT 5",
            [$userId, $days]
        )->fetchAll();
        
        return $stats;
    }
    
    /**
     * Get recent activity timeline
     */
    public function getTimeline($limit = 20) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        $history = $this->db->query(
            "SELECT wh.*, 
                    o.outfit_name, o.ai_generated,
                    ci.item_name, ci.image_url,
                    c.category_name
             FROM wardrobe_history wh
             LEFT JOIN outfits o ON wh.outfit_id = o.outfit_id
             LEFT JOIN clothing_items ci ON wh.item_id = ci.item_id
             LEFT JOIN categories c ON ci.category_id = c.category_id
             WHERE wh.user_id = ?
             ORDER BY wh.timestamp DESC
             LIMIT ?",
            [$userId, $limit]
        )->fetchAll();
        
        // Format for timeline
        $timeline = [];
        foreach ($history as $item) {
            $date = date('Y-m-d', strtotime($item['timestamp']));
            if (!isset($timeline[$date])) {
                $timeline[$date] = [
                    'date' => $date,
                    'date_formatted' => date('l, M j', strtotime($date)),
                    'activities' => []
                ];
            }
            
            $timeline[$date]['activities'][] = [
                'time' => date('g:i A', strtotime($item['timestamp'])),
                'type' => $item['activity_type'],
                'description' => $this->formatActivityDescription($item),
                'details' => json_decode($item['activity_details'], true)
            ];
        }
        
        return array_values($timeline);
    }
    
    /**
     * Format activity description
     */
    private function formatActivityDescription($item) {
        $type = $item['activity_type'];
        
        switch ($type) {
            case 'uploaded_item':
                return "Added {$item['item_name']} to wardrobe";
            case 'created_outfit':
                return "Created outfit: {$item['outfit_name']}";
            case 'ai_generated_outfit':
                return "AI generated outfit: {$item['outfit_name']}";
            case 'wore_outfit':
                return "Wore outfit: {$item['outfit_name']}";
            case 'edited_item':
                return "Updated {$item['item_name']}";
            case 'deleted_item':
                return "Removed an item from wardrobe";
            case 'favorited':
                return "Updated favorite status";
            case 'planned_outfit':
                return "Planned outfit for an event";
            default:
                return "Activity recorded";
        }
    }
    
    /**
     * Get activity feed for dashboard
     */
    public function getDashboardFeed($limit = 10) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        return $this->db->query(
            "SELECT wh.*, 
                    o.outfit_name,
                    ci.item_name, ci.image_url
             FROM wardrobe_history wh
             LEFT JOIN outfits o ON wh.outfit_id = o.outfit_id
             LEFT JOIN clothing_items ci ON wh.item_id = ci.item_id
             WHERE wh.user_id = ?
             ORDER BY wh.timestamp DESC
             LIMIT ?",
            [$userId, $limit]
        )->fetchAll();
    }
}
