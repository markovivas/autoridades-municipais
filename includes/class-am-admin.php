<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AM_Admin {
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menu() {
		add_menu_page(
			'Autoridades Municipais',
			'Autoridades',
			'manage_options',
			'am-dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-id-alt',
			25
		);

		add_submenu_page( 'am-dashboard', 'Visao Geral', 'Visao Geral', 'manage_options', 'am-dashboard', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'am-dashboard', 'Categorias', 'Categorias', 'manage_options', 'am-categories', array( $this, 'render_categories' ) );
		add_submenu_page( 'am-dashboard', 'Instituicoes', 'Instituicoes', 'manage_options', 'am-institutions', array( $this, 'render_institutions' ) );
		add_submenu_page( 'am-dashboard', 'Cargos', 'Cargos', 'manage_options', 'am-positions', array( $this, 'render_positions' ) );
		add_submenu_page( 'am-dashboard', 'Autoridades', 'Autoridades', 'manage_options', 'am-people', array( $this, 'render_people' ) );
	}

	public function handle_actions() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$this->handle_csv_tools();

		$entity = isset( $_REQUEST['am_entity'] ) ? sanitize_key( wp_unslash( $_REQUEST['am_entity'] ) ) : '';
		$action = isset( $_REQUEST['am_action'] ) ? sanitize_key( wp_unslash( $_REQUEST['am_action'] ) ) : '';

		if ( empty( $entity ) || empty( $action ) ) {
			return;
		}

		check_admin_referer( 'am_' . $entity . '_' . $action );

		switch ( $entity ) {
			case 'category':
				$this->handle_category_action( $action );
				break;
			case 'institution':
				$this->handle_institution_action( $action );
				break;
			case 'position':
				$this->handle_position_action( $action );
				break;
			case 'person':
				$this->handle_person_action( $action );
				break;
		}
	}

	private function handle_csv_tools() {
		if ( empty( $_REQUEST['am_csv_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_REQUEST['am_csv_action'] ) );

		if ( 'export' === $action ) {
			check_admin_referer( 'am_csv_export' );
			$this->export_csv();
		}

		if ( 'import' === $action ) {
			check_admin_referer( 'am_csv_import' );
			$result = $this->import_csv();

			$this->redirect_with_notice(
				'am-dashboard',
				'imported',
				array(
					'imported_rows' => isset( $result['imported'] ) ? absint( $result['imported'] ) : 0,
					'skipped_rows'  => isset( $result['skipped'] ) ? absint( $result['skipped'] ) : 0,
				)
			);
		}
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'am-' ) ) {
			return;
		}

		wp_enqueue_media();
		add_action( 'admin_head', array( $this, 'render_admin_styles' ) );
	}

	public function render_dashboard() {
		$categories   = AM_Database::get_categories();
		$institutions = AM_Database::get_institutions();
		$positions    = AM_Database::get_positions();
		$people       = AM_Database::get_people();
		?>
		<div class="wrap am-admin-wrap">
			<?php $this->render_page_header( 'Visao Geral', 'Gerencie uma base completa de categorias, instituicoes, cargos e autoridades em um unico painel.' ); ?>
			<div class="am-stats-grid">
				<?php $this->render_stat_card( 'Categorias', count( $categories ) ); ?>
				<?php $this->render_stat_card( 'Instituicoes', count( $institutions ) ); ?>
				<?php $this->render_stat_card( 'Cargos', count( $positions ) ); ?>
				<?php $this->render_stat_card( 'Autoridades', count( $people ) ); ?>
			</div>

			<div class="am-panel">
				<h2>Como usar</h2>
				<div class="am-guide-grid">
					<div class="am-guide-step"><strong>1.</strong> Revise ou cadastre as categorias.</div>
					<div class="am-guide-step"><strong>2.</strong> Vincule instituicoes a cada categoria.</div>
					<div class="am-guide-step"><strong>3.</strong> Cadastre os cargos de cada instituicao.</div>
					<div class="am-guide-step"><strong>4.</strong> Informe a autoridade que ocupa cada cargo, com contato, mandato e observacoes.</div>
					<div class="am-guide-step"><strong>5.</strong> Publique a listagem em qualquer pagina usando o shortcode <code>[lista_autoridades_municipais]</code>.</div>
				</div>
			</div>

			<div class="am-admin-layout" style="margin-top:24px;">
				<div class="am-panel">
					<h2>Exportar CSV</h2>
					<p>Baixe um arquivo com categorias, instituicoes, cargos e autoridades em um formato unico para backup ou migracao.</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=am-dashboard' ) ); ?>">
						<?php wp_nonce_field( 'am_csv_export' ); ?>
						<input type="hidden" name="am_csv_action" value="export">
						<?php submit_button( 'Baixar CSV', 'secondary', 'submit', false ); ?>
					</form>
				</div>

				<div class="am-panel">
					<h2>Importar CSV</h2>
					<p>Envie um arquivo CSV com o mesmo padrao de exportacao. Categorias, instituicoes e cargos sao criados automaticamente quando nao existirem.</p>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin.php?page=am-dashboard' ) ); ?>">
						<?php wp_nonce_field( 'am_csv_import' ); ?>
						<input type="hidden" name="am_csv_action" value="import">
						<p><input type="file" name="am_csv_file" accept=".csv,text/csv" required></p>
						<?php submit_button( 'Importar CSV', 'primary', 'submit', false ); ?>
					</form>
					<p class="description" style="margin-top:14px;">
						Colunas esperadas:
						<code>categoria, instituicao, cargo, autoridade, telefone, email, inicio_mandato, fim_mandato, ativo, observacoes, ordem_categoria, ordem_instituicao, ordem_cargo, ordem_autoridade</code>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_categories() {
		$item = ! empty( $_GET['edit'] ) ? AM_Database::get_category( absint( $_GET['edit'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap am-admin-wrap">
			<?php $this->render_page_header( 'Categorias', 'Organize os grandes grupos da listagem oficial antes de cadastrar instituicoes e cargos.' ); ?>
			<?php $this->render_notice(); ?>
			<div class="am-admin-layout">
				<div class="am-panel am-form-panel">
					<h2><?php echo $item ? 'Editar categoria' : 'Nova categoria'; ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'am_category_save' ); ?>
						<input type="hidden" name="am_entity" value="category">
						<input type="hidden" name="am_action" value="save">
						<input type="hidden" name="id" value="<?php echo $item ? absint( $item->id ) : 0; ?>">
						<table class="form-table am-form-table" role="presentation">
							<tr>
								<th><label for="am-category-name">Nome</label></th>
								<td><input type="text" class="regular-text" id="am-category-name" name="name" value="<?php echo $item ? esc_attr( $item->name ) : ''; ?>" required></td>
							</tr>
							<tr>
								<th><label for="am-category-slug">Slug</label></th>
								<td><input type="text" class="regular-text" id="am-category-slug" name="slug" value="<?php echo $item ? esc_attr( $item->slug ) : ''; ?>"></td>
							</tr>
							<tr>
								<th><label for="am-category-order">Ordem</label></th>
								<td><input type="number" class="small-text" id="am-category-order" name="sort_order" value="<?php echo $item ? absint( $item->sort_order ) : 0; ?>"></td>
							</tr>
						</table>
						<?php submit_button( $item ? 'Atualizar categoria' : 'Salvar categoria' ); ?>
					</form>
				</div>
				<div class="am-panel am-table-panel">
					<div class="am-section-heading">
						<h2>Lista de categorias</h2>
						<span class="am-counter"><?php echo esc_html( count( AM_Database::get_categories() ) ); ?> registros</span>
					</div>
					<?php $this->render_categories_table(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_institutions() {
		$item       = ! empty( $_GET['edit'] ) ? AM_Database::get_institution( absint( $_GET['edit'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$categories = AM_Database::get_categories();
		?>
		<div class="wrap am-admin-wrap">
			<?php $this->render_page_header( 'Instituicoes', 'Associe cada instituicao a uma categoria para estruturar a exibicao publica.' ); ?>
			<?php $this->render_notice(); ?>
			<div class="am-admin-layout">
				<div class="am-panel am-form-panel">
					<h2><?php echo $item ? 'Editar instituicao' : 'Nova instituicao'; ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'am_institution_save' ); ?>
						<input type="hidden" name="am_entity" value="institution">
						<input type="hidden" name="am_action" value="save">
						<input type="hidden" name="id" value="<?php echo $item ? absint( $item->id ) : 0; ?>">
						<table class="form-table am-form-table" role="presentation">
							<tr>
								<th><label for="am-institution-category">Categoria</label></th>
								<td>
									<select id="am-institution-category" name="category_id" required>
										<option value="">Selecione</option>
										<?php foreach ( $categories as $category ) : ?>
											<option value="<?php echo absint( $category->id ); ?>" <?php selected( $item ? $item->category_id : 0, $category->id ); ?>><?php echo esc_html( $category->name ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th><label for="am-institution-name">Nome</label></th>
								<td><input type="text" class="regular-text" id="am-institution-name" name="name" value="<?php echo $item ? esc_attr( $item->name ) : ''; ?>" required></td>
							</tr>
							<tr>
								<th><label for="am-institution-slug">Slug</label></th>
								<td><input type="text" class="regular-text" id="am-institution-slug" name="slug" value="<?php echo $item ? esc_attr( $item->slug ) : ''; ?>"></td>
							</tr>
							<tr>
								<th><label for="am-institution-order">Ordem</label></th>
								<td><input type="number" class="small-text" id="am-institution-order" name="sort_order" value="<?php echo $item ? absint( $item->sort_order ) : 0; ?>"></td>
							</tr>
						</table>
						<?php submit_button( $item ? 'Atualizar instituicao' : 'Salvar instituicao' ); ?>
					</form>
				</div>
				<div class="am-panel am-table-panel">
					<div class="am-section-heading">
						<h2>Lista de instituicoes</h2>
						<span class="am-counter"><?php echo esc_html( count( AM_Database::get_institutions() ) ); ?> registros</span>
					</div>
					<?php $this->render_institutions_table(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_positions() {
		$item         = ! empty( $_GET['edit'] ) ? AM_Database::get_position( absint( $_GET['edit'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$institutions = AM_Database::get_institutions();
		?>
		<div class="wrap am-admin-wrap">
			<?php $this->render_page_header( 'Cargos', 'Defina os cargos oficiais vinculados a cada instituicao cadastrada.' ); ?>
			<?php $this->render_notice(); ?>
			<div class="am-admin-layout">
				<div class="am-panel am-form-panel">
					<h2><?php echo $item ? 'Editar cargo' : 'Novo cargo'; ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'am_position_save' ); ?>
						<input type="hidden" name="am_entity" value="position">
						<input type="hidden" name="am_action" value="save">
						<input type="hidden" name="id" value="<?php echo $item ? absint( $item->id ) : 0; ?>">
						<table class="form-table am-form-table" role="presentation">
							<tr>
								<th><label for="am-position-institution">Instituicao</label></th>
								<td>
									<select id="am-position-institution" name="institution_id" required>
										<option value="">Selecione</option>
										<?php foreach ( $institutions as $institution ) : ?>
											<option value="<?php echo absint( $institution->id ); ?>" <?php selected( $item ? $item->institution_id : 0, $institution->id ); ?>><?php echo esc_html( $institution->name ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th><label for="am-position-title">Cargo</label></th>
								<td><input type="text" class="regular-text" id="am-position-title" name="title" value="<?php echo $item ? esc_attr( $item->title ) : ''; ?>" required></td>
							</tr>
							<tr>
								<th><label for="am-position-order">Ordem</label></th>
								<td><input type="number" class="small-text" id="am-position-order" name="sort_order" value="<?php echo $item ? absint( $item->sort_order ) : 0; ?>"></td>
							</tr>
						</table>
						<?php submit_button( $item ? 'Atualizar cargo' : 'Salvar cargo' ); ?>
					</form>
				</div>
				<div class="am-panel am-table-panel">
					<div class="am-section-heading">
						<h2>Lista de cargos</h2>
						<span class="am-counter"><?php echo esc_html( count( AM_Database::get_positions() ) ); ?> registros</span>
					</div>
					<?php $this->render_positions_table(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_people() {
		$item      = ! empty( $_GET['edit'] ) ? AM_Database::get_person( absint( $_GET['edit'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$positions = AM_Database::get_positions();
		$preview   = $item && ! empty( $item->photo_id ) ? wp_get_attachment_image_url( $item->photo_id, 'thumbnail' ) : '';
		$focus_x   = $item && isset( $item->photo_focus_x ) ? absint( $item->photo_focus_x ) : 50;
		$focus_y   = $item && isset( $item->photo_focus_y ) ? absint( $item->photo_focus_y ) : 50;
		$institution_map = array();
		$position_labels = array();

		foreach ( AM_Database::get_institutions() as $institution ) {
			$institution_map[ $institution->id ] = $institution->name;
		}

		foreach ( $positions as $position ) {
			$position_labels[ $position->id ] = $position->title . ' - ' . ( isset( $institution_map[ $position->institution_id ] ) ? $institution_map[ $position->institution_id ] : '' );
		}
		?>
		<div class="wrap am-admin-wrap">
			<?php $this->render_page_header( 'Autoridades', 'Cadastre quem ocupa cada cargo e mantenha a lista publica sempre atualizada.' ); ?>
			<?php $this->render_notice(); ?>
			<div class="am-admin-layout am-admin-layout-wide">
				<div class="am-panel am-form-panel">
					<h2><?php echo $item ? 'Editar autoridade' : 'Nova autoridade'; ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'am_person_save' ); ?>
						<input type="hidden" name="am_entity" value="person">
						<input type="hidden" name="am_action" value="save">
						<input type="hidden" name="id" value="<?php echo $item ? absint( $item->id ) : 0; ?>">
						<table class="form-table am-form-table" role="presentation">
							<tr>
								<th><label for="am-person-position">Cargo</label></th>
								<td>
									<select id="am-person-position" name="position_id" required>
										<option value="">Selecione</option>
										<?php foreach ( $positions as $position ) : ?>
											<option value="<?php echo absint( $position->id ); ?>" <?php selected( $item ? $item->position_id : 0, $position->id ); ?>>
												<?php echo esc_html( $position_labels[ $position->id ] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th><label for="am-person-name">Nome</label></th>
								<td><input type="text" class="regular-text" id="am-person-name" name="name" value="<?php echo $item ? esc_attr( $item->name ) : ''; ?>" required></td>
							</tr>
							<tr>
								<th><label for="am-person-phone">Telefone</label></th>
								<td><input type="text" class="regular-text" id="am-person-phone" name="phone" value="<?php echo $item ? esc_attr( $item->phone ) : ''; ?>"></td>
							</tr>
							<tr>
								<th><label for="am-person-email">E-mail</label></th>
								<td><input type="email" class="regular-text" id="am-person-email" name="email" value="<?php echo $item ? esc_attr( $item->email ) : ''; ?>"></td>
							</tr>
							<tr>
								<th><label for="am-person-term-start">Inicio do mandato</label></th>
								<td><input type="date" id="am-person-term-start" name="term_start" value="<?php echo $item && $item->term_start ? esc_attr( $item->term_start ) : ''; ?>"></td>
							</tr>
							<tr>
								<th><label for="am-person-term-end">Fim do mandato</label></th>
								<td><input type="date" id="am-person-term-end" name="term_end" value="<?php echo $item && $item->term_end ? esc_attr( $item->term_end ) : ''; ?>"></td>
							</tr>
							<tr>
								<th><label for="am-person-order">Ordem</label></th>
								<td><input type="number" class="small-text" id="am-person-order" name="sort_order" value="<?php echo $item ? absint( $item->sort_order ) : 0; ?>"></td>
							</tr>
							<tr>
								<th><label for="am-person-photo-id">Foto</label></th>
								<td>
									<input type="hidden" id="am-person-photo-id" name="photo_id" value="<?php echo $item ? absint( $item->photo_id ) : 0; ?>">
									<input type="hidden" id="am-person-photo-focus-x" name="photo_focus_x" value="<?php echo esc_attr( $focus_x ); ?>">
									<input type="hidden" id="am-person-photo-focus-y" name="photo_focus_y" value="<?php echo esc_attr( $focus_y ); ?>">
									<button type="button" class="button" id="am-upload-photo">Selecionar foto</button>
									<button type="button" class="button-link-delete" id="am-remove-photo" <?php echo empty( $preview ) ? 'style="display:none;"' : ''; ?>>Remover</button>
									<div id="am-photo-preview" style="margin-top:12px;">
										<?php if ( ! empty( $preview ) ) : ?>
											<img src="<?php echo esc_url( $preview ); ?>" alt="" style="width:140px;height:140px;object-fit:cover;object-position:<?php echo esc_attr( $focus_x ); ?>% <?php echo esc_attr( $focus_y ); ?>%;border-radius:16px;display:block;">
										<?php endif; ?>
									</div>
									<div id="am-photo-crop-controls" style="margin-top:14px;max-width:320px;<?php echo empty( $preview ) ? 'display:none;' : ''; ?>">
										<p style="margin:0 0 8px;"><strong>Ajustar enquadramento</strong></p>
										<p style="margin:0 0 12px;color:#50575e;">Defina o foco da imagem para o corte padrao exibido no site.</p>
										<label for="am-person-photo-focus-x" style="display:block;margin-bottom:6px;">Posicao horizontal</label>
										<input type="range" id="am-person-photo-focus-x-range" min="0" max="100" step="1" value="<?php echo esc_attr( $focus_x ); ?>" style="width:100%;">
										<label for="am-person-photo-focus-y" style="display:block;margin:10px 0 6px;">Posicao vertical</label>
										<input type="range" id="am-person-photo-focus-y-range" min="0" max="100" step="1" value="<?php echo esc_attr( $focus_y ); ?>" style="width:100%;">
									</div>
								</td>
							</tr>
							<tr>
								<th><label for="am-person-bio">Observacoes</label></th>
								<td><textarea class="large-text" rows="4" id="am-person-bio" name="bio"><?php echo $item ? esc_textarea( $item->bio ) : ''; ?></textarea></td>
							</tr>
							<tr>
								<th><label for="am-person-active">Ativo</label></th>
								<td><label><input type="checkbox" id="am-person-active" name="is_active" value="1" <?php checked( $item ? $item->is_active : 1, 1 ); ?>> Exibir na listagem publica</label></td>
							</tr>
						</table>
						<?php submit_button( $item ? 'Atualizar autoridade' : 'Salvar autoridade' ); ?>
					</form>
				</div>
				<div class="am-panel am-table-panel">
					<div class="am-section-heading">
						<h2>Lista de autoridades</h2>
						<span class="am-counter"><?php echo esc_html( count( AM_Database::get_people() ) ); ?> registros</span>
					</div>
					<?php $this->render_people_table(); ?>
				</div>
			</div>
		</div>
<script>
				(function() {
				function initMediaUploader() {
					var uploadButton = document.getElementById('am-upload-photo');
					var removeButton = document.getElementById('am-remove-photo');
					var input = document.getElementById('am-person-photo-id');
					var focusXInput = document.getElementById('am-person-photo-focus-x');
					var focusYInput = document.getElementById('am-person-photo-focus-y');
					var focusXRange = document.getElementById('am-person-photo-focus-x-range');
					var focusYRange = document.getElementById('am-person-photo-focus-y-range');
					var preview = document.getElementById('am-photo-preview');
					var cropControls = document.getElementById('am-photo-crop-controls');

					if (!uploadButton || !window.wp || !wp.media) {
						setTimeout(initMediaUploader, 300);
						return;
					}

					var frame;

					function renderPreview(url) {
						if (!url) {
							preview.innerHTML = '';
							return;
						}

						preview.innerHTML = '<img src="' + url + '" alt="" style="width:140px;height:140px;object-fit:cover;object-position:' + focusXInput.value + '% ' + focusYInput.value + '%;border-radius:16px;display:block;">';
					}

					function syncCrop() {
						focusXInput.value = focusXRange.value;
						focusYInput.value = focusYRange.value;
						const image = preview.querySelector('img');
						if (image) {
							image.style.objectPosition = focusXInput.value + '% ' + focusYInput.value + '%';
						}
					}

					uploadButton.addEventListener('click', function(event) {
						event.preventDefault();

						if (frame) {
							frame.open();
							return;
						}

						frame = wp.media({
							title: 'Selecionar foto da autoridade',
							button: {
								text: 'Usar esta imagem'
							},
							multiple: false
						});

						frame.on('select', function() {
							const attachment = frame.state().get('selection').first().toJSON();
							input.value = attachment.id || 0;
							focusXRange.value = 50;
							focusYRange.value = 50;
							focusXInput.value = 50;
							focusYInput.value = 50;
							renderPreview(attachment.url);
							removeButton.style.display = 'inline-block';
							cropControls.style.display = 'block';
						});

						frame.open();
					});

					if (removeButton) {
						removeButton.addEventListener('click', function(event) {
							event.preventDefault();
							input.value = 0;
							focusXRange.value = 50;
							focusYRange.value = 50;
							focusXInput.value = 50;
							focusYInput.value = 50;
							preview.innerHTML = '';
							removeButton.style.display = 'none';
							cropControls.style.display = 'none';
						});
					}

					if (focusXRange) {
						focusXRange.addEventListener('input', syncCrop);
					}

					if (focusYRange) {
						focusYRange.addEventListener('input', syncCrop);
					}
				}

				initMediaUploader();
			})();
		</script>
		<?php
	}

	private function handle_category_action( $action ) {
		if ( 'save' === $action ) {
			AM_Database::upsert_category( wp_unslash( $_POST ) );
			$this->redirect_with_notice( 'am-categories', 'saved' );
		}

		if ( 'delete' === $action ) {
			AM_Database::delete_category( absint( $_GET['id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->redirect_with_notice( 'am-categories', 'deleted' );
		}
	}

	private function handle_institution_action( $action ) {
		if ( 'save' === $action ) {
			AM_Database::upsert_institution( wp_unslash( $_POST ) );
			$this->redirect_with_notice( 'am-institutions', 'saved' );
		}

		if ( 'delete' === $action ) {
			AM_Database::delete_institution( absint( $_GET['id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->redirect_with_notice( 'am-institutions', 'deleted' );
		}
	}

	private function handle_position_action( $action ) {
		if ( 'save' === $action ) {
			AM_Database::upsert_position( wp_unslash( $_POST ) );
			$this->redirect_with_notice( 'am-positions', 'saved' );
		}

		if ( 'delete' === $action ) {
			AM_Database::delete_position( absint( $_GET['id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->redirect_with_notice( 'am-positions', 'deleted' );
		}
	}

	private function handle_person_action( $action ) {
		if ( 'save' === $action ) {
			AM_Database::upsert_person( wp_unslash( $_POST ) );
			$this->redirect_with_notice( 'am-people', 'saved' );
		}

		if ( 'delete' === $action ) {
			AM_Database::delete_person( absint( $_GET['id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->redirect_with_notice( 'am-people', 'deleted' );
		}
	}

	private function redirect_with_notice( $page, $message, $args = array() ) {
		wp_safe_redirect(
			add_query_arg(
				array_merge(
					array(
					'page'    => $page,
					'message' => $message,
					),
					$args
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private function render_notice() {
		if ( empty( $_GET['message'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$message = sanitize_key( wp_unslash( $_GET['message'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$text    = 'Operacao realizada com sucesso.';

		if ( 'deleted' === $message ) {
			$text = 'Registro removido com sucesso.';
		} elseif ( 'imported' === $message ) {
			$imported = ! empty( $_GET['imported_rows'] ) ? absint( $_GET['imported_rows'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$skipped  = ! empty( $_GET['skipped_rows'] ) ? absint( $_GET['skipped_rows'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$text     = sprintf( 'Importacao concluida. %d linha(s) importada(s) e %d ignorada(s).', $imported, $skipped );
		}
		?>
		<div class="notice notice-success is-dismissible am-notice"><p><?php echo esc_html( $text ); ?></p></div>
		<?php
	}

	private function render_stat_card( $label, $value ) {
		?>
		<div class="am-stat-card">
			<div class="am-stat-label"><?php echo esc_html( $label ); ?></div>
			<div class="am-stat-value"><?php echo esc_html( $value ); ?></div>
		</div>
		<?php
	}

	private function render_categories_table() {
		$items = AM_Database::get_categories();
		?>
		<div class="am-table-wrap">
		<table class="widefat striped am-widefat">
			<thead>
				<tr>
					<th>Nome</th>
					<th>Slug</th>
					<th>Ordem</th>
					<th>Acoes</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $items ) ) : ?>
					<tr><td colspan="4">Nenhuma categoria cadastrada.</td></tr>
				<?php endif; ?>
				<?php foreach ( $items as $item ) : ?>
					<tr>
						<td><?php echo esc_html( $item->name ); ?></td>
						<td><?php echo esc_html( $item->slug ); ?></td>
						<td><?php echo esc_html( $item->sort_order ); ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=am-categories&edit=' . absint( $item->id ) ) ); ?>">Editar</a> |
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=am-categories&am_entity=category&am_action=delete&id=' . absint( $item->id ) ), 'am_category_delete' ) ); ?>" onclick="return confirm('Excluir esta categoria e todos os registros vinculados?');">Excluir</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	private function render_institutions_table() {
		$items      = AM_Database::get_institutions();
		$categories = AM_Database::get_categories();
		$map        = array();

		foreach ( $categories as $category ) {
			$map[ $category->id ] = $category->name;
		}
		?>
		<div class="am-table-wrap">
		<table class="widefat striped am-widefat">
			<thead>
				<tr>
					<th>Instituicao</th>
					<th>Categoria</th>
					<th>Slug</th>
					<th>Ordem</th>
					<th>Acoes</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $items ) ) : ?>
					<tr><td colspan="5">Nenhuma instituicao cadastrada.</td></tr>
				<?php endif; ?>
				<?php foreach ( $items as $item ) : ?>
					<tr>
						<td><?php echo esc_html( $item->name ); ?></td>
						<td><?php echo esc_html( isset( $map[ $item->category_id ] ) ? $map[ $item->category_id ] : '-' ); ?></td>
						<td><?php echo esc_html( $item->slug ); ?></td>
						<td><?php echo esc_html( $item->sort_order ); ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=am-institutions&edit=' . absint( $item->id ) ) ); ?>">Editar</a> |
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=am-institutions&am_entity=institution&am_action=delete&id=' . absint( $item->id ) ), 'am_institution_delete' ) ); ?>" onclick="return confirm('Excluir esta instituicao e todos os registros vinculados?');">Excluir</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	private function render_positions_table() {
		$items        = AM_Database::get_positions();
		$institutions = AM_Database::get_institutions();
		$map          = array();

		foreach ( $institutions as $institution ) {
			$map[ $institution->id ] = $institution->name;
		}
		?>
		<div class="am-table-wrap">
		<table class="widefat striped am-widefat">
			<thead>
				<tr>
					<th>Cargo</th>
					<th>Instituicao</th>
					<th>Ordem</th>
					<th>Acoes</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $items ) ) : ?>
					<tr><td colspan="4">Nenhum cargo cadastrado.</td></tr>
				<?php endif; ?>
				<?php foreach ( $items as $item ) : ?>
					<tr>
						<td><?php echo esc_html( $item->title ); ?></td>
						<td><?php echo esc_html( isset( $map[ $item->institution_id ] ) ? $map[ $item->institution_id ] : '-' ); ?></td>
						<td><?php echo esc_html( $item->sort_order ); ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=am-positions&edit=' . absint( $item->id ) ) ); ?>">Editar</a> |
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=am-positions&am_entity=position&am_action=delete&id=' . absint( $item->id ) ), 'am_position_delete' ) ); ?>" onclick="return confirm('Excluir este cargo e todas as autoridades vinculadas?');">Excluir</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	private function render_people_table() {
		$items = AM_Database::get_people();
		?>
		<div class="am-table-wrap">
		<table class="widefat striped am-widefat">
			<thead>
				<tr>
					<th>Nome</th>
					<th>Cargo</th>
					<th>Instituicao</th>
					<th>Categoria</th>
					<th>Contato</th>
					<th>Status</th>
					<th>Acoes</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $items ) ) : ?>
					<tr><td colspan="7">Nenhuma autoridade cadastrada.</td></tr>
				<?php endif; ?>
				<?php foreach ( $items as $item ) : ?>
					<tr>
						<td><?php echo esc_html( $item->name ); ?></td>
						<td><?php echo esc_html( $item->position_title ); ?></td>
						<td><?php echo esc_html( $item->institution_name ); ?></td>
						<td><?php echo esc_html( $item->category_name ); ?></td>
						<td>
							<?php echo esc_html( $item->phone ); ?>
							<?php if ( ! empty( $item->email ) ) : ?>
								<br><a href="mailto:<?php echo esc_attr( $item->email ); ?>"><?php echo esc_html( $item->email ); ?></a>
							<?php endif; ?>
						</td>
						<td><?php echo ! empty( $item->is_active ) ? 'Ativo' : 'Inativo'; ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=am-people&edit=' . absint( $item->id ) ) ); ?>">Editar</a> |
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=am-people&am_entity=person&am_action=delete&id=' . absint( $item->id ) ), 'am_person_delete' ) ); ?>" onclick="return confirm('Excluir esta autoridade?');">Excluir</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	private function render_page_header( $title, $description ) {
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'am-dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tabs         = array(
			'am-dashboard'    => 'Visao Geral',
			'am-categories'   => 'Categorias',
			'am-institutions' => 'Instituicoes',
			'am-positions'    => 'Cargos',
			'am-people'       => 'Autoridades',
		);
		?>
		<div class="am-page-hero">
			<div>
				<h1><?php echo esc_html( $title ); ?></h1>
				<p><?php echo esc_html( $description ); ?></p>
			</div>
			<div class="am-shortcode-chip"><code>[lista_autoridades_municipais]</code></div>
		</div>
		<nav class="am-tabs">
			<?php foreach ( $tabs as $slug => $label ) : ?>
				<a class="am-tab <?php echo $current_page === $slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	public function render_admin_styles() {
		?>
		<style>
			.am-admin-wrap{max-width:none;margin-right:20px}
			.am-page-hero{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap;margin:18px 0 18px;padding:24px 28px;border-radius:20px;background:linear-gradient(135deg,#0f172a 0%,#134e4a 100%);color:#fff;box-shadow:0 18px 50px rgba(15,23,42,.18)}
			.am-page-hero h1{margin:0 0 8px;font-size:30px;line-height:1.15;color:#fff}
			.am-page-hero p{margin:0;max-width:760px;font-size:14px;line-height:1.6;color:rgba(255,255,255,.82)}
			.am-shortcode-chip{padding:10px 14px;border-radius:999px;background:rgba(255,255,255,.12);backdrop-filter:blur(8px)}
			.am-shortcode-chip code{background:transparent;color:#fff;padding:0}
			.am-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 22px}
			.am-tab{padding:10px 14px;border-radius:999px;text-decoration:none;background:#fff;color:#334155;border:1px solid #dbe3ea;font-weight:600}
			.am-tab:hover{background:#f8fafc;color:#0f172a}
			.am-tab.is-active{background:#0f766e;color:#fff;border-color:#0f766e;box-shadow:0 10px 20px rgba(15,118,110,.18)}
			.am-stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin:0 0 24px}
			.am-stat-card{padding:20px 22px;border-radius:18px;background:#fff;border:1px solid #dbe3ea;box-shadow:0 8px 28px rgba(15,23,42,.06)}
			.am-stat-label{font-size:13px;color:#64748b;margin-bottom:8px}
			.am-stat-value{font-size:30px;font-weight:700;line-height:1;color:#0f172a}
			.am-guide-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-top:16px}
			.am-guide-step{padding:16px 18px;border-radius:16px;background:#f8fafc;border:1px solid #e2e8f0;line-height:1.5}
			.am-admin-layout{display:grid;grid-template-columns:minmax(360px,440px) minmax(0,1fr);gap:24px;align-items:start}
			.am-admin-layout-wide{grid-template-columns:minmax(380px,520px) minmax(0,1fr)}
			.am-panel{padding:24px;border-radius:20px;background:#fff;border:1px solid #dbe3ea;box-shadow:0 10px 34px rgba(15,23,42,.06)}
			.am-panel h2{margin-top:0;margin-bottom:18px;font-size:20px}
			.am-form-panel{position:sticky;top:46px}
			.am-table-panel{min-width:0}
			.am-section-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
			.am-section-heading h2{margin:0}
			.am-counter{display:inline-flex;align-items:center;padding:8px 12px;border-radius:999px;background:#ecfeff;color:#115e59;font-weight:700;font-size:12px}
			.am-form-table{margin:0}
			.am-form-table th{width:145px;padding:14px 12px 14px 0;font-weight:700;color:#0f172a}
			.am-form-table td{padding:14px 0}
			.am-form-table input[type="text"], .am-form-table input[type="email"], .am-form-table input[type="date"], .am-form-table input[type="number"], .am-form-table select, .am-form-table textarea{width:100%;max-width:none}
			.am-form-table .small-text{max-width:120px}
			.am-table-wrap{overflow:auto}
			.am-widefat{border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:none}
			.am-widefat thead th{padding:14px 16px;background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#334155}
			.am-widefat tbody td{padding:14px 16px;vertical-align:top}
			.am-widefat tbody tr:nth-child(odd){background:#fcfdff}
			.am-notice{margin:0 0 18px}
			.am-table-panel a{font-weight:600}
			@media (max-width: 1180px){
				.am-admin-layout,.am-admin-layout-wide{grid-template-columns:1fr}
				.am-form-panel{position:static}
			}
		</style>
		<?php
	}

	private function export_csv() {
		$items = AM_Database::get_frontend_listing(
			array(
				'active_only' => false,
			)
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=autoridades-municipais-' . gmdate( 'Y-m-d' ) . '.csv' );

		$output = fopen( 'php://output', 'w' );

		fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );
		fputcsv(
			$output,
			array(
				'categoria',
				'instituicao',
				'cargo',
				'autoridade',
				'telefone',
				'email',
				'inicio_mandato',
				'fim_mandato',
				'ativo',
				'observacoes',
				'ordem_categoria',
				'ordem_instituicao',
				'ordem_cargo',
				'ordem_autoridade',
			),
			';'
		);

		foreach ( $items as $item ) {
			fputcsv(
				$output,
				array(
					$item->category_name,
					$item->institution_name,
					$item->position_title,
					$item->person_name,
					$item->phone,
					$item->email,
					$item->term_start,
					$item->term_end,
					isset( $item->person_id ) && ! empty( $item->person_id ) ? 1 : '',
					$item->bio,
					$item->category_order,
					$item->institution_order,
					$item->position_order,
					$item->person_order,
				),
				';'
			);
		}

		fclose( $output );
		exit;
	}

	private function import_csv() {
		if ( empty( $_FILES['am_csv_file']['tmp_name'] ) ) {
			return array(
				'imported' => 0,
				'skipped'  => 0,
			);
		}

		$file     = $_FILES['am_csv_file']['tmp_name'];
		$handle   = fopen( $file, 'r' );
		$imported = 0;
		$skipped  = 0;

		if ( ! $handle ) {
			return array(
				'imported' => 0,
				'skipped'  => 0,
			);
		}

		$headers = fgetcsv( $handle, 0, ';' );

		if ( ! $headers ) {
			fclose( $handle );
			return array(
				'imported' => 0,
				'skipped'  => 0,
			);
		}

		$headers = array_map(
			static function ( $header ) {
				$header = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header );
				return sanitize_key( remove_accents( $header ) );
			},
			$headers
		);

		while ( false !== ( $row = fgetcsv( $handle, 0, ';' ) ) ) {
			$row = array_pad( $row, count( $headers ), '' );
			$data = array_combine( $headers, $row );

			$category_name    = isset( $data['categoria'] ) ? sanitize_text_field( $data['categoria'] ) : '';
			$institution_name = isset( $data['instituicao'] ) ? sanitize_text_field( $data['instituicao'] ) : '';
			$position_title   = isset( $data['cargo'] ) ? sanitize_text_field( $data['cargo'] ) : '';
			$person_name      = isset( $data['autoridade'] ) ? sanitize_text_field( $data['autoridade'] ) : '';

			if ( empty( $category_name ) || empty( $institution_name ) || empty( $position_title ) ) {
				$skipped++;
				continue;
			}

			$category_id = AM_Database::ensure_category(
				$category_name,
				'',
				isset( $data['ordem_categoria'] ) ? absint( $data['ordem_categoria'] ) : 0
			);

			$institution_id = AM_Database::ensure_institution(
				$category_id,
				$institution_name,
				'',
				isset( $data['ordem_instituicao'] ) ? absint( $data['ordem_instituicao'] ) : 0
			);

			$position_id = AM_Database::ensure_position(
				$institution_id,
				$position_title,
				isset( $data['ordem_cargo'] ) ? absint( $data['ordem_cargo'] ) : 0
			);

			if ( empty( $person_name ) ) {
				$imported++;
				continue;
			}

			if ( AM_Database::person_exists_for_position( $position_id, $person_name ) ) {
				$skipped++;
				continue;
			}

			AM_Database::upsert_person(
				array(
					'position_id' => $position_id,
					'name'        => $person_name,
					'phone'       => isset( $data['telefone'] ) ? $data['telefone'] : '',
					'email'       => isset( $data['email'] ) ? $data['email'] : '',
					'term_start'  => isset( $data['inicio_mandato'] ) ? $data['inicio_mandato'] : '',
					'term_end'    => isset( $data['fim_mandato'] ) ? $data['fim_mandato'] : '',
					'bio'         => isset( $data['observacoes'] ) ? $data['observacoes'] : '',
					'sort_order'  => isset( $data['ordem_autoridade'] ) ? absint( $data['ordem_autoridade'] ) : 0,
					'is_active'   => ! isset( $data['ativo'] ) || '' === trim( (string) $data['ativo'] ) ? 1 : absint( $data['ativo'] ),
				)
			);

			$imported++;
		}

		fclose( $handle );

		return array(
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}
}
