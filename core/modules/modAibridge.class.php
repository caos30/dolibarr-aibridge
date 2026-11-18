<?php
/* Copyright (C) 2026 Sergi Rodrigues <proyectos@imasdeweb.com>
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

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Description and activation class for the AI-Bridge module.
 *
 * AI-Bridge is the shared AI connectivity layer of the Imasdeweb ecosystem:
 * providers/presets are stored as data (not code), API keys are encrypted
 * per entity, and consumer modules (assistants, ticketplus, ai-writer...)
 * talk to any provider through the @stable AIBridge facade.
 */
class modAibridge extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param	DoliDB		$db		Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;

		$this->db = $db;

		// Id for module (must be unique). See Home -> System information -> Dolibarr.
		$this->numero = 570019;

		// Key text used to identify module (for permission, menus, etc...)
		$this->rights_class = 'aibridge';

		// Family can be 'crm','financial','hr','projects','products','technic','other'
		$this->family = 'technic';

		// Module label (no space allowed), used if translation string 'ModuleXXXName' not found
		$this->name = preg_replace('/^mod/i', '', str_replace('_', ' ', get_class($this)));

		// Module description used if translation string 'ModuleXXXDesc' not found
		$this->description = 'ai-Bridge: shared AI connectivity layer (providers, keys, models, normalized facade) for other modules';
		$this->editor_name = 'Imasdeweb';
		$this->editor_url = 'https://imasdeweb.com';

		// Remote files of the last PUBLISHED release, used by core
		// DolibarrModules::checkForUpdate() and by admin/changelog.php.
		// Mirror of the module root files (version.txt, ChangeLog.md,
		// providers.json) uploaded via FTP after each Dolistore release.
		$this->url_last_version = 'https://imasdeweb.com/UserFiles/dolibarr/aibridge/version.txt';

		// Ask the remote server for the last published version: Dolibarr reads
		// $this->needUpdate / $this->lastVersion to badge the module in
		// Home > Setup > Modules (admin/modules.php). Cached in session (max 1 h)
		// so the remote call happens at most hourly per session. Same pattern
		// as modAssistants / modTicketplus.
		if ((int) DOL_VERSION >= 14) {
			$_name_ = $this->name;
			if (!empty($_SESSION['lastVersion_'.$_name_]) && !empty($_SESSION['lastVersionTime_'.$_name_])
				&& (time() - (int) $_SESSION['lastVersionTime_'.$_name_]) <= 3600) {
				$this->lastVersion = $_SESSION['lastVersion_'.$_name_];
				if (isset($_SESSION['needUpdate_'.$_name_])) $this->needUpdate = $_SESSION['needUpdate_'.$_name_];
			} else {
				$this->checkForUpdate();
				if (!empty($this->lastVersion)) $_SESSION['lastVersion_'.$_name_] = $this->lastVersion;
				if (isset($this->needUpdate)) $_SESSION['needUpdate_'.$_name_] = $this->needUpdate;
				$_SESSION['lastVersionTime_'.$_name_] = time();
			}
		}

		$current_version = trim(@file_get_contents(__DIR__.'/../../version.txt'));
		$this->version = $current_version ? $current_version : '1.0.0';

		// Key used in llx_const table to save module status enabled/disabled
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Name of image file used for this module (img/object_aibridge.png)
		$this->picto = 'aibridge@aibridge';

		// Defined all module parts (0=disable, 1=enable)
		$this->module_parts = array();

		// Data directories to create when module is enabled
		$this->dirs = array();

		// Config pages
		$this->config_page_url = array('config.php@aibridge');

		// Dependencies
		$this->hidden = false;
		$this->depends = array();		// List of modules id that must be enabled if this module is enabled
		$this->requiredby = array();	// List of modules id to disable if this one is disabled
		$this->phpmin = array(7, 4);	// Minimum version of PHP required by module
		$this->need_dolibarr_version = array(15, 0, -2);	// Minimum version of Dolibarr required by module
		$this->langfiles = array('aibridge@aibridge');

		// Constants. Format (since Dolibarr 15): [0]=name, [1]=type, [2]=value, [3]=note, [4]=visible, [5]=entity, [6]=deleteonunactive
		$this->const = array(
			0 => array('AIBRIDGE_CALLS_RETENTION_DAYS', 'chaine', '14', 'Days of retention of AI-Bridge calls log', 0),
		);

		// Array to add new pages in new tabs
		$this->tabs = array();

		if (!isset($conf->aibridge) || !isset($conf->aibridge->enabled)) {
			$conf->aibridge = new stdClass();
			$conf->aibridge->enabled = 0;
		}

		// Dictionaries
		$this->dictionaries = array();

		// Boxes
		$this->boxes = array();

		// Cronjobs
		$this->cronjobs = array();

		// Permissions: none needed, configuration pages are admin-only.
		// Consumer modules keep their own permissions to grant AI usage to users.
		$this->rights = array();

		// Main menu entries: none, this is an infrastructure module.
		$this->menu = array();
	}

	/**
	 * Function called when module is enabled.
	 * The init function add constants, boxes, permissions and menus into Dolibarr database.
	 *
	 * @param	string		$options	Options when enabling module ('', 'noboxes')
	 * @return	int         			1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $db;

		// Load the sql/ tables (llx_aibridge_providers, llx_aibridge_models, llx_aibridge_calls)
		$result = $this->_load_tables('/aibridge/sql/');
		if ($result < 0) return -1;

		// Migration 1.0.0 -> 1.1.0: logo columns on providers (idempotent, for installs
		// whose table predates the updated llx_aibridge_providers.sql)
		dol_include_once('/aibridge/lib/aibridge.lib.php');
		$resql = $db->query("SELECT logo_format FROM ".MAIN_DB_PREFIX."aibridge_providers LIMIT 0");
		if (!$resql) {
			$db->query("ALTER TABLE ".MAIN_DB_PREFIX."aibridge_providers"
				." ADD COLUMN logo_format varchar(8) NOT NULL DEFAULT '' AFTER def_model"
				.", ADD COLUMN logo mediumtext NULL AFTER logo_format");
		}

		// Seed stored logos from the bundled img/providers/ files (DB = source of truth)
		if (function_exists('aibridge_seed_provider_logos')) aibridge_seed_provider_logos($db);

		// Migration 1.2.x -> 1.3.0: finish_reason on the calls telemetry (idempotent, for installs
		// whose table predates the updated llx_aibridge_calls.sql) + best-effort backfill of rows
		// recorded before the column existed
		$resql = $db->query("SELECT finish_reason FROM ".MAIN_DB_PREFIX."aibridge_calls LIMIT 0");
		if (!$resql) {
			$db->query("ALTER TABLE ".MAIN_DB_PREFIX."aibridge_calls"
				." ADD COLUMN finish_reason varchar(32) NOT NULL DEFAULT '' AFTER output_tokens");
		}
		if (function_exists('aibridge_backfill_finish_reason')) aibridge_backfill_finish_reason($db);

		$sql = array();

		return $this->_init($sql, $options);
	}

	/**
	 * Function called when module is disabled.
	 * Remove from database constants, boxes and permissions from Dolibarr database.
	 * Data directories and provider configuration are not deleted.
	 *
	 * @param	string		$options	Options when enabling module ('', 'noboxes')
	 * @return	int         			1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();

		// forget the cached remote version of this session
		if (isset($_SESSION['lastVersion_'.$this->name])) unset($_SESSION['lastVersion_'.$this->name]);
		if (isset($_SESSION['needUpdate_'.$this->name])) unset($_SESSION['needUpdate_'.$this->name]);
		if (isset($_SESSION['lastVersionTime_'.$this->name])) unset($_SESSION['lastVersionTime_'.$this->name]);

		return $this->_remove($sql, $options);
	}
}
