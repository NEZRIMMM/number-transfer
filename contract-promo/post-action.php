<?php

/*
 * LMS version 1.11-git
 *
 *  (C) Copyright 2001-2018 LMS Developers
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

/*
    post action example: here you can e.g. execute some SQL queries, send mail or sth
*/

$promotionschemas_continuation_exists = $DB->ResourceExists('promotionschemas.continuation', LMSDB::RESOURCE_TYPE_COLUMN);
$tariff_internet = defined('TARIFF_INTERNET') ? TARIFF_INTERNET : SERVICE_INTERNET;
$tariff_tv = defined('TARIFF_TV') ? TARIFF_TV : SERVICE_TV;
$tariff_phone = defined('TARIFF_PHONE') ? TARIFF_PHONE : SERVICE_PHONE;

$commited = isset($document['closed']) ? 1 : 0;

$start = intval($document['fromdate']);
if (!$start)
	$start = time();

list ($start_day, $start_month, $start_year) = explode('/', date('d/n/Y', $start));
$orig_start = mktime(0, 0, 0, $start_month, $start_day, $start_year);
$start = mktime(0, 0, 0, $start_month + 1, 1, $start_year);

$tarifftypes = array(
	'internet' => $tariff_internet,
	'tv' => $tariff_tv,
	'phone' => $tariff_phone,
);

$cid = intval($document['customerid']);

$customer_addresses_exists = $DB->ResourceExists('customer_addresses', LMSDB::RESOURCE_TYPE_TABLE);

if ($customer_addresses_exists) {
	$address = $LMS->getFullAddressForCustomerStuff($cid);

	$intnode = $DB->GetOne('SELECT id FROM vnodes
		WHERE ownerid = ? AND ('
			. ($document['location'] == $address['address_id'] ? 'address_id IS NULL OR ' : '') . '
			address_id = ?
		) AND name NOT ?LIKE? ?
		LIMIT 1',
		array($cid, $document['location'], 'stb%'));
	$tvnode = $DB->GetOne('SELECT id FROM vnodes
		WHERE ownerid = ? AND ('
			. ($document['location'] == $address['address_id'] ? 'address_id IS NULL OR ' : '') . '
			address_id = ?
		) AND name ?LIKE? ?
		LIMIT 1',
		array($cid, $document['location'], 'stb%'));
} else {
	$intnode = $DB->GetOne('SELECT id FROM vnodes
		WHERE ownerid = ? AND location = ? AND name NOT ?LIKE? ?
		LIMIT 1',
		array($cid, $document['location'], 'stb%'));
	$tvnode = $DB->GetOne('SELECT id FROM vnodes
		WHERE ownerid = ? AND location = ? AND name ?LIKE? ?
		LIMIT 1',
		array($cid, $document['location'], 'stb%'));
}

$nodes = array();
if ($intnode)
	$nodes[] = $intnode;
if ($tvnode)
	$nodes[] = $tvnode;

if (is_array($document['reference']))
	$docref = $document['reference']['id'];
else
	$docref = $document['reference'];

// usunięcie dotychczasowych zobowiązań, które zaczynają obowiązywać
// po dacie rozpoczęcia nowej umowy
if ($commited) {
	if (!empty($docref))
		$assigns = $DB->GetCol('SELECT a.id FROM assignments a
			WHERE customerid = ? AND datefrom > ? AND docid = ?'
				. (empty($nodes) ? '' : ' AND NOT EXISTS (SELECT 1 FROM nodeassignments na WHERE na.assignmentid = a.id)'),
			array($cid, $orig_start, $docref));
	else
		$assigns = $DB->GetCol('SELECT a.id FROM assignments a
			WHERE customerid = ? AND datefrom > ?'
				. (empty($nodes) ? '' : ' AND NOT EXISTS (SELECT 1 FROM nodeassignments na WHERE na.assignmentid = a.id)'),
			array($cid, $orig_start));

	if (!empty($assigns))
		$DB->Execute('DELETE FROM assignments WHERE id IN (' . implode(',', $assigns) . ')');

	if (!empty($nodes)) {
		$assigns = $DB->GetCol('SELECT a.id FROM assignments a
			JOIN nodeassignments na ON na.assignmentid = a.id
			WHERE customerid = ? AND datefrom > ? AND docid '
				. (empty($docref) ? 'IS NULL' : '= ' . intval($docref)) . '
				AND na.nodeid IN (' . implode(',', $nodes) . ')',
			array($cid, $orig_start));

		if (!empty($assigns))
			$DB->Execute('DELETE FROM assignments WHERE id IN (' . implode(',', $assigns) . ')');
	}
}

