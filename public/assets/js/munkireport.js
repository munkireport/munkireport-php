// Global functions

// Load theme files
mr.loadTheme();

$(document).on('appReady', function(e, lang) {

    $('html.no-js').removeClass('no-js');

    // addMenuItem({
    //     menu: 'admin',
    //     i18n: 'notification.menu_link',
    //     url: appUrl + '/module/notification/manage'
    // });

    addMenuItem({
        menu: 'admin',
        i18n: 'systemstatus.menu_link',
        url: appUrl + '/system/show/status'
    });

    addMenuItem({
        menu: 'admin',
        i18n: 'system.database.menu_link',
        url: appUrl + '/system/show/database'
    });

    addMenuItem({
        menu: 'admin',
        i18n: 'widget.gallery',
        url: appUrl + '/system/show/widget_gallery'
    });

    addMenuItem({
        menu: 'admin',
        i18n: 'module_marketplace.module_marketplace',
        url: appUrl + '/system/show/module_marketplace'
    });

    // Sort admin menu, after other items are added
    mr.sortMenu('ul.admin');

    // Add list link
    $('list-link').each(function( index ){
        var url = appUrl + $(this).data('url');
        $(this).after('<a href="'+url+'" class="btn btn-xs pull-right"><i class="fa fa-list"></i></a>');
        $(this).remove();
    });

});


$( document ).ready(function() {


    // Theme switcher
    $('a[data-switch]').on('click', function(){
        mr.setPref('theme', $(this).data('switch'));
        mr.loadTheme();
   });

   // Initialize i18n
   $.i18n.init({
       debug: mr.debug,
       useLocalStorage: false,
       fallbackLng: 'en',
       useDataAttrOptions: true,
       getAsync: false,
       resStore: {}
   });
    
   var lang = $.i18n.lng();

   // Load locales
   var localeUrl = '/locale/get/' + lang
   if(typeof loadAllModuleLocales !== 'undefined'){
	var localeUrl = localeUrl + '/all_modules'
   }
   $.when(
       $.getJSON( appUrl + localeUrl)
   )
    .fail(function(){
        alert('failed to load locales, please check for syntax errors');
    })
   .done(function( data ){

        i18n.addResourceBundle('en', 'translation', data.fallback_main);
        i18n.addResourceBundle('en', 'translation', data.fallback_module);
        i18n.addResourceBundle(lang, 'translation', data.lang_main);
        i18n.addResourceBundle(lang, 'translation', data.lang_module);

        $('body').i18n();

        // Sort menus
        mr.sortMenu('ul.report');
        mr.sortMenu('ul.listing');
        mr.sortMenu('ul.client-tabs');

        // Put summary on top
        $('ul.client-tabs').prepend($('ul.client-tabs a[href="#summary"]').closest('li'));

        // Check if current locale is available (FIXME: check loaded locale)
        if( ! $('.locale a[data-i18n=\'nav.lang.' + i18n.lng() + '\']').length)
        {
          // Load 'en' instead...
          i18n.setLng('en', function(t) { /* loading done - should init other stuff now*/ });
        }

        // Add tooltips after translation
        $('[title]').tooltip();
        // Set the current locale in moment.js
        moment.locale([i18n.lng(), 'en'])

        // Activate current lang dropdown
        $('.locale a[data-i18n=\'nav.lang.' + i18n.lng() + '\']').parent().addClass('active');

        // Activate filter
        $('a.filter-popup').click(showFilterModal);

        // *******   Define hotkeys  *******
        // Client listing
        mr.setHotKey('c', appUrl + '/show/listing/reportdata/clients');

        // Search
        $(document).bind('keydown', '/', function(){
            $('input[type="search"]').focus();
            return false;
        });

        // Filter popup
        $(document).bind('keydown', 'f', function(){
            document.getElementById("filter-popup").click();
            return false;
        });

        // Restore filters into the PHP session BEFORE appReady so the first
        // widget/listing fetch already sees the restored session.
        restoreGroupFilterPref().always(function(){
            refreshFilterIndicator();
            $(document).trigger('appReady', [i18n.lng()]);
        });
    });
});

