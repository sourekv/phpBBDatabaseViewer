<?php
/**
 * @copyright (c) 2026 Vladimir Sourek
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'ACP_DBV_TABLES_EXPLAIN'	=> 'Tables of the board’s database. Nothing can be changed here. They contain sensitive data such as password hashes, e-mail addresses and private messages.',
	'ACP_DBV_QUERY_EXPLAIN'	=> 'One reading statement: SELECT, WITH, SHOW, DESCRIBE or EXPLAIN. Statements that change data, comments and backslashes are refused. Every query is written to the administration log.',
	'ACP_DBV_RUN'	=> 'Run query',
	'ACP_DBV_COPY'	=> 'Copy as HTML',
	'ACP_DBV_COPIED'	=> 'Copied to the clipboard.',
	'ACP_DBV_COPY_FAILED'	=> 'The browser did not allow copying.',
	'ACP_DBV_TABLE'	=> 'Table',
	'ACP_DBV_ROWS'	=> 'Rows',
	'ACP_DBV_NO_ROWS'	=> 'No rows.',
	'ACP_DBV_NO_TABLE'	=> 'There is no such table.',
	'ACP_DBV_STRUCTURE'	=> 'Structure',
	'ACP_DBV_COLUMN'	=> 'Column',
	'ACP_DBV_TYPE'	=> 'Type',
	'ACP_DBV_DEFAULT'	=> 'Default',
	'ACP_DBV_KEY'	=> 'Key',
	'ACP_DBV_SEARCH_IN'	=> 'Search in column',
	'ACP_DBV_SORT'	=> 'Sort by',
	'ACP_DBV_ASC'	=> 'Ascending',
	'ACP_DBV_DESC'	=> 'Descending',
	'ACP_DBV_TRUNCATED'	=> 'Only the first %d rows are shown.',
	'ACP_DBV_SQL_ERROR'	=> 'The database refused the query: %s',
	'ACP_DBV_EMPTY'	=> 'Enter a query.',
	'ACP_DBV_TOO_LONG'	=> 'The query is too long.',
	'ACP_DBV_BAD_CHARACTER'	=> 'Comments, backslashes and the characters $ [ ] are not allowed.',
	'ACP_DBV_UNCLOSED_QUOTE'	=> 'A quote is not closed.',
	'ACP_DBV_ONE_STATEMENT'	=> 'Only one statement can be run at a time.',
	'ACP_DBV_QUOTED_FUNCTION'	=> 'A quoted name must not be followed by a parenthesis.',
	'ACP_DBV_NOT_READING'	=> 'Only reading queries are allowed.',
));
