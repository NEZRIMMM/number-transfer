<?php
// Debug version of engine.php to test data retrieval

if ($error)
    return;

$vaddresses_exists = $DB->ResourceExists('vaddresses', LMSDB::RESOURCE_TYPE_VIEW);
$promotionassignments_label_exists = $DB->ResourceExists('promotionassignments.label', LMSDB::RESOURCE_TYPE_COLUMN);
$promotionschemas_continuation_exists = $DB->ResourceExists('promotionschemas.continuation', LMSDB::RESOURCE_TYPE_COLUMN);
$tariff_internet = defined('TARIFF_INTERNET') ? TARIFF_INTERNET : SERVICE_INTERNET;
$tariff_tv = defined('TARIFF_TV') ? TARIFF_TV : SERVICE_TV;
$tariff_phone = defined('TARIFF_PHONE') ? TARIFF_PHONE : SERVICE_PHONE;

$cid = intval($document['customerid']);

// DEBUG OUTPUT - Add this at the beginning
error_log("=== DEBUG: Customer ID = $cid ===");

if (isset($document['nodeid']))
    $customer['location'] = $DB->GetOne('SELECT location FROM vnodes WHERE id = ?',
        array($document['nodeid']));

if ($vaddresses_exists) {
    $locations = $LMS->getCustomerAddresses($cid);
    if (isset($locations[$document['location']]))
        $document['install_location'] = $locations[$document['location']]['location'];
}

$division = $DB->GetRow('SELECT * FROM ' . ($vaddresses_exists ? 'v' : '') . 'divisions WHERE id = ?',
    array($customer['divisionid']));

$customer['mobile'] = array();
$customer['fax'] = array();
$customer['phone'] = array();
if (isset($customer['phones'])) {
    foreach ($customer['phones'] as $contact) {
        if (($contact['type'] & CONTACT_DISABLED) == 0) {
            if ($contact['type'] & CONTACT_MOBILE) {
                $customer['mobile'][] = $contact['contact'];
            } elseif ($contact['type'] & CONTACT_LANDLINE) {
                $customer['phone'][] = $contact['contact'];
            } elseif ($contact['type'] & CONTACT_FAX) {
                $customer['fax'][] = $contact['contact'];
            }
        }
    }
}
$customer['mobile'] = implode(', ', $customer['mobile']);
$customer['fax'] = implode(', ', $customer['fax']);
$customer['phone'] = implode(', ', $customer['phone']);

error_log("DEBUG: After initial phone processing: '" . $customer['phone'] . "'");

$customer['email'] = array();
if (isset($customer['emails'])) {
    foreach ($customer['emails'] as $contact) {
        if (($contact['type'] & (CONTACT_DISABLED | CONTACT_EMAIL)) == CONTACT_EMAIL) {
            $customer['email'][] = $contact['contact'];
        }
    }
}
$customer['email'] = implode(', ', $customer['email']);

// Document ID (identity card number) - try to get from form input first, then LMS customer data
$customer['document_id'] = '';

if (!empty($document['customer_document_id'])) {
    $customer['document_id'] = trim(strtoupper($document['customer_document_id']));
    error_log("DEBUG: Document ID from form: '" . $customer['document_id'] . "'");
} else {
    // Try to get identity card number from LMS customers.icn field (Identity Card Number)
    $icn = $DB->GetOne('SELECT icn FROM customers WHERE id = ?', array($cid));
    error_log("DEBUG: ICN from database: " . ($icn ? "'" . $icn . "'" : 'NULL'));
    if ($icn) {
        $customer['document_id'] = $icn;
    } else {
        // Fallback: try customerinfo table for custom identity card fields
        $doc_id = $DB->GetOne('SELECT value FROM customerinfo 
                               WHERE customerid = ? AND name IN (?, ?, ?, ?, ?)', 
                               array($cid, 'identity_card', 'document_id', 'id_card', 'identity_document', 'dowod_osobisty'));
        error_log("DEBUG: Document ID from customerinfo: " . ($doc_id ? "'" . $doc_id . "'" : 'NULL'));
        if ($doc_id) {
            $customer['document_id'] = $doc_id;
        }
    }
}

