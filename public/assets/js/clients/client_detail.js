// ---- Show-menu badges (prefetch after Summary widget tabs; also on Show open) ----
(function() {
	if (window.mrTabBadgesReady) {
		return;
	}
	window.mrTabBadgesReady = true;

	var mrTabBadgesCache = null;
	var mrTabBadgesCacheSerial = null;
	var mrTabBadgesInflight = null;
	var mrTabBadgesLeftoversStarted = false;
	var mrTabBadgesPrefetchStarted = false;

	var resolvedPromise = function() {
		return $.Deferred().resolve().promise();
	};

	var isBadgePlaceholder = function($el) {
		if (!$el || !$el.length) {
			return false;
		}
		var t = $.trim($el.text());
		// Soft-fail "?" without from-tab stays recoverable even if prefetch set applied.
		if (t === '?' && $el.attr('data-mr-badge-from-tab') !== '1') {
			return true;
		}
		// Tab/aggregate-owned real values are never placeholders.
		if ($el.attr('data-mr-badge-applied') === '1' || $el.attr('data-mr-badge-from-tab') === '1') {
			return false;
		}
		// Empty / ellipsis = still waiting for a real value.
		if (t === '' || t === '…' || t === '...') {
			return true;
		}
		// Legacy shell digit "0" only while still pending — a tab-written "0" is real.
		if ($el.attr('data-mr-badge-pending') === '1' && t === '0') {
			return true;
		}
		return false;
	};

	var BADGE_STATUS_CLASSES = 'alert-success alert-warning alert-danger alert-info';

	// Tabs often .text() without a status class — neutral counts get alert-info.
	// Skip when the tab already claimed ownership (may intentionally omit a class).
	var ensureBadgeStatusClass = function($el) {
		if (!$el || !$el.length) {
			return;
		}
		if ($el.attr('data-mr-badge-from-tab') === '1') {
			return;
		}
		if ($.trim($el.text()) === '') {
			return;
		}
		if (!$el.is('.alert-success, .alert-warning, .alert-danger, .alert-info')) {
			$el.addClass('alert-info');
		}
	};

	// Summary-preloaded tabs often .text() without .show(). Only unstick pending
	// shell badges — do not undo intentional .hide() (e.g. battery on desktop).
	var revealTabWrittenBadge = function($el) {
		if (!$el || !$el.length) {
			return;
		}
		if ($.trim($el.text()) === '') {
			return;
		}
		// Tab claimed ownership and hid — never resurrect (battery / healthy SMART).
		if ($el.attr('data-mr-badge-from-tab') === '1' && $el[0].style.display === 'none') {
			return;
		}
		if ($el.attr('data-mr-badge-pending') === '1' && $el[0].style.display === 'none') {
			$el[0].style.display = '';
		}
		if ($el[0].style.display === 'none') {
			return;
		}
		ensureBadgeStatusClass($el);
	};

	var applyTabBadgeEntry = function($el, entry) {
		if (!$el.length || !entry || typeof entry !== 'object') {
			return;
		}
		// Summary-preloaded tabs already wrote the badge — never overwrite text/class.
		if (!isBadgePlaceholder($el)) {
			$el.removeAttr('data-mr-badge-pending');
			revealTabWrittenBadge($el);
			return;
		}
		var text = entry.text != null ? String(entry.text) : '';
		if (entry.i18n && window.i18n && i18n.t && text) {
			try {
				text = i18n.t(text);
			} catch (err) {}
		}
		$el.removeClass(BADGE_STATUS_CLASSES);
		var cls = (entry.class && /^(alert-success|alert-warning|alert-danger|alert-info)$/.test(entry.class))
			? entry.class
			: '';
		// Visible values always carry a status class (neutral → alert-info).
		if (!cls && text !== '' && !entry.hidden) {
			cls = 'alert-info';
		}
		if (cls) {
			$el.addClass(cls);
		}
		if (entry.title) {
			// setAttribute escapes quotes; titles are empty today (defensive).
			$el[0].setAttribute('title', String(entry.title));
		}
		$el.text(text);
		// Match pre-lazy UX: no empty pill. Hide when no value, literal "0", or hidden.
		if (entry.hidden || text === '' || text === '0') {
			$el.empty();
			$el.hide();
		} else {
			// Clear inline display so .badge.alert-* { display: inline-block } wins
			// (jQuery .show() can force display:block on spans).
			$el.css('display', '');
		}
		$el.removeAttr('data-mr-badge-pending');
		$el.attr('data-mr-badge-applied', '1');
	};

	var waitSummaryPreloads = function() {
		var collect = function() {
			var defs = [];
			var seen = {};
			var tabs = window.mrSummaryWidgetTabs || [];
			var pending = window.mrPendingLazyLoads || {};
			$.each(tabs, function(_, item) {
				if (seen[item.tab]) {
					return;
				}
				seen[item.tab] = true;
				if (pending[item.tab]) {
					defs.push(pending[item.tab]);
				}
			});
			if (!defs.length) {
				return resolvedPromise();
			}
			return $.when.apply($, defs);
		};
		// Summary preload is scheduled on appReady via setTimeout(0); wait one tick
		// so pendingLazyLoads is populated before we join those promises.
		var deferred = $.Deferred();
		setTimeout(function() {
			collect().always(function() {
				deferred.resolve();
			});
		}, 0);
		return deferred.promise();
	};

	var startLeftoverBadgeTabs = function(coveredMap) {
		if (mrTabBadgesLeftoversStarted) {
			return;
		}
		mrTabBadgesLeftoversStarted = true;
		var loadTab = window.mrLoadLazyClientTab;
		if (typeof loadTab !== 'function') {
			return;
		}
		var skipPanes = {};
		$.each(window.mrSummaryWidgetTabs || [], function(_, item) {
			skipPanes[item.tab] = true;
		});
		var queue = [];
		$('ul.client-tabs a[href^="#"]').each(function() {
			var href = $(this).attr('href');
			if (!href || href.length < 2) {
				return;
			}
			var paneId = href.substring(1);
			if (skipPanes[paneId]) {
				return;
			}
			var $badge = $(this).find('span.badge[id]');
			if (!$badge.length) {
				return;
			}
			var bid = $badge.attr('id');
			if (!bid || !/^[A-Za-z0-9_-]+$/.test(bid)) {
				return;
			}
			if (coveredMap[bid]) {
				return;
			}
			if (!isBadgePlaceholder($badge)) {
				return;
			}
			var $pane = $('#' + paneId);
			if ($pane.length && $pane.attr('data-mr-lazy-tab')) {
				queue.push($pane);
			}
		});
		var idx = 0;
		var workers = 0;
		var maxWorkers = 2;
		var pump = function() {
			while (workers < maxWorkers && idx < queue.length) {
				(function($pane) {
					workers += 1;
					$.when(loadTab($pane)).always(function() {
						workers -= 1;
						pump();
					});
				})(queue[idx]);
				idx += 1;
			}
		};
		waitSummaryPreloads().always(function() {
			pump();
		});
	};

	var fetchTabBadges = function() {
		if (typeof serialNumber === 'undefined' || !serialNumber) {
			return $.Deferred().reject().promise();
		}
		// Bust cache when navigating to another serial in the same page shell.
		if (mrTabBadgesCacheSerial && mrTabBadgesCacheSerial !== serialNumber) {
			mrTabBadgesCache = null;
			mrTabBadgesInflight = null;
			mrTabBadgesLeftoversStarted = false;
			mrTabBadgesPrefetchStarted = false;
		}
		if (mrTabBadgesCache && mrTabBadgesCacheSerial === serialNumber) {
			return $.Deferred().resolve(mrTabBadgesCache).promise();
		}
		if (mrTabBadgesInflight) {
			return mrTabBadgesInflight;
		}
		var deferred = $.Deferred();
		mrTabBadgesInflight = deferred.promise();
		var fetchSerial = serialNumber;
		$.ajax({
			url: appUrl + '/module/machine/get_tab_badges/' + encodeURIComponent(fetchSerial),
			dataType: 'json',
			cache: false
		}).done(function(data) {
			if (!data || typeof data !== 'object' || data.error) {
				mrTabBadgesInflight = null;
				deferred.reject(data);
				return;
			}
			mrTabBadgesCache = data;
			mrTabBadgesCacheSerial = fetchSerial;
			mrTabBadgesInflight = null;
			deferred.resolve(data);
		}).fail(function() {
			mrTabBadgesInflight = null;
			deferred.reject();
		});
		return deferred.promise();
	};

	var applyTabBadgesPayload = function(data) {
		var covered = {};
		if (data.covered && $.isArray(data.covered)) {
			$.each(data.covered, function(_, id) {
				covered[id] = true;
			});
		}
		$('ul.client-tabs span.badge[id]').each(function() {
			var $el = $(this);
			var id = $el.attr('id');
			if (id && !isBadgePlaceholder($el)) {
				covered[id] = true;
			}
		});
		$.each(data, function(id, entry) {
			if (id === 'covered' || id === 'error') {
				return;
			}
			if (!entry || typeof entry !== 'object') {
				return;
			}
			if (!/^[A-Za-z0-9_-]+$/.test(id)) {
				return;
			}
			var $el = $('ul.client-tabs span.badge#' + id);
			if ($el.length) {
				applyTabBadgeEntry($el, entry);
				covered[id] = true;
			}
		});
		startLeftoverBadgeTabs(covered);
	};

	var prefetchTabBadgesAfterSummary = function() {
		if (mrTabBadgesPrefetchStarted) {
			return;
		}
		mrTabBadgesPrefetchStarted = true;
		waitSummaryPreloads().always(function() {
			fetchTabBadges()
				.done(applyTabBadgesPayload)
				.fail(function() {
					// Aggregate failed — mark still-pending shells as unknown.
					$('ul.client-tabs span.badge[id][data-mr-badge-pending="1"]').each(function() {
						var $el = $(this);
						if (!isBadgePlaceholder($el)) {
							return;
						}
						$el.text('?')
							.removeClass('alert-success alert-warning alert-danger alert-info')
							.addClass('alert-warning')
							.removeAttr('data-mr-badge-pending data-mr-badge-from-tab')
							.css('display', '');
					});
				});
		});
	};

	// Background fill once Summary widget tabs have been injected (Storage/Bluetooth/
	// Users/Network/Wi-Fi). Show-open still fetches if prefetch has not finished.
	$(document).on('appReady.mrTabBadgesPrefetch', function() {
		setTimeout(prefetchTabBadgesAfterSummary, 0);
	});

	$(document).on('show.bs.dropdown.mrTabBadges', '.input-group-btn, .mr-show-menu', function() {
		if (!$(this).find('ul.client-tabs').length) {
			return;
		}
		// Reveal any Summary-preloaded badges that still have inline display:none.
		$('ul.client-tabs span.badge[id]').each(function() {
			revealTabWrittenBadge($(this));
		});
		fetchTabBadges()
			.done(applyTabBadgesPayload)
			.fail(function() {
				$('ul.client-tabs span.badge[id][data-mr-badge-pending="1"]').each(function() {
					var $el = $(this);
					if (!isBadgePlaceholder($el)) {
						return;
					}
					$el.text('?')
						.removeClass('alert-success alert-warning alert-danger alert-info')
						.addClass('alert-warning')
						.removeAttr('data-mr-badge-pending data-mr-badge-from-tab')
						.css('display', '');
				});
			});
	});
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
