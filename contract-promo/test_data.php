<?php
// Simple test to see what data we can find for customer 6424
// This should be run from your LMS root directory

// Include LMS initialization
require_once('lib/LMS.class.php');

try {
    $DB = LMSDB::getInstance();
    $cid = 6424;
    
    echo "=== TESTING DATA RETRIEVAL FOR CUSTOMER $cid ===\n\n";
    
    // Test 1: Basic customer info
    echo "1. BASIC CUSTOMER INFO:\n";
    $basic = $DB->GetRow('SELECT id, lastname, name, ssn, ten, icn, account FROM customers WHERE id = ?', array($cid));
    if ($basic) {
        foreach ($basic as $key => $value) {
            echo "   $key: " . ($value ? $value : 'NULL') . "\n";
        }
    } else {
        echo "   ERROR: Customer not found!\n";
    }
    
    // Test 2: Contact constants
    echo "\n2. CONTACT CONSTANTS:\n";
    if (defined('CONTACT_MOBILE')) {
        echo "   CONTACT_MOBILE: " . CONTACT_MOBILE . "\n";
    } else {
        echo "   CONTACT_MOBILE: NOT DEFINED\n";
    }
    if (defined('CONTACT_LANDLINE')) {
        echo "   CONTACT_LANDLINE: " . CONTACT_LANDLINE . "\n";
    } else {
        echo "   CONTACT_LANDLINE: NOT DEFINED\n";
    }
    if (defined('CONTACT_DISABLED')) {
        echo "   CONTACT_DISABLED: " . CONTACT_DISABLED . "\n";
    } else {
        echo "   CONTACT_DISABLED: NOT DEFINED\n";
    }
    
    // Test 3: Raw contact data
    echo "\n3. RAW CONTACT DATA:\n";
    $contacts = $DB->GetAll('SELECT * FROM customercontacts WHERE customerid = ?', array($cid));
    if ($contacts) {
        foreach ($contacts as $contact) {
            echo "   Contact: " . $contact['contact'] . " | Type: " . $contact['type'] . "\n";
        }
    } else {
        echo "   No contacts found\n";
    }
    
    // Test 4: Phone contacts with filtering
    if (defined('CONTACT_MOBILE') && defined('CONTACT_LANDLINE') && defined('CONTACT_DISABLED')) {
        echo "\n4. FILTERED PHONE CONTACTS:\n";
        $phone_filter = CONTACT_MOBILE | CONTACT_LANDLINE;
        $phones = $DB->GetAll('SELECT contact, type FROM customercontacts 
                              WHERE customerid = ? AND (type & ? > 0) AND (type & ? = 0)', 
                              array($cid, $phone_filter, CONTACT_DISABLED));
        if ($phones) {
            foreach ($phones as $phone) {
                $type_str = '';
                if ($phone['type'] & CONTACT_MOBILE) $type_str .= 'MOBILE ';
                if ($phone['type'] & CONTACT_LANDLINE) $type_str .= 'LANDLINE ';
                echo "   Phone: " . $phone['contact'] . " | Type bits: " . $phone['type'] . " | Type: $type_str\n";
            }
        } else {
            echo "   No filtered phone contacts found\n";
        }
    }
    
    // Test 5: Customer info table
    echo "\n5. CUSTOMERINFO TABLE:\n";
    $info = $DB->GetAll('SELECT name, value FROM customerinfo WHERE customerid = ?', array($cid));
    if ($info) {
        foreach ($info as $item) {
            echo "   " . $item['name'] . ": " . $item['value'] . "\n";
        }
    } else {
        echo "   No customerinfo entries found\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== END TEST ===\n";
?>
