<?php
/**
 * @copyright (c) 2026 Vladimir Sourek
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace sourekv\databaseviewer\acp;

use sourekv\databaseviewer\core\query_guard;
use sourekv\databaseviewer\core\reader;

/**
 * ACP module for browsing tables and running reading queries.
 */
class main_module
{
	const PER_PAGE = 50;
	const MAX_ROWS = 500;
	const MAX_CELL = 300;

	public $u_action;
	public $tpl_name;
	public $page_title;

	/**
	 * Show the requested page.
	 *
	 * @param string $id Module id
	 * @param string $mode tables or query
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $db, $phpbb_container, $user;

		$user->add_lang_ext('sourekv/databaseviewer', 'common');
		$reader = new reader($db, $phpbb_container->get('dbal.tools'));

		if ($mode === 'query')
		{
			$this->tpl_name = 'acp_databaseviewer_query';
			$this->page_title = 'ACP_DBV_QUERY';
			$this->show_query($reader);
			return;
		}

		$this->page_title = 'ACP_DBV_TABLES';
		$this->show_tables($reader);
	}

	/**
	 * Query form and its result.
	 *
	 * @param reader $reader Database reader
	 * @return void
	 */
	protected function show_query(reader $reader)
	{
		global $phpbb_log, $request, $template, $user;

		add_form_key('sourekv_databaseviewer');
		$sql = htmlspecialchars_decode($request->variable('sql', '', true), ENT_COMPAT);
		$error = '';

		if ($request->is_set_post('run'))
		{
			$guard = new query_guard();

			if (!check_form_key('sourekv_databaseviewer'))
			{
				$error = $user->lang('FORM_INVALID');
			}
			else if ($reason = $guard->check($sql))
			{
				$error = $user->lang($reason);
			}
			else
			{
				$query = $guard->normalise($sql);
				$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_DBV_QUERY', false, array($this->cell($query)));

				if ($guard->needs_limit($query))
				{
					$query .= "\nLIMIT " . (self::MAX_ROWS + 1);
				}

				$start = microtime(true);
				$rows = $reader->select($query, self::MAX_ROWS + 1);
				$time = microtime(true) - $start;

				if ($rows === false)
				{
					$error = $user->lang('ACP_DBV_SQL_ERROR', $this->escape($reader->get_error()));
				}
				else
				{
					$truncated = count($rows) > self::MAX_ROWS;
					$rows = array_slice($rows, 0, self::MAX_ROWS);
					$this->assign_rows($rows, $rows ? array_keys($rows[0]) : array());

					$template->assign_vars(array(
						'S_RESULT'		=> true,
						'ROW_COUNT'		=> count($rows),
						'QUERY_TIME'	=> sprintf('%.3f', $time),
						'S_TRUNCATED'	=> $truncated,
						'MAX_ROWS'		=> self::MAX_ROWS,
					));
				}
			}
		}

		$template->assign_vars(array(
			'SQL'		=> $this->escape($sql),
			'ERROR'		=> $error,
			'U_ACTION'	=> $this->u_action,
		));
	}

