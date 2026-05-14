<?php
/*
 * LMS Customer Data Checker
 * This script helps verify what data exists for a customer in the LMS database
 * Useful for debugging contract template issues
 */

// You may need to include LMS configuration and database connection
// require_once('lib/LMS.class.php');
// $DB = LMSDB::getInstance();

echo "=== LMS Customer Data Checker ===\n\n";

// Example customer search - adjust the search criteria as needed
$customer_name = "DOMINIK"; // Change this to search for your customer
$customer_lastname = "Kaźmierczak"; // Change this

echo "Searching for customer: $customer_name $customer_lastname\n\n";

// If you can include LMS classes, uncomment and use these queries:
/*
// Find customer
$customers = $DB->GetAll("
    SELECT id, lastname, name, ssn, icn, email, city, address, zip, ten
    FROM customers 
    WHERE (lastname LIKE ? OR name LIKE ?) AND deleted = 0
    ORDER BY lastname, name
", array("%$customer_lastname%", "%$customer_name%"));

if (empty($customers)) {
    echo "No customers found matching '$customer_name $customer_lastname'\n";
    exit;
}

foreach ($customers as $customer) {
    $cid = $customer['id'];
    
    echo "=== Customer ID: $cid ===\n";
    echo "Name: " . $customer['name'] . " " . $customer['lastname'] . "\n";
    echo "PESEL (SSN): " . ($customer['ssn'] ?: 'EMPTY') . "\n";
    echo "Identity Card (ICN): " . ($customer['icn'] ?: 'EMPTY') . "\n";
    echo "Email: " . ($customer['email'] ?: 'EMPTY') . "\n";
    echo "Address: " . $customer['address'] . ", " . $customer['zip'] . " " . $customer['city'] . "\n";
    echo "NIP (TEN): " . ($customer['ten'] ?: 'EMPTY') . "\n";
    echo "\n";
    
    // Check customer contacts (phone numbers)
    $contacts = $DB->GetAll("
        SELECT phone, name, type 
        FROM customercontacts 
        WHERE customerid = ?
        ORDER BY type
    ", array($cid));
    
    echo "--- Phone Contacts ---\n";
    if (empty($contacts)) {
        echo "No phone contacts found\n";
    } else {
        foreach ($contacts as $contact) {
            $type_name = '';
            if ($contact['type'] & 1) $type_name .= 'Mobile ';
            if ($contact['type'] & 2) $type_name .= 'Fax ';
            if (empty($type_name)) $type_name = 'Landline';
            
            echo "Phone: " . $contact['phone'] . " (Type: $type_name, Name: " . ($contact['name'] ?: 'N/A') . ")\n";
        }
    }
    echo "\n";
    
    // Check customerinfo table for additional fields
    $customerinfo = $DB->GetAll("
        SELECT name, value 
        FROM customerinfo 
        WHERE customerid = ?
        ORDER BY name
    ", array($cid));
    
    echo "--- Custom Customer Info ---\n";
    if (empty($customerinfo)) {
        echo "No custom info found\n";
    } else {
        foreach ($customerinfo as $info) {
            echo $info['name'] . ": " . $info['value'] . "\n";
        }
    }
    echo "\n";
    
    // Check if customer has any assignments (subscriptions)
    $assignments = $DB->GetAll("
        SELECT t.name, t.value, a.datefrom, a.dateto
        FROM assignments a
        JOIN tariffs t ON t.id = a.tariffid
        WHERE a.customerid = ? AND (a.dateto = 0 OR a.dateto > UNIX_TIMESTAMP())
        ORDER BY a.datefrom DESC
        LIMIT 5
    ", array($cid));
    
    echo "--- Active Assignments ---\n";
    if (empty($assignments)) {
        echo "No active assignments found\n";
    } else {
        foreach ($assignments as $assignment) {
            $from = date('Y-m-d', $assignment['datefrom']);
            $to = $assignment['dateto'] ? date('Y-m-d', $assignment['dateto']) : 'ongoing';
            echo "Tariff: " . $assignment['name'] . " (" . $assignment['value'] . " PLN) - $from to $to\n";
        }
    }
    echo "\n";
    
    echo "=====================\n\n";
}
*/

// If you cannot include LMS classes, provide manual SQL queries:
echo "If you cannot run this script directly, use these SQL queries in your database:\n\n";
echo "1. Find customer:\n";
echo "   SELECT id, lastname, name, ssn, icn, email FROM customers WHERE lastname LIKE '%Kaźmierczak%';\n\n";
echo "2. Check phone contacts:\n";
echo "   SELECT phone, name, type FROM customercontacts WHERE customerid = [CUSTOMER_ID];\n\n";
echo "3. Check custom info:\n";
echo "   SELECT name, value FROM customerinfo WHERE customerid = [CUSTOMER_ID];\n\n";
echo "Replace [CUSTOMER_ID] with the actual customer ID from query 1.\n\n";

echo "Expected fields for contract:\n";
echo "- customers.icn = Identity Card Number (document_id)\n";
echo "- customercontacts.phone = Phone numbers\n";
echo "- customerinfo with name='bank_account' = Bank account number\n\n";

echo "If fields are empty, you can populate them using:\n";
echo "UPDATE customers SET icn = 'ABC123456' WHERE id = [CUSTOMER_ID];\n";
echo "INSERT INTO customercontacts (customerid, phone, type, name) VALUES ([CUSTOMER_ID], '+48123456789', 1, 'Primary');\n";
echo "INSERT INTO customerinfo (customerid, name, value) VALUES ([CUSTOMER_ID], 'bank_account', '12345678901234567890123456');\n";

?>