// uaktualnienie dotychczasowych zobowiązań, które zaczynają obowiązywać
// przed datą rozpoczęcia nowej umowy, a przestają obowiązywać po dacie
// rozpoczęcia nowej umowy
if ($commited) {
	$assigns = $DB->GetCol('SELECT a.id FROM assignments a
		WHERE customerid = ? AND datefrom < ? AND (dateto > ? OR dateto = 0) AND docid '
			. (empty($docref) ? 'IS NULL' : '= ' . intval($docref))
			. (empty($nodes) ? '' : ' AND NOT EXISTS (SELECT 1 FROM nodeassignments na WHERE na.assignmentid = a.id)'),
		array($orig_start - 86400, $cid, $orig_start, $orig_start));

	if (!empty($assigns))
		$DB->Execute('UPDATE assignments SET dateto = ?
			WHERE id IN (' . implode(',', $assigns) . ')',
//			array($orig_start - 86400));
			array($start - 86400));

	if (!empty($nodes)) {
		if (!empty($docref))
			$assigns = $DB->GetCol('SELECT a.id FROM assignments a
				JOIN nodeassignments na ON na.assignmentid = a.id
				WHERE customerid = ? AND datefrom < ? AND (dateto > ? OR dateto = 0) AND docid = ?
					AND na.nodeid IN (' . implode(',', $nodes) . ')',
				array($cid, $orig_start, $orig_start, $docref));
		else
			$assigns = $DB->GetCol('SELECT a.id FROM assignments a
				JOIN nodeassignments na ON na.assignmentid = a.id
				WHERE customerid = ? AND datefrom < ? AND (dateto > ? OR dateto = 0)
					AND na.nodeid IN (' . implode(',', $nodes) . ')',
				array($cid, $orig_start, $orig_start));

		if (!empty($assigns))
			$DB->Execute('UPDATE assignments SET dateto = ?
				WHERE id IN (' . implode(',', $assigns) . ')',
//				array($orig_start - 86400));
				array($start - 86400));
	}
}

// ustalenie planu numeracyjnego zobowiązań na podstawie planu numeracyjnego
// umowy poprzez usunięcie ciągu znaków 'U-'
$numberplanid = intval($document['numberplanid']);
$numberplantemplate = $DB->GetOne('SELECT template FROM numberplans WHERE id = ?', array($numberplanid));
if ($numberplantemplate)
	$numberplanid = $DB->GetOne('SELECT id FROM numberplans WHERE template = ?',
		array(preg_replace('/U-/i', '', $numberplantemplate)));
else
	$numberplanid = null;

$intassignments = array();
$tvassignments = array();

