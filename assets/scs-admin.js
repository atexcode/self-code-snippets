(function ($) {
	'use strict';

	function toggleFields(type) {
		if (type === 'php') {
			$('.scs-field-hook').show();
			$('.scs-field-location').hide();
		} else {
			$('.scs-field-hook').hide();
			$('.scs-field-location').show();
		}
	}

	function toggleCustomHook() {
		var hook = $('#scs_hook').val();
		if (hook === 'custom') {
			$('#scs_custom_hook').show();
		} else {
			$('#scs_custom_hook').hide();
		}
	}

	function toggleCustomLocation() {
		var location = $('#scs_location').val();
		if (location === 'custom') {
			$('#scs_custom_location').show();
		} else {
			$('#scs_custom_location').hide();
		}
	}

	function toggleConditionFields() {
		var condition = $('#scs_condition_type').val();
		if (condition === 'page') {
			$('#scs_page_id').show();
			$('#scs_custom_slug').hide();
			loadPages();
		} else if (condition === 'slug') {
			$('#scs_page_id').hide();
			$('#scs_custom_slug').show();
		} else {
			$('#scs_page_id').hide();
			$('#scs_custom_slug').hide();
		}
	}

	var pagesLoaded = false;
	function loadPages() {
		if (pagesLoaded) {
			return;
		}
		pagesLoaded = true;
	$.ajax({
		url: SCSAdmin.ajaxUrl,
		method: 'POST',
		data: {
			action: 'scs_fetch_pages',
			nonce: SCSAdmin.nonce,
		},
	}).done(function (response) {
		var parsed = parseJsonResponse(response);
		response = parsed || response;
		if (!response || !response.success) {
			pagesLoaded = false;
			return;
		}
		var $select = $('#scs_page_id');
		$select.empty();
			$select.append('<option value="">Select a page</option>');
			var selectedId = $select.data('selected');
			$.each(response.data.pages, function (_, page) {
				var selected = selectedId && Number(selectedId) === Number(page.id) ? ' selected' : '';
				$select.append('<option value="' + page.id + '"' + selected + '>' + page.label + '</option>');
			});
	}).fail(function (jqXHR) {
		var fallback = parseJsonResponse(jqXHR && jqXHR.responseText);
		if (fallback && fallback.success) {
			var $select = $('#scs_page_id');
			$select.empty();
			$select.append('<option value="">Select a page</option>');
			var selectedId = $select.data('selected');
			$.each(fallback.data.pages, function (_, page) {
				var selected = selectedId && Number(selectedId) === Number(page.id) ? ' selected' : '';
				$select.append('<option value="' + page.id + '"' + selected + '>' + page.label + '</option>');
			});
			return;
		}
		pagesLoaded = false;
	});
}

	function updateEditorMode(editor, type) {
		if (!editor || !SCSAdmin || !SCSAdmin.modes) {
			return;
		}
		var mode = SCSAdmin.modes[type] || 'text/html';
		editor.codemirror.setOption('mode', mode);
	}

	$(function () {
		var $loader = $('#scs-loader');

		function showLoader() {
			if ($loader.length) {
				$loader.addClass('is-active').attr('aria-hidden', 'false');
			}
		}

		function hideLoader() {
			if ($loader.length) {
				$loader.removeClass('is-active').attr('aria-hidden', 'true');
			}
		}

		function showNotice(type, message) {
			if (!message) {
				return;
			}
			var $notices = $('.scs-notices');
			if (!$notices.length) {
				return;
			}
			var noticeClass = type === 'error' ? 'notice-error' : 'notice-success';
			var $notice = $('<div class="notice is-dismissible scs-notice"><p></p></div>');
			$notice.addClass(noticeClass);
			$notice.find('p').text(message);
			$notices.prepend($notice);
			setTimeout(function () {
				$notice.fadeOut(200, function () {
					$notice.remove();
				});
			}, 6000);
		}

		function parseJsonResponse(raw) {
			if (!raw) {
				return null;
			}
			if (typeof raw === 'object') {
				return raw;
			}
			if (typeof raw !== 'string') {
				return null;
			}
			var start = raw.indexOf('{');
			var end = raw.lastIndexOf('}');
			if (start === -1 || end === -1 || end <= start) {
				return null;
			}
			try {
				return JSON.parse(raw.slice(start, end + 1));
			} catch (error) {
				return null;
			}
		}

		function applyToggleSuccess(response, $input) {
			if (response.data && response.data.rowHtml) {
				var $row = $input.closest('tr');
				$row.replaceWith($(response.data.rowHtml));
			}
			if (response.data && response.data.stats) {
				$('.scs-stats .scs-card').eq(0).find('span').text(response.data.stats.total);
				$('.scs-stats .scs-card').eq(1).find('span').text(response.data.stats.active);
			}
			showNotice('success', response.data && response.data.message ? response.data.message : 'Snippet status updated.');
		}

		function fetchSnippets(page) {
			var $form = $('#scs-filter-form');
			if (!$form.length) {
				return;
			}
			var search = $form.find('.scs-search').val() || '';
			var sort = $form.find('.scs-sort').val() || 'date_desc';
			var currentPage = page || 1;
			updateClearFilters();

			showLoader();
	$.ajax({
		url: SCSAdmin.ajaxUrl,
		method: 'POST',
		data: {
			action: 'scs_fetch_snippets',
			nonce: SCSAdmin.nonce,
			search: search,
			sort: sort,
			page: currentPage,
		},
	}).done(function (response) {
		var parsed = parseJsonResponse(response);
		response = parsed || response;
		if (!response || !response.success) {
			showNotice('error', response && response.data ? response.data.message : 'Unable to load snippets.');
			return;
		}
		$('#scs-snippets-body').html(response.data.rowsHtml);
		$('.scs-pagination').remove();
		if (response.data.paginationHtml) {
			$('.scs-table-wrap').after(response.data.paginationHtml);
		}
	}).fail(function (jqXHR) {
		var fallback = parseJsonResponse(jqXHR && jqXHR.responseText);
		if (fallback && fallback.success) {
			$('#scs-snippets-body').html(fallback.data.rowsHtml);
			$('.scs-pagination').remove();
			if (fallback.data.paginationHtml) {
				$('.scs-table-wrap').after(fallback.data.paginationHtml);
			}
			return;
		}
		showNotice('error', 'Unable to load snippets.');
	}).always(function () {
		hideLoader();
	});
}

		var type = $('#scs_type').val();
		toggleFields(type);
		toggleCustomHook();
		toggleCustomLocation();
		toggleConditionFields();

		$('#scs_type').on('change', function () {
			type = $(this).val();
			toggleFields(type);
			updateEditorMode(window.scsEditor, type);
		});

		$('#scs_hook').on('change', toggleCustomHook);
		$('#scs_location').on('change', toggleCustomLocation);
		$('#scs_condition_type').on('change', toggleConditionFields);

		if (SCSAdmin && SCSAdmin.codeEditor && $('#scs_code').length) {
			window.scsEditor = wp.codeEditor.initialize($('#scs_code'), SCSAdmin.codeEditor);
			updateEditorMode(window.scsEditor, type);
		}

		function updateClearFilters() {
			var $form = $('#scs-filter-form');
			if (!$form.length) {
				return;
			}
			var hasSearch = ($form.find('.scs-search').val() || '').trim().length > 0;
			var sort = $form.find('.scs-sort').val() || 'date_desc';
			var show = hasSearch || sort !== 'date_desc';
			$form.find('.scs-clear-filters').toggleClass('is-hidden', !show);
		}

		var deleteTargetId = null;
		var $modal = $('#scs-delete-modal');

		function openModal(id) {
			deleteTargetId = id;
			$modal.addClass('is-open').attr('aria-hidden', 'false');
		}

		function closeModal() {
			deleteTargetId = null;
			$modal.removeClass('is-open').attr('aria-hidden', 'true');
		}

		$(document).on('click', '.scs-delete', function () {
			var id = $(this).data('snippet-id');
			if (id) {
				openModal(id);
			}
		});

		$(document).on('click', '[data-scs-close]', function () {
			closeModal();
		});

		$(document).on('click', '.scs-confirm-delete', function () {
			if (!deleteTargetId) {
				return;
			}

			showLoader();
	$.ajax({
		url: SCSAdmin.ajaxUrl,
		method: 'POST',
		data: {
			action: 'scs_delete_snippet',
			nonce: SCSAdmin.nonce,
			snippetId: deleteTargetId,
		},
	}).done(function (response) {
		var parsed = parseJsonResponse(response);
		response = parsed || response;
		if (!response || !response.success) {
			showNotice('error', response && response.data ? response.data.message : 'Unable to delete snippet.');
			return;
		}

				$('[data-snippet-id="' + deleteTargetId + '"]').remove();
				$('.scs-stats .scs-card').eq(0).find('span').text(response.data.stats.total);
				$('.scs-stats .scs-card').eq(1).find('span').text(response.data.stats.active);
				showNotice('success', response.data.message || 'Snippet deleted.');
				closeModal();
	}).fail(function (jqXHR) {
		var fallback = parseJsonResponse(jqXHR && jqXHR.responseText);
		if (fallback && fallback.success) {
			$('[data-snippet-id="' + deleteTargetId + '"]').remove();
			$('.scs-stats .scs-card').eq(0).find('span').text(fallback.data.stats.total);
			$('.scs-stats .scs-card').eq(1).find('span').text(fallback.data.stats.active);
			showNotice('success', fallback.data.message || 'Snippet deleted.');
			closeModal();
			return;
		}
		showNotice('error', 'Unable to delete snippet.');
	}).always(function () {
		hideLoader();
	});
});

		$(document).on('change', '.scs-toggle-input', function () {
			var id = $(this).data('snippet-id');
			var $input = $(this);
			var wasChecked = $input.prop('checked');
			if (!id) {
				return;
			}

			showLoader();
			$.ajax({
				url: SCSAdmin.ajaxUrl,
				method: 'POST',
				dataType: 'json',
				data: {
					action: 'scs_toggle_snippet',
					nonce: SCSAdmin.nonce,
					snippetId: id,
				},
			}).done(function (response) {
				var parsed = parseJsonResponse(response);
				response = parsed || response;
				if (!response || !response.success) {
					$input.prop('checked', !wasChecked);
					showNotice('error', response && response.data ? response.data.message : 'Unable to update snippet.');
					return;
				}
				applyToggleSuccess(response, $input);
			}).fail(function (jqXHR) {
				var fallback = parseJsonResponse(jqXHR && jqXHR.responseText);
				if (fallback && fallback.success) {
					applyToggleSuccess(fallback, $input);
					return;
				}
				$input.prop('checked', !wasChecked);
				showNotice('error', 'Unable to update snippet.');
			}).always(function () {
				hideLoader();
			});
		});

		$('.scs-editor form').on('submit', function (event) {
			event.preventDefault();
			var $form = $(this);
			var formData = new FormData($form.get(0));
			formData.append('action', 'scs_save_snippet');
			formData.append('nonce', SCSAdmin.nonce);

			showLoader();
	$.ajax({
		url: SCSAdmin.ajaxUrl,
		method: 'POST',
		data: formData,
		processData: false,
		contentType: false,
	}).done(function (response) {
		var parsed = parseJsonResponse(response);
		response = parsed || response;
		if (!response || !response.success) {
			showNotice('error', response && response.data ? response.data.message : 'Unable to save snippet.');
			return;
		}

				var data = response.data;
				var row = $(data.rowHtml);
				var existing = $('#scs-snippets-body').find('[data-snippet-id="' + data.snippetId + '"]');
				if (existing.length) {
					existing.replaceWith(row);
				} else {
					$('#scs-snippets-body').prepend(row);
				}

				$('.scs-stats .scs-card').eq(0).find('span').text(data.stats.total);
				$('.scs-stats .scs-card').eq(1).find('span').text(data.stats.active);

				showNotice('success', data.message);
	}).fail(function (jqXHR) {
		var fallback = parseJsonResponse(jqXHR && jqXHR.responseText);
		if (fallback && fallback.success) {
			var data = fallback.data;
			var row = $(data.rowHtml);
			var existing = $('#scs-snippets-body').find('[data-snippet-id="' + data.snippetId + '"]');
			if (existing.length) {
				existing.replaceWith(row);
			} else {
				$('#scs-snippets-body').prepend(row);
			}

			$('.scs-stats .scs-card').eq(0).find('span').text(data.stats.total);
			$('.scs-stats .scs-card').eq(1).find('span').text(data.stats.active);
			showNotice('success', data.message);
			return;
		}
		showNotice('error', 'Unable to save snippet.');
	}).always(function () {
		hideLoader();
	});
});

		$(document).on('submit', '#scs-filter-form', function (event) {
			event.preventDefault();
			updateClearFilters();
			fetchSnippets(1);
		});

		$(document).on('change', '.scs-sort', function () {
			updateClearFilters();
			fetchSnippets(1);
		});

		$(document).on('input', '.scs-search', function () {
			updateClearFilters();
		});

		$(document).on('click', '.scs-pagination a', function (event) {
			var href = $(this).attr('href');
			var pageMatch = href && href.match(/scs_page=([0-9]+)/);
			if (pageMatch) {
				event.preventDefault();
				fetchSnippets(parseInt(pageMatch[1], 10));
			}
		});
	});
})(jQuery);
