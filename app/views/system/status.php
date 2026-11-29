<?php $this->view('partials/head'); ?>

<style>
/* Extended PHP info modal — denser layout closer to phpinfo() */
.phpinfo-table {
    margin-bottom: 0;
    table-layout: fixed;
    width: 100%;
}
.phpinfo-table > thead > tr > th:first-child,
.phpinfo-table th.phpinfo-key {
    width: 34%;
}
/* Beat Bootstrap .table-responsive nowrap so long configure/paths wrap. */
.phpinfo-table > thead > tr > th,
.phpinfo-table > tbody > tr > th,
.phpinfo-table > tbody > tr > td {
    white-space: normal;
    word-wrap: break-word;
    overflow-wrap: anywhere;
    word-break: break-word;
    vertical-align: top;
}
.phpinfo-table tr.phpinfo-section > th {
    padding-top: 12px;
    padding-bottom: 8px;
}
/* Equal-height panels within each status row (md+) */
@media (min-width: 992px) {
    .mr-status-row {
        display: flex;
        flex-wrap: wrap;
    }
    .mr-status-row > [class*="col-"] {
        display: flex;
    }
    .mr-status-row > [class*="col-"] > .panel {
        width: 100%;
        display: flex;
        flex-direction: column;
    }
    .mr-status-row > [class*="col-"] > .panel > .panel-body {
        flex: 1 1 auto;
    }
}
/* Help cursor on status row labels with tooltips */
.mr-status-row th[data-toggle="tooltip"] {
    cursor: help;
}
</style>

<div class="container">

    <div class="row">
        <div class="col-lg-12">
            <h3 style="margin-top: 0; margin-bottom: 12px;">
                <span data-i18n="system.status"></span>
                <span id="mr-status-version" class="label label-primary" style="display: none;"></span>
            </h3>
            <div id="mr-status-summary" class="alert alert-info" role="status" style="display: none;"></div>
            <div class="btn-group" role="group" style="margin-bottom: 15px;">
                <a id="mr-status-upgrade-db" class="btn btn-default" href="#" data-i18n="system.database.menu_link"></a>
                <a id="mr-status-marketplace" class="btn btn-default" href="#" data-i18n="module_marketplace.module_marketplace"></a>
                <a id="mr-status-widget-gallery" class="btn btn-default" href="#" data-i18n="widget.gallery"></a>
            </div>
        </div>
    </div>

    <div class="row mr-status-row">
        <div id="mr-app" class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title" data-i18n="system.app.title"></h3>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-condensed" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th data-i18n="db.item"></th>
                                <th data-i18n="db.value"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td data-i18n="loading" colspan="2"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="mr-server" class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title" data-i18n="system.server.title"></h3>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-condensed" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th data-i18n="db.item"></th>
                                <th data-i18n="db.value"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td data-i18n="loading" colspan="2"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="mr-auth" class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title" data-i18n="system.auth.title"></h3>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-condensed" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th data-i18n="db.item"></th>
                                <th data-i18n="db.value"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td data-i18n="loading" colspan="2"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row mr-status-row">
        <div id="mr-db" class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title" data-i18n="database"></h3>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-condensed" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th data-i18n="db.item"></th>
                                <th data-i18n="db.value"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td data-i18n="loading" colspan="2"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="mr-php" class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title" data-i18n="php.php"></h3>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-condensed" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th data-i18n="db.item"></th>
                                <th data-i18n="db.value"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td data-i18n="loading" colspan="2"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>  <!-- /container -->

