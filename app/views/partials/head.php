<!doctype html>
<html class="no-js" lang="en">

<head>
	<meta name=apple-mobile-web-app-capable content=yes>
	<meta content="text/html; charset=utf-8" http-equiv="content-type" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="csrf-token" content="<?php echo getCSRF();?>">

	<title><?php echo conf('sitename'); ?></title>
	<link rel="stylesheet" href="<?php echo conf('subdirectory'); ?>assets/themes/<?php echo sess_get('theme', 'Default')?>/bootstrap.min.css" id="bootstrap-stylesheet" />
	<link rel="stylesheet" href="<?php echo conf('subdirectory'); ?>assets/nvd3/nv.d3.min.css" />
	<link rel="stylesheet" href="<?php echo conf('subdirectory'); ?>assets/themes/<?php echo sess_get('theme', 'Default')?>/nvd3.override.css" id="nvd3-override-stylesheet" />
	<link rel="stylesheet" href="<?php echo conf('subdirectory'); ?>assets/css/style.css" />
	<link rel="stylesheet" media="screen" href="<?php echo conf('subdirectory'); ?>assets/css/datatables.min.css" />
	<link href="<?php echo conf('subdirectory'); ?>assets/css/font-awesome.min.css" rel="stylesheet">
  <!--favicons-->
	<link rel="apple-touch-icon" sizes="180x180" href="<?php echo conf('subdirectory'); ?>assets/images/favicons/apple-touch-icon.png">
	<link rel="icon" type="image/png" href="<?php echo conf('subdirectory'); ?>assets/images/favicons/favicon-32x32.png" sizes="32x32">
	<link rel="icon" type="image/png" href="<?php echo conf('subdirectory'); ?>assets/images/favicons/favicon-16x16.png" sizes="16x16">
	<link rel="manifest" href="<?php echo conf('subdirectory'); ?>assets/images/favicons/manifest.json">
	<link rel="mask-icon" href="<?php echo conf('subdirectory'); ?>assets/images/favicons/safari-pinned-tab.svg" color="#5d5858">
	<link rel="shortcut icon" href="<?php echo conf('subdirectory'); ?>assets/images/favicons/favicon.ico">
	<meta name="msapplication-config" content="<?php echo conf('subdirectory'); ?>assets/images/favicons/browserconfig.xml">
	<meta name="theme-color" content="#5d5858">
  <!--end of favicons-->
	<?php if(conf('custom_css')): ?>
	<link rel="stylesheet" href="<?php echo conf('custom_css'); ?>" />
	<?php endif; ?>

	<?php if (isset($_SESSION['user']) && (conf('navbar_fixed') || conf('client_titlebar_sticky'))) : ?>
		<style>
			/* Layering when sticky chrome is on (titlebar 10050, navbar 10060, modals 10080). */
			body.mr-client-titlebar-sticky .tooltip,
			body.mr-navbar-fixed .tooltip {
				z-index: 10090 !important;
			}
			body.mr-client-titlebar-sticky .modal-backdrop,
			body.mr-navbar-fixed .modal-backdrop {
				z-index: 10070;
			}
			body.mr-client-titlebar-sticky .modal,
			body.mr-navbar-fixed .modal {
				z-index: 10080;
			}
			<?php if (conf('navbar_fixed')) : ?>
			body.mr-navbar-fixed { padding-top: 60px; }
			html { scroll-padding-top: 70px; }
			header.navbar.navbar-fixed-top {
				min-height: 40px;
				z-index: 10060;
				transition: box-shadow 0.2s ease;
			}
			header.navbar.navbar-fixed-top .navbar-brand {
				height: 40px;
				padding-top: 9px;
				padding-bottom: 9px;
				font-size: 14px;
				display: inline-flex;
				align-items: center;
			}
			header.navbar.navbar-fixed-top .navbar-nav > li > a {
				padding-top: 9px;
				padding-bottom: 9px;
			}
			header.navbar.navbar-fixed-top .navbar-toggle {
				margin-top: 4px;
				margin-bottom: 4px;
			}
			body.mr-navbar-fixed.mr-nav-scrolled header.navbar.navbar-fixed-top {
				box-shadow:
					0 1px 0 rgba(255, 255, 255, 0.1),
					0 4px 14px rgba(0, 0, 0, 0.18);
			}
			body.mr-navbar-fixed header.navbar.navbar-fixed-top > .mr-navbar-gap {
				display: none;
				position: absolute;
				left: 0;
				right: 0;
				top: 100%;
				height: 13px;
				z-index: -1;
				background-color: var(--mr-sticky-titlebar-bg, transparent);
				pointer-events: none;
			}
			body.mr-navbar-fixed:not(:has(.mr-client-titlebar)) header.navbar.navbar-fixed-top > .mr-navbar-gap {
				display: block;
			}
			@media (prefers-reduced-motion: reduce) {
				header.navbar.navbar-fixed-top {
					transition: none;
				}
			}
			<?php endif; ?>
			<?php if (conf('client_titlebar_sticky')) : ?>
			body.mr-client-titlebar-sticky .mr-client-titlebar {
				position: sticky;
				top: 0;
				z-index: 10050;
				padding-top: 5px;
				padding-bottom: 5px;
				background-color: var(--mr-sticky-titlebar-bg, transparent);
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .input-group > .form-control,
			body.mr-client-titlebar-sticky .mr-client-titlebar .input-group-btn > .btn {
				height: 34px;
				padding-top: 4px;
				padding-bottom: 4px;
				box-sizing: border-box;
				line-height: 24px;
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .tab-btn {
				font-size: 16px;
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar #archive_button {
				margin-left: 6px !important;
				border-top-left-radius: 4px !important;
				border-bottom-left-radius: 4px !important;
			}
			body.mr-navbar-fixed.mr-client-titlebar-sticky .mr-client-titlebar {
				top: 40px;
				padding-top: 13px;
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs,
			body.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu {
				overflow-y: auto;
				scrollbar-gutter: stable;
				scrollbar-width: thin;
				scrollbar-color: rgba(128, 128, 128, 0.65) rgba(128, 128, 128, 0.22);
			}
			body.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu {
				max-height: calc(100vh - 60px);
			}
			body.mr-navbar-fixed.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu {
				max-height: calc(100vh - 60px);
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs {
				max-height: calc(100vh - 62px);
			}
			body.mr-navbar-fixed.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs {
				max-height: calc(100vh - 99px);
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs::-webkit-scrollbar,
			body.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu::-webkit-scrollbar {
				width: 8px;
				background-color: rgba(128, 128, 128, 0.22);
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs::-webkit-scrollbar-track,
			body.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu::-webkit-scrollbar-track {
				background-color: rgba(128, 128, 128, 0.22);
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs::-webkit-scrollbar-thumb,
			body.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu::-webkit-scrollbar-thumb {
				background-color: rgba(128, 128, 128, 0.65);
				border-radius: 4px;
				border: 2px solid transparent;
				background-clip: padding-box;
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs::-webkit-scrollbar-thumb:hover,
			body.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu::-webkit-scrollbar-thumb:hover {
				background-color: rgba(128, 128, 128, 0.85);
			}
			body.mr-client-titlebar-sticky .mr-client-titlebar .dropdown-menu.client-tabs > li > a,
			body.mr-client-titlebar-sticky header.navbar .nav.navbar-nav > li > .dropdown-menu > li > a {
				padding-right: 28px;
			}
			<?php endif; ?>
		</style>
	<?php endif; ?>


	<?php if(isset($stylesheets)):?>
	<?php foreach($stylesheets as $stylesheet):?>
	<link rel="stylesheet" href="<?php echo conf('subdirectory'); ?>assets/css/<?php echo $stylesheet; ?>" />
	<?php endforeach?>
	<?php endif?>

	<script>
		var baseUrl = "<?php echo conf('subdirectory'); ?>",
			appUrl = "<?php echo rtrim(url(), '/'); ?>",
			default_theme = "<?php echo conf('default_theme'); ?>",
			businessUnitsEnabled = <?php echo conf('enable_business_units') ? 'true' : 'false'; ?>;
			isAdmin = <?php echo $_SESSION['role'] == 'admin' ? 'true' : 'false'; ?>;
			isManager = <?php echo $_SESSION['role'] == 'manager' ? 'true' : 'false'; ?>;
			isArchiver = <?php echo $_SESSION['role'] == 'archiver' ? 'true' : 'false'; ?>;
	</script>

	<script src="<?php echo conf('subdirectory'); ?>assets/js/jquery.js"></script>

	<script>
		// Include csrf in all requests
		$.ajaxSetup({
			headers: {
				'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
			}
		});
	</script>

<?php
	if (isset($_SESSION['user']) && conf('listing_sticky_first_column')) {
		$sticky_script = 'clients/sticky_first_column.js';
		if (!isset($scripts) || !is_array($scripts)) {
			$scripts = [];
		}
		if (!in_array($sticky_script, $scripts, true)) {
			array_unshift($scripts, $sticky_script);
		}
	}
	if (isset($scripts))
		foreach($scripts as $script): ?>
	<script src="<?php echo conf('subdirectory'); ?>assets/js/<?php echo $script; ?>" type="text/javascript"></script>
<?php endforeach; ?>

</head>

	<?php
	$body_classes = [];
	if (isset($_SESSION['user'])) {
		if (conf('navbar_fixed')) {
			$body_classes[] = 'mr-navbar-fixed';
		}
		if (conf('client_titlebar_sticky')) {
			$body_classes[] = 'mr-client-titlebar-sticky';
		}
		if (conf('listing_sticky_first_column')) {
			$body_classes[] = 'mr-listing-sticky-first-col';
		}
	}
	?>
<body<?php echo $body_classes ? ' class="' . htmlspecialchars(implode(' ', $body_classes)) . '"' : ''; ?>>

	<?php if (isset($_SESSION['user']) && conf('navbar_fixed')) : ?>
	<script>
	(function () {
		var AFTER = 24;
		var ticking = false;
		function sync() {
			var y = window.pageYOffset || document.documentElement.scrollTop || 0;
			document.body.classList.toggle('mr-nav-scrolled', y > AFTER);
		}
		function onScroll() {
			if (ticking) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame(function () {
				ticking = false;
				sync();
			});
		}
		sync();
		window.addEventListener('scroll', onScroll, { passive: true });
	})();
	</script>
	<?php endif; ?>

	<?php if (isset($_SESSION['user']) && (conf('navbar_fixed') || conf('client_titlebar_sticky'))) : ?>
	<script>
	(function () {
		function mrSyncStickyTitlebarBg() {
			var bg = window.getComputedStyle(document.body).backgroundColor;
			if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
				document.documentElement.style.setProperty('--mr-sticky-titlebar-bg', bg);
			}
		}
		mrSyncStickyTitlebarBg();
		window.mrSyncStickyTitlebarBg = mrSyncStickyTitlebarBg;
	})();
	</script>
	<?php endif; ?>

	<?php if( isset($_SESSION['user'])):?>
	<?php $modules = getMrModuleObj()->loadInfo(); ?>
	<?php $dashboard = getDashboard()->loadAll();?>
	
<header class="navbar navbar-default <?php echo conf('navbar_fixed') ? 'navbar-fixed-top' : 'navbar-static-top'; ?> bs-docs-nav" role="banner">
	<?php if (conf('navbar_fixed')) : ?>
	<div class="mr-navbar-gap" aria-hidden="true"></div>
	<?php endif; ?>
	<div class="container">
		<div class="navbar-header">
			<button class="navbar-toggle" type="button" data-toggle="collapse" data-target=".bs-navbar-collapse">
				<span class="sr-only">Toggle navigation</span>
				<span class="icon-bar"></span>
				<span class="icon-bar"></span>
				<span class="icon-bar"></span>
			</button>
			<a class="navbar-brand" href="<?php echo url(''); ?>"><?php echo conf('sitename'); ?></a>
		</div>
		<nav class="collapse navbar-collapse bs-navbar-collapse" role="navigation">
			<ul class="nav navbar-nav">
				<?php $page = $GLOBALS[ 'engine' ]->get_uri_string(); ?>
				
				<?php if($dashboard->getCount() === 1):?>
				<li <?php echo $page==''?'class="active"':''; ?>>
					<a href="<?php echo url(); ?>">
						<i class="fa fa-th-large"></i>
						<span class="visible-lg-inline" data-i18n="nav.main.dashboard"></span>
					</a>
				</li>
				<?php else:?>
					<?php $url = 'show/dashboard/'; ?>
					<li class="dropdown<?php echo strpos($page, $url)===0?' active':''; ?>">
						<a href="#" class="dropdown-toggle" data-toggle="dropdown">
							<i class="fa fa-th-large"></i>
							<span data-i18n="nav.main.dashboard_plural"></span>
							<b class="caret"></b>
						</a>
						<ul class="dashboard dropdown-menu">

							<?php foreach($dashboard->getDropdownData('show/dashboard', $page) as $item): ?>

								<li class="<?=$item->class?>">
									<a href="<?=$item->url?>">
										<span class="pull-right"><?=strtoupper($item->hotkey)?></span>
										<span class="dropdown-link-text "><?=$item->display_name?></span>
									</a>
								</li>

							<?php endforeach; ?>

						</ul>

					</li>
				<?php endif?>

				<?php $url = 'show/reports/'; ?>
				<li class="dropdown<?php echo strpos($page, $url)===0?' active':''; ?>">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<i class="fa fa-bar-chart-o"></i>
						<span data-i18n="nav.main.reports"></span>
						<b class="caret"></b>
					</a>
					<ul class="report dropdown-menu">

						<?php foreach($modules->getDropdownData('reports', 'show/report', $page) as $item): ?>

							<li class="<?=$item->class?>">
							<a href="<?=$item->url?>" data-i18n="<?=$item->i18n?>"></a>
							</li>

						<?php endforeach; ?>

					</ul>

				</li>

				<?php $url = 'show/listing/'; ?>
				<li class="dropdown<?php echo strpos($page, $url)===0?' active':''; ?>">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<i class="fa fa-list-alt"></i>
						<span data-i18n="nav.main.listings"></span>
						<b class="caret"></b>
					</a>
					<ul class="listing dropdown-menu">

						<?php foreach($modules->getDropdownData('listings', 'show/listing', $page) as $item): ?>

							<li class="<?=$item->class?>">
							<a href="<?=$item->url?>" data-i18n="<?=$item->i18n?>"></a>
							</li>

						<?php endforeach; ?>

					</ul>

				</li>

				<?php if($_SESSION['role'] == 'admin'):?>
				<?php $url = 'admin/show/'; ?>
				<li class="dropdown<?php echo strpos($page, $url)===0?' active':''; ?>">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<i class="fa fa-list-alt"></i>
						<span data-i18n="nav.main.admin"></span>
						<b class="caret"></b>
					</a>
					<ul class="admin dropdown-menu">

						<?php foreach(scandir(conf('view_path').'admin') as $list_url): ?>

							<?php if( strpos($list_url, 'php')): ?>
							<?php $page_url = $url.strtok($list_url, '.'); ?>

							<li<?php echo strpos($page, $page_url)===0?' class="active"':''; ?>>
								<a href="<?php echo url($url.strtok($list_url, '.')); ?>" data-i18n="nav.admin.<?php echo $name = strtok($list_url, '.'); ?>"></a>
							</li>

							<?php endif; ?>

						<?php endforeach; ?>
						<?php foreach($modules->getDropdownData('admin_pages', 'module', $page) as $item): ?>

							<li class="<?=$item->class?>">
								<a href="<?=$item->url?>" data-i18n="<?=$item->i18n?>"></a>
							</li>

						<?php endforeach; ?>

					</ul>

				</li>
				<?php endif?>

				<li>
					<a href="#" id="filter-popup" class="filter-popup">
						<i class="fa fa-filter"></i>
					</a>
				</li>

			</ul><!-- nav navbar-nav -->

			<ul class="nav navbar-nav navbar-right">

				<li class="dropdown">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<i class="fa fa-wrench"></i>
					</a>
					<ul class="dropdown-menu theme">

							<?php foreach(scandir(PUBLIC_ROOT.'assets/themes') AS $theme): ?>

								<?php if( $theme != 'fonts' && strpos($theme, '.') === false):?>

								<li><a data-switch="<?php echo $theme; ?>" href="#"><?php echo $theme; ?></a></li>

								<?php endif; ?>

							<?php endforeach; ?>

						</ul>
				</li>


				<li class="dropdown">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<i class="fa fa-globe"></i>
					</a>
					<ul class="dropdown-menu locale">

							<?php foreach(scandir(PUBLIC_ROOT.'assets/locales') AS $list_url): ?>

								<?php if( strpos($list_url, 'json')):?>

								<?php $lang = strtok($list_url, '.'); ?>

								<li><a href="<?php echo url($page, false, ['setLng' => $lang]); ?>" data-i18n="nav.lang.<?php echo $lang; ?>"><?php echo $lang; ?></a></li>

								<?php endif; ?>

							<?php endforeach; ?>

						</ul>
				</li>

				<?php if( ! array_key_exists('auth_noauth', conf('auth'))): // Hide user menu if auth_noauth?>

				<li class="dropdown">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<i class="fa fa-user"></i> <?php echo $_SESSION['user']; ?>
						<b class="caret"></b>
					</a>
					<ul class="dropdown-menu">
					<?php if( ! array_key_exists('auth_env', conf('auth'))): // Hide logout menu item if auth_env?>
						<li>
							<a href="<?php echo url('auth/logout'); ?>">
								<i class="fa fa-power-off"></i>
								<span data-i18n="nav.user.logout"></span>
							</a>
						</li>
					<?php endif; ?>
					</ul>
				</li>

				<?php endif; ?>

				<?php if(conf('show_help')):?>
				
				<li>
						<a href="<?php echo conf('help_url');?>" target="_blank">
								<i class="fa fa-question"></i>
						</a>
				</li>
				
				<?php endif; ?>

			</ul>

		</nav>
	</div>
</header>



	<?php endif; ?>
