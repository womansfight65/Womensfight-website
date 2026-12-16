<?php
/**
 * WF-Lead CRM — HTML rendering, dispatched by page-crm-saas.php
 * based on the wf_crm_route query var (e.g. '' -> dashboard,
 * 'leads' -> list, 'leads/42' -> detail).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wfsaas_crm_render_topbar( $active, $workspaces, $current_workspace_id ) {
	?>
	<div class="wfsaas-topbar">
		<div class="wfsaas-topbar-left">
			<span class="wfsaas-brand">WF-Lead CRM</span>
			<nav class="wfsaas-nav">
				<a href="/crm-saas/" class="<?php echo 'dashboard' === $active ? 'is-active' : ''; ?>">Dashboard</a>
				<a href="/crm-saas/leads" class="<?php echo 'leads' === $active ? 'is-active' : ''; ?>">Leads</a>
			</nav>
		</div>
		<div class="wfsaas-ws-switch">
			<?php if ( count( $workspaces ) > 1 ) : ?>
				<form method="get">
					<select name="ws" onchange="this.form.submit()">
						<?php foreach ( $workspaces as $w ) : ?>
							<option value="<?php echo (int) $w->id; ?>" <?php selected( (int) $w->id, $current_workspace_id ); ?>><?php echo esc_html( $w->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</form>
			<?php else : ?>
				<span><?php echo esc_html( $workspaces[0]->name ); ?></span>
			<?php endif; ?>
			<a href="?wfsaas_logout=1" class="wfsaas-btn" style="margin-left:10px;">লগআউট</a>
		</div>
	</div>
	<?php
}

function wfsaas_crm_render_onboarding( $error = '' ) {
	?>
	<div class="wfsaas-onboard">
		<h1>আপনার Workspace তৈরি করুন</h1>
		<p class="wfsaas-auth-sub">CRM ব্যবহার করতে প্রথমে একটি Workspace দরকার — এটি আপনার ব্যবসার নাম হতে পারে।</p>
		<?php if ( $error ) : ?><p class="wfsaas-auth-error"><?php echo esc_html( $error ); ?></p><?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'wfsaas_create_workspace', 'wfsaas_workspace_nonce' ); ?>
			<input type="text" name="workspace_name" placeholder="যেমনঃ আমার ব্যবসার নাম" required>
			<button type="submit" name="wfsaas_create_workspace" value="1" class="wfsaas-btn wfsaas-btn-primary">Workspace তৈরি করুন</button>
		</form>
	</div>
	<?php
}

function wfsaas_crm_render_dashboard( $workspace_id ) {
	$leads    = wfsaas_crm_get_leads( $workspace_id );
	$statuses = wfsaas_crm_statuses();
	$counts   = array_fill_keys( array_keys( $statuses ), 0 );
	foreach ( $leads as $lead ) {
		if ( isset( $counts[ $lead->status ] ) ) {
			++$counts[ $lead->status ];
		}
	}
	?>
	<div class="wfsaas-main">
		<h2>Dashboard</h2>
		<div class="wfsaas-stat-row">
			<?php foreach ( $statuses as $key => $label ) : ?>
				<div class="wfsaas-stat-card"><span><?php echo esc_html( $label ); ?></span><b><?php echo (int) $counts[ $key ]; ?></b></div>
			<?php endforeach; ?>
		</div>
		<p style="margin-top:24px;"><a class="wfsaas-btn wfsaas-btn-primary" href="/crm-saas/leads">সব Lead দেখুন →</a></p>
	</div>
	<?php
}

function wfsaas_crm_render_leads_list( $workspace_id, $error = '' ) {
	$leads    = wfsaas_crm_get_leads( $workspace_id );
	$statuses = wfsaas_crm_statuses();
	?>
	<div class="wfsaas-main">
		<h2>Leads</h2>

		<details class="wfsaas-crm-add" style="margin-bottom:20px;">
			<summary class="wfsaas-btn wfsaas-btn-primary" style="cursor:pointer;">+ নতুন Lead যোগ করুন</summary>
			<?php if ( $error ) : ?><p class="wfsaas-auth-error"><?php echo esc_html( $error ); ?></p><?php endif; ?>
			<form method="post" class="wfsaas-crm-form">
				<?php wp_nonce_field( 'wfsaas_crm_action', 'wfsaas_crm_nonce' ); ?>
				<input type="text" name="name" placeholder="নাম" required>
				<input type="text" name="phone" placeholder="ফোন নম্বর">
				<input type="email" name="email" placeholder="ইমেইল">
				<input type="text" name="source" placeholder="কোথা থেকে এলো (Facebook, Website...)">
				<textarea name="notes" placeholder="নোট"></textarea>
				<button type="submit" name="wfsaas_crm_create_lead" value="1" class="wfsaas-btn wfsaas-btn-primary">Lead যোগ করুন</button>
			</form>
		</details>

		<table class="wfsaas-crm-table">
			<thead><tr><th>নাম</th><th>ফোন</th><th>সোর্স</th><th>স্ট্যাটাস</th><th></th></tr></thead>
			<tbody>
				<?php if ( ! $leads ) : ?>
					<tr><td colspan="5">এখনো কোনো Lead নেই।</td></tr>
				<?php endif; ?>
				<?php foreach ( $leads as $lead ) : ?>
					<tr>
						<td><a href="/crm-saas/leads/<?php echo (int) $lead->id; ?>"><?php echo esc_html( $lead->name ); ?></a></td>
						<td><?php echo esc_html( $lead->phone ); ?></td>
						<td><?php echo esc_html( $lead->source ); ?></td>
						<td><?php echo esc_html( $statuses[ $lead->status ] ?? $lead->status ); ?></td>
						<td><a href="/crm-saas/leads/<?php echo (int) $lead->id; ?>">খুলুন →</a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

function wfsaas_crm_render_lead_detail( $workspace_id, $lead_id, $error = '' ) {
	$lead = wfsaas_crm_get_lead( $workspace_id, $lead_id );
	if ( ! $lead ) {
		echo '<div class="wfsaas-main"><p>এই Lead খুঁজে পাওয়া যায়নি।</p><p><a href="/crm-saas/leads">← Leads-এ ফিরে যান</a></p></div>';
		return;
	}
	$statuses   = wfsaas_crm_statuses();
	$activities = wfsaas_crm_get_activities( $workspace_id, $lead_id );
	?>
	<div class="wfsaas-main">
		<p><a href="/crm-saas/leads">← Leads-এ ফিরে যান</a></p>
		<h2><?php echo esc_html( $lead->name ); ?></h2>
		<?php if ( $error ) : ?><p class="wfsaas-auth-error"><?php echo esc_html( $error ); ?></p><?php endif; ?>
		<p>ফোনঃ <?php echo esc_html( $lead->phone ?: '—' ); ?> &middot; ইমেইলঃ <?php echo esc_html( $lead->email ?: '—' ); ?> &middot; সোর্সঃ <?php echo esc_html( $lead->source ?: '—' ); ?></p>
		<?php if ( $lead->notes ) : ?><p><?php echo nl2br( esc_html( $lead->notes ) ); ?></p><?php endif; ?>

		<form method="post" style="margin:16px 0;">
			<?php wp_nonce_field( 'wfsaas_crm_action', 'wfsaas_crm_nonce' ); ?>
			<input type="hidden" name="lead_id" value="<?php echo (int) $lead->id; ?>">
			<select name="status">
				<?php foreach ( $statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $lead->status ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" name="wfsaas_crm_update_status" value="1" class="wfsaas-btn">স্ট্যাটাস আপডেট করুন</button>
		</form>

		<h3>কার্যকলাপ / নোট</h3>
		<form method="post" class="wfsaas-crm-form">
			<?php wp_nonce_field( 'wfsaas_crm_action', 'wfsaas_crm_nonce' ); ?>
			<input type="hidden" name="lead_id" value="<?php echo (int) $lead->id; ?>">
			<textarea name="note" placeholder="নতুন নোট লিখুন" required></textarea>
			<button type="submit" name="wfsaas_crm_add_activity" value="1" class="wfsaas-btn wfsaas-btn-primary">নোট যোগ করুন</button>
		</form>
		<ul class="wfsaas-crm-activities">
			<?php foreach ( $activities as $a ) : ?>
				<li><span><?php echo esc_html( mysql2date( 'd M, Y h:i A', $a->created_at ) ); ?></span><p><?php echo nl2br( esc_html( $a->note ) ); ?></p></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}
