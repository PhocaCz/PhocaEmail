<?php
/* @package Joomla
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 * CSV export and import of subscribers
 */

namespace Phoca\Component\Phocaemail\Administrator\Helper;

\defined('_JEXEC') or die;

class CsvHelper
{
	const COLUMNS = array('name', 'email', 'active', 'published', 'date_register', 'date_active', 'date_unsubscribe', 'privacy', 'token', 'lists');

	public static function export($db, $handle)
	{
		$db->setQuery('SELECT sl.id_subscriber, l.title FROM #__phocaemail_subscriber_lists AS sl'
			. ' INNER JOIN #__phocaemail_lists AS l ON l.id = sl.id_list');
		$lists = array();
		foreach ($db->loadObjectList() as $row) {
			$lists[$row->id_subscriber][] = $row->title;
		}

		$db->setQuery('SELECT * FROM #__phocaemail_subscribers ORDER BY id');

		// BOM, so Excel shows umlauts correctly
		fwrite($handle, "\xEF\xBB\xBF");
		fputcsv($handle, self::COLUMNS, ';', '"', '');

		foreach ($db->loadObjectList() as $item) {
			$line = array();
			foreach (self::COLUMNS as $column) {
				$value = $column === 'lists'
					? implode('|', isset($lists[$item->id]) ? $lists[$item->id] : array())
					: (string)$item->$column;

				// Spreadsheet programs must not run cell content as a formula
				if (preg_match('/^[=+\-@]/', $value)) {
					$value = "'" . $value;
				}
				$line[] = $value;
			}
			fputcsv($handle, $line, ';', '"', '');
		}
	}

	/**
	 * Adds new addresses only, existing subscribers are never changed.
	 *
	 * @return array|false  counts of added, existing, invalid; false if there is no email column
	 */
	public static function import($db, $content)
	{
		$content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
		if (!preg_match('//u', $content)) {
			// Excel on Windows often saves CSV as Windows-1252
			$content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
		}

		$handle = fopen('php://temp', 'r+');
		fwrite($handle, $content);
		rewind($handle);

		$first     = (string)strtok($content, "\r\n");
		$delimiter = ';';
		foreach (array(',', "\t") as $candidate) {
			if (substr_count($first, $candidate) > substr_count($first, $delimiter)) {
				$delimiter = $candidate;
			}
		}

		$header = fgetcsv($handle, 0, $delimiter, '"', '');
		$header = array_map(function ($v) { return strtolower(trim((string)$v)); }, $header ? $header : array());
		foreach ($header as $k => $v) {
			if ($v === 'e-mail' || $v === 'mail') {
				$header[$k] = 'email';
			}
		}
		if (!in_array('email', $header)) {
			return false;
		}

		$db->setQuery('SELECT email, token FROM #__phocaemail_subscribers');
		$emails = array();
		$tokens = array();
		foreach ($db->loadObjectList() as $row) {
			$emails[strtolower(trim($row->email))] = true;
			$tokens[(string)$row->token]           = true;
		}

		$db->setQuery('SELECT id, title FROM #__phocaemail_lists');
		$lists = array();
		foreach ($db->loadObjectList() as $row) {
			$lists[strtolower($row->title)] = (int)$row->id;
		}

		$result = array('added' => 0, 'existing' => 0, 'invalid' => 0);

		while (($line = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
			if (trim(implode('', $line)) === '') {
				continue;
			}

			$data = array();
			foreach ($header as $k => $column) {
				$value = isset($line[$k]) ? trim($line[$k]) : '';
				$data[$column] = preg_replace('/^\'(?=[=+\-@])/', '', $value);
			}

			$email = $data['email'];
			if (!filter_var($email, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) {
				$result['invalid']++;
				continue;
			}
			if (isset($emails[strtolower($email)])) {
				$result['existing']++;
				continue;
			}

			$item        = new \stdClass();
			$item->email = $email;
			$item->name  = isset($data['name']) ? $data['name'] : '';

			foreach (array('active' => 1, 'published' => 1, 'privacy' => 0) as $column => $default) {
				$item->$column = isset($data[$column]) && $data[$column] !== '' ? (int)$data[$column] : $default;
			}

			foreach (array('date_register', 'date_active', 'date_unsubscribe') as $column) {
				if (!empty($data[$column]) && ($time = strtotime($data[$column])) > 0) {
					$item->$column = date('Y-m-d H:i:s', $time);
				}
			}

			// Keep the token, so links in already sent newsletters stay valid
			$token = isset($data['token']) ? $data['token'] : '';
			if (!preg_match('/^([a-f0-9]{32}|[a-f0-9]{64})$/', $token) || isset($tokens[$token])) {
				$token = bin2hex(random_bytes(32));
			}
			$item->token = $token;
			$item->type  = 1;

			$db->insertObject('#__phocaemail_subscribers', $item, 'id');
			$emails[strtolower($email)] = true;
			$tokens[$token]             = true;
			$result['added']++;

			foreach (array_unique(explode('|', isset($data['lists']) ? $data['lists'] : '')) as $title) {
				$key = strtolower(trim($title));
				if (isset($lists[$key])) {
					$db->setQuery('INSERT INTO #__phocaemail_subscriber_lists (id_subscriber, id_list) VALUES ('
						. (int)$item->id . ', ' . $lists[$key] . ')');
					$db->execute();
				}
			}
		}
		fclose($handle);

		return $result;
	}
}
