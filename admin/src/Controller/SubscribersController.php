<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocaemail\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Factory;
use Phoca\Component\Phocaemail\Administrator\Helper\CsvHelper;

class SubscribersController extends AdminController
{

	public function getModel($name = 'Subscriber', $prefix = 'Administrator', $config = array())
	{
		$model = parent::getModel($name, $prefix, array('ignore_request' => true));
		return $model;
	}

	public function assignlist() {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

		$app    = Factory::getApplication();
		$this->setRedirect('index.php?option=com_phocaemail&view=subscribers');

		if (!$app->getIdentity()->authorise('core.edit', 'com_phocaemail')) {
			$this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
			return;
		}

		$ids = $this->input->post->get('cid', array(), 'array');
		$ids = array_filter(ArrayHelper::toInteger($ids));
		$list = $this->input->post->getInt('assign_list_id', 0);

		$db = Factory::getDbo();
		$db->setQuery('SELECT id FROM #__phocaemail_lists WHERE id = ' . (int)$list);

		if (empty($ids) || !$db->loadResult()) {
			$this->setMessage(Text::_('COM_PHOCAEMAIL_ASSIGN_SELECT'), 'warning');
			return;
		}

		$count = 0;
		foreach ($ids as $id) {
			// Skip subscribers which are already in this list
			$db->setQuery('SELECT COUNT(*) FROM #__phocaemail_subscriber_lists WHERE id_subscriber = ' . (int)$id . ' AND id_list = ' . (int)$list);
			if ($db->loadResult()) {
				continue;
			}
			$db->setQuery('INSERT INTO #__phocaemail_subscriber_lists (id_subscriber, id_list) VALUES (' . (int)$id . ', ' . (int)$list . ')');
			$db->execute();
			$count++;
		}

		$this->setMessage(Text::sprintf('COM_PHOCAEMAIL_ASSIGN_DONE', $count, count($ids) - $count));
	}

	public function removelist() {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

		$app    = Factory::getApplication();
		$this->setRedirect('index.php?option=com_phocaemail&view=subscribers');

		if (!$app->getIdentity()->authorise('core.edit', 'com_phocaemail')) {
			$this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
			return;
		}

		$ids  = array_filter(ArrayHelper::toInteger($this->input->post->get('cid', array(), 'array')));
		$list = $this->input->post->getInt('assign_list_id', 0);

		if (empty($ids) || $list < 1) {
			$this->setMessage(Text::_('COM_PHOCAEMAIL_ASSIGN_SELECT'), 'warning');
			return;
		}

		// Removes only the assignment, the subscriber itself stays
		$db = Factory::getDbo();
		$db->setQuery('DELETE FROM #__phocaemail_subscriber_lists WHERE id_list = ' . (int)$list . ' AND id_subscriber IN (' . implode(',', $ids) . ')');
		$db->execute();

		$this->setMessage(Text::sprintf('COM_PHOCAEMAIL_REMOVE_DONE', $db->getAffectedRows()));
	}

	public function export() {
		Session::checkToken('get') or jexit(Text::_('JINVALID_TOKEN'));

		$app = Factory::getApplication();
		if (!$app->getIdentity()->authorise('core.edit', 'com_phocaemail')) {
			$this->setRedirect('index.php?option=com_phocaemail&view=subscribers', Text::_('JERROR_ALERTNOAUTHOR'), 'error');
			return;
		}

		while (ob_get_level()) { ob_end_clean(); }
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d-His') . '.csv"');
		header('Cache-Control: no-store');

		$out = fopen('php://output', 'w');
		CsvHelper::export(Factory::getDbo(), $out);
		fclose($out);
		$app->close();
	}

	public function import() {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

		$this->setRedirect('index.php?option=com_phocaemail&view=subscribers');

		if (!Factory::getApplication()->getIdentity()->authorise('core.create', 'com_phocaemail')) {
			$this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
			return;
		}

		$file = $this->input->files->get('csvfile', null, 'raw');
		if (empty($file['tmp_name']) || !empty($file['error']) || !is_uploaded_file($file['tmp_name'])
			|| strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
			$this->setMessage(Text::_('COM_PHOCAEMAIL_IMPORT_NO_FILE'), 'warning');
			return;
		}

		$result = CsvHelper::import(Factory::getDbo(), file_get_contents($file['tmp_name']));
		if ($result === false) {
			$this->setMessage(Text::_('COM_PHOCAEMAIL_IMPORT_NO_EMAIL_COLUMN'), 'error');
			return;
		}

		$this->setMessage(Text::sprintf('COM_PHOCAEMAIL_IMPORT_DONE', $result['added'], $result['existing'], $result['invalid']));
	}

	public function saveOrderAjax() {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
		$pks = $this->input->post->get('cid', array(), 'array');
		$order = $this->input->post->get('order', array(), 'array');
		ArrayHelper::toInteger($pks);
		ArrayHelper::toInteger($order);
		$model = $this->getModel();
		$return = $model->saveorder($pks, $order);
		if ($return) { echo "1";}
		Factory::getApplication()->close();
	}
}
?>
