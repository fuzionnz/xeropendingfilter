<?php
declare(strict_types = 1);

// phpcs:disable PSR1.Files.SideEffects
require_once 'xeropendingfilter.civix.php';
// phpcs:enable

use CRM_Xeropendingfilter_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function xeropendingfilter_civicrm_config(\CRM_Core_Config $config): void {
  _xeropendingfilter_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function xeropendingfilter_civicrm_install(): void {
  _xeropendingfilter_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function xeropendingfilter_civicrm_enable(): void {
  _xeropendingfilter_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_accountPushAlterMapped().
 *
 * Prevent pushing of Pending (Incomplete Transaction) contributions to Xero.
 * Only allow Pending (Pay Later) contributions.
 */
function xeropendingfilter_civicrm_accountPushAlterMapped($entity, &$data, &$save, $params) {
  if ($entity == 'invoice') {
    // Get the contribution
    $invoiceNumber = $params['InvoiceNumber'] ?? NULL;

    if ($invoiceNumber) {
      $prefix = CRM_Core_BAO_Setting::getItem('Xero Settings', 'xero_invoice_number_prefix');
      $contributionId = str_replace($prefix, '', $invoiceNumber);
      if (is_numeric($contributionId)) {
        try {
          $contribution = civicrm_api3('Contribution', 'getsingle', [
            'id' => $contributionId,
            'return' => ['contribution_status_id', 'is_pay_later']
          ]);

          // Status 2 = Pending
          if ($contribution['contribution_status_id'] == 2 && empty($contribution['is_pay_later'])) {
            // If is_pay_later is 0 or FALSE, this is "Pending (Incomplete Transaction)"
            // Don't push these to Xero
            $save = FALSE;
          }
        }
        catch (Exception $e) {
          \Civi::log()->error('Xero Push: Error checking contribution status: ' . $e->getMessage());
        }
      }
    }
  }
}
