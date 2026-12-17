<?php
/* @package Joomla
 * @extension Phoca Extension
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocaemail\Administrator\Helper;

\defined('_JEXEC') or die('Restricted access');

class SendErrorHelper
{
	/**
	 * True only if the mail server clearly and permanently rejected this recipient.
	 * In case of doubt false - the subscriber stays published.
	 */
	public static function isPermanentRecipientError($message, $email) {

		$message = strtolower((string)$message);
		$email   = strtolower(trim((string)$email));

		// The error must name this recipient
		if ($email === '' || strpos($message, $email) === false) {
			return false;
		}

		// Do not let words inside the address influence the result
		$message = str_replace($email, ' ', $message);

		// Temporary problems or problems of our own account/server
		if (preg_match('/sender|spam|blacklist|blocklist|blocked|limit|quota|too many|try again|temporar|greylist|graylist|authenticat|policy|relay|reputation|mailbox (is )?full|\b4\.\d{1,3}\.\d{1,3}\b/', $message)) {
			return false;
		}

		return (bool)preg_match('/invalid dns mx|user unknown|unknown user|no such (user|mailbox|recipient|address)|(user|mailbox|recipient|address|account) (does not|doesn\'t) exist|(user|mailbox) not found|domain not found|unrouteable address|invalid (recipient|mailbox)|no mailbox here|\b5\.1\.(1|2|10)\b/', $message);
	}
}
