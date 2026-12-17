<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

\defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Session\Session;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Component\ComponentHelper;

$this->t['url'] = 'index.php?option=com_phocaemail&view=sendnewslettera&format=json&tmpl=component&'. Session::getFormToken().'=1';

$params		= ComponentHelper::getParams('com_phocaemail') ;
$emailRate	= $params->get('email_rate', 0);
$emailDelay = 0;
if ($emailRate > 0) {
    $emailDelay = (3600 / $emailRate) * 1000;
}


$app = Factory::getApplication();
        $wa  = $app->getDocument()->getWebAssetManager();
        $wa->addInlineScript(
    "Joomla.submitbutton = async function(task) {
        var form = document.adminForm;
        if (task == 'sendnewsletter.send') {
            if (form.newsletter.value == ''){
                alert( '". Text::_('COM_PHOCAEMAIL_ERROR_FIELD_NEWSLETTER', true)."' );
            } else {

                var url 						= '". $this->t['url']."';
                var dataPost 					= {};
                var nId							= form.newsletter.value;
                dataPost['newsletterid']		= nId;

                var subscribers	= [];
                ".'		' . $this->t['subscribersjs']."

                if (typeof subscribers[nId] !== 'undefined') {
                    var slength = subscribers[nId].length;
                } else {
                    var slength = 0;
                }

                var txtSending = '';
                var txtSendingFinished = '';

                async function delay(ms) {
                    return new Promise(resolve => setTimeout(resolve, ms));
                }

                if (slength == 0) {
                    alert( '" . Text::_("COM_PHOCAEMAIL_ERROR_THERE_ARE_NO_SUBSCRIBERS", true) . "' );
                } else {
                    jQuery(\"#phsendoutput\").empty();

                    var cSent = 0, cUnpublished = 0, cFailed = 0, cInRow = 0, stopped = false;

                    async function mainLoop(slength) {
                        for (var i = 0; i < slength; i++) {
                            var j = i + 1;

                            txtSending = '<div class=\"ph-sending-msg\">" . Text::_("COM_PHOCAEMAIL_SENDING_EMAIL_PLEASE_WAIT", true) . " (' + j + '/' + slength + ') ...</div>';
                            jQuery(\"#phsendoutput\").append(txtSending);

                            dataPost['subscriberid'] = subscribers[nId][i];

                            try {
                                var data = await jQuery.ajax({
                                    url: url,
                                    type: 'POST',
                                    data: dataPost,
                                    dataType: 'JSON'
                                });

                                if (data.result == 'sent') { cSent++; cInRow = 0; }
                                else if (data.result == 'unpublished') { cUnpublished++; cInRow = 0; }
                                else if (data.result == 'failed') { cFailed++; cInRow++; }

                                if (data.status == 1) {
                                    jQuery(\"#phsendoutput\").append(data.message);
                                } else {
                                    jQuery(\"#phsendoutput\").append(data.error);
                                }

                            } catch (error) {
                                var errorMessage = '<div class=\"ph-sending-msg-error\">'
                                    + 'AJAX error while sending to subscriber '
                                    + dataPost['subscriberid']
                                    + ': ' + error.status + ' ' + error.statusText;

                                if (error.responseText) {
                                    errorMessage += '<br>Response: ' + jQuery('<div>').text(error.responseText).html();
                                }

                                errorMessage += '</div>';

                                jQuery(\"#phsendoutput\").append(errorMessage);

                                cFailed++;
                                cInRow++;
                            }

                            // Several failures in a row: probably a general problem (login, limit, server)
                            if (cInRow >= 5) {
                                stopped = true;
                                jQuery(\"#phsendoutput\").append('<div class=\"alert alert-danger\">" . Text::_("COM_PHOCAEMAIL_SENDING_STOPPED", true) . "</div>');
                                break;
                            }

                            jQuery(\"#phsendoutput\").scrollTop(
                                jQuery(\"#phsendoutput\")[0].scrollHeight
                            );

                            if (i < slength - 1) {
                                await delay($emailDelay);
                            }
                        }

                        txtSendingFinished = '<div class=\"ph-sending-msg-finish\">" . Text::_("COM_PHOCAEMAIL_SENDING_EMAIL_FINISHED", true) . "</div>';
                        if (stopped) {
                            txtSendingFinished = '';
                        }
                        jQuery(\"#phsendoutput\").append(txtSendingFinished);
                        jQuery(\"#phsendoutput\").append('<div class=\"alert alert-info\">" . Text::_("COM_PHOCAEMAIL_SUMMARY_SENT", true) . ": ' + cSent + '<br>" . Text::_("COM_PHOCAEMAIL_SUMMARY_UNPUBLISHED", true) . ": ' + cUnpublished + '<br>" . Text::_("COM_PHOCAEMAIL_SUMMARY_FAILED", true) . ": ' + cFailed + '</div>');
                        jQuery(\"#phsendoutput\").scrollTop(jQuery(\"#phsendoutput\")[0].scrollHeight);
                    }

                    const loopLimit = slength;
                    await mainLoop(loopLimit);
                }
            }
        } else if (task == 'sendnewsletter.cancel') {
            Joomla.submitform(task, document.getElementById('adminForm'));
        }
    }"
);

?>

<form action="index.php?option=com_phocaemail&view=sendnewsletter" method="post" name="adminForm" id="adminForm">
	<div class="span10 form-horizontal">

		<div class="control-group">
			<div class="control-label"><?php echo Text::_('COM_PHOCAEMAIL_NEWSLETTER'); ?></div>
				<div class="controls"><?php echo $this->t['newsletterlist']; ?>
					<button onclick="Joomla.submitbutton('sendnewsletter.send');return false;" class="btn btn-success">
					<span class="icon-envelope"></span><?php echo Text::_('COM_PHOCAEMAIL_SEND'); ?></button>

				</div>
			</div>

		<div class="control-group">
			<div class="control-label"></div>
			<div class="controls">
				<div class="ph-send-output" id="phsendoutput"></div>
			</div>
		</div>

	</div>

	<!-- Second Column -->
	<div class="span2">
		<ul>
			<li><?php echo Text::_('COM_PHOCAEMAIL_SEND_NEWSLETTER_INFO'); ?></li>
			<li><?php echo Text::_('COM_PHOCAEMAIL_SEND_NEWSLETTER_INFO_2'); ?></li>
		</ul>
	</div>

	<input type="hidden" name="task" value="" />
	<?php echo HTMLHelper::_( 'form.token' ); ?>
</form>
