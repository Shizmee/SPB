<?php
/**
 * User Permissions Helper Functions
 * This file contains functions to check user module access permissions
 */

/**
 * Check if a user has access to a specific module
 * @param int $userId User ID
 * @param string $moduleName Module name to check
 * @param PDO $pdo Database connection
 * @return bool True if user has access, false otherwise
 */
function userHasModuleAccess($userId, $moduleName, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT can_access FROM user_module_permissions WHERE user_id = ? AND module_name = ?");
        $stmt->execute([$userId, $moduleName]);
        $result = $stmt->fetch();
        
        return $result && $result['can_access'] == 1;
    } catch (Exception $e) {
        // Log error and return false for security
        error_log("Error checking user module access: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all modules a user has access to
 * @param int $userId User ID
 * @param PDO $pdo Database connection
 * @return array Array of module names the user can access
 */
function getUserAccessibleModules($userId, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT module_name FROM user_module_permissions WHERE user_id = ? AND can_access = 1");
        $stmt->execute([$userId]);
        $results = $stmt->fetchAll();
        
        return array_column($results, 'module_name');
    } catch (Exception $e) {
        error_log("Error getting user accessible modules: " . $e->getMessage());
        return [];
    }
}

/**
 * Update user module permissions
 * @param int $userId User ID
 * @param array $modules Array of module names with access (true/false)
 * @param PDO $pdo Database connection
 * @return bool True if successful, false otherwise
 */
function updateUserModulePermissions($userId, $modules, $pdo) {
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("UPDATE user_module_permissions SET can_access = ? WHERE user_id = ? AND module_name = ?");
        
        foreach ($modules as $moduleName => $canAccess) {
            $stmt->execute([$canAccess ? 1 : 0, $userId, $moduleName]);
        }
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error updating user module permissions: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if current logged-in user has access to a module
 * @param string $moduleName Module name to check
 * @return bool True if user has access, false otherwise
 */
function currentUserHasAccess($moduleName) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    global $pdo;
    return userHasModuleAccess($_SESSION['user_id'], $moduleName, $pdo);
}

/**
 * Redirect if user doesn't have access to a module
 * @param string $moduleName Module name to check
 * @param string $redirectUrl URL to redirect to if no access
 */
function requireModuleAccess($moduleName, $redirectUrl = 'dashboard.php') {
    if (!currentUserHasAccess($moduleName)) {
        header('Location: ' . $redirectUrl);
        exit();
    }
}
?>
