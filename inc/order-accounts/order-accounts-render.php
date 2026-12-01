<?php
/**
 * Order Accounts — HTML rendering. Every function here returns/echoes
 * a fragment that both the initial page load AND the AJAX refresh
 * calls use, so the dashboard never drifts from the drawer's idea of
 * the same data.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wfa_oa_format_money( $amount ) {
	return '৳' . number_format_i18n( (float) $amount, 2 );
}

function wfa_oa_render_stats_cards( $args = array() ) {
	$s           = wfa_oa_get_stats( $args );
	$args        = wp_parse_args( $args, wfa_oa_filter_defaults() );
	$period_note = '';
	if ( '' !== $args['year'] && '' !== $args['month'] ) {
		$period_note = ' — ' . esc_html( $args['month'] . '/' . $args['year'] );
	} elseif ( '' !== $args['year'] ) {
		$period_note = ' — ' . esc_html( $args['year'] ) . ' সাল';
	}
	echo '<div class="oa-cards">';
	echo '<div class="oa-card"><span>মোট অর্ডার' . $period_note . '</span><b>' . intval( $s['total_orders'] ) . '</b></div>';
	echo '<div class="oa-card"><span>মোট আয়' . $period_note . '</span><b>' . wfa_oa_format_money( $s['total_income'] ) . '</b></div>';
	echo '<div class="oa-card oa-card-expense"><span>মোট ব্যয়' . $period_note . '</span><b>' . wfa_oa_format_money( $s['total_expense'] ) . '</b></div>';
	echo '<div class="oa-card oa-card-expense"><span>মোট Ad ডিপোজিট' . $period_note . '</span><b>' . wfa_oa_format_money( $s['total_ad'] ) . '</b></div>';
	echo '<div class="oa-card oa-card-profit"><span>মোট প্রফিট' . $period_note . '</span><b>' . wfa_oa_format_money( $s['total_profit'] ) . '</b></div>';
	echo '</div>';
}

/**
 * "ব্যয় কোন খাতে হচ্ছে" — per-category expense totals, so staff can
 * see at a glance where the money actually went, not just one lump
 * "মোট ব্যয়" figure.
 */
function wfa_oa_render_expense_breakdown( $args = array() ) {
	$rows = wfa_oa_get_expense_breakdown( $args );
	echo '<div class="oa-drawer-section" style="margin-bottom:18px;"><h3>ব্যয় কোন খাতে হচ্ছে</h3>';
	if ( ! $rows ) {
		echo '<p class="oa-hint">এখনো কোনো ব্যয় (খাতসহ) যোগ হয়নি।</p>';
	} else {
		echo '<table class="oa-admission-table" style="width:100%; font-size:.86rem; border-collapse:collapse;">';
		foreach ( $rows as $r ) {
			$label = $r->expense_category ? $r->expense_category : '(খাত উল্লেখ নেই)';
			echo '<tr><th style="text-align:left; padding:6px 0; border-bottom:1px solid var(--border); font-weight:600;">' . esc_html( $label ) . '</th><td style="text-align:right; padding:6px 0; border-bottom:1px solid var(--border);">' . wfa_oa_format_money( $r->total ) . '</td></tr>';
		}
		echo '</table>';
	}
	echo '</div>';
}

