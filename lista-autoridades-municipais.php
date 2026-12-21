<?php
/**
 * Plugin Name: Lista de Autoridades Municipais
 * Description: Importa e exporta uma lista de autoridades municipais e exibe via shortcode [lista_autoridades_municipais].
 * Version: 2.0.0
 * Author: Marco Antonio Vivas
 * Text Domain: lista-autoridades-municipais
 */

if (!defined('ABSPATH')) {
    exit;
}

define('LAM_VERSION', '2.0.0');
define('LAM_PLUGIN_FILE', __FILE__);
define('LAM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LAM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LAM_OPTION', 'lam_autoridades');

function lam_category_palette() {
    return array(
        '#0f766e',
        '#7c3aed',
        '#dc2626',
        '#2563eb',
        '#d97706',
        '#059669',
        '#475569',
        '#be185d',
    );
}

function lam_normalize_key($value) {
    $value = strtolower(trim((string) $value));
    $value = preg_replace('/^\xEF\xBB\xBF/u', '', $value);
    $value = preg_replace('/\s+/u', ' ', $value);
    if (function_exists('iconv')) {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($ascii !== false && $ascii !== '') {
            $value = $ascii;
        }
    }
    $value = preg_replace('/[^a-z0-9 ]/', '', $value);
    return trim($value);
}

function lam_detect_delimiter($line) {
    $semicolon = substr_count($line, ';');
    $comma = substr_count($line, ',');
    return ($semicolon > $comma) ? ';' : ',';
}

function lam_parse_csv($content) {
    $content = str_replace(array("\r\n", "\r"), "\n", (string) $content);
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $lines = array();
    foreach (explode("\n", $content) as $line) {
        if (trim($line) !== '') {
            $lines[] = $line;
        }
    }
    if (empty($lines)) {
        return array();
    }

    $delimiter = lam_detect_delimiter($lines[0]);
    $header = str_getcsv($lines[0], $delimiter);
    $map = array();
    foreach ($header as $index => $name) {
        $key = lam_normalize_key($name);
        $aliases = array(
            'categoria' => 'categoria',
            'instituicao' => 'instituicao',
            'cargo' => 'cargo',
            'autoridade' => 'autoridade',
            'nome' => 'autoridade',
            'telefone' => 'telefone',
            'contato' => 'telefone',
            'email' => 'email',
            'e mail' => 'email',
        );
        if (isset($aliases[$key])) {
            $map[$aliases[$key]] = $index;
        }
    }

    $has_header = isset($map['categoria']) || isset($map['autoridade']);
    $start = $has_header ? 1 : 0;
    if (!$has_header) {
        $map = array(
            'categoria' => 0,
            'instituicao' => 1,
            'cargo' => 2,
            'autoridade' => 3,
            'telefone' => 4,
            'email' => 5,
        );
    }

    $rows = array();
    $line_count = count($lines);
    for ($i = $start; $i < $line_count; $i++) {
        $cols = str_getcsv($lines[$i], $delimiter);
        if (count($cols) === 1 && trim((string) $cols[0]) === '') {
            continue;
        }
        $get = function ($key) use ($cols, $map) {
            if (!isset($map[$key])) {
                return '';
            }
            $idx = $map[$key];
            return isset($cols[$idx]) ? trim((string) $cols[$idx]) : '';
        };
        $row = array(
            'categoria' => sanitize_text_field($get('categoria')),
            'instituicao' => sanitize_text_field($get('instituicao')),
            'cargo' => sanitize_text_field($get('cargo')),
            'autoridade' => sanitize_text_field($get('autoridade')),
            'telefone' => sanitize_text_field($get('telefone')),
            'email' => sanitize_text_field($get('email')),
        );
        if ($row['categoria'] === '' && $row['instituicao'] === '' && $row['cargo'] === '' && $row['autoridade'] === '') {
            continue;
        }
        $rows[] = $row;
    }

    return $rows;
}

function lam_get_autoridades() {
    $data = get_option(LAM_OPTION, null);
    if (!is_array($data)) {
        lam_seed_default_data();
        $data = get_option(LAM_OPTION, array());
    }
    if (!is_array($data)) {
        return array();
    }
    return $data;
}

function lam_set_autoridades($rows) {
    update_option(LAM_OPTION, array_values($rows), false);
}