$(window).on("hashchange", function (e) {
     loadHash();
})

// Update hash in url
var updateHash = function(e){
		var url = String(e.target)
		if(url.indexOf("#") != -1)
		{
			var hash = url.substring(url.indexOf("#"));
			// Save scroll position
			var yScroll=document.body.scrollTop;
			window.location.hash = '#tab_'+hash.slice(1);
			document.body.scrollTop=yScroll;
		}
	},
	loadHash = function(){
		// Activate correct tab depending on hash
		var hash = window.location.hash.slice(5);
		if(hash){
			$('.client-tabs a[href="#'+hash+'"]').tab('show');
		}
		else{
			$('.client-tabs a[href="#summary"]').tab('show');
		}
	},
    addMenuItem = function(conf){
        // Add menu item
        conf.menu = conf.menu || 'listing';
        conf.name = conf.name || 'no_name';
        conf.i18n = conf.i18n || '';
        conf.url = conf.url || appUrl + '/show/' + conf.menu + '/' + conf.name;
        $('ul.dropdown-menu.' + conf.menu)
            .append($('<li>')
                .append($('<a>')
                    .attr('href', conf.url)
                    .text(function(){
                        if(conf.i18n){
                            return i18n.t(conf.i18n);
                        }
                        return conf.name;
                    })));
    },
	addTab = function(conf){

		// Add tab link
		$('.client-tabs .divider')
			.before($('<li>')
				.append($('<a>')
					.attr('href', '#'+conf.id)
					.attr('data-toggle', 'tab')
					.on('show.bs.tab', function(){
						// We have to remove the active class from the
						// previous tab manually, unfortunately
						$('.client-tabs li').removeClass('active');
					})
					.on('shown.bs.tab', updateHash)
					.text(conf.linkTitle)));

		// Add tab
		$('div.tab-content')
			.append($('<div>')
				.attr('id', conf.id)
				.addClass('tab-pane')
				.append($('<h2>')
					.text(conf.tabTitle))
				.append(conf.tabContent));
	},
	removeTab = function(id){
		// remove tab
		$('#'+id).remove();
		$('.client-tabs [href=#'+id+']').parent().remove();
	}

/**
 * Persist group / archive / active_days filters in localStorage so they
 * survive logout and new PHP sessions. Pref is non-sensitive (group ids +
 * flags only). Always re-apply via authenticated /filter/set_filter — the
 * server allowlists active_days and coerces group ids; never trust raw LS.
 */
// Keep in sync with PHP active_days_allowlist() in site_helper.php
var MR_ALLOWED_ACTIVE_DAYS = [0, 1, 3, 7, 15, 30];
var MR_ACTIVE_DAY_I18N = {
	0: { shortKey: 'filter.active_any', tipKey: 'filter.active_any' },
	1: { shortKey: 'filter.active_1d', tipKey: 'filter.active_1_day' },
	3: { shortKey: 'filter.active_3d', tipKey: 'filter.active_3_days' },
	7: { shortKey: 'filter.active_7d', tipKey: 'filter.active_7_days' },
	15: { shortKey: 'filter.active_15d', tipKey: 'filter.active_15_days' },
	30: { shortKey: 'filter.active_30d', tipKey: 'filter.active_30_days' }
};
var saveGroupFilterPrefSeq = 0;
var saveGroupFilterPrefTimer = null;

var sanitizeGroupFilterPref = function(raw){
	if (!raw || typeof raw !== 'object') {
		return null;
	}
	var days = parseInt(raw.active_days, 10);
	if (MR_ALLOWED_ACTIVE_DAYS.indexOf(days) === -1) {
		days = 0;
	}
	var machine_group = [];
	if (Array.isArray(raw.machine_group)) {
		for (var i = 0; i < raw.machine_group.length; i++) {
			var id = parseInt(raw.machine_group[i], 10);
			if (!isNaN(id)) {
				machine_group.push(id);
			}
		}
	}
	// archived: non-empty = hide archived (default); empty = show archived
	var archived = (Array.isArray(raw.archived) && raw.archived.length > 0) ? ['yes'] : [];
	var archived_only = (Array.isArray(raw.archived_only) && raw.archived_only.length > 0) ? ['yes'] : [];
	// Mirror modal rules: only-archived needs show-archived; active window clears only-archived
	if (archived.length > 0 || days > 0) {
		archived_only = [];
	}
	return {
		machine_group: machine_group,
		archived: archived,
		archived_only: archived_only,
		active_days: days
	};
};

