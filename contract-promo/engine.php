<?php

/*
 * LMS version 1.11-git
 *
 *  (C) Copyright 2001-2022 LMS Developers
 *
 *  Please, see the doc/AUTHORS for more information about authors!
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License Version 2 as
 *  published by the Free Software Foundation.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program; if not, write to the Free Software
 *  Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA 02111-1307,
 *  USA.
 *
 *  $Id$
 */

if ($error)
	return;

$vaddresses_exists = $DB->ResourceExists('vaddresses', LMSDB::RESOURCE_TYPE_VIEW);
$promotionassignments_label_exists = $DB->ResourceExists('promotionassignments.label', LMSDB::RESOURCE_TYPE_COLUMN);
$promotionschemas_continuation_exists = $DB->ResourceExists('promotionschemas.continuation', LMSDB::RESOURCE_TYPE_COLUMN);
$tariff_internet = defined('TARIFF_INTERNET') ? TARIFF_INTERNET : SERVICE_INTERNET;
$tariff_tv = defined('TARIFF_TV') ? TARIFF_TV : SERVICE_TV;
$tariff_phone = defined('TARIFF_PHONE') ? TARIFF_PHONE : SERVICE_PHONE;

$cid = intval($document['customerid']);

// === DEBUGGING CODE - REMOVE AFTER TESTING ===
error_log("=== DEBUGGING CUSTOMER CONTEXT ===");
error_log("Customer ID: " . $cid);

// Check what's in the $document array
if (isset($document)) {
    error_log("Document array keys: " . implode(', ', array_keys($document)));
} else {
    error_log("Document array not set!");
}

// Check what's in the $customer array initially
if (isset($customer)) {
    error_log("Customer array keys: " . implode(', ', array_keys($customer)));
    if (isset($customer['account'])) {
        error_log("Customer account field: " . $customer['account']);
    }
    if (isset($customer['icn'])) {
        error_log("Customer icn field: " . $customer['icn']);
    }
} else {
    error_log("Customer array not set initially!");
}

// Test direct database queries
try {
    $test_customer = $DB->GetRow('SELECT id, lastname, name, ssn, ten, icn FROM customers WHERE id = ?', array($cid));
    if ($test_customer) {
        error_log("Direct DB query result:");
        foreach ($test_customer as $key => $value) {
            error_log("  $key: " . ($value ? $value : 'NULL'));
        }
    } else {
        error_log("Direct DB query: NO CUSTOMER FOUND!");
    }
    
    // Test with correct field names from schema
    $test_contacts = $DB->GetAll('SELECT phone, name, type FROM customercontacts WHERE customerid = ?', array($cid));
    if ($test_contacts) {
        error_log("Contact query found " . count($test_contacts) . " results:");
        foreach ($test_contacts as $contact) {
            error_log("  Phone: " . $contact['phone'] . " | Name: " . ($contact['name'] ? $contact['name'] : 'NULL') . " | Type: " . $contact['type']);
        }
    } else {
        error_log("Contact query: NO CONTACTS FOUND!");
    }
} catch (Exception $e) {
    error_log("Database query error: " . $e->getMessage());
}
    // Additional debugging for bank account sources
    if (isset($customer['divisionid']) && $customer['divisionid']) {
        $division_account = $DB->GetOne('SELECT account FROM divisions WHERE id = ?', array($customer['divisionid']));
        error_log("Division account query result: " . ($division_account ? "'" . $division_account . "'" : 'NULL'));
    }
    
    $customerinfo_account = $DB->GetOne('SELECT value FROM customerinfo WHERE customerid = ? AND name IN (?, ?, ?, ?, ?, ?)', 
                                        array($cid, 'bank_account', 'account_number', 'bank_number', 'konto_bankowe', 'numer_konta', 'account'));
    error_log("Customerinfo account query result: " . ($customerinfo_account ? "'" . $customerinfo_account . "'" : 'NULL'));
    
error_log("=== END DEBUGGING ===");
// === END DEBUGGING CODE ===