function wfa_oa_render_filters( $args = array() ) {
	$args = wp_parse_args( $args, wfa_oa_filter_defaults() );

	echo '<div class="oa-filters">';
	echo '<input type="text" id="oa-f-search" placeholder="নাম, মোবাইল, প্রোডাক্ট বা Order ID খুঁজুন" value="' . esc_attr( $args['search'] ) . '">';

	echo '<select id="oa-f-year"><option value="">সব বছর</option>';
	foreach ( wfa_oa_available_years() as $y ) {
		echo '<option value="' . esc_attr( $y ) . '"' . selected( $args['year'], (string) $y, false ) . '>' . esc_html( $y ) . '</option>';
	}
	echo '</select>';

	$months = array( '1' => 'জানুয়ারি', '2' => 'ফেব্রুয়ারি', '3' => 'মার্চ', '4' => 'এপ্রিল', '5' => 'মে', '6' => 'জুন', '7' => 'জুলাই', '8' => 'আগস্ট', '9' => 'সেপ্টেম্বর', '10' => 'অক্টোবর', '11' => 'নভেম্বর', '12' => 'ডিসেম্বর' );
	echo '<select id="oa-f-month"><option value="">সব মাস</option>';
	foreach ( $months as $num => $label ) {
		echo '<option value="' . esc_attr( $num ) . '"' . selected( $args['month'], $num, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select>';

	echo '<select id="oa-f-category"><option value="">সব খাত (ব্যয়)</option>';
	foreach ( wfa_oa_expense_categories() as $c ) {
		echo '<option value="' . esc_attr( $c ) . '"' . selected( $args['category'], $c, false ) . '>' . esc_html( $c ) . '</option>';
	}
	echo '</select>';

	echo '<button type="button" class="btn btn-ghost" id="oa-f-clear">Clear</button>';
	echo '</div>';
}

function wfa_oa_render_orders_table( $orders ) {
	echo '<div class="oa-table-wrap"><table class="oa-table">';
	echo '<thead><tr><th>#</th><th>Order ID</th><th>নাম</th><th>মোবাইল</th><th>প্রোডাক্ট</th><th>পেমেন্ট</th><th>শুরু</th><th>ডেলিভারি</th><th>আয়</th><th>ব্যয়</th><th>প্রফিট</th><th>অ্যাকশন</th></tr></thead><tbody>';

	if ( ! $orders ) {
		echo '<tr><td colspan="12">কোনো অর্ডার পাওয়া যায়নি।</td></tr>';
	} else {
		$i = 1;
		foreach ( $orders as $o ) {
			$profit_class = ( (float) $o->total_profit >= 0 ) ? 'oa-profit-pos' : 'oa-profit-neg';
			echo '<tr data-order-id="' . esc_attr( $o->id ) . '">';
			echo '<td>' . intval( $i++ ) . '</td>';
			echo '<td>' . esc_html( $o->order_code ) . '</td>';
			echo '<td>' . esc_html( $o->customer_name ) . '</td>';
			echo '<td>' . esc_html( $o->mobile ) . '</td>';
			echo '<td>' . esc_html( $o->product ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $o->payment_amount ) . '</td>';
			echo '<td>' . esc_html( $o->work_start_date ? $o->work_start_date : '—' ) . '</td>';
			echo '<td>' . esc_html( $o->delivery_date ? $o->delivery_date : '—' ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $o->total_income ) . '</td>';
			echo '<td>' . wfa_oa_format_money( $o->total_expense ) . '</td>';
			echo '<td class="' . esc_attr( $profit_class ) . '">' . wfa_oa_format_money( $o->total_profit ) . '</td>';
			echo '<td><button type="button" class="btn btn-ghost oa-open-order" data-order-id="' . esc_attr( $o->id ) . '">View</button></td>';
			echo '</tr>';
		}
	}

	echo '</tbody></table></div>';
}

/**
 * Income/Expense/Profit live-math box shown inside both forms —
 * static server-rendered figures that oa.js recalculates instantly as
 * the staff member types, without waiting for a round trip.
 */
function wfa_oa_render_profit_box( $total_income, $other_expense, $ad_deposit, $total_expense, $total_profit ) {
	echo '<div class="oa-profit-box">';
	echo '<div><span>মোট ব্যয় (auto)</span><b class="oa-live-expense">' . wfa_oa_format_money( $total_expense ) . '</b></div>';
	echo '<div><span>মোট প্রফিট (auto)</span><b class="oa-live-profit">' . wfa_oa_format_money( $total_profit ) . '</b></div>';
	echo '</div>';
}

function wfa_oa_render_order_fields( $o ) {
	$customer_name   = $o ? $o->customer_name : '';
	$mobile          = $o ? $o->mobile : '';
	$product         = $o ? $o->product : '';
	$payment_amount  = $o ? $o->payment_amount : 0;
	$work_start_date = $o ? $o->work_start_date : '';
	$delivery_date   = $o ? $o->delivery_date : '';
	$total_income    = $o ? $o->total_income : 0;
	$other_expense   = $o ? $o->other_expense : 0;
	$ad_deposit      = $o ? $o->ad_deposit : 0;
	$total_expense   = $o ? $o->total_expense : 0;
	$total_profit    = $o ? $o->total_profit : 0;
	$notes           = $o ? $o->notes : '';
	$expense_cat     = $o ? $o->expense_category : '';
	$known_cats      = wfa_oa_expense_categories();
	$cat_is_custom   = ( '' !== $expense_cat && ! in_array( $expense_cat, $known_cats, true ) );

	echo '<div class="oa-grid2">';
	echo '<div><label>নাম</label><input type="text" name="customer_name" value="' . esc_attr( $customer_name ) . '" required></div>';
	echo '<div><label>মোবাইল নং</label><input type="text" name="mobile" value="' . esc_attr( $mobile ) . '" required></div>';
	echo '<div><label>অর্ডারকৃত প্রোডাক্ট/সার্ভিস</label><input type="text" name="product" value="' . esc_attr( $product ) . '"></div>';
	echo '<div><label>পেমেন্ট</label><input type="number" step="0.01" min="0" name="payment_amount" value="' . esc_attr( $payment_amount ) . '"></div>';
	echo '<div><label>কাজ শুরুর তারিখ</label><input type="date" name="work_start_date" value="' . esc_attr( $work_start_date ) . '"></div>';
	echo '<div><label>ডেলিভারির তারিখ</label><input type="date" name="delivery_date" value="' . esc_attr( $delivery_date ) . '"></div>';
	echo '<div><label>মোট আয়</label><input type="number" step="0.01" min="0" name="total_income" class="oa-live-input" value="' . esc_attr( $total_income ) . '"></div>';
	echo '<div><label>অন্যান্য ব্যয়</label><input type="number" step="0.01" min="0" name="other_expense" class="oa-live-input" value="' . esc_attr( $other_expense ) . '"></div>';
	echo '<div><label>ব্যয়ের খাত (কিসের জন্য এই ব্যয়)</label><select name="expense_category" class="oa-category-select">';
	echo '<option value="">সিলেক্ট করুন</option>';
	foreach ( $known_cats as $c ) {
		echo '<option' . selected( $expense_cat, $c, false ) . '>' . esc_html( $c ) . '</option>';
	}
	echo '<option value="__custom__"' . selected( $cat_is_custom, true, false ) . '>+ Custom (নিজে লিখুন)</option>';
	echo '</select>';
	echo '<input type="text" name="expense_category_custom" class="oa-category-custom" placeholder="ব্যয়ের খাত লিখুন" value="' . ( $cat_is_custom ? esc_attr( $expense_cat ) : '' ) . '" style="margin-top:8px;' . ( $cat_is_custom ? '' : 'display:none;' ) . '"></div>';
	echo '<div><label>Ad-এর জন্য ডিপোজিট/খরচ</label><input type="number" step="0.01" min="0" name="ad_deposit" class="oa-live-input" value="' . esc_attr( $ad_deposit ) . '"></div>';
	echo '</div>';

	wfa_oa_render_profit_box( $total_income, $other_expense, $ad_deposit, $total_expense, $total_profit );

	echo '<div><label>নোট (ঐচ্ছিক)</label><textarea name="notes" rows="2">' . esc_textarea( $notes ) . '</textarea></div>';
}

function wfa_oa_render_order_drawer( $order_id ) {
	$o = wfa_oa_get_order( $order_id );
	if ( ! $o ) {
		echo '<p>অর্ডার পাওয়া যায়নি।</p>';
		return;
	}

	echo '<div class="oa-drawer-inner" data-order-id="' . esc_attr( $o->id ) . '">';
	echo '<div class="oa-drawer-head">';
	echo '<h2>' . esc_html( $o->customer_name ? $o->customer_name : $o->order_code ) . ' <span class="oa-drawer-code">' . esc_html( $o->order_code ) . '</span></h2>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<button type="button" class="btn wfa-danger oa-delete-order" data-order-id="' . esc_attr( $o->id ) . '" style="float:right;">অর্ডার ডিলিট করুন</button>';
	}
	echo '</div>';

	echo '<div class="oa-drawer-section"><h3>অর্ডার তথ্য</h3>';
	echo '<form class="oa-inline-form" id="oa-order-info-form">';
	wfa_oa_render_order_fields( $o );
	echo '<button type="submit" class="btn btn-primary">তথ্য Save করুন</button>';
	echo '</form></div>';

	echo '</div>'; // .oa-drawer-inner
}

function wfa_oa_render_new_order_form() {
	echo '<div class="oa-drawer-inner">';
	echo '<div class="oa-drawer-head"><h2>নতুন Order যোগ করুন</h2></div>';
	echo '<div class="oa-drawer-section">';
	echo '<form class="oa-inline-form" id="oa-new-order-form">';
	wfa_oa_render_order_fields( null );
	echo '<button type="submit" class="btn btn-primary">Order তৈরি করুন</button>';
	echo '</form></div>';
	echo '</div>';
}

function wfa_oa_render_dashboard() {
	echo '<h1 style="margin-bottom:18px;">Order Accounts</h1>';
	wfa_oa_render_ad_ledger_section();
	echo '<div id="oa-stats-region">';
	wfa_oa_render_stats_cards();
	echo '</div>';
	wfa_oa_render_filters();
	echo '<div style="margin-bottom:14px;"><button type="button" class="btn btn-primary" id="oa-new-order">+ নতুন Order</button></div>';
	echo '<div id="oa-breakdown-region">';
	wfa_oa_render_expense_breakdown();
	echo '</div>';
	echo '<div id="oa-table-region">';
	wfa_oa_render_orders_table( wfa_oa_query_orders() );
	echo '</div>';
}