var groupFilterPrefsEqual = function(a, b){
	if (!a || !b) {
		return false;
	}
	if (a.active_days !== b.active_days) {
		return false;
	}
	if (a.archived.length !== b.archived.length) {
		return false;
	}
	if (a.archived_only.length !== b.archived_only.length) {
		return false;
	}
	if (a.machine_group.length !== b.machine_group.length) {
		return false;
	}
	var sortedA = a.machine_group.slice().sort(function(x, y){ return x - y; });
	var sortedB = b.machine_group.slice().sort(function(x, y){ return x - y; });
	for (var i = 0; i < sortedA.length; i++) {
		if (sortedA[i] !== sortedB[i]) {
			return false;
		}
	}
	return true;
};

var saveGroupFilterPref = function(){
	// Bump immediately so any in-flight get_filter is ignored; debounce the GET
	++saveGroupFilterPrefSeq;
	if (saveGroupFilterPrefTimer) {
		clearTimeout(saveGroupFilterPrefTimer);
	}
	saveGroupFilterPrefTimer = setTimeout(function(){
		saveGroupFilterPrefTimer = null;
		var seq = saveGroupFilterPrefSeq;
		$.getJSON(appUrl + '/filter/get_filter')
			.done(function(data){
				if (seq !== saveGroupFilterPrefSeq) {
					return;
				}
				var clean = sanitizeGroupFilterPref(data);
				if (!clean) {
					return;
				}
				try {
					mr.setPref('group_filter', clean);
				} catch (err) {
					// Quota / private mode — session filter still works
				}
			});
	}, 100);
};

var restoreGroupFilterPref = function(){
	var raw;
	try {
		raw = mr.getPref('group_filter');
	} catch (err) {
		return $.Deferred().resolve(false).promise();
	}
	var pref = sanitizeGroupFilterPref(raw);
	if (!pref) {
		return $.Deferred().resolve(false).promise();
	}

	var postFilter = function(settings){
		return $.post(appUrl + '/filter/set_filter', settings);
	};

	// Skip the four posts when the session already matches localStorage
	return $.getJSON(appUrl + '/filter/get_filter').then(function(current){
		var cleanCurrent = sanitizeGroupFilterPref(current);
		if (cleanCurrent && groupFilterPrefsEqual(cleanCurrent, pref)) {
			return false;
		}

		// Sequential posts so each key lands in $_SESSION before the next.
		// Leave rejections as rejections so .always still runs and callers
		// can tell success from failure (do not swallow into resolve(false)).
		return postFilter({
			filter: 'machine_group',
			value: pref.machine_group,
			action: pref.machine_group.length ? 'add_all' : 'clear'
		}).then(function(){
			return postFilter({
				filter: 'archived',
				value: 'yes',
				action: pref.archived.length ? 'add' : 'clear'
			});
		}).then(function(){
			return postFilter({
				filter: 'archived_only',
				value: 'yes',
				action: pref.archived_only.length ? 'add' : 'clear'
			});
		}).then(function(){
			return postFilter({
				filter: 'active_days',
				value: pref.active_days,
				action: pref.active_days ? 'add' : 'clear'
			});
		}).then(function(){
			return true;
		});
	});
};

/**
 * Nav filter icon badge when any non-default filter is active:
 * - Active in last Nd → "7d"
 * - Groups narrowed → "2g" (count of non-empty groups still selected)
 * - Show archived (non-default) → "+A"
 * - Only archived → "Ao"
 *
 * Empty groups stay checked/disabled in the modal (excluding them is a no-op) —
 * do not let them inflate the Ng badge when the user has narrowed to one group.
 */