//echo print_r($schema, true) . '<br>';
//echo print_r($tariffs['periods'], true) . '<br>';
foreach (array('internet', 'tv', 'phone') as $type) {
	if (!isset($tariffs[$type]) || empty($tariffs[$type]))
		continue;
	foreach ($tariffs[$type] as $tariff) {
		//echo print_r($tariff, true) . '<br>';
		$data = explode(';', $tariff['data']);
		$begin = $start;
		foreach ($data as $dataidx => $value_period)
			if ($value_period != 'NULL') {
				list ($value, ) = explode(':', $value_period);
				if ($value == 'NULL' && !$dataidx) {
					continue;
				}

				$tariffid = null;

				if ($value != 'NULL' && (!empty($tariff['downceil']) || !empty($tariff['upceil']))) {
					$tariffid = $DB->GetOne('SELECT id FROM tariffs
						WHERE name = ? AND value = ? AND type = ?
							AND downceil = ? AND upceil = ?',
						array($tariff['name'], $value, $tarifftypes[$type],
							$tariff['downceil'], $tariff['upceil']));
					if (!$tariffid) {
						$newtariff = $DB->GetRow('SELECT * FROM tariffs WHERE id = ?',
							array($tariff['id']));
						unset($newtariff['id']);
						$newtariff['value'] = $value;
						$keys = array_keys($newtariff);
						$DB->Execute('INSERT INTO tariffs (' . implode(',', $keys)
							. ') VALUES (' . implode(',', array_fill(0, count($keys), '?')) . ')',
							array_values($newtariff));
						$tariffid = $DB->GetLastInsertID('tariffs');
					}
				}
				if ($dataidx) {
					if ($dataidx == 1 && $value != 'NULL') {
						if (!$tariffid) {
							$DB->Execute('INSERT INTO liabilities (value, name, taxid, prodid)
								VALUES(?, ?, ?, ?)',
								array($value, $tariff['name'], $tariff['taxid'], $tariff['prodid']));
							$liabilityid = $DB->GetLastInsertID('liabilities');
						} else
							$liabilityid = null;
						$DB->Execute('INSERT INTO assignments (tariffid, liabilityid, customerid, period, at, datefrom, dateto,
							invoice, numberplanid, suspended, docid, commited) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
							array($tariffid, $liabilityid, $document['customerid'], MONTHLY, 1, $orig_start, $begin - 1, 1,
								$numberplanid, ($type == 'internet' ? 1 : 0), $docid, $commited));
						if ($type != 'phone') {
							$aid = $DB->GetLastInsertID('assignments');
							if ($type == 'tv')
								$tvassignments[] = $aid;
							elseif ($type = 'internet')
								$intassignments[] = $aid;
						}
					}
					if ($value != 'NULL') {
						if (!$tariffid) {
							$DB->Execute('INSERT INTO liabilities (value, name, taxid, prodid)
								VALUES(?, ?, ?, ?)',
								array($value, $tariff['name'], $tariff['taxid'], $tariff['prodid']));
							$liabilityid = $DB->GetLastInsertID('liabilities');
						} else
							$liabilityid = null;
					}
					list ($day, $month, $year) = explode('/', date('d/n/Y', $begin));
					$end = mktime(23, 59, 59, $month + $tariffs['periods'][$dataidx - 1], 0, $year);
					if ($begin < $end) {
						if ($value != 'NULL') {
							$DB->Execute('INSERT INTO assignments (tariffid, liabilityid, customerid, period, at, datefrom, dateto,
								invoice, numberplanid, docid, commited) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
								array($tariffid, $liabilityid, $document['customerid'], MONTHLY, 1, $begin, $end, 1,
									$numberplanid, $docid, $commited));
							if ($type != 'phone') {
								$aid = $DB->GetLastInsertID('assignments');
								if ($type == 'tv')
									$tvassignments[] = $aid;
								elseif ($type = 'internet')
									$intassignments[] = $aid;
							}
						}
					}
					$begin = $end + 1;
					if ($value != 'NULL' && $dataidx == count($data) - 1) {
						if (!$tariffid) {
							$DB->Execute('INSERT INTO liabilities (value, name, taxid, prodid)
								VALUES(?, ?, ?, ?)',
								array($schema['continuation'] ? $value : $tariff['value'],
									$tariff['name'], $tariff['taxid'], $tariff['prodid']));
							$liabilityid = $DB->GetLastInsertID('liabilities');
						} else
							$liabilityid = null;
						$DB->Execute('INSERT INTO assignments (tariffid, liabilityid, customerid, period, at, datefrom, dateto,
							invoice, numberplanid, docid, commited) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
							array($promotionschemas_continuation_exists ?
								($schema['continuation'] ? $tariffid : $tariff['id'])
								: $tariffid,
								$liabilityid, $document['customerid'], MONTHLY, 1, $begin, 0, 1,
								$numberplanid, $docid, $commited));
						if ($type != 'phone') {
							$aid = $DB->GetLastInsertID('assignments');
							if ($type == 'tv')
								$tvassignments[] = $aid;
							elseif ($type = 'internet')
								$intassignments[] = $aid;
						}
					}
				} else {
					if (!$tariffid) {
						$DB->Execute('INSERT INTO liabilities (value, name, taxid, prodid)
							VALUES(?, ?, ?, ?)',
							array($value, $tariff['name'], $tariff['taxid'], $tariff['prodid']));
						$liabilityid = $DB->GetLastInsertID('liabilities');
					} else
						$liabilityid = null;
					$DB->Execute('INSERT INTO assignments (tariffid, liabilityid, customerid, period, at, datefrom, dateto,
						invoice, numberplanid, docid, commited) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
						array($tariffid, $liabilityid, $document['customerid'], DISPOSABLE, $begin, 0, 0, 1,
							$numberplanid, $docid, $commited));
					if ($type != 'phone') {
						$aid = $DB->GetLastInsertID('assignments');
						if ($type == 'tv')
							$tvassignments[] = $aid;
						elseif ($type = 'internet')
							$intassignments[] = $aid;
					}
				}
			}
	}
}
//die;

