<?php
/**
 * Panel: Formlar menüsü (Gönderimler, Formlar, Form ekle, Ayarlar) ve kaydetme işlemleri.
 *
 * @package ScriptRaf_Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SRF_PER_PAGE = 50;

// Başlangıç ekranı: son gönderimler.
add_action(
	'wp_dashboard_setup',
	function () {
		if ( current_user_can( 'edit_pages' ) ) {
			wp_add_dashboard_widget( 'srf_recent', __( 'Son form gönderimleri', 'scriptraf-forms' ), 'srf_recent_widget', null, null, 'side' );
		}
	}
);

/**
 * Son beş gönderim: form adı, ilk dolu alan ve ne zaman geldiği.
 */
function srf_recent_widget() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT e.form_id, e.data, e.created_at, f.title FROM {$wpdb->prefix}sr_form_entries e INNER JOIN {$wpdb->prefix}sr_forms f ON f.id = e.form_id ORDER BY e.created_at DESC, e.id DESC LIMIT 5" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- dış girdi yok.
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'Henüz gönderim yok. Ziyaretçiler form doldurdukça burada görünür.', 'scriptraf-forms' ) . '</p>';
		return;
	}
	echo '<ul>';
	foreach ( $rows as $row ) {
		$first = '';
		foreach ( (array) json_decode( $row->data, true ) as $field ) {
			if ( is_string( $field['value'] ?? null ) && '' !== trim( $field['value'] ) ) {
				$first = wp_html_excerpt( $field['value'], 60, '…' );
				break;
			}
		}
		printf(
			'<li><a href="%1$s"><strong>%2$s</strong></a><br><span class="description">%3$s · %4$s</span></li>',
			esc_url( admin_url( 'admin.php?page=srf-entries&form=' . (int) $row->form_id ) ),
			esc_html( '' !== $first ? $first : __( '(boş gönderim)', 'scriptraf-forms' ) ),
			esc_html( $row->title ),
			esc_html( mysql2date( get_option( 'date_format' ) . ' H:i', $row->created_at ) )
		);
	}
	echo '</ul>';
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Formlar', 'scriptraf-forms' ), __( 'Formlar', 'scriptraf-forms' ), 'edit_pages', 'srf-entries', 'srf_page_entries', 'dashicons-email-alt', 26 );
		add_submenu_page( 'srf-entries', __( 'Gönderimler', 'scriptraf-forms' ), __( 'Gönderimler', 'scriptraf-forms' ), 'edit_pages', 'srf-entries', 'srf_page_entries' );
		add_submenu_page( 'srf-entries', __( 'Formlar', 'scriptraf-forms' ), __( 'Formlar', 'scriptraf-forms' ), 'manage_options', 'srf-forms', 'srf_page_forms' );
		add_submenu_page( 'srf-entries', __( 'Form ekle', 'scriptraf-forms' ), __( 'Form ekle', 'scriptraf-forms' ), 'manage_options', 'srf-edit', 'srf_page_edit' );
		add_submenu_page( 'srf-entries', __( 'Form ayarları', 'scriptraf-forms' ), __( 'Ayarlar', 'scriptraf-forms' ), 'manage_options', 'srf-settings', 'srf_page_settings' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		$page = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 0 !== strpos( $page, 'srf-' ) ) {
			return;
		}
		$ver = (string) max( filemtime( SRF_DIR . 'assets/admin.js' ), filemtime( SRF_DIR . 'assets/admin.css' ) );
		wp_enqueue_style( 'srf-admin', plugins_url( 'assets/admin.css', SRF_FILE ), array(), $ver );
		wp_enqueue_script( 'srf-admin', plugins_url( 'assets/admin.js', SRF_FILE ), array(), $ver, true );

		$config = array( 'copied' => __( 'Kopyalandı', 'scriptraf-forms' ) );
		if ( 'srf-edit' === $page ) {
			$config['codeEditor'] = wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
			$logo                 = (int) srf_settings()['logo'];
			$config['logo']       = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : get_site_icon_url( 192 );
			$config['site']       = get_bloginfo( 'name' );
		}
		if ( 'srf-settings' === $page ) {
			wp_enqueue_media();
		}
		wp_add_inline_script( 'srf-admin', 'window.srfAdmin = ' . wp_json_encode( $config ) . ';', 'before' );
	}
);

/**
 * İşlem sonrası bildirim (?srf_msg=).
 */
function srf_notice() {
	$messages = array(
		'saved'          => array( 'success', __( 'Form kaydedildi.', 'scriptraf-forms' ) ),
		'deleted'        => array( 'success', __( 'Form ve gönderimleri silindi.', 'scriptraf-forms' ) ),
		'entry_deleted'  => array( 'success', __( 'Gönderim silindi.', 'scriptraf-forms' ) ),
		'settings_saved' => array( 'success', __( 'Ayarlar kaydedildi.', 'scriptraf-forms' ) ),
	);
	$msg      = sanitize_key( $_GET['srf_msg'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $messages[ $msg ] ) ) {
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $msg ][0] ), esc_html( $messages[ $msg ][1] ) );
	}
}

