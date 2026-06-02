<?php
/**
 * SmartWardrobe AI - AI Recommendation Engine
 * Pseudo-AI outfit generation with intelligent matching
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

class AIRecommendation {
    private $db;
    private $auth;
    private $wardrobe;
    private $outfit;
    
    // Category groups for outfit building
    private $topCategories = [1, 2, 19]; // T-Shirts, Shirts, Activewear tops
    private $bottomCategories = [3, 4, 5]; // Pants, Jeans, Shorts
    private $outerCategories = [6, 7]; // Hoodies, Jackets
    private $shoeCategories = [10, 11, 12]; // Shoes, Sneakers, Boots
    private $accessoryCategories = [13, 14, 15, 16, 17, 18]; // Accessories
    
    // Color compatibility rules
    private $colorCompatibility = [
        'black' => ['white', 'gray', 'grey', 'red', 'blue', 'green', 'yellow', 'pink', 'beige', 'navy'],
        'white' => ['black', 'navy', 'blue', 'red', 'green', 'pink', 'yellow', 'beige', 'gray', 'grey'],
        'navy' => ['white', 'beige', 'gray', 'grey', 'red', 'yellow', 'pink', 'light blue'],
        'gray' => ['black', 'white', 'navy', 'blue', 'pink', 'yellow', 'red'],
        'grey' => ['black', 'white', 'navy', 'blue', 'pink', 'yellow', 'red'],
        'blue' => ['white', 'navy', 'gray', 'grey', 'beige', 'yellow', 'light blue'],
        'beige' => ['black', 'navy', 'white', 'brown', 'blue', 'green'],
        'brown' => ['white', 'beige', 'blue', 'green', 'cream'],
        'red' => ['black', 'white', 'navy', 'gray', 'grey'],
        'green' => ['white', 'beige', 'navy', 'brown', 'black'],
        'yellow' => ['black', 'navy', 'white', 'gray', 'grey', 'blue'],
        'pink' => ['black', 'white', 'navy', 'gray', 'grey'],
        'charcoal' => ['white', 'black', 'navy', 'beige', 'light blue'],
    ];
    
    // Neutral colors that go with everything
    private $neutralColors = ['black', 'white', 'gray', 'grey', 'navy', 'beige', 'brown', 'charcoal', 'cream'];
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
        $this->wardrobe = new Wardrobe();
        $this->outfit = new Outfit();
    }
    
    /**
     * Generate AI outfit recommendation
     */
    public function generateOutfit($options = []) {
        if (!$this->auth->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $userId = $this->auth->getUserId();
        $occasion = $options['occasion'] ?? 'casual';
        $season = $options['season'] ?? 'all';
        
        // Get available items
        $items = $this->wardrobe->getItems([
            'season' => $season,
            'occasion' => $occasion
        ]);
        
        if (count($items) < 2) {
            return ['success' => false, 'error' => 'Not enough items to create an outfit'];
        }
        
        // Calculate freshness scores FIRST (Fixed ordering bug)
        foreach ($items as &$item) {
            $item['freshness_score'] = $this->calculateFreshnessScore($item);
        }
        unset($item); // break the reference
        
        // Categorize items AFTER scores are added
        $categorized = $this->categorizeItems($items);
        
        // Generate outfit combination
        $combination = $this->buildCombination($categorized, $occasion, $season);
        
        if (empty($combination)) {
            return ['success' => false, 'error' => 'Could not create a suitable outfit combination'];
        }
        
        // Calculate confidence score
        $confidenceData = $this->calculateConfidence($combination);
        
        // Generate explanation
        $explanation = $this->generateExplanation($combination, $confidenceData);
        
        // Create outfit in database
        $outfitId = $this->saveGeneratedOutfit($combination, $occasion, $season, $confidenceData['score'], $explanation);
        
        if ($outfitId) {
            return [
                'success' => true,
                'outfit_id' => $outfitId,
                'outfit' => $this->outfit->getOutfit($outfitId),
                'confidence_score' => $confidenceData['score'],
                'explanation' => $explanation,
                'color_analysis' => $confidenceData['color_analysis']
            ];
        }
        
        return ['success' => false, 'error' => 'Failed to save generated outfit'];
    }
    
    /**
     * Categorize items by type
     */
    private function categorizeItems($items) {
        $categorized = [
            'tops' => [],
            'bottoms' => [],
            'outer' => [],
            'shoes' => [],
            'accessories' => []
        ];
        
        foreach ($items as $item) {
            $catId = $item['category_id'];
            
            if (in_array($catId, $this->topCategories)) {
                $categorized['tops'][] = $item;
            } elseif (in_array($catId, $this->bottomCategories)) {
                $categorized['bottoms'][] = $item;
            } elseif (in_array($catId, $this->outerCategories)) {
                $categorized['outer'][] = $item;
            } elseif (in_array($catId, $this->shoeCategories)) {
                $categorized['shoes'][] = $item;
            } elseif (in_array($catId, $this->accessoryCategories)) {
                $categorized['accessories'][] = $item;
            }
        }
        
        return $categorized;
    }
    
    /**
     * Calculate freshness score for an item
     */
    private function calculateFreshnessScore($item) {
        $score = 50; // Base score
        
        // Bonus for never worn
        if ($item['wear_count'] == 0) {
            $score += 30;
        }
        
        // Bonus for not worn recently
        $daysSince = $item['days_since_worn'] ?? null;
        if ($daysSince === null) {
            $score += 25;
        } elseif ($daysSince >= 30) {
            $score += 20;
        } elseif ($daysSince >= 14) {
            $score += 15;
        } elseif ($daysSince >= 7) {
            $score += 10;
        } elseif ($daysSince >= 3) {
            $score += 5;
        }
        
        // Penalty for recently worn
        if ($daysSince !== null && $daysSince < 3) {
            $score -= 30;
        }
        
        // Bonus for favorites
        if (!empty($item['favorite_status'])) {
            $score += 10;
        }
        
        // Bonus for new items
        $itemAge = $this->getItemAge($item['created_at']);
        if ($itemAge <= 7) {
            $score += 15;
        } elseif ($itemAge <= 30) {
            $score += 10;
        }
        
        return max(0, min(100, $score));
    }
    
    /**
     * Get item age in days
     */
    private function getItemAge($createdAt) {
        return floor((time() - strtotime($createdAt)) / (60 * 60 * 24));
    }
    
    /**
     * Build optimal outfit combination
     */
    private function buildCombination($categorized, $occasion, $season) {
        $combination = [];
        
        // Select top (required)
        if (!empty($categorized['tops'])) {
            $combination[] = $this->selectBestItem($categorized['tops'], $occasion);
        }
        
        // Select bottom (required)
        if (!empty($categorized['bottoms'])) {
            $combination[] = $this->selectBestItem($categorized['bottoms'], $occasion, $combination);
        }
        
        // Select outer layer (optional, based on weather/season)
        if (!empty($categorized['outer']) && $this->shouldIncludeOuter($season)) {
            $combination[] = $this->selectBestItem($categorized['outer'], $occasion, $combination);
        }
        
        // Select shoes (required)
        if (!empty($categorized['shoes'])) {
            $combination[] = $this->selectBestItem($categorized['shoes'], $occasion, $combination);
        }
        
        // Select accessory (optional)
        if (!empty($categorized['accessories']) && rand(0, 100) > 50) {
            $combination[] = $this->selectBestItem($categorized['accessories'], $occasion, $combination);
        }
        
        return $combination;
    }
    
    /**
     * Select best item from category
     */
    private function selectBestItem($items, $occasion, $existingItems = []) {
        // Score each item
        foreach ($items as &$item) {
            $item['selection_score'] = $item['freshness_score'] ?? 0; // Added fallback
            
            // Color compatibility bonus
            if (!empty($existingItems)) {
                $colorScore = $this->calculateColorCompatibility($item, $existingItems);
                $item['selection_score'] += $colorScore;
            }
            
            // Occasion match bonus
            if (isset($item['occasion_type']) && ($item['occasion_type'] == $occasion || $item['occasion_type'] == 'all')) {
                $item['selection_score'] += 10;
            }
            
            // Avoid items worn today
            if (isset($item['days_since_worn']) && $item['days_since_worn'] === 0) {
                $item['selection_score'] -= 50;
            }
        }
        unset($item); // break the reference
        
        // Sort by selection score
        usort($items, function($a, $b) {
            return $b['selection_score'] - $a['selection_score'];
        });
        
        // Add some randomness (pick from top 3)
        $topCount = min(3, count($items));
        $selected = $items[rand(0, $topCount - 1)];
        
        return $selected;
    }
    
    /**
     * Calculate color compatibility
     */
    private function calculateColorCompatibility($item, $existingItems) {
        $score = 0;
        $itemColor = strtolower($item['color_primary'] ?? '');
        
        foreach ($existingItems as $existing) {
            $existingColor = strtolower($existing['color_primary'] ?? '');
            
            // Same color is not ideal (unless neutral)
            if ($itemColor == $existingColor) {
                if (in_array($itemColor, $this->neutralColors)) {
                    $score += 5; // Neutral same color is okay
                } else {
                    $score -= 10; // Non-neutral same color is less ideal
                }
                continue;
            }
            
            // Check compatibility
            if ($this->areColorsCompatible($itemColor, $existingColor)) {
                $score += 15;
            } elseif (in_array($itemColor, $this->neutralColors) || in_array($existingColor, $this->neutralColors)) {
                $score += 10; // Neutral colors are flexible
            } else {
                $score -= 5; // Potential clash
            }
        }
        
        return $score;
    }
    
    /**
     * Check if two colors are compatible
     */
    private function areColorsCompatible($color1, $color2) {
        $color1 = strtolower($color1);
        $color2 = strtolower($color2);
        
        // Check first color's compatibility list
        if (isset($this->colorCompatibility[$color1])) {
            if (in_array($color2, $this->colorCompatibility[$color1])) {
                return true;
            }
        }
        
        // Check second color's compatibility list
        if (isset($this->colorCompatibility[$color2])) {
            if (in_array($color1, $this->colorCompatibility[$color2])) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Determine if outer layer should be included
     */
    private function shouldIncludeOuter($season) {
        return in_array($season, ['fall', 'winter', 'all']);
    }
    
    /**
     * Calculate confidence score for combination
     */
    private function calculateConfidence($combination) {
        $baseScore = 60;
        $colorScore = 0;
        $freshnessScore = 0;
        $varietyScore = 0;
        
        $colors = [];
        $totalFreshness = 0;
        $categories = [];
        
        foreach ($combination as $item) {
            $colors[] = strtolower($item['color_primary'] ?? '');
            $totalFreshness += $item['freshness_score'] ?? 0; // Added fallback
            $categories[] = $item['category_id'];
        }
        
        // Color harmony score
        $colorScore = $this->assessColorHarmony($colors);
        
        // Average freshness
        $freshnessScore = $totalFreshness / count($combination);
        
        // Variety bonus (different categories)
        $uniqueCategories = count(array_unique($categories));
        $varietyScore = $uniqueCategories * 5;
        
        $finalScore = $baseScore + ($colorScore * 0.2) + ($freshnessScore * 0.15) + $varietyScore;
        $finalScore = max(0, min(100, $finalScore));
        
        return [
            'score' => round($finalScore, 1),
            'color_analysis' => [
                'colors' => $colors,
                'harmony' => $colorScore,
                'assessment' => $colorScore >= 30 ? 'Excellent' : ($colorScore >= 15 ? 'Good' : 'Acceptable')
            ],
            'freshness_avg' => round($freshnessScore, 1)
        ];
    }
    
    /**
     * Assess color harmony
     */
    private function assessColorHarmony($colors) {
        $score = 0;
        $uniqueColors = array_unique($colors);
        
        // Fewer unique colors often look more cohesive
        if (count($uniqueColors) <= 2) {
            $score += 20;
        } elseif (count($uniqueColors) <= 3) {
            $score += 15;
        } else {
            $score += 10;
        }
        
        // Check pairwise compatibility
        for ($i = 0; $i < count($colors); $i++) {
            for ($j = $i + 1; $j < count($colors); $j++) {
                if ($this->areColorsCompatible($colors[$i], $colors[$j])) {
                    $score += 10;
                }
            }
        }
        
        return $score;
    }
    
    /**
     * Generate explanation for the recommendation
     */
    private function generateExplanation($combination, $confidenceData) {
        $reasons = [];
        
        // Freshness reasons
        $neverWorn = array_filter($combination, function($item) {
            return $item['wear_count'] == 0;
        });
        
        if (count($neverWorn) > 0) {
            $reasons[] = "Includes " . count($neverWorn) . " item(s) that haven't been worn yet";
        }
        
        $notWornRecently = array_filter($combination, function($item) {
            return ($item['days_since_worn'] ?? null) === null || $item['days_since_worn'] >= 7;
        });
        
        if (count($notWornRecently) == count($combination)) {
            $reasons[] = "All items are fresh and haven't been worn recently";
        }
        
        // Color harmony
        if ($confidenceData['color_analysis']['harmony'] >= 30) {
            $reasons[] = "Excellent color coordination with " . implode(' and ', array_slice($confidenceData['color_analysis']['colors'], 0, 2));
        }
        
        // Favorites
        $favorites = array_filter($combination, function($item) {
            return !empty($item['favorite_status']);
        });
        
        if (count($favorites) > 0) {
            $reasons[] = "Includes " . count($favorites) . " of your favorite item(s)";
        }
        
        if (empty($reasons)) {
            $reasons[] = "A balanced combination for a fresh new look";
        }
        
        return implode('. ', $reasons) . '.';
    }
    
    /**
     * Save generated outfit to database
     */
    private function saveGeneratedOutfit($combination, $occasion, $season, $confidence, $explanation) {
        $userId = $this->auth->getUserId();
        
        // Generate outfit name
        $outfitName = 'AI Pick - ' . date('M j, Y');
        
        $outfitId = $this->db->insert('outfits', [
            'user_id' => $userId,
            'outfit_name' => $outfitName,
            'outfit_description' => 'AI-generated outfit recommendation',
            'occasion' => $occasion,
            'season' => $season,
            'ai_generated' => 1,
            'ai_confidence_score' => $confidence,
            'ai_explanation' => $explanation,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($outfitId) {
            $sortOrder = 1;
            foreach ($combination as $item) {
                $this->db->insert('outfit_items', [
                    'outfit_id' => $outfitId,
                    'item_id' => $item['item_id'],
                    'sort_order' => $sortOrder++
                ]);
            }
            
            // Log activity
            $this->db->insert('wardrobe_history', [
                'user_id' => $userId,
                'outfit_id' => $outfitId,
                'activity_type' => 'ai_generated_outfit',
                'activity_details' => json_encode([
                    'confidence_score' => $confidence,
                    'item_count' => count($combination)
                ])
            ]);
        }
        
        return $outfitId;
    }
    
    /**
     * Get smart suggestions for user
     */
    public function getSmartSuggestions() {
        if (!$this->auth->isLoggedIn()) {
            return [];
        }
        
        $suggestions = [];
        
        // Underused items alert
        $underused = $this->wardrobe->getUnderusedItems(30);
        if (count($underused) > 0) {
            $suggestions[] = [
                'type' => 'underused',
                'priority' => 'high',
                'title' => 'Unused Items Alert',
                'message' => "You have " . count($underused) . " item(s) not worn in 30+ days",
                'items' => array_slice($underused, 0, 5),
                'action' => 'Consider incorporating these into new outfits'
            ];
        }
        
        // New combinations available
        $stats = $this->wardrobe->getStats();
        if ($stats['total_items'] >= 4) {
            $potentialCombinations = $this->calculatePotentialCombinations($stats);
            if ($potentialCombinations > 10) {
                $suggestions[] = [
                    'type' => 'new_combinations',
                    'priority' => 'medium',
                    'title' => 'Style Discovery',
                    'message' => "~{$potentialCombinations} new outfit combinations possible",
                    'action' => 'Generate AI outfit to discover new looks'
                ];
            }
        }
        
        // Seasonal suggestions
        $currentSeason = $this->getCurrentSeason();
        $seasonalItems = $this->wardrobe->getItems(['season' => $currentSeason]);
        if (count($seasonalItems) > 0) {
            $suggestions[] = [
                'type' => 'seasonal',
                'priority' => 'low',
                'title' => 'Seasonal Picks',
                'message' => count($seasonalItems) . " items perfect for {$currentSeason}",
                'action' => 'View your seasonal wardrobe'
            ];
        }
        
        return $suggestions;
    }
    
    /**
     * Calculate potential outfit combinations
     */
    private function calculatePotentialCombinations($stats) {
        $tops = 0;
        $bottoms = 0;
        $shoes = 0;
        
        foreach ($stats['category_breakdown'] as $cat) {
            if (in_array($cat['category_name'], ['T-Shirts', 'Shirts'])) {
                $tops = $cat['count'];
            } elseif (in_array($cat['category_name'], ['Pants', 'Jeans', 'Shorts'])) {
                $bottoms = $cat['count'];
            } elseif (in_array($cat['category_name'], ['Shoes', 'Sneakers'])) {
                $shoes = $cat['count'];
            }
        }
        
        return $tops * $bottoms * $shoes;
    }
    
    /**
     * Get current season based on month
     */
    private function getCurrentSeason() {
        $month = date('n');
        
        if (in_array($month, [3, 4, 5])) return 'spring';
        if (in_array($month, [6, 7, 8])) return 'summer';
        if (in_array($month, [9, 10, 11])) return 'fall';
        return 'winter';
    }
}