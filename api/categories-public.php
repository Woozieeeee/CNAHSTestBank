<?php
// Category API for Practice Categories - Public Version
// Provides public categories for all users, with auth required for user-specific operations

require_once __DIR__ . '/../auth/includes/db_connect.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user ID from session (can be null for public access)
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get public categories (available to all users)
function getPublicCategories() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                pc.id,
                pc.name,
                pc.name as display_name,
                pc.color as display_color,
                pc.icon,
                pc.description,
                pc.is_active,
                0 as is_favorite,
                0 as set_count,
                0 as is_user_category
            FROM practice_categories pc
            WHERE pc.is_active = TRUE
            ORDER BY pc.name ASC
        ");
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Failed to fetch public categories: " . $e->getMessage());
        return [];
    }
}

// Get categories for authenticated user
function getUserCategories($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                pc.id,
                pc.name,
                COALESCE(upc.custom_name, pc.name) as display_name,
                COALESCE(upc.custom_color, pc.color) as display_color,
                pc.icon,
                pc.description,
                pc.is_active,
                COALESCE(upc.is_favorite, FALSE) as is_favorite,
                COUNT(psc.practice_set_id) as set_count,
                CASE WHEN upc.user_id IS NOT NULL THEN 1 ELSE 0 END as is_user_category
            FROM practice_categories pc
            LEFT JOIN user_practice_categories upc ON pc.id = upc.category_id AND upc.user_id = :user_id
            LEFT JOIN practice_set_categories psc ON pc.id = psc.category_id
            WHERE pc.is_active = TRUE
            GROUP BY pc.id, pc.name, display_name, display_color, pc.icon, pc.description, pc.is_active, upc.is_favorite, upc.user_id
            ORDER BY pc.name ASC
        ");
        
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Failed to fetch user categories: " . $e->getMessage());
        return [];
    }
}

// Create new category (requires authentication)
function createCategory($name, $description = '', $color = '#6c757d', $icon = 'folder', $userId) {
    global $pdo;
    
    if (!$userId) {
        throw new Exception("Authentication required to create categories");
    }
    
    try {
        $pdo->beginTransaction();
        
        // Insert category
        $stmt = $pdo->prepare("
            INSERT INTO practice_categories (name, description, color, icon, created_by) 
            VALUES (:name, :description, :color, :icon, :created_by)
        ");
        
        $stmt->execute([
            'name' => $name,
            'description' => $description,
            'color' => $color,
            'icon' => $icon,
            'created_by' => $userId
        ]);
        
        $categoryId = $pdo->lastInsertId();
        
        // Add to user's categories
        $stmt = $pdo->prepare("
            INSERT INTO user_practice_categories (user_id, category_id) 
            VALUES (:user_id, :category_id)
        ");
        
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $categoryId
        ]);
        
        $pdo->commit();
        return $categoryId;
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw new Exception("Failed to create category: " . $e->getMessage());
    }
}

// Main request handling
try {
    $userId = getCurrentUserId();
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($method) {
        case 'GET':
            // Public access - return categories based on authentication status
            if ($userId) {
                $categories = getUserCategories($userId);
            } else {
                $categories = getPublicCategories();
            }
            echo json_encode(['success' => true, 'categories' => $categories, 'authenticated' => $userId !== null]);
            break;
            
        case 'POST':
            // Require authentication for creating categories
            if (!isset($input['name']) || empty(trim($input['name']))) {
                http_response_code(400);
                echo json_encode(['error' => 'Category name is required']);
                exit();
            }
            
            try {
                $categoryId = createCategory(
                    trim($input['name']),
                    $input['description'] ?? '',
                    $input['color'] ?? '#6c757d',
                    $input['icon'] ?? 'folder',
                    $userId
                );
                
                echo json_encode(['success' => true, 'category_id' => $categoryId]);
            } catch (Exception $e) {
                http_response_code(401);
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}