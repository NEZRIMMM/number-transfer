<?php
// Test the exact logic from our engine.php
require_once('lib/LMS.class.php');

try {
    $DB = LMSDB::getInstance();
    $cid = 6424;
    
    echo "=== TESTING ENGINE LOGIC FOR CUSTOMER $cid ===\n\n";
    
    // Initialize customer array like engine.php does
    $customer = array();
    $customer['mobile'] = array();
    $customer['fax'] = array();
    $customer['phone'] = array();
    
    // Convert to strings initially (like original engine.php)
    $customer['mobile'] = implode(', ', $customer['mobile']);
    $customer['fax'] = implode(', ', $customer['fax']);
    $customer['phone'] = implode(', ', $customer['phone']);
    
    echo "1. INITIAL PHONE STATE:\n";
    echo "   phone: '" . $customer['phone'] . "'\n";
    echo "   mobile: '" . $customer['mobile'] . "'\n";
    echo "   empty check: " . (empty($customer['phone']) ? 'TRUE' : 'FALSE') . "\n";
    echo "   trim check: " . (trim($customer['phone']) === '' ? 'TRUE' : 'FALSE') . "\n";
    
    // Test our phone logic
    if (empty($customer['phone']) || trim($customer['phone']) === '') {
        echo "\n2. RUNNING PHONE QUERY:\n";
        
        $phones = $DB->GetAll('SELECT contact, type FROM customercontacts 
                              WHERE customerid = ? AND (type & ? > 0) AND (type & ? = 0) 
                              ORDER BY CASE 
                                  WHEN type & ? THEN 1 
                                  WHEN type & ? THEN 2 
                                  ELSE 3 END', 
                              array($cid, CONTACT_MOBILE | CONTACT_LANDLINE, CONTACT_DISABLED, CONTACT_MOBILE, CONTACT_LANDLINE));
        
        echo "   Query result count: " . (is_array($phones) ? count($phones) : 0) . "\n";
        
        if ($phones) {
            $mobile_phones = array();
            $landline_phones = array();
            
            foreach ($phones as $phone_data) {
                echo "   Found contact: " . $phone_data['contact'] . " (type: " . $phone_data['type'] . ")\n";
                
                if ($phone_data['type'] & CONTACT_MOBILE) {
                    $mobile_phones[] = $phone_data['contact'];
                    echo "     -> Added to mobile\n";
                } elseif ($phone_data['type'] & CONTACT_LANDLINE) {
                    $landline_phones[] = $phone_data['contact'];
                    echo "     -> Added to landline\n";
                }
            }
            
            $all_phones = array_merge($mobile_phones, $landline_phones);
            $customer['phone'] = implode(', ', $all_phones);
            $customer['mobile'] = implode(', ', $mobile_phones);
            
            echo "   Final phone: '" . $customer['phone'] . "'\n";
            echo "   Final mobile: '" . $customer['mobile'] . "'\n";
        }
    }
    
    // Test bank account logic
    echo "\n3. TESTING BANK ACCOUNT LOGIC:\n";
    $customer['bank_account'] = '';
    
    // First try customers.account
    $bank_account = $DB->GetOne('SELECT account FROM customers WHERE id = ?', array($cid));
    echo "   customers.account query result: " . ($bank_account ? "'" . $bank_account . "'" : 'NULL') . "\n";
    
    if ($bank_account) {
        $customer['bank_account'] = $bank_account;
        echo "   Set bank_account from customers.account\n";
    } else {
        echo "   Trying customerinfo fallback...\n";
        $bank_account = $DB->GetOne('SELECT value FROM customerinfo 
                                    WHERE customerid = ? AND name IN (?, ?, ?, ?, ?, ?)', 
                                    array($cid, 'bank_account', 'account_number', 'bank_number', 'konto_bankowe', 'numer_konta', 'account'));
        echo "   customerinfo query result: " . ($bank_account ? "'" . $bank_account . "'" : 'NULL') . "\n";
        
        if ($bank_account) {
            $customer['bank_account'] = $bank_account;
            echo "   Set bank_account from customerinfo\n";
        }
    }
    
    // Document ID test
    echo "\n4. TESTING DOCUMENT ID LOGIC:\n";
    $customer['document_id'] = '';
    
    $icn = $DB->GetOne('SELECT icn FROM customers WHERE id = ?', array($cid));
    echo "   customers.icn query result: " . ($icn ? "'" . $icn . "'" : 'NULL') . "\n";
    
    if ($icn) {
        $customer['document_id'] = $icn;
        echo "   Set document_id from customers.icn\n";
    }
    
    echo "\n=== FINAL RESULTS ===\n";
    echo "Phone: '" . $customer['phone'] . "'\n";
    echo "Bank Account: '" . $customer['bank_account'] . "'\n";
    echo "Document ID: '" . $customer['document_id'] . "'\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== END TEST ===\n";
?>
