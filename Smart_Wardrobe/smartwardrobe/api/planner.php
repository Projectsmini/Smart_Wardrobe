<?php
/**
 * SmartWardrobe AI - Planner API
 * Handles outfit planning AJAX requests
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$auth = new Auth();
$planner = new Planner();

// Require authentication
$auth->requireLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_plans':
        handleGetPlans($planner);
        break;
        
    case 'get_plan':
        handleGetPlan($planner);
        break;
        
    case 'create_plan':
        handleCreatePlan($planner);
        break;
        
    case 'update_plan':
        handleUpdatePlan($planner);
        break;
        
    case 'delete_plan':
        handleDeletePlan($planner);
        break;
        
    case 'mark_completed':
        handleMarkCompleted($planner);
        break;
        
    case 'get_calendar':
        handleGetCalendar($planner);
        break;
        
    case 'get_upcoming':
        handleGetUpcoming($planner);
        break;
        
    default:
        jsonResponse(false, 'Invalid action', null, 400);
}

/**
 * Get plans
 */
function handleGetPlans($planner) {
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    
    $plans = $planner->getPlans($startDate, $endDate);
    jsonResponse(true, 'Plans retrieved', ['plans' => $plans]);
}

/**
 * Get single plan
 */
function handleGetPlan($planner) {
    $planId = (int)($_GET['plan_id'] ?? 0);
    
    if (!$planId) {
        jsonResponse(false, 'Plan ID required', null, 400);
    }
    
    $plan = $planner->getPlan($planId);
    
    if ($plan) {
        jsonResponse(true, 'Plan found', ['plan' => $plan]);
    } else {
        jsonResponse(false, 'Plan not found', null, 404);
    }
}

/**
 * Create plan
 */
function handleCreatePlan($planner) {
    verifyCsrf();
    
    $data = [
        'outfit_id' => $_POST['outfit_id'] ?? null,
        'planned_date' => $_POST['planned_date'] ?? '',
        'event_name' => $_POST['event_name'] ?? '',
        'location' => $_POST['location'] ?? '',
        'notes' => $_POST['notes'] ?? '',
        'reminder_enabled' => isset($_POST['reminder_enabled'])
    ];
    
    $result = $planner->createPlan($data);
    
    if ($result['success']) {
        jsonResponse(true, $result['message'], ['plan_id' => $result['plan_id']]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Update plan
 */
function handleUpdatePlan($planner) {
    verifyCsrf();
    
    $planId = (int)($_POST['plan_id'] ?? 0);
    
    if (!$planId) {
        jsonResponse(false, 'Plan ID required', null, 400);
    }
    
    $data = $_POST;
    $result = $planner->updatePlan($planId, $data);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Delete plan
 */
function handleDeletePlan($planner) {
    verifyCsrf();
    
    $planId = (int)($_POST['plan_id'] ?? 0);
    
    if (!$planId) {
        jsonResponse(false, 'Plan ID required', null, 400);
    }
    
    $result = $planner->deletePlan($planId);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Mark plan as completed
 */
function handleMarkCompleted($planner) {
    verifyCsrf();
    
    $planId = (int)($_POST['plan_id'] ?? 0);
    
    if (!$planId) {
        jsonResponse(false, 'Plan ID required', null, 400);
    }
    
    $result = $planner->markCompleted($planId);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Get calendar data
 */
function handleGetCalendar($planner) {
    $month = (int)($_GET['month'] ?? date('m'));
    $year = (int)($_GET['year'] ?? date('Y'));
    
    $calendar = $planner->getCalendarData($month, $year);
    jsonResponse(true, 'Calendar data retrieved', ['calendar' => $calendar]);
}

/**
 * Get upcoming plans
 */
function handleGetUpcoming($planner) {
    $limit = (int)($_GET['limit'] ?? 5);
    $plans = $planner->getUpcoming($limit);
    jsonResponse(true, 'Upcoming plans retrieved', ['plans' => $plans]);
}
