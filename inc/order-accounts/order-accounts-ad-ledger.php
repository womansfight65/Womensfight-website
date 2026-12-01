<?php
/**
 * Ad Budget Ledger — a separate accounting ledger just for ad money:
 * deposits put into an ad account and the daily spend against it,
 * each entry tagged with who it's for (a specific customer, or the
 * business's own ads) so it never mixes with a single order's P&L.
 *
 * Fully isolated inside the Order Accounts module (own table, same
 * WFA_OA_CAP gate, same /order-accounts/ page) — does not touch the
 * wfa_oa_orders table or any other module.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WFA_OA_AD_DB_VERSION', '1.1' );

function wfa_oa_ad_ledger_table() {
	global $wpdb;
	return $wpdb->prefix . 'wfa_oa_ad_ledger';
}

function wfa_oa_ad_maybe_upgrade_db() {
	if ( get_option( 'wfa_oa_ad_db_version' ) === WFA_OA_AD_DB_VERSION ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE " . wfa_oa_ad_ledger_table() . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			owner_label VARCHAR(190) NOT NULL DEFAULT '',
			mobile VARCHAR(40) NOT NULL DEFAULT '',
			ads_post_link VARCHAR(255) NOT NULL DEFAULT '',
			entry_type VARCHAR(10) NOT NULL DEFAULT 'deposit',
			amount DECIMAL(12,2) NOT NULL DEFAULT 0,
			entry_date DATE NOT NULL,
			note VARCHAR(255) NOT NULL DEFAULT '',
			created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY owner_label (owner_label),
			KEY entry_type (entry_type),
			KEY entry_date (entry_date)
		) {$charset_collate};"
	);

	update_option( 'wfa_oa_ad_db_version', WFA_OA_AD_DB_VERSION );
}
add_action( 'init', 'wfa_oa_ad_maybe_upgrade_db' );

/**
 * Per-owner summary: total deposited, total spent, and the remaining
 * balance (deposit - spend) — the figure that answers "কার জন্য কত
 * টাকা এড বাজেটে বাকি আছে".
 */
function wfa_oa_get_ad_ledger_summary() {
	global $wpdb;
	$table = wfa_oa_ad_ledger_table();

	return $wpdb->get_results(
		"SELECT owner_label,
			SUM(CASE WHEN entry_type = 'deposit' THEN amount ELSE 0 END) AS total_deposit,
			SUM(CASE WHEN entry_type = 'spend' THEN amount ELSE 0 END) AS total_spend
		FROM {$table}
		GROUP BY owner_label
		ORDER BY owner_label ASC"
	);
}

function wfa_oa_get_ad_ledger_entries( $limit = 50 ) {
	global $wpdb;
	$table = wfa_oa_ad_ledger_table();
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY entry_date DESC, id DESC LIMIT %d", $limit ) );
}

function wfa_oa_get_ad_ledger_entry( $entry_id ) {
	global $wpdb;
	$table = wfa_oa_ad_ledger_table();
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $entry_id ) );
}

/**
 * Known owner labels so far (existing customer names from the orders
 * table, plus "নিজের জন্য (Own Business)") — used only to populate a
 * <datalist> suggestion list; staff can still type any free-text name.
 */
function wfa_oa_ad_owner_suggestions() {
	global $wpdb;
	$orders_table = wfa_oa_orders_table();
	$ledger_table = wfa_oa_ad_ledger_table();

	$names = $wpdb->get_col( "SELECT DISTINCT customer_name FROM {$orders_table} WHERE customer_name != ''" );
	$owners = $wpdb->get_col( "SELECT DISTINCT owner_label FROM {$ledger_table} WHERE owner_label != ''" );

	$all = array_unique( array_merge( array( 'নিজের জন্য (Own Business)' ), $owners, $names ) );
	sort( $all );
	return $all;
}

/* ---------------------------------------------------------------------
 * Rendering
 * ------------------------------------------------------------------- */

