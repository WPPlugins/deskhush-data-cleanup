/* global jQuery, dhdc */
(function ($) {
	'use strict';

	if (typeof dhdc === 'undefined') {
		return;
	}

	var scanResults = [];

	function setStatus(state, message) {
		$('#dhdc-status')
			.removeClass('is-scanning is-busy is-done is-error')
			.addClass(state ? 'is-' + state : '')
			.text(message || '');
	}

	function formatSize(bytes) {
		if (!bytes) {
			return '—';
		}
		if (bytes < 1024) {
			return bytes + ' B';
		}
		if (bytes < 1048576) {
			return (bytes / 1024).toFixed(1) + ' KB';
		}
		return (bytes / 1048576).toFixed(1) + ' MB';
	}

	function getSelected() {
		var items = [];
		$('#dhdc-results tbody input:checked').each(function () {
			var idx = $(this).data('idx');
			if (scanResults[idx]) {
				items.push(scanResults[idx]);
			}
		});
		return items;
	}

	function updateButtons() {
		var any = $('#dhdc-results tbody input:checked').length > 0;
		$('#dhdc-export-selected, #dhdc-delete-selected').prop('disabled', !any);
	}

	function runScan() {
		setStatus('scanning', dhdc.i18n.scanning);
		$.post(dhdc.ajaxUrl, { action: 'dhdc_scan', nonce: dhdc.nonce })
			.done(function (r) {
				if (!r || !r.success) {
					setStatus('error', dhdc.i18n.scanError || 'Scan failed.');
					return;
				}
				scanResults = r.data || [];
				var $tbody = $('#dhdc-results tbody').empty();
				var cols = $('#dhdc-results thead th').length;

				if (!scanResults.length) {
					$tbody.append('<tr><td colspan="' + cols + '">' + dhdc.i18n.noItems + '</td></tr>');
					setStatus('done', dhdc.i18n.noItems);
					updateButtons();
					return;
				}

				$.each(scanResults, function (i, item) {
					var selectable = item.selectable !== false;
					var extra = '';
					if (item.confidence || item.risk) {
						extra = '<td><span class="dhdc-conf-' + item.confidence + '">' + $('<span>').text(item.confidence).html() + '</span></td>' +
							'<td><span class="dhdc-risk-' + item.risk + '">' + $('<span>').text(item.risk).html() + '</span></td>';
					}
					var check = selectable
						? '<input type="checkbox" data-idx="' + i + '">'
						: '<span class="description" title="' + $('<span>').text(dhdc.i18n.reviewOnly).html() + '">—</span>';
					$tbody.append(
						'<tr class="' + (selectable ? '' : 'dhdc-review-only') + '">' +
						'<td>' + check + '</td>' +
						'<td><span class="dhdc-type-pill dhdc-type-' + item.type + '">' + item.type + '</span></td>' +
						'<td><code>' + $('<span>').text(item.name).html() + '</code></td>' +
						'<td>' + $('<span>').text(item.plugin || '—').html() + '</td>' +
						extra +
						'<td>' + formatSize(item.size) + '</td>' +
						'<td>' + $('<span>').text(item.details || '').html() + '</td>' +
						'</tr>'
					);
				});
				setStatus('done', '');
				updateButtons();
			})
			.fail(function () {
				setStatus('error', dhdc.i18n.scanError || 'Scan failed.');
			});
	}

	$(function () {
		$('#dhdc-run-scan').on('click', runScan);

		$(document).on('change', '#dhdc-results input[type="checkbox"]', updateButtons);

		$('#dhdc-select-all').on('change', function () {
			$('#dhdc-results tbody input[type="checkbox"]').prop('checked', this.checked);
			updateButtons();
		});

		$('#dhdc-delete-selected').on('click', function () {
			var items = getSelected();
			if (!items.length || !confirm(dhdc.i18n.confirmDelete)) {
				return;
			}

			var hasTable = items.some(function (item) {
				return item.type === 'table';
			});
			var confirmHigh = '0';
			if (hasTable) {
				alert(dhdc.i18n.confirmHighRisk);
				var typed = window.prompt(dhdc.i18n.confirmHighTyped, '');
				if (typed !== 'DELETE') {
					return;
				}
				confirmHigh = '1';
			}

			setStatus('busy', dhdc.i18n.deleting || 'Deleting…');
			$.post(dhdc.ajaxUrl, {
				action: 'dhdc_delete_items',
				nonce: dhdc.nonce,
				confirm: '1',
				confirm_high: confirmHigh,
				items: JSON.stringify(items)
			})
				.done(function (r) {
					if (r && r.success) {
						var msg = dhdc.i18n.deleted + ' (' + r.data.deleted + ')';
						if (r.data.skipped) {
							msg += ' · skipped ' + r.data.skipped;
						}
						setStatus('done', msg);
						runScan();
					} else {
						setStatus('error', dhdc.i18n.deleteError || 'Could not delete.');
					}
				})
				.fail(function () {
					setStatus('error', dhdc.i18n.deleteError || 'Could not delete.');
				});
		});

		$('#dhdc-export-selected').on('click', function () {
			var items = getSelected();
			if (!items.length) {
				return;
			}
			setStatus('busy', dhdc.i18n.exporting || 'Exporting…');
			$.post(dhdc.ajaxUrl, {
				action: 'dhdc_export_items',
				nonce: dhdc.nonce,
				items: JSON.stringify(items)
			})
				.done(function (r) {
					if (!r || !r.success) {
						setStatus('error', dhdc.i18n.exportError || 'Export failed.');
						return;
					}
					var blob = new Blob([JSON.stringify(r.data, null, 2)], { type: 'application/json' });
					var url = URL.createObjectURL(blob);
					var a = document.createElement('a');
					a.href = url;
					a.download = 'dhdc-backup-' + Date.now() + '.json';
					a.click();
					URL.revokeObjectURL(url);
					setStatus('done', dhdc.i18n.exported);
				})
				.fail(function () {
					setStatus('error', dhdc.i18n.exportError || 'Export failed.');
				});
		});
	});
})(jQuery);
