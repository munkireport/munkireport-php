<?php $this->view('partials/head', array('stylesheets' => array('bootstrap-markdown.min.css', 'bootstrap-tagsinput.css'))) ?>

<?php

// Tab list, each item should contain:
//	'view' => path/to/tab
// 'i18n' => i18n identifier matching a localised name
// Optionally:
// 'view_vars' => array with variables to pass to the views
// 'badge' => id of a badge for this tab
$tab_list = [
	'summary' => [
		'view' => 'client/summary_tab',
		'view_vars' => [
			'widget_list' => [],
		],
		'i18n' => 'client.tab.summary',
		'class' => 'active',
	],
];

// Include module tabs
$modules = getMrModuleObj()->loadInfo();
$modules->addTabs($tab_list);

// Add custom tabs
$tab_list = array_merge($tab_list, conf('client_tabs', []));

// Add widgets to summary tab
$modules->addWidgets(
	$tab_list['summary']['view_vars']['widget_list'],
	conf('detail_widget_list', [])
);


?>

<script>
	var serialNumber = '<?php echo $serial_number?>';
	// Deep-link (#tab_munki, etc.): mark before Summary HTML paints. loadHash() runs
	// much later — without this, Summary.active flashes then jumps to the hash tab.
	(function () {
		var m = /^#tab_([A-Za-z0-9_-]+)$/.exec(window.location.hash || '');
		if (m && m[1] && m[1] !== 'summary') {
			document.documentElement.classList.add('mr-client-deeplink');
		}
	})();
</script>
<style>
	/* Hide eager Summary while URL targets another tab (cleared after loadHash). */
	html.mr-client-deeplink #summary.tab-pane {
		display: none !important;
	}
</style>

<div class="container">
	<div class="row">

		<div class="col-lg-12">

			<div class="input-group">

				<div class="input-group-btn">
					<button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
						<span data-i18n="show" class="hidden-sm hidden-xs"></span>
						<i class="fa fa-list fa-fw"></i>
					</button>
					<ul class="dropdown-menu client-tabs" role="tablist">
							<?php foreach($tab_list as $name => $data):?>

								<li>
									<a href="#<?php echo $name?>" data-toggle="tab"><span data-i18n="<?php echo $data['i18n']?>"></span>
									<?php if(isset($data['badge'])):?>
									 <span id="<?php echo $data['badge']?>" class="badge">0</span>
									<?php endif?>
									</a>
								</li>

							<?php endforeach?>

						</ul>
				</div><!-- /btn-group -->

				<input type="text" class="form-control mr-computer_name_input" readonly>

				<?php if(authorized('archive')): ?>
				<div class="input-group-btn">
					<button type="button" id="archive_button" class="btn btn-default">
						<span class="hidden-sm hidden-xs"></span>
						<i class="fa fa-archive"></i>
					</button>
				</div><!-- /btn-group -->
				<?php endif?>

				<div class="input-group-btn">
					<button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
						<span data-i18n="remote_control" class="hidden-sm hidden-xs"></span>
						<i class="fa fa-binoculars fa-fw"></i>
					</button>
					<ul class="dropdown-menu dropdown-menu-right" role="tablist" id="client_links">
					</ul>
				</div><!-- /btn-group -->

			</div>

		</div><!-- /col -->

	</div><!-- /row -->
	<div class="row">
		<div class="col-lg-12">

			<div class="tab-content">

			<?php foreach($tab_list as $name => $data):?>

				<?php
					$pane_id = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
					$is_summary = ($name === 'summary');
				?>
				<div
					class="tab-pane<?php if (!empty($data['class'])): ?> <?php echo htmlspecialchars($data['class']); ?><?php endif; ?>"
					id="<?php echo $pane_id; ?>"
					<?php if (! $is_summary): ?> data-mr-lazy-tab="<?php echo $pane_id; ?>"<?php endif; ?>
				>
					<?php if ($is_summary): ?>
						<?php $this->view($data['view'], isset($data['view_vars'])?$data['view_vars']:array(), isset($data['view_path'])?$data['view_path']:conf('view_path'));?>
					<?php endif; ?>
				</div>

			<?php endforeach?>

			</div>
	    </div> <!-- /span 12 -->
	</div> <!-- /row -->
</div>  <!-- /container -->

<script src="<?php echo conf('subdirectory'); ?>assets/js/bootstrap-markdown.js"></script>
<script src="<?php echo conf('subdirectory'); ?>assets/js/bootstrap-tagsinput.min.js"></script>
<script src="<?php echo conf('subdirectory'); ?>assets/js/typeahead.bundle.min.js"></script>
<script src="<?php echo conf('subdirectory'); ?>assets/js/marked.min.js"></script>
<script src="<?php echo conf('subdirectory'); ?>assets/js/munkireport.comment.js"></script>

<?php $this->view('partials/foot'); ?>
