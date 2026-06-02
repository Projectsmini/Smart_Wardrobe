<?php
/**
 * SmartWardrobe AI - Wardrobe API
 * Handles clothing items AJAX requests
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
$wardrobe = new Wardrobe();

// Require authentication for all actions
$auth->requireLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Handle DELETE requests
if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $deleteData);
    $action = $deleteData['action'] ?? '';
    $_POST = $deleteData;
}

switch ($action) {
    case 'get_categories':
        handleGetCategories($wardrobe);
        break;
        
    case 'get_items':
        handleGetItems($wardrobe);
        break;
        
    case 'get_item':
        handleGetItem($wardrobe);
        break;
        
    case 'add_item':
        handleAddItem($wardrobe);
        break;
        
    case 'update_item':
        handleUpdateItem($wardrobe);
        break;
        
    case 'delete_item':
        handleDeleteItem($wardrobe);
        break;
        
    case 'toggle_favorite':
        handleToggleFavorite($wardrobe);
        break;
        
    case 'mark_worn':
        handleMarkWorn($wardrobe);
        break;
        
    case 'get_stats':
        handleGetStats($wardrobe);
        break;
        
    case 'get_recently_worn':
        handleGetRecentlyWorn($wardrobe);
        break;
        
    case 'get_underused':
        handleGetUnderused($wardrobe);
        break;
        
    default:
        jsonResponse(false, 'Invalid action', null, 400);
}

/**
 * Get all categories
 */
function handleGetCategories($wardrobe) {
    $categories = $wardrobe->getCategories();
    jsonResponse(true, 'Categories retrieved', ['categories' => $categories]);
}

/**
 * Get items with filters
 */
function handleGetItems($wardrobe) {
    $filters = [
        'category_id' => $_GET['category_id'] ?? null,
        'season' => $_GET['season'] ?? null,
        'occasion' => $_GET['occasion'] ?? null,
        'color' => $_GET['color'] ?? null,
        'search' => $_GET['search'] ?? null,
        'favorite' => isset($_GET['favorite']) ? (bool)$_GET['favorite'] : null,
        'sort' => $_GET['sort'] ?? null
    ];
    
    $items = $wardrobe->getItems($filters);
    jsonResponse(true, 'Items retrieved', ['items' => $items, 'count' => count($items)]);
}

/**
 * Get single item
 */
function handleGetItem($wardrobe) {
    $itemId = (int)($_GET['item_id'] ?? 0);
    
    if (!$itemId) {
        jsonResponse(false, 'Item ID required', null, 400);
    }
    
    $item = $wardrobe->getItem($itemId);
    
    if ($item) {
        jsonResponse(true, 'Item found', ['item' => $item]);
    } else {
        jsonResponse(false, 'Item not found', null, 404);
    }
}

/**
 * Add new item
 */
function handleAddItem($wardrobe) {
    verifyCsrf();
    
    $data = [
        'item_name' => $_POST['item_name'] ?? '',
        'item_description' => $_POST['item_description'] ?? '',
        'category_id' => $_POST['category_id'] ?? 0,
        'color_primary' => $_POST['color_primary'] ?? '',
        'color_secondary' => $_POST['color_secondary'] ?? '',
        'material' => $_POST['material'] ?? '',
        'brand' => $_POST['brand'] ?? '',
        'size' => $_POST['size'] ?? '',
        'purchase_date' => $_POST['purchase_date'] ?? null,
        'purchase_price' => $_POST['purchase_price'] ?? null,
        'season' => $_POST['season'] ?? 'all',
        'occasion_type' => $_POST['occasion_type'] ?? 'all',
        'favorite_status' => isset($_POST['favorite_status']),
        'image_url' => $_POST['image_url'] ?? ''
    ];
    
    if (empty($data['item_name']) || empty($data['category_id']) || empty($data['color_primary'])) {
        jsonResponse(false, 'Item name, category, and color are required', null, 400);
    }
    
    $file = $_FILES['image'] ?? null;
    $result = $wardrobe->addItem($data, $file);
    
    if ($result['success']) {
        jsonResponse(true, $result['message'], ['item_id' => $result['item_id']]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Update item
 */
function handleUpdateItem($wardrobe) {
    verifyCsrf();
    
    $itemId = (int)($_POST['item_id'] ?? 0);
    
    if (!$itemId) {
        jsonResponse(false, 'Item ID required', null, 400);
    }
    
    $data = $_POST;
    $file = $_FILES['image'] ?? null;
    
    $result = $wardrobe->updateItem($itemId, $data, $file);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Delete item
 */
function handleDeleteItem($wardrobe) {
    verifyCsrf();
    
    $itemId = (int)($_POST['item_id'] ?? 0);
    
    if (!$itemId) {
        jsonResponse(false, 'Item ID required', null, 400);
    }
    
    $result = $wardrobe->deleteItem($itemId);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Toggle favorite status
 */
function handleToggleFavorite($wardrobe) {
    verifyCsrf();
    
    $itemId = (int)($_POST['item_id'] ?? 0);
    
    if (!$itemId) {
        jsonResponse(false, 'Item ID required', null, 400);
    }
    
    $result = $wardrobe->toggleFavorite($itemId);
    
    if ($result['success']) {
        jsonResponse(true, 'Favorite status updated', ['favorite' => $result['favorite']]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Mark item as worn
 */
function handleMarkWorn($wardrobe) {
    verifyCsrf();
    
    $itemId = (int)($_POST['item_id'] ?? 0);
    
    if (!$itemId) {
        jsonResponse(false, 'Item ID required', null, 400);
    }
    
    $result = $wardrobe->markAsWorn($itemId);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Get wardrobe statistics
 */
function handleGetStats($wardrobe) {
    $stats = $wardrobe->getStats();
    jsonResponse(true, 'Statistics retrieved', ['stats' => $stats]);
}

/**
 * Get recently worn items
 */
function handleGetRecentlyWorn($wardrobe) {
    $days = (int)($_GET['days'] ?? 7);
    $items = $wardrobe->getRecentlyWorn($days);
    jsonResponse(true, 'Recently worn items', ['items' => $items]);
}

/**
 * Get underused items
 */
function handleGetUnderused($wardrobe) {
    $days = (int)($_GET['days'] ?? 30);
    $items = $wardrobe->getUnderusedItems($days);
    jsonResponse(true, 'Underused items', ['items' => $items]);
}
