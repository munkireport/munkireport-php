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

	var username = 'admin';
	if ($('nav i.fa-user')[0] && $('nav i.fa-user')[0].nextSibling) {
		username = $('nav i.fa-user')[0].nextSibling.nodeValue.trim();
	}

	// Start links request in parallel with get_data; hide remote-control until links exist
	var linksRequest = $.getJSON(appUrl + '/clients/get_links');

	// Get client data
	$.getJSON(appUrl + '/clients/get_data/' + serialNumber, function(data) {

		machineData = data[0];

		// Set computer name value and title
		$('.mr-computer_name_input')
			.val(machineData.computer_name)
			.attr('title', machineData.computer_name)
			.data('placement', 'bottom')
			.tooltip();

		// Add computername to pagetitle
		var title = $('title').text();
		$('title').text(machineData.computer_name + ' | ' + title);

		// Set tooltips
		$('time').each(function() {
			$(this).tooltip().css('cursor', 'pointer');
		});

		// Remote control links — reveal dropdown only when at least one link is configured
		linksRequest.done(function(links) {
			var count = 0;
			$.each(links, function(prop, val) {
				count += 1;
				$('#client_links').append($('<li>')
					.append($('<a>')
						.attr('href', (
							val.replace(/%s/, machineData.remote_ip)
							.replace(/%remote_ip/, machineData.remote_ip)
							.replace(/%u/, username)
							.replace(/%network_ip_v4/, machineData.ipv4ip)
							.replace(/%network_ip_v6/, machineData.ipv6ip)))
						.text(i18n.t('remote_control') + ' (' + prop + ')'))
				);
			});
			if (count) {
				$('#client_links').closest('.input-group-btn').children('button.dropdown-toggle').show();
			}
		});

		// Archive button — confirm via shared #myModal (native confirm is unreliable in some embeds)
		var $archiveBtn = $('#archive_button');
		var isArchivedStatus = function(status) {
			return Number(status) !== 0;
		};
		var setArchiveStatus = function(status) {
			if (!$archiveBtn.length) {
				return;
			}
			var archived = isArchivedStatus(status);
			var label = archived ? i18n.t('unarchive') : i18n.t('archive');
			$archiveBtn.children('span').text(label);
			$archiveBtn
				.attr('aria-label', label)
				.attr('data-original-title', label)
				.attr('title', label);
			try {
				var tip = $archiveBtn.data('bs.tooltip');
				if (tip) {
					tip.options.title = label;
				} else {
					$archiveBtn.tooltip({
						placement: 'bottom',
						trigger: 'hover',
						container: 'body',
						animation: false
					});
				}
			} catch (err) {}
		};

		$(document)
			.off('click.mrArchive', '#archive_button')
			.on('click.mrArchive', '#archive_button', function(e) {
				e.preventDefault();
				try {
					$archiveBtn.tooltip('hide');
				} catch (err) {}

				var status = isArchivedStatus($archiveBtn.data('status')) ? 0 : 1;
				var action = status == 1 ? 'archive' : 'unarchive';
				var msg = i18n.t('dialog.' + action + '.confirm');

				$('#myModal .modal-dialog').removeClass('modal-lg').addClass('modal-sm');
				$('#myModal .modal-title').text(i18n.t(action));
				$('#myModal .modal-body').text(msg);
				$('#myModal button.ok')
					.text(i18n.t('dialog.ok'))
					.off()
					.click(function() {
						$('#myModal').modal('hide');
						$.post(appUrl + '/archiver/update_status/' + serialNumber, { status: status }, function() {
							$archiveBtn.data('status', status);
							setArchiveStatus(status);
							$(document).trigger('appUpdate');
						});
					});
				$('#myModal').modal('show');
			});

		$archiveBtn.data('status', machineData.status);
		setArchiveStatus(machineData.status);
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