<script>
$(document).on('appReady', function(e, lang) {

    $('#mr-status-upgrade-db').attr('href', appUrl + '/system/show/database');
    $('#mr-status-marketplace').attr('href', appUrl + '/system/show/module_marketplace');
    $('#mr-status-widget-gallery').attr('href', appUrl + '/system/show/widget_gallery');

    var phpIniSizeToBytes = function(value) {
        var s = String(value || '').trim();
        if (s === '' || s === '0' || s === '-1') {
            return Infinity;
        }
        var m = s.match(/^(\d+(?:\.\d+)?)\s*([KMG])B?$/i);
        if (!m) {
            var n = parseFloat(s);
            return isNaN(n) ? 0 : n;
        }
        var num = parseFloat(m[1]);
        var unit = m[2].toUpperCase();
        if (unit === 'K') {
            return num * 1024;
        }
        if (unit === 'M') {
            return num * 1024 * 1024;
        }
        return num * 1024 * 1024 * 1024;
    };

    var yesNoLabel = function(yes, level) {
        var cls = 'label ';
        if (yes) {
            cls += (level === 'warning') ? 'label-warning mr-warn' :
                (level === 'danger') ? 'label-danger mr-warn' : 'label-success';
        } else if (level === 'warning') {
            cls += 'label-warning mr-warn';
        } else {
            cls += 'label-danger mr-warn';
        }
        return $('<span>')
            .addClass(cls)
            .text(yes ? i18n.t('yes') : i18n.t('no'));
    };

    var levelLabel = function(text, level) {
        var cls = 'label';
        if (level === 'danger') {
            cls += ' label-danger mr-warn';
        } else if (level === 'warning') {
            cls += ' label-warning mr-warn';
        } else if (level === 'success') {
            cls += ' label-success';
        } else if (level === 'default') {
            cls += ' label-default';
        } else {
            return document.createTextNode(text);
        }
        return $('<span>').addClass(cls).text(text);
    };

    var coerceDisplayText = function(value) {
        if (value === 'set') {
            return i18n.t('system.set');
        }
        if (value === 'not_set') {
            return i18n.t('system.not_set');
        }
        if (value === 'on') {
            return i18n.t('on');
        }
        if (value === 'off') {
            return i18n.t('off');
        }
        if (value === true) {
            return i18n.t('yes');
        }
        if (value === false) {
            return i18n.t('no');
        }
        return value == null ? '' : String(value);
    };

    // on/set → green, off/not_set → grey, unless an explicit level is provided.
    var stateLabel = function(value, level) {
        var text = coerceDisplayText(value);
        var lvl = level || '';
        if (!lvl) {
            if (value === 'on' || value === 'set') {
                lvl = 'success';
            } else if (value === 'off' || value === 'not_set') {
                lvl = 'default';
            }
        }
        return levelLabel(text, lvl);
    };

    // Tip key = label key + "_tooltip"; skip if missing so raw keys never show.
    var statusTip = function(i18nKey) {
        var tipKey = i18nKey + '_tooltip';
        var tip = i18n.t(tipKey);
        if (!tip || tip === tipKey) {
            return '';
        }
        return tip;
    };

    var statusLabelTh = function(i18nKey, labelOverride) {
        var $th = $('<th>').text(labelOverride != null ? labelOverride : i18n.t(i18nKey));
        var tip = statusTip(i18nKey);
        if (tip) {
            $th.attr({
                'data-toggle': 'tooltip',
                'data-placement': 'top',
                'title': tip
            });
        }
        return $th;
    };

    var initStatusTooltips = function(panelSel) {
        var $nodes = $(panelSel).find('[data-toggle="tooltip"]');
        $nodes.each(function() {
            var $el = $(this);
            if ($el.data('bs.tooltip')) {
                $el.tooltip('destroy');
            }
        });
        $nodes.tooltip({
            placement: 'top',
            container: 'body'
        });
    };

    var appendStatusRow = function(tbody, i18nKey, value, level) {
        var $td = $('<td>');
        if (value === true || value === false) {
            $td.append(yesNoLabel(value, level || ''));
        } else if (value === 'on' || value === 'off' || value === 'set' || value === 'not_set') {
            $td.append(stateLabel(value, level || ''));
        } else {
            var text = coerceDisplayText(value);
            if (level === 'warning' || level === 'danger' || level === 'success' || level === 'default') {
                $td.append(levelLabel(text, level));
            } else {
                $td.text(text);
            }
        }
        tbody.append($('<tr>')
            .append(statusLabelTh(i18nKey))
            .append($td));
    };

    var renderRows = function(panelSel, rows) {
        var tbody = $(panelSel + ' table tbody').empty();
        if (!rows || !rows.length) {
            return;
        }
        for (var i = 0; i < rows.length; i++) {
            appendStatusRow(tbody, rows[i].i18n, rows[i].value, rows[i].level || '');
        }
        initStatusTooltips(panelSel);
    };

    var panelFail = function(panelSel, jqxhr, textStatus, error) {
        var err = textStatus + ', ' + error;
        $(panelSel + ' table tbody')
            .empty()
            .append($('<tr>')
                .append($('<td>')
                    .attr('colspan', 2)
                    .addClass('text-danger')
                    .text(i18n.t('errors.loading', {error: err}))));
    };

    var hasPhpSection = function(data, names) {
        for (var i = 0; i < names.length; i++) {
            if (Object.prototype.hasOwnProperty.call(data, names[i])) {
                return true;
            }
        }
        var lower = {};
        for (var key in data) {
            if (Object.prototype.hasOwnProperty.call(data, key)) {
                lower[String(key).toLowerCase()] = true;
            }
        }
        for (var j = 0; j < names.length; j++) {
            if (lower[String(names[j]).toLowerCase()]) {
                return true;
            }
        }
        return false;
    };

    // phpinfo often returns "local (master)" pairs, e.g. "On (On)" or "8M (8M)".
    var phpLocalValue = function(val) {
        var raw = String(val == null ? '' : val).trim();
        if (raw.indexOf('(') !== -1) {
            raw = raw.split('(')[0].trim();
        }
        return raw;
    };

    // phpinfo booleans arrive as On/Off or enabled/disabled, not JSON true/false.
    var phpFlag = function(val) {
        if (val === true || val === false) {
            return val;
        }
        var s = phpLocalValue(val).toLowerCase();
        if (s === 'on' || s === '1' || s === 'enabled' || s === 'yes') {
            return true;
        }
        if (s === 'off' || s === '0' || s === 'disabled' || s === 'no' || s === '') {
            return false;
        }
        return null;
    };

    var normalizePhpVersion = function(versionStr) {
        var m = String(versionStr || '').match(/(\d+\.\d+(?:\.\d+)?)/);
        return m ? m[1] : String(versionStr || '');
    };

    var parsePhpMinor = function(versionStr) {
        var m = String(versionStr || '').match(/(\d+)\.(\d+)/);
        if (!m) {
            return null;
        }
        return { major: parseInt(m[1], 10), minor: parseInt(m[2], 10) };
    };

    var appVersion = '';
    var phpVersionStr = '';
    var phpData = null;
    var dbData = null;
    var settled = 0;
    var totalRequests = 6;

    var maybeUpdateSummary = function() {
        settled += 1;
        if (settled < totalRequests) {
            return;
        }

        // Version once, in the page title (Marketplace-style).
        if (appVersion) {
            $('#mr-status-version').text(appVersion).show();
        }

        var $root = $('#mr-status-summary').closest('.container');
        var dangerCount = $root.find('.label-danger.mr-warn').length;
        var infoCount = $root.find('.label-warning.mr-warn').length;
        var count = dangerCount + infoCount;
        var issues;
        if (count === 0) {
            issues = i18n.t('system.issues_none');
        } else if (count === 1) {
            issues = i18n.t('system.issues_one');
        } else {
            issues = i18n.t('system.issues_other', {count: count});
        }

        // good → success, warnings → warning (amber), failures → danger
        var alertClass = 'alert-success';
        var labelClass = 'label-success';
        if (dangerCount > 0) {
            alertClass = 'alert-danger';
            labelClass = 'label-danger';
        } else if (infoCount > 0) {
            alertClass = 'alert-warning';
            labelClass = 'label-warning';
        }

        // Issue counter only — MR version is in the title, PHP version is in the PHP panel.
        $('#mr-status-summary')
            .removeClass('alert-success alert-info alert-danger alert-warning')
            .addClass(alertClass)
            .empty()
            .append($('<span>').addClass('label ' + labelClass).text(issues))
            .show();
    };

    var applyPdoDriverWarn = function() {
        if (!phpData || !dbData) {
            return;
        }
        if (!phpData.PDO) {
            return;
        }
        var driver = String(dbData['db.driver'] || '').toLowerCase();
        if (!driver) {
            return;
        }
        var $row = $('#mr-php table tbody tr').filter(function() {
            return $(this).children('th').first().text() === i18n.t('php.pdodrivers');
        });
        if (!$row.length) {
            return;
        }
        var driversRaw = (phpData._checklist && phpData._checklist.pdodrivers)
            || ((phpData.PDO && phpData.PDO['PDO drivers']) ? phpData.PDO['PDO drivers'] : '');
        var driversText = phpLocalValue(driversRaw).toLowerCase().replace(/\s+/g, '');
        if (driversText.indexOf(driver) === -1) {
            var $td = $row.children('td').first().empty();
            $td.append(levelLabel(String(phpLocalValue(driversRaw) || i18n.t('no')), 'warning'));
        }
    };

    // Application
    $.getJSON(appUrl + '/system/AppInfo')
        .done(function(data) {
            appVersion = data.version || '';
            renderRows('#mr-app', data.rows);
        })
        .fail(function(jqxhr, textStatus, error) {
            panelFail('#mr-app', jqxhr, textStatus, error);
        })
        .always(maybeUpdateSummary);

    // Server
    $.getJSON(appUrl + '/system/ServerInfo')
        .done(function(data) {
            renderRows('#mr-server', data.rows);
        })
        .fail(function(jqxhr, textStatus, error) {
            panelFail('#mr-server', jqxhr, textStatus, error);
        })
        .always(maybeUpdateSummary);

    // Authentication
    $.getJSON(appUrl + '/system/AuthenticationAndAuthorization')
        .done(function(data) {
            renderRows('#mr-auth', data.rows);
        })
        .fail(function(jqxhr, textStatus, error) {
            panelFail('#mr-auth', jqxhr, textStatus, error);
        })
        .always(maybeUpdateSummary);

    // Database
    $.getJSON(appUrl + '/system/DataBaseInfo')
        .done(function(data) {
            dbData = data;
            var tbody = $('#mr-db table tbody').empty();
            var order = [
                'db.driver', 'db.host', 'db.port', 'db.name', 'db.user',
                'db.connectable', 'db.writable', 'db.size', 'version', 'db.error'
            ];
            for (var i = 0; i < order.length; i++) {
                var prop = order[i];
                if (!Object.prototype.hasOwnProperty.call(data, prop)) {
                    continue;
                }
                if (prop === 'db.error' && !data[prop]) {
                    continue;
                }
                var val = data[prop];
                var $td = $('<td>');
                if (val === false || val === true) {
                    $td.append(yesNoLabel(val));
                } else if (prop === 'db.size' && val !== '' && val !== null && val !== undefined) {
                    $td.text(parseFloat(val).toFixed(2) + ' MB');
                } else if (prop === 'db.error') {
                    $td.append(levelLabel(String(val), 'danger'));
                } else {
                    $td.text(val == null ? '' : String(val));
                }
                var labelKey = prop === 'db.error' ? 'error' : prop;
                // version uses the global "version" label; tip lives under db.version_tooltip.
                var tipKey = prop === 'version' ? 'db.version' : labelKey;
                tbody.append($('<tr>')
                    .append(statusLabelTh(tipKey, i18n.t(labelKey)))
                    .append($td));
            }
            initStatusTooltips('#mr-db');
            applyPdoDriverWarn();
        })
        .fail(function(jqxhr, textStatus, error) {
            panelFail('#mr-db', jqxhr, textStatus, error);
        })
        .always(maybeUpdateSummary);

    // Pending migrations (admins already on this page)
    $.getJSON(appUrl + '/database/migrationsPending')
        .done(function(data) {
            var count = data && !data.error ? (parseInt(data.count, 10) || 0) : 0;
            $('#mr-status-migrations-warn').remove();
            if (count > 0) {
                $('#mr-status-upgrade-db')
                    .removeClass('btn-default')
                    .addClass('btn-warning');
                // sr-only marker so maybeUpdateSummary counts this as a warning.
                $('<span>')
                    .attr('id', 'mr-status-migrations-warn')
                    .addClass('label label-warning mr-warn sr-only')
                    .text(count === 1
                        ? i18n.t('system.database.pending_one')
                        : i18n.t('system.database.pending_other', { count: count }))
                    .insertAfter('#mr-status-upgrade-db');
            } else {
                $('#mr-status-upgrade-db')
                    .removeClass('btn-warning')
                    .addClass('btn-default');
            }
        })
        .always(maybeUpdateSummary);

    // PHP
    $.getJSON(appUrl + '/system/phpInfo')
        .done(function(data) {
            phpData = data;
            var tbody = $('#mr-php table tbody').empty();

            // Split server "local (master)" pairs back into columns for the modal.
            var parseLocalMaster = function(val) {
                var s = String(val == null ? '' : val);
                var idx = s.lastIndexOf(' (');
                if (idx !== -1 && s.charAt(s.length - 1) === ')') {
                    return {
                        local: s.substring(0, idx),
                        master: s.substring(idx + 2, s.length - 1)
                    };
                }
                return {local: s, master: null};
            };
            var phpinfoValueCell = function(text) {
                var $td = $('<td>');
                if (text === '' || text === 'no value') {
                    $td.append($('<em>').addClass('text-muted').text(i18n.t('php.no_value')));
                } else {
                    $td.text(text);
                }
                return $td;
            };

            var phpinfo = $('<table>').addClass('table table-striped table-condensed phpinfo-table');
            phpinfo.append($('<thead>').append($('<tr>')
                .append($('<th>').text(i18n.t('php.directive')))
                .append($('<th>').text(i18n.t('php.local_value')))
                .append($('<th>').text(i18n.t('php.master_value')))));
            var phpinfoBody = $('<tbody>').appendTo(phpinfo);

            for (var section in data) {
                if (!Object.prototype.hasOwnProperty.call(data, section)) {
                    continue;
                }
                // Skip internal checklist payload and any leftover sensitive sections.
                if (section.charAt(0) === '_' ||
                    section === 'Apache Environment' ||
                    section === 'Environment' ||
                    section === 'PHP Variables') {
                    continue;
                }
                var sectionRows = data[section];
                if (!sectionRows || typeof sectionRows !== 'object') {
                    continue;
                }
                var sectionKeys = Object.keys(sectionRows);
                if (!sectionKeys.length) {
                    continue;
                }

                phpinfoBody.append($('<tr>').addClass('phpinfo-section')
                    .append($('<th>')
                        .attr('colspan', 3)
                        .addClass('info')
                        .text(section)));

                for (var r = 0; r < sectionKeys.length; r++) {
                    var sectiondata = sectionKeys[r];
                    var raw = sectionRows[sectiondata];

                    // Single-cell phpinfo rows land as numeric keys — full-width value.
                    if (/^\d+$/.test(sectiondata)) {
                        phpinfoBody.append($('<tr>')
                            .append(phpinfoValueCell(String(raw)).attr('colspan', 3)));
                        continue;
                    }

                    var parts = parseLocalMaster(raw);
                    var $row = $('<tr>')
                        .append($('<th>').addClass('phpinfo-key').text(sectiondata))
                        .append(phpinfoValueCell(parts.local));
                    if (parts.master !== null) {
                        $row.append(phpinfoValueCell(parts.master));
                    } else {
                        $row.children('td').attr('colspan', 2);
                    }
                    phpinfoBody.append($row);
                }
            }

            var checklist = (data._checklist && typeof data._checklist === 'object') ? data._checklist : null;
            var phpVersionRaw = (checklist && checklist.version)
                || (data.Core && data.Core['PHP Version'])
                || (data.phpinfo && (data.phpinfo[0] || data.phpinfo['0']))
                || 'Could not find version';
            var phpVersion = normalizePhpVersion(phpVersionRaw);
            phpVersionStr = phpVersion;

            var list;
            if (checklist) {
                list = [
                    {key: 'php.version', value: phpVersion},
                    {key: 'php.dom', value: !!checklist.dom},
                    {key: 'php.openssl', value: !!checklist.openssl},
                    {key: 'php.json', value: !!checklist.json},
                    {key: 'php.mbstring', value: !!checklist.mbstring},
                    {key: 'php.fileinfo', value: !!checklist.fileinfo},
                    {key: 'php.libxml', value: !!checklist.libxml},
                    {key: 'php.allow_url_fopen', value: !!checklist.allow_url_fopen},
                    {key: 'php.pdo', value: !!checklist.pdo},
                    {key: 'php.pdodrivers', value: checklist.pdodrivers || false},
                    {key: 'php.memory_limit', value: checklist.memory_limit},
                    {key: 'php.max_execution_time', value: checklist.max_execution_time},
                    {key: 'php.post_max_size', value: checklist.post_max_size},
                    {key: 'php.upload_max_filesize', value: checklist.upload_max_filesize}
                ];
            } else {
                // Legacy fallback for older phpInfo payloads.
                var coreVars = data.Core ? data.Core : (data['HTTP Headers Information'] ? data['HTTP Headers Information'] : {});
                list = [
                    {key: 'php.version', value: phpVersion},
                    {key: 'php.dom', value: data.dom ? data.dom['DOM/XML'] : false},
                    {key: 'php.openssl', value: hasPhpSection(data, ['openssl', 'OpenSSL'])},
                    {key: 'php.json', value: hasPhpSection(data, ['json', 'JSON'])},
                    {key: 'php.mbstring', value: hasPhpSection(data, ['mbstring'])},
                    {key: 'php.fileinfo', value: hasPhpSection(data, ['fileinfo'])},
                    {key: 'php.libxml', value: hasPhpSection(data, ['libxml', 'dom'])},
                    {key: 'php.allow_url_fopen', value: coreVars['allow_url_fopen'] || false},
                    {key: 'php.pdo', value: data.PDO ? data.PDO['PDO support'] : false},
                    {key: 'php.pdodrivers', value: data.PDO ? data.PDO['PDO drivers'] : false},
                    {key: 'php.memory_limit', value: coreVars['memory_limit']},
                    {key: 'php.max_execution_time', value: coreVars['max_execution_time']},
                    {key: 'php.post_max_size', value: coreVars['post_max_size']},
                    {key: 'php.upload_max_filesize', value: coreVars['upload_max_filesize']}
                ];
            }

            var phpVerParts = parsePhpMinor(phpVersion);
            var phpTooOld = phpVerParts && (phpVerParts.major < 8 || (phpVerParts.major === 8 && phpVerParts.minor < 2));

            for (var i = 0; i < list.length; i++) {
                var prop = list[i].key;
                var rawVal = list[i].value;
                var $td = $('<td>');

                if (prop === 'php.version') {
                    $td.append(levelLabel(String(rawVal), phpTooOld ? 'danger' : 'success'));
                } else if (prop === 'php.post_max_size' || prop === 'php.upload_max_filesize') {
                    // Client posts are compressed; 2M is enough for this install.
                    var sized = phpLocalValue(rawVal);
                    if (phpIniSizeToBytes(sized) < 2 * 1024 * 1024) {
                        $td.text(sized + ' — ');
                        $td.append(levelLabel(i18n.t('php.recommended', {size: '2M'}), 'warning'));
                    } else {
                        $td.text(sized);
                    }
                } else if (prop === 'php.memory_limit' || prop === 'php.max_execution_time' || prop === 'php.pdodrivers') {
                    // 0 / -1 are real ini values (unlimited), not Off — informational only.
                    // PDO drivers stay plain when healthy; applyPdoDriverWarn() may flag a mismatch.
                    if (rawVal === false) {
                        $td.append(yesNoLabel(false));
                    } else {
                        $td.text(phpLocalValue(rawVal).replace(/,\s+/g, ', '));
                    }
                } else {
                    var flag = phpFlag(rawVal);
                    if (flag === true || flag === false) {
                        $td.append(yesNoLabel(flag));
                    } else {
                        $td.text(phpLocalValue(rawVal));
                    }
                }

                tbody.append($('<tr>')
                    .append(statusLabelTh(prop))
                    .append($td));
            }

            applyPdoDriverWarn();

            var $moreInfo = $('<button>')
                    .attr('type', 'button')
                    .addClass('btn btn-info')
                    .text(i18n.t('php.moreinfo'));
            var moreInfoTip = statusTip('php.moreinfo');
            if (moreInfoTip) {
                $moreInfo.attr({
                    'data-toggle': 'tooltip',
                    'data-placement': 'top',
                    'title': moreInfoTip
                });
            }
            $('#mr-php .panel-body')
                .append($moreInfo
                    .click(function(){
                        var $cancel = $('#myModal .modal-footer button[data-dismiss="modal"]').not('.ok');
                        $('#myModal .modal-dialog').removeClass('modal-sm').addClass('modal-lg');
                        $('#myModal .modal-title')
                            .empty()
                            .append(i18n.t('php.moreinfo'));
                        $('#myModal .modal-body')
                            .empty()
                            .append(phpinfo);

                        $cancel.hide();
                        $('#myModal button.ok').text(i18n.t('dialog.close'));

                        $('#myModal button.ok')
                            .off()
                            .click(function(){$('#myModal').modal('hide')});

                        $('#myModal')
                            .one('hidden.bs.modal', function(){
                                $('#myModal .modal-dialog').removeClass('modal-lg');
                                $cancel.show();
                            })
                            .modal('show');
                    }));
            initStatusTooltips('#mr-php');
        })
        .fail(function(jqxhr, textStatus, error) {
            panelFail('#mr-php', jqxhr, textStatus, error);
        })
        .always(maybeUpdateSummary);

    // Toolbar button tips (static markup).
    ['#mr-status-upgrade-db', '#mr-status-marketplace', '#mr-status-widget-gallery']
        .forEach(function(sel) {
            var tipKey = {
                '#mr-status-upgrade-db': 'system.database.menu_link_tooltip',
                '#mr-status-marketplace': 'module_marketplace.module_marketplace_tooltip',
                '#mr-status-widget-gallery': 'widget.gallery_tooltip'
            }[sel];
            var tip = tipKey ? i18n.t(tipKey) : '';
            if (tip && tip !== tipKey) {
                $(sel).attr({
                    'data-toggle': 'tooltip',
                    'data-placement': 'bottom',
                    'title': tip
                });
            }
        });
    $('.btn-group[role="group"]').find('[data-toggle="tooltip"]').tooltip({
        placement: 'bottom',
        container: 'body'
    });
});
</script>

<?php $this->view('partials/foot'); ?>
