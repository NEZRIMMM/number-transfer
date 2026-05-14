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

global $SMARTY, $LMS;

$DB = LMSDB::getInstance();

$promotionassignments_orderid_exists = $DB->ResourceExists('promotionassignments.orderid', LMSDB::RESOURCE_TYPE_COLUMN);
$customer_addresses_exists = $DB->ResourceExists('customer_addresses', LMSDB::RESOURCE_TYPE_TABLE);

$invprojects = $DB->GetAllByKey('SELECT id, name FROM invprojects WHERE type = ?
	ORDER BY name', 'id', array(INV_PROJECT_REGULAR));

if (isset($_POST['document'])) {
	for ($i = 1; $i <= 7; $i++)
		if (!isset($document['consent' . $i]))
			$document['consent' . $i] = 0;
/* short example of errors handling
	$error['notes'] = 'Error';
	$result = 'Error';
	return;
*/
	if (isset($document['invproject']) && !empty($document['invproject']))
		$document['projectname'] = $invprojects[$document['invproject']]['name'];
	else
		$document['projectname'] = '';
	//return;
} else { // AJAX request
	// Variables accessible in AJAX request
	// $customerid    - selected customer ID
	// $JSResponse  - xajaxResponse object
	$JSResponse->script($pluginscript);
}

$customerid = intval(isset($customerid) ? $customerid : $document['customerid']);

if (!empty($customerid)) {
	$nodes = $DB->GetAll('SELECT n.id, n.name, INET_NTOA(ipaddr) AS ip, location FROM vnodes n
		WHERE ownerid = ? ORDER BY name', array($customerid));

	if ($customer_addresses_exists)
		$locations = $LMS->getCustomerAddresses($customerid);
	else
		$locations = $DB->GetAll('SELECT DISTINCT location FROM vnodes n
			WHERE ownerid = ? ORDER BY location', array($customerid));

	if ($promotionassignments_orderid_exists)
		$promotion_schema_labels = $DB->GetAll('SELECT promotionschemaid AS schemaid,
				label, COUNT(*) AS cnt FROM promotionassignments
			WHERE label IS NOT NULL
			GROUP BY promotionschemaid, label
			HAVING COUNT(*) > 1');
	else
		$promotion_schema_labels = $DB->GetAll('SELECT promotionschemaid AS schemaid,
				selectionid AS label, COUNT(*) AS cnt FROM promotionassignments
			WHERE selectionid > 0
			GROUP BY promotionschemaid, selectionid
			HAVING COUNT(*) > 1');

	$promotion_selections = array();
	if (!empty($promotion_schema_labels))
		foreach ($promotion_schema_labels as $label)
			$promotion_selections[$label['schemaid']][$label['label']] = $label['cnt'];

	$promos = $DB->GetAll('SELECT id, name FROM promotions WHERE disabled = 0 ORDER BY name');

	foreach ($promos as $promoidx => $promo) {
		$promos[$promoidx]['schemas'] = $DB->GetAll('SELECT id, name, data FROM promotionschemas
			WHERE disabled = 0 AND promotionid = ? ORDER BY name', array($promo['id']));

		foreach ($promos[$promoidx]['schemas'] as &$schema) {
			$schema['tariffs'] =
				$DB->GetAll('SELECT t.id, t.name FROM tariffs t
					JOIN promotionassignments a ON a.tariffid = t.id
					WHERE promotionschemaid = ? AND t.downceil > 0 AND t.upceil > 0',
					array($schema['id']));

			$periods = explode(';', $schema['data']);
			$schema['length'] = empty($periods) ? 0 : array_sum($periods);

			// activations
			if ($promotionassignments_orderid_exists)
				$activations = $DB->GetAll('SELECT t.id, t.name, t.value AS defaultvalue, a.data AS value FROM tariffs t
					JOIN promotionassignments a ON a.tariffid = t.id
					WHERE promotionschemaid = ? AND data ?LIKE? ?
						AND optional = 0 AND label IS NULL',
					array($schema['id'], '-%'));
			else
				$activations = $DB->GetAll('SELECT t.id, t.name, t.value AS defaultvalue, a.data AS value FROM tariffs t
					JOIN promotionassignments a ON a.tariffid = t.id
					WHERE promotionschemaid = ? AND data ?LIKE? ?
						AND optional = 0 AND selectionid = 0',
					array($schema['id'], '-%'));

			if (empty($activations))
				$activations = array();
			foreach ($activations as $activationidx => $activation)
				$activations[$activationidx]['value'] = preg_replace('/(-[0-9]+(\.[0-9]+)?);/', '$1', $activation['value']) * -1;
			$schema['activations'] = $activations;

			// optionals
			if ($promotionassignments_orderid_exists)
				$schema['optionals'] = $DB->GetAll('SELECT t.id, t.name, t.value,
						a.label
					FROM tariffs t
					JOIN promotionassignments a ON a.tariffid = t.id
					WHERE promotionschemaid = ? AND optional <> 0 AND (label IS NULL
						' . (isset($promotion_selections[$schema['id']])
							? ' OR label NOT IN (\'' . implode("','", array_keys($promotion_selections[$schema['id']])) . '\')'
							: '')
						. ')
					ORDER BY a.orderid',
					array($schema['id']));
			else
				$schema['optionals'] = $DB->GetAll('SELECT t.id, t.name, t.value,
						a.selectionid AS label
					FROM tariffs t
					JOIN promotionassignments a ON a.tariffid = t.id
					WHERE promotionschemaid = ? AND optional <> 0 AND selectionid = 0',
					array($schema['id']));

			// selections
			if ($promotionassignments_orderid_exists)
				if (isset($promotion_selections[$schema['id']]))
					$selections = $DB->GetCol('SELECT DISTINCT a.label FROM promotionassignments a
						WHERE promotionschemaid = ? AND optional = 0 AND a.label IN (\''
							. implode("','", array_keys($promotion_selections[$schema['id']])) . '\')
						ORDER BY a.label',
						array($schema['id']));
				else
					$selections = null;
			else
				$selections = $DB->GetCol('SELECT DISTINCT a.selectionid FROM promotionassignments a
					WHERE promotionschemaid = ? AND optional = 0 AND selectionid > 0
					ORDER BY a.selectionid',
					array($schema['id']));

			$schema['selections'] = array();
			if (!empty($selections))
				foreach ($selections as $selection) {
					$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value AS defaultvalue, a.data AS value FROM tariffs t
						JOIN promotionassignments a ON a.tariffid = t.id
						WHERE promotionschemaid = ? AND optional = 0 AND ' . ($promotionassignments_orderid_exists ? 'label' : 'selectionid') . ' = ?
						ORDER BY t.value',
						array($schema['id'], strval($selection)));
					foreach ($selectiontariffs as $selectiontariffidx => $selectiontariff) {
						$values = explode(';', $selectiontariff['value']);
						$actval = array_shift($values);
						foreach ($values as &$value) {
							list ($value, ) = explode(':', $value);
							if ($value == 'NULL') {
								$value = '-';
							} else {
								$value = moneyf($value);
							}
						}
						unset($value);
						$selectiontariffs[$selectiontariffidx]['periodvalues'] = implode(' / ', $values);
						$selectiontariffs[$selectiontariffidx]['anyvalue'] = false;
						if (preg_match('/^-?[0-9]+([,.][0-9]{1,2})?$/', $actval)) {
							$selectiontariffs[$selectiontariffidx]['value'] = $actval;
							if ($actval < 0) {
								$selectiontariffs[$selectiontariffidx]['value'] *= -1;
								$selectiontariffs[$selectiontariffidx]['anyvalue'] = true;
							}
						} else
							$selectiontariffs[$selectiontariffidx]['value'] = '';
					}
					$schema['selections'][$selection] = $selectiontariffs;
				}

			// optional selections
			if ($promotionassignments_orderid_exists)
				if (isset($promotion_selections[$schema['id']]))
					$optional_selections = $DB->GetCol('SELECT DISTINCT a.label FROM promotionassignments a
						WHERE promotionschemaid = ? AND optional <> 0 AND a.label IN (\''
							. implode("','", array_keys($promotion_selections[$schema['id']])) . '\')
						ORDER BY a.label',
						array($schema['id']));
				else
					$optional_selections = null;
			else
				$optional_selections = $DB->GetCol('SELECT DISTINCT a.selectionid FROM promotionassignments a
					WHERE promotionschemaid = ? AND optional <> 0 AND selectionid > 0
					ORDER BY a.selectionid',
					array($schema['id']));

			$schema['optional_selections'] = array();
			if (!empty($optional_selections))
				foreach ($optional_selections as $selection) {
					$selectiontariffs = $DB->GetAll('SELECT t.id, t.name, t.value AS defaultvalue, a.data AS value FROM tariffs t
						JOIN promotionassignments a ON a.tariffid = t.id
						WHERE promotionschemaid = ? AND optional <> 0 AND ' . ($promotionassignments_orderid_exists ? 'label' : 'selectionid') . ' = ?
						ORDER BY t.value',
						array($schema['id'], strval($selection)));
					foreach ($selectiontariffs as $selectiontariffidx => $selectiontariff) {
						$values = explode(';', $selectiontariff['value']);
						$actval = array_shift($values);
						foreach ($values as &$value) {
							list ($value, ) = explode(':', $value);
							if ($value == 'NULL') {
								$value = '-';
							} else {
								$value = moneyf($value);
							}
						}
						unset($value);
						$selectiontariffs[$selectiontariffidx]['periodvalues'] = implode(' / ', $values);
						$selectiontariffs[$selectiontariffidx]['anyvalue'] = false;
						if (preg_match('/^-?[0-9]+([,.][0-9]{1,2})?$/', $actval)) {
							$selectiontariffs[$selectiontariffidx]['value'] = $actval;
							if ($actval < 0) {
								$selectiontariffs[$selectiontariffidx]['value'] *= -1;
								$selectiontariffs[$selectiontariffidx]['anyvalue'] = true;
							}
						} else
							$selectiontariffs[$selectiontariffidx]['value'] = '';
					}
					$schema['optional_selections'][$selection] = $selectiontariffs;
				}
		}
		unset($schema);
	}

	$contacts = $LMS->GetCustomerContacts($customerid, CONTACT_REPRESENTATIVE);
	$representatives = array();
	if (!empty($contacts)) {
		foreach ($contacts as $representative) {
			if (($representative['type'] & (CONTACT_REPRESENTATIVE | CONTACT_DISABLED)) == CONTACT_REPRESENTATIVE) {
				$representatives[] = array(
					'name' => $representative['contact'],
					'comment' => $representative['name'],
				);
			}
		}
	}

	$SMARTY->assign('nodes', $nodes);
	$SMARTY->assign('locations', $locations);
	$SMARTY->assign('promos', $promos);
	$SMARTY->assign('invprojects', $invprojects);
	$SMARTY->assign('representatives', $representatives);
}

$SMARTY->assign('pluginscript', $pluginscript);
$SMARTY->assign('customerid', $customerid);

$result = $SMARTY->fetch(
    $doc_dir . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR
        . $engine['name'] . DIRECTORY_SEPARATOR . 'plugin.html'
);
