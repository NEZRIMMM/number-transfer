<?php
/*
 * Test script to add phone number and document ID to customer database
 * This demonstrates how the data should be stored for contracts
 */

// Database connection (adjust as needed for your LMS installation)
$host = 'localhost';
$dbname = 'lms';
$username = 'your_username';  // Replace with actual DB username
$password = 'your_password';  // Replace with actual DB password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Find customer ID for DOMINIK Kaźmierczak
    $stmt = $pdo->prepare("SELECT id FROM customers WHERE customername LIKE '%DOMINIK%Kaźmierczak%' OR customername LIKE '%DOMINIK Kaźmierczak%'");
    $stmt->execute();
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$customer) {
        echo "Customer DOMINIK Kaźmierczak not found.\n";
        exit;
    }
    
    $customer_id = $customer['id'];
    echo "Found customer ID: $customer_id\n";
    
    // Add test phone number
    $test_phone = '+48 123 456 789';
    $stmt = $pdo->prepare("SELECT id FROM customercontacts WHERE customerid = ? AND contact = ?");
    $stmt->execute([$customer_id, $test_phone]);
    
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO customercontacts (customerid, contact, type, name, created) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$customer_id, $test_phone, 1, 'Phone (Contract Promo)', time()]); // type = 1 for CONTACT_LANDLINE
        echo "Added phone number: $test_phone\n";
    } else {
        echo "Phone number already exists: $test_phone\n";
    }
    
    // Add test document ID (identity card number)
    $test_doc_id = 'ABC123456';
    $stmt = $pdo->prepare("SELECT id FROM customerinfo WHERE customerid = ? AND name = 'identity_card'");
    $stmt->execute([$customer_id]);
    
    if ($existing_doc = $stmt->fetch()) {
        $stmt = $pdo->prepare("UPDATE customerinfo SET value = ? WHERE id = ?");
        $stmt->execute([$test_doc_id, $existing_doc['id']]);
        echo "Updated document ID: $test_doc_id\n";
    } else {
        $stmt = $pdo->prepare("INSERT INTO customerinfo (customerid, name, value) VALUES (?, ?, ?)");
        $stmt->execute([$customer_id, 'identity_card', $test_doc_id]);
        echo "Added document ID: $test_doc_id\n";
    }
    
    echo "Test data added successfully!\n";
    echo "Now try generating a contract for DOMINIK Kaźmierczak - the phone and document ID should appear.\n";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    echo "Please update the database connection settings in this script.\n";
}
?>