/**
 * Sayfa başlığı ve sağdaki düğme.
 *
 * @param string $title  Başlık.
 * @param string $desc   Açıklama (güvenli HTML).
 * @param string $action Sağdaki düğme (güvenli HTML).
 */
function srf_page_head( $title, $desc = '', $action = '' ) {
	echo '<div class="srf-head"><div><h1 class="srf-title">' . esc_html( $title ) . '</h1>';
	if ( '' !== $desc ) {
		echo '<p class="srf-desc">' . wp_kses_post( $desc ) . '</p>';
	}
	echo '</div>' . $action . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- çağıran escape eder.
	srf_notice();
}

/**
 * @return array Form kimliği → gönderim sayısı.
 */
function srf_counts() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT form_id, COUNT(*) AS n FROM {$wpdb->prefix}sr_form_entries GROUP BY form_id" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	return wp_list_pluck( $rows, 'n', 'form_id' );
}

/**
 * @return object[] Tüm formlar, en yeni önce.
 */
function srf_forms() {
	global $wpdb;

	return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}sr_forms ORDER BY id DESC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * İstekteki süzgeç (arama, tarih aralığı).
 *
 * @param array $src $_GET ya da $_POST.
 * @return array
 */
function srf_filters( $src ) {
	$date = function ( $v ) {
		$v = sanitize_text_field( wp_unslash( $v ?? '' ) );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};

	return array(
		'q'    => sanitize_text_field( wp_unslash( $src['q'] ?? '' ) ),
		'from' => $date( $src['from'] ?? '' ),
		'to'   => $date( $src['to'] ?? '' ),
	);
}

/**
 * Bir formun gönderimleri, süzgeçle. Satırların `rows` alanı çözülmüş veridir.
 *
 * @param int      $form_id Form.
 * @param array    $filters srf_filters() çıktısı.
 * @param int|null $page    Sayfa (null: hepsi, dışa aktarma için).
 * @return array [kayıtlar, toplam]
 */
function srf_entries( $form_id, $filters, $page = null ) {
	global $wpdb;
	$where = $wpdb->prepare( 'form_id = %d', $form_id );
	if ( '' !== $filters['q'] ) {
		$where .= $wpdb->prepare( ' AND data LIKE %s', '%' . $wpdb->esc_like( $filters['q'] ) . '%' );
	}
	if ( '' !== $filters['from'] ) {
		$where .= $wpdb->prepare( ' AND created_at >= %s', $filters['from'] . ' 00:00:00' );
	}
	if ( '' !== $filters['to'] ) {
		$where .= $wpdb->prepare( ' AND created_at <= %s', $filters['to'] . ' 23:59:59' );
	}
	$table = $wpdb->prefix . 'sr_form_entries';
	$limit = null === $page ? '' : $wpdb->prepare( ' LIMIT %d OFFSET %d', SRF_PER_PAGE, ( max( 1, $page ) - 1 ) * SRF_PER_PAGE );

	// phpcs:disable WordPress.DB -- $where ve $limit yukarıda prepare edildi.
	$items = $wpdb->get_results( "SELECT id, data, created_at FROM $table WHERE $where ORDER BY created_at DESC, id DESC$limit" );
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $where" );
	// phpcs:enable

	foreach ( $items as $item ) {
		$rows       = json_decode( $item->data, true );
		$item->rows = is_array( $rows ) ? $rows : array();
	}

	return array( $items, $total );
}

/**
 * Dışa aktarma ve tablo sütunları: formdaki alan sırası, ardından yalnız eski gönderimlerde kalan alanlar.
 *
 * @param object $form  Form.
 * @param array  $items Gönderimler.
 * @return array Alan adı → etiket.
 */
function srf_columns( $form, $items ) {
	$columns = wp_list_pluck( srf_fields( $form->form_html ), 'label' );
	foreach ( $items as $item ) {
		foreach ( $item->rows as $row ) {
			if ( ! isset( $columns[ $row['name'] ] ) ) {
				$columns[ $row['name'] ] = $row['label'];
			}
		}
	}

	return $columns;
}

/**
 * Gönderimler: form kartları ya da seçili formun gönderim tablosu.
 */
