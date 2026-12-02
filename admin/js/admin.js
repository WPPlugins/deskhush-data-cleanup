/* global jQuery, dhdc */
(function ($) {
	'use strict';

	if (typeof dhdc === 'undefined') {
		return;
	}

	var scanResults = [];
	window.dhdcScanResults = scanResults;
	var filterQuery = '';
	var filterAutoload = '';
	var sortSize = '';
	var lastExported = false;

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

	function normalizeAutoload(value) {
		var v = String(value || '').toLowerCase();
		if (v === 'yes' || v === 'on' || v === 'auto-on' || v === 'auto') {
			return 'yes';
		}
		if (v === 'no' || v === 'off' || v === 'auto-off') {
			return 'no';
		}
		return v;
	}

	function itemMatchesFilter(item, query, autoload) {
		if (autoload) {
			if (normalizeAutoload(item.autoload) !== autoload) {
				return false;
			}
		}
		if (!query) {
			return true;
		}
		var hay = [
			item.type,
			item.name,
			item.plugin,
			item.details,
			item.confidence,
			item.risk,
			item.autoload,
			item.compare
		].join(' ').toLowerCase();
		return hay.indexOf(query) !== -1;
	}

	function getVisibleResults() {
		var q = filterQuery.trim().toLowerCase();
		var out = [];
		$.each(scanResults, function (i, item) {
			if (itemMatchesFilter(item, q, filterAutoload)) {
				out.push({ item: item, idx: i });
			}
		});
		if (sortSize === 'asc' || sortSize === 'desc') {
			out.sort(function (a, b) {
				var sa = parseInt(a.item.size, 10) || 0;
				var sb = parseInt(b.item.size, 10) || 0;
				return sortSize === 'asc' ? sa - sb : sb - sa;
			});
		}
		return out;
	}

	function compareLabel(value) {
		if (value === 'new') {
			return '<span class="dhdc-pill dhdc-pill-new">new</span>';
		}
		if (value === 'gone') {
			return '<span class="dhdc-pill dhdc-pill-gone">gone</span>';
		}
		if (value === 'same') {
			return '<span class="dhdc-pill dhdc-pill-same">same</span>';
		}
		if (value === 'baseline') {
			return '<span class="dhdc-pill">baseline</span>';
		}
		return '—';
	}

	function renderResultsTable() {
		var visible = getVisibleResults();
		var $tbody = $('#dhdc-results tbody').empty();
		var cols = $('#dhdc-results thead th').length;
		var hasProCols = $('#dhdc-results thead .dhdc-pro-col').length > 0;
		if (!hasProCols) {
			hasProCols = $('#dhdc-results thead th').filter(function () {
				return $(this).text().toLowerCase().indexOf('confidence') !== -1;
			}).length > 0;
		}

		if (!scanResults.length) {
			$tbody.append('<tr><td colspan="' + cols + '">' + dhdc.i18n.noItems + '</td></tr>');
			return;
		}

		if (!visible.length) {
			$tbody.append('<tr><td colspan="' + cols + '">' + dhdc.i18n.filterNoMatch + '</td></tr>');
			return;
		}

		$.each(visible, function (_, row) {
			var item = row.item;
			var i = row.idx;
			var selectable = item.selectable !== false;
			var extra = '';
			if (hasProCols) {
				extra = '<td><span class="dhdc-conf-' + (item.confidence || '') + '">' + $('<span>').text(item.confidence || '').html() + '</span></td>' +
					'<td><span class="dhdc-risk-' + (item.risk || '') + '">' + $('<span>').text(item.risk || '').html() + '</span></td>';
			}
			var check = selectable
				? '<input type="checkbox" data-idx="' + i + '">'
				: '<span class="description" title="' + $('<span>').text(dhdc.i18n.reviewOnly).html() + '">—</span>';
			$tbody.append(
				'<tr class="' + (selectable ? '' : 'dhdc-review-only') + (item.heavy_autoload ? ' dhdc-heavy' : '') + '" data-row-idx="' + i + '">' +
				'<td>' + check + '</td>' +
				'<td><span class="dhdc-type-pill dhdc-type-' + item.type + '">' + item.type + '</span></td>' +
				'<td><code>' + $('<span>').text(item.name).html() + '</code></td>' +
				'<td>' + $('<span>').text(item.plugin || '—').html() + '</td>' +
				extra +
				'<td>' + $('<span>').text(item.autoload || '—').html() + '</td>' +
				'<td>' + formatSize(item.size) + '</td>' +
				'<td>' + compareLabel(item.compare) + '</td>' +
				'<td>' + $('<span>').text(item.details || '').html() + '</td>' +
				'</tr>'
			);
		});
	}

	function renderDupes(dupes) {
		var $list = $('#dhdc-dup-list');
		if (!$list.length) {
			return;
		}
		$list.empty();
		if (!dupes || !dupes.length) {
			$list.append('<li class="description">' + 'No duplicate-looking clusters.' + '</li>');
			$('#dhdc-dup-select').prop('disabled', true);
			return;
		}
		$.each(dupes, function (_, cluster) {
			$list.append(
				'<li data-names="' + $('<span>').text((cluster.names || []).join('|')).html() + '">' +
				'<strong>' + $('<span>').text(cluster.stem).html() + '</strong>: ' +
				$('<span>').text((cluster.names || []).join(', ')).html() +
				'</li>'
			);
		});
		$('#dhdc-dup-select').prop('disabled', false);
	}

	function csvEscape(value) {
		var s = value == null ? '' : String(value);
		if (/[",\n\r]/.test(s)) {
			return '"' + s.replace(/"/g, '""') + '"';
		}
		return s;
	}

	function downloadResultsCsv() {
		if (!scanResults.length) {
			setStatus('error', dhdc.i18n.csvNeedScan);
			return;
		}
		var visible = getVisibleResults();
		var hasProCols = $('#dhdc-results thead th').filter(function () {
			return $(this).text().toLowerCase().indexOf('confidence') !== -1;
		}).length > 0;
		var header = ['type', 'name', 'source_plugin', 'autoload', 'size_bytes', 'compare', 'details'];
		if (hasProCols) {
			header.push('confidence', 'risk');
		}
		var lines = [header.join(',')];
		$.each(visible, function (_, row) {
			var item = row.item;
			var line = [
				item.type,
				item.name,
				item.plugin || '',
				item.autoload || '',
				item.size || 0,
				item.compare || '',
				item.details || ''
			];
			if (hasProCols) {
				line.push(item.confidence || '', item.risk || '');
			}
			lines.push(line.map(csvEscape).join(','));
		});
		var blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = 'dhdc-scan-' + Date.now() + '.csv';
		a.click();
		URL.revokeObjectURL(url);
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
		var hasScan = scanResults.length > 0;
		$('#dhdc-filter-results, #dhdc-filter-autoload, #dhdc-sort-size, #dhdc-download-csv, #dhdc-playbook-heavy').prop('disabled', !hasScan);
		$(document).trigger('dhdc:selection-changed');
	}

	function applyScanPayload(data) {
		var items = [];
		var summary = null;
		var dupes = [];
		if (Array.isArray(data)) {
			items = data;
		} else if (data && typeof data === 'object') {
			items = data.items || [];
			summary = data.summary || null;
			dupes = data.dupes || [];
		}
		scanResults = items;
		window.dhdcScanResults = scanResults;
		lastExported = false;
		filterQuery = $('#dhdc-filter-results').val() || '';
		filterAutoload = $('#dhdc-filter-autoload').val() || '';
		sortSize = $('#dhdc-sort-size').val() || '';
		renderResultsTable();
		renderDupes(dupes);
		if (!scanResults.length) {
			setStatus('done', dhdc.i18n.noItems);
		} else if (summary && summary.has_baseline) {
			var msg = (dhdc.i18n.compareSummary || 'Compare: %1$d new, %2$d same, %3$d gone')
				.replace('%1$d', summary.new || 0)
				.replace('%2$d', summary.same || 0)
				.replace('%3$d', summary.gone || 0);
			setStatus('done', msg);
		} else {
			setStatus('done', dhdc.i18n.baselineSaved || '');
		}
		updateButtons();
	}

	function runScan() {
		setStatus('scanning', dhdc.i18n.scanning);
		$.post(dhdc.ajaxUrl, { action: 'dhdc_scan', nonce: dhdc.nonce })
			.done(function (r) {
				if (!r || !r.success) {
					setStatus('error', dhdc.i18n.scanError || 'Scan failed.');
					return;
				}
				applyScanPayload(r.data);
			})
			.fail(function () {
				setStatus('error', dhdc.i18n.scanError || 'Scan failed.');
			});
	}

	$(function () {
		$('#dhdc-run-scan').on('click', runScan);

		$('#dhdc-filter-results').on('input', function () {
			filterQuery = this.value;
			renderResultsTable();
			updateButtons();
		});

		$('#dhdc-filter-autoload, #dhdc-sort-size').on('change', function () {
			filterAutoload = $('#dhdc-filter-autoload').val() || '';
			sortSize = $('#dhdc-sort-size').val() || '';
			renderResultsTable();
			updateButtons();
		});

		$('#dhdc-download-csv').on('click', downloadResultsCsv);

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

			var before = $.Event('dhdc:before-delete');
			$(document).trigger(before, [items]);
			if (before.isDefaultPrevented()) {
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
				exported: lastExported ? '1' : '0',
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
					lastExported = true;
					$(document).trigger('dhdc:exported', [items]);
					setStatus('done', dhdc.i18n.exported);
				})
				.fail(function () {
					setStatus('error', dhdc.i18n.exportError || 'Export failed.');
				});
		});
	});
})(jQuery);
