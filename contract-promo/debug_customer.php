<?php
// Debug script to check customer data for ID 6424
// Run this from LMS directory to see what data exists

require_once('lib/LMS.class.php');

$DB = LMSDB::getInstance();

$cid = 6424; // Customer ID from your example

echo "=== CUSTOMER DATA FOR ID: $cid ===\n\n";

// Check main customer table
echo "1. CUSTOMERS TABLE:\n";
$customer = $DB->GetRow('SELECT id, lastname, name, ssn, ten, icn, account FROM customers WHERE id = ?', array($cid));
if ($customer) {
    print_r($customer);
} else {
    echo "No customer found with ID $cid\n";
}

echo "\n2. CUSTOMER CONTACTS (phones):\n";
$contacts = $DB->GetAll('SELECT * FROM customercontacts WHERE customerid = ? AND type & ? > 0', array($cid, CONTACT_MOBILE | CONTACT_LANDLINE));
if ($contacts) {
    print_r($contacts);
} else {
    echo "No phone contacts found\n";
}

echo "\n3. CUSTOMER INFO TABLE:\n";
$customerinfo = $DB->GetAll('SELECT * FROM customerinfo WHERE customerid = ?', array($cid));
if ($customerinfo) {
    print_r($customerinfo);
} else {
    echo "No customerinfo records found\n";
}

echo "\n4. CUSTOMER ADDRESSES:\n";
$addresses = $DB->GetAll('SELECT * FROM customeraddresses WHERE customerid = ?', array($cid));
if ($addresses) {
    print_r($addresses);
} else {
    echo "No addresses found\n";
}

echo "\n5. SEARCH FOR BANK ACCOUNT IN VARIOUS PLACES:\n";
// Check if bank account is in customers table
$bank1 = $DB->GetOne('SELECT account FROM customers WHERE id = ?', array($cid));
echo "customers.account: " . ($bank1 ? $bank1 : 'NULL') . "\n";

// Check customerinfo for various bank account field names
$bank_fields = array('bank_account', 'account_number', 'bank_number', 'konto_bankowe', 'numer_konta', 'account');
foreach ($bank_fields as $field) {
    $value = $DB->GetOne('SELECT value FROM customerinfo WHERE customerid = ? AND name = ?', array($cid, $field));
    echo "customerinfo.$field: " . ($value ? $value : 'NULL') . "\n";
}

echo "\n=== END DEBUG ===\n";
?>
