<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocaemail\Administrator\Field;

\defined('_JEXEC') or die();

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

class PhocaEmailMailingListField extends ListField
{
	protected $type = 'PhocaEmailMailingList';

	public function setup(\SimpleXMLElement $element, $value, $group = null)
	{
		$return = parent::setup($element, $value, $group);

		if (!$return) {
			return false;
		}

		$manager  = (string) ($this->element['manager'] ?? '');
		$multiple = ((string) ($this->element['multiple'] ?? '') === 'true');

		// default is filter
		if ($manager === 'filter') {
			return true;
		}

		$id = (int) $this->form->getValue('id');

		if ($id > 0) {
			switch ($manager) {
				case 'subscriber':
					$table = '#__phocaemail_subscriber_lists';
					$column = 'id_subscriber';
					break;

				case 'newsletter':
				default:
					$table = '#__phocaemail_newsletter_lists';
					$column = 'id_newsletter';
					break;
			}

			$db = $this->getDatabase();
			$query = $db->getQuery(true)
				->select($db->quoteName('id_list'))
				->from($db->quoteName($table))
				->where($db->quoteName($column) . ' = :id')
				->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER);

			$db->setQuery($query);
			$activeIds = $db->loadColumn();

			if (!empty($activeIds)) {
				$this->value = $multiple ? $activeIds : $activeIds[0];
			} elseif ($multiple) {
				$this->value = [];
			}
		} elseif ($multiple && !\is_array($this->value)) {
			$this->value = [];
		}

		return true;
	}

	/**
	 * @return array Options for selection box
	 */
	protected function getOptions()
	{
		$multiple = ((string) ($this->element['multiple'] ?? '') === 'true');
		$manager  = (string) ($this->element['manager'] ?? '');

		$db = $this->getDatabase();
		$query = $db->getQuery(true)
			->select($db->quoteName(['id', 'title']))
			->from($db->quoteName('#__phocaemail_lists'))
			->order($db->quoteName('ordering') . ' ASC');

		$db->setQuery($query);
		$results = $db->loadAssocList();

		$options = [];

		if ($manager === 'filter' || !$multiple) {
			$options[] = HTMLHelper::_('select.option', '', '- ' . Text::_('COM_PHOCAEMAIL_SELECT_MAILING_LIST') . ' -');
		}

		foreach ($results as $result) {
			$options[] = HTMLHelper::_('select.option', $result['id'], $result['title']);
		}

		return $options;
	}
}
