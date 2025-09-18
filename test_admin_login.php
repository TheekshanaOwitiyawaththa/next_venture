<?php

/**
 * Test script to verify admin user login
 * Run this with: php test_admin_login.php
 */

$baseUrl = 'http://127.0.0.1:8000/api';

echo "Testing Admin User Login\n";
echo "========================\n\n";

// Function to make HTTP requests
function makeRequest($url, $method = 'GET', $data = null, $token = null) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'body' => json_decode($response, true)
    ];
}

// Test admin login
echo "1. Testing Admin Login\n";
echo "======================\n";
$loginData = [
    'email' => 'admin@nextventure.com',
    'password' => 'password'
];

$response = makeRequest("$baseUrl/auth/login", 'POST', $loginData);
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

if ($response['code'] === 200 && isset($response['body']['data']['token'])) {
    $authToken = $response['body']['data']['token'];
    echo "✅ Admin login successful! Token obtained.\n\n";
    
    // Test accessing products with admin token
    echo "2. Testing Product Access with Admin Token\n";
    echo "==========================================\n";
    $response = makeRequest("$baseUrl/products", 'GET', null, $authToken);
    echo "Status Code: " . $response['code'] . "\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
    if ($response['code'] === 200) {
        echo "✅ Admin can access products successfully!\n\n";
    }
    
    // Test creating a product with admin token
    echo "3. Testing Product Creation with Admin Token\n";
    echo "============================================\n";
    $productData = [
        'name' => 'Admin Test Product',
        'price' => 199.99,
        'stock' => 25,
        'status' => 1
    ];
    
    $response = makeRequest("$baseUrl/products", 'POST', $productData, $authToken);
    echo "Status Code: " . $response['code'] . "\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
    if ($response['code'] === 201) {
        echo "✅ Admin can create products successfully!\n\n";
        
        // Clean up - delete the test product
        if (isset($response['body']['data']['id'])) {
            $productId = $response['body']['data']['id'];
            $deleteResponse = makeRequest("$baseUrl/products/$productId", 'DELETE', null, $authToken);
            echo "Test product deleted: " . ($deleteResponse['code'] === 200 ? "✅ Success" : "❌ Failed") . "\n";
        }
    }
    
} else {
    echo "❌ Admin login failed!\n";
    echo "Please check:\n";
    echo "1. Laravel server is running: php artisan serve\n";
    echo "2. Admin user exists in database\n";
    echo "3. Database connection is working\n";
}

echo "\nAdmin Login Test Complete!\n";
echo "==========================\n";
