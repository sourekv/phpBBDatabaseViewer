# phpBBDatabaseViewer

[English](#english) | [Česky](#česky)

## English

A phpBB 3.3 and 4.0 extension, a very light take on phpMyAdmin that only reads. It adds two pages to the Administration Control Panel under **Maintenance, Database**:

- **Database tables**: all tables with their row counts; for each table its structure and its rows (50 per page) with sorting and searching in one column.
- **SQL query**: your own reading query (SELECT, WITH, SHOW, DESCRIBE, EXPLAIN). At most 500 rows are shown. A button copies the result to the clipboard as an HTML table (pasted into a text editor it gives the HTML source).

Nothing in the database can be changed. Each query runs in a read-only transaction, and before that the extension refuses anything but a single reading statement, including comments, backslashes and functions such as `LOAD_FILE` or `SLEEP`. The check is strict on purpose, so it may refuse a harmless query. Every query you run is written to the administration log.

![The SQL query page](screenshots/acp_query_en.png)

![A table with its structure and rows](screenshots/acp_table_en.png)

**Permission and privacy.** Both pages require the permission to back up the database, because they show everything a backup contains: password hashes, e-mail addresses, session identifiers and private messages. A query can also read other databases that the forum's database user has access to.

Requirements: phpBB 3.3 or 4.0 (4.0 is still an alpha; checked with 4.0.0-a2), PHP 7.1.3 or newer, MySQL or MariaDB, PostgreSQL, or SQLite 3. Tried with SQLite and with MySQL or MariaDB; not tried with PostgreSQL.

Installation: copy the files to `ext/sourekv/databaseviewer/` and enable the extension under Customise, Manage extensions. Updating: overwrite the files and purge the board's cache.

Version check: the board downloads `version.json` from this repository on GitHub to tell whether a newer version exists. No data about the board or its users is sent with the request.

## Česky

Doplněk pro phpBB 3.3 a 4.0, velmi odlehčená obdoba phpMyAdmin, která jen čte. Do administrace přidá v sekci **Údržba, Databáze** dvě stránky:

- **Tabulky databáze**: všechny tabulky s počtem řádků; u každé její struktura a řádky (50 na stránku) s řazením a hledáním v jednom sloupci.
- **SQL dotaz**: vlastní čtecí dotaz (SELECT, WITH, SHOW, DESCRIBE, EXPLAIN). Zobrazí se nejvýše 500 řádků. Tlačítko zkopíruje výsledek do schránky jako HTML tabulku (v textovém editoru se vloží její zdrojový kód).

V databázi nejde nic změnit. Každý dotaz běží v transakci jen pro čtení a doplněk ještě předtím odmítne vše kromě jednoho čtecího příkazu, také komentáře, zpětná lomítka a funkce jako `LOAD_FILE` nebo `SLEEP`. Kontrola je schválně přísná, takže může odmítnout i neškodný dotaz. Každý spuštěný dotaz se zapíše do protokolu administrace.

![Stránka SQL dotazu se zakrytými jmény](screenshots/acp_query_cs.png)

![Tabulka se strukturou a řádky](screenshots/acp_table_cs.png)

**Oprávnění a soukromí.** Obě stránky vyžadují oprávnění zálohovat databázi, protože ukazují všechno, co obsahuje záloha: otisky hesel, e-mailové adresy, identifikátory relací a soukromé zprávy. Dotazem lze číst i jiné databáze, ke kterým má přístup databázový uživatel fóra.

Požadavky: phpBB 3.3 nebo 4.0 (4.0 je zatím alfa; ověřeno na 4.0.0-a2), PHP 7.1.3 nebo novější, MySQL nebo MariaDB, PostgreSQL, nebo SQLite 3. Vyzkoušeno se SQLite a s MySQL nebo MariaDB, s PostgreSQL ne.

Instalace: soubory nahrajte do `ext/sourekv/databaseviewer/` a doplněk povolte v sekci Přizpůsobení, Správa rozšíření. Aktualizace: přepište soubory a vymažte mezipaměť fóra.

Kontrola verzí: fórum si z tohoto repozitáře na GitHubu stáhne soubor `version.json`, aby zjistilo, jestli je novější verze. S požadavkem se neposílají žádné údaje o fóru ani uživatelích.

## License

GPL-2.0-only, see [license.txt](license.txt).

## AI Disclosure

Tento projekt vznikl s pomocí Claude Code (Anthropic).

This project was created with the help of Claude Code (Anthropic).
