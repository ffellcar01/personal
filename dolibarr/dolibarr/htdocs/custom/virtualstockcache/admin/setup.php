<?php
/* Copyright (C) 2026
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    virtualstockcache/admin/setup.php
 * \ingroup virtualstockcache
 * \brief   Setup
 */

$res = 0;
if (!$res && !empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
	$res = @include $_SERVER['CONTEXT_DOCUMENT_ROOT'].'/main.inc.php';
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] === $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1)).'/main.inc.php')) {
	$res = @include substr($tmp, 0, ($i + 1)).'/main.inc.php';
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1))).'/main.inc.php')) {
	$res = @include dirname(substr($tmp, 0, ($i + 1))).'/main.inc.php';
}
if (!$res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (!$res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

$langs->loadLangs(array('admin', 'virtualstockcache@virtualstockcache'));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$error = 0;

if ($action === 'update') {
	$ttl = GETPOSTINT('VIRTUALSTOCKCACHE_TTL_SECONDS');
	if ($ttl < 30) {
		$ttl = 30;
	}
	$res = dolibarr_set_const($db, 'VIRTUALSTOCKCACHE_TTL_SECONDS', (string) $ttl, 'chaine', 0, '', $conf->entity);
	if ($res < 0) {
		$error++;
	}
	if (!$error) {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('Error'), null, 'errors');
	}
}

if ($action === 'purge') {
	dol_include_once('custom/virtualstockcache/class/virtualstockcache.class.php');
	if (class_exists('VirtualStockCache')) {
		$n = VirtualStockCache::purgeAll($db);
		if ($n < 0) {
			setEventMessages($langs->trans('Error'), null, 'errors');
		} else {
			setEventMessages($langs->trans('VirtualStockCachePurgeDone').' ('.$n.')', null, 'mesgs');
		}
	}
}

$ttl = getDolGlobalInt('VIRTUALSTOCKCACHE_TTL_SECONDS', 300);
if ($ttl < 30) {
	$ttl = 300;
}

$title = $langs->trans('ModuleVirtualstockcacheName');('', $title, '', '', 0, 0, '', '', '', 'mod-virtualstockcache page-setup');

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($title, $linkback, 'title_setup');

print '<span class="opacitymedium">'.$langs->trans('ModuleVirtualstockcacheDesc').'</span><br><br>';

print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td colspan="2">'.$langs->trans('Parameters').'</td></tr>';
print '<tr class="oddeven">';
print '<td>'.$langs->trans('VIRTUALSTOCKCACHE_TTL_SECONDS').'</td>';
print '<td><input type="number" name="VIRTUALSTOCKCACHE_TTL_SECONDS" value="'.((int) $ttl).'" min="30" class="width100"></td>';
print '</tr>';
print '</table>';

print '<div class="center"><input type="submit" class="button button-save" value="'.$langs->trans('Save').'"></div>';
print '</form>';

print '<br><form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="purge">';
print '<div class="center"><input type="submit" class="button" value="'.$langs->trans('VirtualStockCachePurge').'"></div>';
print '</form>';

llxFooter();
