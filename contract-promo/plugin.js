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

function change_promo(elem) {
	var promoid = $(elem).val();
	var i, rows = document.getElementsByTagName('TR');
	for (i = 0; i < rows.length; i++)
		if (rows[i].id && rows[i].id.match(/^schema([0-9]+)$/))
			rows[i].style.display = RegExp.$1 == promoid ? '' : 'none';
	var select = document.getElementById('schemaselect' + promoid);
	change_schema(select);
}

function change_schema(elem) {
	var schemaid = $(elem).val();
	var length = parseInt($(elem).find('option:selected').attr('data-length'));

	var fromdate = $('[name="document[fromdate]"]').datepicker('getDate');
	var todate = $('[name="document[todate]"]').datepicker('getDate');

	if (!fromdate) {
		var today = new Date();
		fromdate = new Date(today.getFullYear(), today.getMonth(), today.getDate());
		$('[name="document[fromdate]"]').datepicker('setDate', fromdate.getTime());
	}
	if (length) {
		fromdate.setMonth(fromdate.getMonth() + length);
		// uncomment it if 'to' date should be one day before 'from' day
		//fromdate.setMonth(fromdate.getMonth() + length);
		//fromdate.setDate(fromdate.getDate() - 1);
		// uncomment it if 'to' date should be last day of calculated 'to' month
		//fromdate.setMonth(fromdate.getMonth() + length + 1, 0)
		$('[name="document[todate]"]').datepicker('setDate', fromdate);
	}

	var i, rows = document.getElementsByTagName('TR');
	for (i = 0; i < rows.length; i++)
		if (rows[i].id) {
			if (rows[i].id.match(/^(activation|selection|optional_selection|optional)_([0-9]+)_/))
				rows[i].style.display = RegExp.$2 == schemaid ? '' : 'none';
			if (rows[i].id.match(/^selection_([0-9]+)_([0-9]+)$/)) {
				var select = document.getElementById('selectionsel_' + RegExp.$1 + '_' + RegExp.$2);
				var options = select.options;
				for (j = 0; j < options.length; j++) {
					var selectionval =
						document.getElementById('selectionvalue_' + RegExp.$1 + '_' + RegExp.$2 + '_' + options[j].value);
					if (selectionval)
						if (RegExp.$1 != schemaid)
							selectionval.style.display = 'none';
						else if (options[j].value == options[select.selectedIndex].value)
							selectionval.style.display = '';
						else
							selectionval.style.display = 'none';
				}
			}
			if (rows[i].id.match(/^optional_selection_([0-9]+)_([0-9]+)$/)) {
				var select = document.getElementById('optional_selectionsel_' + RegExp.$1 + '_' + RegExp.$2);
				var options = select.options;
				for (j = 0; j < options.length; j++) {
					var selectionval =
						document.getElementById('optional_selectionvalue_' + RegExp.$1 + '_' + RegExp.$2 + '_' + options[j].value);
					if (selectionval)
						if (RegExp.$1 != schemaid)
							selectionval.style.display = 'none';
						else if (options[j].value == options[select.selectedIndex].value)
							selectionval.style.display = '';
						else
							selectionval.style.display = 'none';
				}
			}
		}
}

function change_selected_tariff(schemaid, selectionid, tariffid, anyvalue) {
	var i, rows = document.getElementsByTagName('TR');
	for (i = 0; i < rows.length; i++)
		if (rows[i].id && rows[i].id.match(/^selectionvalue_([0-9]+)_([^_]+)_([0-9]+)$/))
			if (RegExp.$1 == schemaid && RegExp.$2 == selectionid)
				if (RegExp.$3 == tariffid && anyvalue == '1')
					rows[i].style.display = '';
				else
					rows[i].style.display = 'none';
}

function change_optional_selected_tariff(schemaid, selectionid, tariffid, anyvalue) {
	var i, rows = document.getElementsByTagName('TR');
	for (i = 0; i < rows.length; i++)
		if (rows[i].id && rows[i].id.match(/^optional_selectionvalue_([0-9]+)_([^_]+)_([0-9]+)$/))
			if (RegExp.$1 == schemaid && RegExp.$2 == selectionid)
				if (RegExp.$3 == tariffid && anyvalue == '1')
					rows[i].style.display = '';
				else
					rows[i].style.display = 'none';
}

change_promo($('[name="document[promo]"]').get(0));

init_multiselects('#representatives');
$('#representatives-row').show();

// Initialize datepicker for od_kiedy field
$(document).ready(function() {
	// Wait for LMS to finish initializing other datepickers
	setTimeout(function() {
		var $odkiedy = $('#od_kiedy');
		if ($odkiedy.length && typeof $.fn.datepicker !== 'undefined') {
			console.log('Initializing datepicker for od_kiedy field');
			
			// Clean approach: remove all LMS datepicker classes and start fresh
			$odkiedy.removeClass('lms-ui-date lms-ui-date-unix hasDatepicker');
			$odkiedy.removeData('datepicker');
			
			// Initialize fresh datepicker
			try {
				$odkiedy.datepicker({
					dateFormat: 'yy/mm/dd',
					changeMonth: true,
					changeYear: true,
					yearRange: 'c-10:c+10',
					showButtonPanel: true,
					showOn: 'focus'
				});
				console.log('Datepicker properly initialized for od_kiedy');
			} catch(e) {
				console.error('Error initializing datepicker:', e);
			}
			
			// Add click handler for the calendar button
			var $calendarBtn = $('#od_kiedy_calendar_btn');
			if ($calendarBtn.length > 0) {
				$calendarBtn.off('click').on('click', function(e) {
					e.preventDefault();
					console.log('Calendar button clicked - showing datepicker');
					
					// Use the internal jQuery UI datepicker method
					try {
						$.datepicker._showDatepicker($odkiedy[0]);
					} catch(err) {
						console.error('Error showing datepicker:', err);
						// Fallback to focus which should trigger datepicker
						$odkiedy.focus();
					}
				});
				console.log('Calendar button click handler attached');
			} else {
				console.log('Calendar button not found');
			}
		} else {
			console.log('od_kiedy field not found or datepicker unavailable');
		}
	}, 1000); // Wait 1 second for LMS to fully load
});
