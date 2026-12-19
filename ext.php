<?php
/**
 * Database viewer. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026 Vladimir Sourek
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace sourekv\databaseviewer;

/**
 * Extension base class.
 */
class ext extends \phpbb\extension\base
{
	/**
	 * Require phpBB 3.3 or 4.0 with MySQL, MariaDB, PostgreSQL or SQLite 3.
	 *
	 * @return bool
	 */
	public function is_enableable()
	{
		$layer = $this->container->get('dbal.conn')->get_sql_layer();

		return phpbb_version_compare(PHPBB_VERSION, '3.3.0', '>=')
			&& phpbb_version_compare(PHPBB_VERSION, '5.0.0-dev', '<')
			&& (strpos($layer, 'mysql') === 0 || $layer === 'postgres' || $layer === 'sqlite3');
	}
}
