<?php
/**
 * SmartWardrobe AI - Outfits API
 * Handles outfit management AJAX requests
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
 $outfit = new Outfit();
 $ai = new AIRecommendation();

// Require authentication
 $auth->requireLogin();

 $action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_outfits':
        handleGetOutfits($outfit);
        break;
        
    case 'get_outfit':
        handleGetOutfit($outfit);
        break;
        
    case 'create_outfit':
        handleCreateOutfit($outfit);
        break;
        
    case 'update_outfit':
        handleUpdateOutfit($outfit);
        break;
        
    case 'delete_outfit':
        handleDeleteOutfit($outfit);
        break;
        
    case 'toggle_favorite':
        handleToggleFavorite($outfit);
        break;
        
    case 'mark_worn':
        handleMarkWorn($outfit);
        break;
        
    case 'check_repetition':
        handleCheckRepetition($outfit);
        break;
        
    case 'check_conflicts':
        handleCheckConflicts($outfit);
        break;
        
    case 'generate_ai':
        handleGenerateAI($ai);
        break;
        
    case 'get_suggestions':
        handleGetSuggestions($ai);
        break;
        
    default:
        jsonResponse(false, 'Invalid action', null, 400);
}

/**
 * Get all outfits
 */
function handleGetOutfits($outfit) {
    $filters = [
        'occasion' => $_GET['occasion'] ?? null,
        'season' => $_GET['season'] ?? null,
        'favorite' => isset($_GET['favorite']) ? (bool)$_GET['favorite'] : null,
        'ai_generated' => isset($_GET['ai_generated']) ? (bool)$_GET['ai_generated'] : null,
        'sort' => $_GET['sort'] ?? null
    ];
    
    $outfits = $outfit->getOutfits($filters);
    jsonResponse(true, 'Outfits retrieved', ['outfits' => $outfits, 'count' => count($outfits)]);
}

/**
 * Get single outfit
 */
function handleGetOutfit($outfit) {
    $outfitId = (int)($_GET['outfit_id'] ?? 0);
    
    if (!$outfitId) {
        jsonResponse(false, 'Outfit ID required', null, 400);
    }
    
    $outfitData = $outfit->getOutfit($outfitId);
    
    if ($outfitData) {
        jsonResponse(true, 'Outfit found', ['outfit' => $outfitData]);
    } else {
        jsonResponse(false, 'Outfit not found', null, 404);
    }
}

/**
 * Create new outfit
 */
function handleCreateOutfit($outfit) {
    verifyCsrf();
    
    $data = [
        'outfit_name' => $_POST['outfit_name'] ?? '',
        'outfit_description' => $_POST['outfit_description'] ?? '',
        'occasion' => $_POST['occasion'] ?? 'casual',
        'season' => $_POST['season'] ?? 'all',
        'item_ids' => json_decode($_POST['item_ids'] ?? '[]', true)
    ];
    
    if (empty($data['outfit_name'])) {
        jsonResponse(false, 'Outfit name is required', null, 400);
    }
    
    if (empty($data['item_ids']) || !is_array($data['item_ids'])) {
        jsonResponse(false, 'At least 2 items are required', null, 400);
    }
    
    $result = $outfit->createOutfit($data);
    
    if ($result['success']) {
        jsonResponse(true, $result['message'], ['outfit_id' => $result['outfit_id']]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Update outfit
 */
function handleUpdateOutfit($outfit) {
    verifyCsrf();
    
    $outfitId = (int)($_POST['outfit_id'] ?? 0);
    
    if (!$outfitId) {
        jsonResponse(false, 'Outfit ID required', null, 400);
    }
    
    $data = [
        'outfit_name' => $_POST['outfit_name'] ?? null,
        'outfit_description' => $_POST['outfit_description'] ?? null,
        'occasion' => $_POST['occasion'] ?? null,
        'season' => $_POST['season'] ?? null,
        'item_ids' => isset($_POST['item_ids']) ? json_decode($_POST['item_ids'], true) : null
    ];
    
    $result = $outfit->updateOutfit($outfitId, $data);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Delete outfit
 */
function handleDeleteOutfit($outfit) {
    verifyCsrf();
    
    $outfitId = (int)($_POST['outfit_id'] ?? 0);
    
    if (!$outfitId) {
        jsonResponse(false, 'Outfit ID required', null, 400);
    }
    
    $result = $outfit->deleteOutfit($outfitId);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Toggle favorite
 */
function handleToggleFavorite($outfit) {
    verifyCsrf();
    
    $outfitId = (int)($_POST['outfit_id'] ?? 0);
    
    if (!$outfitId) {
        jsonResponse(false, 'Outfit ID required', null, 400);
    }
    
    $result = $outfit->toggleFavorite($outfitId);
    
    if ($result['success']) {
        jsonResponse(true, 'Favorite status updated', ['favorite' => $result['favorite']]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Mark outfit as worn
 */
function handleMarkWorn($outfit) {
    verifyCsrf();
    
    $outfitId = (int)($_POST['outfit_id'] ?? 0);
    $occasion = $_POST['occasion'] ?? '';
    
    if (!$outfitId) {
        jsonResponse(false, 'Outfit ID required', null, 400);
    }
    
    $result = $outfit->markAsWorn($outfitId, $occasion);
    
    // FIX: Added success check so the API doesn't return true if the DB update fails
    if ($result['success']) {
        jsonResponse(true, $result['message'], [
            'warning' => $result['warning'] ?? null
        ]);
    } else {
        jsonResponse(false, $result['error'] ?? 'Failed to mark as worn', null, 400);
    }
}

/**
 * Check outfit repetition
 */
function handleCheckRepetition($outfit) {
    $outfitId = (int)($_GET['outfit_id'] ?? 0);
    
    if (!$outfitId) {
        jsonResponse(false, 'Outfit ID required', null, 400);
    }
    
    $result = $outfit->checkRepetition($outfitId);
    jsonResponse(true, 'Repetition check complete', ['check' => $result]);
}

/**
 * Check for item conflicts
 */
function handleCheckConflicts($outfit) {
    $itemIds = json_decode($_GET['item_ids'] ?? '[]', true);
    
    if (empty($itemIds)) {
        jsonResponse(false, 'Item IDs required', null, 400);
    }
    
    $conflicts = $outfit->checkItemConflicts($itemIds);
    jsonResponse(true, 'Conflict check complete', ['conflicts' => $conflicts]);
}

/**
 * Generate AI outfit
 */
function handleGenerateAI($ai) {
    verifyCsrf();
    
    $options = [
        'occasion' => $_POST['occasion'] ?? 'casual',
        'season' => $_POST['season'] ?? 'all'
    ];
    
    $result = $ai->generateOutfit($options);
    
    if ($result['success']) {
        jsonResponse(true, 'AI outfit generated!', [
            'outfit_id' => $result['outfit_id'],
            'outfit' => $result['outfit'],
            'confidence_score' => $result['confidence_score'],
            'explanation' => $result['explanation'],
            'color_analysis' => $result['color_analysis']
        ]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Get smart suggestions
 */
function handleGetSuggestions($ai) {
    $suggestions = $ai->getSmartSuggestions();
    jsonResponse(true, 'Suggestions retrieved', ['suggestions' => $suggestions]);
}