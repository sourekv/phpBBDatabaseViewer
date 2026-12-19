"""Writes the language files, so that both languages always have the same keys.

Usage: python tests/make_language.py
"""
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

HEAD = """<?php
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
"""

# key, English, Czech
COMMON = [
    ('ACP_DBV_TABLES_EXPLAIN', 'Tables of the board’s database. Nothing can be changed here. They contain sensitive data such as password hashes, e-mail addresses and private messages.', 'Tabulky databáze fóra. Nic se tu nedá změnit. Obsahují citlivé údaje, například otisky hesel, e-mailové adresy a soukromé zprávy.'),
    ('ACP_DBV_QUERY_EXPLAIN', 'One reading statement: SELECT, WITH, SHOW, DESCRIBE or EXPLAIN. Statements that change data, comments and backslashes are refused. Every query is written to the administration log.', 'Jeden čtecí příkaz: SELECT, WITH, SHOW, DESCRIBE nebo EXPLAIN. Příkazy, které mění data, komentáře a zpětná lomítka se odmítnou. Každý dotaz se zapíše do protokolu administrace.'),
    ('ACP_DBV_RUN', 'Run query', 'Spustit dotaz'),
    ('ACP_DBV_COPY', 'Copy as HTML', 'Kopírovat jako HTML'),
    ('ACP_DBV_COPIED', 'Copied to the clipboard.', 'Zkopírováno do schránky.'),
    ('ACP_DBV_COPY_FAILED', 'The browser did not allow copying.', 'Prohlížeč kopírování nepovolil.'),
    ('ACP_DBV_TABLE', 'Table', 'Tabulka'),
    ('ACP_DBV_ROWS', 'Rows', 'Řádky'),
    ('ACP_DBV_NO_ROWS', 'No rows.', 'Žádné řádky.'),
    ('ACP_DBV_NO_TABLE', 'There is no such table.', 'Taková tabulka neexistuje.'),
    ('ACP_DBV_STRUCTURE', 'Structure', 'Struktura'),
    ('ACP_DBV_COLUMN', 'Column', 'Sloupec'),
    ('ACP_DBV_TYPE', 'Type', 'Typ'),
    ('ACP_DBV_DEFAULT', 'Default', 'Výchozí hodnota'),
    ('ACP_DBV_KEY', 'Key', 'Klíč'),
    ('ACP_DBV_SEARCH_IN', 'Search in column', 'Hledat ve sloupci'),
    ('ACP_DBV_SORT', 'Sort by', 'Řadit podle'),
    ('ACP_DBV_ASC', 'Ascending', 'Vzestupně'),
    ('ACP_DBV_DESC', 'Descending', 'Sestupně'),
    ('ACP_DBV_TRUNCATED', 'Only the first %d rows are shown.', 'Zobrazeno je jen prvních %d řádků.'),
    ('ACP_DBV_SQL_ERROR', 'The database refused the query: %s', 'Databáze dotaz odmítla: %s'),
    ('ACP_DBV_EMPTY', 'Enter a query.', 'Zadejte dotaz.'),
    ('ACP_DBV_TOO_LONG', 'The query is too long.', 'Dotaz je příliš dlouhý.'),
    ('ACP_DBV_BAD_CHARACTER', 'Comments, backslashes and the characters $ [ ] are not allowed.', 'Komentáře, zpětná lomítka a znaky $ [ ] nejsou povolené.'),
    ('ACP_DBV_UNCLOSED_QUOTE', 'A quote is not closed.', 'Není uzavřená uvozovka.'),
    ('ACP_DBV_ONE_STATEMENT', 'Only one statement can be run at a time.', 'Spustit lze jen jeden příkaz najednou.'),
    ('ACP_DBV_QUOTED_FUNCTION', 'A quoted name must not be followed by a parenthesis.', 'Za názvem v uvozovkách nesmí být závorka.'),
    ('ACP_DBV_NOT_READING', 'Only reading queries are allowed.', 'Povolené jsou jen čtecí dotazy.'),
]

# Module names and the log entry are needed on every ACP page
INFO = [
    ('ACP_DBV_TITLE', 'Database viewer', 'Prohlížeč databáze'),
    ('ACP_DBV_TABLES', 'Database tables', 'Tabulky databáze'),
    ('ACP_DBV_QUERY', 'SQL query', 'SQL dotaz'),
    ('LOG_DBV_QUERY', '<strong>Ran an SQL query</strong><br />» %s', '<strong>Spuštěn SQL dotaz</strong><br />» %s'),
]

for name, keys in (('common', COMMON), ('info_acp_databaseviewer', INFO)):
    for column, code in ((1, 'en'), (2, 'cs')):
        body = ''.join("\t'%s'\t=> '%s',\n" % (k[0], k[column].replace("'", "\\'")) for k in keys)
        (ROOT / 'language' / code / (name + '.php')).write_text(HEAD + body + '));\n', encoding='utf-8', newline='\n')