	/**
	 * List of tables, or one table with its structure and rows.
	 *
	 * @param reader $reader Database reader
	 * @return void
	 */
	protected function show_tables(reader $reader)
	{
		global $phpbb_container, $request, $template, $user;

		$tables = $reader->tables();
		$table = htmlspecialchars_decode($request->variable('table', '', true), ENT_COMPAT);

		if ($table === '')
		{
			$this->tpl_name = 'acp_databaseviewer_tables';

			foreach ($tables as $name)
			{
				$count = $reader->select('SELECT COUNT(*) AS total FROM ' . $reader->quote($name), 1);
				$template->assign_block_vars('tables', array(
					'NAME'		=> $this->escape($name),
					'ROWS'		=> ($count === false) ? '?' : (int) $count[0]['total'],
					'U_TABLE'	=> $this->u_action . '&amp;table=' . rawurlencode($name),
				));
			}
			return;
		}

		// Only names which the database itself reported get into a query
		if (!in_array($table, $tables, true))
		{
			trigger_error($user->lang('ACP_DBV_NO_TABLE') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		$this->tpl_name = 'acp_databaseviewer_table';
		$columns = $reader->columns($table);
		$names = array_column($columns, 'name');

		$column = htmlspecialchars_decode($request->variable('column', '', true), ENT_COMPAT);
		$search = htmlspecialchars_decode($request->variable('search', '', true), ENT_COMPAT);
		$sort = htmlspecialchars_decode($request->variable('sk', '', true), ENT_COMPAT);
		$dir = ($request->variable('sd', 'a') === 'd') ? 'd' : 'a';
		$column = in_array($column, $names, true) ? $column : '';
		$sort = in_array($sort, $names, true) ? $sort : '';

		$from = ' FROM ' . $reader->quote($table);
		if ($column !== '' && $search !== '')
		{
			$from .= ' WHERE ' . $reader->contains($column, $search);
		}

		$count = $reader->select('SELECT COUNT(*) AS total' . $from, 1);
		$total = ($count === false) ? 0 : (int) $count[0]['total'];

		$pagination = $phpbb_container->get('pagination');
		$start = $pagination->validate_start(max(0, $request->variable('start', 0)), self::PER_PAGE, $total);

		// Without a chosen column the first one keeps the pages stable
		$order = ($sort !== '') ? $sort : (isset($names[0]) ? $names[0] : '');
		$sql = 'SELECT *' . $from;
		if ($order !== '')
		{
			$sql .= ' ORDER BY ' . $reader->quote($order) . ($dir === 'd' ? ' DESC' : ' ASC');
		}
		$sql .= ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (int) $start;

		$rows = $reader->select($sql, self::PER_PAGE);
		$error = ($rows === false) ? $user->lang('ACP_DBV_SQL_ERROR', $this->escape($reader->get_error())) : '';
		$this->assign_rows($rows ?: array(), $names);

		foreach ($columns as $info)
		{
			$template->assign_block_vars('structure', array(
				'NAME'		=> $this->escape($info['name']),
				'TYPE'		=> $this->escape($info['type']),
				'S_NULL'	=> $info['null'],
				'DEFAULT'	=> $this->escape($info['default']),
				'KEY'		=> $this->escape($info['key']),
				'S_SEARCH'	=> $info['name'] === $column,
				'S_SORT'	=> $info['name'] === $order,
			));
		}

		$params = array('table' => $table, 'column' => $column, 'search' => $search, 'sk' => $sort, 'sd' => $dir);
		$base_url = $this->u_action . '&amp;' . http_build_query($params, '', '&amp;');
		$pagination->generate_template_pagination($base_url, 'pagination', 'start', $total, self::PER_PAGE, $start);

		$template->assign_vars(array(
			'TABLE'			=> $this->escape($table),
			'SEARCH'		=> $this->escape($search),
			'SORT_DIR'		=> $dir,
			'TOTAL'			=> $total,
			'ERROR'			=> $error,
			'U_BACK'		=> $this->u_action,
			'U_FILTER'		=> $this->u_action . '&amp;table=' . rawurlencode($table),
		));
	}

	/**
	 * Put a grid of values into the template.
	 *
	 * @param array $rows Rows indexed by column name
	 * @param array $names Column names
	 * @return void
	 */
	protected function assign_rows(array $rows, array $names)
	{
		global $template;

		foreach ($names as $name)
		{
			$template->assign_block_vars('head', array('NAME' => $this->escape($name)));
		}
		foreach ($rows as $row)
		{
			$template->assign_block_vars('rows', array());
			foreach ($row as $value)
			{
				$template->assign_block_vars('rows.cells', array(
					'VALUE'		=> $this->cell($value),
					// The whole value of a shortened cell, for copying
					'FULL'		=> $this->is_long($value) ? $this->escape($value) : '',
					'S_NULL'	=> $value === null,
				));
			}
		}
	}

	/**
	 * Whether a value is too long to be shown whole.
	 *
	 * @param mixed $value Value from the database
	 * @return bool
	 */
	protected function is_long($value)
	{
		return (bool) preg_match('~^.{' . self::MAX_CELL . '}(?=.)~su', (string) $value);
	}

	/**
	 * Shorten and escape a value for a table cell.
	 *
	 * @param mixed $value Value from the database
	 * @return string
	 */
	protected function cell($value)
	{
		$value = (string) $value;

		if (!preg_match('//u', $value))
		{
			$value = '0x' . bin2hex($value);
		}
		if (preg_match('~^.{' . self::MAX_CELL . '}(?=.)~su', $value, $match))
		{
			$value = $match[0] . '...';
		}

		return $this->escape($value);
	}

	/**
	 * phpBB templates do not escape, every value has to be escaped here.
	 *
	 * @param mixed $value Value
	 * @return string
	 */
	protected function escape($value)
	{
		$value = (string) $value;

		// Binary data would be lost by the escaping, show it in hexadecimal
		if (!preg_match('//u', $value))
		{
			$value = '0x' . bin2hex($value);
		}

		return utf8_htmlspecialchars($value);
	}
}
