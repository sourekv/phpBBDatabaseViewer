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
	'ACP_DBV_TITLE'	=> 'Database viewer',
	'ACP_DBV_TABLES'	=> 'Database tables',
	'ACP_DBV_QUERY'	=> 'SQL query',
	'LOG_DBV_QUERY'	=> '<strong>Ran an SQL query</strong><br />» %s',
));
