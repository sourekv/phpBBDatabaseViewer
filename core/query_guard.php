<?php
/**
 * @copyright (c) 2026 Vladimir Sourek
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace sourekv\databaseviewer\core;

/**
 * Accepts only a single reading statement. It is deliberately strict: whatever
 * could be read differently by different database servers is refused.
 * The read-only transaction in the reader is the second line of defence.
 */
class query_guard
{
	const MAX_LENGTH = 10000;

	/** Words which must not appear outside quotes. */
	const WORDS = 'insert|update|delete|merge|upsert|drop|alter|create|truncate|grant|revoke|into|outfile|dumpfile|attach|detach|pragma|copy|call|lock|analyze|uescape';

	/** Functions which write, read files, block the server or run other SQL. */
	const FUNCTIONS = 'load_file|sleep|benchmark|get_lock|release_lock|release_all_locks|master_pos_wait|source_pos_wait|wait_for_executed_gtid_set|sys_exec|sys_eval|load_extension|readfile|writefile|edit|fts3_tokenizer|nextval|setval|set_config|query_to_xml\w*|cursor_to_xml\w*|pg_\w+|lo_\w+|dblink\w*';

	/**
	 * Check a query.
	 *
	 * @param string $sql Query as typed by the administrator
	 * @return string Language key of the reason for refusal, empty when accepted
	 */
	public function check($sql)
	{
		$sql = $this->normalise($sql);

		if ($sql === '')
		{
			return 'ACP_DBV_EMPTY';
		}
		if (strlen($sql) > self::MAX_LENGTH)
		{
			return 'ACP_DBV_TOO_LONG';
		}
		// Backslash escapes differ between servers
		if (strpos($sql, '\\') !== false || strpos($sql, "\0") !== false)
		{
			return 'ACP_DBV_BAD_CHARACTER';
		}

		$code = $this->strip_quoted($sql);

		if ($code === null)
		{
			return 'ACP_DBV_UNCLOSED_QUOTE';
		}
		if (preg_match('~--|/\*|\*/|#|\$|\[|\]~', $code))
		{
			return 'ACP_DBV_BAD_CHARACTER';
		}
		if (strpos($code, ';') !== false)
		{
			return 'ACP_DBV_ONE_STATEMENT';
		}
		// A quoted function name would get past the list of functions
		if (preg_match('~\x01\s*\(~', $code))
		{
			return 'ACP_DBV_QUOTED_FUNCTION';
		}
		if (!preg_match('~^[\s(]*(select|with|show|describe|desc|explain)\b~i', $code))
		{
			return 'ACP_DBV_NOT_READING';
		}

		$code = preg_replace('~^(\s*show\s+)create(\s+(?:table|view)\b)~i', '$1$2', $code);

		// REPLACE() is a harmless string function, the REPLACE statement is not
		if (preg_match('~\b(?:' . self::WORDS . ')\b|\breplace\b(?!\s*\()~i', $code)
			|| preg_match('~\b(?:' . self::FUNCTIONS . ')\s*\(~i', $code))
		{
			return 'ACP_DBV_NOT_READING';
		}

		return '';
	}

	/**
	 * Remove surrounding space and one closing semicolon.
	 *
	 * @param string $sql Query
	 * @return string
	 */
	public function normalise($sql)
	{
		return rtrim(preg_replace('~;\s*$~', '', trim($sql)));
	}

	/**
	 * Whether a row limit should be appended to an accepted query.
	 *
	 * @param string $sql Accepted query
	 * @return bool
	 */
	public function needs_limit($sql)
	{
		$code = $this->strip_quoted($sql);

		return (bool) preg_match('~^\s*(select|with)\b~i', $code) && !preg_match('~\b(limit|fetch)\b~i', $code);
	}

	/**
	 * Replace every quoted string or identifier with the byte 1.
	 *
	 * @param string $sql Query
	 * @return string|null Null when a quote is not closed
	 */
	protected function strip_quoted($sql)
	{
		$code = preg_replace('~\'[^\']*+\'|"[^"]*+"|`[^`]*+`~', "\x01", str_replace("\x01", ' ', $sql));

		return ($code === null || strpbrk($code, '\'"`') !== false) ? null : $code;
	}
}