function srf_page_entries() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- yalnız okuma ve süzme.
	$form = srf_get_form( absint( $_GET['form'] ?? 0 ) );
	echo '<div class="wrap srf-page">';

	if ( ! $form ) {
		$forms  = srf_forms();
		$counts = srf_counts();
		srf_page_head( __( 'Gönderimler', 'scriptraf-forms' ), __( 'Gönderimlerini görmek istediğiniz formu seçin.', 'scriptraf-forms' ) );
		if ( ! $forms ) {
			srf_empty_state();
		} else {
			echo '<div class="srf-cards">';
			foreach ( $forms as $f ) {
				printf(
					'<a class="srf-form-card" href="%1$s"><span class="srf-form-card__title">%2$s</span><span class="srf-badge">%3$s</span></a>',
					esc_url( admin_url( 'admin.php?page=srf-entries&form=' . $f->id ) ),
					esc_html( $f->title ),
					esc_html( number_format_i18n( $counts[ $f->id ] ?? 0 ) )
				);
			}
			echo '</div>';
		}
		echo '</div>';
		return;
	}

	$filters = srf_filters( $_GET );
	$paged   = max( 1, absint( $_GET['paged'] ?? 1 ) );
	// phpcs:enable
	list( $items, $total ) = srf_entries( $form->id, $filters, $paged );

	$fields  = srf_fields( $form->form_html );
	$summary = array_slice( array_keys( array_filter( $fields, fn( $f ) => ! in_array( $f['type'], array( 'textarea', 'checkbox' ), true ) ) ), 0, 3 );
	$export  = wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'srf_export', 'form' => $form->id ), array_filter( $filters ) ), admin_url( 'admin-post.php' ) ), 'srf_export_' . $form->id );
	$base    = admin_url( 'admin.php?page=srf-entries&form=' . $form->id );

	echo '<a class="srf-back" href="' . esc_url( admin_url( 'admin.php?page=srf-entries' ) ) . '">← ' . esc_html__( 'Tüm formlar', 'scriptraf-forms' ) . '</a>';
	/* translators: %s: gönderim sayısı */
	srf_page_head( $form->title, esc_html( sprintf( _n( '%s gönderim', '%s gönderim', $total, 'scriptraf-forms' ), number_format_i18n( $total ) ) ) );
	?>
	<div class="srf-toolbar">
		<form class="srf-filter" method="get">
			<input type="hidden" name="page" value="srf-entries">
			<input type="hidden" name="form" value="<?php echo esc_attr( $form->id ); ?>">
			<input class="srf-input" type="search" name="q" value="<?php echo esc_attr( $filters['q'] ); ?>" placeholder="<?php esc_attr_e( 'Gönderimlerde ara…', 'scriptraf-forms' ); ?>" aria-label="<?php esc_attr_e( 'Ara', 'scriptraf-forms' ); ?>">
			<input class="srf-input" type="date" name="from" value="<?php echo esc_attr( $filters['from'] ); ?>" aria-label="<?php esc_attr_e( 'Başlangıç tarihi', 'scriptraf-forms' ); ?>">
			<span class="srf-muted">–</span>
			<input class="srf-input" type="date" name="to" value="<?php echo esc_attr( $filters['to'] ); ?>" aria-label="<?php esc_attr_e( 'Bitiş tarihi', 'scriptraf-forms' ); ?>">
			<button class="button"><?php esc_html_e( 'Süz', 'scriptraf-forms' ); ?></button>
			<?php if ( array_filter( $filters ) ) : ?>
				<a class="srf-link" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Temizle', 'scriptraf-forms' ); ?></a>
			<?php endif; ?>
		</form>
		<?php if ( $total ) : ?>
			<div class="srf-export" role="group" aria-label="<?php esc_attr_e( 'Dışa aktar', 'scriptraf-forms' ); ?>">
				<button type="button" class="button" data-srf-copy="<?php echo esc_url( add_query_arg( 'format', 'tsv', $export ) ); ?>"><?php esc_html_e( 'Kopyala', 'scriptraf-forms' ); ?></button>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'format', 'csv', $export ) ); ?>">CSV</a>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'format', 'xlsx', $export ) ); ?>">Excel</a>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'format', 'print', $export ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Yazdır / PDF', 'scriptraf-forms' ); ?></a>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( ! $items ) : ?>
		<div class="srf-card srf-empty"><p><?php echo array_filter( $filters ) ? esc_html__( 'Süzgece uyan gönderim yok.', 'scriptraf-forms' ) : esc_html__( 'Bu forma henüz gönderim gelmedi.', 'scriptraf-forms' ); ?></p></div>
	<?php else : ?>
		<div class="srf-card srf-card--flush">
			<table class="srf-table">
				<thead>
					<tr>
						<?php foreach ( $summary as $key ) : ?>
							<th scope="col"><?php echo esc_html( $fields[ $key ]['label'] ); ?></th>
						<?php endforeach; ?>
						<th scope="col" class="srf-col-date"><?php esc_html_e( 'Tarih', 'scriptraf-forms' ); ?></th>
						<th scope="col" class="srf-col-action"><span class="screen-reader-text"><?php esc_html_e( 'İşlem', 'scriptraf-forms' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $items as $item ) :
						$values = wp_list_pluck( $item->rows, 'value', 'name' );
						$date   = mysql2date( 'd.m.Y H:i', $item->created_at );
						?>
						<tr>
							<?php foreach ( $summary as $key ) : ?>
								<td><?php echo esc_html( '' !== ( $values[ $key ] ?? '' ) ? $values[ $key ] : '—' ); ?></td>
							<?php endforeach; ?>
							<td class="srf-col-date"><?php echo esc_html( $date ); ?></td>
							<td class="srf-col-action">
								<button type="button" class="button button-small" data-srf-entry="<?php echo esc_attr( wp_json_encode( array( 'id' => (int) $item->id, 'date' => $date, 'rows' => $item->rows ), JSON_UNESCAPED_UNICODE ) ); ?>"><?php esc_html_e( 'Görüntüle', 'scriptraf-forms' ); ?></button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		$links = paginate_links(
			array(
				'base'      => add_query_arg( 'paged', '%#%' ),
				'format'    => '',
				'current'   => $paged,
				'total'     => (int) ceil( $total / SRF_PER_PAGE ),
				'prev_text' => '‹',
				'next_text' => '›',
			)
		);
		if ( $links ) {
			echo '<nav class="srf-pagination">' . wp_kses_post( $links ) . '</nav>';
		}
	endif;
	?>

	<dialog class="srf-dialog" id="srf-entry" aria-labelledby="srf-entry-title">
		<div class="srf-dialog__head">
			<h2 id="srf-entry-title"><?php esc_html_e( 'Gönderim', 'scriptraf-forms' ); ?> <span class="srf-muted" data-srf-date></span></h2>
			<button type="button" class="srf-dialog__close" data-srf-close aria-label="<?php esc_attr_e( 'Kapat', 'scriptraf-forms' ); ?>">×</button>
		</div>
		<table class="srf-detail" data-srf-rows></table>
		<form class="srf-dialog__foot" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-srf-confirm="<?php esc_attr_e( 'Bu gönderim kalıcı olarak silinecek. Emin misiniz?', 'scriptraf-forms' ); ?>">
			<input type="hidden" name="action" value="srf_delete_entry">
			<input type="hidden" name="entry" value="" data-srf-entry-id>
			<input type="hidden" name="redirect" value="<?php echo esc_attr( add_query_arg( array() ) ); ?>">
			<?php wp_nonce_field( 'srf_delete_entry' ); ?>
			<button class="button srf-danger"><?php esc_html_e( 'Gönderimi sil', 'scriptraf-forms' ); ?></button>
			<button type="button" class="button button-primary" data-srf-close><?php esc_html_e( 'Kapat', 'scriptraf-forms' ); ?></button>
		</form>
	</dialog>
	</div>
	<?php
}