// Phone numbers - retrieve from database
if (!empty($document['customer_phone'])) {
    $customer['phone'] = trim($document['customer_phone']);
    error_log("DEBUG: Phone from form: '" . $customer['phone'] . "'");
} else {
    error_log("DEBUG: Loading phone from database...");
    $customer['phone'] = '';
    
    // Try to get any phone contact - simplified query
    $phone_contacts = $DB->GetAll('SELECT contact FROM customercontacts WHERE customerid = ? AND contact IS NOT NULL AND contact != ""', array($cid));
    error_log("DEBUG: Phone contacts query returned " . (is_array($phone_contacts) ? count($phone_contacts) : 0) . " results");
    
    if ($phone_contacts && count($phone_contacts) > 0) {
        $phones = array();
        foreach ($phone_contacts as $contact) {
            error_log("DEBUG: Found contact: '" . $contact['contact'] . "'");
            if (!empty($contact['contact'])) {
                $phones[] = $contact['contact'];
            }
        }
        if (!empty($phones)) {
            $customer['phone'] = implode(', ', $phones);
            error_log("DEBUG: Final phone from database: '" . $customer['phone'] . "'");
        }
    } else {
        error_log("DEBUG: No phone contacts found, trying alternative query...");
        // Alternative approach with specific type values
        $alt_phones = $DB->GetAll('SELECT contact FROM customercontacts WHERE customerid = ? AND (type = ? OR type = ? OR type = ? OR type = ?)', 
                                  array($cid, 1, 2, 4, 8)); // Common contact type values
        error_log("DEBUG: Alternative phone query returned " . (is_array($alt_phones) ? count($alt_phones) : 0) . " results");
        if ($alt_phones && count($alt_phones) > 0) {
            $phones = array();
            foreach ($alt_phones as $contact) {
                if (!empty($contact['contact'])) {
                    $phones[] = $contact['contact'];
                }
            }
            if (!empty($phones)) {
                $customer['phone'] = implode(', ', $phones);
                error_log("DEBUG: Final phone from alternative query: '" . $customer['phone'] . "'");
            }
        }
    }
}

// Bank account number - retrieve from customer data
$customer['bank_account'] = '';
if (!empty($document['customer_bank_account'])) {
    $customer['bank_account'] = trim($document['customer_bank_account']);
    error_log("DEBUG: Bank account from form: '" . $customer['bank_account'] . "'");
} else {
    error_log("DEBUG: Loading bank account from database...");
    // First try the main customers.account field
    $bank_account = $DB->GetOne('SELECT account FROM customers WHERE id = ?', array($cid));
    error_log("DEBUG: Bank account from customers.account: " . ($bank_account ? "'" . $bank_account . "'" : 'NULL'));
    if ($bank_account) {
        $customer['bank_account'] = $bank_account;
    } else {
        error_log("DEBUG: Trying customerinfo fallback...");
        $bank_account = $DB->GetOne('SELECT value FROM customerinfo 
                                    WHERE customerid = ? AND name IN (?, ?, ?, ?, ?, ?)', 
                                    array($cid, 'bank_account', 'account_number', 'bank_number', 'konto_bankowe', 'numer_konta', 'account'));
        error_log("DEBUG: Bank account from customerinfo: " . ($bank_account ? "'" . $bank_account . "'" : 'NULL'));
        if ($bank_account) {
            $customer['bank_account'] = $bank_account;
        }
    }
}

error_log("=== DEBUG FINAL VALUES ===");
error_log("Document ID: '" . $customer['document_id'] . "'");
error_log("Phone: '" . $customer['phone'] . "'");
error_log("Bank Account: '" . $customer['bank_account'] . "'");

// Continue with rest of the original engine.php...
$document['template'] = $DB->GetOne('SELECT template FROM numberplans WHERE id=?', array($document['numberplanid']));
$document['nr'] = docnumber(array(
    'number' => $document['number'],
    'template' => $document['template'],
    'customerid' => $cid,
));

$promoid = intval($document['promo']);
$schemaid = intval($document['schema'][$promoid]);
$optionals = isset($document['optional'][$schemaid]) ? $document['optional'][$schemaid] : null;
$selections = isset($document['selection'][$schemaid]) ? $document['selection'][$schemaid] : null;
$optional_selections = isset($document['optional_selection'][$schemaid]) ? $document['optional_selection'][$schemaid] : null;

$promoname = $DB->GetOne('SELECT name FROM promotions WHERE id = ?', array($promoid));
$schema = $DB->GetRow('SELECT name, data' . ($promotionschemas_continuation_exists ? ', continuation' : '') . ' FROM promotionschemas WHERE id = ?', array($schemaid));
$promoname .= ' ' . $schema['name'];

$schemaperiods = explode(';', $schema['data']);

// Shortened for debugging - just the essentials
$tariffs = array('internet' => array(), 'tv' => array(), 'phone' => array(), 'periods' => $schemaperiods);
$services = array();
$totals = array();
$length = 0;

if (class_exists('\Com\Tecnick\Barcode\Barcode')) {
    $barcode = new \Com\Tecnick\Barcode\Barcode();
    $bobj = $barcode->getBarcodeObj('C128', iconv('UTF-8', 'ASCII//TRANSLIT', $document['nr']), -1, -15, 'black');
    $barcode = base64_encode($bobj->getPngData());
} else
    $barcode = null;

$SMARTY->assign(
    array(
        'customerinfo' => $customer,
        'division' => $division,
        'document' => $document,
        'promoname' => $promoname,
        'length' => $length,
        'tariffs' => $tariffs,
        'services' => $services,
        'totals' => $totals,
        'barcode' => $barcode,
        'engine' => $engine,
    )
);

$output = $SMARTY->fetch(
    $doc_dir . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR
        . $engine['name'] . DIRECTORY_SEPARATOR . $engine['template']
);
?>