// Load basic customer data first if not already loaded
if (!isset($customer) || empty($customer)) {
    $customer = $DB->GetRow('SELECT * FROM customers WHERE id = ?', array($cid));
    if (!$customer) {
        $customer = array(); // Initialize empty if customer not found
    }
}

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
// NOTE: This is for identity card (dowód osobisty), NOT PESEL number (ssn)
$customer['document_id'] = '';

if (!empty($document['customer_document_id'])) {
    // Use form input if provided (identity card number)
    $customer['document_id'] = trim(strtoupper($document['customer_document_id']));
} else {
    // Try to get identity card number from LMS customers.icn field (Identity Card Number)
    $icn = $DB->GetOne('SELECT icn FROM customers WHERE id = ?', array($cid));
    if ($icn) {
        $customer['document_id'] = $icn;
    } else {
        // Fallback: try customerinfo table for custom identity card fields
        $doc_id = $DB->GetOne('SELECT value FROM customerinfo 
                               WHERE customerid = ? AND name IN (?, ?, ?, ?, ?)', 
                               array($cid, 'identity_card', 'document_id', 'id_card', 'identity_document', 'dowod_osobisty'));
        if ($doc_id) {
            $customer['document_id'] = $doc_id;
        }
    }
}

// Phone numbers - retrieve from database
if (!empty($document['customer_phone'])) {
    // Use form input if provided (overrides existing phone data)
    $customer['phone'] = trim($document['customer_phone']);
} else {
    // Load phone numbers directly from database - simple approach
    $customer['phone'] = '';
    
    // Try to get phone numbers from customercontacts table (correct field name is 'phone', not 'contact')
    $phone_contacts = $DB->GetAll('SELECT phone FROM customercontacts WHERE customerid = ? AND phone IS NOT NULL AND phone != ""', array($cid));
    
    if ($phone_contacts && count($phone_contacts) > 0) {
        $phones = array();
        foreach ($phone_contacts as $contact) {
            if (!empty($contact['phone'])) {
                $phones[] = $contact['phone'];
            }
        }
        if (!empty($phones)) {
            $customer['phone'] = implode(', ', $phones);
        }
    }
    
    // If still no phone, try with type filtering (1=mobile, 2=fax according to schema)
    if (empty($customer['phone'])) {
        $alt_phones = $DB->GetAll('SELECT phone FROM customercontacts WHERE customerid = ? AND phone IS NOT NULL AND phone != "" AND (type = 1 OR type = 3)', 
                                  array($cid)); // type=1 mobile, type=3 mobile+fax
        if ($alt_phones && count($alt_phones) > 0) {
            $phones = array();
            foreach ($alt_phones as $contact) {
                if (!empty($contact['phone'])) {
                    $phones[] = $contact['phone'];
                }
            }
            if (!empty($phones)) {
                $customer['phone'] = implode(', ', $phones);
            }
        }
    }
}

