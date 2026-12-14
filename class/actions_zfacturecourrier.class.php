<?php
/* Copyright (C) 2026 David GLANTERNIK <https://dippo.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    htdocs/custom/zfacturecourrier/class/actions_zfacturecourrier.class.php
 * \ingroup zfacturecourrier
 * \brief   Hook interception: alerts and "Facture courrier" PDF for invoices.
 */

require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';

/**
 * Class ActionsZFacturecourrier
 */
class ActionsZFacturecourrier
{
	/**
	 * @var DoliDB Database handler.
	 */
	private $db;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}


	/**
	 * Check the hook context.
	 *
	 * @param array  $parameters Hook parameters
	 * @param string $context    Expected context
	 * @return bool
	 */
	private function isContext(array $parameters, $context)
	{
		return (isset($parameters['currentcontext']) && $parameters['currentcontext'] == $context);
	}

	/**
	 * Does this thirdparty want its invoices by postal mail?
	 * (extrafield zfc_courrier on societe, with a per-request cache)
	 *
	 * @param int $socid Thirdparty id
	 * @return bool
	 */
	private function socWantsMail($socid)
	{
		static $cache = array();

		$socid = (int) $socid;
		if ($socid <= 0) {
			return false;
		}
		if (!array_key_exists($socid, $cache)) {
			$cache[$socid] = false;
			$sql = 'SELECT zfc_courrier FROM ' . MAIN_DB_PREFIX . 'societe_extrafields WHERE fk_object = ' . $socid;
			$resql = $this->db->query($sql);
			if ($resql) {
				$obj = $this->db->fetch_object($resql);
				if ($obj && (int) $obj->zfc_courrier == 1) {
					$cache[$socid] = true;
				}
				$this->db->free($resql);
			}
		}

		return $cache[$socid];
	}

	/**
	 * Fill $object->array_options for an invoice (safe to call anytime).
	 *
	 * @param Facture $object Invoice
	 * @return void
	 */
	private function loadInvoiceOptions($object)
	{
		if (!isset($object->array_options) || !array_key_exists('options_zfc_courrierpdf', (array) $object->array_options)) {
			$object->fetch_optionals();
		}
	}


	/**
	 * Warning banner on the invoice card for "courrier" customers.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Object
	 * @param string       $action     Current action
	 * @param HookManager  $hookmanager Hook manager
	 * @return int <0 if KO, 0 if nothing done, 1 if done
	 */
	public function formObjectOptions($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (!$this->isContext($parameters, 'invoicecard') || $object->element != 'facture') {
			return 0;
		}
		if (!$this->socWantsMail($object->socid)) {
			return 0;
		}

		$this->loadInvoiceOptions($object);

		if (!empty($object->array_options['options_zfc_courrierpdf'])) {
			$date = $object->array_options['options_zfc_courrierdate'];
			$datetxt = $date ? dol_print_date(dol_stringtotime($date), 'dayhour') : '';
			$msg = $datetxt ? $langs->trans('ZFcAlertMailed', $datetxt) : $langs->trans('ZFcAlertMailed', '');
		} else {
			$msg = $langs->trans('ZFcAlertPending');
		}

		print '<div class="warning" style="padding: 6px;">' . img_warning() . ' ' . $msg . '</div>';

		return 1;
	}


	/**
	 * Badge column in the invoices list.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Object
	 * @param string       $action     Current action
	 * @param HookManager  $hookmanager Hook manager
	 * @return int <0 if KO, 0 if nothing done, 1 if done
	 */
	public function printFieldListSelect($parameters, &$object, &$action, $hookmanager)
	{
		if (!$this->isContext($parameters, 'invoicelist')) {
			return 0;
		}

		$this->resPrint = ', zfcsoce.zfc_courrier as zfc_courrierflag, zfcfe.zfc_courrierpdf as zfc_courrierpdf, zfcfe.zfc_courrierdate as zfc_courrierdate';

		return 1;
	}

	/**
	 * Joins for the badge column.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Object
	 * @param string       $action     Current action
	 * @param HookManager  $hookmanager Hook manager
	 * @return int <0 if KO, 0 if nothing done, 1 if done
	 */
	public function printFieldListFrom($parameters, &$object, &$action, $hookmanager)
	{
		if (!$this->isContext($parameters, 'invoicelist')) {
			return 0;
		}

		$this->resPrint = ' LEFT JOIN ' . MAIN_DB_PREFIX . 'societe_extrafields AS zfcsoce ON zfcsoce.fk_object = f.fk_soc';
		$this->resPrint .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'facture_extrafields AS zfcfe ON zfcfe.fk_object = f.rowid';

		return 1;
	}

	/**
	 * Column title in the invoices list.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Object
	 * @param string       $action     Current action
	 * @param HookManager  $hookmanager Hook manager
	 * @return int <0 if KO, 0 if nothing done, 1 if done
	 */
	public function printFieldListTitle($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (!$this->isContext($parameters, 'invoicelist')) {
			return 0;
		}

		$this->resPrint = '<th class="wrapcolumlist center">' . img_picto('', 'sending', 'class="paddingrightonly"') . dol_escape_htmltag($langs->trans('ZFcListTitle')) . '</th>';
		if (isset($parameters['totalarray']['nbfield'])) {
			$parameters['totalarray']['nbfield']++;
		}

		return 1;
	}

	/**
	 * Badge cell in the invoices list.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Object
	 * @param string       $action     Current action
	 * @param HookManager  $hookmanager Hook manager
	 * @return int <0 if KO, 0 if nothing done, 1 if done
	 */
	public function printFieldListValue($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (!$this->isContext($parameters, 'invoicelist')) {
			return 0;
		}

		$obj = isset($parameters['obj']) ? $parameters['obj'] : null;

		$this->resPrint = '<td class="center nowraponall">';
		if ($obj && !empty($obj->zfc_courrierflag)) {
			if (!empty($obj->zfc_courrierpdf)) {
				$datetxt = !empty($obj->zfc_courrierdate) ? dol_print_date(dol_stringtotime($obj->zfc_courrierdate), 'dayhour') : '';
				$this->resPrint .= img_picto($langs->trans('ZFcAlertMailed', $datetxt), 'fonta_send_check_green');
			} else {
				$this->resPrint .= img_picto($langs->trans('ZFcAlertPending'), 'fonta_send_orange');
			}
		}
		$this->resPrint .= '</td>';

		if (empty($parameters['i']) && isset($parameters['totalarray']['nbfield'])) {
			$parameters['totalarray']['nbfield']++;
		}

		return 1;
	}


	/**
	 * "Facture courrier" button on the invoice card.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Object
	 * @param string       $action     Current action
	 * @param HookManager  $hookmanager Hook manager
	 * @return int <0 if KO, 0 if nothing done, 1 if done
	 */
	public function addMoreActionsButtons($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $user;

		if (!$this->isContext($parameters, 'invoicecard') || $object->element != 'facture') {
			return 0;
		}
		if (empty($user->rights->facture->lire)) {
			return 0;
		}
		// Available once the invoice is validated (1 = validated, 2 = paid); never on draft/abandoned.
		if ((int) $object->statut != Facture::STATUS_VALIDATED && (int) $object->statut != Facture::STATUS_CLOSED) {
			return 0;
		}

		$url = $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&action=buildpdfcourrier&token=' . newToken();

		print '<a class="butAction" href="' . $url . '">' . img_picto('', 'sending', 'class="paddingrightonly"') . dol_escape_htmltag($langs->trans('ZFcBuildButton')) . '</a>';

		return 1;
	}


	/**
	 * Handle the "buildpdfcourrier" action.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Object
	 * @param string       $action     Current action
	 * @param HookManager  $hookmanager Hook manager
	 * @return int <0 if KO, 0 if not handled, 1 if handled
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $user, $conf, $mysoc;

		if (!$this->isContext($parameters, 'invoicecard') || $object->element != 'facture') {
			return 0;
		}

		if (GETPOST('action', 'aZ09') != 'buildpdfcourrier') {
			return 0;
		}

		if (empty($user->rights->facture->lire)) {
			accessforbidden();
		}

		if ((int) $object->statut != Facture::STATUS_VALIDATED && (int) $object->statut != Facture::STATUS_CLOSED) {
			setEventMessages($langs->trans('ZFcErrorNotValidated'), null, 'errors');
			header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id));
			exit;
		}

		$redirect = 'Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id);

		// --- 1. Make sure the standard invoice PDF exists ---
		$dir = $conf->facture->multidir_output[isset($object->entity) ? $object->entity : $conf->entity];
		$invoicefile = $dir . '/' . $object->ref . '/' . $object->ref . '.pdf';

		if (!dol_is_file($invoicefile)) {
			if (empty($object->model_pdf)) {
				$object->model_pdf = getDolGlobalString('FACTURE_ADDON_PDF', 'sponge');
			}
			$result = $object->generateDocument($object->model_pdf, $langs, 0, 0, 0);
			if ($result <= 0) {
				setEventMessages($object->error, $object->errors, 'errors');
				header($redirect);
				exit;
			}
		}
		if (!dol_is_file($invoicefile)) {
			setEventMessages($langs->trans('ZFcErrorInvoicePdf'), null, 'errors');
			header($redirect);
			exit;
		}

		// --- 2. Customer ---
		$soc = new Societe($this->db);
		if ($soc->fetch($object->socid) <= 0) {
			setEventMessages($langs->trans('ZFcErrorCustomer'), null, 'errors');
			header($redirect);
			exit;
		}

		// --- 3. Build the letter PDF (and merge the invoice) ---
		require_once DOL_DOCUMENT_ROOT . '/core/lib/pdf.lib.php';
		require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

		$pdf = pdf_getInstance(getDolGlobalString('MAIN_PDF_FORMAT', 'A4'));
		if (is_string($pdf) && $pdf != '') { // pdf_getInstance returns an error string on failure
			setEventMessages($pdf, null, 'errors');
			header($redirect);
			exit;
		}

		$pdf->SetTitle($langs->trans('ZFcPdfTitle', $object->ref));
		$pdf->SetAuthor($mysoc->name);
		$pdf->SetMargins(15, 18, 15);
		$pdf->SetAutoPageBreak(true, 18);
		$pdf->AddPage();

		$sender = $this->addressBlock($mysoc);
		$recipient = $this->addressBlock($soc);

		// Sender, top left
		$pdf->SetFont('helvetica', 'B', 11);
		$pdf->SetXY(15, 20);
		$pdf->MultiCell(80, 5, $mysoc->name, 0, 'L');
		$pdf->SetFont('helvetica', '', 9);
		$pdf->SetXY(15, 27);
		$pdf->MultiCell(80, 4.5, $sender, 0, 'L');

		// Date, right
		$pdf->SetFont('helvetica', '', 10);
		$pdf->SetXY(110, 20);
		$pdf->MultiCell(70, 5, dol_print_date($object->date ? $object->date : dol_now(), 'day', 'auto', $langs), 0, 'R');

		// Recipient
		$pdf->SetFont('helvetica', 'B', 11);
		$pdf->SetXY(15, 48);
		$pdf->MultiCell(85, 5.5, $recipient, 0, 'L');

		// Substitutions
		$invoicep = $object->date ? dol_print_date($object->date, 'day', 'auto', $langs) : '';
		$substitutionarray = array(
			'{REF}' => $object->ref,
			'{DATE}' => $invoicep,
			'{CLIENT}' => $soc->name,
			'{TOTAL_HT}' => price($object->total_ht, 0, $langs, 1, -1, -1, $conf->currency),
			'{TOTAL_TTC}' => price($object->total_ttc, 0, $langs, 1, -1, -1, $conf->currency),
			'{SOCIETE}' => $mysoc->name,
		);

		// Subject line
		$pdf->SetFont('helvetica', 'B', 11);
		$pdf->SetXY(15, 92);
		$pdf->MultiCell(180, 6, $langs->trans('ZFcLetterSubject', $object->ref, $invoicep, price($object->total_ttc, 0, $langs, 1, -1, -1, $conf->currency)), 0, 'L');

		// Letter body (custom file, or default from language)
		$body = $this->getLetterBody();
		$body = str_replace('\n', "\n", $body);
		$body = strtr($body, $substitutionarray);
		$pdf->SetFont('helvetica', '', 10);
		$pdf->SetXY(15, 104);
		$pdf->MultiCell(180, 5.5, $body, 0, 'L');

		// --- Optional envelope page (address positioned for a windowed envelope) ---
		if (getDolGlobalInt('ZFACTURECOURIER_ENVELOPE')) {
			$pdf->AddPage();
			$pdf->SetFont('helvetica', '', 8);
			$pdf->SetXY(15, 15);
			$pdf->MultiCell(60, 4, $mysoc->name . "\n" . $mysoc->zip . ' ' . $mysoc->town, 0, 'L');
			$pdf->SetFont('helvetica', '', 11);
			$pdf->SetXY(25, 48);
			$pdf->MultiCell(90, 6, $recipient, 0, 'L');
		}

		// --- Merge the invoice pages into the same PDF ---
		if (getDolGlobalInt('ZFACTURECOURIER_MERGE', 1)) {
			if (method_exists($pdf, 'setSourceFile') && method_exists($pdf, 'importPage')) {
				$pagecount = $pdf->setSourceFile($invoicefile);
				for ($i = 1; $i <= $pagecount; $i++) {
					$tplIdx = $pdf->importPage($i);
					if ($tplIdx !== false) {
						$s = $pdf->getTemplatesize($tplIdx);
						$pdf->AddPage($s['h'] > $s['w'] ? 'P' : 'L');
						$pdf->useTemplate($tplIdx);
					}
				}
			} else {
				setEventMessages($langs->trans('ZFcMergeNotSupported'), null, 'warnings');
			}
		}

		// --- Save ---
		$outname = $object->ref . '_courrier.pdf';
		$outfile = $dir . '/' . $object->ref . '/' . $outname;

		$pdf->Output($outfile, 'F');
		dolChmod($outfile);

		// --- 4. Mark the invoice as mailed (extrafields) ---
		$this->markInvoiceMailed($object);

		// --- 5. Message with the download link ---
		$downloadurl = DOL_URL_ROOT . '/document.php?modulepart=facture&attachment=1&file=' . urlencode($object->ref . '/' . $outname);
		setEventMessages($langs->trans('ZFcPdfGenerated', '<a href="' . $downloadurl . '" target="_blank">' . $outname . '</a>'), null);

		header($redirect);
		exit;
	}


	/**
	 * Build a simple postal address block for a company/thirdparty.
	 *
	 * @param Societe $company Object with name/address/zip/town/country
	 * @return string
	 */
	private function addressBlock($company)
	{
		$block = '';
		if (!empty($company->name)) {
			$block .= $company->name;
		}
		if (!empty($company->address)) {
			$block .= "\n" . $company->address;
		}
		if (!empty($company->zip) || !empty($company->town)) {
			$block .= "\n" . trim($company->zip . ' ' . $company->town);
		}
		if (!empty($company->country)) {
			$block .= "\n" . $company->country;
		}

		return $block;
	}

	/**
	 * Letter body: custom file if set, otherwise the default translation.
	 *
	 * @return string
	 */
	private function getLetterBody()
	{
		global $langs;

		$file = DOL_DATA_ROOT . '/zfacturecourrier/corps_lettre.txt';
		if (dol_is_file($file)) {
			$content = file_get_contents($file);
			if (trim((string) $content) !== '') {
				return (string) $content;
			}
		}

		return $langs->transnoentities('ZFcDefaultBody');
	}

	/**
	 * Mark the invoice extrafields (PDF generated + date).
	 *
	 * @param Facture $object Invoice
	 * @return void
	 */
	private function markInvoiceMailed($object)
	{
		$date = dol_print_date(dol_now(), 'standard');

		$sql = 'INSERT INTO ' . MAIN_DB_PREFIX . 'facture_extrafields (fk_object, zfc_courrierpdf, zfc_courrierdate)';
		$sql .= ' VALUES (' . ((int) $object->id) . ", 1, '" . $this->db->escape($date) . "')";
		$sql .= ' ON DUPLICATE KEY UPDATE zfc_courrierpdf = 1, zfc_courrierdate = VALUES(zfc_courrierdate)';

		$resql = $this->db->query($sql);
		if (!$resql) {
			dol_syslog('ActionsZFacturecourrier::markInvoiceMailed failed: ' . $this->db->lasterror(), LOG_WARNING);
		}
	}
}
