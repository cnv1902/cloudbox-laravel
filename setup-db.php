<?php

/**
 * Script để cấu hình database connection cho Neon PostgreSQL
 * 
 * Chạy script này để tự động cập nhật file .env với connection string
 * 
 * Usage: php setup-db.php
 */

$envFile = __DIR__ . '/.env';
$envExampleFile = __DIR__ . '/.env.example';

// Connection string từ người dùng
// Thay đổi connection string này theo Neon database của bạn
$databaseUrl = 'postgresql://neondb_owner:npg_pqdR6lCPU4im@ep-icy-rain-ad5j0auo-pooler.c-2.us-east-1.aws.neon.tech/neondb?sslmode=require&channel_binding=require';

// Parse connection string
$parsedUrl = parse_url($databaseUrl);
$host = $parsedUrl['host'] ?? '';
$port = $parsedUrl['port'] ?? '5432';
$user = $parsedUrl['user'] ?? '';
// URL decode password in case it has special characters
$pass = isset($parsedUrl['pass']) ? urldecode($parsedUrl['pass']) : '';
$path = trim($parsedUrl['path'] ?? '', '/');
$query = $parsedUrl['query'] ?? '';

// Parse query string để lấy sslmode
parse_str($query, $queryParams);
$sslmode = $queryParams['sslmode'] ?? 'require';

// Extract endpoint ID from hostname (Neon requirement)
// Format: ep-icy-rain-ad5j0auo-pooler.c-2.us-east-1.aws.neon.tech
// Endpoint ID: ep-icy-rain-ad5j0auo (everything before -pooler)
$endpointId = '';
if (preg_match('/^(ep-[^-]+(?:-[^-]+)*?)(?:-pooler|$)/', $host, $matches)) {
    $endpointId = $matches[1];
}

// Kiểm tra file .env có tồn tại không
if (!file_exists($envFile)) {
    if (file_exists($envExampleFile)) {
        copy($envExampleFile, $envFile);
        echo "✓ Đã tạo file .env từ .env.example\n";
    } else {
        echo "✗ Không tìm thấy file .env.example\n";
        exit(1);
    }
}

// Đọc nội dung file .env
$envContent = file_get_contents($envFile);

// Cập nhật các giá trị database
// Sử dụng các biến riêng lẻ thay vì DATABASE_URL để tránh conflict với parsing
// Custom connector sẽ tự động thêm endpoint ID vào DSN
$updates = [
    'DB_CONNECTION' => 'pgsql',
    'DB_HOST' => $host,
    'DB_PORT' => $port ?: '5432',
    'DB_DATABASE' => $path,
    'DB_USERNAME' => $user,
    'DB_PASSWORD' => $pass,
    'DB_SSLMODE' => $sslmode,
    'DB_ENDPOINT_ID' => $endpointId, // Neon endpoint ID (used by custom connector)
];

foreach ($updates as $key => $value) {
    $pattern = "/^{$key}=.*/m";
    $replacement = "{$key}={$value}";
    
    if (preg_match($pattern, $envContent)) {
        $envContent = preg_replace($pattern, $replacement, $envContent);
        echo "✓ Đã cập nhật {$key}\n";
    } else {
        // Thêm vào cuối file nếu chưa có
        $envContent .= "\n{$replacement}\n";
        echo "✓ Đã thêm {$key}\n";
    }
}

// Ghi lại file .env
file_put_contents($envFile, $envContent);

echo "\n✓ Hoàn tất! File .env đã được cập nhật.\n";
echo "\nBước tiếp theo:\n";
echo "1. Chạy: php artisan key:generate\n";
echo "2. Chạy: php artisan migrate\n";
echo "3. Kiểm tra kết nối: php artisan tinker -> DB::connection()->getPdo();\n";