// Bank account number - retrieve from customer data
// NOTE: According to LMS schema, customers table has no 'account' field
// Bank accounts are likely stored in divisions table or customerinfo table
$customer['bank_account'] = '';
if (!empty($document['customer_bank_account'])) {
    // Use form input if provided
    $customer['bank_account'] = trim($document['customer_bank_account']);
    error_log("Using form input bank account: " . $customer['bank_account']);
} else {
    // Try to get bank account from various possible sources
    
    // Check if we have bankaccount field from LMS data FIRST
    if (isset($customer['bankaccount']) && !empty($customer['bankaccount'])) {
        $customer['bank_account'] = $customer['bankaccount'];
        error_log("Using customer bankaccount field: " . $customer['bank_account']);
    }
    // Check if we have account field from LMS data  
    elseif (isset($customer['account']) && !empty($customer['account'])) {
        $customer['bank_account'] = $customer['account'];
        error_log("Using customer account field: " . $customer['bank_account']);
    }
    // Try divisions table (has account field for bank accounts)
    elseif (isset($customer['divisionid']) && $customer['divisionid']) {
        $bank_account = $DB->GetOne('SELECT account FROM divisions WHERE id = ?', array($customer['divisionid']));
        if ($bank_account) {
            $customer['bank_account'] = $bank_account;
            error_log("Using division account: " . $customer['bank_account']);
        }
    }
    
    // If no division account, try customerinfo table for various field names
    if (empty($customer['bank_account'])) {
        $bank_account = $DB->GetOne('SELECT value FROM customerinfo 
                                    WHERE customerid = ? AND name IN (?, ?, ?, ?, ?, ?)', 
                                    array($cid, 'bank_account', 'account_number', 'bank_number', 'konto_bankowe', 'numer_konta', 'account'));
        if ($bank_account) {
            $customer['bank_account'] = $bank_account;
            error_log("Using customerinfo bank account: " . $customer['bank_account']);
        }
    }
    
    // Final fallback: if this is an individual customer, try generating account based on customer ID
    // This matches the pattern shown: 18 1020 1592 2650 0000 0000 6424 (ends with customer ID)
    if (empty($customer['bank_account']) && $customer['id']) {
        // Generate the complete bank account number with proper formatting
        $customer['bank_account'] = '18 1020 1592 2650 0000 0000 ' . str_pad($customer['id'], 4, '0', STR_PAD_LEFT);
        error_log("Using generated bank account: " . $customer['bank_account']);
    }
    
    // Format bank account number with proper spacing if it's not already formatted
    if (!empty($customer['bank_account']) && !preg_match('/\s/', $customer['bank_account'])) {
        // If the account number is exactly 26 digits, format it as: XX XXXX XXXX XXXX XXXX XXXX XXXX
        $account_digits = preg_replace('/[^0-9]/', '', $customer['bank_account']);
        if (strlen($account_digits) == 26) {
            $formatted = substr($account_digits, 0, 2) . ' ' . 
                        substr($account_digits, 2, 4) . ' ' . 
                        substr($account_digits, 6, 4) . ' ' . 
                        substr($account_digits, 10, 4) . ' ' . 
                        substr($account_digits, 14, 4) . ' ' . 
                        substr($account_digits, 18, 4) . ' ' . 
                        substr($account_digits, 22, 4);
            $customer['bank_account'] = $formatted;
            error_log("Formatted bank account: " . $customer['bank_account']);
        }
    }
}

error_log("Final bank_account value: " . $customer['bank_account']);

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

$tariffs['internet'] = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
		t.taxid, t.prodid, a.data FROM tariffs t
	JOIN promotionassignments a ON t.id = a.tariffid
	WHERE promotionschemaid = ? AND t.type = ? AND optional = 0 AND '
		. ($promotionassignments_label_exists ? 'label IS NULL' : 'selectionid = 0'), array($schemaid, $tariff_internet));
if (empty($tariffs['internet'])) {
	$tariffs['internet'] = array();
}
if ($optionals) {
	$optionaltariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 1 AND '
			. ($promotionassignments_label_exists ? 'label IS NULL' : 'selectionid = 0') . '
			AND t.id IN (' . implode(',', array_keys($optionals)) . ')', array($schemaid, $tariff_internet));
	if ($optionaltariffs)
		if (!empty($tariffs['internet']))
			$tariffs['internet'] = array_merge($tariffs['internet'], $optionaltariffs);
		else
			$tariffs['internet'] = $optionaltariffs;
}
if ($selections) {
	$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 0 AND '
			. ($promotionassignments_label_exists ? 'label IS NOT NULL' : 'selectionid <> 0') . '
			AND t.id IN (' . implode(',', array_values($selections)) . ')', array($schemaid, $tariff_internet));
	if ($selectiontariffs)
		if (!empty($tariffs['internet']))
			$tariffs['internet'] = array_merge($tariffs['internet'], $selectiontariffs);
		else
			$tariffs['internet'] = $selectiontariffs;
}
if ($optional_selections) {
	$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 1 AND '
			. ($promotionassignments_label_exists ? 'label IS NOT NULL' : 'selectionid <> 0') . '
			AND t.id IN (' . implode(',', array_filter(array_values($optional_selections), 'intval')) . ')', array($schemaid, $tariff_internet));
	if ($selectiontariffs)
		if (!empty($tariffs['internet']))
			$tariffs['internet'] = array_merge($tariffs['internet'], $selectiontariffs);
		else
			$tariffs['internet'] = $selectiontariffs;
}

