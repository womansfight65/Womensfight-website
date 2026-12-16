<?php
/**
 * SaaS Core — product registry + entitlement checks. Ported from the
 * WordPress-coupled attempt (feature/wf-lead-crm): same registry, same
 * "no payment gateway yet, so new workspaces get an automatic trial"
 * placeholder — still flagged here as a stand-in, not real billing.
 */
namespace SaasCore\Entitlements;

use PDO;

class Entitlements {
	public function __construct( private PDO $db ) {}

	public static function productRegistry(): array {
		return array(
			'crm-saas'        => array( 'label' => 'WF-Lead CRM', 'path' => '/crm-saas/', 'available' => true ),
			'invoice-saas'    => array( 'label' => 'Invoice', 'path' => '/invoice-saas/', 'available' => false ),
			'stock-saas'      => array( 'label' => 'Stock', 'path' => '/stock-saas/', 'available' => false ),
			'cashbook-saas'   => array( 'label' => 'Cashbook', 'path' => '/cashbook-saas/', 'available' => false ),
			'attendance-saas' => array( 'label' => 'Attendance', 'path' => '/attendance-saas/', 'available' => false ),
			'booking-saas'    => array( 'label' => 'Booking', 'path' => '/booking-saas/', 'available' => false ),
			'task-saas'       => array( 'label' => 'Task', 'path' => '/task-saas/', 'available' => false ),
			'content-saas'    => array( 'label' => 'Content', 'path' => '/content-saas/', 'available' => false ),
			'quotation-saas'  => array( 'label' => 'Quotation', 'path' => '/quotation-saas/', 'available' => false ),
		);
	}

	public function canUse( int $workspaceId, string $productSlug ): bool {
		$stmt = $this->db->prepare(
			'SELECT status, current_period_end FROM subscriptions WHERE workspace_id = ? AND product_slug = ?'
		);
		$stmt->execute( array( $workspaceId, $productSlug ) );
		$row = $stmt->fetch();

		if ( ! $row ) {
			return false;
		}
		if ( ! in_array( $row->status, array( 'active', 'trialing' ), true ) ) {
			return false;
		}
		if ( $row->current_period_end && strtotime( $row->current_period_end ) < time() ) {
			return false;
		}
		return true;
	}

	/** Placeholder until real payment management exists — see class docblock. */
	public function startTrial( int $workspaceId, string $productSlug, int $days = 14 ): void {
		$periodEnd = gmdate( 'Y-m-d H:i:s', time() + $days * 86400 );
		$stmt      = $this->db->prepare(
			"INSERT INTO subscriptions (workspace_id, product_slug, plan, status, current_period_end, created_at)
			 VALUES (?, ?, 'trial', 'trialing', ?, NOW())
			 ON DUPLICATE KEY UPDATE plan = plan"
		);
		$stmt->execute( array( $workspaceId, $productSlug, $periodEnd ) );
	}
}