var refreshFilterIndicator = function(){
	var $a = $('#filter-popup');
	if (!$a.length) {
		return;
	}

	$.when(
		$.getJSON(appUrl + '/filter/get_filter'),
		// counts=1: same per-group a/r buckets as the modal (skip empty groups in Ng)
		$.getJSON(appUrl + '/unit/get_machine_groups', { counts: 1 })
	).done(function(filterRes, mgRes){
		var data = filterRes[0] || {};
		var mgList = mgRes[0] || [];
		var days = +(data.active_days || 0);
		// Default archived filter is ['yes'] (hide archived). Empty = show archived.
		var showArchived = !Array.isArray(data.archived) || data.archived.length === 0;
		var archivedOnly = Array.isArray(data.archived_only) && data.archived_only.length > 0;
		// Visible clients for a group under current archive + active-days (modal empty rule)
		var visibleGroupCount = function(obj){
			var bucket = (obj && obj.counts && obj.counts[String(days)]) || { a: 0, r: 0 };
			if (archivedOnly) {
				return +bucket.r || 0;
			}
			if (showArchived) {
				return (+bucket.a || 0) + (+bucket.r || 0);
			}
			return +bucket.a || 0;
		};
		// Session machine_group = excluded ids; badge = non-empty groups still selected
		var excludedGroups = Array.isArray(data.machine_group) ? data.machine_group.length : 0;
		var selectedGroups = 0;
		$.each(mgList, function(_, obj){
			if (obj && obj.groupid !== undefined && obj.checked && visibleGroupCount(obj) > 0) {
				selectedGroups++;
			}
		});

		var bits = [];
		var tipParts = [];
		if (days > 0) {
			bits.push(days + 'd');
			tipParts.push(i18n.t('nav.filter.tip_days', { days: days }));
		}
		if (excludedGroups > 0) {
			bits.push(selectedGroups + 'g');
			tipParts.push(i18n.t('nav.filter.tip_groups', { count: selectedGroups }));
		}
		if (archivedOnly) {
			bits.push('Ao');
			tipParts.push(i18n.t('nav.filter.tip_archived_only'));
		} else if (showArchived) {
			bits.push('+A');
			tipParts.push(i18n.t('nav.filter.tip_show_archived'));
		}

		$a.find('.mr-filter-badge').remove();
		$a.toggleClass('mr-filter-active', bits.length > 0);
		if (bits.length) {
			$a.append($('<span class="label label-primary mr-filter-badge">').text(bits.join('·')));
		}
		var tip = tipParts.length
			? tipParts.join(' · ') + ' (F)'
			: i18n.t('nav.filter.tooltip');
		$a.attr('title', tip).attr('data-original-title', tip);
		if ($a.data('bs.tooltip')) {
			$a.tooltip('fixTitle');
		}
	});
};