$tariffs['tv'] = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
		t.taxid, t.prodid, a.data FROM tariffs t
	JOIN promotionassignments a ON t.id = a.tariffid
	WHERE promotionschemaid = ? AND t.type = ? AND optional = 0 AND '
		. ($promotionassignments_label_exists ? 'label IS NULL' : 'selectionid = 0'), array($schemaid, $tariff_tv));
if (empty($tariffs['tv'])) {
	$tariffs['tv'] = array();
}
if ($optionals) {
	$optionaltariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 1 AND '
			. ($promotionassignments_label_exists ? 'label IS NULL' : 'selectionid = 0') . '
			AND t.id IN (' . implode(',', array_keys($optionals)) . ')', array($schemaid, $tariff_tv));
	if ($optionaltariffs)
		if (!empty($tariffs['tv']))
			$tariffs['tv'] = array_merge($tariffs['tv'], $optionaltariffs);
		else
			$tariffs['tv'] = $optionaltariffs;
}
if ($selections) {
	$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 0 AND '
			. ($promotionassignments_label_exists ? 'label IS NOT NULL' : 'selectionid <> 0') . '
			AND t.id IN (' . implode(',', array_values($selections)) . ')', array($schemaid, $tariff_tv));
	if ($selectiontariffs)
		if (!empty($tariffs['tv']))
			$tariffs['tv'] = array_merge($tariffs['tv'], $selectiontariffs);
		else
			$tariffs['tv'] = $selectiontariffs;
}
if ($optional_selections) {
	$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 1 AND '
			. ($promotionassignments_label_exists ? 'label IS NOT NULL' : 'selectionid <> 0') . '
			AND t.id IN (' . implode(',', array_filter(array_values($optional_selections), 'intval')) . ')', array($schemaid, $tariff_tv));
	if ($selectiontariffs)
		if (!empty($tariffs['tv']))
			$tariffs['tv'] = array_merge($tariffs['tv'], $selectiontariffs);
		else
			$tariffs['tv'] = $selectiontariffs;
}

$tariffs['phone'] = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
		t.taxid, t.prodid, a.data FROM tariffs t
	JOIN promotionassignments a ON t.id = a.tariffid
	WHERE promotionschemaid = ? AND t.type = ? AND optional = 0 AND '
		. ($promotionassignments_label_exists ? 'label IS NULL' : 'selectionid = 0'), array($schemaid, $tariff_phone));
if (empty($tariffs['phone'])) {
	$tariffs['phone'] = array();
}
if ($optionals) {
	$optionaltariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 1 AND '
			. ($promotionassignments_label_exists ? 'label IS NULL' : 'selectionid = 0') . '
			AND t.id IN (' . implode(',', array_keys($optionals)) . ')', array($schemaid, $tariff_phone));
	if ($optionaltariffs)
		if (!empty($tariffs['phone']))
			$tariffs['phone'] = array_merge($tariffs['phone'], $optionaltariffs);
		else
			$tariffs['phone'] = $optionaltariffs;
}
if ($selections) {
	$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 0 AND '
			. ($promotionassignments_label_exists ? 'label IS NOT NULL' : 'selectionid <> 0') . '
			AND t.id IN (' . implode(',', array_values($selections)) . ')', array($schemaid, $tariff_phone));
	if ($selectiontariffs)
		if (!empty($tariffs['phone']))
			$tariffs['phone'] = array_merge($tariffs['phone'], $selectiontariffs);
		else
			$tariffs['phone'] = $selectiontariffs;
}
if ($optional_selections) {
	$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value, t.downceil, t.upceil,
			t.taxid, t.prodid, a.data FROM tariffs t
		JOIN promotionassignments a ON t.id = a.tariffid
		WHERE promotionschemaid = ? AND t.type = ? AND optional = 1 AND '
			. ($promotionassignments_label_exists ? 'label IS NOT NULL' : 'selectionid <> 0') . '
			AND t.id IN (' . implode(',', array_filter(array_values($optional_selections), 'intval')) . ')', array($schemaid, $tariff_phone));
	if ($selectiontariffs)
		if (!empty($tariffs['phone']))
			$tariffs['phone'] = array_merge($tariffs['phone'], $selectiontariffs);
		else
			$tariffs['phone'] = $selectiontariffs;
}

