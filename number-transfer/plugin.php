<?php
global $SMARTY, $LMS;

$DB = LMSDB::getInstance();
$customer_addresses_exists = $DB->ResourceExists('customer_addresses', LMSDB::RESOURCE_TYPE_TABLE);

if (isset($_POST['document'])) {
	if (!isset($document['customer_from_system'])) {
		$document['customer_from_system'] = 0;
	}
} else {
	$JSResponse->script($pluginscript);
}

$customerid = intval(
	isset($customerid)
		? $customerid
		: (isset($document['customerid']) ? $document['customerid'] : 0)
);

if (!empty($customerid)) {
	if ($customer_addresses_exists) {
		$locations = $LMS->getCustomerAddresses($customerid);
	} else {
		$locations = $DB->GetAll(
			'SELECT DISTINCT location FROM vnodes WHERE ownerid = ? ORDER BY location',
			array($customerid)
		);
	}

	$customer = $LMS->GetCustomer($customerid);
	if (!empty($customer) && empty($document['customer_name'])) {
		$document['customer_name'] = $customer['customername'];
	}

	$SMARTY->assign('locations', $locations);
}

$SMARTY->assign('pluginscript', $pluginscript);
$SMARTY->assign('customerid', $customerid);
$SMARTY->assign('document', $document);

$result = $SMARTY->fetch(
	$doc_dir . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR
		. $engine['name'] . DIRECTORY_SEPARATOR . 'plugin.html'
);