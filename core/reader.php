<?php
/**
 * @copyright (c) 2026 Vladimir Sourek
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace sourekv\databaseviewer\core;

/**
 * Reads tables, columns and rows. Every query goes through a read-only transaction.
 */
class reader
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\db\tools\tools_interface */
	protected $db_tools;

	/** @var string mysql, postgres or sqlite3 */
	protected $layer;

	/** @var string Message of the last failed query */
	protected $error = '';

	/**
	 * Constructor.
	 *
	 * @param \phpbb\db\driver\driver_interface $db Database
	 * @param \phpbb\db\tools\tools_interface $db_tools Database tools
	 */
	public function __construct($db, $db_tools)
	{
		$this->db = $db;
		$this->db_tools = $db_tools;
		$layer = $db->get_sql_layer();
		$this->layer = (strpos($layer, 'mysql') === 0) ? 'mysql' : $layer;
	}

	/**
	 * Message of the last failed query.
	 *
	 * @return string
	 */
	public function get_error()
	{
		return $this->error;
	}

	/**
	 * All tables of the database.
	 *
	 * @return array Sorted table names
	 */
	public function tables()
	{
		$tables = array_values($this->db_tools->sql_list_tables());
		natcasesort($tables);

		return array_values($tables);
	}

	/**
	 * Quote a table or column name.
	 *
	 * @param string $name Name
	 * @return string
	 */
	public function quote($name)
	{
		$quote = ($this->layer === 'mysql') ? '`' : '"';

		return $quote . str_replace($quote, $quote . $quote, $name) . $quote;
	}

	/**
	 * Run a query in a read-only transaction.
	 *
	 * @param string $sql Reading query
	 * @param int $max_rows Most rows to fetch
	 * @return array|false Rows, false on error
	 */
	public function select($sql, $max_rows)
	{
		$modes = array(
			'mysql'		=> array('START TRANSACTION READ ONLY', 'ROLLBACK'),
			'postgres'	=> array('BEGIN TRANSACTION READ ONLY', 'ROLLBACK'),
			'sqlite3'	=> array('PRAGMA query_only = 1', 'PRAGMA query_only = 0'),
		);
		list($begin, $end) = $modes[$this->layer];

		$this->error = '';
		$this->db->sql_return_on_error(true);

		$rows = false;
		if ($this->db->sql_query($begin) !== false)
		{
			$result = $this->db->sql_query($sql);
			if ($result !== false)
			{
				$rows = array();
				while (count($rows) < $max_rows && ($row = $this->db->sql_fetchrow($result)))
				{
					$rows[] = $row;
				}
				$this->db->sql_freeresult($result);
			}
		}
		if ($rows === false)
		{
			$error = $this->db->get_sql_error_returned();
			$this->error = isset($error['message']) ? $error['message'] : '';
		}

		$this->db->sql_query($end);
		$this->db->sql_return_on_error(false);

		return $rows;
	}

	/**
	 * Columns of an existing table.
	 *
	 * @param string $table Table name from tables()
	 * @return array Arrays with name, type, null, default, key
	 */
	public function columns($table)
	{
		$columns = array();

		if ($this->layer === 'mysql')
		{
			foreach ((array) $this->select('SHOW COLUMNS FROM ' . $this->quote($table), 1000) as $row)
			{
				$columns[] = array('name' => $row['Field'], 'type' => $row['Type'], 'null' => $row['Null'] === 'YES', 'default' => $row['Default'], 'key' => $row['Key']);
			}
		}
		else if ($this->layer === 'sqlite3')
		{
			foreach ((array) $this->select('PRAGMA table_info(' . $this->quote($table) . ')', 1000) as $row)
			{
				$columns[] = array('name' => $row['name'], 'type' => $row['type'], 'null' => !$row['notnull'], 'default' => $row['dflt_value'], 'key' => $row['pk'] ? 'PRI' : '');
			}
		}
		else
		{
			$sql = "SELECT column_name, data_type, is_nullable, column_default
				FROM information_schema.columns
				WHERE table_schema = current_schema() AND table_name = '" . $this->db->sql_escape($table) . "'
				ORDER BY ordinal_position";
			foreach ((array) $this->select($sql, 1000) as $row)
			{
				$columns[] = array('name' => $row['column_name'], 'type' => $row['data_type'], 'null' => $row['is_nullable'] === 'YES', 'default' => $row['column_default'], 'key' => '');
			}
		}

		return $columns;
	}

	/**
	 * Condition "the column contains the text", ignoring case.
	 *
	 * @param string $column Column name from columns()
	 * @param string $text Searched text
	 * @return string SQL condition
	 */
	public function contains($column, $text)
	{
		$type = ($this->layer === 'mysql') ? 'CHAR' : 'TEXT';
		$any = $this->db->get_any_char();

		return 'LOWER(CAST(' . $this->quote($column) . ' AS ' . $type . ')) ' . $this->db->sql_like_expression($any . utf8_strtolower($text) . $any);
	}
}