function wfa_oa_render_ad_ledger_section( $open = false ) {
	$summary = wfa_oa_get_ad_ledger_summary();
	$entries = wfa_oa_get_ad_ledger_entries();

	echo '<details class="oa-drawer-section" style="margin-bottom:24px;" id="oa-ad-ledger-section"' . ( $open ? ' open' : '' ) . '>';
	echo '<summary class="oa-ad-summary">Ad বাজেট হিসাব — Deposit ও Daily Cost (ক্লিক করে খুলুন/বন্ধ করুন)</summary>';
	echo '<div style="margin-top:14px;">';
	echo '<p class="oa-hint">এড-এর জন্য জমা করা টাকা (Deposit) ও প্রতিদিনের এড খরচ (Spend) এখানে আলাদাভাবে ট্র্যাক হয় — কার জন্য (নিজের ব্যবসা বা নির্দিষ্ট কাস্টমার) এড চলছে তা অনুযায়ী ভাগ করা।</p>';

	if ( $summary ) {
		echo '<table class="oa-table" style="min-width:0; margin-bottom:16px;"><thead><tr><th>কার জন্য</th><th>মোট Deposit</th><th>মোট Spend</th><th>বাকি Balance / বকেয়া</th><th>অ্যাকশন</th></tr></thead><tbody>';
		foreach ( $summary as $row ) {
			$balance = round( (float) $row->total_deposit - (float) $row->total_spend, 2 );
			$owner   = $row->owner_label ? $row->owner_label : '';
			echo '<tr>';
			echo '<td>' . esc_html( $owner ? $owner : '(উল্লেখ নেই)' ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $row->total_deposit ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $row->total_spend ) . '</td>';
			if ( $balance < 0 ) {
				echo '<td class="oa-profit-neg">' . wfa_oa_format_money( abs( $balance ) ) . ' বকেয়া (Due)</td>';
				echo '<td><button type="button" class="btn btn-ghost oa-settle-due" data-owner="' . esc_attr( $owner ) . '" data-due="' . esc_attr( abs( $balance ) ) . '">বকেয়া সমাধান করুন</button></td>';
			} else {
				echo '<td class="oa-profit-pos">' . wfa_oa_format_money( $balance ) . '</td>';
				echo '<td>—</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
	} else {
		echo '<p class="oa-hint">এখনো কোনো Ad Deposit/Spend এন্ট্রি যোগ হয়নি।</p>';
	}

	echo '<button type="button" class="btn btn-primary" id="oa-new-ad-entry" style="margin-bottom:16px;">+ নতুন Deposit/Spend এন্ট্রি</button>';

	if ( $entries ) {
		echo '<div class="oa-table-wrap"><table class="oa-table" style="min-width:0;"><thead><tr><th>তারিখ</th><th>কার জন্য</th><th>ধরন</th><th>পরিমাণ</th><th>নোট</th><th>অ্যাকশন</th></tr></thead><tbody>';
		foreach ( $entries as $e ) {
			$type_label = ( 'deposit' === $e->entry_type ) ? 'Deposit' : 'Spend';
			$type_class = ( 'deposit' === $e->entry_type ) ? 'oa-profit-pos' : 'oa-profit-neg';
			echo '<tr>';
			echo '<td>' . esc_html( $e->entry_date ) . '</td>';
			echo '<td>' . esc_html( $e->owner_label ? $e->owner_label : '—' ) . '</td>';
			echo '<td class="' . esc_attr( $type_class ) . '">' . esc_html( $type_label ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $e->amount ) . '</td>';
			echo '<td>' . esc_html( $e->note ) . '</td>';
			echo '<td>';
			echo '<button type="button" class="btn btn-ghost oa-view-ad-entry" data-entry-id="' . esc_attr( $e->id ) . '">View</button> ';
			if ( current_user_can( 'manage_options' ) ) {
				echo '<button type="button" class="btn wfa-danger oa-delete-ad-entry" data-entry-id="' . esc_attr( $e->id ) . '">ডিলিট</button>';
			}
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	echo '</div></details>'; // #oa-ad-ledger-section
}

function wfa_oa_render_ad_entry_form( $prefill = null ) {
	$owners = wfa_oa_ad_owner_suggestions();
	$owner  = $prefill ? $prefill->owner_label : '';
	$mobile = $prefill ? $prefill->mobile : '';
	$link   = $prefill ? $prefill->ads_post_link : '';

	echo '<div class="oa-drawer-inner">';
	echo '<div class="oa-drawer-head"><h2>নতুন Ad Deposit/Spend এন্ট্রি</h2></div>';
	echo '<div class="oa-drawer-section">';
	echo '<form class="oa-inline-form" id="oa-ad-entry-form">';
	echo '<div class="oa-grid2">';
	echo '<div><label>কার জন্য (Customer নাম বা &ldquo;নিজের জন্য&rdquo;)</label><input type="text" name="owner_label" list="oa-owner-suggestions" value="' . esc_attr( $owner ) . '" required></div>';
	echo '<div><label>মোবাইল নং (ঐচ্ছিক)</label><input type="text" name="mobile" value="' . esc_attr( $mobile ) . '"></div>';
	echo '</div>';
	echo '<datalist id="oa-owner-suggestions">';
	foreach ( $owners as $o ) {
		echo '<option value="' . esc_attr( $o ) . '">';
	}
	echo '</datalist>';
	echo '<div><label>Ads Post Link (ঐচ্ছিক)</label><input type="url" name="ads_post_link" value="' . esc_attr( $link ) . '" placeholder="https://facebook.com/..."></div>';
	echo '<div class="oa-grid2">';
	echo '<div><label>ধরন</label><select name="entry_type"><option value="deposit">Deposit (জমা)</option><option value="spend">Spend (খরচ)</option></select></div>';
	echo '<div><label>পরিমাণ</label><input type="number" step="0.01" min="0" name="amount" required></div>';
	echo '<div><label>তারিখ</label><input type="date" name="entry_date" value="' . esc_attr( current_time( 'Y-m-d' ) ) . '" required></div>';
	echo '</div>';
	echo '<div><label>নোট (ঐচ্ছিক)</label><input type="text" name="note" placeholder="যেমন: Facebook Ads, ২৫ নভেম্বর ক্যাম্পেইন"></div>';
	echo '<button type="submit" class="btn btn-primary">এন্ট্রি যোগ করুন</button>';
	echo '</form>';
	echo '</div></div>';
}

function wfa_oa_render_ad_entry_view( $entry_id ) {
	$e = wfa_oa_get_ad_ledger_entry( $entry_id );
	if ( ! $e ) {
		echo '<p>এন্ট্রি পাওয়া যায়নি।</p>';
		return;
	}
	$type_label = ( 'deposit' === $e->entry_type ) ? 'Deposit (জমা)' : 'Spend (খরচ)';

	echo '<div class="oa-drawer-inner">';
	echo '<div class="oa-drawer-head"><h2>Ad Entry বিস্তারিত</h2></div>';
	echo '<div class="oa-drawer-section">';
	echo '<table class="oa-admission-table" style="width:100%; font-size:.86rem; border-collapse:collapse;">';
	echo '<tr><th style="text-align:left; padding:6px 0; width:160px;">কার জন্য</th><td style="padding:6px 0;">' . esc_html( $e->owner_label ? $e->owner_label : '—' ) . '</td></tr>';
	echo '<tr><th style="text-align:left; padding:6px 0;">মোবাইল নং</th><td style="padding:6px 0;">' . esc_html( $e->mobile ? $e->mobile : '—' ) . '</td></tr>';
	echo '<tr><th style="text-align:left; padding:6px 0;">Ads Post Link</th><td style="padding:6px 0;">' . ( $e->ads_post_link ? '<a href="' . esc_url( $e->ads_post_link ) . '" target="_blank" rel="noopener">' . esc_html( $e->ads_post_link ) . '</a>' : '—' ) . '</td></tr>';
	echo '<tr><th style="text-align:left; padding:6px 0;">ধরন</th><td style="padding:6px 0;">' . esc_html( $type_label ) . '</td></tr>';
	echo '<tr><th style="text-align:left; padding:6px 0;">পরিমাণ</th><td style="padding:6px 0;">' . wfa_oa_format_money( $e->amount ) . '</td></tr>';
	echo '<tr><th style="text-align:left; padding:6px 0;">তারিখ</th><td style="padding:6px 0;">' . esc_html( $e->entry_date ) . '</td></tr>';
	echo '<tr><th style="text-align:left; padding:6px 0;">নোট</th><td style="padding:6px 0;">' . esc_html( $e->note ? $e->note : '—' ) . '</td></tr>';
	echo '</table>';
	echo '</div></div>';
}

/* ---------------------------------------------------------------------
 * AJAX handlers — same guard/nonce as the rest of Order Accounts.
 * ------------------------------------------------------------------- */

function wfa_oa_ajax_get_ad_entry_form() {
	wfa_oa_ajax_guard();
	ob_start();
	wfa_oa_render_ad_entry_form();
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_get_ad_entry_form', 'wfa_oa_ajax_get_ad_entry_form' );

function wfa_oa_ajax_get_ad_entry_view() {
	wfa_oa_ajax_guard();
	$entry_id = isset( $_POST['entry_id'] ) ? absint( $_POST['entry_id'] ) : 0;
	ob_start();
	wfa_oa_render_ad_entry_view( $entry_id );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_get_ad_entry_view', 'wfa_oa_ajax_get_ad_entry_view' );

function wfa_oa_ajax_add_ad_entry() {
	wfa_oa_ajax_guard();
	global $wpdb;

	$owner_label   = isset( $_POST['owner_label'] ) ? sanitize_text_field( wp_unslash( $_POST['owner_label'] ) ) : '';
	$mobile        = isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '';
	$ads_post_link = isset( $_POST['ads_post_link'] ) ? esc_url_raw( wp_unslash( $_POST['ads_post_link'] ) ) : '';
	$entry_type    = isset( $_POST['entry_type'] ) && 'spend' === $_POST['entry_type'] ? 'spend' : 'deposit';
	$amount        = isset( $_POST['amount'] ) ? round( (float) $_POST['amount'], 2 ) : 0;
	$entry_date    = ! empty( $_POST['entry_date'] ) ? sanitize_text_field( wp_unslash( $_POST['entry_date'] ) ) : current_time( 'Y-m-d' );
	$note          = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';

	if ( '' === $owner_label || $amount <= 0 ) {
		wp_send_json_error( array( 'message' => 'কার জন্য এবং পরিমাণ আবশ্যক।' ) );
	}

	$wpdb->insert(
		wfa_oa_ad_ledger_table(),
		array(
			'owner_label'   => $owner_label,
			'mobile'        => $mobile,
			'ads_post_link' => $ads_post_link,
			'entry_type'    => $entry_type,
			'amount'        => $amount,
			'entry_date'    => $entry_date,
			'note'          => $note,
			'created_by'    => get_current_user_id(),
			'created_at'    => current_time( 'mysql' ),
		),
		array( '%s', '%s', '%s', '%s', '%f', '%s', '%s', '%d', '%s' )
	);

	ob_start();
	wfa_oa_render_ad_ledger_section( true );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_add_ad_entry', 'wfa_oa_ajax_add_ad_entry' );

function wfa_oa_ajax_delete_ad_entry() {
	wfa_oa_ajax_guard();
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'শুধু Administrator এন্ট্রি ডিলিট করতে পারেন।' ), 403 );
	}
	global $wpdb;

	$entry_id = isset( $_POST['entry_id'] ) ? absint( $_POST['entry_id'] ) : 0;
	if ( ! $entry_id || ! wfa_oa_get_ad_ledger_entry( $entry_id ) ) {
		wp_send_json_error( array( 'message' => 'এন্ট্রি খুঁজে পাওয়া যায়নি।' ) );
	}

	$wpdb->delete( wfa_oa_ad_ledger_table(), array( 'id' => $entry_id ), array( '%d' ) );

	ob_start();
	wfa_oa_render_ad_ledger_section( true );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_delete_ad_entry', 'wfa_oa_ajax_delete_ad_entry' );
