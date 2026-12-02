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

define( 'WFA_OA_AD_DB_VERSION', '1.2' );

/**
 * All ad-ledger money is entered in Taka. For reference, a $ (USD)
 * equivalent is shown next to খরচ figures too, converted at a simple
 * exchange rate staff can edit — stored as one option, not per entry.
 */
function wfa_oa_get_usd_rate() {
	return (float) get_option( 'wfa_oa_usd_rate', 122 );
}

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
			currency VARCHAR(5) NOT NULL DEFAULT 'BDT',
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
/**
 * One row per client/owner with everything about their ad money in a
 * single line: name, their most recently-entered mobile/ads link, and
 * the running deposit/spend/due totals — so nothing needs a second
 * table to make sense of.
 */
function wfa_oa_get_ad_ledger_summary( $search = '' ) {
	global $wpdb;
	$table = wfa_oa_ad_ledger_table();

	$having = '';
	$params = array();
	if ( '' !== $search ) {
		$like   = '%' . $wpdb->esc_like( $search ) . '%';
		$having = ' HAVING t1.owner_label LIKE %s OR mobile LIKE %s';
		$params = array( $like, $like );
	}

	$sql = "SELECT t1.owner_label,
			SUM(CASE WHEN t1.entry_type = 'deposit' THEN t1.amount ELSE 0 END) AS total_deposit,
			SUM(CASE WHEN t1.entry_type = 'spend' THEN t1.amount ELSE 0 END) AS total_spend,
			(SELECT t2.mobile FROM {$table} t2 WHERE t2.owner_label = t1.owner_label AND t2.mobile != '' ORDER BY t2.id DESC LIMIT 1) AS mobile,
			(SELECT t3.ads_post_link FROM {$table} t3 WHERE t3.owner_label = t1.owner_label AND t3.ads_post_link != '' ORDER BY t3.id DESC LIMIT 1) AS ads_post_link
		FROM {$table} t1
		GROUP BY t1.owner_label
		{$having}
		ORDER BY t1.owner_label ASC";

	return $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
}

function wfa_oa_get_ad_owner_summary_row( $owner_label ) {
	global $wpdb;
	$table = wfa_oa_ad_ledger_table();

	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT t1.owner_label,
				SUM(CASE WHEN t1.entry_type = 'deposit' THEN t1.amount ELSE 0 END) AS total_deposit,
				SUM(CASE WHEN t1.entry_type = 'spend' THEN t1.amount ELSE 0 END) AS total_spend,
				(SELECT t2.mobile FROM {$table} t2 WHERE t2.owner_label = t1.owner_label AND t2.mobile != '' ORDER BY t2.id DESC LIMIT 1) AS mobile,
				(SELECT t3.ads_post_link FROM {$table} t3 WHERE t3.owner_label = t1.owner_label AND t3.ads_post_link != '' ORDER BY t3.id DESC LIMIT 1) AS ads_post_link
			FROM {$table} t1
			WHERE t1.owner_label = %s
			GROUP BY t1.owner_label",
			$owner_label
		)
	);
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