function lam_seed_default_data() {
    $existing = get_option(LAM_OPTION, null);
    if (is_array($existing) && !empty($existing)) {
        return;
    }
    $csv_path = LAM_PLUGIN_DIR . 'data/autoridades-municipais.csv';
    if (!file_exists($csv_path)) {
        return;
    }
    $content = file_get_contents($csv_path);
    if ($content === false || trim($content) === '') {
        return;
    }
    $rows = lam_parse_csv($content);
    if (!empty($rows)) {
        lam_set_autoridades($rows);
    }
}

register_activation_hook(__FILE__, 'lam_seed_default_data');

function lam_group_by_category($rows) {
    $groups = array();
    foreach ($rows as $row) {
        $cat = isset($row['categoria']) ? trim((string) $row['categoria']) : '';
        if ($cat === '') {
            $cat = 'Sem categoria';
        }
        if (!isset($groups[$cat])) {
            $groups[$cat] = array();
        }
        $groups[$cat][] = $row;
    }
    return $groups;
}

function lam_is_empty_value($value) {
    $v = trim((string) $value);
    if ($v === '') {
        return true;
    }
    $normalized = lam_normalize_key($v);
    return in_array($normalized, array('nao informado', 'nao informada', 'n a', 'na', 'sem informacao', 'sem telefone', 'sem email'), true);
}

function lam_format_phone($telefone) {
    $telefone = trim((string) $telefone);
    if (lam_is_empty_value($telefone)) {
        return '<span class="lam-muted">Não informado</span>';
    }
    $tel_href = preg_replace('/[^0-9+]/', '', $telefone);
    return '<a class="lam-phone-link" href="' . esc_url('tel:' . $tel_href) . '">' . esc_html($telefone) . '</a>';
}

function lam_format_email($email, $nome = '') {
    $email = trim((string) $email);
    if (lam_is_empty_value($email)) {
        return '<span class="lam-muted" aria-label="E-mail não informado">—</span>';
    }

    $label = $nome !== '' ? 'Ver e-mail de ' . $nome : 'Ver e-mail';
    $email_attr = esc_attr($email);
    $mailto = esc_url('mailto:' . $email);

    return ''
        . '<span class="lam-email" data-lam-email>'
        .   '<button type="button" class="ds-btn ds-btn--ghost ds-btn--sm ds-btn--icon lam-email__trigger" aria-label="' . esc_attr($label) . '" aria-expanded="false" aria-haspopup="true" data-email="' . $email_attr . '">'
        .     '<svg class="ds-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        .       '<path d="M4 6h16v12H4z"/>'
        .       '<path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>'
        .     '</svg>'
        .   '</button>'
        .   '<span class="lam-email__tooltip" role="tooltip">'
        .     '<a class="lam-email__link" href="' . $mailto . '">' . esc_html($email) . '</a>'
        .   '</span>'
        . '</span>';
}

/**
 * Admin page
 */
function lam_register_admin_menu() {
    add_menu_page(
        'Autoridades Municipais',
        'Autoridades',
        'manage_options',
        'lam-autoridades',
        'lam_render_admin_page',
        'dashicons-groups',
        26
    );
}
add_action('admin_menu', 'lam_register_admin_menu');

function lam_admin_notices() {
    if (!isset($_GET['page']) || $_GET['page'] !== 'lam-autoridades') {
        return;
    }
    if (!isset($_GET['lam_msg'])) {
        return;
    }
    $msg = sanitize_key($_GET['lam_msg']);
    $messages = array(
        'imported' => array('success', 'Lista importada com sucesso.'),
        'invalid_nonce' => array('error', 'Falha de segurança ao processar a solicitação.'),
        'no_file' => array('error', 'Selecione um arquivo CSV para importar.'),
        'bad_file' => array('error', 'Não foi possível ler o arquivo CSV enviado.'),
        'empty' => array('error', 'O arquivo CSV não contém registros válidos.'),
        'exported' => array('success', 'Exportação gerada.'),
    );
    if (!isset($messages[$msg])) {
        return;
    }
    $count = isset($_GET['lam_count']) ? intval($_GET['lam_count']) : null;
    $text = $messages[$msg][1];
    if ($msg === 'imported' && $count !== null) {
        $text .= ' Registros importados: ' . $count . '.';
    }
    printf(
        '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
        esc_attr($messages[$msg][0]),
        esc_html($text)
    );
}
add_action('admin_notices', 'lam_admin_notices');

