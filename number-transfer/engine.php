<?php
if ($error) {
	return;
}

$cid = intval($document['customerid']);
$customerinfo = $LMS->GetCustomer($cid);

if (empty($customerinfo)) {
	$customerinfo = array();
}

$customerinfo['full_address'] = trim(
	(isset($customerinfo['address']) ? $customerinfo['address'] : '')
	. ' '
	. (isset($customerinfo['zip']) ? $customerinfo['zip'] : '')
	. ' '
	. (isset($customerinfo['city']) ? $customerinfo['city'] : '')
);

$customerinfo['phone_display'] = '';
if (!empty($customerinfo['mobile'])) {
	$customerinfo['phone_display'] = $customerinfo['mobile'];
} elseif (!empty($customerinfo['phone'])) {
	$customerinfo['phone_display'] = $customerinfo['phone'];
}

$client_types = array(
	'individual' => 'Klient indywidualny',
	'business' => 'Klient biznesowy',
	'prepaid' => 'Prepaid',
);

$operators = array(
	'orange' => 'Orange',
	'plus' => 'Plus',
	'tmobile' => 'T-Mobile',
	'play' => 'Play',
	'virgin' => 'Virgin Mobile',
	'other' => 'Inny',
);

$transfer_types = array(
	'with_termination' => 'Z wypowiedzeniem',
	'without_termination' => 'Bez wypowiedzenia',
	'end_of_contract' => 'Na koniec umowy',
);

$operation_types = array(
	'port_in' => 'Przeniesienie do EASYNET',
	'port_out' => 'Przeniesienie z EASYNET',
);

$document['client_type_label'] = isset($client_types[$document['client_type']])
	? $client_types[$document['client_type']]
	: '';
$document['operator_label'] = isset($operators[$document['operator']])
	? $operators[$document['operator']]
	: '';
$document['transfer_type_label'] = isset($transfer_types[$document['transfer_type']])
	? $transfer_types[$document['transfer_type']]
	: '';
$document['operation_type_label'] = isset($operation_types[$document['operation_type']])
	? $operation_types[$document['operation_type']]
	: '';

if (!empty($document['customer_from_system'])) {
	$document['customer_name_display'] = isset($customerinfo['customername'])
		? $customerinfo['customername']
		: '';
} else {
	$document['customer_name_display'] = isset($document['customer_name'])
		? trim($document['customer_name'])
		: '';
}

$document['location_name'] = '';
if (!empty($document['location'])) {
	$customer_addresses_exists = $DB->ResourceExists('customer_addresses', LMSDB::RESOURCE_TYPE_TABLE);
	$locations = $customer_addresses_exists
		? $LMS->getCustomerAddresses($cid)
		: $DB->GetAll('SELECT DISTINCT location FROM vnodes WHERE ownerid = ? ORDER BY location', array($cid));

	if (!empty($locations)) {
		foreach ($locations as $location) {
			if (
				(isset($location['address_id']) && $location['address_id'] == $document['location'])
				|| (isset($location['location']) && $location['location'] == $document['location'])
			) {
				$document['location_name'] = isset($location['location']) ? $location['location'] : '';
				break;
			}
		}
	}

	if (empty($document['location_name'])) {
		$document['location_name'] = $document['location'];
	}
}

$SMARTY->assign(array(
	'customerinfo' => $customerinfo,
	'document' => $document,
));

$output = $SMARTY->fetch(
	$doc_dir . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR
		. $engine['name'] . DIRECTORY_SEPARATOR . $engine['template']
);
