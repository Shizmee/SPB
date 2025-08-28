<?php
// Database configuration for XAMPP
$host = 'localhost';
$dbname = 'fuel_scan_buddy';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Create tables if they don't exist
function createTables($pdo) {
    // Users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        role ENUM('manager', 'supervisor', 'user') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Vehicles table
    $pdo->exec("CREATE TABLE IF NOT EXISTS vehicles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vehicle_name VARCHAR(100) NOT NULL,
        vehicle_type ENUM('buggy', 'speedboat', 'dhoni', 'other') NOT NULL,
        registration_number VARCHAR(50) NOT NULL,
        capacity INT,
        status ENUM('active', 'maintenance', 'inactive') DEFAULT 'active',
        description TEXT,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Fuel readings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS fuel_readings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vehicle_id INT NOT NULL,
        reading_date DATE NOT NULL,
        reading_time TIME NOT NULL,
        fuel_level DECIMAL(5,2) NOT NULL,
        fuel_consumed DECIMAL(5,2) DEFAULT 0,
        notes TEXT,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Buggy readings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS buggy_readings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vehicle_id INT NOT NULL,
        reading_date DATE NOT NULL,
        porter VARCHAR(100) NOT NULL,
        start_km DECIMAL(10,2) NOT NULL,
        end_km DECIMAL(10,2),
        total_km DECIMAL(10,2) DEFAULT 0,
        remarks TEXT,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Speedboat readings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS speedboat_readings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        boat_name VARCHAR(100) NOT NULL,
        reading_date DATE NOT NULL,
        captain VARCHAR(100) NOT NULL,
        trip_details VARCHAR(200),
        start_meter DECIMAL(10,2) NOT NULL,
        end_meter DECIMAL(10,2),
        total_meter DECIMAL(10,2) DEFAULT 0,
        engine1_fuel DECIMAL(5,2),
        engine2_fuel DECIMAL(5,2),
        refueled BOOLEAN DEFAULT FALSE,
        remarks TEXT,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Dhoni readings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dhoni_readings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        boat_name VARCHAR(100) NOT NULL,
        reading_date DATE NOT NULL,
        captain VARCHAR(100) NOT NULL,
        start_meter DECIMAL(10,2) NOT NULL,
        end_meter DECIMAL(10,2),
        total_meter DECIMAL(10,2) DEFAULT 0,
        engine_fuel DECIMAL(5,2),
        refueled BOOLEAN DEFAULT FALSE,
        remarks TEXT,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Insert default manager user if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'manager'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashedPassword = password_hash('manager123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'manager')");
        $stmt->execute(['manager', $hashedPassword]);
    }
    
    // Insert shizmee user with full access if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'shizmee'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashedPassword = password_hash('shizmee123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'manager')");
        $stmt->execute(['shizmee', 'shizmee@fuelscanbuddy.com', $hashedPassword]);
    }
    
    // User module permissions table
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_module_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        module_name VARCHAR(100) NOT NULL,
        can_access BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_module (user_id, module_name)
    )");
    
    // GPS locations table
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            username VARCHAR(50) NOT NULL,
            latitude DECIMAL(10, 8) NOT NULL,
            longitude DECIMAL(11, 8) NOT NULL,
            accuracy DECIMAL(10, 2) NULL,
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX (user_id, timestamp)
        )");
    } catch (PDOException $e) {
        // If there's an error, try to recreate the user_locations table
        $pdo->exec("DROP TABLE IF EXISTS user_locations");
        $pdo->exec("CREATE TABLE user_locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            username VARCHAR(50) NOT NULL,
            latitude DECIMAL(10, 8) NOT NULL,
            longitude DECIMAL(11, 8) NOT NULL,
            accuracy DECIMAL(10, 2) NULL,
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX (user_id, timestamp)
        )");
    }
    
    // Insert sample vehicles if not exists
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM vehicles");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $sampleVehicles = [
                ['Buggy 1', 'buggy', 'BG-001', 6, 'active', 'Tourist transport buggy', 1],
                ['Buggy 2', 'buggy', 'BG-002', 6, 'active', 'Resort transport buggy', 1],
                ['Skipper', 'speedboat', 'SB-SKP-001', 12, 'active', 'High-speed passenger boat', 1],
                ['Snapper', 'speedboat', 'SB-SNP-002', 10, 'active', 'Tourist transport boat', 1],
                ['Randhoo Boat', 'dhoni', 'DH-RND-001', 20, 'active', 'Traditional fishing boat', 1],
                ['Shifaany', 'dhoni', 'DH-SHF-002', 18, 'active', 'Cargo transport dhoni', 1]
            ];
            
            $stmt = $pdo->prepare("INSERT INTO vehicles (vehicle_name, vehicle_type, registration_number, capacity, status, description, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($sampleVehicles as $vehicle) {
                $stmt->execute($vehicle);
            }
        }
    } catch (PDOException $e) {
        // If there's an error, try to recreate the vehicles table
        $pdo->exec("DROP TABLE IF EXISTS vehicles");
        $pdo->exec("CREATE TABLE vehicles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            vehicle_name VARCHAR(100) NOT NULL,
            vehicle_type ENUM('buggy', 'speedboat', 'dhoni', 'other') NOT NULL,
            registration_number VARCHAR(50) NOT NULL,
            capacity INT,
            status ENUM('active', 'maintenance', 'inactive') DEFAULT 'active',
            description TEXT,
            user_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )");
        
        // Try inserting sample vehicles again
        $sampleVehicles = [
            ['Buggy 1', 'buggy', 'BG-001', 6, 'active', 'Tourist transport buggy', 1],
            ['Buggy 2', 'buggy', 'BG-002', 6, 'active', 'Resort transport buggy', 1],
            ['Skipper', 'speedboat', 'SB-SKP-001', 12, 'active', 'High-speed passenger boat', 1],
            ['Snapper', 'speedboat', 'SB-SNP-002', 10, 'active', 'Tourist transport boat', 1],
            ['Randhoo Boat', 'dhoni', 'DH-RND-001', 20, 'active', 'Traditional fishing boat', 1],
            ['Shifaany', 'dhoni', 'DH-SHF-002', 18, 'active', 'Cargo transport dhoni', 1]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO vehicles (vehicle_name, vehicle_type, registration_number, capacity, status, description, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($sampleVehicles as $vehicle) {
            $stmt->execute($vehicle);
        }
    }
    
    // Insert default module permissions for existing users
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_module_permissions");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            // Get all users
            $stmt = $pdo->prepare("SELECT id, role FROM users");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            $permissionStmt = $pdo->prepare("INSERT INTO user_module_permissions (user_id, module_name, can_access) VALUES (?, ?, ?)");
            
            $modules = [
                'call_log', 'call_report', 'buggy_readings', 'speedboat_readings', 'dhoni_readings',
                'buggy_reports', 'speedboat_reports', 'dhoni_reports', 'users', 'vehicles', 'add_user', 'user_rights',
                'gps_tracking', 'gps_admin'
            ];
            
            foreach ($users as $user) {
                foreach ($modules as $module) {
                    $canAccess = false;
                    
                    if ($user['role'] === 'manager') {
                        $canAccess = true;
                    } elseif ($user['role'] === 'supervisor') {
                        $canAccess = !in_array($module, ['add_user', 'user_rights', 'gps_admin']);
                    } elseif ($user['role'] === 'user') {
                        $canAccess = in_array($module, ['call_log', 'call_report', 'buggy_readings', 'speedboat_readings', 'dhoni_readings', 'gps_tracking']);
                    }
                    
                    $permissionStmt->execute([$user['id'], $module, $canAccess ? 1 : 0]);
                }
            }
        }
    } catch (PDOException $e) {
        // If there's an error, try to recreate the user_module_permissions table
        $pdo->exec("DROP TABLE IF EXISTS user_module_permissions");
        $pdo->exec("CREATE TABLE user_module_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            module_name VARCHAR(100) NOT NULL,
            can_access BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_user_module (user_id, module_name)
        )");
        
        // Try inserting permissions again
        $stmt = $pdo->prepare("SELECT id, role FROM users");
        $stmt->execute();
        $users = $stmt->fetchAll();
        
        $permissionStmt = $pdo->prepare("INSERT INTO user_module_permissions (user_id, module_name, can_access) VALUES (?, ?, ?)");
        
        $modules = [
            'call_log', 'call_report', 'buggy_readings', 'speedboat_readings', 'dhoni_readings',
            'buggy_reports', 'speedboat_reports', 'dhoni_reports', 'users', 'vehicles', 'add_user', 'user_rights',
            'gps_tracking', 'gps_admin'
        ];
        
        foreach ($users as $user) {
            foreach ($modules as $module) {
                $canAccess = false;
                
                if ($user['role'] === 'manager') {
                    $canAccess = true;
                } elseif ($user['role'] === 'supervisor') {
                    $canAccess = !in_array($module, ['add_user', 'user_rights', 'gps_admin']);
                } elseif ($user['role'] === 'user') {
                    $canAccess = in_array($module, ['call_log', 'call_report', 'buggy_readings', 'speedboat_readings', 'dhoni_readings', 'gps_tracking']);
                }
                
                $permissionStmt->execute([$user['id'], $module, $canAccess ? 1 : 0]);
            }
        }
    }
}

// Create tables
createTables($pdo);
?>
