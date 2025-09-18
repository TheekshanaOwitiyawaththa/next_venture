<?php

/**
 * Test script for Authenticated Product API with Laravel Sanctum
 * Run this with: php test_authenticated_api.php
 */

$baseUrl = 'http://127.0.0.1:8000/api';

echo "Testing Authenticated Product API\n";
echo "=================================\n\n";

// Global variables to store authentication data
$authToken = null;
$userId = null;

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

// Test 1: Register a new user
echo "1. Testing User Registration\n";
echo "============================\n";
$registerData = [
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => 'password123',
    'password_confirmation' => 'password123'
];

$response = makeRequest("$baseUrl/auth/register", 'POST', $registerData);
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

if ($response['code'] === 201 && isset($response['body']['data']['token'])) {
    $authToken = $response['body']['data']['token'];
    $userId = $response['body']['data']['user']['id'];
    echo "✅ Registration successful! Token obtained.\n\n";
} else {
    echo "❌ Registration failed. Trying login instead...\n\n";
    
    // Test 2: Login with existing user
    echo "2. Testing User Login\n";
    echo "=====================\n";
    $loginData = [
        'email' => 'test@example.com',
        'password' => 'password123'
    ];
    
    $response = makeRequest("$baseUrl/auth/login", 'POST', $loginData);
    echo "Status Code: " . $response['code'] . "\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
    if ($response['code'] === 200 && isset($response['body']['data']['token'])) {
        $authToken = $response['body']['data']['token'];
        $userId = $response['body']['data']['user']['id'];
        echo "✅ Login successful! Token obtained.\n\n";
    } else {
        echo "❌ Login failed. Cannot proceed with authenticated tests.\n";
        exit(1);
    }
}

// Test 3: Get user profile (authenticated)
echo "3. Testing Get User Profile (Authenticated)\n";
echo "===========================================\n";
$response = makeRequest("$baseUrl/auth/profile", 'GET', null, $authToken);
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 4: Try to access products without authentication (should fail)
echo "4. Testing Access Products Without Authentication (Should Fail)\n";
echo "===============================================================\n";
$response = makeRequest("$baseUrl/products");
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 5: Access products with authentication (should succeed)
echo "5. Testing Access Products With Authentication (Should Succeed)\n";
echo "===============================================================\n";
$response = makeRequest("$baseUrl/products", 'GET', null, $authToken);
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 6: Create a product (authenticated)
echo "6. Testing Create Product (Authenticated)\n";
echo "=========================================\n";
$productData = [
    'name' => 'Authenticated Test Product',
    'price' => 99.99,
    'stock' => 50,
    'status' => 1
];

$response = makeRequest("$baseUrl/products", 'POST', $productData, $authToken);
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

if ($response['code'] === 201 && isset($response['body']['data']['id'])) {
    $productId = $response['body']['data']['id'];
    echo "✅ Product created successfully!\n\n";
    
    // Test 7: Get the created product
    echo "7. Testing Get Created Product\n";
    echo "==============================\n";
    $response = makeRequest("$baseUrl/products/$productId", 'GET', null, $authToken);
    echo "Status Code: " . $response['code'] . "\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
    // Test 8: Update the product
    echo "8. Testing Update Product\n";
    echo "=========================\n";
    $updateData = [
        'name' => 'Updated Authenticated Product',
        'price' => 149.99,
        'stock' => 75
    ];
    $response = makeRequest("$baseUrl/products/$productId", 'PUT', $updateData, $authToken);
    echo "Status Code: " . $response['code'] . "\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
    // Test 9: Delete the product
    echo "9. Testing Delete Product\n";
    echo "=========================\n";
    $response = makeRequest("$baseUrl/products/$productId", 'DELETE', null, $authToken);
    echo "Status Code: " . $response['code'] . "\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
}

// Test 10: Test invalid token (should fail)
echo "10. Testing Invalid Token (Should Fail)\n";
echo "=======================================\n";
$response = makeRequest("$baseUrl/products", 'GET', null, 'invalid-token');
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 11: Logout
echo "11. Testing Logout\n";
echo "==================\n";
$response = makeRequest("$baseUrl/auth/logout", 'POST', null, $authToken);
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

// Test 12: Try to access products after logout (should fail)
echo "12. Testing Access Products After Logout (Should Fail)\n";
echo "======================================================\n";
$response = makeRequest("$baseUrl/products", 'GET', null, $authToken);
echo "Status Code: " . $response['code'] . "\n";
echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";

echo "Authenticated API Testing Complete!\n";
echo "===================================\n";