// utworzenie powiązań zobowiązanie-komputer dla taryf typu internet i telewizja
if (!empty($intnode) && !empty($intassignments))
	foreach ($intassignments as $aid)
		$DB->Execute('INSERT INTO nodeassignments (nodeid, assignmentid)
			VALUES(?, ?)', array($intnode, $aid));
if (!empty($tvnode) && !empty($tvassignments))
	foreach ($tvassignments as $aid)
		$DB->Execute('INSERT INTO nodeassignments (nodeid, assignmentid)
			VALUES(?, ?)', array($tvnode, $aid));

$DB->Execute('UPDATE documentcontents SET fromdate = ?, todate = ? WHERE docid = ?',
	array($start, is_null($end) ? 0 : $end, $docid));

// Save additional client data (document ID, phone number, bank account) if provided
if (!empty($document['customer_document_id'])) {
    $document_id = trim(strtoupper($document['customer_document_id']));
    
    // Save to LMS customers.icn field (Identity Card Number) - the proper LMS field for this
    $DB->Execute('UPDATE customers SET icn = ? WHERE id = ?', 
                 array($document_id, $cid));
    
    // Also save to customerinfo as backup for custom fields
    $existing_doc_id = $DB->GetOne('SELECT id FROM customerinfo 
                                    WHERE customerid = ? AND name = ?', 
                                    array($cid, 'identity_card'));
    
    if ($existing_doc_id) {
        // Update existing identity card record
        $DB->Execute('UPDATE customerinfo SET value = ? WHERE id = ?', 
                     array($document_id, $existing_doc_id));
    } else {
        // Insert new identity card record
        $DB->Execute('INSERT INTO customerinfo (customerid, name, value) 
                      VALUES (?, ?, ?)', 
                      array($cid, 'identity_card', $document_id));
    }
}

if (!empty($document['customer_phone'])) {
    $phone = trim($document['customer_phone']);
    
    // Check if customer already has a phone number
    $existing_phone = $DB->GetOne('SELECT phone FROM customers WHERE id = ?', array($cid));
    if (empty($existing_phone)) {
        // Update customer's primary phone if not set
        $DB->Execute('UPDATE customers SET phone = ? WHERE id = ?', 
                     array($phone, $cid));
    }
    
    // Also save as customer contact for backup
    $existing_contact = $DB->GetOne('SELECT id FROM customercontacts 
                                     WHERE customerid = ? AND contact = ? AND type = ?', 
                                     array($cid, $phone, CONTACT_LANDLINE));
    
    if (!$existing_contact) {
        $DB->Execute('INSERT INTO customercontacts (customerid, contact, type, name, created) 
                      VALUES (?, ?, ?, ?, ?)', 
                      array($cid, $phone, CONTACT_LANDLINE, 
                           'Phone (Contract Promo)', time()));
    }
}

// Save bank account number if provided
if (!empty($document['customer_bank_account'])) {
    $bank_account = trim($document['customer_bank_account']);
    
    // Try to save to customerinfo table
    $existing_bank = $DB->GetOne('SELECT id FROM customerinfo 
                                  WHERE customerid = ? AND name = ?', 
                                  array($cid, 'bank_account'));
    
    if ($existing_bank) {
        // Update existing bank account record
        $DB->Execute('UPDATE customerinfo SET value = ? WHERE id = ?', 
                     array($bank_account, $existing_bank));
    } else {
        // Insert new bank account record
        $DB->Execute('INSERT INTO customerinfo (customerid, name, value) 
                      VALUES (?, ?, ?)', 
                      array($cid, 'bank_account', $bank_account));
    }
    
    // Also try to update customers table account field if it exists
    $customers_has_account = $DB->ResourceExists('customers.account', LMSDB::RESOURCE_TYPE_COLUMN);
    if ($customers_has_account) {
        $existing_customer_account = $DB->GetOne('SELECT account FROM customers WHERE id = ?', array($cid));
        if (empty($existing_customer_account)) {
            $DB->Execute('UPDATE customers SET account = ? WHERE id = ?', 
                         array($bank_account, $cid));
        }
    }
}

?>
