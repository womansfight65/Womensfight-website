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