function lam_handle_import() {
    if (!current_user_can('manage_options')) {
        wp_die('Sem permissão.');
    }
    check_admin_referer('lam_import_csv');

    if (!isset($_FILES['lam_csv']) || !isset($_FILES['lam_csv']['error'])) {
        wp_safe_redirect(admin_url('admin.php?page=lam-autoridades&lam_msg=no_file'));
        exit;
    }

    if ((int) $_FILES['lam_csv']['error'] !== UPLOAD_ERR_OK) {
        wp_safe_redirect(admin_url('admin.php?page=lam-autoridades&lam_msg=no_file'));
        exit;
    }

    $tmp = $_FILES['lam_csv']['tmp_name'];
    $name = isset($_FILES['lam_csv']['name']) ? (string) $_FILES['lam_csv']['name'] : '';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if ($ext !== 'csv' && $ext !== 'txt') {
        wp_safe_redirect(admin_url('admin.php?page=lam-autoridades&lam_msg=bad_file'));
        exit;
    }

    $content = file_get_contents($tmp);
    if ($content === false || trim($content) === '') {
        wp_safe_redirect(admin_url('admin.php?page=lam-autoridades&lam_msg=bad_file'));
        exit;
    }

    $rows = lam_parse_csv($content);
    if (empty($rows)) {
        wp_safe_redirect(admin_url('admin.php?page=lam-autoridades&lam_msg=empty'));
        exit;
    }

    lam_set_autoridades($rows);
    wp_safe_redirect(admin_url('admin.php?page=lam-autoridades&lam_msg=imported&lam_count=' . count($rows)));
    exit;
}
add_action('admin_post_lam_import_csv', 'lam_handle_import');

function lam_handle_export() {
    if (!current_user_can('manage_options')) {
        wp_die('Sem permissão.');
    }
    check_admin_referer('lam_export_csv');

    $rows = lam_get_autoridades();
    $filename = 'autoridades-municipais-' . gmdate('Y-m-d') . '.csv';

    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');
    // UTF-8 BOM for Excel compatibility.
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, array('categoria', 'instituicao', 'cargo', 'autoridade', 'telefone', 'email'), ';');
    foreach ($rows as $row) {
        fputcsv($output, array(
            isset($row['categoria']) ? $row['categoria'] : '',
            isset($row['instituicao']) ? $row['instituicao'] : '',
            isset($row['cargo']) ? $row['cargo'] : '',
            isset($row['autoridade']) ? $row['autoridade'] : '',
            isset($row['telefone']) ? $row['telefone'] : '',
            isset($row['email']) ? $row['email'] : '',
        ), ';');
    }
    fclose($output);
    exit;
}
add_action('admin_post_lam_export_csv', 'lam_handle_export');