var showFilterModal = function(e){

	e.preventDefault();

    var mgList = [];
	var activeDayOptions = $.map(MR_ALLOWED_ACTIVE_DAYS, function(days){
		var meta = MR_ACTIVE_DAY_I18N[days] || MR_ACTIVE_DAY_I18N[0];
		return {
			days: days,
			shortKey: meta.shortKey,
			tipKey: meta.tipKey
		};
	});

	var currentActiveDays = function(){
		return +($('#mr-active-days .btn.active').data('days') || 0);
	};

	// Clients visible for a group under current archive + active-days UI state
	var visibleGroupCount = function(obj){
		var days = String(currentActiveDays());
		var bucket = (obj && obj.counts && obj.counts[days]) || { a: 0, r: 0 };
		var showArchived = $('#archived').prop('checked');
		var archivedOnly = showArchived &&
			!$('#archived_only input').prop('disabled') &&
			$('#archived_only input').prop('checked');
		if (archivedOnly) {
			return +bucket.r || 0;
		}
		if (showArchived) {
			return (+bucket.a || 0) + (+bucket.r || 0);
		}
		return +bucket.a || 0;
	};

	var refreshGroupEmptyState = function(){
		var tip = i18n.t('filter.empty_group');
		$('#myModal .mgroups').each(function(){
			var $row = $(this);
			var $input = $row.find('input[type=checkbox]');
			var $label = $row.find('label');
			var n = visibleGroupCount($input.data());
			var empty = !(n > 0);
			$row.find('.mr-filter-group-cnt').text(n);
			$input.prop('disabled', empty);
			$row.toggleClass('disabled mr-filter-group-empty', empty);
			$label.toggleClass('text-muted', empty);
			if ($label.data('bs.tooltip')) {
				$label.tooltip('destroy');
			}
			if (empty) {
				$label.attr({
					'data-toggle': 'tooltip',
					'data-placement': 'top',
					'data-container': 'body',
					title: tip
				}).tooltip({
					placement: 'top',
					container: 'body'
				});
			} else {
				$label.removeAttr('data-toggle data-placement data-container title');
			}
		});
	};

	var updateGroup = function(){

		var checked = this.checked,
			settings = {
				filter: 'machine_group',
				value: $(this).data().groupid,
				action: checked ? 'remove' : 'add'
			}

		$.post(appUrl + '/filter/set_filter', settings, function(){
			saveGroupFilterPref();
			refreshFilterIndicator();
			$(document).trigger('appUpdate');
		})
    };
    
    var updateArchived = function() {
		var checked = this.checked,
			settings = {
				filter: 'archived',
				value: 'yes',
				action: checked ? 'remove' : 'add'
			}

		$.post(appUrl + '/filter/set_filter', settings, function(){
            enableDisableArchivedOnly();
			refreshGroupEmptyState();
			saveGroupFilterPref();
			refreshFilterIndicator();
			$(document).trigger('appUpdate');
		})
    }

    var updateArchivedOnly = function() {
		var checked = this.checked,
			settings = {
				filter: 'archived_only',
				value: 'yes',
				action: checked ? 'add' : 'remove'
			}

		$.post(appUrl + '/filter/set_filter', settings, function(){
			refreshGroupEmptyState();
			saveGroupFilterPref();
			refreshFilterIndicator();
			$(document).trigger('appUpdate');
		})
    }

    // Enable or disable depending on state of archived + active_days
    var enableDisableArchivedOnly = function(){
		var allowOnly = $('#archived').prop('checked') && currentActiveDays() === 0;
        if(allowOnly)
        {
            // enable checkbox
            $('#archived_only input').prop('disabled', false)
            $('#archived_only').removeClass("text-muted");

        }else{
            $('#archived_only input').prop('disabled', true);
            $('#archived_only').addClass("text-muted");
        }
    }

	var setActiveDaysButtons = function(days){
		$('#mr-active-days .btn').each(function(){
			var $btn = $(this);
			var on = +$btn.data('days') === +days;
			$btn.toggleClass('btn-primary active', on)
				.toggleClass('btn-default', !on);
		});
	};

	var updateActiveDays = function(){
		var days = +$(this).data('days');
		setActiveDaysButtons(days);
		refreshGroupEmptyState();

		var finish = function(){
			enableDisableArchivedOnly();
			refreshGroupEmptyState();
			saveGroupFilterPref();
			refreshFilterIndicator();
			$(document).trigger('appUpdate');
		};

		$.post(appUrl + '/filter/set_filter', {
			filter: 'active_days',
			value: days,
			action: days === 0 ? 'clear' : 'add'
		}, function(){
			// "Only archived" + active window is empty; clear if needed
			if (days > 0 && $('#archived_only input').prop('checked')) {
				$('#archived_only input').prop('checked', false);
				$.post(appUrl + '/filter/set_filter', {
					filter: 'archived_only',
					value: 'yes',
					action: 'remove'
				}, finish);
			} else {
				finish();
			}
		});
	};


    var updateAll = function() {

        var checked = this.checked;
		var enabledIds = [];
		$('#myModal .mgroups input[type=checkbox]').each(function(){
			if (this.disabled) {
				// Empty groups stay included (checked) — excluding them is a no-op
				// for results but would desync the nav badge vs the checkbox UI.
				$(this).prop('checked', true);
				return;
			}
			enabledIds.push($(this).data().groupid);
			$(this).prop('checked', checked);
		});
        var settings = {
                filter: 'machine_group',
				// clear = show all; add_all excludes only enabled (non-empty) groups
                value: checked ? mgList : enabledIds,
                action: checked ? 'clear' : 'add_all'
            };

        $.post(appUrl + '/filter/set_filter', settings, function(){
			saveGroupFilterPref();
			refreshFilterIndicator();
			$(document).trigger('appUpdate');
		})
    };

	var sectionLabel = function(icon, text){
		return $('<div class="mr-filter-section-label">')
			.append($('<i class="fa ' + icon + '">'))
			.append(' ')
			.append(document.createTextNode(text));
	};

	// Get all business units and machine_groups (counts=1 only for modal dimming)
	var defer = $.when(
		$.getJSON(appUrl + '/unit/get_machine_groups', { counts: 1 }),
		$.getJSON(appUrl + '/filter/get_filter')
    );

	// Render when all requests are successful
	defer.done(function(mg_data, filter_data){

        var mg_data = mg_data[0],
            filter_data = filter_data[0],
            modal_title = $('#myModal .modal-title'),
            modal_body = $('#myModal .modal-body');
		var selectedDays = +(filter_data.active_days || 0);

		// Set title
		modal_title.empty();
		modal_title.append($('<i class="fa fa-filter">'))
                    .append(' ' + i18n.t("filter.title"));

		// Destroy prior tooltips (container:body) before rebuilding
		modal_body.find('[data-toggle="tooltip"]').tooltip('destroy');

        // empty body
        modal_body.empty()

		// ---- Activity (active-days) ----
		var $activeGroup = $('<div class="btn-group btn-group-justified mr-active-days" id="mr-active-days" role="group">');
		$.each(activeDayOptions, function(_, opt){
			var on = opt.days === selectedDays;
			var $btn = $('<button type="button" class="btn btn-sm">')
				.addClass(on ? 'btn-primary active' : 'btn-default')
				.attr('data-days', opt.days)
				.attr('data-toggle', 'tooltip')
				.attr('data-placement', 'top')
				.attr('data-container', 'body')
				.attr('title', i18n.t(opt.tipKey))
				.text(i18n.t(opt.shortKey))
				.click(updateActiveDays);
			$activeGroup.append(
				$('<div class="btn-group" role="group">').append($btn)
			);
		});

		modal_body.append(
			$('<div class="mr-filter-section">')
				.append(sectionLabel('fa-clock-o', i18n.t('filter.active_in_last')))
				.append($activeGroup)
				.append($('<p class="help-block mr-filter-help">')
					.text(i18n.t('filter.active_help')))
		);

		// ---- Archive ----
		modal_body.append(
			$('<div class="mr-filter-section">')
				.append(sectionLabel('fa-archive', i18n.t('filter.archive_section')))
				.append($('<div class="checkbox machine_groups mr-filter-archive-row">')
					.append($('<label>')
						.append($('<input id="archived" type="checkbox">')
							.change(updateArchived)
							.prop('checked', function(){
								return filter_data['archived'].length == 0;
							}))
						.append(i18n.t('filter.show_archived'))
					)
					.append($('<label id="archived_only" class="mr-filter-archived-only">')
						.append($('<input type="checkbox">')
							.change(updateArchivedOnly)
							.prop('checked', function(){
								return filter_data['archived_only'].length > 0;
							}))
						.append(i18n.t('filter.only_show_archived'))
					)
				)
		);

		// ---- Machine groups ----
		var $groupsSection = $('<div class="mr-filter-section">')
			.append(sectionLabel('fa-sitemap', i18n.t('business_unit.machine_groups')))
			.append($('<div class="checkbox">')
				.append($('<label>')
					.append($('<input>')
						.change(updateAll)
						.attr('type', 'checkbox'))
					.append(i18n.t('filter.check_uncheck_all'))));

		$.each(mg_data, function(index, obj){
			if(obj.groupid !== undefined){
				mgList.push(obj.groupid);
				$groupsSection
					.append($('<div class="checkbox mgroups">')
						.append($('<label>')
							.append($('<input>')
								.data(obj)
								.prop('checked', !!obj.checked)
								.change(updateGroup)
								.attr('type', 'checkbox'))
							.append(document.createTextNode((obj.name || 'No Name') + ' '))
							.append($('<span class="badge mr-filter-group-cnt">').text('0'))));
			}
		});
		modal_body.append($groupsSection);

		// Live-apply filters: only Close (hide Cancel — it cannot undo)
		var $cancel = $('#myModal .modal-footer button[data-dismiss="modal"]').not('.ok');
		$cancel.hide();

        $('#myModal button.ok').text(i18n.t("dialog.close"));

		// Set ok button
		$('#myModal button.ok')
			.off()
            .click(function(){$('#myModal').modal('hide')});

        // Enable/disable archivedOnly depending on state of #archived + active_days
        enableDisableArchivedOnly();
		refreshGroupEmptyState();

		// Show modal; restore Cancel for other dialogs that share #myModal
		$('#myModal')
			.one('hidden.bs.modal', function(){
				$cancel.show();
			})
			.modal('show');

		// Tooltips for active-days buttons / help (Bootstrap 3)
		modal_body.find('[data-toggle="tooltip"]').tooltip({
			placement: 'top',
			container: 'body'
		});

	});
}

