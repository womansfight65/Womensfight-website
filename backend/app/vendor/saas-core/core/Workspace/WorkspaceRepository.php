<?php
/**
 * SaaS Core — workspaces. A workspace is the tenant boundary: every
 * product table carries a workspace_id, and every query a product
 * runs is scoped to one. Same model as the earlier WordPress-coupled
 * attempt (feature/wf-lead-crm), ported from $wpdb to plain PDO.
 */
namespace SaasCore\Workspace;

use PDO;

class WorkspaceRepository {
	public function __construct( private PDO $db ) {}

	public function forUser( int $userId ): array {
		$stmt = $this->db->prepare(
			'SELECT w.* FROM workspaces w
			 INNER JOIN workspace_members m ON m.workspace_id = w.id
			 WHERE m.user_id = ? ORDER BY w.name ASC'
		);
		$stmt->execute( array( $userId ) );
		return $stmt->fetchAll();
	}

	public function isMember( int $workspaceId, int $userId ): bool {
		$stmt = $this->db->prepare(
			'SELECT id FROM workspace_members WHERE workspace_id = ? AND user_id = ?'
		);
		$stmt->execute( array( $workspaceId, $userId ) );
		return (bool) $stmt->fetchColumn();
	}

	public function roleFor( int $workspaceId, int $userId ): ?string {
		$stmt = $this->db->prepare( 'SELECT role FROM workspace_members WHERE workspace_id = ? AND user_id = ?' );
		$stmt->execute( array( $workspaceId, $userId ) );
		$role = $stmt->fetchColumn();
		return false !== $role ? (string) $role : null;
	}

	/** @return object[] each with id, name, email, role, created_at */
	public function members( int $workspaceId ): array {
		$stmt = $this->db->prepare(
			"SELECT u.id, u.name, u.email, m.role, m.created_at
			 FROM workspace_members m
			 INNER JOIN users u ON u.id = m.user_id
			 WHERE m.workspace_id = ?
			 ORDER BY FIELD(m.role, 'owner', 'admin', 'manager', 'employee'), u.name ASC"
		);
		$stmt->execute( array( $workspaceId ) );
		return $stmt->fetchAll();
	}

	public function countByRole( int $workspaceId, string $role ): int {
		$stmt = $this->db->prepare( 'SELECT COUNT(*) FROM workspace_members WHERE workspace_id = ? AND role = ?' );
		$stmt->execute( array( $workspaceId, $role ) );
		return (int) $stmt->fetchColumn();
	}

	/** @return array{ok:bool,error?:string} adds an existing registered user to the workspace by email */
	public function addMemberByEmail( int $workspaceId, string $email, string $role ): array {
		$stmt = $this->db->prepare( 'SELECT id FROM users WHERE email = ?' );
		$stmt->execute( array( $email ) );
		$userId = $stmt->fetchColumn();
		if ( false === $userId ) {
			return array( 'ok' => false, 'error' => 'no_such_user' );
		}
		$userId = (int) $userId;

		if ( $this->isMember( $workspaceId, $userId ) ) {
			return array( 'ok' => false, 'error' => 'already_member' );
		}

		$this->db->prepare( 'INSERT INTO workspace_members (workspace_id, user_id, role, created_at) VALUES (?, ?, ?, NOW())' )
			->execute( array( $workspaceId, $userId, $role ) );

		return array( 'ok' => true );
	}

	public function updateRole( int $workspaceId, int $userId, string $role ): void {
		$this->db->prepare( 'UPDATE workspace_members SET role = ? WHERE workspace_id = ? AND user_id = ?' )
			->execute( array( $role, $workspaceId, $userId ) );
	}

	public function removeMember( int $workspaceId, int $userId ): void {
		$this->db->prepare( 'DELETE FROM workspace_members WHERE workspace_id = ? AND user_id = ?' )
			->execute( array( $workspaceId, $userId ) );
	}

	/** @param array{name:string,business_category:?string,address:?string,phone:?string,email:?string,website:?string,logo_url:?string} $fields */
	public function updateProfile( int $workspaceId, array $fields ): void {
		$this->db->prepare(
			'UPDATE workspaces SET name = ?, business_category = ?, address = ?, phone = ?, email = ?, website = ?, logo_url = ? WHERE id = ?'
		)->execute(
			array(
				$fields['name'],
				$fields['business_category'],
				$fields['address'],
				$fields['phone'],
				$fields['email'],
				$fields['website'],
				$fields['logo_url'],
				$workspaceId,
			)
		);
	}

	public function updateDisabledModules( int $workspaceId, string $disabledModulesCsv ): void {
		$this->db->prepare( 'UPDATE workspaces SET disabled_modules = ? WHERE id = ?' )
			->execute( array( $disabledModulesCsv, $workspaceId ) );
	}

	public function create( string $name, int $ownerUserId ): int {
		$slug = $this->slugify( $name ) . '-' . $ownerUserId . '-' . bin2hex( random_bytes( 2 ) );

		$this->db->prepare( 'INSERT INTO workspaces (name, slug, owner_user_id, created_at) VALUES (?, ?, ?, NOW())' )
			->execute( array( $name, $slug, $ownerUserId ) );
		$workspaceId = (int) $this->db->lastInsertId();

		$this->db->prepare( "INSERT INTO workspace_members (workspace_id, user_id, role, created_at) VALUES (?, ?, 'owner', NOW())" )
			->execute( array( $workspaceId, $ownerUserId ) );

		return $workspaceId;
	}

	/**
	 * Resolves which workspace a request is for: an explicit ?ws=123
	 * (only honoured if the user is actually a member), else the
	 * browser's remembered cookie, else the user's first workspace.
	 */
	public function resolveCurrent( int $userId, array $workspaces, ?int $requested, ?string $remembered ): int {
		if ( ! $workspaces ) {
			return 0;
		}
		$ids = array_map( fn( $w ) => (int) $w->id, $workspaces );

		if ( $requested && in_array( $requested, $ids, true ) ) {
			return $requested;
		}
		if ( $remembered && in_array( (int) $remembered, $ids, true ) ) {
			return (int) $remembered;
		}
		return (int) $workspaces[0]->id;
	}

	private function slugify( string $name ): string {
		$slug = strtolower( trim( preg_replace( '/[^a-zA-Z0-9]+/', '-', $name ), '-' ) );
		return '' !== $slug ? $slug : 'workspace';
	}
}
