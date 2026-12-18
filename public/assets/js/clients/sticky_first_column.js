/**
 * Sticky first column + scroll-linked width squeeze for DataTables.
 * Enabled when body has .mr-listing-sticky-first-col (LISTING_STICKY_FIRST_COLUMN).
 * Used by listings (client_list.js) and client-detail tabs (client_detail.js).
 */
(function (window, $) {
	'use strict';

	var STICKY_COL_MIN_PX = 110;
	var STICKY_COL_SHRINK_SCROLL_PX = 160;

	var stickyEnabled = function () {
		return document.body.classList.contains('mr-listing-sticky-first-col');
	};

	var stickyFirstCells = function (table) {
		return table ? table.querySelectorAll('thead tr > th:first-child, tbody tr > td:first-child') : [];
	};

	var stickyBodyFirstCells = function (table) {
		return table ? table.querySelectorAll('tbody tr > td:first-child') : [];
	};

	var cellFullText = function (cell) {
		return (cell.textContent || '').replace(/\s+/g, ' ').trim();
	};

	var clearOwnedTitle = function (cell) {
		if (cell.dataset.mrStickyTitleOwned) {
			cell.removeAttribute('title');
			delete cell.dataset.mrStickyTitleOwned;
		}
	};

	/** Native title when visually truncated; do not override an existing title. */
	var syncTruncationTitles = function (wrap) {
		var table = wrap && wrap.querySelector('table');
		var cells = stickyBodyFirstCells(table);
		var squeezing = !!(wrap && wrap.classList.contains('mr-sticky-col-squeezing'));
		for (var i = 0; i < cells.length; i++) {
			var cell = cells[i];
			if (!squeezing) {
				clearOwnedTitle(cell);
				continue;
			}
			var truncated = cell.scrollWidth > cell.clientWidth + 1;
			if (!truncated) {
				var label = cell.querySelector('.mr-app-icon-text');
				if (label) {
					truncated = label.scrollWidth > label.clientWidth + 1;
				}
			}
			if (truncated) {
				var full = cellFullText(cell);
				if (full && !cell.getAttribute('title')) {
					cell.setAttribute('title', full);
					cell.dataset.mrStickyTitleOwned = '1';
				}
			} else {
				clearOwnedTitle(cell);
			}
		}
	};

	var paintStickyFirstCol = function (table) {
		if (!stickyEnabled() || !table) {
			return;
		}
		var bodyBg = window.getComputedStyle(document.body).backgroundColor;
		$(table).find('thead tr, tbody tr').each(function () {
			var cell = this.cells && this.cells[0];
			if (!cell) {
				return;
			}
			delete cell.dataset.mrStickyBaseBg;
			var bg = window.getComputedStyle(this).backgroundColor;
			if (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') {
				bg = bodyBg;
			}
			cell.style.backgroundColor = bg;
		});
	};

	var clearStickyColWidths = function (wrap) {
		var table = wrap && wrap.querySelector('table');
		var cells = stickyFirstCells(table);
		wrap.classList.remove('mr-sticky-col-squeezing');
		for (var i = 0; i < cells.length; i++) {
			cells[i].style.width = '';
			cells[i].style.maxWidth = '';
			cells[i].style.minWidth = '';
			clearOwnedTitle(cells[i]);
		}
		wrap._mrStickyNaturalW = 0;
	};

	var applyStickyColSqueeze = function (wrap) {
		if (!wrap || !stickyEnabled()) {
			return;
		}
		var table = wrap.querySelector('table');
		var cells = stickyFirstCells(table);
		if (!cells.length) {
			return;
		}
		var sl = wrap.scrollLeft;
		if (sl <= 0) {
			clearStickyColWidths(wrap);
			return;
		}
		// Capture natural width once, as scrolling begins (still unconstrained).
		if (!wrap._mrStickyNaturalW) {
			var max = 0;
			for (var i = 0; i < cells.length; i++) {
				max = Math.max(max, cells[i].getBoundingClientRect().width);
			}
			wrap._mrStickyNaturalW = Math.max(Math.ceil(max), STICKY_COL_MIN_PX);
		}
		if (wrap._mrStickyNaturalW <= STICKY_COL_MIN_PX) {
			syncTruncationTitles(wrap);
			return;
		}
		var t = Math.min(1, sl / STICKY_COL_SHRINK_SCROLL_PX);
		t = 1 - (1 - t) * (1 - t); // ease-out
		var w = Math.round(wrap._mrStickyNaturalW + (STICKY_COL_MIN_PX - wrap._mrStickyNaturalW) * t);
		wrap.classList.add('mr-sticky-col-squeezing');
		for (var j = 0; j < cells.length; j++) {
			cells[j].style.width = w + 'px';
			cells[j].style.maxWidth = w + 'px';
			cells[j].style.minWidth = w + 'px';
		}
		syncTruncationTitles(wrap);
	};

	var bindStickyColSqueeze = function (wrap) {
		if (!wrap || wrap._mrStickySqueezeBound || !stickyEnabled()) {
			return;
		}
		wrap._mrStickySqueezeBound = true;
		var raf = null;
		wrap.addEventListener('scroll', function () {
			if (raf) {
				return;
			}
			raf = window.requestAnimationFrame(function () {
				raf = null;
				applyStickyColSqueeze(wrap);
			});
		}, { passive: true });
	};

	var ensureResponsiveWrap = function (table) {
		var $table = $(table);
		var wrap = $table.closest('.table-responsive')[0];
		if (wrap) {
			return wrap;
		}
		$table.wrap('<div class="table-responsive" />');
		return $table.parent()[0];
	};

	var attachToTable = function (table) {
		if (!stickyEnabled() || !table) {
			return;
		}
		// Lazy tab tables often omit table-hover; need it so row hover bg exists to copy.
		$(table).addClass('table-hover');
		var wrap = ensureResponsiveWrap(table);
		paintStickyFirstCol(table);
		bindStickyColSqueeze(wrap);
		applyStickyColSqueeze(wrap);
	};

	var stickyRowHoverSelector =
		'body.mr-listing-sticky-first-col .table-responsive > table > tbody > tr';

	window.mr = window.mr || {};
	window.mr.stickyFirstCol = {
		minPx: STICKY_COL_MIN_PX,
		paint: paintStickyFirstCol,
		apply: applyStickyColSqueeze,
		bind: bindStickyColSqueeze,
		attach: attachToTable
	};

	$(document)
		.off('mouseenter.mrStickyCol mouseleave.mrStickyCol')
		.on('mouseenter.mrStickyCol', stickyRowHoverSelector, function () {
			var cell = this.cells && this.cells[0];
			if (!cell) {
				return;
			}
			if (cell.dataset.mrStickyBaseBg === undefined) {
				cell.dataset.mrStickyBaseBg = cell.style.backgroundColor;
			}
			var bg = window.getComputedStyle(this).backgroundColor;
			if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
				cell.style.backgroundColor = bg;
			}
		})
		.on('mouseleave.mrStickyCol', stickyRowHoverSelector, function () {
			var cell = this.cells && this.cells[0];
			if (!cell || cell.dataset.mrStickyBaseBg === undefined) {
				return;
			}
			cell.style.backgroundColor = cell.dataset.mrStickyBaseBg;
			delete cell.dataset.mrStickyBaseBg;
		})
		.on('init.dt.mrStickyCol', function (e, settings) {
			attachToTable(settings && settings.nTable);
		})
		.on('draw.dt.mrStickyCol', function (e, settings) {
			if (!stickyEnabled() || !settings || !settings.nTable) {
				return;
			}
			paintStickyFirstCol(settings.nTable);
			var wrap = $(settings.nTable).closest('.table-responsive')[0];
			if (wrap) {
				applyStickyColSqueeze(wrap);
			}
		});
})(window, jQuery);