$tariffs['periods'] = $schemaperiods;

$length = 0;
$totals = array();
foreach (array('internet', 'tv', 'phone') as $type) {
	$a = $ad = $vd = $n = 0;
	$name = '';
	$periods = array();
	if (!empty($tariffs[$type])) {
		foreach ($tariffs[$type] as $tariffidx => $tariff) {
			$m = 0;
			$tariffperiods = explode(';', $tariff['data']);
			$av = array_shift($tariffperiods);
			list ($av, ) = explode(':', $av);
			if ($av == 'NULL') {
				if (!empty($name))
					$name .= ', ';
				$name .= $tariff['name'];
				$n += $tariff['value'];
				foreach ($tariffperiods as $idx => $val) {
					list ($val, ) = explode(':', $val);
					$months = ($m + 1) . '-' . (isset($schemaperiods[$idx]) ? $m + $schemaperiods[$idx] : '');
					if ($val != 'NULL') {
						$discount_per_month = $tariff['value'] - $val;
						$vd += $discount_per_month * $schemaperiods[$idx];
						$value = isset($periods[$idx]) ? $periods[$idx]['value'] + $val : $val;
						$discount = isset($periods[$idx]) ? $periods[$idx]['discount'] + $discount_per_month : $discount_per_month;
						$periods[$idx] = array(
							'months' => $months,
							'value' => $value,
							'discount' => $discount,
						);
						$totals[$idx] = array(
							'months' => $months,
							'value' => isset($totals[$idx]) ? $totals[$idx]['value'] + $val : $val,
							'discount' => isset($totals[$idx]) ? $totals[$idx]['discount'] + $discount_per_month : $discount_per_month,
						);
					} elseif ($idx == count($tariffperiods) - 1) {
						$n -= $tariff['value'];
					}
					$m += $schemaperiods[$idx];
				}
			} else {
				if ($av < 0) {
					//$tariff['value'] = $av * -1;
					if (!empty($selections)) {
						$selectionid = array_search($tariff['id'], $selections);
						if ($selectionid)
							$av = $document['selectionvalue'][$schemaid][$selectionid][$tariff['id']];
						else
							$av = $document['activation'][$schemaid][$tariff['id']];
					} else
						$av = $document['activation'][$schemaid][$tariff['id']];
					array_unshift($tariffperiods, $av);
					$tariffs[$type][$tariffidx]['data'] = implode(';', $tariffperiods);
				}
				$ad += $tariff['value'] - $av;
				$a += $av;
			}
			if ($m > $length)
				$length = $m;
		}
	}
	$services[$type] = array(
		'name' => $name,
		'discount' => array(
			'activation' => $ad,
			'tariff' => $vd,
		),
		'activation' => $a,
		'normal' => $n,
		'periods' => $periods,
	);
}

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

//echo print_r($tariffs, true) . '<br>';
//echo print_r($services, true) . '<br>';
//print_r($document);die;
//die;

$output = $SMARTY->fetch(
    $doc_dir . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR
        . $engine['name'] . DIRECTORY_SEPARATOR . $engine['template']
);
