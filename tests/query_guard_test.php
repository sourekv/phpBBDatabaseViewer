<?php
/**
 * Usage: php tests/query_guard_test.php
 */

require __DIR__ . '/../core/query_guard.php';

$accepted = array(
	'SELECT * FROM phpbb_users',
	'select username from phpbb_users where username like \'%drop table; --%\';',
	'(SELECT 1) UNION (SELECT 2)',
	'WITH a AS (SELECT 1 AS x) SELECT x FROM a',
	'SELECT REPLACE(username, \'a\', \'b\') FROM phpbb_users',
	'SELECT `lock`, "update" FROM t',
	'SHOW TABLES',
	'SHOW CREATE TABLE phpbb_users',
	'DESCRIBE phpbb_users',
	'EXPLAIN SELECT 1',
);
$refused = array(
	'', ';', 'DELETE FROM t', 'update t set a = 1', 'DROP TABLE t', 'SELECT 1; DROP TABLE t', 'SELECT 1;;',
	'SELECT * INTO OUTFILE \'/tmp/x\' FROM t', 'SELECT * INTO new_table FROM t', 'SELECT * FROM t FOR UPDATE',
	'SELECT * FROM t LOCK IN SHARE MODE', 'SELECT LOAD_FILE(\'/etc/passwd\')', 'SELECT sleep (10)',
	'SELECT pg_read_file(\'x\')', 'SELECT "pg_read_file"(\'x\')', 'SELECT `load_file`(\'x\')',
	'SELECT U&"pg!005Fsleep" UESCAPE \'!\' (1)', 'SELECT nextval(\'s\')', 'SELECT load_extension(\'x\')',
	'WITH a AS (DELETE FROM t RETURNING *) SELECT * FROM a', 'EXPLAIN ANALYZE SELECT 1', 'EXPLAIN DELETE FROM t',
	'/*!50000 DELETE FROM t */', 'SELECT 1 /*!, SLEEP(9) */', 'SELECT 1 -- x', 'SELECT 1 # x',
	'SELECT \'a\\\'; DROP TABLE t; -- \'', 'SELECT \'abc', 'SELECT $$a$$', 'SELECT [a\'] FROM t',
	'PRAGMA query_only = 0', 'ATTACH DATABASE \'x\' AS y', 'REPLACE INTO t VALUES (1)', 'SET @a = 1',
	'SHOW CREATE TABLE t; DROP TABLE t', 'CALL p()', 'selectx',
);

$guard = new \sourekv\databaseviewer\core\query_guard();
$failed = 0;
foreach (array('accepted' => $accepted, 'refused' => $refused) as $expected => $queries)
{
	foreach ($queries as $sql)
	{
		$reason = $guard->check($sql);
		if (($reason === '') !== ($expected === 'accepted'))
		{
			echo "FAIL should be $expected: $sql ($reason)\n";
			$failed++;
		}
	}
}
foreach (array('SELECT 1' => true, 'SELECT 1 LIMIT 5' => false, 'SHOW TABLES' => false, 'SELECT \'limit\'' => true) as $sql => $expected)
{
	if ($guard->needs_limit($sql) !== $expected)
	{
		echo "FAIL needs_limit: $sql\n";
		$failed++;
	}
}
echo (count($accepted) + count($refused) + 4) . " checks, $failed failed\n";
exit($failed ? 1 : 0);