function wfa_oa_render_ad_ledger_section( $open = false, $search = '' ) {
	$summary = wfa_oa_get_ad_ledger_summary( $search );
	$rate    = wfa_oa_get_usd_rate();

	echo '<details class="oa-drawer-section" style="margin-bottom:24px;" id="oa-ad-ledger-section"' . ( $open ? ' open' : '' ) . '>';
	echo '<summary class="oa-ad-summary">Ad বাজেট হিসাব — Deposit ও Daily Cost (ক্লিক করে খুলুন/বন্ধ করুন)</summary>';
	echo '<div style="margin-top:14px;">';
	echo '<p class="oa-hint">প্রতিটা ক্লায়েন্টের (বা নিজের ব্যবসার) নাম, মোবাইল, Ads লিংক, মোট Deposit, মোট খরচ ও বাকি — সব একটা লাইনেই।</p>';

	$total_ad_deposit = 0.0;
	$total_ad_spend   = 0.0;
	foreach ( $summary as $row ) {
		$total_ad_deposit += (float) $row->total_deposit;
		$total_ad_spend   += (float) $row->total_spend;
	}
	$total_ad_profit     = $total_ad_deposit - $total_ad_spend;
	$total_ad_spend_usd  = $rate > 0 ? $total_ad_spend / $rate : 0;

	echo '<div style="display:flex; align-items:center; gap:8px; margin-bottom:14px; font-size:.82rem; color:var(--ink-faint);">';
	echo '<span>এক্সচেঞ্জ রেট: ১ $ =</span>';
	echo '<input type="number" step="0.01" min="1" id="oa-usd-rate" value="' . esc_attr( $rate ) . '" style="width:90px; padding:6px 8px; border-radius:8px; border:1px solid var(--border); background:var(--bg-2); color:var(--ink);">';
	echo '<span>৳ (পরিবর্তন করলে নিচের সব $ হিসাব আপডেট হবে)</span>';
	echo '</div>';

	echo '<div class="oa-cards" style="margin-bottom:16px;">';
	echo '<div class="oa-card"><span>মোট Ad ডিপোজিট</span><b>' . wfa_oa_format_money( $total_ad_deposit ) . '</b></div>';
	echo '<div class="oa-card oa-card-expense"><span>মোট Ad খরচ</span><b>' . wfa_oa_format_money( $total_ad_spend ) . '</b><span class="oa-hint">≈ $' . number_format_i18n( $total_ad_spend_usd, 2 ) . '</span></div>';
	echo '<div class="oa-card oa-card-profit"><span>মোট Ad প্রফিট (ডিপোজিট − খরচ)</span><b style="color:' . ( $total_ad_profit < 0 ? '#ff5c5c' : '#2ecf85' ) . ';">' . wfa_oa_format_money( $total_ad_profit ) . '</b></div>';
	echo '</div>';

	echo '<div class="oa-filters" style="margin-bottom:14px;"><input type="text" id="oa-ad-search" placeholder="নাম বা মোবাইল দিয়ে খুঁজুন" value="' . esc_attr( $search ) . '"></div>';

	echo '<button type="button" class="btn btn-primary" id="oa-new-ad-entry" style="margin-bottom:16px;">+ নতুন Deposit/Spend এন্ট্রি</button>';

	if ( $summary ) {
		echo '<div class="oa-table-wrap"><table class="oa-table" style="min-width:0;"><thead><tr><th>নাম</th><th>মোবাইল</th><th>Ads URL</th><th>Deposit</th><th>খরচ</th><th>অবশিষ্ট / বকেয়া</th><th>অ্যাকশন</th></tr></thead><tbody>';
		foreach ( $summary as $row ) {
			$balance = round( (float) $row->total_deposit - (float) $row->total_spend, 2 );
			$owner   = $row->owner_label ? $row->owner_label : '';
			echo '<tr>';
			echo '<td>' . esc_html( $owner ? $owner : '(উল্লেখ নেই)' ) . '</td>';
			echo '<td>' . esc_html( $row->mobile ? $row->mobile : '—' ) . '</td>';
			echo '<td>' . ( $row->ads_post_link ? '<a href="' . esc_url( $row->ads_post_link ) . '" target="_blank" rel="noopener">লিংক</a>' : '—' ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $row->total_deposit ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $row->total_spend );
			echo '<br><span class="oa-hint">≈ $' . number_format_i18n( $rate > 0 ? $row->total_spend / $rate : 0, 2 ) . '</span>';
			echo '</td>';
			if ( $balance < 0 ) {
				echo '<td class="oa-profit-neg">বকেয়া ' . wfa_oa_format_money( abs( $balance ) ) . '</td>';
			} else {
				echo '<td class="oa-profit-pos">অবশিষ্ট ' . wfa_oa_format_money( $balance ) . '</td>';
			}
			echo '<td style="white-space:normal;">';
			if ( $balance < 0 ) {
				echo '<button type="button" class="btn btn-ghost oa-settle-due" data-owner="' . esc_attr( $owner ) . '" data-due="' . esc_attr( abs( $balance ) ) . '">পরিশোধ</button> ';
			}
			echo '<button type="button" class="btn btn-ghost oa-view-owner-history" data-owner="' . esc_attr( $owner ) . '">View</button>';
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	} else {
		echo '<p class="oa-hint">এখনো কোনো Ad Deposit/Spend এন্ট্রি যোগ হয়নি।</p>';
	}

	echo '</div></details>'; // #oa-ad-ledger-section
}

/**
 * Full management view for one owner/client — reached via the "View"
 * button in the consolidated summary row. Shows the running totals,
 * an add-entry form pre-filled with this owner's name/mobile/ads link
 * (so a new Deposit or Spend can be logged for them without retyping
 * anything), and the day-by-day entry history below.
 */
function wfa_oa_render_ad_owner_history( $owner_label ) {
	global $wpdb;
	$table   = wfa_oa_ad_ledger_table();
	$row     = wfa_oa_get_ad_owner_summary_row( $owner_label );
	$entries = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE owner_label = %s ORDER BY entry_date DESC, id DESC", $owner_label ) );

	echo '<div class="oa-drawer-inner">';
	echo '<div class="oa-drawer-head"><h2>' . esc_html( $owner_label ) . '</h2></div>';

	if ( $row ) {
		$balance = round( (float) $row->total_deposit - (float) $row->total_spend, 2 );
		$rate    = wfa_oa_get_usd_rate();
		echo '<div class="oa-profit-box" style="grid-template-columns:repeat(3,1fr);">';
		echo '<div><span>মোট Deposit</span><b>' . wfa_oa_format_money( $row->total_deposit ) . '</b></div>';
		echo '<div><span>মোট খরচ</span><b>' . wfa_oa_format_money( $row->total_spend ) . '</b>';
		echo '<span class="oa-hint">≈ $' . number_format_i18n( $rate > 0 ? $row->total_spend / $rate : 0, 2 ) . '</span>';
		echo '</div>';
		if ( $balance < 0 ) {
			echo '<div><span>বকেয়া</span><b style="color:#ff5c5c;">' . wfa_oa_format_money( abs( $balance ) ) . '</b></div>';
		} else {
			echo '<div><span>অবশিষ্ট</span><b style="color:#2ecf85;">' . wfa_oa_format_money( $balance ) . '</b></div>';
		}
		echo '</div>';
	}

	echo '<div class="oa-drawer-section"><h3>নতুন এন্ট্রি (Deposit/Spend) — এই ক্লায়েন্টের জন্য</h3>';
	$prefill              = $row ? $row : (object) array( 'mobile' => '', 'ads_post_link' => '' );
	$prefill->owner_label = $owner_label;
	wfa_oa_render_ad_entry_fields( $prefill, true );
	echo '</div>';

	echo '<div class="oa-drawer-section"><h3>পুরনো এন্ট্রি — তারিখভিত্তিক</h3>';

	if ( ! $entries ) {
		echo '<p class="oa-hint">কোনো এন্ট্রি পাওয়া যায়নি।</p>';
	} else {
		echo '<table class="oa-admission-table" style="width:100%; font-size:.86rem; border-collapse:collapse;"><thead><tr><th style="text-align:left;">তারিখ</th><th style="text-align:left;">ধরন</th><th style="text-align:left;">পরিমাণ</th><th style="text-align:left;">নোট</th><th></th></tr></thead><tbody>';
		foreach ( $entries as $e ) {
			$type_label = ( 'deposit' === $e->entry_type ) ? 'Deposit' : 'Spend';
			$type_class = ( 'deposit' === $e->entry_type ) ? 'oa-profit-pos' : 'oa-profit-neg';
			echo '<tr>';
			echo '<td style="padding:6px 0; border-bottom:1px solid var(--border);">' . esc_html( $e->entry_date ) . '</td>';
			echo '<td class="' . esc_attr( $type_class ) . '" style="padding:6px 0; border-bottom:1px solid var(--border);">' . esc_html( $type_label ) . '</td>';
			echo '<td style="padding:6px 0; border-bottom:1px solid var(--border);">' . wfa_oa_format_money( $e->amount );
			if ( 'spend' === $e->entry_type ) {
				$rate = wfa_oa_get_usd_rate();
				echo '<br><span class="oa-hint">≈ $' . number_format_i18n( $rate > 0 ? $e->amount / $rate : 0, 2 ) . '</span>';
			}
			echo '</td>';
			echo '<td style="padding:6px 0; border-bottom:1px solid var(--border);">' . esc_html( $e->note ? $e->note : '—' ) . '</td>';
			echo '<td style="padding:6px 0; border-bottom:1px solid var(--border); white-space:nowrap;">';
			echo '<button type="button" class="btn btn-ghost oa-edit-ad-entry" data-entry-id="' . esc_attr( $e->id ) . '">এডিট</button> ';
			if ( current_user_can( 'manage_options' ) ) {
				echo '<button type="button" class="btn wfa-danger oa-delete-ad-entry" data-entry-id="' . esc_attr( $e->id ) . '">ডিলিট</button>';
			}
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	echo '</div></div>';
}

/**
 * The Deposit/Spend field set, shared by the standalone "+ নতুন
 * Deposit/Spend এন্ট্রি" form and the embedded form inside a specific
 * owner's View drawer (there, pre-filled and read-only on the name so
 * every entry logged from that drawer lands on the right client).
 */
function wfa_oa_render_ad_entry_fields( $prefill = null, $lock_owner = false, $entry_id = 0 ) {
	$owners     = wfa_oa_ad_owner_suggestions();
	$owner      = $prefill ? $prefill->owner_label : '';
	$mobile     = $prefill ? $prefill->mobile : '';
	$link       = $prefill ? $prefill->ads_post_link : '';
	$entry_type = ( $prefill && ! empty( $prefill->entry_type ) ) ? $prefill->entry_type : 'deposit';
	$amount     = ( $prefill && isset( $prefill->amount ) && '' !== $prefill->amount ) ? $prefill->amount : '';
	$entry_date = ( $prefill && ! empty( $prefill->entry_date ) ) ? $prefill->entry_date : current_time( 'Y-m-d' );
	$note       = ( $prefill && isset( $prefill->note ) ) ? $prefill->note : '';
	$form_id    = $entry_id ? 'oa-ad-entry-edit-form' : 'oa-ad-entry-form';

	echo '<form class="oa-inline-form" id="' . esc_attr( $form_id ) . '">';
	if ( $entry_id ) {
		echo '<input type="hidden" name="entry_id" value="' . esc_attr( $entry_id ) . '">';
	}
	echo '<div class="oa-grid2">';
	if ( $lock_owner ) {
		echo '<div><label>কার জন্য</label><input type="text" value="' . esc_attr( $owner ) . '" disabled>';
		echo '<input type="hidden" name="owner_label" value="' . esc_attr( $owner ) . '"></div>';
	} else {
		echo '<div><label>কার জন্য (Customer নাম বা &ldquo;নিজের জন্য&rdquo;)</label><input type="text" name="owner_label" list="oa-owner-suggestions" value="' . esc_attr( $owner ) . '" required></div>';
	}
	echo '<div><label>মোবাইল নং (ঐচ্ছিক)</label><input type="text" name="mobile" value="' . esc_attr( $mobile ) . '"></div>';
	echo '</div>';
	if ( ! $lock_owner ) {
		echo '<datalist id="oa-owner-suggestions">';
		foreach ( $owners as $o ) {
			echo '<option value="' . esc_attr( $o ) . '">';
		}
		echo '</datalist>';
	}
	echo '<div><label>Ads Post Link (ঐচ্ছিক)</label><input type="url" name="ads_post_link" value="' . esc_attr( $link ) . '" placeholder="https://facebook.com/..."></div>';
	echo '<div class="oa-grid2">';
	echo '<div><label>ধরন</label><select name="entry_type">';
	echo '<option value="deposit"' . selected( $entry_type, 'deposit', false ) . '>Deposit (জমা)</option>';
	echo '<option value="spend"' . selected( $entry_type, 'spend', false ) . '>Spend (খরচ)</option>';
	echo '</select></div>';
	echo '<div><label>পরিমাণ</label><input type="number" step="0.01" min="0" name="amount" value="' . esc_attr( $amount ) . '" required></div>';
	echo '<div><label>তারিখ</label><input type="date" name="entry_date" value="' . esc_attr( $entry_date ) . '" required></div>';
	echo '</div>';
	echo '<div><label>নোট (ঐচ্ছিক)</label><input type="text" name="note" value="' . esc_attr( $note ) . '" placeholder="যেমন: Facebook Ads, ২৫ নভেম্বর ক্যাম্পেইন"></div>';
	echo '<button type="submit" class="btn btn-primary">' . ( $entry_id ? 'আপডেট করুন' : 'এন্ট্রি যোগ করুন' ) . '</button>';
	echo '</form>';
}

function wfa_oa_render_ad_entry_form( $prefill = null ) {
	echo '<div class="oa-drawer-inner">';
	echo '<div class="oa-drawer-head"><h2>নতুন Ad Deposit/Spend এন্ট্রি</h2></div>';
	echo '<div class="oa-drawer-section">';
	wfa_oa_render_ad_entry_fields( $prefill );
	echo '</div></div>';
}

function wfa_oa_render_ad_entry_edit_form( $entry ) {
	echo '<div class="oa-drawer-inner">';
	echo '<div class="oa-drawer-head"><h2>এন্ট্রি এডিট করুন</h2></div>';
	echo '<div class="oa-drawer-section">';
	wfa_oa_render_ad_entry_fields( $entry, false, $entry->id );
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

function wfa_oa_ajax_get_owner_history() {
	wfa_oa_ajax_guard();
	$owner_label = isset( $_POST['owner_label'] ) ? sanitize_text_field( wp_unslash( $_POST['owner_label'] ) ) : '';
	ob_start();
	wfa_oa_render_ad_owner_history( $owner_label );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_get_owner_history', 'wfa_oa_ajax_get_owner_history' );

function wfa_oa_ajax_search_ad_ledger() {
	wfa_oa_ajax_guard();
	$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
	ob_start();
	wfa_oa_render_ad_ledger_section( true, $search );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_search_ad_ledger', 'wfa_oa_ajax_search_ad_ledger' );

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

function wfa_oa_ajax_get_ad_entry_edit_form() {
	wfa_oa_ajax_guard();
	$entry_id = isset( $_POST['entry_id'] ) ? absint( $_POST['entry_id'] ) : 0;
	$entry    = $entry_id ? wfa_oa_get_ad_ledger_entry( $entry_id ) : null;
	if ( ! $entry ) {
		wp_send_json_error( array( 'message' => 'এন্ট্রি খুঁজে পাওয়া যায়নি।' ) );
	}
	ob_start();
	wfa_oa_render_ad_entry_edit_form( $entry );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_get_ad_entry_edit_form', 'wfa_oa_ajax_get_ad_entry_edit_form' );

function wfa_oa_ajax_update_ad_entry() {
	wfa_oa_ajax_guard();
	global $wpdb;

	$entry_id = isset( $_POST['entry_id'] ) ? absint( $_POST['entry_id'] ) : 0;
	if ( ! $entry_id || ! wfa_oa_get_ad_ledger_entry( $entry_id ) ) {
		wp_send_json_error( array( 'message' => 'এন্ট্রি খুঁজে পাওয়া যায়নি।' ) );
	}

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

	$wpdb->update(
		wfa_oa_ad_ledger_table(),
		array(
			'owner_label'   => $owner_label,
			'mobile'        => $mobile,
			'ads_post_link' => $ads_post_link,
			'entry_type'    => $entry_type,
			'amount'        => $amount,
			'entry_date'    => $entry_date,
			'note'          => $note,
		),
		array( 'id' => $entry_id ),
		array( '%s', '%s', '%s', '%s', '%f', '%s', '%s' ),
		array( '%d' )
	);

	ob_start();
	wfa_oa_render_ad_ledger_section( true );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_update_ad_entry', 'wfa_oa_ajax_update_ad_entry' );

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

function wfa_oa_ajax_update_usd_rate() {
	wfa_oa_ajax_guard();
	$rate = isset( $_POST['usd_rate'] ) ? round( (float) $_POST['usd_rate'], 2 ) : 0;
	if ( $rate <= 0 ) {
		wp_send_json_error( array( 'message' => 'সঠিক এক্সচেঞ্জ রেট দিন।' ) );
	}
	update_option( 'wfa_oa_usd_rate', $rate );

	ob_start();
	wfa_oa_render_ad_ledger_section( true );
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_wfa_oa_update_usd_rate', 'wfa_oa_ajax_update_usd_rate' );