/**
 * Henüz form yokken gösterilen kutu.
 */
function srf_empty_state() {
	echo '<div class="srf-card srf-empty"><h2>' . esc_html__( 'Henüz form yok', 'scriptraf-forms' ) . '</h2><p>' . esc_html__( 'İlk formunuzu oluşturup kısa koduyla sayfaya ekleyin.', 'scriptraf-forms' ) . '</p>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=srf-edit' ) ) . '">' . esc_html__( 'Form ekle', 'scriptraf-forms' ) . '</a>';
	}
	echo '</div>';
}

/**
 * Formlar: tanım listesi.
 */
function srf_page_forms() {
	$forms  = srf_forms();
	$counts = srf_counts();
	echo '<div class="wrap srf-page">';
	srf_page_head(
		__( 'Formlar', 'scriptraf-forms' ),
		__( 'Her formu kısa koduyla sayfaya ya da modüle ekleyin.', 'scriptraf-forms' ),
		'<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=srf-edit' ) ) . '">' . esc_html__( 'Form ekle', 'scriptraf-forms' ) . '</a>'
	);
	if ( ! $forms ) {
		srf_empty_state();
		echo '</div>';
		return;
	}
	?>
	<div class="srf-card srf-card--flush">
		<table class="srf-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Form', 'scriptraf-forms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Kısa kod', 'scriptraf-forms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Bildirim adresi', 'scriptraf-forms' ); ?></th>
					<th scope="col" class="srf-col-num"><?php esc_html_e( 'Gönderim', 'scriptraf-forms' ); ?></th>
					<th scope="col" class="srf-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'İşlemler', 'scriptraf-forms' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $forms as $form ) :
					$count = (int) ( $counts[ $form->id ] ?? 0 );
					?>
					<tr>
						<td><a class="srf-strong" href="<?php echo esc_url( admin_url( 'admin.php?page=srf-edit&id=' . $form->id ) ); ?>"><?php echo esc_html( $form->title ); ?></a><?php do_action( 'scriptraf/forms/row', $form ); ?></td>
						<td><button type="button" class="srf-code" data-srf-copy-text>[sr_form id="<?php echo esc_html( $form->id ); ?>"]</button></td>
						<td><?php echo '' !== $form->recipients ? esc_html( $form->recipients ) : '<span class="srf-muted">' . esc_html__( 'Genel ayar', 'scriptraf-forms' ) . '</span>'; ?></td>
						<td class="srf-col-num"><a class="srf-badge" href="<?php echo esc_url( admin_url( 'admin.php?page=srf-entries&form=' . $form->id ) ); ?>"><?php echo esc_html( number_format_i18n( $count ) ); ?></a></td>
						<td class="srf-col-actions">
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=srf-entries&form=' . $form->id ) ); ?>"><?php esc_html_e( 'Gönderimler', 'scriptraf-forms' ); ?></a>
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=srf-edit&id=' . $form->id ) ); ?>"><?php esc_html_e( 'Düzenle', 'scriptraf-forms' ); ?></a>
							<?php /* translators: %d: gönderim sayısı */ ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-srf-confirm="<?php echo esc_attr( sprintf( __( 'Form ve %d gönderimi kalıcı olarak silinecek. Gönderimleri saklamak istiyorsanız önce dışa aktarın. Emin misiniz?', 'scriptraf-forms' ), $count ) ); ?>">
								<input type="hidden" name="action" value="srf_delete_form">
								<input type="hidden" name="id" value="<?php echo esc_attr( $form->id ); ?>">
								<?php wp_nonce_field( 'srf_delete_form_' . $form->id ); ?>
								<button class="button button-small srf-danger"><?php esc_html_e( 'Sil', 'scriptraf-forms' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	</div>
	<?php
}

