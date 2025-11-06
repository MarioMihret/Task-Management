<?php
// MySQL Setup Script for Task Management System

echo "\n🚀 MYSQL SETUP FOR TASK MANAGEMENT SYSTEM\n";
echo "==========================================\n\n";

// Step 1: Update .env file
$envFile = __DIR__ . '/.env';
$envExampleFile = __DIR__ . '/.env.example';

if (!file_exists($envFile)) {
    echo "Creating .env file from .env.example...\n";
    copy($envExampleFile, $envFile);
}

// Read current .env
$envContent = file_get_contents($envFile);

// Replace SQLite with MySQL configuration
$mysqlConfig = [
    'DB_CONNECTION=sqlite' => 'DB_CONNECTION=mysql',
    '# DB_HOST=' => 'DB_HOST=127.0.0.1',
    '# DB_PORT=' => 'DB_PORT=3306',
    '# DB_DATABASE=' => 'DB_DATABASE=task_management_db',
    '# DB_USERNAME=' => 'DB_USERNAME=root',
    '# DB_PASSWORD=' => 'DB_PASSWORD=',
];

// Add MySQL configuration if not present
if (!str_contains($envContent, 'DB_HOST=')) {
    $envContent = str_replace(
        "DB_CONNECTION=sqlite\n",
        "DB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=task_management_db\nDB_USERNAME=root\nDB_PASSWORD=\n",
        $envContent
    );
} else {
    // Update existing configuration
    foreach ($mysqlConfig as $search => $replace) {
        $envContent = str_replace($search, $replace, $envContent);
    }
    // Ensure database name is correct
    $envContent = preg_replace('/DB_DATABASE=.*/', 'DB_DATABASE=task_management_db', $envContent);
    $envContent = preg_replace('/DB_CONNECTION=.*/', 'DB_CONNECTION=mysql', $envContent);
    $envContent = preg_replace('/DB_HOST=.*/', 'DB_HOST=127.0.0.1', $envContent);
    $envContent = preg_replace('/DB_USERNAME=.*/', 'DB_USERNAME=root', $envContent);
    $envContent = preg_replace('/DB_PASSWORD=.*/', 'DB_PASSWORD=', $envContent);
}

// Ensure APP_KEY is set
if (!str_contains($envContent, 'APP_KEY=base64:') || str_contains($envContent, 'APP_KEY=')) {
    $key = 'base64:' . base64_encode(random_bytes(32));
    $envContent = preg_replace('/APP_KEY=.*/', 'APP_KEY=' . $key, $envContent);
}

// Ensure JWT_SECRET is set
if (!str_contains($envContent, 'JWT_SECRET=') || preg_match('/JWT_SECRET=$/', $envContent)) {
    $jwtSecret = bin2hex(random_bytes(32));
    if (str_contains($envContent, 'JWT_SECRET=')) {
        $envContent = preg_replace('/JWT_SECRET=.*/', 'JWT_SECRET=' . $jwtSecret, $envContent);
    } else {
        $envContent .= "\nJWT_SECRET=" . $jwtSecret;
    }
}

// Save updated .env
file_put_contents($envFile, $envContent);

echo "✅ .env file configured for MySQL\n";
echo "   Database: task_management_db\n";
echo "   Host: 127.0.0.1\n";
echo "   Username: root\n";
echo "   Password: (empty)\n\n";

// Step 2: Test MySQL connection
echo "Testing MySQL connection...\n";
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=task_management_db', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ MySQL connection successful!\n\n";
} catch (PDOException $e) {
    die("❌ MySQL connection failed: " . $e->getMessage() . "\n");
}

echo "📝 Next steps:\n";
echo "   1. Run: php artisan migrate:fresh --seed\n";
echo "   2. Run: php artisan jwt:secret --force\n";
echo "   3. Restart the Laravel server\n\n";
echo "✨ Setup complete!\n";
