# Module Permissions System

## Overview
The Fuel Scan Buddy system now includes a comprehensive module permissions system that allows managers to control which modules each user can access. This provides granular control over user access beyond just role-based permissions.

## Features

### 1. Module Access Control
- **Operator Module**: Call Log, Call Report Log
- **Reading Module**: Buggy Readings, Speed Boat Readings, Dhoni Readings
- **Report Module**: Buggy Reports, Speed Boat Reports, Dhoni Reports
- **Admin Module**: User List, Vehicle Management, Add User, User Rights

### 2. User Management
- **Add User with Permissions**: When creating a new user, managers can select which modules the user should have access to
- **Edit User Permissions**: Existing users can have their module access modified through a dedicated permissions page
- **Role-Based Defaults**: Quick selection buttons to set permissions based on user role

### 3. Dynamic Sidebar
- The sidebar automatically shows only the modules that the current user has access to
- Modules are hidden if the user doesn't have permission to access them

## Database Changes

### New Table: `user_module_permissions`
```sql
CREATE TABLE user_module_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    module_name VARCHAR(100) NOT NULL,
    can_access BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_module (user_id, module_name)
);
```

## Files Modified/Created

### New Files
- `config/permissions.php` - Helper functions for checking user permissions
- `edit_user_permissions.php` - Page to edit user module permissions
- `MODULE_PERMISSIONS_README.md` - This documentation file

### Modified Files
- `add_user.php` - Added module selection checkboxes and permission handling
- `users.php` - Added link to edit user permissions
- `sidebar.php` - Made sidebar dynamic based on user permissions
- `config/database.php` - Added table creation and default permissions
- `database_alterations.sql` - SQL script for database changes

## Usage

### For Managers

#### Adding a New User with Module Access
1. Go to **Admin Module** → **Add User**
2. Fill in user information (username, email, password, role)
3. In the **Module Access Permissions** section, check the modules you want the user to access
4. Use the quick selection buttons:
   - **Select All**: Gives access to all modules
   - **Deselect All**: Removes access to all modules
   - **Select by Role**: Automatically selects modules based on the chosen role
5. Click **Add User**

#### Editing Existing User Permissions
1. Go to **Admin Module** → **User List**
2. Click the **key icon** (🔑) next to any user
3. Check/uncheck the modules you want the user to access
4. Use the quick selection buttons as needed
5. Click **Update Permissions**

### For All Users
- The sidebar will automatically show only the modules you have access to
- If you try to access a module you don't have permission for, you'll be redirected to the dashboard

## Permission Logic

### Default Role Permissions
- **Manager**: Full access to all modules
- **Supervisor**: Access to most modules except "Add User" and "User Rights"
- **User**: Access to reading modules only (Call Log, Call Report, Buggy/Speedboat/Dhoni Readings)

### Custom Permissions
- Managers can override default role permissions for any user
- Users can have access to specific modules regardless of their role
- Permissions are stored per user, allowing for fine-grained control

## Security Features

1. **Database-Level Security**: All permission checks are done at the database level
2. **Session Validation**: Permissions are checked on every page load
3. **SQL Injection Protection**: All database queries use prepared statements
4. **Access Control**: Only managers can modify user permissions
5. **Graceful Degradation**: If permission checks fail, access is denied by default

## Helper Functions

The `config/permissions.php` file provides several helper functions:

- `userHasModuleAccess($userId, $moduleName, $pdo)` - Check if a user has access to a specific module
- `getUserAccessibleModules($userId, $pdo)` - Get all modules a user can access
- `updateUserModulePermissions($userId, $modules, $pdo)` - Update user module permissions
- `currentUserHasAccess($moduleName)` - Check if current logged-in user has access
- `requireModuleAccess($moduleName, $redirectUrl)` - Redirect if user doesn't have access

## Implementation Notes

1. **Backward Compatibility**: Existing users automatically get default permissions based on their role
2. **Performance**: Permission checks are optimized with database indexes
3. **Scalability**: The system can easily accommodate new modules by adding them to the `$availableModules` array
4. **Maintainability**: All permission logic is centralized in helper functions

## Future Enhancements

1. **Permission Groups**: Create predefined permission groups for easier management
2. **Audit Log**: Track permission changes for security auditing
3. **Bulk Operations**: Update permissions for multiple users at once
4. **Temporary Permissions**: Set time-limited access to specific modules
5. **Permission Inheritance**: Allow permissions to be inherited from user groups