/**
 * Form ekle / düzenle: Genel, Yönetici maili, Teşekkür maili sekmeleri.
 */
function srf_page_edit() {
	$form = srf_get_form( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$val  = function ( $key, $default = '' ) use ( $form ) {
		return $form && '' !== (string) $form->$key ? $form->$key : $default;
	};
	$tokens = '<code>{{form_name}}</code> <code>{{site_name}}</code> <code>{{date}}</code> <code>{{logo}}</code> <code>{{fields}}</code> <code>{{field.alan_adi}}</code> <code>{{year}}</code>';

	echo '<div class="wrap srf-page">';
	echo '<a class="srf-back" href="' . esc_url( admin_url( 'admin.php?page=srf-forms' ) ) . '">← ' . esc_html__( 'Formlar', 'scriptraf-forms' ) . '</a>';
	srf_page_head(
		$form ? __( 'Formu düzenle', 'scriptraf-forms' ) : __( 'Yeni form', 'scriptraf-forms' ),
		__( 'Formun HTML kodunu yapıştırın; gönderim, güvenlik alanları ve mesaj kutusu kısa kod basılırken otomatik eklenir. Zorunlu alanlara <code>required</code>, e-posta alanına <code>type="email"</code> verin.', 'scriptraf-forms' )
	);
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Hesabınızın HTML kaydetme yetkisi yok; formu ancak bu yetkiye sahip bir yönetici kaydedebilir.', 'scriptraf-forms' ) . '</p></div>';
	}
	?>
	<form class="srf-builder" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="srf_save_form">
		<input type="hidden" name="id" value="<?php echo esc_attr( $form ? $form->id : 0 ); ?>">
		<?php wp_nonce_field( 'srf_save_form' ); ?>

		<div class="srf-tabs" role="tablist">
			<button type="button" class="srf-tab is-active" role="tab" aria-selected="true" aria-controls="srf-tab-general"><?php esc_html_e( 'Genel', 'scriptraf-forms' ); ?></button>
			<button type="button" class="srf-tab" role="tab" aria-selected="false" aria-controls="srf-tab-admin"><?php esc_html_e( 'Yönetici maili', 'scriptraf-forms' ); ?></button>
			<button type="button" class="srf-tab" role="tab" aria-selected="false" aria-controls="srf-tab-thanks"><?php esc_html_e( 'Teşekkür maili', 'scriptraf-forms' ); ?></button>
		</div>

		<div class="srf-panel is-active" id="srf-tab-general" role="tabpanel">
			<div class="srf-grid">
				<div class="srf-card">
					<div class="srf-field">
						<label class="srf-label" for="srf-title"><?php esc_html_e( 'Form adı', 'scriptraf-forms' ); ?></label>
						<input class="srf-input" id="srf-title" name="title" value="<?php echo esc_attr( $val( 'title' ) ); ?>" placeholder="<?php esc_attr_e( 'Örn. İletişim formu', 'scriptraf-forms' ); ?>" required>
						<p class="srf-hint"><?php esc_html_e( 'Panelde ve maillerde görünür.', 'scriptraf-forms' ); ?></p>
					</div>
					<div class="srf-field">
						<label class="srf-label" for="srf-html"><?php esc_html_e( 'Form HTML kodu', 'scriptraf-forms' ); ?></label>
						<textarea class="srf-input srf-code-input" id="srf-html" name="form_html" rows="24" data-srf-code><?php echo esc_textarea( $val( 'form_html' ) ); ?></textarea>
						<p class="srf-hint"><?php esc_html_e( 'Alan etiketleri sırasıyla data-label, <label>, placeholder ya da alan adından alınır. Dosya alanları kaydedilmez.', 'scriptraf-forms' ); ?></p>
					</div>
				</div>
				<div class="srf-side">
					<div class="srf-card">
						<h2 class="srf-card-title"><?php esc_html_e( 'E-posta', 'scriptraf-forms' ); ?></h2>
						<div class="srf-field">
							<label class="srf-label" for="srf-recipients"><?php esc_html_e( 'Bildirim adresi', 'scriptraf-forms' ); ?></label>
							<input class="srf-input" id="srf-recipients" name="recipients" value="<?php echo esc_attr( $val( 'recipients' ) ); ?>" placeholder="<?php echo esc_attr( srf_settings()['recipients'] ); ?>">
							<p class="srf-hint"><?php esc_html_e( 'Boşsa genel ayardaki adres kullanılır. Birden çok adresi virgülle ayırın.', 'scriptraf-forms' ); ?></p>
						</div>
						<label class="srf-check">
							<input type="checkbox" name="send_autoreply" value="1" <?php checked( ! $form || (int) $form->send_autoreply ); ?>>
							<?php esc_html_e( 'Dolduran kişiye teşekkür maili gönder', 'scriptraf-forms' ); ?>
						</label>
						<p class="srf-hint"><?php esc_html_e( 'Formda e-posta alanı (type="email") varsa gider.', 'scriptraf-forms' ); ?></p>
					</div>
					<div class="srf-card">
						<h2 class="srf-card-title"><?php esc_html_e( 'Başarı mesajı', 'scriptraf-forms' ); ?></h2>
						<textarea class="srf-input" name="success_message" rows="3" placeholder="<?php esc_attr_e( 'Teşekkürler, mesajınız bize ulaştı.', 'scriptraf-forms' ); ?>"><?php echo esc_textarea( $val( 'success_message' ) ); ?></textarea>
						<p class="srf-hint"><?php esc_html_e( 'Gönderimden sonra formun altında görünür.', 'scriptraf-forms' ); ?></p>
					</div>
					<?php if ( $form ) : ?>
						<div class="srf-card">
							<h2 class="srf-card-title"><?php esc_html_e( 'Kısa kod', 'scriptraf-forms' ); ?></h2>
							<button type="button" class="srf-code" data-srf-copy-text>[sr_form id="<?php echo esc_html( $form->id ); ?>"]</button>
							<p class="srf-hint"><?php esc_html_e( 'Tıklayınca kopyalanır.', 'scriptraf-forms' ); ?></p>
						</div>
						<?php do_action( 'scriptraf/forms/edit_side', $form ); ?>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php
		foreach (
			array(
				'admin'  => array( 'mail_subject', 'mail_body', srf_default_mail_body(), __( 'Konu', 'scriptraf-forms' ), __( 'Yeni form kaydı: {{form_name}}', 'scriptraf-forms' ) ),
				'thanks' => array( 'autoreply_subject', 'autoreply_body', srf_default_autoreply_body(), __( 'Konu', 'scriptraf-forms' ), __( '{{site_name}} | Mesajınızı aldık', 'scriptraf-forms' ) ),
			) as $tab => list( $subject_key, $body_key, $default, $subject_label, $subject_placeholder )
		) :
			?>
			<div class="srf-panel" id="srf-tab-<?php echo esc_attr( $tab ); ?>" role="tabpanel" hidden>
				<div class="srf-card">
					<p class="srf-hint srf-tokens"><?php esc_html_e( 'Kullanılabilir alanlar (tıklayınca kopyalanır):', 'scriptraf-forms' ); ?> <?php echo wp_kses_post( $tokens ); ?></p>
					<div class="srf-field">
						<label class="srf-label" for="srf-<?php echo esc_attr( $subject_key ); ?>"><?php echo esc_html( $subject_label ); ?></label>
						<input class="srf-input" id="srf-<?php echo esc_attr( $subject_key ); ?>" name="<?php echo esc_attr( $subject_key ); ?>" value="<?php echo esc_attr( $val( $subject_key ) ); ?>" placeholder="<?php echo esc_attr( $subject_placeholder ); ?>">
					</div>
					<div class="srf-mail">
						<div>
							<div class="srf-label"><?php esc_html_e( 'Şablon (HTML)', 'scriptraf-forms' ); ?></div>
							<textarea class="srf-input srf-code-input" name="<?php echo esc_attr( $body_key ); ?>" rows="24" data-srf-code data-srf-preview="srf-preview-<?php echo esc_attr( $tab ); ?>" aria-label="<?php esc_attr_e( 'Şablon', 'scriptraf-forms' ); ?>"><?php echo esc_textarea( $val( $body_key, $default ) ); ?></textarea>
						</div>
						<div>
							<div class="srf-label"><?php esc_html_e( 'Önizleme', 'scriptraf-forms' ); ?></div>
							<iframe class="srf-preview" id="srf-preview-<?php echo esc_attr( $tab ); ?>" sandbox title="<?php esc_attr_e( 'Mail önizlemesi', 'scriptraf-forms' ); ?>"></iframe>
						</div>
					</div>
				</div>
			</div>
		<?php endforeach; ?>

		<div class="srf-actions">
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=srf-forms' ) ); ?>"><?php esc_html_e( 'Vazgeç', 'scriptraf-forms' ); ?></a>
			<button class="button button-primary button-hero"><?php echo $form ? esc_html__( 'Değişiklikleri kaydet', 'scriptraf-forms' ) : esc_html__( 'Formu oluştur', 'scriptraf-forms' ); ?></button>
		</div>
	</form>
	</div>
	<?php
}

