<?php
/* Copyright (C) 2026 David GLANTERNIK <https://dippo.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    htdocs/custom/zfacturecourrier/admin/zfacturecourrier_setup.php
 * \ingroup zfacturecourrier
 * \brief   Setup page of module zFacturecourrier.
 */

// Load Dolibarr environment
// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}
$langs->loadLangs(array('admin', 'errors', 'zfacturecourrier@zfacturecourrier'));

$action = GETPOST('action', 'aZ09');

if (!$user->admin) {
	accessforbidden();
}

$bodyfile = DOL_DATA_ROOT . '/zfacturecourrier/corps_lettre.txt';

$error = 0;

/*
 * Actions
 */

if ($action == 'update') {
	$merge = GETPOST('ZFACTURECOURIER_MERGE', 'alpha');
	$envelope = GETPOST('ZFACTURECOURIER_ENVELOPE', 'alpha');
	$body = (string) GETPOST('zfc_body', 'restricthtml');

	dolibarr_set_const($db, 'ZFACTURECOURIER_MERGE', ($merge ? 1 : 0), 'yesno', 0, '', $conf->entity);
	dolibarr_set_const($db, 'ZFACTURECOURIER_ENVELOPE', ($envelope ? 1 : 0), 'yesno', 0, '', $conf->entity);

	dol_mkdir(DOL_DATA_ROOT . '/zfacturecourrier');
	if (trim($body) !== '') {
		$res = file_put_contents($bodyfile, $body);
	} else {
		// Empty body: back to the default translation
		$res = (dol_is_file($bodyfile) ? dol_delete_file($bodyfile) : true);
	}
	if ($res === false) {
		setEventMessages($langs->trans('ZFcErrorSaveBody', $bodyfile), null, 'errors');
	}

	setEventMessages($langs->trans('SetupSaved'), null);
	header('Location: ' . $_SERVER['PHP_SELF']);
	exit;
}


/*
 * View
 */

llxHeader('', $langs->trans('ZFcSetup'), '', '', 0, 0, '', '', '', 'mod-zfacturecourrier page-admin');

$linkback = '<a href="' . (DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1') . '">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($langs->trans('ZFcSetup'), $linkback, 'title_setup');

$currentbody = '';
if (dol_is_file($bodyfile)) {
	$currentbody = (string) file_get_contents($bodyfile);
} else {
	$currentbody = str_replace('\n', "\n", $langs->transnoentities('ZFcDefaultBody'));
}

print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="update">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td colspan="2">' . $langs->trans('Parameter') . '</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>' . $langs->trans('ZFcMerge') . '<br><span class="small">' . $langs->trans('ZFcMergeHelp') . '</span></td>';
print '<td class="center">';
print '<input type="checkbox" name="ZFACTURECOURIER_MERGE" value="1"' . (getDolGlobalInt('ZFACTURECOURIER_MERGE', 1) ? ' checked' : '') . '>';
print '</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>' . $langs->trans('ZFcEnvelope') . '<br><span class="small">' . $langs->trans('ZFcEnvelopeHelp') . '</span></td>';
print '<td class="center">';
print '<input type="checkbox" name="ZFACTURECOURIER_ENVELOPE" value="1"' . (getDolGlobalInt('ZFACTURECOURIER_ENVELOPE') ? ' checked' : '') . '>';
print '</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td colspan="2">';
print $langs->trans('ZFcBody') . '<br><span class="small">' . $langs->trans('ZFcBodyHelp') . '</span><br>';
print '<textarea name="zfc_body" rows="10" class="quatrevingtpercentpercent" style="margin-top: 4px;">' . dol_escape_htmltag($currentbody, 1, 1) . '</textarea>';
print '</td>';
print '</tr>';

print '</table>';

print '<div class="tabsAction">';
print '<input type="submit" class="button" value="' . $langs->trans('Save') . '">';
print '</div>';

print '</form>';

print '<div class="info">' . $langs->trans('ZFcSetupInfo') . '</div>';

// End of page
llxFooter();
$db->close();