// Delete machine ajax call
function delete_machine(obj)
{
    var row = obj.parents('tr');
    $.ajax({
        url: obj.attr('href'),
        method: 'DELETE',
        dataType: 'json'
    })
    .success(function(data) {
        // Animate slide up
        row.find('td')
        .animate({'padding-top': '0px', 'padding-bottom': '0px'}, {duration: 100})
        .wrapInner('<div style="display: block;" />')
        .parent()
        .find('td > div')
        .slideUp(600,function(){
            // After hide animation is done, redraw table
            var oTable = $('.table').DataTable();
            oTable.ajax.reload();
        });
    })
    .fail(function(data){
        alert(i18n.t('admin.delete_failed') + i18n.t('error') + ': '+data.responseJSON['error']);
    });
}

// Set/retrieve state data in localStorage
// This function is used by datatables
function state(id, data)
{
    // Create unique id for this page
    path = location.pathname + location.search

    // Strip host information and index.php
    path = path.replace(/.*index\.php\??/, '')

    // Strip serial number from detail page, we don't want to store
    // sorting information for every unique client
    path = path.replace(/(.*\/clients\/detail\/).+$/, '$1')

    // Strip inventory item from page, no unique sort per item
    path = path.replace(/(.*\/inventory\/items\/).+$/, '$1')

    // Append id to page path
    id = path + id

	if( data == undefined)
	{
	  // Get data
	  return JSON.parse( localStorage.getItem(id) );

	}
	else
	{
	  // Set data
	  localStorage.setItem( id, JSON.stringify(data) );
	}
}

