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
 * \defgroup    zfacturecourrier    Module zFacturecourrier
 * \brief       Factures a envoyer par courrier postal
 * \file        htdocs/custom/zfacturecourrier/core/modules/modZFacturecourrier.class.php
 * \ingroup     zfacturecourrier
 * \brief       Description and activation file for module zFacturecourrier
 */

include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 * Class to describe and enable module zFacturecourrier
 *
 * Pour les clients qui veulent leurs factures par courrier postal :
 * marquage sur la fiche tiers, alertes dans les factures (fiche + liste),
 * et un bouton "Facture courrier" qui genere un PDF pret a poster
 * (lettre d'envoi + facture fusionnee + enveloppe en option).
 */
class modZFacturecourrier extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->numero = 104520;

		$this->rights_class = 'zfacturecourrier';
		$this->family = "technic";
		$this->module_position = '92';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "ZFcModuleDesc";
		$this->descriptionlong = "ZFcModuleDescLong";
		$this->editor_name = 'DIPPO - David GLANTERNIK';
		$this->editor_url = 'https://dippo.fr';
		$this->version = '1.0.0';
		$this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
		$this->picto = 'sending';

		$this->module_parts = array(
			'hooks' => array('invoicecard', 'invoicelist'),
		);

		// Data directories to create when module is enabled
		$this->dirs = array(
			0 => '/zfacturecourrier',
		);

		// Config pages
		$this->config_page_url = array('zfacturecourrier_setup.php@zfacturecourrier');

		// Dependencies
		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array("zfacturecourrier");

		// Constants
		$this->const = array(
			0 => array('ZFACTURECOURIER_MERGE', 'yesno', '1', 'Fusionner la facture dans le PDF courrier', 0, 'current'),
			1 => array('ZFACTURECOURIER_ENVELOPE', 'yesno', '0', 'Ajouter une page enveloppe a fenetre', 0, 'current'),
		);

		// Tabs
		$this->tabs = array();

		// Boxes
		$this->boxes = array();

		// Permissions
		$this->rights = array();
		$this->menu = array();

		$this->phpmin = array(8, 0);
		$this->need_dolibarr_version = array(22, 0, -1);
		$this->need_javascript_ajax = 0;
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();
	}

	/**
	 * Function called when module is enabled.
	 * Creates the extrafields used by the module (tiers + factures).
	 *
	 * @param string $options Options when enabling module
	 * @return int 1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $langs;

		require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';

		$extrafields = new ExtraFields($this->db);

		if (!$extrafields->getAttribute('zfc_courrier', 'societe')) {
			$extrafields->addExtraField(
				'zfc_courrier',
				$langs->transnoentities('ZFcExtraTiers'),
				'boolean',
				100,
				'',
				'societe',
				0,
				0,
				'',
				'',
				1,
				'',
				'',
				$langs->transnoentities('ZFcExtraTiersHelp')
			);
		}

		if (!$extrafields->getAttribute('zfc_courrierpdf', 'facture')) {
			$extrafields->addExtraField(
				'zfc_courrierpdf',
				$langs->transnoentities('ZFcExtraPdf'),
				'boolean',
				100,
				'',
				'facture',
				0,
				0,
				'',
				'',
				1
			);
		}

		if (!$extrafields->getAttribute('zfc_courrierdate', 'facture')) {
			$extrafields->addExtraField(
				'zfc_courrierdate',
				$langs->transnoentities('ZFcExtraPdfDate'),
				'datetime',
				101,
				'',
				'facture',
				0,
				0,
				'',
				'',
				1
			);
		}

		$sql = array();

		return $this->_init($sql, $options);
	}

	/**
	 * Function called when module is disabled.
	 *
	 * @param string $options Options when disabling module
	 * @return int 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();

		return $this->_remove($sql, $options);
	}
}
