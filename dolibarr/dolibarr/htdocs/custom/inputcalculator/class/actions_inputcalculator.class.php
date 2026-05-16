<?php
/* Copyright (C) 2025 SuperAdmin <a.weer.wolf@gmail.com>
 * Copyright (C) 2024		MDW							<mdeweerd@users.noreply.github.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    inputcalculator/class/actions_inputcalculator.class.php
 * \ingroup inputcalculator
 * \brief   Example hook overload.
 *
 * Put detailed description here.
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';
dol_include_once('/inputcalculator/class/inputcalculatorsetup.class.php','SetUp');

// require_once DOL_DOCUMENT_ROOT.'/master.inc.php'; // Load $user and permissions
// require_once DOL_DOCUMENT_ROOT.'/main.inc.php'; // Load $user and permissions

/**
 * Class ActionsInputCalculator
 */
class ActionsInputCalculator extends CommonHookActions
{

	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var array Errors
	 */
	public $errors = array();


	/**
	 * @var array Hook results. Propagated to $hookmanager->resArray for later reuse
	 */
	public $results = array();

	/**
	 * @var ?string String displayed by executeHook() immediately after return
	 */
	public $resprints;

	/**
	 * @var int		Priority of hook (50 is used if value is not defined)
	 */
	public $priority;


	/**
	 * Constructor
	 *
	 *  @param		DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}


	/**
	 * Execute action
	 *
	 * @param	array			$parameters		Array of parameters
	 * @param	CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string			$action      	'add', 'update', 'view'
	 * @return	int         					Return integer <0 if KO,
	 *                           				=0 if OK but we want to process standard actions too,
	 *                            				>0 if OK and we want to replace standard actions.
	 */
	public function getNomUrl($parameters, &$object, &$action)
	{
		global $db, $langs, $conf, $user;
		$this->resprints = '';
		return 0;
	}

	/**
	 * Overloading the doActions function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs;

		$error = 0; // Error counter

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			// Do what you want here...
			// You can for example load and use call global vars like $fieldstosearchall to overwrite them, or update database depending on $action and GETPOST values.
		}

		if (!$error) {
			$this->results = array('myreturn' => 999);
			$this->resprints = 'A text to show';
			return 0; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			return -1;
		}
	}

	/**
	 * Overloading the doActions function : replacing the parent's function with the one below
	 *
	 * @param   array           $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    $object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          $action         Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function beforeBodyClose($parameters, &$object, &$action, $hookmanager)
	{
		$sql = 'SELECT url , fieldname , showbutton, popupon FROM llx_inputcalculator_inputcalculatorsetup WHERE
		\''.$_SERVER["SCRIPT_FILENAME"].'\' like concat(\'%\', url, \'%\') ';
		$resql = $this->db->query($sql);
		if ($this->db->num_rows($resql) > 0 ) {
			$this->resprints = '
			<link rel="stylesheet" type="text/css" href="../../custom/inputcalculator/js/jquery.calculator.css"> 
			<script type="text/javascript" src="../../custom/inputcalculator/js/jquery.plugin.min.js"></script> 
			<script type="text/javascript" src="../../custom/inputcalculator/js/jquery.calculator.js"></script>
			<script>';
			while ($row = $this->db->fetch_array($resql)) {
				
				$option = '';
				if ($row['showbutton']) {
					if ($row['popupon'] == 0 ) {$option = '{showOn: \'button\'';} //0= Nothing => Button only
					if ($row['popupon'] == 1) {$option = '{showOn: \'both\'';} //1 = Focus
					if ($row['popupon'] == 2 ) {$option = '{showOn: \'opbutton\'';} //2 = Operator
					$option .= ', buttonImageOnly: true, buttonImage: \'../../custom/inputcalculator/img/calculator.png\' } ';
				} else {
					if ($row['popupon'] == 0) {$option = '';} //0= Nothing => Focus because no button is selected
					if ($row['popupon'] == 1) {$option = '';} //1 = Focus
					if ($row['popupon'] == 2) {$option = '{showOn: \'operator\'}';} //2 = Operator
				}
				$this->resprints .= '$("[name=\''. $row['fieldname'] . '\']").calculator(' . $option . ');';
			}
			$this->resprints .= '</script>';
		}
				
		return 1;
	}
	

	/* Add here any other hooked methods... */
}
