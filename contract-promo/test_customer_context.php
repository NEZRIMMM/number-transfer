<?php
// Test what customer data is available in the engine context
// This should be added temporarily to the beginning of engine.php for debugging

// Add this right after the $cid = intval($document['customerid']); line

error_log("=== DEBUGGING CUSTOMER CONTEXT ===");
error_log("Customer ID: " . $cid);

// Check what's in the $document array
if (isset($document)) {
    error_log("Document array keys: " . implode(', ', array_keys($document)));
    if (isset($document['customerid'])) {
        error_log("Document customerid: " . $document['customerid']);
    }
} else {
    error_log("Document array not set!");
}

// Check what's in the $customer array initially
if (isset($customer)) {
    error_log("Customer array keys: " . implode(', ', array_keys($customer)));
    
    // Check for specific fields we're looking for
    if (isset($customer['account'])) {
        error_log("Customer account field: " . $customer['account']);
    } else {
        error_log("Customer account field: NOT SET");
    }
    
    if (isset($customer['icn'])) {
        error_log("Customer icn field: " . $customer['icn']);
    } else {
        error_log("Customer icn field: NOT SET");
    }
    
} else {
    error_log("Customer array not set initially!");
}

// Test direct database queries
try {
    $test_customer = $DB->GetRow('SELECT id, lastname, name, ssn, ten, icn, account FROM customers WHERE id = ?', array($cid));
    if ($test_customer) {
        error_log("Direct DB query result:");
        foreach ($test_customer as $key => $value) {
            error_log("  $key: " . ($value ? $value : 'NULL'));
        }
    } else {
        error_log("Direct DB query: NO CUSTOMER FOUND!");
    }
    
    // Test contacts query
    $test_contacts = $DB->GetAll('SELECT contact, type FROM customercontacts WHERE customerid = ?', array($cid));
    if ($test_contacts) {
        error_log("Contact query found " . count($test_contacts) . " results:");
        foreach ($test_contacts as $contact) {
            error_log("  Contact: " . $contact['contact'] . " | Type: " . $contact['type']);
        }
    } else {
        error_log("Contact query: NO CONTACTS FOUND!");
    }
    
} catch (Exception $e) {
    error_log("Database query error: " . $e->getMessage());
}

error_log("=== END DEBUGGING ===");
?>