/**
 * Ayarlar: genel bildirim adresi, mail logosu, spam sınırları.
 */
function srf_page_settings() {
	$s    = srf_settings();
	$logo = $s['logo'] ? wp_get_attachment_image_url( (int) $s['logo'], 'medium' ) : '';
	echo '<div class="wrap srf-page">';
	srf_page_head( __( 'Form ayarları', 'scriptraf-forms' ), __( 'Tüm formlar için geçerlidir. Gönderen adresi E-posta (SMTP) ayarından gelir.', 'scriptraf-forms' ) );
	?>
	<form class="srf-card srf-settings" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="srf_save_settings">
		<?php wp_nonce_field( 'srf_save_settings' ); ?>
		<div class="srf-field">
			<label class="srf-label" for="srf-s-recipients"><?php esc_html_e( 'Bildirim adresi', 'scriptraf-forms' ); ?></label>
			<input class="srf-input" id="srf-s-recipients" name="recipients" value="<?php echo esc_attr( $s['recipients'] ); ?>" required>
			<p class="srf-hint"><?php esc_html_e( 'Kendi adresi olmayan formların bildirimleri buraya gider. Birden çok adresi virgülle ayırın.', 'scriptraf-forms' ); ?></p>
		</div>
		<div class="srf-field">
			<span class="srf-label"><?php esc_html_e( 'Mail logosu', 'scriptraf-forms' ); ?></span>
			<div class="srf-logo" data-srf-media>
				<input type="hidden" name="logo" value="<?php echo esc_attr( (int) $s['logo'] ); ?>">
				<img src="<?php echo esc_url( $logo ); ?>" alt="" <?php echo $logo ? '' : 'hidden'; ?>>
				<button type="button" class="button" data-srf-media-pick><?php esc_html_e( 'Görsel seç', 'scriptraf-forms' ); ?></button>
				<button type="button" class="button-link srf-danger-link" data-srf-media-clear <?php echo $logo ? '' : 'hidden'; ?>><?php esc_html_e( 'Kaldır', 'scriptraf-forms' ); ?></button>
			</div>
			<p class="srf-hint"><?php esc_html_e( 'Şablondaki {{logo}} yerine basılır. Seçilmezse site simgesi kullanılır.', 'scriptraf-forms' ); ?></p>
		</div>
		<div class="srf-field">
			<label class="srf-label" for="srf-s-rate"><?php esc_html_e( 'Hız sınırı', 'scriptraf-forms' ); ?></label>
			<?php /* translators: %s: sayı kutusu */ ?>
			<p class="srf-inline"><?php printf( esc_html__( 'Aynı kişi aynı formu 10 dakikada en fazla %s kez gönderebilir.', 'scriptraf-forms' ), '<input class="srf-input srf-input--num" id="srf-s-rate" type="number" name="rate_limit" min="1" max="100" value="' . esc_attr( $s['rate_limit'] ) . '">' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		</div>
		<div class="srf-field">
			<label class="srf-label" for="srf-s-min"><?php esc_html_e( 'En kısa doldurma süresi', 'scriptraf-forms' ); ?></label>
			<?php /* translators: %s: sayı kutusu */ ?>
			<p class="srf-inline"><?php printf( esc_html__( 'Sayfa açıldıktan sonra %s saniyeden hızlı gönderimler bot sayılır ve sessizce yok sayılır.', 'scriptraf-forms' ), '<input class="srf-input srf-input--num" id="srf-s-min" type="number" name="min_seconds" min="0" max="60" value="' . esc_attr( $s['min_seconds'] ) . '">' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		</div>
		<div class="srf-actions srf-actions--start"><button class="button button-primary"><?php esc_html_e( 'Ayarları kaydet', 'scriptraf-forms' ); ?></button></div>
	</form>
	</div>
	<?php
}

/**
 * Virgüllü adres listesini temizler; geçersizler atılır.
 *
 * @param string $raw Ham liste.
 * @return string
 */
function srf_sanitize_emails( $raw ) {
	return implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', (string) $raw ) ), 'is_email' ) );
}

/**
 * Panele bildirimle dönüş.
 *
 * @param string $url Hedef.
 * @param string $msg Bildirim anahtarı.
 */
function srf_back( $url, $msg ) {
	wp_safe_redirect( add_query_arg( 'srf_msg', $msg, $url ) );
	exit;
}

add_action(
	'admin_post_srf_save_form',
	function () {
		check_admin_referer( 'srf_save_form' );
		// Form ve mail şablonu ham HTML olarak saklanır; bu yüzden HTML kaydetme yetkisi şart.
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'unfiltered_html' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-forms' ), 403 );
		}
		global $wpdb;
		$id   = absint( $_POST['id'] ?? 0 );
		$text = fn( $key ) => sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) );
		$raw  = fn( $key ) => trim( wp_unslash( $_POST[ $key ] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- yetkili kullanıcının HTML'i.
		$data = array(
			'title'             => '' !== $text( 'title' ) ? $text( 'title' ) : __( 'Adsız form', 'scriptraf-forms' ),
			'form_html'         => $raw( 'form_html' ),
			'success_message'   => sanitize_textarea_field( wp_unslash( $_POST['success_message'] ?? '' ) ),
			'recipients'        => srf_sanitize_emails( wp_unslash( $_POST['recipients'] ?? '' ) ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			'mail_subject'      => $text( 'mail_subject' ),
			// Varsayılandan farkı yoksa boş saklanır; varsayılan şablon güncellenince form da güncel kalır.
			'mail_body'         => srf_default_mail_body() === $raw( 'mail_body' ) ? '' : $raw( 'mail_body' ),
			'send_autoreply'    => empty( $_POST['send_autoreply'] ) ? 0 : 1,
			'autoreply_subject' => $text( 'autoreply_subject' ),
			'autoreply_body'    => srf_default_autoreply_body() === $raw( 'autoreply_body' ) ? '' : $raw( 'autoreply_body' ),
			'updated_at'        => current_time( 'mysql' ),
		);
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $id && srf_get_form( $id ) ) {
			$wpdb->update( $wpdb->prefix . 'sr_forms', $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $wpdb->prefix . 'sr_forms', $data + array( 'created_at' => $data['updated_at'] ) );
			$id = (int) $wpdb->insert_id;
		}
		// phpcs:enable
		do_action( 'scriptraf/forms/saved', $id ); // Sayfa önbelleği temizlensin (form sayfalarda görünür).
		srf_back( admin_url( 'admin.php?page=srf-edit&id=' . $id ), 'saved' );
	}
);

/**
 * Formun kopyası. Boş (varsayılan) mail şablonları kopyada açık yazılır ki kopya ayrıca düzenlenebilsin.
 *
 * @param int $id Kaynak form.
 * @return int Yeni form; olmazsa 0.
 */
function srf_copy_form( $id ) {
	global $wpdb;
	$row = (array) srf_get_form( $id );
	if ( ! $row ) {
		return 0;
	}
	unset( $row['id'] );
	$row['autoreply_body'] = '' !== $row['autoreply_body'] ? $row['autoreply_body'] : srf_default_autoreply_body();
	$row['created_at']     = current_time( 'mysql' );
	$row['updated_at']     = $row['created_at'];

	return $wpdb->insert( $wpdb->prefix . 'sr_forms', $row ) ? (int) $wpdb->insert_id : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

add_action(
	'admin_post_srf_delete_form',
	function () {
		$id = absint( $_POST['id'] ?? 0 );
		check_admin_referer( 'srf_delete_form_' . $id );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-forms' ), 403 );
		}
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $wpdb->prefix . 'sr_form_entries', array( 'form_id' => $id ) );
		$wpdb->delete( $wpdb->prefix . 'sr_forms', array( 'id' => $id ) );
		// phpcs:enable
		do_action( 'scriptraf/forms/deleted', $id );
		srf_back( admin_url( 'admin.php?page=srf-forms' ), 'deleted' );
	}
);

add_action(
	'admin_post_srf_delete_entry',
	function () {
		check_admin_referer( 'srf_delete_entry' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-forms' ), 403 );
		}
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'sr_form_entries', array( 'id' => absint( $_POST['entry'] ?? 0 ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect'] ?? '' ) ), admin_url( 'admin.php?page=srf-entries' ) );
		srf_back( remove_query_arg( 'srf_msg', $back ), 'entry_deleted' );
	}
);

add_action(
	'admin_post_srf_save_settings',
	function () {
		check_admin_referer( 'srf_save_settings' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-forms' ), 403 );
		}
		$recipients = srf_sanitize_emails( wp_unslash( $_POST['recipients'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_option(
			'srf_settings',
			array(
				'recipients'  => '' !== $recipients ? $recipients : 'info@scriptraf.com',
				'logo'        => absint( $_POST['logo'] ?? 0 ),
				'rate_limit'  => min( 100, max( 1, absint( $_POST['rate_limit'] ?? 5 ) ) ),
				'min_seconds' => min( 60, absint( $_POST['min_seconds'] ?? 3 ) ),
			),
			false
		);
		srf_back( admin_url( 'admin.php?page=srf-settings' ), 'settings_saved' );
	}
);