function lam_render_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $rows = lam_get_autoridades();
    $groups = lam_group_by_category($rows);
    $total = count($rows);
    $cat_count = count($groups);
    ?>
    <div class="wrap">
        <h1>Lista de Autoridades Municipais</h1>
        <p>Gerencie a lista de autoridades exibida pelo shortcode <code>[lista_autoridades_municipais]</code>.</p>

        <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start;margin-top:20px;">
            <div style="background:#fff;border:1px solid #dcdcde;padding:20px;max-width:520px;flex:1 1 320px;">
                <h2 style="margin-top:0;">Importar CSV</h2>
                <p>Envie um arquivo <code>.csv</code> para substituir a lista atual. Colunas esperadas:</p>
                <p><code>categoria,instituicao,cargo,autoridade,telefone,email</code></p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                    <?php wp_nonce_field('lam_import_csv'); ?>
                    <input type="hidden" name="action" value="lam_import_csv" />
                    <p>
                        <input type="file" name="lam_csv" accept=".csv,text/csv" required />
                    </p>
                    <p>
                        <button type="submit" class="button button-primary">Importar lista</button>
                    </p>
                </form>
            </div>

            <div style="background:#fff;border:1px solid #dcdcde;padding:20px;max-width:420px;flex:1 1 280px;">
                <h2 style="margin-top:0;">Exportar CSV</h2>
                <p>Baixe a lista atual em formato CSV (compatível com Excel).</p>
                <p><strong>Total de registros:</strong> <?php echo esc_html((string) $total); ?></p>
                <p><strong>Categorias:</strong> <?php echo esc_html((string) $cat_count); ?></p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('lam_export_csv'); ?>
                    <input type="hidden" name="action" value="lam_export_csv" />
                    <p>
                        <button type="submit" class="button" <?php disabled($total, 0); ?>>Exportar lista</button>
                    </p>
                </form>
            </div>
        </div>

        <h2 style="margin-top:32px;">Pré-visualização</h2>
        <?php if (empty($rows)) : ?>
            <p>Nenhuma autoridade cadastrada ainda. Importe um CSV para começar.</p>
        <?php else : ?>
            <table class="widefat striped" style="max-width:1200px;">
                <thead>
                    <tr>
                        <th>Categoria</th>
                        <th>Instituição</th>
                        <th>Cargo</th>
                        <th>Autoridade</th>
                        <th>Telefone</th>
                        <th>E-mail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) : ?>
                        <tr>
                            <td><?php echo esc_html($row['categoria']); ?></td>
                            <td><?php echo esc_html($row['instituicao']); ?></td>
                            <td><?php echo esc_html($row['cargo']); ?></td>
                            <td><?php echo esc_html($row['autoridade']); ?></td>
                            <td><?php echo esc_html($row['telefone']); ?></td>
                            <td><?php echo esc_html($row['email']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Frontend assets
 */
function lam_register_assets() {
    // A interface consome os tokens/componentes do tema intranet-ds.
    // Mantemos apenas o CSS/JS específicos do plugin.
    wp_register_style(
        'lam-style',
        LAM_PLUGIN_URL . 'assets/css/lam-style.css',
        array(),
        LAM_VERSION
    );
    wp_register_script(
        'lam-script',
        LAM_PLUGIN_URL . 'assets/js/lam-script.js',
        array(),
        LAM_VERSION,
        true
    );
}
add_action('wp_enqueue_scripts', 'lam_register_assets');

function lam_enqueue_assets() {
    wp_enqueue_style('lam-style');
    wp_enqueue_script('lam-script');
}

function lam_maybe_enqueue_assets() {
    if (is_admin()) {
        return;
    }
    if (is_singular()) {
        $post = get_post();
        if ($post && has_shortcode($post->post_content, 'lista_autoridades_municipais')) {
            lam_enqueue_assets();
        }
    }
}
add_action('wp_enqueue_scripts', 'lam_maybe_enqueue_assets');

/**
 * Shortcode: [lista_autoridades_municipais]
 */
function lam_shortcode($atts = array()) {
    $rows = lam_get_autoridades();
    lam_enqueue_assets();

    if (empty($rows)) {
        return ''
            . '<div class="lam" data-lam-root>'
            .   '<div class="lam-empty" role="status">'
            .     '<div class="lam-empty__icon" aria-hidden="true">'
            .       '<svg class="ds-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>'
            .     '</div>'
            .     '<p class="lam-empty__title">Nenhuma autoridade cadastrada</p>'
            .     '<p class="lam-empty__text">A lista ainda não possui registros. Quando houver dados disponíveis, eles serão exibidos aqui.</p>'
            .   '</div>'
            . '</div>';
    }

    $groups = lam_group_by_category($rows);
    $palette = lam_category_palette();
    $index = 0;
    $group_meta = array();
    foreach ($groups as $cat => $items) {
        $slug = 'lam-cat-' . $index;
        $color = $palette[$index % count($palette)];
        $group_meta[$cat] = array(
            'slug' => $slug,
            'color' => $color,
            'count' => count($items),
        );
        $index++;
    }

    $uid = 'lam-' . wp_unique_id();
    $total = count($rows);
    $cat_count = count($groups);

    ob_start();
    ?>
    <div class="lam" id="<?php echo esc_attr($uid); ?>" data-lam-root>
        <div class="lam-header ds-page-header">
            <div class="ds-page-header__main">
                <p class="ds-page-header__eyebrow">Diretório oficial</p>
                <h2 class="ds-page-header__title">Lista de Autoridades Municipais</h2>
                <p class="ds-page-header__description">Consulte os contatos das autoridades por categoria, com acesso rápido ao telefone e ao e-mail.</p>
            </div>
            <div class="ds-page-header__actions lam-actions">
                <button type="button" class="ds-btn ds-btn--secondary lam-btn-export" data-lam-export="csv">
                    <svg class="ds-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M5 19h14"/></svg>
                    Exportar CSV
                </button>
                <button type="button" class="ds-btn ds-btn--ghost lam-btn-print" data-lam-export="print">
                    <svg class="ds-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9V3h12v6"/><path d="M6 18H4a1 1 0 0 1-1-1v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a1 1 0 0 1-1 1h-2"/><path d="M6 14h12v7H6z"/></svg>
                    Imprimir
                </button>
            </div>
        </div>

        <div class="lam-toolbar" aria-label="Filtros da lista">
            <div class="lam-toolbar__meta">
                <span class="lam-toolbar__meta-item">
                    <strong class="lam-toolbar__meta-value"><?php echo esc_html((string) $total); ?></strong> autoridades
                </span>
                <span class="lam-toolbar__meta-sep" aria-hidden="true"></span>
                <span class="lam-toolbar__meta-item">
                    <strong class="lam-toolbar__meta-value"><?php echo esc_html((string) $cat_count); ?></strong> categorias
                </span>
            </div>
            <p class="lam-toolbar__label" id="<?php echo esc_attr($uid); ?>-filter-label">Filtrar por categoria</p>
            <div class="lam-filters" role="group" aria-labelledby="<?php echo esc_attr($uid); ?>-filter-label">
                <button type="button" class="lam-filter-btn is-active" data-lam-filter="all" aria-pressed="true">
                    <span class="lam-filter-btn__dot" aria-hidden="true"></span>
                    <span class="lam-filter-btn__label">Todas</span>
                    <span class="lam-filter-btn__count"><?php echo esc_html((string) $total); ?></span>
                </button>
                <?php foreach ($groups as $cat => $items) :
                    $meta = $group_meta[$cat];
                    ?>
                    <button type="button" class="lam-filter-btn" data-lam-filter="<?php echo esc_attr($meta['slug']); ?>" aria-pressed="false" style="--lam-cat-color: <?php echo esc_attr($meta['color']); ?>;">
                        <span class="lam-filter-btn__dot" aria-hidden="true"></span>
                        <span class="lam-filter-btn__label"><?php echo esc_html($cat); ?></span>
                        <span class="lam-filter-btn__count"><?php echo esc_html((string) $meta['count']); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lam-sections">
            <?php foreach ($groups as $cat => $items) :
                $meta = $group_meta[$cat];
                $table_label = 'Lista de autoridades - ' . $cat;
                ?>
                <section class="lam-section" data-lam-category="<?php echo esc_attr($meta['slug']); ?>" style="--lam-cat-color: <?php echo esc_attr($meta['color']); ?>;">
                    <div class="lam-section__header">
                        <div class="lam-section__title-wrap">
                            <span class="lam-section__bar" aria-hidden="true"></span>
                            <div class="lam-section__heading">
                                <h3 class="lam-section__title"><?php echo esc_html($cat); ?></h3>
                                <p class="lam-section__subtitle">Contatos institucionais da categoria</p>
                            </div>
                        </div>
                        <span class="lam-section__count ds-badge"><?php echo esc_html((string) $meta['count']); ?> autoridade(s)</span>
                    </div>
                    <div class="ds-table-wrap lam-table-wrap">
                        <div class="ds-table-scroll lam-table-scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr($table_label); ?>">
                            <table class="ds-table ds-table--wide lam-table">
                                <caption class="ds-sr-only"><?php echo esc_html($table_label); ?></caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Instituição</th>
                                        <th scope="col">Cargo</th>
                                        <th scope="col">Autoridade</th>
                                        <th scope="col">Telefone</th>
                                        <th scope="col" class="lam-col-email">E-mail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $row) : ?>
                                        <tr>
                                            <td data-label="Instituição">
                                                <span class="ds-table__primary"><?php echo esc_html($row['instituicao']); ?></span>
                                            </td>
                                            <td data-label="Cargo"><?php echo esc_html($row['cargo']); ?></td>
                                            <td data-label="Autoridade">
                                                <span class="lam-person-name"><?php echo esc_html($row['autoridade']); ?></span>
                                            </td>
                                            <td data-label="Telefone" class="ds-table__nowrap"><?php echo lam_format_phone($row['telefone']); ?></td>
                                            <td data-label="E-mail" class="lam-col-email"><?php echo lam_format_email($row['email'], $row['autoridade']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <p class="lam-footer-note">
            <svg class="ds-icon lam-footer-note__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            <span>Informações sujeitas a atualização.</span>
        </p>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('lista_autoridades_municipais', 'lam_shortcode');
