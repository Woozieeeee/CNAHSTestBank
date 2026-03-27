<?php
// Category helper functions
// Provides utility functions for category management

require_once __DIR__ . '/../auth/includes/db_connect.php';

/**
 * Get categories for a specific user
 * @param int $userId User ID
 * @param bool $includeSystem Include system categories
 * @return array Array of categories
 */
function getUserCategories($userId, $includeSystem = true) {
    global $pdo;
    
    try {
        $whereClause = $includeSystem ? "WHERE pc.is_active = TRUE" : "WHERE pc.is_active = TRUE AND upc.user_id = :user_id";
        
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
                COUNT(psc.practice_set_id) as set_count,
                CASE WHEN upc.user_id IS NOT NULL THEN 1 ELSE 0 END as is_user_category
            FROM practice_categories pc
            LEFT JOIN user_practice_categories upc ON pc.id = upc.category_id AND upc.user_id = :user_id
            LEFT JOIN practice_set_categories psc ON pc.id = psc.category_id
            $whereClause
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

/**
 * Get category by ID
 * @param int $categoryId Category ID
 * @param int $userId User ID
 * @return array|null Category data or null
 */
function getCategoryById($categoryId, $userId) {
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
                pc.created_by,
                COUNT(psc.practice_set_id) as set_count
            FROM practice_categories pc
            LEFT JOIN user_practice_categories upc ON pc.id = upc.category_id AND upc.user_id = :user_id
            LEFT JOIN practice_set_categories psc ON pc.id = psc.category_id
            WHERE pc.id = :category_id AND pc.is_active = TRUE
            GROUP BY pc.id, pc.name, display_name, display_color, pc.icon, pc.description, pc.is_active, upc.is_favorite, pc.created_by
        ");
        
        $stmt->execute(['category_id' => $categoryId, 'user_id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log("Failed to fetch category by ID: " . $e->getMessage());
        return null;
    }
}

/**
 * Add category to user's list
 * @param int $userId User ID
 * @param int $categoryId Category ID
 * @param array $options Optional settings (custom_name, custom_color, is_favorite)
 * @return bool Success
 */
function addUserCategory($userId, $categoryId, $options = []) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_practice_categories (user_id, category_id, custom_name, custom_color, is_favorite)
            VALUES (:user_id, :category_id, :custom_name, :custom_color, :is_favorite)
            ON DUPLICATE KEY UPDATE
                custom_name = VALUES(custom_name),
                custom_color = VALUES(custom_color),
                is_favorite = VALUES(is_favorite),
                updated_at = NOW()
        ");
        
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'custom_name' => $options['custom_name'] ?? null,
            'custom_color' => $options['custom_color'] ?? null,
            'is_favorite' => $options['is_favorite'] ?? false
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Failed to add user category: " . $e->getMessage());
        return false;
    }
}

/**
 * Remove category from user's list (but keep the system category)
 * @param int $userId User ID
 * @param int $categoryId Category ID
 * @return bool Success
 */
function removeUserCategory($userId, $categoryId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            DELETE FROM user_practice_categories 
            WHERE user_id = :user_id AND category_id = :category_id
        ");
        
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $categoryId
        ]);
        
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Failed to remove user category: " . $e->getMessage());
        return false;
    }
}

/**
 * Get categories as simple array for dropdowns
 * @param int $userId User ID
 * @return array Simple array of category names
 */
function getCategoryNamesArray($userId) {
    $categories = getUserCategories($userId);
    return array_map(function($category) {
        return $category['display_name'];
    }, $categories);
}

/**
 * Sync localStorage categories with database
 * @param int $userId User ID
 * @param array $localCategories Categories from localStorage
 * @return array Updated categories from database
 */
function syncCategoriesWithDatabase($userId, $localCategories) {
    global $pdo;
    
    try {
        // Get existing database categories
        $dbCategories = getUserCategories($userId);
        $dbCategoryNames = array_column($dbCategories, 'name');
        
        // Add new categories from localStorage that don't exist in DB
        foreach ($localCategories as $categoryName) {
            if (!in_array($categoryName, $dbCategoryNames)) {
                // Check if system category exists
                $stmt = $pdo->prepare("SELECT id FROM practice_categories WHERE name = :name AND is_active = TRUE");
                $stmt->execute(['name' => $categoryName]);
                $existingCategory = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingCategory) {
                    // Add existing system category to user's list
                    addUserCategory($userId, $existingCategory['id']);
                } else {
                    // Create new category and add to user's list
                    $stmt = $pdo->prepare("
                        INSERT INTO practice_categories (name, created_by) 
                        VALUES (:name, :created_by)
                    ");
                    $stmt->execute([
                        'name' => $categoryName,
                        'created_by' => $userId
                    ]);
                    
                    $newCategoryId = $pdo->lastInsertId();
                    addUserCategory($userId, $newCategoryId);
                }
            }
        }
        
        // Return updated categories
        return getUserCategories($userId);
    } catch (PDOException $e) {
        error_log("Failed to sync categories: " . $e->getMessage());
        return getUserCategories($userId); // Return existing categories even if sync fails
    }
}