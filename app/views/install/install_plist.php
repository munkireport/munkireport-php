<?php 
  header("Content-Type: application/xml");
  $version = get_version();

  // We're echoing the header so the '<?' doesn't turn on the PHP interpreter
  echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
	<key>autoremove</key>
	<false/>
	<key>catalogs</key>
	<array>
  	<string>testing</string>
	</array>
	<key>name</key>
	<string>munkireport</string>
	<key>display_name</key>
	<string>Munkireport Install and config</string>
	<key>installer_type</key>
	<string>nopkg</string>
	<key>installs</key>
	<array>
  	<dict>
		<key>path</key>
		<string>/usr/local/munki/munkireport-<?php echo $version; ?></string>
		<key>type</key>
		<string>file</string>
  	</dict>
	</array>
	<key>preinstall_script</key>
	<string>#!/bin/bash
<?php
  $install_base = mr_safe_webhost(conf('webhost'));
  $install_url = $install_base === '' ? '' : $install_base . (string) conf('subdirectory') . 'index.php?/install';
  if ($install_url === '' || preg_match('/[\s\'"`$;&|<>\\\\\n\r()!#*]/', $install_url)) {
      echo "echo 'MunkiReport install URL is not configured' >&amp;2\nexit 1";
  } else {
      echo '/bin/bash -c "$(curl -s --max-time 10 ' . htmlspecialchars($install_url, ENT_QUOTES, 'UTF-8') . ')"';
  }
?></string>
	<key>minimum_os_version</key>
	<string>10.9.0</string>
	<key>unattended_install</key>
	<true/> 
	<key>uninstallable</key>
	<true/>
	<key>uninstall_method</key>
	<string>uninstall_script</string>
	<key>uninstall_script</key>
	<string>#!/bin/sh
rm -rf /usr/local/munki/postflight \
  /usr/local/munki/report_broken_client \
  /usr/local/munki/munkilib/reportcommon.py* \
  /usr/local/munki/munkireport-* \
  /usr/local/munkireport/ \
  /Library/MunkiReport/ \
  /Library/LaunchDaemons/com.github.munkireport.runner.plist \
  /Library/Preferences/MunkiReport.plist
exit 0</string>
	<key>version</key>
	<string><?php echo $version; ?></string>
</dict>
</plist>
