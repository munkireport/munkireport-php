// Summary titles + tables: apply Bootstrap classes as soon as this file runs
// (before appReady). Themes also style bare #summary h4 so first paint is not
// a plain→flex / unstyled-table jump (orphaned "macOS"/"GB"/"core" affixes).
(function() {
	try {
		var nodes = document.querySelectorAll('#summary h4');
		for (var i = 0; i < nodes.length; i++) {
			nodes[i].classList.add('alert', 'alert-info');
		}
		var tables = document.querySelectorAll('#summary table');
		for (var j = 0; j < tables.length; j++) {
			tables[j].classList.add('table', 'table-condensed', 'table-striped');
		}
	} catch (err) {}
})();

// Clear deeplink hide-Summary class once the hash tab is active (do not wait for
// late appReady — sticky class would keep Summary display:none forever).
(function() {
	if (window.mrDeeplinkClearBound) {
		return;
	}
	window.mrDeeplinkClearBound = true;
	var clearDeeplink = function() {
		document.documentElement.classList.remove('mr-client-deeplink');
	};
	$(document).on('shown.bs.tab.mrDeeplinkClear', 'a[data-toggle="tab"]', clearDeeplink);
	$(function() {
		if (typeof loadHash === 'function') {
			loadHash();
		}
		// Only clear if Summary is no longer the visible pane (hash switch worked).
		var sum = document.getElementById('summary');
		if (!sum || !sum.classList.contains('active')) {
			clearDeeplink();
		}
	});
})();

// Bootstrap Tab skips ul.dropdown-menu when clearing siblings, so Show-menu
// items can stack .active (Summary stays on after #tab_* deeplinks). Sync the
// menu from the activated href for every tab show — including title-bar /
// widget links that are not inside .client-tabs. Bound early so the first
// loadHash() is covered (appReady handlers are too late; a second loadHash
// no-ops once the target li is already .active).
// Does not touch lazy-tab loading (that runs on shown.bs.tab separately).
(function() {
	if (window.mrClientTabMenuSyncReady) {
		return;
	}
	window.mrClientTabMenuSyncReady = true;

	var clientTabIdFromHref = function(href) {
		if (!href || href.charAt(0) !== '#') {
			return '';
		}
		var id = href.slice(1);
		// Same whitelist as lazy tabs / Clients::tab — never build selectors from raw href.
		if (!id || !/^[A-Za-z0-9_-]+$/.test(id)) {
			return '';
		}
		return id;
	};

	var syncClientTabMenu = function(href) {
		var id = clientTabIdFromHref(href);
		if (!id) {
			return;
		}
		var want = '#' + id;
		var $menuLink = $('.client-tabs a[data-toggle="tab"]').filter(function() {
			return $(this).attr('href') === want;
		});
		if (!$menuLink.length) {
			return;
		}
		$('.client-tabs li').removeClass('active');
		$menuLink.first().parent().addClass('active');
	};

	// Exposed like mrLoadLazyClientTab for the appReady force-sync fallback.
	window.mrSyncClientTabMenu = syncClientTabMenu;

	$(document).on('show.bs.tab.mrClientTabMenuSync', 'a[data-toggle="tab"]', function(e) {
		var $a = $(e.target).closest('a[data-toggle="tab"]');
		syncClientTabMenu($a.attr('href'));
	});
})();

