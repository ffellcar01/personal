<?php
/* Copyright (C) 2026
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Module descriptor — caches Product::load_virtual_stock() results in MySQL.
 */
class modVirtualstockcache extends DolibarrModules
{
	/**
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;

		$this->db = $db;

		$this->numero = 500102;

		$this->rights_class = 'virtualstockcache';
		$this->family = 'products';
		$this->module_position = '52';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'ModuleVirtualstockcacheDesc';
		$this->descriptionlong = 'ModuleVirtualstockcacheDesc';
		$this->editor_name = 'Fede Feller';
		$this->editor_url = '';
		$this->version = '1.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'stock';

		$this->module_parts = array(
			'triggers' => 0,
			'login' => 0,
			'substitutions' => 0,
			'menus' => 0,
			'tpl' => 0,
			'barcode' => 0,
			'models' => 0,
			'printing' => 0,
			'theme' => 0,
			'css' => array(),
			'js' => array(),
			'hooks' => array(),
			'moduleforexternal' => 0,
			'websitetemplates' => 0,
		);

		$this->dirs = array();
		$this->config_page_url = array('setup.php@virtualstockcache');
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('virtualstockcache@virtualstockcache');
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(19, 0);
		$this->warnings_activation = array(
			'always' => 'ModuleVirtualstockcacheWarn',
		);

		$this->const = array(
			array(
				'VIRTUALSTOCKCACHE_TTL_SECONDS',
				'chaine',
				'300',
				'Virtual stock cache TTL (seconds)',
				0,
				'current',
				0,
			),
		);
	}

	/**
	 * @param string $options Options
	 * @return int
	 */
	public function init($options = '')
	{
		$result = $this->_load_tables('/custom/virtualstockcache/sql/');
		if ($result <= 0) {
			return -1;
		}
		$this->remove($options);
		$sql = array();
		return $this->_init($sql, $options);
	}

	/**
	 * @param string $options Options
	 * @return int
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
