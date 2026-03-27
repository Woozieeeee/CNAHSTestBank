<?php
// Category API for Practice Categories
// Handles CRUD operations for practice categories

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

// Start session to get user info
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user ID from session
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get all categories for current user
function getCategories($userId) {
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
                upc.is_favorite,
                COUNT(psc.practice_set_id) as set_count
            FROM practice_categories pc
            LEFT JOIN user_practice_categories upc ON pc.id = upc.category_id AND upc.user_id = :user_id
            LEFT JOIN practice_set_categories psc ON pc.id = psc.category_id
            WHERE pc.is_active = TRUE
            GROUP BY pc.id, pc.name, display_name, display_color, pc.icon, pc.description, pc.is_active, upc.is_favorite
            ORDER BY pc.name ASC
        ");
        
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        throw new Exception("Failed to fetch categories: " . $e->getMessage());
    }
}

// Create new category
function createCategory($name, $description = '', $color = '#6c757d', $icon = 'folder', $userId) {
    global $pdo;
    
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

// Update category
function updateCategory($categoryId, $name, $description = '', $color = '#6c757d', $icon = 'folder', $userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE practice_categories 
            SET name = :name, description = :description, color = :color, icon = :icon, updated_at = NOW()
            WHERE id = :id AND (created_by = :user_id OR :user_id IN (SELECT user_id FROM user_practice_categories WHERE category_id = :id))
        ");
        
        $stmt->execute([
            'id' => $categoryId,
            'name' => $name,
            'description' => $description,
            'color' => $color,
            'icon' => $icon,
            'user_id' => $userId
        ]);
        
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        throw new Exception("Failed to update category: " . $e->getMessage());
    }
}

// Delete category (soft delete)
function deleteCategory($categoryId, $userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE practice_categories 
            SET is_active = FALSE, updated_at = NOW()
            WHERE id = :id AND created_by = :user_id
        ");
        
        $stmt->execute([
            'id' => $categoryId,
            'user_id' => $userId
        ]);
        
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        throw new Exception("Failed to delete category: " . $e->getMessage());
    }
}

// Toggle favorite status
function toggleFavorite($categoryId, $userId) {
    global $pdo;
    
    try {
        // Check if user-category relationship exists
        $stmt = $pdo->prepare("SELECT is_favorite FROM user_practice_categories WHERE user_id = :user_id AND category_id = :category_id");
        $stmt->execute(['user_id' => $userId, 'category_id' => $categoryId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Update existing
            $stmt = $pdo->prepare("
                UPDATE user_practice_categories 
                SET is_favorite = NOT is_favorite, updated_at = NOW()
                WHERE user_id = :user_id AND category_id = :category_id
            ");
            $stmt->execute(['user_id' => $userId, 'category_id' => $categoryId]);
        } else {
            // Insert new with favorite = true
            $stmt = $pdo->prepare("
                INSERT INTO user_practice_categories (user_id, category_id, is_favorite) 
                VALUES (:user_id, :category_id, TRUE)
            ");
            $stmt->execute(['user_id' => $userId, 'category_id' => $categoryId]);
        }
        
        return true;
    } catch (PDOException $e) {
        throw new Exception("Failed to toggle favorite: " . $e->getMessage());
    }
}

// Main request handling
try {
    $userId = getCurrentUserId();
    
    if (!$userId) {
        http_response_code(401);
        echo json_encode(['error' => 'User not authenticated']);
        exit();
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($method) {
        case 'GET':
            $categories = getCategories($userId);
            echo json_encode(['success' => true, 'categories' => $categories]);
            break;
            
        case 'POST':
            if (!isset($input['name']) || empty(trim($input['name']))) {
                http_response_code(400);
                echo json_encode(['error' => 'Category name is required']);
                exit();
            }
            
            $categoryId = createCategory(
                trim($input['name']),
                $input['description'] ?? '',
                $input['color'] ?? '#6c757d',
                $input['icon'] ?? 'folder',
                $userId
            );
            
            echo json_encode(['success' => true, 'category_id' => $categoryId]);
            break;
            
        case 'PUT':
            if (!isset($input['id']) || !isset($input['name'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Category ID and name are required']);
                exit();
            }
            
            $updated = updateCategory(
                $input['id'],
                trim($input['name']),
                $input['description'] ?? '',
                $input['color'] ?? '#6c757d',
                $input['icon'] ?? 'folder',
                $userId
            );
            
            if ($updated) {
                echo json_encode(['success' => true]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Category not found or no permission']);
            }
            break;
            
        case 'DELETE':
            if (!isset($input['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Category ID is required']);
                exit();
            }
            
            $deleted = deleteCategory($input['id'], $userId);
            
            if ($deleted) {
                echo json_encode(['success' => true]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Category not found or no permission']);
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