// Debug function to dump js objects
function dumpj(obj)
  {
    type = typeof(obj)
    if(type == 'object')
    {
      var out = {}
      for (var key in obj) {
        type = typeof(obj[key])
        if ( type == 'object')
        {
          out[key] = 'object'
        }
        else{
          out[key] = obj[key];
        }
      }
    }
    else{
      out = obj
    }
    alert(JSON.stringify(out));
  }

// Filesize formatter (uses 1000 as base)
function fileSize(size, decimals){
	// Check if number
	if(!isNaN(parseFloat(size)) && isFinite(size)){
		if(size == 0){ return '0 B'}
		if(decimals == undefined){decimals = 0};
		var i = Math.floor( Math.log(size) / Math.log(1000) );
		return ( size / Math.pow(1000, i) ).toFixed(decimals) * 1 + ' ' + ['', 'K', 'M', 'G', 'T', 'P', 'E'][i] + 'B';
	}
}

// Convert human readable filesize to bytes (uses 1000 as base)
function humansizeToBytes(size) {
	var obj = size.match(/(\d+|[^\d]+)/g), res=0;
	if(obj) {
		sizes='BKMGTPE';
		var i = sizes.indexOf(obj[1][0]);
		if(i != -1) {
			res = obj[0] * Math.pow(1000, i);
		}
	}
	return res;
}

// Sort by date (used by D3 charts)
function sortByDateAscending(a, b) {
	// Dates will be cast to numbers automagically:
	return a.x - b.x;
}

// Plural formatter
String.prototype.pluralize = function(count, plural)
{
  if (plural == null)
    plural = this + 's';

  return (count == 1 ? this : plural)
}
