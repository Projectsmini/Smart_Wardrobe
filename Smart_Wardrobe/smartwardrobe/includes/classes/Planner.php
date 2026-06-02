<?php
/**
 * SmartWardrobe AI - Planner Class
 * Handles outfit planning and calendar features
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

class Planner {
    private $db;
    private $auth;
    private $outfit;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
        $this->outfit = new Outfit();
    }
    
    /**
     * Create a plan
     */
    public function createPlan($data) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        // Validate date
        $plannedDate = $data['planned_date'] ?? '';
        if (empty($plannedDate) || !strtotime($plannedDate)) {
            return ['success' => false, 'error' => 'Invalid date'];
        }
        
        // Check if date is in the past
        if (strtotime($plannedDate) < strtotime(date('Y-m-d'))) {
            return ['success' => false, 'error' => 'Cannot plan for past dates'];
        }
        
        $planId = $this->db->insert('planned_outfits', [
            'user_id' => $userId,
            'outfit_id' => $data['outfit_id'] ?? null,
            'planned_date' => $plannedDate,
            'event_name' => sanitize($data['event_name'] ?? ''),
            'location' => sanitize($data['location'] ?? ''),
            'notes' => sanitize($data['notes'] ?? ''),
            'reminder_enabled' => isset($data['reminder_enabled']) ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($planId) {
            // Log activity
            $this->db->insert('wardrobe_history', [
                'user_id' => $userId,
                'outfit_id' => $data['outfit_id'] ?? null,
                'activity_type' => 'planned_outfit',
                'activity_details' => json_encode([
                    'plan_id' => $planId,
                    'date' => $plannedDate,
                    'event' => $data['event_name'] ?? ''
                ])
            ]);
            
            return [
                'success' => true,
                'plan_id' => $planId,
                'message' => 'Outfit planned successfully'
            ];
        }
        
        return ['success' => false, 'error' => 'Failed to create plan'];
    }
    
    /**
     * Update plan
     */
    public function updatePlan($planId, $data) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        
        // Verify ownership
        $plan = $this->getPlan($planId);
        if (!$plan || $plan['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        
        $updateData = [];
        $fields = ['outfit_id', 'planned_date', 'event_name', 'location', 'notes', 'reminder_enabled'];
        
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $field === 'reminder_enabled' 
                    ? ($data[$field] ? 1 : 0) 
                    : sanitize($data[$field]);
            }
        }
        
        if (!empty($updateData)) {
            $this->db->update('planned_outfits', $updateData, 'plan_id = ? AND user_id = ?', [$planId, $userId]);
        }
        
        return ['success' => true, 'message' => 'Plan updated'];
    }
    
    /**
     * Delete plan
     */
    public function deletePlan($planId) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        $this->db->query("DELETE FROM planned_outfits WHERE plan_id = ? AND user_id = ?", [$planId, $userId]);
        
        return ['success' => true, 'message' => 'Plan deleted'];
    }
    
    /**
     * Get single plan
     */
    public function getPlan($planId) {
        $plan = $this->db->query(
            "SELECT po.*, o.outfit_name, o.occasion
             FROM planned_outfits po
             LEFT JOIN outfits o ON po.outfit_id = o.outfit_id
             WHERE po.plan_id = ?",
            [$planId]
        )->fetch();
        
        if ($plan && $plan['outfit_id']) {
            $plan['outfit'] = $this->outfit->getOutfit($plan['outfit_id']);
        }
        
        return $plan;
    }
    
    /**
     * Get plans for date range
     */
    public function getPlans($startDate = null, $endDate = null) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        
        $where = "po.user_id = ?";
        $params = [$userId];
        
        if ($startDate) {
            $where .= " AND po.planned_date >= ?";
            $params[] = $startDate;
        }
        
        if ($endDate) {
            $where .= " AND po.planned_date <= ?";
            $params[] = $endDate;
        }
        
        $plans = $this->db->query(
            "SELECT po.*, o.outfit_name, o.occasion
             FROM planned_outfits po
             LEFT JOIN outfits o ON po.outfit_id = o.outfit_id
             WHERE {$where}
             ORDER BY po.planned_date ASC",
            $params
        )->fetchAll();
        
        // Add outfit details
        foreach ($plans as &$plan) {
            if ($plan['outfit_id']) {
                $plan['outfit'] = $this->outfit->getOutfit($plan['outfit_id']);
            }
        }
        
        return $plans;
    }
    
    /**
     * Get plans for calendar (grouped by date)
     */
    public function getCalendarData($month = null, $year = null) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $month = $month ?? date('m');
        $year = $year ?? date('Y');
        
        $startDate = date('Y-m-01', strtotime("{$year}-{$month}-01"));
        $endDate = date('Y-m-t', strtotime($startDate));
        
        $plans = $this->getPlans($startDate, $endDate);
        
        // Group by date
        $calendar = [];
        foreach ($plans as $plan) {
            $date = $plan['planned_date'];
            if (!isset($calendar[$date])) {
                $calendar[$date] = [];
            }
            $calendar[$date][] = $plan;
        }
        
        return $calendar;
    }
    
    /**
     * Mark plan as completed
     */
    public function markCompleted($planId) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        $plan = $this->getPlan($planId);
        
        if (!$plan || $plan['user_id'] != $userId) {
            return ['success' => false, 'error' => 'Plan not found'];
        }
        
        // Mark plan as completed
        $this->db->update('planned_outfits', ['is_completed' => 1], 'plan_id = ?', [$planId]);
        
        // If outfit is associated, mark it as worn
        if ($plan['outfit_id']) {
            $this->outfit->markAsWorn($plan['outfit_id'], $plan['event_name'] ?? '');
        }
        
        return ['success' => true, 'message' => 'Plan marked as completed'];
    }
    
    /**
     * Get upcoming plans
     */
    public function getUpcoming($limit = 5) {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        $today = date('Y-m-d');
        
        return $this->db->query(
            "SELECT po.*, o.outfit_name, o.occasion
             FROM planned_outfits po
             LEFT JOIN outfits o ON po.outfit_id = o.outfit_id
             WHERE po.user_id = ? AND po.planned_date >= ? AND po.is_completed = 0
             ORDER BY po.planned_date ASC
             LIMIT ?",
            [$userId, $today, $limit]
        )->fetchAll();
    }
    
    /**
     * Get overdue plans
     */
    public function getOverdue() {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $userId = $this->auth->getUserId();
        $today = date('Y-m-d');
        
        return $this->db->query(
            "SELECT po.*, o.outfit_name
             FROM planned_outfits po
             LEFT JOIN outfits o ON po.outfit_id = o.outfit_id
             WHERE po.user_id = ? AND po.planned_date < ? AND po.is_completed = 0
             ORDER BY po.planned_date ASC",
            [$userId, $today]
        )->fetchAll();
    }
}
