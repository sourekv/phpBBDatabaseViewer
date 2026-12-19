<?php
/**
 * @copyright (c) 2026 Vladimir Sourek
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace sourekv\databaseviewer\migrations;

/**
 * Adds the ACP modules.
 */
class install_acp_module extends \phpbb\db\migration\migration
{
	/**
	 * Migrations required first.
	 *
	 * @return array
	 */
	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	/**
	 * Add the modules to Maintenance, Database.
	 *
	 * @return array
	 */
	public function update_data()
	{
		return array(
			array('module.add', array('acp', 'ACP_CAT_DATABASE', array(
				'module_basename'	=> '\sourekv\databaseviewer\acp\main_module',
				'modes'				=> array('tables', 'query'),
			))),
		);
	}
}
