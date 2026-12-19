<?php
/**
 * @copyright (c) 2026 Vladimir Sourek
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace sourekv\databaseviewer\acp;

/**
 * ACP module information.
 */
class main_info
{
	/**
	 * Module definition. Access needs the database backup permission,
	 * whose holders can already download the whole database.
	 *
	 * @return array
	 */
	public function module()
	{
		$auth = 'ext_sourekv/databaseviewer && acl_a_backup';

		return array(
			'filename'	=> '\sourekv\databaseviewer\acp\main_module',
			'title'		=> 'ACP_DBV_TITLE',
			'modes'		=> array(
				'tables'	=> array('title' => 'ACP_DBV_TABLES', 'auth' => $auth, 'cat' => array('ACP_CAT_DATABASE')),
				'query'		=> array('title' => 'ACP_DBV_QUERY', 'auth' => $auth, 'cat' => array('ACP_CAT_DATABASE')),
			),
		);
	}
}
