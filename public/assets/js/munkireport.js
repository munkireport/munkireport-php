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

        // Activate device Spotlight search
        try {
            initDeviceSpotlight();
        } catch (err) {
            if (window.console && console.error) {
                console.error('Device Spotlight init failed', err);
            }
        }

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

        // Trigger appReady
        $(document).trigger('appReady', [i18n.lng()]);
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

var showFilterModal = function(e){

	e.preventDefault();

    var mgList = [];

	var updateGroup = function(){

		var checked = this.checked,
			settings = {
				filter: 'machine_group',
				value: $(this).data().groupid,
				action: checked ? 'remove' : 'add'
			}

		$.post(appUrl + '/filter/set_filter', settings, function(){
			// Update all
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
            // Update all
            enableDisableArchivedOnly();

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
			// Update all
			$(document).trigger('appUpdate');
		})
    }

    // Enable or disable depending on state of archived
    var enableDisableArchivedOnly = function(){
        if($('#archived').prop('checked'))
        {
            // enable checkbox
            $('#archived_only input').prop('disabled', false)
            $('#archived_only').removeClass("text-muted");

        }else{
            $('#archived_only input').prop('disabled', true);
            $('#archived_only').addClass("text-muted");
        }
    }


    var updateAll = function() {

        var checked = this.checked,
            settings = {
                filter: 'machine_group',
                value: mgList,
                action: checked ? 'clear' : 'add_all'
            }

        $.post(appUrl + '/filter/set_filter', settings, function(){
			// Update all
            $('#myModal .mgroups input[type=checkbox]').prop('checked', checked);
			$(document).trigger('appUpdate');
		})
    };

	// Get all business units and machine_groups
	var defer = $.when(
		$.getJSON(appUrl + '/unit/get_machine_groups'),
		$.getJSON(appUrl + '/filter/get_filter')
    );

	// Render when all requests are successful
	defer.done(function(mg_data, filter_data){

        var mg_data = mg_data[0],
            filter_data = filter_data[0],
            modal_title = $('#myModal .modal-title'),
            modal_body = $('#myModal .modal-body');

		// Set title
		modal_title.empty();
		modal_title.append($('<i class="fa fa-filter">'))
                    .append(' ' + i18n.t("filter.title"));

        // empty body
        modal_body.empty()

        // Add archive filters
        modal_body.append($('<div class="checkbox machine_groups">')
                .append($('<label>')
                    .append($('<input id="archived" type="checkbox">')
                        .change(updateArchived)
                        .prop('checked', function(){
                            return filter_data['archived'].length == 0;
                        }))
                    .append(i18n.t('filter.show_archived'))
                )
                .append($('<label id="archived_only" style="margin-left: 10px">')
                    .append($('<input type="checkbox">')
                        .change(updateArchivedOnly)
                        .prop('checked', function(){
                            return filter_data['archived_only'].length > 0;
                        }))
                    .append(i18n.t('filter.only_show_archived'))
                )
            );

        // Add check/uncheck all
        modal_body.append($('<b>')
                    .text(i18n.t("business_unit.machine_groups")))
            .append($('<div class="checkbox">')
                .append($('<label>')
                    .append($('<input>')
                        .change(updateAll)
                        .attr('type', 'checkbox'))
                    .append('Check/uncheck all')))

		// Add machine groups
		$.each(mg_data, function(index, obj){
			if(obj.groupid !== undefined){
                mgList.push(obj.groupid);
				modal_body
                    .append($('<div class="checkbox mgroups">')
						.append($('<label>')
							.append($('<input>')
								.data(obj)
								.prop('checked', function(){
									return obj.checked;
								})
								.change(updateGroup)
								.attr('type', 'checkbox'))
							.append(obj.name || 'No Name')))
			}
		});

        $('#myModal button.ok').text(i18n.t("dialog.close"));

		// Set ok button
		$('#myModal button.ok')
			.off()
            .click(function(){$('#myModal').modal('hide')});

        // Enable/disable archivedOnly depending on state of #archived
        enableDisableArchivedOnly();

		// Show modal
		$('#myModal').modal('show');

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

function initDeviceSpotlight(){
    if (window.mrDeviceSpotlightReady) {
        return;
    }

    var trigger = document.getElementById('device-search-popup');
    if (!trigger) {
        return;
    }
    window.mrDeviceSpotlightReady = true;

    var overlay = document.createElement('div');
    overlay.id = 'device-spotlight';
    overlay.className = 'device-spotlight';
    overlay.setAttribute('aria-hidden', 'true');
    overlay.innerHTML =
        '<div class="device-spotlight-backdrop"></div>' +
        '<div class="device-spotlight-panel modal-content" role="dialog" aria-modal="true">' +
            '<input type="text" class="device-spotlight-input" autocomplete="off" spellcheck="false" />' +
            '<ul class="device-spotlight-results"></ul>' +
            '<div class="device-spotlight-hint"></div>' +
        '</div>';
    document.body.appendChild(overlay);

    var $overlay = $(overlay);
    var $input = $overlay.find('.device-spotlight-input');
    var $results = $overlay.find('.device-spotlight-results');
    var $hint = $overlay.find('.device-spotlight-hint');
    var $trigger = $('#device-search-popup');
    var debounceTimer = null;
    var requestId = 0;
    var xhr = null;
    var activeIndex = -1;
    var currentResults = [];
    var storageKey = 'mr.deviceSpotlight.query';
    var previousBodyOverflow = '';

    var t = function(key, fallback) {
        try {
            if (typeof i18n !== 'undefined' && i18n.t) {
                var value = i18n.t(key);
                if (value && value !== key) {
                    return value;
                }
            }
        } catch (err) {}
        return fallback;
    };

    $input.attr('placeholder', t('nav.device_search.placeholder', 'Search clients by name, serial, hostname, or user'));
    $hint.text(t('nav.device_search.hint', '↑↓ to select · Enter to open · Esc to close'));
    var shortcutLabel = 'K';
    var tooltipTitle = t('nav.device_search.tooltip', 'Client search') + ' (' + shortcutLabel + ')';
    $trigger.attr('title', tooltipTitle).attr('data-original-title', tooltipTitle);
    if ($trigger.data('bs.tooltip')) {
        $trigger.tooltip('destroy');
    }
    $trigger.tooltip({
        container: 'body',
        placement: 'bottom'
    });

    var getStoredQuery = function(){
        try {
            return window.sessionStorage ? (sessionStorage.getItem(storageKey) || '') : '';
        } catch (err) {
            return '';
        }
    };

    var setStoredQuery = function(value){
        try {
            if (window.sessionStorage) {
                sessionStorage.setItem(storageKey, value);
            }
        } catch (err) {}
    };

    var openSpotlight = function(){
        if (!isOpen()) {
            previousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
        }

        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        $input.val(getStoredQuery());

        var q = $.trim($input.val() || '');
        if (q.length >= 2) {
            runSearch(q);
        } else {
            $results.empty();
            currentResults = [];
            activeIndex = -1;
        }

        $input.trigger('focus').trigger('select');
    };

    var closeSpotlight = function(){
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = previousBodyOverflow;
        if (xhr && xhr.readyState !== 4) {
            xhr.abort();
        }
        clearTimeout(debounceTimer);
    };

    var isOpen = function(){
        return overlay.classList.contains('is-open');
    };

    var setActive = function(index){
        var $items = $results.find('a');
        if (!$items.length) {
            activeIndex = -1;
            return;
        }
        if (index < 0) {
            index = $items.length - 1;
        }
        if (index >= $items.length) {
            index = 0;
        }
        activeIndex = index;
        $items.removeClass('is-active');
        var $active = $items.eq(activeIndex).addClass('is-active');
        if ($active.length && $active[0].scrollIntoView) {
            $active[0].scrollIntoView({block: 'nearest'});
        }
    };

    var openResult = function(serial){
        if (!serial) {
            return;
        }
        closeSpotlight();
        window.location = appUrl + '/clients/detail/' + encodeURIComponent(serial);
    };

    var renderMessage = function(key, fallback){
        currentResults = [];
        activeIndex = -1;
        $results.html(
            $('<li>').append(
                $('<div class="device-spotlight-message">').text(t(key, fallback))
            )
        );
    };

    var renderResults = function(rows){
        currentResults = rows || [];
        activeIndex = -1;
        $results.empty();

        if (!currentResults.length) {
            renderMessage('nav.device_search.empty', 'No matching clients');
            return;
        }

        $.each(currentResults, function(i, row){
            var name = row.computer_name || row.hostname || row.serial_number || '';
            var user = row.console_user || row.long_username || '';
            var parts = [];

            if (row.serial_number) {
                parts.push(row.serial_number);
            }
            if (user) {
                parts.push(user);
            }
            if (row.machine_desc) {
                parts.push(row.machine_desc);
            }

            var secondary = parts.join(' · ');

            var $primary = $('<span class="device-spotlight-primary">').text(name);
            var ts = parseInt(row.timestamp, 10);
            if (ts > 0 && typeof moment !== 'undefined') {
                $primary.prepend(
                    $('<span class="device-spotlight-checkin">')
                        .text(moment(ts * 1000).fromNow())
                );
            }

            var $link = $('<a href="#">')
                .attr('data-serial', row.serial_number)
                .append($primary)
                .append($('<span class="device-spotlight-secondary">').text(secondary));

            $results.append($('<li>').append($link));
        });

        setActive(0);
    };

    var runSearch = function(q){
        q = $.trim(q || '');
        if (q.length < 2) {
            if (xhr && xhr.readyState !== 4) {
                xhr.abort();
            }
            requestId += 1;
            if (!q.length) {
                $results.empty();
            } else {
                renderMessage('nav.device_search.short', 'Type at least 2 characters');
            }
            currentResults = [];
            activeIndex = -1;
            return;
        }

        var thisRequest = ++requestId;
        if (xhr && xhr.readyState !== 4) {
            xhr.abort();
        }

        xhr = $.getJSON(appUrl + '/clients/search?q=' + encodeURIComponent(q))
            .done(function(data){
                if (thisRequest !== requestId) {
                    return;
                }
                renderResults($.isArray(data) ? data : []);
            })
            .fail(function(jqXHR, textStatus){
                if (textStatus === 'abort' || thisRequest !== requestId) {
                    return;
                }
                renderMessage('error', 'Search failed');
            });
    };

    // Navbar button and help-widget links
    $(document).on('click', 'a.device-search-popup', function(e){
        e.preventDefault();
        e.stopPropagation();
        openSpotlight();
    });

    $overlay.on('click', '.device-spotlight-backdrop', function(){
        closeSpotlight();
    });

    $results.on('click', 'a', function(e){
        e.preventDefault();
        openResult(this.getAttribute('data-serial'));
    });

    $results.on('mouseenter', 'a', function(){
        setActive($results.find('a').index(this));
    });

    $input.on('input', function(){
        var q = $input.val();
        setStoredQuery($.trim(q || ''));
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function(){
            runSearch(q);
        }, 200);
    });

    var isTypingField = function(target){
        if (!target) {
            return false;
        }
        var nodeName = (target.nodeName || '').toLowerCase();
        return nodeName === 'input' ||
            nodeName === 'textarea' ||
            nodeName === 'select' ||
            $(target).prop('isContentEditable');
    };

    // Open on plain K for consistency with other one-key shortcuts
    document.addEventListener('keydown', function(e){
        var key = e.key || '';
        if (!e.metaKey && !e.ctrlKey && !e.altKey && key.toLowerCase() === 'k' && !isOpen()) {
            if (isTypingField(e.target)) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            openSpotlight();
            return;
        }

        if (!isOpen()) {
            return;
        }

        if (key === 'Escape') {
            e.preventDefault();
            closeSpotlight();
            return;
        }

        if (key === 'ArrowDown') {
            e.preventDefault();
            setActive(activeIndex + 1);
            return;
        }

        if (key === 'ArrowUp') {
            e.preventDefault();
            setActive(activeIndex - 1);
            return;
        }

        if (key === 'Enter') {
            e.preventDefault();
            var $active = $results.find('a.is-active');
            if (!$active.length) {
                $active = $results.find('a').first();
            }
            if ($active.length) {
                openResult($active.attr('data-serial'));
            }
        }
    }, true);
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
