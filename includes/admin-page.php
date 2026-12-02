<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items    = ISM_URL_Redirector::read_items();
$home     = home_url();
$host     = wp_parse_url( $home, PHP_URL_HOST );
$can_edit = current_user_can( 'manage_options' );
$readonly_ids = ISM_URL_Redirector::readonly_users();
$notice   = isset( $_GET['ism_urlr_notice'] ) ? sanitize_key( $_GET['ism_urlr_notice'] ) : '';
$warn     = ! empty( $_GET['ism_urlr_warn'] );
$count    = isset( $_GET['ism_urlr_count'] ) ? (int) $_GET['ism_urlr_count'] : 0;

$notices = [
	'saved'   => [ 'success', 'Saved.' ],
	'deleted' => [ 'success', 'Deleted.' ],
	'error'   => [ 'danger', 'Error: both fields are required, and the target URL must be a valid URL (or a site path like /wp-admin/).' ],
	'duplicate' => [ 'warning', 'An item with this URL to override already exists. Duplicate not saved.' ],
	'bulk'    => [ 'success', sprintf( 'Bulk action applied to %d item(s).', $count ) ],
	'restored' => [ 'success', 'Items restored.' ],
];
?>
<style>
/* dark admin palette - always dark */
.ism-urlr{background:#161616;color:#F5F5F6;padding:20px 24px;border-radius:10px;width:fit-content;min-width:100%;box-sizing:border-box}
.ism-urlr h1{color:#F5F5F6}
.ism-urlr .text-muted,.ism-urlr .form-text{color:#7E8898!important}
.ism-urlr code{color:#DED1FF;background:#2A2A2A;padding:2px 6px;border-radius:4px}
.ism-urlr a{color:#1162d9}
.ism-urlr-grid{background:#1E2134;color:#F5F5F6;border:1px solid #464646}
.ism-urlr .nav-tabs{border-color:#464646}
.ism-urlr .nav-tabs .nav-link{color:#7E8898;background:transparent;border:1px solid transparent}
.ism-urlr .nav-tabs .nav-link:hover{color:#F5F5F6;border-color:#464646}
.ism-urlr .nav-tabs .nav-link.active{color:#F5F5F6;background:#1E2134;border-color:#464646 #464646 #1E2134}
.ism-urlr .wp-list-table{background:#1E2134;color:#F5F5F6;border:1px solid #464646}
.ism-urlr .wp-list-table th{background:#514A64;color:#F5F5F6;border-color:#464646}
.ism-urlr .wp-list-table td{border-color:#464646;color:#F5F5F6}
.ism-urlr .wp-list-table.striped>tbody>tr:nth-of-type(odd){background:#1C2128}
.ism-urlr .wp-list-table>tbody>tr:hover{background:rgba(222,209,255,.06)}
.ism-urlr #ism-urlr-pane-settings .description{color:#7E8898}
/* datetime scheduler popup - dark, same palette as the modals */
.xdsoft_datetimepicker{background:#1E2134;border:1px solid #464646;box-shadow:0 5px 15px rgba(0,0,0,.5);padding:8px}
.xdsoft_datetimepicker .xdsoft_calendar th{background:#514A64;color:#F5F5F6;border:1px solid #464646;text-shadow:none}
.xdsoft_datetimepicker .xdsoft_calendar td{background:#2A2A2A;color:#F5F5F6;border:1px solid #464646;text-shadow:none}
.xdsoft_datetimepicker .xdsoft_calendar td.xdsoft_other_month,.xdsoft_datetimepicker .xdsoft_calendar td.xdsoft_disabled{color:#7E8898}
.xdsoft_datetimepicker .xdsoft_calendar td:hover,.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_time_box>div>div:hover{background:#514A64;color:#F5F5F6}
.xdsoft_datetimepicker .xdsoft_calendar td.xdsoft_default,.xdsoft_datetimepicker .xdsoft_calendar td.xdsoft_current,.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_time_box>div>div.xdsoft_current{background:#FF5925;color:#fff;box-shadow:none}
.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_time_box{border:1px solid #464646}
.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_time_box>div>div{background:#2A2A2A;color:#F5F5F6;border-bottom:1px solid #464646;text-shadow:none}
.xdsoft_datetimepicker .xdsoft_label{color:#F5F5F6;background:transparent;text-shadow:none}
.xdsoft_datetimepicker .xdsoft_label>span{background:#2A2A2A;color:#F5F5F6;border:1px solid #464646;text-shadow:none}
.xdsoft_datetimepicker .xdsoft_label>.xdsoft_select{background:#1E2134;border:1px solid #464646}
.xdsoft_datetimepicker .xdsoft_label>.xdsoft_select>div>div{color:#F5F5F6;background:#1E2134;text-shadow:none}
.xdsoft_datetimepicker .xdsoft_label>.xdsoft_select>div>div:hover{background:#514A64}
.xdsoft_datetimepicker .xdsoft_calendar .xdsoft_prev,.xdsoft_datetimepicker .xdsoft_calendar .xdsoft_next,.xdsoft_datetimepicker .xdsoft_calendar .xdsoft_today,.xdsoft_datetimepicker .xdsoft_calendar .xdsoft_default,.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_prev,.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_next{background-color:#514A64;opacity:1}
.xdsoft_datetimepicker .xdsoft_calendar .xdsoft_prev:hover,.xdsoft_datetimepicker .xdsoft_calendar .xdsoft_next:hover,.xdsoft_datetimepicker .xdsoft_calendar .xdsoft_today:hover,.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_prev:hover,.xdsoft_datetimepicker .xdsoft_timepicker .xdsoft_next:hover{background-color:#FF5925}
.ism-urlr-grid .row{margin:0;padding:6px 8px;border-top:1px solid #464646;word-wrap:break-word}
.ism-urlr-grid .ism-urlr-head{border-top:0}
.ism-urlr-head>div{background:#514A64;color:#F5F5F6;padding:6px 8px;align-self:stretch;display:flex;flex-direction:column;justify-content:center}
.ism-urlr-grid .ism-urlr-body>.row:nth-child(odd){background:#1C2128}
.ism-urlr-grid .ism-urlr-body>.row:hover{background:rgba(222,209,255,.06)}
.ism-urlr .form-control,.ism-urlr .form-select{background:#2A2A2A;color:#F5F5F6;border-color:#464646}
.ism-urlr .form-control:focus{background:#2A2A2A;color:#F5F5F6;border-color:#FF5925;box-shadow:0 0 0 .25rem rgba(255,89,37,.25)}
.ism-urlr .modal-content{background:#1E2134;color:#F5F5F6;border:1px solid #464646}
.ism-urlr .modal-header,.ism-urlr .modal-footer{border-color:#464646}
.ism-urlr .btn-close{filter:invert(1) grayscale(100%)}
.ism-urlr .form-check-input{background-color:#2A2A2A;border-color:#7E8898}
.ism-urlr .ism-urlr-circle{width:38px;height:38px;border-radius:50%;padding:0;font-size:20px;font-weight:700;line-height:1;display:inline-flex;align-items:center;justify-content:center}
.ism-urlr .ism-urlr-grid .form-check{padding:0}
.ism-urlr .ism-urlr-grid .form-check-input{margin:0;float:none}
.ism-urlr .form-check-input:checked{background-color:#FF5925;border-color:#FF5925}
.ism-urlr .alert-warning{color:#F8C200;background:rgba(248,194,0,.12);border:1px solid rgba(248,194,0,.4)}
.ism-urlr .alert-success{color:#3fb950;background:rgba(63,185,80,.12);border:1px solid rgba(63,185,80,.4)}
.ism-urlr .alert-danger{color:#ff7b72;background:rgba(255,123,114,.12);border:1px solid rgba(255,123,114,.4)}
.ism-urlr .btn-close{background:transparent url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23F5F5F6'%3e%3cpath d='M.293.293a1 1 0 011.414 0L8 6.586 14.293.293a1 1 0 111.414 1.414L9.414 8l6.293 6.293a1 1 0 01-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 01-1.414-1.414L6.586 8 .293 1.707a1 1 0 010-1.414z'/%3e%3c/svg%3e") center/1em auto no-repeat}
</style>
<div class="wrap ism-urlr">
	<?php $ism_logo_b64 = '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'; ?>
	<div class="d-flex justify-content-between align-items-start mb-4">
		<div>
			<h1 class="mb-1">ISM URL Redirector</h1>
			<div class="text-muted" style="font-size:13px;">Version <?php echo esc_html( ISM_URL_Redirector::VERSION ); ?></div>
		</div>
		<img src="data:image/png;base64,<?php echo $ism_logo_b64; ?>" alt="ISM" width="64" height="64">
	</div>
	<?php if ( isset( $notices[ $notice ] ) ) : ?>
		<div class="alert alert-<?php echo esc_attr( $notices[ $notice ][0] ); ?> alert-dismissible fade show">
			<?php echo esc_html( $notices[ $notice ][1] ); ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
	<?php endif; ?>

	<?php if ( $warn ) : ?>
		<div class="alert alert-warning alert-dismissible fade show">
			Warning: the override URL you entered belongs to a domain that does
			<strong>not match</strong> the current site domain (<?php echo esc_html( $host ); ?>).
			The item was saved — the redirect matches by URL path regardless of domain.
			<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
		</div>
	<?php endif; ?>

	<ul class="nav nav-tabs mb-3" id="ism-urlr-tabs">
		<?php if ( $can_edit ) : ?>
			<li class="nav-item"><button type="button" class="nav-link active" data-filter="all" onclick="ismUrlrFilter('all', this)">General (<span id="ism-urlr-cnt-all">0</span>)</button></li>
			<li class="nav-item"><button type="button" class="nav-link" data-filter="1" onclick="ismUrlrFilter('1', this)">Enabled (<span id="ism-urlr-cnt-1">0</span>)</button></li>
			<li class="nav-item"><button type="button" class="nav-link" data-filter="0" onclick="ismUrlrFilter('0', this)">Disabled (<span id="ism-urlr-cnt-0">0</span>)</button></li>
			<li class="nav-item"><button type="button" class="nav-link" data-filter="settings" onclick="ismUrlrFilter('settings', this)">Settings</button></li>
		<?php else : ?>
			<li class="nav-item"><button type="button" class="nav-link active" data-filter="1">Enabled (<span id="ism-urlr-cnt-1">0</span>)</button></li>
		<?php endif; ?>
	</ul>

	<div id="ism-urlr-pane-items">
	<div class="d-flex justify-content-between align-items-center mb-3">
		<div class="d-flex align-items-center gap-2">
			<?php if ( $can_edit ) : ?>
				<button type="button" class="btn btn-primary ism-urlr-circle" data-bs-toggle="modal" data-bs-target="#ismUrlrModal"
					onclick="ismUrlrFill(-1)" title="Add item" aria-label="Add item">+</button>
				<button type="button" class="btn btn-sm btn-outline-primary" id="ism-urlr-import-btn" onclick="document.getElementById('ism-urlr-import-file').click()">Import</button>
				<input type="file" id="ism-urlr-import-file" accept=".csv,text/csv" style="display:none;">
			<?php endif; ?>
			<button type="button" class="btn btn-sm btn-outline-primary" id="ism-urlr-export-btn" onclick="ismUrlrExport()">Export</button>
			<?php if ( ! $can_edit ) : ?>
				<span class="text-muted" style="font-size:12px;">read-only access</span>
			<?php endif; ?>
		</div>
		<?php if ( $can_edit ) : ?>
		<div class="d-flex align-items-center gap-2">
			<span class="text-muted" id="ism-urlr-selcount" style="font-size:12px;"></span>
			<button type="button" class="btn btn-sm btn-outline-primary" id="ism-urlr-bulk-enable" onclick="ismUrlrBulk('enable')" disabled>Enable</button>
			<button type="button" class="btn btn-sm btn-outline-primary" id="ism-urlr-bulk-disable" onclick="ismUrlrBulk('disable')" disabled>Disable</button>
			<button type="button" class="btn btn-sm btn-outline-danger" id="ism-urlr-bulk-delete" onclick="ismUrlrBulk('delete')" disabled>Delete</button>
			<button type="button" class="btn btn-sm btn-outline-primary" id="ism-urlr-bulk-expire" data-bs-toggle="modal" data-bs-target="#ismUrlrExpModal" disabled>Expiration…</button>
			<span style="border-left:1px solid #464646;height:24px;"></span>
			<button type="button" class="btn btn-sm btn-outline-primary" id="ism-urlr-undo" onclick="ismUrlrUndo()" title="Undo last change" disabled>&#8630; Undo</button>
			<button type="button" class="btn btn-sm btn-outline-primary" id="ism-urlr-redo" onclick="ismUrlrRedo()" title="Redo" disabled>&#8631; Redo</button>
			<span style="border-left:1px solid #464646;height:24px;"></span>
			<button type="button" class="btn btn-primary ism-urlr-circle" data-bs-toggle="modal" data-bs-target="#ismUrlrHelp"
				title="About / help" aria-label="Help">?</button>
		</div>
		<?php else : ?>
		<div class="d-flex align-items-center gap-2">
			<button type="button" class="btn btn-primary ism-urlr-circle" data-bs-toggle="modal" data-bs-target="#ismUrlrHelp"
				title="About / help" aria-label="Help">?</button>
		</div>
		<?php endif; ?>
	</div>

	<div class="ism-urlr-grid">
		<div class="row align-items-center ism-urlr-head g-0">
			<?php if ( $can_edit ) : ?>
			<div class="col-1 text-center" title="Select: all → none → enabled → disabled">
				<input type="checkbox" class="form-check-input" id="ism-urlr-selall" style="cursor:pointer;">
				<div id="ism-urlr-selmode" style="font-size:9px;font-weight:400;color:#DED1FF;"></div>
			</div>
			<div class="col-1">#</div>
			<div class="col-3">URL to override (current domain: <?php echo esc_html( $host ); ?>)</div>
			<div class="col-3">Force redirect to</div>
			<div class="col-1 text-center">On/Off</div>
			<div class="col-2">Actions</div>
			<div class="col-1">Expiration</div>
			<?php else : ?>
			<div class="col-1">#</div>
			<div class="col-5">URL to override (current domain: <?php echo esc_html( $host ); ?>)</div>
			<div class="col-4">Force redirect to</div>
			<div class="col-2">Expiration</div>
			<?php endif; ?>
		</div>
		<div class="ism-urlr-body">
		<?php if ( empty( $items ) ) : ?>
			<div class="row g-0"><div class="col-12 text-center text-muted py-4">No items yet — press "+ Add item".</div></div>
		<?php else : ?>
			<?php $ro_n = 0; foreach ( $items as $i => $item ) :
				if ( ! $can_edit && ! $item['enabled'] ) {
					continue; // read-only users see enabled items only
				}
				$full = preg_match( '#^https?://#i', $item['path'] ) ? $item['path'] : home_url( $item['path'] );
				?>
			<div class="row align-items-center g-0 ism-urlr-item" data-enabled="<?php echo (int) $item['enabled']; ?>">
				<?php if ( $can_edit ) : ?>
				<div class="col-1 text-center">
					<input type="checkbox" class="form-check-input ism-urlr-sel" data-index="<?php echo $i; ?>"
						data-enabled="<?php echo (int) $item['enabled']; ?>" style="cursor:pointer;" onchange="ismUrlrSelChanged()">
				</div>
				<div class="col-1"><?php echo $i + 1; ?></div>
				<div class="col-3">
					<a href="<?php echo esc_url( $full ); ?>" target="_blank"><?php echo esc_html( $full ); ?></a><br>
					<small class="text-muted">path: <code><?php echo esc_html( $item['path'] ); ?></code></small>
				</div>
				<div class="col-3"><a href="<?php echo esc_url( $item['target'] ); ?>" target="_blank"><?php echo esc_html( $item['target'] ); ?></a></div>
				<div class="col-1 text-center">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ism_urlr_toggle">
						<input type="hidden" name="index" value="<?php echo $i; ?>">
						<?php wp_nonce_field( 'ism_urlr_toggle' ); ?>
						<div class="form-check form-switch m-0 d-flex justify-content-center">
							<input class="form-check-input" type="checkbox" role="switch" style="cursor:pointer;"
								onchange="ismUrlrSnapshot(); this.form.submit()" <?php checked( $item['enabled'], 1 ); ?>>
						</div>
					</form>
				</div>
				<div class="col-2">
					<button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
						data-bs-target="#ismUrlrModal" onclick='ismUrlrFill(<?php echo $i; ?>)'>Edit</button>
					<a class="btn btn-sm btn-outline-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ism_urlr_delete&index=' . $i ), 'ism_urlr_delete' ) ); ?>"
						onclick="return confirm('Delete this item?') && ismUrlrSnapshot();">Delete</a>
				</div>
				<?php $exp_display = $item['expires'] ? date_i18n( 'd.m.Y H:i', strtotime( $item['expires'] ) ) : ''; ?>
				<div class="col-1 d-flex align-items-center gap-1">
					<input type="text" class="form-control form-control-sm ism-urlr-exp" data-index="<?php echo $i; ?>"
						value="<?php echo esc_attr( $exp_display ); ?>" placeholder="∞" readonly
						style="font-size:11px;cursor:pointer;<?php echo ISM_URL_Redirector::is_expired( $item ) ? 'color:#ff7b72;border-color:#ff7b72;' : ''; ?>"
						title="<?php echo ISM_URL_Redirector::is_expired( $item ) ? 'EXPIRED — item auto-disabled' : 'Click to pick a date. Empty = infinite (never expires)'; ?>">
					<?php if ( $item['expires'] ) : ?>
						<button type="button" class="btn btn-sm btn-outline-danger" style="padding:0 6px;line-height:1.4;"
							title="Clear expiration (infinite)" onclick="ismUrlrRowExpire(<?php echo $i; ?>, '')">&times;</button>
					<?php endif; ?>
				</div>
				<?php else : ?>
				<?php $ro_n++; ?>
				<div class="col-1"><?php echo $ro_n; ?></div>
				<div class="col-5">
					<a href="<?php echo esc_url( $full ); ?>" target="_blank"><?php echo esc_html( $full ); ?></a><br>
					<small class="text-muted">path: <code><?php echo esc_html( $item['path'] ); ?></code></small>
				</div>
				<div class="col-4"><a href="<?php echo esc_url( $item['target'] ); ?>" target="_blank"><?php echo esc_html( $item['target'] ); ?></a></div>
				<div class="col-2"><?php echo $item['expires'] ? esc_html( date_i18n( 'd.m.Y H:i', strtotime( $item['expires'] ) ) ) : '∞'; ?></div>
				<?php endif; ?>
			</div>
			<?php endforeach; ?>
		<?php endif; ?>
		</div>
	</div>
	</div><!-- /#ism-urlr-pane-items -->

	<?php if ( $can_edit ) : ?>
	<?php
	$assignable = get_users( [ 'capability' => 'edit_products', 'orderby' => 'display_name', 'order' => 'ASC', 'number' => -1 ] );
	$assignable = array_values( array_filter( $assignable, function ( $u ) {
		return ! is_super_admin( $u->ID ) && ! user_can( $u, 'manage_options' );
	} ) );
	?>
	<div id="ism-urlr-pane-settings" style="display:none;">
		<h2 class="title" style="color:#F5F5F6;">User Access</h2>

		<p class="description" style="max-width: 900px;">
			Control which WordPress users can view the ISM URL Redirector page in read-only mode.
		</p>
		<p class="description" style="max-width: 900px;">
			Only users with the capability <code>edit_products</code> appear below. Administrators
			(<code>manage_options</code>) always have full access and are not listed. Assigned users see
			the Enabled tab with no editing controls and can export the list as CSV.
		</p>

		<?php if ( empty( $assignable ) ) : ?>
			<div class="notice notice-info inline" style="margin: 12px 0;">
				<p>No assignable users found. No non-admin user has the <code>edit_products</code> capability.</p>
			</div>
		<?php else : ?>
			<div class="ism-user-access-wrap" style="display: flex; gap: 24px; margin-top: 16px; align-items: flex-start; flex-wrap: wrap;">
				<div class="ism-user-access-admins" style="flex: 1 1 520px; min-width: 420px;">
					<h3 style="margin-top: 0; color:#F5F5F6;">Users</h3>
					<table class="wp-list-table widefat fixed striped ism-admins-table" id="ism-urlr-access-table">
						<thead>
							<tr>
								<th style="width: 55%;">User</th>
								<th style="text-align:center;">Read-only access</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $assignable as $user ) : ?>
								<tr class="ism-admin-row" data-user-id="<?php echo esc_attr( $user->ID ); ?>">
									<td class="ism-admin-cell">
										<strong><?php echo esc_html( $user->display_name ); ?></strong>
										<br>
										<small style="color: #7E8898;"><?php echo esc_html( $user->user_email ); ?></small>
										<br>
										<small style="color: #7E8898;">
											User ID: <?php echo (int) $user->ID; ?>
											<?php
											$roles = (array) $user->roles;
											if ( ! empty( $roles ) ) {
												echo ' &middot; ' . esc_html( implode( ', ', $roles ) );
											}
											?>
										</small>
									</td>
									<td style="text-align:center;vertical-align:middle;">
										<div class="form-check form-switch m-0 d-flex justify-content-center">
											<input class="form-check-input ism-urlr-access" type="checkbox" role="switch" style="cursor:pointer;"
												data-user-id="<?php echo esc_attr( $user->ID ); ?>"
												<?php checked( in_array( (int) $user->ID, $readonly_ids, true ) ); ?>>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<p style="margin-top: 12px;">
						<button type="button" class="button button-primary" id="ism-urlr-save-access-btn">Save User Access</button>
						<span class="spinner" id="ism-urlr-save-access-spinner" style="float: none; margin-left: 8px; vertical-align: middle;"></span>
						<span id="ism-urlr-save-access-status" style="margin-left: 12px; display: inline-block;"></span>
					</p>
				</div>
			</div>
		<?php endif; ?>

		<p class="description" style="margin-top: 16px;">File location:<br>
			<code><?php echo esc_html( ISM_URL_Redirector::csv_path() ); ?></code></p>
	</div><!-- /#ism-urlr-pane-settings -->
	<?php endif; ?>

	<!-- Help modal -->
	<div class="modal fade" id="ismUrlrHelp" tabindex="-1">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">How ISM URL Redirector works</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<p>Redirects fire at the earliest stage of the WordPress bootstrap — the
						<code>init</code> hook, priority 1.<br>
						WordPress routing, WooCommerce, the theme and other plugins never get to handle the URL.</p>
					<p>The response is a <code>302 Found</code> and the request terminates immediately.</p>
					<p>Matching is case-insensitive and ignores query strings and trailing slashes:<br>
						<code>/Page/123</code>, <code>/page/123?x=1</code> and <code>/page/123/</code> all match <code>/page/123</code>.</p>
					<p>The admin area (<code>/wp-admin/*</code>), AJAX, cron and XML-RPC requests are never intercepted.</p>
					<hr>
					<p>Configuration is stored inside the plugin folder as a CSV file — one item per line:</p>
					<p><code>enabled,path,target,expires</code><br>
						<span class="small">1 = enabled, 0 = disabled (the on/off switch); path may be a path or full URL;
							target may be a full URL or a site path like <code>/wp-admin/</code>;
							expires is an optional <code>Y-m-d H:i</code> datetime — empty means infinite, and once it passes the item is automatically disabled.</span></p>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>

	<!-- Bulk expiration modal -->
	<?php if ( $can_edit ) : ?>
	<div class="modal fade" id="ismUrlrExpModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Set expiration for selected items</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<label class="form-label">Expiration date &amp; time</label>
					<input type="text" class="form-control" id="ism-urlr-exp-value" placeholder="d.m.Y H:i — empty = infinite">
					<div class="form-text">Applied to all selected items. Leave empty (or press "Clear") for infinite — no expiration. Expired items are automatically disabled.</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
					<button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal"
						onclick="ismUrlrBulk('expire', '')">Clear (infinite)</button>
					<button type="button" class="btn btn-primary" data-bs-dismiss="modal"
						onclick="ismUrlrBulk('expire', document.getElementById('ism-urlr-exp-value').value)">Set</button>
				</div>
			</div>
		</div>
	</div>
	<?php endif; ?>

	<!-- Add / Edit modal -->
	<?php if ( $can_edit ) : ?>
	<div class="modal fade" id="ismUrlrModal" tabindex="-1">
		<div class="modal-dialog modal-lg">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ism-urlr-form">
				<input type="hidden" name="action" value="ism_urlr_save">
				<input type="hidden" name="item_index" id="ism-urlr-index" value="">
				<?php wp_nonce_field( 'ism_urlr_save' ); ?>
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="ism-urlr-title">Add item</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
					</div>
					<div class="modal-body">
						<div class="mb-3">
							<label class="form-label">URL to override</label>
							<input type="text" class="form-control" name="override_url" id="ism-urlr-path" required
								placeholder="/?p=1 or https://<?php echo esc_attr( $host ); ?>/?p=1">
								<div class="form-text">You can enter a path (<code>/?p=1</code>) or a full URL.
									It will be shown for the current domain as <code id="ism-urlr-preview"></code></div>
						</div>
						<div class="mb-3">
							<label class="form-label">Where to force-redirect</label>
							<input type="text" class="form-control" name="target_url" id="ism-urlr-target" required
								placeholder="https://example.com or /wp-admin/">
						</div>
						<div class="mb-3">
							<label class="form-label">Expiration (optional)</label>
							<input type="text" class="form-control" name="expires" id="ism-urlr-expires"
								placeholder="d.m.Y H:i — empty = infinite">
							<div class="form-text">When this date passes, the item is automatically disabled.</div>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary">Save</button>
					</div>
				</div>
			</form>
		</div>
	</div>
	<?php endif; ?>
</div>

<script>
var ISM_URLR_ITEMS = <?php
	$js_items = $can_edit ? $items : array_values( array_filter( $items, function ( $it ) { return ! empty( $it['enabled'] ); } ) );
	echo wp_json_encode( $js_items );
?>;
var ISM_URLR_HOME  = <?php echo wp_json_encode( $home ); ?>;
var ISM_URLR_USER_ID = <?php echo (int) get_current_user_id(); ?>;
var ISM_URLR_CAN_EDIT = <?php echo $can_edit ? 'true' : 'false'; ?>;
var ISM_URLR_ADMIN_POST = <?php echo wp_json_encode( admin_url( 'admin-post.php' ) ); ?>;
var ISM_URLR_AJAX = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
var ISM_URLR_NONCE_BULK = <?php echo wp_json_encode( wp_create_nonce( 'ism_urlr_bulk' ) ); ?>;
var ISM_URLR_NONCE_RESTORE = <?php echo wp_json_encode( wp_create_nonce( 'ism_urlr_restore' ) ); ?>;
var ISM_URLR_NONCE_ACCESS = <?php echo wp_json_encode( wp_create_nonce( 'ism_urlr_access' ) ); ?>;

function ismUrlrFill(index) {
	var path = '', target = '', expires = '';
	if (index >= 0 && ISM_URLR_ITEMS[index]) {
		path   = ISM_URLR_ITEMS[index].path;
		target = ISM_URLR_ITEMS[index].target;
		expires = ismUrlrExpDisplay(ISM_URLR_ITEMS[index].expires || '');
	}
	document.getElementById('ism-urlr-index').value   = (index >= 0) ? index : '';
	document.getElementById('ism-urlr-path').value    = path;
	document.getElementById('ism-urlr-target').value  = target;
	document.getElementById('ism-urlr-expires').value = expires;
	document.getElementById('ism-urlr-title').textContent = (index >= 0) ? 'Edit item #' + (index + 1) : 'Add item';
	ismUrlrPreview();
}

/* stored "Y-m-d H:i" -> display "d.m.Y H:i" */
function ismUrlrExpDisplay(v) {
	var m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(v || '');
	return m ? (m[3] + '.' + m[2] + '.' + m[1] + ' ' + m[4] + ':' + m[5]) : (v || '');
}

function ismUrlrPreview() {
	var raw = document.getElementById('ism-urlr-path').value.trim();
	var shown = raw;
	if (raw && !/^https?:\/\//i.test(raw)) shown = ISM_URLR_HOME + (raw.charAt(0) === '/' ? raw : '/' + raw);
	document.getElementById('ism-urlr-preview').textContent = shown || '—';
}

if (ISM_URLR_CAN_EDIT) {
	document.getElementById('ism-urlr-path').addEventListener('input', ismUrlrPreview);

	/* --- Embedded datetime scheduler --- */
	function ismUrlrInitPickers() {
		if (!(window.jQuery && jQuery.fn.datetimepicker)) return;
		jQuery(function ($) {
			$('.ism-urlr-exp, #ism-urlr-expires, #ism-urlr-exp-value').datetimepicker({
				format: 'd.m.Y H:i',
				step: 5,
				closeOnDateSelect: false,
				allowBlank: true,
				onChangeDateTime: function (ct, $input) {
					$input.trigger('change');
				}
			});

			// Inline row inputs save on change — but only when the value really changed,
			// so a plain click/blur never reloads the page.
			$('.ism-urlr-exp').each(function () {
				$(this).data('orig', (this.value || '').trim());
			}).on('change', function () {
				var v = (this.value || '').trim();
				if (v === ($(this).data('orig') || '')) return;
				$(this).data('orig', v);
				ismUrlrRowExpire(this.dataset.index, v);
			});
		});
	}
	if (document.readyState === 'complete') {
		ismUrlrInitPickers();
	} else {
		window.addEventListener('load', ismUrlrInitPickers);
	}
}

/* --- Selection (checkbox column) --- */
var ISM_URLR_SEL_MODES = ['all', 'none', 'enabled', 'disabled'];
var ismUrlrSelModeIdx = -1;

function ismUrlrBoxes() {
	return Array.prototype.slice.call(document.querySelectorAll('.ism-urlr-item'))
		.filter(function (r) { return r.style.display !== 'none'; })
		.map(function (r) { return r.querySelector('.ism-urlr-sel'); })
		.filter(function (b) { return !!b; });
}

/* --- Tabs: General / Enabled / Disabled --- */
var ISM_URLR_TAB = ISM_URLR_CAN_EDIT ? 'all' : '1';

function ismUrlrFilter(mode, el) {
	ISM_URLR_TAB = mode;
	document.querySelectorAll('#ism-urlr-tabs .nav-link').forEach(function (l) {
		l.classList.toggle('active', l.dataset.filter === mode);
	});
	var settingsPane = document.getElementById('ism-urlr-pane-settings');
	if ('settings' === mode && settingsPane) {
		settingsPane.style.display = '';
		document.getElementById('ism-urlr-pane-items').style.display = 'none';
		return;
	}
	if (settingsPane) settingsPane.style.display = 'none';
	document.getElementById('ism-urlr-pane-items').style.display = '';
	document.querySelectorAll('.ism-urlr-item').forEach(function (r) {
		var show = ('all' === mode) || (r.dataset.enabled === mode);
		r.style.display = show ? '' : 'none';
		if (!show) {
			var b = r.querySelector('.ism-urlr-sel');
			if (b) b.checked = false;
		}
	});
	var imp = document.getElementById('ism-urlr-import-btn');
	if (imp) imp.style.display = ('all' === mode) ? '' : 'none';
	ismUrlrSelModeIdx = -1;
	var selmode = document.getElementById('ism-urlr-selmode');
	if (selmode) selmode.textContent = '';
	ismUrlrSelChanged();
}

function ismUrlrCounts() {
	var en = ISM_URLR_ITEMS.filter(function (it) { return !!+it.enabled; }).length;
	var set = function (id, v) { var el = document.getElementById(id); if (el) el.textContent = v; };
	set('ism-urlr-cnt-all', ISM_URLR_ITEMS.length);
	set('ism-urlr-cnt-1', en);
	set('ism-urlr-cnt-0', ISM_URLR_ITEMS.length - en);
}

/* --- Export / Import (CSV) --- */
function ismUrlrCsvEsc(v) {
	v = String(v);
	return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v;
}

function ismUrlrExport() {
	var items = ISM_URLR_ITEMS.filter(function (it) {
		return 'all' === ISM_URLR_TAB || String(+it.enabled) === ISM_URLR_TAB;
	});
	if (!items.length) { alert('Nothing to export on this tab.'); return; }
	var lines = items.map(function (it) {
		return [it.enabled ? 1 : 0, it.path, it.target, it.expires || ''].map(ismUrlrCsvEsc).join(',');
	});
	var d = new Date(), p = function (n) { return String(n).padStart(2, '0'); };
	var name = 'redirects_' + d.getFullYear() + p(d.getMonth() + 1) + p(d.getDate()) +
		'_' + p(d.getHours()) + p(d.getMinutes()) + p(d.getSeconds()) + '.csv';
	var a = document.createElement('a');
	a.href = URL.createObjectURL(new Blob([lines.join('\n') + '\n'], { type: 'text/csv;charset=utf-8' }));
	a.download = name;
	document.body.appendChild(a);
	a.click();
	setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
}

function ismUrlrParseCsvLine(line) {
	var out = [], cur = '', q = false;
	for (var i = 0; i < line.length; i++) {
		var c = line[i];
		if (q) {
			if ('"' === c) {
				if ('"' === line[i + 1]) { cur += '"'; i++; } else { q = false; }
			} else { cur += c; }
		} else if ('"' === c) { q = true; }
		else if (',' === c) { out.push(cur); cur = ''; }
		else { cur += c; }
	}
	out.push(cur);
	return out;
}

function ismUrlrParseCsv(text) {
	var items = [];
	text.split(/\r?\n/).forEach(function (line) {
		if (!line.trim()) return;
		var row = ismUrlrParseCsvLine(line);
		if (row.length < 3 || '' === row[1].trim()) return;
		var expires = '';
		// Optional 4th field: expiration (the target itself may contain commas).
		if (row.length >= 4 && /^\s*(\d{4}-\d{2}-\d{2}|\d{2}\.\d{2}\.\d{4})[ T]\d{2}:\d{2}(:\d{2})?\s*$/.test(row[row.length - 1])) {
			expires = row.pop();
		}
		var target = row.slice(2).join(',');
		if ('' === target.trim()) return;
		items.push({ enabled: '1' === row[0].trim() ? 1 : 0, path: row[1], target: target, expires: expires });
	});
	return items;
}

document.getElementById('ism-urlr-import-file') && document.getElementById('ism-urlr-import-file').addEventListener('change', function () {
	var f = this.files[0];
	this.value = '';
	if (!f) return;
	var rd = new FileReader();
	rd.onload = function () {
		var items = ismUrlrParseCsv(String(rd.result));
		if (!items.length) { alert('No valid items found in the CSV file.'); return; }
		if (!confirm('Import will REPLACE all current items (' + ISM_URLR_ITEMS.length +
			') with ' + items.length + ' item(s) from the file.\nYou can undo this afterwards. Continue?')) return;
		ismUrlrSnapshot();
		ismUrlrRestore(items);
	};
	rd.readAsText(f);
});

ismUrlrCounts();

/* --- Settings tab: save read-only user access --- */
var ismUrlrAccessBtn = document.getElementById('ism-urlr-save-access-btn');
if (ismUrlrAccessBtn) {
	ismUrlrAccessBtn.addEventListener('click', function () {
		var ids = Array.prototype.slice.call(document.querySelectorAll('.ism-urlr-access'))
			.filter(function (b) { return b.checked; })
			.map(function (b) { return b.dataset.userId; });
		var spinner = document.getElementById('ism-urlr-save-access-spinner');
		var status  = document.getElementById('ism-urlr-save-access-status');
		spinner.classList.add('is-active');
		status.textContent = '';
		var body = new FormData();
		body.append('action', 'ism_urlr_save_access');
		body.append('nonce', ISM_URLR_NONCE_ACCESS);
		ids.forEach(function (id) { body.append('users[]', id); });
		fetch(ISM_URLR_AJAX, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (resp) {
				spinner.classList.remove('is-active');
				if (resp && resp.success) {
					status.style.color = '#3fb950';
					status.textContent = 'Saved (' + resp.data.count + ' user(s) with read-only access).';
				} else {
					status.style.color = '#ff7b72';
					status.textContent = 'Error: ' + ((resp && resp.data && resp.data.message) || 'save failed');
				}
			})
			.catch(function () {
				spinner.classList.remove('is-active');
				status.style.color = '#ff7b72';
				status.textContent = 'Error: request failed';
			});
	});
}

function ismUrlrSelChanged() {
	if (!ISM_URLR_CAN_EDIT) return;
	var boxes = ismUrlrBoxes();
	var sel = boxes.filter(function (b) { return b.checked; });
	var btn = function (id, dis) { var el = document.getElementById(id); if (el) el.disabled = dis; };
	btn('ism-urlr-bulk-enable', !sel.length);
	btn('ism-urlr-bulk-disable', !sel.length);
	btn('ism-urlr-bulk-delete', !sel.length);
	btn('ism-urlr-bulk-expire', !sel.length);
	var cnt = document.getElementById('ism-urlr-selcount');
	cnt.textContent = sel.length ? ('selected: ' + sel.length + ' / ' + boxes.length) : '';
	var master = document.getElementById('ism-urlr-selall');
	master.checked = boxes.length > 0 && sel.length === boxes.length;
	master.indeterminate = sel.length > 0 && sel.length < boxes.length;
}

document.getElementById('ism-urlr-selall') && document.getElementById('ism-urlr-selall').addEventListener('click', function () {
	ismUrlrSelModeIdx = (ismUrlrSelModeIdx + 1) % ISM_URLR_SEL_MODES.length;
	var mode = ISM_URLR_SEL_MODES[ismUrlrSelModeIdx];
	ismUrlrBoxes().forEach(function (b) {
		b.checked = ('all' === mode) ||
			('enabled' === mode && b.dataset.enabled === '1') ||
			('disabled' === mode && b.dataset.enabled === '0');
	});
	var labels = { all: 'all', none: 'none', enabled: 'enabled', disabled: 'disabled' };
	document.getElementById('ism-urlr-selmode').textContent = labels[mode];
	ismUrlrSelChanged();
});

function ismUrlrBulk(op, expires) {
	var sel = ismUrlrBoxes().filter(function (b) { return b.checked; });
	if (!sel.length) return;
	if ('delete' === op && !confirm('Delete ' + sel.length + ' selected item(s)?')) return;
	ismUrlrSnapshot();
	var f = document.createElement('form');
	f.method = 'post';
	f.action = ISM_URLR_ADMIN_POST;
	f.innerHTML =
		'<input type="hidden" name="action" value="ism_urlr_bulk">' +
		'<input type="hidden" name="_wpnonce" value="' + ISM_URLR_NONCE_BULK + '">' +
		'<input type="hidden" name="bulk_op" value="' + op + '">' +
		('<input type="hidden" name="expires" value="' + (expires || '').replace(/"/g, '&quot;') + '">');
	sel.forEach(function (b) {
		var i = document.createElement('input');
		i.type = 'hidden'; i.name = 'sel[]'; i.value = b.dataset.index;
		f.appendChild(i);
	});
	document.body.appendChild(f);
	f.submit();
}

/* Set expiration for a single row (inline input change) */
function ismUrlrRowExpire(index, value) {
	ismUrlrSnapshot();
	var f = document.createElement('form');
	f.method = 'post';
	f.action = ISM_URLR_ADMIN_POST;
	f.innerHTML =
		'<input type="hidden" name="action" value="ism_urlr_bulk">' +
		'<input type="hidden" name="_wpnonce" value="' + ISM_URLR_NONCE_BULK + '">' +
		'<input type="hidden" name="bulk_op" value="expire">' +
		'<input type="hidden" name="sel[]" value="' + index + '">' +
		'<input type="hidden" name="expires" value="' + String(value).replace(/"/g, '&quot;') + '">';
	document.body.appendChild(f);
	f.submit();
}

/* --- Undo / redo (per-user, localStorage) --- */
var ISM_URLR_HIST_KEY = 'ismUrlrHist_' + ISM_URLR_USER_ID;
var ISM_URLR_HIST_MAX = 50;

function ismUrlrHistLoad() {
	try {
		var h = JSON.parse(localStorage.getItem(ISM_URLR_HIST_KEY));
		if (h && Array.isArray(h.undo) && Array.isArray(h.redo)) return h;
	} catch (e) {}
	return { undo: [], redo: [] };
}

function ismUrlrHistSave(h) {
	try { localStorage.setItem(ISM_URLR_HIST_KEY, JSON.stringify(h)); } catch (e) {}
	ismUrlrHistButtons();
}

function ismUrlrHistButtons() {
	if (!ISM_URLR_CAN_EDIT) return;
	var h = ismUrlrHistLoad();
	document.getElementById('ism-urlr-undo').disabled = !h.undo.length;
	document.getElementById('ism-urlr-redo').disabled = !h.redo.length;
}

function ismUrlrSnapshot() {
	var h = ismUrlrHistLoad();
	h.undo.push(ISM_URLR_ITEMS);
	if (h.undo.length > ISM_URLR_HIST_MAX) h.undo.shift();
	h.redo = [];
	ismUrlrHistSave(h);
	return true;
}

function ismUrlrRestore(items) {
	var f = document.createElement('form');
	f.method = 'post';
	f.action = ISM_URLR_ADMIN_POST;
	f.innerHTML =
		'<input type="hidden" name="action" value="ism_urlr_restore">' +
		'<input type="hidden" name="_wpnonce" value="' + ISM_URLR_NONCE_RESTORE + '">';
	var j = document.createElement('input');
	j.type = 'hidden'; j.name = 'items_json'; j.value = JSON.stringify(items);
	f.appendChild(j);
	document.body.appendChild(f);
	f.submit();
}

function ismUrlrUndo() {
	var h = ismUrlrHistLoad();
	if (!h.undo.length) return;
	h.redo.push(ISM_URLR_ITEMS);
	var items = h.undo.pop();
	ismUrlrHistSave(h);
	ismUrlrRestore(items);
}

function ismUrlrRedo() {
	var h = ismUrlrHistLoad();
	if (!h.redo.length) return;
	h.undo.push(ISM_URLR_ITEMS);
	var items = h.redo.pop();
	ismUrlrHistSave(h);
	ismUrlrRestore(items);
}

ismUrlrHistButtons();

// Domain-mismatch warning before saving.
ISM_URLR_CAN_EDIT && document.getElementById('ism-urlr-form').addEventListener('submit', function (e) {
	var raw = document.getElementById('ism-urlr-path').value.trim();
	if (/^https?:\/\//i.test(raw)) {
		try {
			var u = new URL(raw);
			if (u.host !== window.location.host) {
				if (!confirm('Warning: the domain "' + u.host + '" does not match the current domain "' +
					window.location.host + '". Save anyway? (The redirect matches by URL path.)')) {
					e.preventDefault();
				}
			}
		} catch (err) { /* let server-side validation handle it */ }
	}
	if (!e.defaultPrevented) ismUrlrSnapshot();
});
</script>