// ---- Lazy module tabs (Summary stays eager) ----
// Registered at parse time (delegated) so hashchange / in-pane cross-links work
// even before client_detail's appReady runs. Late-appReady matches widget gallery:
// invoke only handlers registered by the inject — never re-trigger document appReady.
(function() {
	if (window.mrLazyClientTabsReady) {
		return;
	}
	window.mrLazyClientTabsReady = true;

	var appReadyFired = false;
	var appReadyLang = null;

	$(document).on('appReady.mrLazyGate', function(e, lang) {
		appReadyFired = true;
		appReadyLang = lang;
	});

	var cspNonceForPage = function() {
		var nonceEl = document.querySelector('script[nonce]');
		return nonceEl ? (nonceEl.nonce || nonceEl.getAttribute('nonce') || '') : '';
	};

	var tabHandlers = function(eventName) {
		var events = ($._data(document, 'events') || {})[eventName] || [];
		var fns = [];
		$.each(events, function(_, handle) {
			if (!handle.namespace) {
				fns.push(handle.handler);
			}
		});
		return fns;
	};

	var tabHandlersAdded = function(before, after) {
		return $.grep(after, function(fn) {
			return $.inArray(fn, before) === -1;
		});
	};

	var runTabHandlers = function(fns, type, ran) {
		var lang = appReadyLang || (window.i18n && i18n.lng && i18n.lng());
		$.each(fns, function(_, fn) {
			if ($.inArray(fn, ran) !== -1) {
				return;
			}
			ran.push(fn);
			try {
				fn.call(document, $.Event(type), lang);
			} catch (err) {
				if (window.console && console.error) {
					console.error(err);
				}
			}
		});
	};

	var extractTabScripts = function(html) {
		var scripts = [];
		var stripped = String(html).replace(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi, function(full, attrs, body) {
			var typeMatch = /\stype\s*=\s*(['"])(.*?)\1/i.exec(attrs);
			var type = typeMatch ? String(typeMatch[2]).toLowerCase() : '';
			// Leave non-JS blocks (templates, JSON) in the HTML — never eval them.
			if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
				return full;
			}
			var srcMatch = /\ssrc\s*=\s*(['"])(.*?)\1/i.exec(attrs);
			scripts.push({
				src: srcMatch ? srcMatch[2] : '',
				code: body
			});
			return '';
		});
		return { html: stripped, scripts: scripts };
	};

	var isSameOriginScriptSrc = function(src) {
		if (!src) {
			return false;
		}
		try {
			var resolved = new URL(src, window.location.href);
			return resolved.origin === window.location.origin;
		} catch (err) {
			return false;
		}
	};

	var runTabScripts = function(scripts) {
		var deferred = $.Deferred();
		var index = 0;
		var cspNonce = cspNonceForPage();

		var next = function() {
			if (index >= scripts.length) {
				deferred.resolve();
				return;
			}
			var script = scripts[index];
			index += 1;
			if (script.src) {
				// Match eager mode: do not put the page nonce on <script src>.
				// Nonce on a cross-origin src would bypass the script-src host allowlist.
				// Same-origin scripts rely on CSP 'self' like the rest of the app.
				if (!isSameOriginScriptSrc(script.src)) {
					deferred.reject(new Error('Blocked cross-origin tab script: ' + script.src));
					return;
				}
				var el = document.createElement('script');
				el.src = script.src;
				el.async = false;
				el.onload = next;
				el.onerror = function() {
					deferred.reject(new Error('Failed to load tab script: ' + script.src));
				};
				document.head.appendChild(el);
				return;
			}
			try {
				if (cspNonce) {
					$.globalEval(script.code, { nonce: cspNonce });
				} else {
					$.globalEval(script.code);
				}
			} catch (err) {
				deferred.reject(err);
				return;
			}
			next();
		};

		next();
		return deferred.promise();
	};

	// Shell panes that only render chrome; sibling "brain" tabs fetch JSON and fill them.
	// Eager MR included every tab so brains always ran; lazy must co-load the brain.
	var MR_LAZY_TAB_NEEDS = {
		'power-tab': ['battery-tab'],
		'temps-tab': ['amps-tab'],
		'fans-tab': ['amps-tab'],
		'smc-tab': ['amps-tab'],
		'processes-tab': ['usage_stats-tab']
	};

	// Summary detail widgets with empty tables that are filled by their module tab
	// scripts (storage_tab → #disk_report_detail, bluetooth_tab → #mr-bluetooth-table,
	// users_tab → #mr-users-table extras, network_tab → MAC/IPv4/DNS/etc. on
	// .machine-hostname, wifi_tab → SSID/BSSID when Active Service is Wi-Fi).
	// Preload those tabs after appReady.
	var MR_SUMMARY_WIDGET_TABS = [
		{ widget: '#disk_report_detail', tab: 'storage-tab' },
		{ widget: '#mr-bluetooth-table', tab: 'bluetooth-tab' },
		{ widget: '#mr-users-table', tab: 'users-tab' },
		{ widget: '.machine-hostname', tab: 'network-tab' },
		{ widget: '.machine-hostname', tab: 'wifi-tab' }
	];

	var SHELL_MSG_SEL = '#temps-msg, #fans-msg, #smc-msg, #power-msg, #processes-msg';

	var pendingLazyLoads = {};

	// Fast tabs finish before this; avoid a flash of "Loading data from server".
	var LAZY_TAB_LOADING_DELAY_MS = 500;

	var resolvedPromise = function() {
		return $.Deferred().resolve().promise();
	};

	var listingLoadingText = function() {
		try {
			if (window.i18n && i18n.t) {
				return i18n.t('listing.loading');
			}
		} catch (err) {}
		return 'Loading data from server';
	};

	var isLazyTabLoadingPlaceholder = function($kids) {
		return $kids.length === 1 && (
			$kids.first().hasClass('mr-lazy-tab-loading')
			|| $kids.first().is('[data-i18n="listing.loading"]')
		);
	};

	var clearLazyTabLoadingTimer = function($pane) {
		var timer = $pane.data('mrLazyLoadingTimer');
		if (timer) {
			clearTimeout(timer);
			$pane.removeData('mrLazyLoadingTimer');
		}
	};

	// Centered in the pane (matches module *-msg). Only after delay so quick
	// fragment responses never show the string.
	var scheduleLazyTabLoadingMsg = function($pane) {
		clearLazyTabLoadingTimer($pane);
		var timer = setTimeout(function() {
			$pane.removeData('mrLazyLoadingTimer');
			if ($pane.data('mrLazyState') !== 'pending') {
				return;
			}
			var $kids = $pane.children();
			if ($kids.length && !isLazyTabLoadingPlaceholder($kids)) {
				return;
			}
			$pane.html(
				'<div class="mr-lazy-tab-loading text-muted text-center" style="padding:48px 15px;" data-i18n="listing.loading"></div>'
			);
			if ($pane.i18n) {
				$pane.i18n();
			}
		}, LAZY_TAB_LOADING_DELAY_MS);
		$pane.data('mrLazyLoadingTimer', timer);
	};

	// Tab fragments ship data-i18n="listing.loading" (and shell msgs set the same
	// string). Fragment AJAX is often fast, so that text was the immediate flash —
	// hide it briefly; if the module clears it before the delay, nothing appears.
	var deferListingLoadingVisibility = function($pane) {
		if (!$pane || !$pane.length) {
			return;
		}
		var prev = $pane.data('mrLazyDeferTimer');
		if (prev) {
			clearTimeout(prev);
		}
		var $els = $pane.find('[data-i18n="listing.loading"], .mr-lazy-tab-loading');
		$pane.find(SHELL_MSG_SEL).each(function() {
			if (isListingLoadingText($(this).text())) {
				$els = $els.add(this);
			}
		});
		$pane.find('td.dataTables_empty').each(function() {
			var $td = $(this);
			if ($td.is('[data-i18n="listing.loading"]') || isListingLoadingText($td.text())) {
				$els = $els.add(this);
			}
		});
		if (!$els.length) {
			$pane.removeData('mrLazyDeferTimer');
			return;
		}
		$els.css('visibility', 'hidden');
		var timer = setTimeout(function() {
			$pane.removeData('mrLazyDeferTimer');
			$els.css('visibility', '');
		}, LAZY_TAB_LOADING_DELAY_MS);
		$pane.data('mrLazyDeferTimer', timer);
	};

	var shellPaneHasData = function($pane) {
		return $pane.find('table tbody tr').length > 0
			|| $pane.find('#processes-table').length > 0
			|| $pane.find('#processes .dataTables_wrapper').length > 0;
	};

	var isListingLoadingText = function(text) {
		var t = $.trim(text || '');
		if (!t) {
			return false;
		}
		return t === listingLoadingText() || /loading data from server/i.test(t);
	};

	// Shell tab views ship data-i18n="listing.loading". i18n() and later body.i18n()
	// keep resurrecting that string after the brain already painted (or cleared) the msg.
	// Own the spinner ourselves: no data-i18n, show only while waiting, clear when data lands.
	var prepareShellMsgs = function($pane, waiting) {
		var $msgs = $pane.find(SHELL_MSG_SEL);
		if (!$msgs.length) {
			return;
		}
		$msgs.removeAttr('data-i18n');
		if (waiting && !shellPaneHasData($pane)) {
			$msgs.text(listingLoadingText());
		} else {
			$msgs.each(function() {
				var $m = $(this);
				if (isListingLoadingText($m.text()) || !$m.text()) {
					$m.empty();
				}
			});
		}
	};

	var clearShellLoadingIfReady = function($pane) {
		if (!$pane || !$pane.length) {
			return;
		}
		var $msgs = $pane.find(SHELL_MSG_SEL);
		if (!$msgs.length) {
			return;
		}
		$msgs.removeAttr('data-i18n');
		if (!shellPaneHasData($pane)) {
			return;
		}
		// Data is on the pane — never leave listing.loading visible.
		$msgs.each(function() {
			var $m = $(this);
			$m.removeData('mrShellWaiting');
			if (isListingLoadingText($m.text()) || !$.trim($m.text())) {
				$m.empty();
			}
		});
	};

	var watchShellPaneForData = function($pane) {
		if (!$pane.length || $pane.data('mrShellWatch')) {
			return;
		}
		$pane.data('mrShellWatch', true);
		if (typeof MutationObserver === 'undefined') {
			return;
		}
		var obs = new MutationObserver(function() {
			if (shellPaneHasData($pane)) {
				clearShellLoadingIfReady($pane);
				obs.disconnect();
				$pane.removeData('mrShellWatch');
			}
		});
		obs.observe($pane[0], { childList: true, subtree: true, characterData: true });
	};

	var dismissShellLoadingText = function($pane) {
		if (!$pane || !$pane.length) {
			return;
		}
		$pane.find(SHELL_MSG_SEL).removeAttr('data-i18n').each(function() {
			var $m = $(this);
			$m.removeData('mrShellWaiting');
			if (isListingLoadingText($m.text())) {
				$m.empty();
			}
		});
	};

	// Brain getJSON finished (ok or error) — never leave a stale listing.loading spinner.
	$(document).on('ajaxComplete.mrLazyShellMsg', function(e, xhr, settings) {
		var url = (settings && settings.url) ? String(settings.url) : '';
		if (url.indexOf('/module/fan_temps/') !== -1) {
			$.each(['#temps-tab', '#fans-tab', '#smc-tab'], function(_, sel) {
				clearShellLoadingIfReady($(sel));
				dismissShellLoadingText($(sel));
			});
		}
		if (url.indexOf('/module/power/') !== -1) {
			clearShellLoadingIfReady($('#power-tab'));
			dismissShellLoadingText($('#power-tab'));
		}
		if (url.indexOf('/module/usage_stats/') !== -1) {
			clearShellLoadingIfReady($('#processes-tab'));
			dismissShellLoadingText($('#processes-tab'));
		}
	});

	var ensureLazyTabDeps = function(tabId) {
		var deps = MR_LAZY_TAB_NEEDS[tabId];
		if (!deps || !deps.length) {
			return resolvedPromise();
		}
		var loads = [];
		$.each(deps, function(_, depId) {
			var $dep = $('#' + depId);
			if ($dep.length && $dep.attr('data-mr-lazy-tab')) {
				loads.push(loadLazyClientTab($dep));
			}
		});
		if (!loads.length) {
			return resolvedPromise();
		}
		return $.when.apply($, loads);
	};

	var loadLazyClientTab = function($pane) {
		if (!$pane.length || !$pane.attr('data-mr-lazy-tab')) {
			return resolvedPromise();
		}

		var tabId = $pane.attr('data-mr-lazy-tab');
		if (!tabId || !/^[A-Za-z0-9_-]+$/.test(tabId)) {
			return resolvedPromise();
		}
		if (typeof serialNumber === 'undefined' || !serialNumber) {
			return resolvedPromise();
		}

		var state = $pane.data('mrLazyState');
		if (state === 'done') {
			// Shell may have been marked done before a brain existed; still ensure deps.
			return ensureLazyTabDeps(tabId);
		}
		if (state === 'pending' && pendingLazyLoads[tabId]) {
			return pendingLazyLoads[tabId];
		}

		var deferred = $.Deferred();
		pendingLazyLoads[tabId] = deferred.promise();

		// Brain tabs (amps/battery/usage_stats) append into empty sibling panes before
		// those shells are lazy-loaded. Keep that data across the chrome inject.
		var $priorData = $();
		var $kids = $pane.children();
		if ($kids.length && !isLazyTabLoadingPlaceholder($kids)) {
			$priorData = $kids.detach();
		}

		$pane.data('mrLazyState', 'pending');
		// Drop Wi-Fi one-shot guards so a retry after error can bind again.
		if (tabId === 'wifi-tab') {
			$pane.removeData('mrWifiTabReady');
			$pane.removeData('mrKnownNetworksJson');
			$(document).off('shown.bs.tab.mrWifiKnownNetworks');
		}
		$pane.empty();
		// Skip spinner when brain already wrote into this shell — chrome inject is brief.
		if (!$priorData.length) {
			scheduleLazyTabLoadingMsg($pane);
		}

		$.ajax({
			url: appUrl + '/clients/tab/' + encodeURIComponent(serialNumber) + '/' + encodeURIComponent(tabId),
			dataType: 'html',
			cache: false
		}).done(function(html, _status, xhr) {
			clearLazyTabLoadingTimer($pane);
			// Reject login pages / error HTML that lack the fragment marker (e.g. if
			// a proxy followed a redirect). Never inject or eval non-tab responses.
			if (!xhr || xhr.getResponseHeader('X-MR-Tab-Fragment') !== '1') {
				$pane.data('mrLazyState', '');
				delete pendingLazyLoads[tabId];
				$pane.html('<div class="alert alert-danger">Could not load this tab.</div>');
				deferred.reject();
				return;
			}
			var parts = extractTabScripts(html);
			var beforeReady = tabHandlers('appReady');
			var beforeUpdate = tabHandlers('appUpdate');
			$pane.html(parts.html);
			if ($priorData.length) {
				$pane.append($priorData);
			}
			// Match the eager client_detail pass: tables exist only after inject.
			$pane.find('table').addClass('table table-condensed table-striped');
			// Shell msgs: strip data-i18n BEFORE pane i18n so listing.loading cannot stick.
			if (MR_LAZY_TAB_NEEDS[tabId]) {
				$pane.find(SHELL_MSG_SEL).removeAttr('data-i18n');
			}
			if ($pane.i18n) {
				$pane.i18n();
			}
			if (MR_LAZY_TAB_NEEDS[tabId]) {
				var waiting = !($priorData.length || shellPaneHasData($pane));
				prepareShellMsgs($pane, waiting);
				if (waiting) {
					$pane.find(SHELL_MSG_SEL).data('mrShellWaiting', true);
					watchShellPaneForData($pane);
				} else {
					$pane.find(SHELL_MSG_SEL).data('mrShellWaiting', false);
					clearShellLoadingIfReady($pane);
				}
			}
			deferListingLoadingVisibility($pane);
			if (typeof initVisibleTooltips === 'function') {
				initVisibleTooltips($pane);
			}
			// Capture before eval: handlers registered after document appReady missed
			// the event and need late-invoke. If appReady fires after registration,
			// those handlers already ran — late-invoke would double-fetch.
			//
			// Deep-link race: tab starts before appReady, then external <script src>
			// loads (e.g. Mosyle exclude_groups_js + mosyle.js) delay the inline
			// appReady binder. Document appReady can fire in that gap; skipping
			// late-invoke then leaves the tab stuck on "Loading…". Snapshot
			// handlers at the real event and only invoke those registered after it.
			var readyBeforeScripts = appReadyFired;
			var handlersAtRealReady = null;
			// Named handler so .off removes only this load — parallel lazy tabs
			// (Summary preload + deep-link) must not clear each other's capture.
			var captureHandlersAtReady = function() {
				handlersAtRealReady = tabHandlers('appReady');
			};
			if (!readyBeforeScripts) {
				$(document).on('appReady.mrLazyTabScripts', captureHandlersAtReady);
			}
			runTabScripts(parts.scripts).always(function() {
				$(document).off('appReady.mrLazyTabScripts', captureHandlersAtReady);
			}).done(function() {
				// If document appReady has not fired yet, leave new handlers for
				// the real event (late-invoke here would double-fetch on appReady).
				if (appReadyFired) {
					var ran = [];
					// Same order as widget gallery: appUpdate → appReady → appUpdate
					runTabHandlers(tabHandlersAdded(beforeUpdate, tabHandlers('appUpdate')), 'appUpdate', ran);
					if (readyBeforeScripts) {
						// Page already ready — every new handler missed appReady.
						runTabHandlers(tabHandlersAdded(beforeReady, tabHandlers('appReady')), 'appReady', ran);
					} else if (handlersAtRealReady) {
						// appReady fired while scripts were loading — only handlers
						// registered after that event (typically the final inline)
						// missed it.
						runTabHandlers(tabHandlersAdded(handlersAtRealReady, tabHandlers('appReady')), 'appReady', ran);
					} else {
						// Capture listener missed a same-tick race; safer to invoke
						// than leave the tab empty (tab handlers should be idempotent).
						runTabHandlers(tabHandlersAdded(beforeReady, tabHandlers('appReady')), 'appReady', ran);
					}
					runTabHandlers(tabHandlersAdded(beforeUpdate, tabHandlers('appUpdate')), 'appUpdate', ran);
				}
				// Tabs that build tables in appReady (DataTables, etc.)
				$pane.find('table').addClass('table table-condensed table-striped');
				// Handlers may inject more listing.loading rows — defer those too.
				deferListingLoadingVisibility($pane);
				if (typeof initVisibleTooltips === 'function') {
					initVisibleTooltips($pane);
				}
				ensureLazyTabDeps(tabId).always(function() {
					if (MR_LAZY_TAB_NEEDS[tabId]) {
						// usage_stats may have run before Processes chrome existed; shell
						// appReady also runs before co-load finishes — paint from cache now.
						if (tabId === 'processes-tab'
							&& !shellPaneHasData($pane)
							&& typeof window.mrPaintUsageStatsProcesses === 'function') {
							try {
								window.mrPaintUsageStatsProcesses();
							} catch (err) {
								if (window.console && console.error) {
									console.error(err);
								}
							}
						}
						clearShellLoadingIfReady($pane);
						watchShellPaneForData($pane);
					}
					$pane.data('mrLazyState', 'done');
					delete pendingLazyLoads[tabId];
					deferred.resolve();
				});
			}).fail(function(err) {
				clearLazyTabLoadingTimer($pane);
				if (window.console && console.error) {
					console.error(err);
				}
				$pane.data('mrLazyState', '');
				delete pendingLazyLoads[tabId];
				$pane.html('<div class="alert alert-danger">Could not load this tab.</div>');
				deferred.reject(err);
			});
		}).fail(function() {
			clearLazyTabLoadingTimer($pane);
			$pane.data('mrLazyState', '');
			delete pendingLazyLoads[tabId];
			$pane.html('<div class="alert alert-danger">Could not load this tab.</div>');
			deferred.reject();
		});

		return deferred.promise();
	};

	var tabHrefFromEvent = function(e) {
		var $a = $(e.target).closest('a[data-toggle="tab"]');
		var href = $a.attr('href');
		if (href && href.charAt(0) === '#') {
			return href;
		}
		return '';
	};

	// Document delegation: covers Show menu, widget arrows, and links injected
	// inside lazy panes (Storage ↔ Disk Usage, Client Issues, etc.).
	$(document).on('shown.bs.tab.mrLazyTab', 'a[data-toggle="tab"]', function(e) {
		var href = tabHrefFromEvent(e);
		if (href) {
			loadLazyClientTab($(href));
		}
	});

	// Same-tab retry: Bootstrap does not re-fire shown.bs.tab for the active tab.
	$(document).on('click.mrLazyTabRetry', 'a[data-toggle="tab"]', function(e) {
		var href = tabHrefFromEvent(e);
		if (!href) {
			return;
		}
		var $pane = $(href);
		if (!$pane.attr('data-mr-lazy-tab')) {
			return;
		}
		if ($pane.data('mrLazyState') === 'pending' || $pane.data('mrLazyState') === 'done') {
			return;
		}
		// Empty or previous error — allow another fetch without leaving the tab.
		if (!$pane.children().length || $pane.find('.alert-danger').length) {
			loadLazyClientTab($pane);
		}
	});

	var preloadSummaryWidgetTabs = function() {
		$.each(MR_SUMMARY_WIDGET_TABS, function(_, item) {
			if (!$(item.widget).length) {
				return;
			}
			var $pane = $('#' + item.tab);
			if ($pane.length && $pane.attr('data-mr-lazy-tab')) {
				loadLazyClientTab($pane);
			}
		});
	};

	// After document appReady (and mrLazyGate) so late-invoke of tab handlers works.
	$(document).on('appReady.mrLazySummaryTabs', function() {
		setTimeout(preloadSummaryWidgetTabs, 0);
	});

	// Expose for Show-menu badges IIFE (must survive early-return if this file loads twice).
	window.mrLoadLazyClientTab = loadLazyClientTab;
	window.mrPendingLazyLoads = pendingLazyLoads;
	window.mrSummaryWidgetTabs = MR_SUMMARY_WIDGET_TABS;
})();

$(document).on('appReady', function(e, lang) {

	// ------------------------ Datatables defaults
	$.extend( true, $.fn.dataTable.defaults, {
		dom: "<'row'<'col-xs-6 col-md-8'l r><'col-xs-6 col-md-4'f>>t<'row'<'col-sm-6'i><'col-sm-6'p>>",
		stateSave: true,
		processing: true,
		serverSide: false,
		stateSaveCallback: function (oSettings, oData) {
		    state( oSettings.sTableId, oData);
		},
		stateLoadCallback: function (oSettings) {
		    return state(oSettings.sTableId);
		},
        language: {
        	url: baseUrl + "assets/locales/dataTables/"+lang+".json"
        },
		initComplete: function(oSettings, json) {

			// Save the parent
		 	var outer = $(this).parent();

			// Wrap table in responsive div
			$(this).wrap('<div class="table-responsive" />');


		  // Customize search box (add clear search field button)
		  placeholder = $(outer).find('.dataTables_filter label').contents().filter(function() {return this.nodeType === 3;}).text();
		  $(outer).find('.dataTables_filter label').addClass('input-group').contents().filter(function(){
		    return this.nodeType === 3;
		  }).remove();
		  $(outer).find('.dataTables_filter input').addClass('form-control input-sm')
		  	.attr('placeholder', placeholder)
		  	.after($('<span style="cursor: pointer; color: #999" class="input-group-addon"><i class="fa fa-times"></i></span>')
		  	.click(function(e){

		  		// Erase and trigger datatables filter
		  		$(outer).find('.dataTables_filter input').val('');
		  		$(outer).find('table').dataTable().fnFilter('');

		  	}));

		  // Customize select
		  $(outer).find('select').addClass('form-control input-sm');

		},
        drawCallback: function( oSettings ) {
			$('#total-count').text(oSettings.fnRecordsTotal());

		},
		language: {
		 processing: ' <i class="fa fa-refresh fa fa-spin"></i>'
		}
	});

	// Modify lengthmenu
	$.fn.dataTable.defaults.lengthMenu = [[10,25,50,100,-1], [10,25,50,100,i18n.t("all")]];

	// -------------------------------- end datatables

	// Set table classes
	$('table').addClass('table table-condensed table-striped');

	// Set h4 classes on headings
	$('#summary h4').addClass('alert alert-info');

	// Fix for using a regular dropdown for tabs
	$('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {

		// Remove 'active' class from all li's
		$(e.target).closest('ul').children().removeClass('active');

		// Add 'active' to current li
		$(e.target).parent().addClass('active');

	});

	// Get client data
	$.getJSON( appUrl + '/clients/get_data/' + serialNumber, function( data ) {

		machineData = data[0];

		// Set computer name value and title
		$('.mr-computer_name_input')
			.val(machineData.computer_name)
			.attr('title', machineData.computer_name)
			.data('placement', 'bottom')
			.tooltip();

		// Add computername to pagetitle
		var title = $('title').text();
		$('title').text(machineData.computer_name + ' | ' + title)

		// Set tooltips
		$( "time" ).each(function( index ) {
				$(this).tooltip().css('cursor', 'pointer');
		});
		
		var username = 'admin';
		if($('nav i.fa-user')[0]){
			username=$('nav i.fa-user')[0].nextSibling.nodeValue.trim();
		}

		// Remote control links
		$.getJSON( appUrl + '/clients/get_links', function( links ) {
			$.each(links, function(prop, val){
				$('#client_links').append($('<li>')
					.append($('<a>')
						.attr('href', (
							val.replace(/%s/, machineData.remote_ip)
							.replace(/%remote_ip/, machineData.remote_ip)
							.replace(/%u/, username)
							.replace(/%network_ip_v4/, machineData.ipv4ip)
							.replace(/%network_ip_v6/, machineData.ipv6ip)))
						.text(i18n.t('remote_control')+' ('+prop+')'))
				)
			});
		});

		// get archive status
		var getArchiveStatus = function(){
			return $
		}
		//set archive status
		var setArchiveStatus = function(status){
			if(status == 1){
				$('#archive_button span').text(i18n.t('unarchive'));
			}else{
				$('#archive_button span').text(i18n.t('archive'));
			}
		}

		setArchiveStatus(machineData.status);

		$('#archive_button').data('status', machineData.status)
			.click(function(){
				var status = $('#archive_button').data('status') == 1 ? 0 : 1;
				var settings = { status: status}
				$.post(appUrl + '/archiver/update_status/' + serialNumber, settings, function(){
					// Change button text
					setArchiveStatus(status);
					// store new status
					$('#archive_button').data('status', status)
					// Update all
					$(document).trigger('appUpdate');
				})
			});
	});


	// ------------------------------------ Hotkeys
	// Use arrows to switch between tabs in client view

	$(document).bind('keydown', 'right', function(){

		var activeTab = $('.client-tabs').find('li.active')
		if(activeTab.length < 1){
			activeTab = $('.client-tabs li:first');
		}
		var nextTab = activeTab.next('li:not(.divider)')
		if(nextTab.length < 1){
			nextTab = $('.client-tabs li:first');
		}

		$(nextTab).find('a').click();
		return true;
	});

	$(document).bind('keydown', 'left', function(){

		var activeTab = $('.client-tabs').find('li.active')
		if(activeTab.length < 1){
			activeTab = $('.client-tabs li:first');
		}
		var prevTab = activeTab.prev('li:not(.divider)')
		if(prevTab.length < 1){
			prevTab = $('.client-tabs li:not(.divider):last');
		}

		$(prevTab).find('a').click();
		return true;
	});

	// ------------------------------------ End Hotkeys


	loadHash();

	// Update hash when changing tab
	$('a[data-toggle="tab"]').on('shown.bs.tab', updateHash);


});
