<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AM_Shortcode {
	public function __construct() {
		add_shortcode( 'lista_autoridades_municipais', array( $this, 'render' ) );
	}

	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'categoria_id'   => 0,
				'busca'          => '',
				'apenas_ativos'  => 'yes',
				'mostrar_foto'   => 'no',
				'titulo'         => 'Lista de Autoridades Municipais',
			),
			$atts,
			'lista_autoridades_municipais'
		);

		$items = AM_Database::get_frontend_listing(
			array(
				'category_id' => absint( $atts['categoria_id'] ),
				'search'      => sanitize_text_field( $atts['busca'] ),
				'active_only' => 'no' !== strtolower( $atts['apenas_ativos'] ),
			)
		);

		$items = array_values(
			array_filter(
				$items,
				static function ( $item ) {
					return ! empty( $item->person_id ) && ! empty( $item->person_name );
				}
			)
		);

		if ( empty( $items ) ) {
			return '<p>Nenhuma autoridade encontrada.</p>';
		}

		$show_photo = 'yes' === strtolower( $atts['mostrar_foto'] );
		$instance   = 'am-table-' . wp_rand( 1000, 999999 );

		// Group items by category.
		$categories = array();
		foreach ( $items as $item ) {
			$cat_id = $item->category_id;
			if ( ! isset( $categories[ $cat_id ] ) ) {
				$categories[ $cat_id ] = array(
					'name'  => $item->category_name,
					'color' => self::get_category_color( count( $categories ) ),
					'items' => array(),
				);
			}
			$categories[ $cat_id ]['items'][] = $item;
		}

		ob_start();
		?>
		<div class="am-authorities-table-wrap" id="<?php echo esc_attr( $instance ); ?>">
			<style>
				#<?php echo esc_html( $instance ); ?>{display:grid;gap:16px}
				#<?php echo esc_html( $instance ); ?> .am-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
				#<?php echo esc_html( $instance ); ?> .am-title{margin:0;font-size:1.6rem;line-height:1.2}
				#<?php echo esc_html( $instance ); ?> .am-actions{display:flex;gap:10px;flex-wrap:wrap}
				#<?php echo esc_html( $instance ); ?> .am-button{appearance:none;border:0;border-radius:10px;padding:10px 14px;font-weight:600;cursor:pointer;background:#0f766e;color:#fff}
				#<?php echo esc_html( $instance ); ?> .am-button:hover{background:#115e59}
				#<?php echo esc_html( $instance ); ?> .am-table-box{overflow:auto;border:1px solid #d7dee3;border-radius:16px;background:#fff}
				#<?php echo esc_html( $instance ); ?> table{width:100%;border-collapse:collapse;min-width:900px}
				#<?php echo esc_html( $instance ); ?> thead th{background:#f1f5f9;color:#0f172a;text-align:left;font-size:.95rem;padding:14px 16px;border-bottom:1px solid #d7dee3;white-space:nowrap}
				#<?php echo esc_html( $instance ); ?> tbody td{padding:14px 16px;border-bottom:1px solid #e5e7eb;vertical-align:top;color:#1f2937}
				#<?php echo esc_html( $instance ); ?> tbody tr:nth-child(even){background:#fcfcfd}
				#<?php echo esc_html( $instance ); ?> .am-person{display:flex;align-items:center;gap:10px}
				#<?php echo esc_html( $instance ); ?> .am-photo img{width:48px;height:48px;object-fit:cover;border-radius:999px;display:block}
				#<?php echo esc_html( $instance ); ?> .am-muted{color:#64748b;font-size:.92rem}
				#<?php echo esc_html( $instance ); ?> .am-category-section{margin-bottom:24px;border:1px solid #d7dee3;border-radius:16px;overflow:hidden;background:#fff}
				#<?php echo esc_html( $instance ); ?> .am-category-header{display:flex;align-items:center;gap:12px;padding:14px 20px;font-size:1.1rem;font-weight:700;color:#fff}
				#<?php echo esc_html( $instance ); ?> .am-category-header .am-cat-count{margin-left:auto;font-size:.8rem;opacity:.8;font-weight:400}
				#<?php echo esc_html( $instance ); ?> .am-category-section table{border:0;min-width:900px}
				#<?php echo esc_html( $instance ); ?> .am-category-section tbody td{border-bottom:1px solid #e5e7eb}
				#<?php echo esc_html( $instance ); ?> .am-category-section tbody tr:last-child td{border-bottom:0}
				#<?php echo esc_html( $instance ); ?> .am-filter-bar{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:4px}
				#<?php echo esc_html( $instance ); ?> .am-filter-btn{appearance:none;border:2px solid #d7dee3;border-radius:999px;padding:8px 16px;font-size:.88rem;font-weight:600;cursor:pointer;background:#fff;color:#334155;transition:all .15s}
				#<?php echo esc_html( $instance ); ?> .am-filter-btn:hover{border-color:#94a3b8;background:#f8fafc}
				#<?php echo esc_html( $instance ); ?> .am-filter-btn[data-am-all]{border-color:#0f766e;color:#0f766e}
				#<?php echo esc_html( $instance ); ?> .am-filter-btn[data-am-all].is-active{background:#0f766e;color:#fff;border-color:#0f766e}
				#<?php echo esc_html( $instance ); ?> .am-filter-btn.is-active:not([data-am-all]){background:var(--am-color);color:#fff;border-color:var(--am-color)}
			</style>

			<div class="am-toolbar">
				<h2 class="am-title"><?php echo esc_html( $atts['titulo'] ); ?></h2>
				<div class="am-actions">
					<button type="button" class="am-button" data-am-export="csv">Exportar CSV</button>
					<button type="button" class="am-button" data-am-export="print">Imprimir</button>
				</div>
			</div>

			<div class="am-filter-bar">
				<button type="button" class="am-filter-btn is-active" data-am-all="1">Todas</button>
				<?php foreach ( $categories as $cat_id => $cat ) : ?>
					<button type="button" class="am-filter-btn" data-am-cat="<?php echo esc_attr( $cat_id ); ?>" style="--am-color:<?php echo esc_attr( $cat['color'] ); ?>"><?php echo esc_html( $cat['name'] ); ?></button>
				<?php endforeach; ?>
			</div>

			<?php foreach ( $categories as $cat_id => $cat ) : ?>
				<div class="am-category-section" data-am-cat="<?php echo esc_attr( $cat_id ); ?>">
					<div class="am-category-header" style="background:<?php echo esc_attr( $cat['color'] ); ?>">
						<?php echo esc_html( $cat['name'] ); ?>
						<span class="am-cat-count"><?php echo count( $cat['items'] ); ?> autoridade(s)</span>
					</div>
					<table>
						<thead>
							<tr>
								<th>Instituicao</th>
								<th>Cargo</th>
								<th>Autoridade</th>
								<th>Contato</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $cat['items'] as $item ) : ?>
								<tr>
									<td><?php echo esc_html( $item->institution_name ); ?></td>
									<td><?php echo esc_html( $item->position_title ); ?></td>
									<td>
										<div class="am-person">
											<?php if ( $show_photo && ! empty( $item->photo_id ) ) : ?>
												<div class="am-photo">
													<img src="<?php echo esc_url( wp_get_attachment_image_url( $item->photo_id, 'thumbnail' ) ); ?>" alt="" style="width:48px;height:48px;object-fit:cover;object-position:<?php echo isset( $item->photo_focus_x ) ? esc_attr( absint( $item->photo_focus_x ) ) : 50; ?>% <?php echo isset( $item->photo_focus_y ) ? esc_attr( absint( $item->photo_focus_y ) ) : 50; ?>%;border-radius:999px;display:block;">
												</div>
											<?php endif; ?>
											<div><?php echo esc_html( $item->person_name ); ?></div>
										</div>
									</td>
									<td>
										<?php if ( ! empty( $item->phone ) ) : ?>
											<div><?php echo esc_html( $item->phone ); ?></div>
										<?php endif; ?>
										<?php if ( ! empty( $item->email ) ) : ?>
											<div><a href="mailto:<?php echo esc_attr( $item->email ); ?>"><?php echo esc_html( $item->email ); ?></a></div>
										<?php endif; ?>
										<?php if ( empty( $item->phone ) && empty( $item->email ) ) : ?>
											<span class="am-muted">Nao informado</span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>

			<script>
				(function() {
					const root = document.getElementById('<?php echo esc_js( $instance ); ?>');
					if (!root) {
						return;
					}

					const sections = root.querySelectorAll('.am-category-section');
					const filterBtns = root.querySelectorAll('.am-filter-btn');

					function activateFilter(activeBtn) {
						filterBtns.forEach(function(b) { b.classList.remove('is-active'); });
						activeBtn.classList.add('is-active');

						if (activeBtn.dataset.amAll) {
							sections.forEach(function(s) { s.style.display = ''; });
							return;
						}

						const target = activeBtn.dataset.amCat;
						sections.forEach(function(s) {
							s.style.display = s.dataset.amCat === target ? '' : 'none';
						});
					}

					filterBtns.forEach(function(btn) {
						btn.addEventListener('click', function() {
							activateFilter(btn);
						});
					});

					// CSV export
					const csvButton = root.querySelector('[data-am-export="csv"]');
					if (csvButton) {
						csvButton.addEventListener('click', function() {
							const allTables = root.querySelectorAll('.am-category-section table');
							const rows = [];
							rows.push('"categoria";"instituicao";"cargo";"autoridade";"telefone";"email"');
							allTables.forEach(function(table) {
								const header = table.closest('.am-category-section').querySelector('.am-category-header');
								const catName = header ? header.childNodes[0].textContent.trim() : '';
								const dataRows = Array.from(table.querySelectorAll('tbody tr'));
								dataRows.forEach(function(row) {
									const cells = row.querySelectorAll('td');
									if (cells.length >= 4) {
										const inst = cells[0].innerText.trim();
										const cargo = cells[1].innerText.trim();
										const nome = cells[2].innerText.trim();
										const contato = cells[3].innerText.trim();
										rows.push('"' + catName + '";"' + inst + '";"' + cargo + '";"' + nome + '";"' + contato + '"');
									}
								});
							});
							const blob = new Blob(["\uFEFF" + rows.join("\n")], { type: 'text/csv;charset=utf-8;' });
							const url = URL.createObjectURL(blob);
							const link = document.createElement('a');
							link.href = url;
							link.download = 'autoridades-municipais.csv';
							document.body.appendChild(link);
							link.click();
							document.body.removeChild(link);
							URL.revokeObjectURL(url);
						});
					}

					// Print export
					const printButton = root.querySelector('[data-am-export="print"]');
					if (printButton) {
						printButton.addEventListener('click', function() {
							const printWindow = window.open('', '_blank', 'width=1024,height=768');
							if (!printWindow) {
								return;
							}

							const sectionsHtml = [];
							root.querySelectorAll('.am-category-section').forEach(function(section) {
								if (section.style.display !== 'none') {
									const header = section.querySelector('.am-category-header');
									const catName = header ? header.childNodes[0].textContent.trim() : '';
									const tableHtml = section.querySelector('table').outerHTML;
									sectionsHtml.push('<h2 style="margin:20px 0 8px;font-size:18px;">' + catName + '</h2>' + tableHtml);
								}
							});

							const titleHtml = root.querySelector('.am-title') ? root.querySelector('.am-title').textContent : 'Lista de Autoridades Municipais';

							printWindow.document.open();
							printWindow.document.write(
								'<!doctype html>' +
								'<html lang="pt-BR">' +
								'<head>' +
								'<meta charset="utf-8">' +
								'<title>' + titleHtml + '</title>' +
								'<style>' +
								'body{font-family:Arial,sans-serif;margin:24px;color:#111827;}' +
								'h1{margin:0 0 16px;font-size:24px;}' +
								'table{width:100%;border-collapse:collapse;margin-bottom:20px;}' +
								'thead th{background:#f1f5f9;text-align:left;padding:12px;border:1px solid #cbd5e1;font-size:14px;}' +
								'tbody td{padding:12px;border:1px solid #cbd5e1;vertical-align:top;font-size:13px;}' +
								'.am-person{display:flex;align-items:center;gap:10px;}' +
								'.am-photo img{width:42px;height:42px;object-fit:cover;border-radius:999px;display:block;}' +
								'a{color:#111827;text-decoration:none;}' +
								'.am-muted{color:#6b7280;}' +
								'@page{size:auto;margin:12mm;}' +
								'</style>' +
								'</head>' +
								'<body>' +
								'<h1>' + titleHtml + '</h1>' +
								sectionsHtml.join('') +
								'</body>' +
								'</html>'
							);
							printWindow.document.close();
							printWindow.focus();
							printWindow.print();
							printWindow.close();
						});
					}
				})();
			</script>
		</div>
		<?php

		return ob_get_clean();
	}

	private static function get_category_color( $index ) {
		$palette = array(
			'#0f766e', // teal
			'#7c3aed', // violet
			'#dc2626', // red
			'#2563eb', // blue
			'#d97706', // amber
			'#059669', // emerald
			'#db2777', // pink
			'#0891b2', // cyan
			'#9333ea', // purple
			'#ca8a04', // yellow
		);
		return $palette[ $index % count( $palette ) ];
	}
}
