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
	'ACP_DBV_TABLES_EXPLAIN'	=> 'Tabulky databáze fóra. Nic se tu nedá změnit. Obsahují citlivé údaje, například otisky hesel, e-mailové adresy a soukromé zprávy.',
	'ACP_DBV_QUERY_EXPLAIN'	=> 'Jeden čtecí příkaz: SELECT, WITH, SHOW, DESCRIBE nebo EXPLAIN. Příkazy, které mění data, komentáře a zpětná lomítka se odmítnou. Každý dotaz se zapíše do protokolu administrace.',
	'ACP_DBV_RUN'	=> 'Spustit dotaz',
	'ACP_DBV_COPY'	=> 'Kopírovat jako HTML',
	'ACP_DBV_COPIED'	=> 'Zkopírováno do schránky.',
	'ACP_DBV_COPY_FAILED'	=> 'Prohlížeč kopírování nepovolil.',
	'ACP_DBV_TABLE'	=> 'Tabulka',
	'ACP_DBV_ROWS'	=> 'Řádky',
	'ACP_DBV_NO_ROWS'	=> 'Žádné řádky.',
	'ACP_DBV_NO_TABLE'	=> 'Taková tabulka neexistuje.',
	'ACP_DBV_STRUCTURE'	=> 'Struktura',
	'ACP_DBV_COLUMN'	=> 'Sloupec',
	'ACP_DBV_TYPE'	=> 'Typ',
	'ACP_DBV_DEFAULT'	=> 'Výchozí hodnota',
	'ACP_DBV_KEY'	=> 'Klíč',
	'ACP_DBV_SEARCH_IN'	=> 'Hledat ve sloupci',
	'ACP_DBV_SORT'	=> 'Řadit podle',
	'ACP_DBV_ASC'	=> 'Vzestupně',
	'ACP_DBV_DESC'	=> 'Sestupně',
	'ACP_DBV_TRUNCATED'	=> 'Zobrazeno je jen prvních %d řádků.',
	'ACP_DBV_SQL_ERROR'	=> 'Databáze dotaz odmítla: %s',
	'ACP_DBV_EMPTY'	=> 'Zadejte dotaz.',
	'ACP_DBV_TOO_LONG'	=> 'Dotaz je příliš dlouhý.',
	'ACP_DBV_BAD_CHARACTER'	=> 'Komentáře, zpětná lomítka a znaky $ [ ] nejsou povolené.',
	'ACP_DBV_UNCLOSED_QUOTE'	=> 'Není uzavřená uvozovka.',
	'ACP_DBV_ONE_STATEMENT'	=> 'Spustit lze jen jeden příkaz najednou.',
	'ACP_DBV_QUOTED_FUNCTION'	=> 'Za názvem v uvozovkách nesmí být závorka.',
	'ACP_DBV_NOT_READING'	=> 'Povolené jsou jen čtecí dotazy.',
));
