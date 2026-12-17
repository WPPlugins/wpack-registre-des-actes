<?php
/**
 * Site public : registre des actes (code court [wpack_actes]) et page de chaque acte.
 */

defined('ABSPATH') or die();

add_action('wp_enqueue_scripts', function () {
    wp_register_style('wpack-actes', WPACK_ACTES_URL . 'assets/front.css', array(), WPACK_ACTES_VERSION);
    if (is_singular(WPACK_ACTES_CPT)) wp_enqueue_style('wpack-actes');
});

/** Taille lisible : 245 Ko, 1,2 Mo. */
function wpack_actes_taille($octets) {
    if ($octets <= 0) return '';
    return size_format($octets, $octets >= MB_IN_BYTES ? 1 : 0);
}

/** Lien de téléchargement accessible (le texte annonce le format et le poids). */
function wpack_actes_lien_pdf($post_id, $a, $classe = 'wpa-pdf') {
    $url = $a['pdf_id'] ? wp_get_attachment_url($a['pdf_id']) : '';
    if (!$url) return '';
    $octets = $a['taille'];
    if (!$octets) {
        $file   = (string) get_attached_file($a['pdf_id']);
        $octets = ($file && is_readable($file)) ? (int) filesize($file) : 0;
    }
    $taille = wpack_actes_taille($octets);
    $quoi   = $a['numero']
        /* translators: %s: act number */
        ? sprintf(__('l’acte n° %s', 'wpack-registre-des-actes'), $a['numero'])
        : get_the_title($post_id);
    return sprintf(
        '<a class="%1$s" href="%2$s">%3$s <span class="screen-reader-text wpa-sr">%4$s</span> <span class="wpa-meta">(PDF%5$s)</span></a>',
        esc_attr($classe),
        esc_url($url),
        esc_html__('Télécharger', 'wpack-registre-des-actes'),
        esc_html($quoi),
        $taille ? ', ' . esc_html($taille) : ''
    );
}

/** Années pour lesquelles au moins un acte est publié. */
function wpack_actes_annees($types = array()) {
    global $wpdb;
    $types = array_values(array_intersect((array) $types, array_keys(wpack_actes_types())));
    sort($types);
    $cle   = 'wpack_actes_annees_' . md5(implode(',', $types)) . '_' . (int) wp_cache_get('wpack_actes_gen', 'wpack_actes');
    $cache = wp_cache_get($cle, 'wpack_actes');
    if ($cache !== false) return $cache;

    $sql  = "SELECT DISTINCT LEFT(pm.meta_value, 4) FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id";
    $vals = array('_wpack_actes_date', WPACK_ACTES_CPT);
    if ($types) {
        $sql .= " INNER JOIN {$wpdb->postmeta} pt ON pt.post_id = p.ID AND pt.meta_key = '_wpack_actes_type'
                  AND pt.meta_value IN (" . implode(',', array_fill(0, count($types), '%s')) . ')';
        $vals = array_merge($types, $vals);
    }
    $sql .= " WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish' AND p.post_password = ''
              ORDER BY 1 DESC";
    // $sql ne contient que des noms de tables WordPress et des marqueurs %s ; toutes les valeurs passent par prepare(). Résultat mis en cache.
    $annees = $wpdb->get_col($wpdb->prepare($sql, $vals)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
    $annees = array_values(array_filter((array) $annees, function ($y) { return preg_match('/^\d{4}$/', $y); }));
    wp_cache_set($cle, $annees, 'wpack_actes', HOUR_IN_SECONDS);
    return $annees;
}

/** Lecture d'un paramètre de recherche du visiteur (chaîne uniquement). */
function wpack_actes_get_param($nom) {
    // Lecture seule, sans action : pas de jeton de sécurité nécessaire.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if (!isset($_GET[$nom]) || !is_string($_GET[$nom])) return '';
    return sanitize_text_field(wp_unslash($_GET[$nom])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

add_shortcode('wpack_actes', 'wpack_actes_shortcode');
function wpack_actes_shortcode($atts) {
    $atts = shortcode_atts(array(
        'type'     => '',
        'recents'  => '0',
        'par_page' => '',
    ), $atts, 'wpack_actes');

    wp_enqueue_style('wpack-actes');

    $types_ok = wpack_actes_types();
    $types    = array_values(array_filter(array_map('sanitize_key', explode(',', $atts['type'])), function ($t) use ($types_ok) {
        return isset($types_ok[$t]);
    }));
    $recents  = in_array(strtolower((string) $atts['recents']), array('1', 'oui', 'yes', 'true'), true);
    $par_page = $atts['par_page'] !== '' ? min(100, max(1, absint($atts['par_page']))) : (int) wpack_actes_option('par_page');

    // Paramètres de recherche du visiteur.
    $q      = $recents ? '' : wpack_actes_get_param('wpack_actes_q');
    $f_type = $recents ? '' : sanitize_key(wpack_actes_get_param('wpack_actes_t'));
    $f_an   = $recents ? '' : preg_replace('/\D/', '', wpack_actes_get_param('wpack_actes_an'));
    // Le registre complet et la liste des actes récents ont chacun leur pagination.
    $p_nom  = $recents ? 'wpack_actes_pr' : 'wpack_actes_p';
    $page   = max(1, absint(wpack_actes_get_param($p_nom)));

    $meta = array('relation' => 'AND', 'date_clause' => array('key' => '_wpack_actes_date', 'compare' => 'EXISTS'));
    if ($f_type && isset($types_ok[$f_type]) && (!$types || in_array($f_type, $types, true))) {
        $meta[] = array('key' => '_wpack_actes_type', 'value' => $f_type);
    } elseif ($types) {
        $meta[] = array('key' => '_wpack_actes_type', 'value' => $types, 'compare' => 'IN');
    }
    if (strlen($f_an) === 4) {
        $meta[] = array('key' => '_wpack_actes_date', 'value' => array($f_an . '-01-01', $f_an . '-12-31'), 'compare' => 'BETWEEN', 'type' => 'DATE');
    }
    if ($recents) {
        $meta[] = array('key' => '_wpack_actes_mis_en_ligne', 'value' => strtotime('-2 months'), 'compare' => '>=', 'type' => 'NUMERIC');
    }

    $args = array(
        'post_type'      => WPACK_ACTES_CPT,
        'post_status'    => 'publish',
        'has_password'   => false,
        'posts_per_page' => $par_page,
        'paged'          => $page,
        'meta_query'     => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- registre filtré sur les données de l'acte
        'orderby'        => array('date_clause' => 'DESC', 'date' => 'DESC'),
    );
    if ($q !== '') $args['s'] = $q;
    $query = new WP_Query($args);

    static $instance = 0;
    $instance++;
    $id = 'wpa-registre-' . $instance;

    ob_start();
    // « alignwide » : les thèmes à blocs donnent alors au registre la largeur large plutôt que la colonne de texte.
    echo '<div class="wpa-registre alignwide" id="' . esc_attr($id) . '">';

    if (!$recents) {
        $action = remove_query_arg(array('wpack_actes_q', 'wpack_actes_t', 'wpack_actes_an', 'wpack_actes_p'));
        ?>
        <form class="wpa-filtres" method="get" action="<?php echo esc_url($action); ?>" role="search" aria-label="<?php esc_attr_e('Rechercher dans les actes', 'wpack-registre-des-actes'); ?>">
            <?php
            // Conserve les autres paramètres de la page (page_id en permaliens simples, par exemple).
            foreach (wp_unslash($_GET) as $k => $v) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- chaque valeur est nettoyée ci-dessous
                if (in_array($k, array('wpack_actes_q', 'wpack_actes_t', 'wpack_actes_an', 'wpack_actes_p'), true) || !is_scalar($v)) continue;
                echo '<input type="hidden" name="' . esc_attr(sanitize_key($k)) . '" value="' . esc_attr(sanitize_text_field((string) $v)) . '">';
            }
            ?>
            <p class="wpa-champ">
                <label for="<?php echo esc_attr($id); ?>-q"><?php esc_html_e('Mots-clés ou numéro', 'wpack-registre-des-actes'); ?></label>
                <input type="search" id="<?php echo esc_attr($id); ?>-q" name="wpack_actes_q" value="<?php echo esc_attr($q); ?>">
            </p>
            <?php if (count($types) !== 1) : ?>
            <p class="wpa-champ">
                <label for="<?php echo esc_attr($id); ?>-t"><?php esc_html_e('Type d’acte', 'wpack-registre-des-actes'); ?></label>
                <select id="<?php echo esc_attr($id); ?>-t" name="wpack_actes_t">
                    <option value=""><?php esc_html_e('Tous', 'wpack-registre-des-actes'); ?></option>
                    <?php foreach ($types_ok as $k => $label) :
                        if ($types && !in_array($k, $types, true)) continue; ?>
                        <option value="<?php echo esc_attr($k); ?>" <?php selected($f_type, $k); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <?php endif; ?>
            <p class="wpa-champ">
                <label for="<?php echo esc_attr($id); ?>-an"><?php esc_html_e('Année', 'wpack-registre-des-actes'); ?></label>
                <select id="<?php echo esc_attr($id); ?>-an" name="wpack_actes_an">
                    <option value=""><?php esc_html_e('Toutes', 'wpack-registre-des-actes'); ?></option>
                    <?php foreach (wpack_actes_annees($types) as $an) : ?>
                        <option value="<?php echo esc_attr($an); ?>" <?php selected($f_an, $an); ?>><?php echo esc_html($an); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p class="wpa-champ wpa-bouton"><button type="submit"><?php esc_html_e('Rechercher', 'wpack-registre-des-actes'); ?></button></p>
        </form>
        <?php
    }

    if (!$query->have_posts()) {
        echo '<p class="wpa-vide">' . ($recents
            ? esc_html__('Aucun acte n’a été mis en ligne depuis deux mois.', 'wpack-registre-des-actes')
            : esc_html__('Aucun acte ne correspond à votre recherche.', 'wpack-registre-des-actes')) . '</p>';
    } else {
        if (!$recents) {
            echo '<p class="wpa-total" role="status">' . esc_html(sprintf(
                /* translators: %d: number of acts */
                _n('%d acte', '%d actes', (int) $query->found_posts, 'wpack-registre-des-actes'),
                (int) $query->found_posts
            )) . '</p>';
        }
        // role="table" garde la sémantique quand l'affichage mobile empile les
        // cellules. Pas de rôle sur les lignes et cellules : le HTML les interdit
        // sous un tableau (validateur du W3C, critère 8.2 du RGAA).
        echo '<div class="wpa-table-wrap"><table class="wpa-table" role="table">';
        echo '<caption class="screen-reader-text wpa-sr">' . esc_html($recents
            ? __('Actes mis en ligne depuis moins de deux mois', 'wpack-registre-des-actes')
            : __('Registre des actes', 'wpack-registre-des-actes')) . '</caption>';
        echo '<thead><tr>'
            . '<th scope="col">' . esc_html__('N°', 'wpack-registre-des-actes') . '</th>'
            . '<th scope="col">' . esc_html__('Date', 'wpack-registre-des-actes') . '</th>'
            . '<th scope="col">' . esc_html__('Type', 'wpack-registre-des-actes') . '</th>'
            . '<th scope="col">' . esc_html__('Objet', 'wpack-registre-des-actes') . '</th>'
            . '<th scope="col">' . esc_html__('Mis en ligne le', 'wpack-registre-des-actes') . '</th>'
            . '<th scope="col">' . esc_html__('Document', 'wpack-registre-des-actes') . '</th>'
            . '</tr></thead><tbody>';
        while ($query->have_posts()) {
            $query->the_post();
            $pid = get_the_ID();
            $a   = wpack_actes_get($pid);
            echo '<tr>'
                . '<td data-label="' . esc_attr__('N°', 'wpack-registre-des-actes') . '">' . esc_html($a['numero']) . '</td>'
                . '<td data-label="' . esc_attr__('Date', 'wpack-registre-des-actes') . '">' . esc_html(wpack_actes_format_date($a['date'])) . '</td>'
                . '<td data-label="' . esc_attr__('Type', 'wpack-registre-des-actes') . '">' . esc_html(wpack_actes_type_label($a['type'])) . '</td>'
                . '<td data-label="' . esc_attr__('Objet', 'wpack-registre-des-actes') . '"><a href="' . esc_url(get_permalink($pid)) . '">' . esc_html(get_the_title($pid)) . '</a></td>'
                . '<td data-label="' . esc_attr__('Mis en ligne le', 'wpack-registre-des-actes') . '">' . esc_html($a['mis_en_ligne'] ? wp_date(get_option('date_format'), $a['mis_en_ligne']) : '') . '</td>'
                . '<td data-label="' . esc_attr__('Document', 'wpack-registre-des-actes') . '">' . wp_kses_post(wpack_actes_lien_pdf($pid, $a)) . '</td>'
                . '</tr>';
        }
        echo '</tbody></table></div>';
        wp_reset_postdata();

        if ($query->max_num_pages > 1) {
            echo '<nav class="wpa-pagination" aria-label="' . esc_attr__('Pages du registre', 'wpack-registre-des-actes') . '"><ul>';
            for ($i = 1; $i <= (int) $query->max_num_pages; $i++) {
                // add_query_arg() n'encode pas les valeurs : « & », « # » ou « + » casseraient le lien.
                $url = add_query_arg(array(
                    $p_nom           => $i,
                    'wpack_actes_q'  => $q !== '' ? rawurlencode($q) : null,
                    'wpack_actes_t'  => $f_type ? rawurlencode($f_type) : null,
                    'wpack_actes_an' => $f_an ? rawurlencode($f_an) : null,
                )) . '#' . $id;
                $sr = '<span class="screen-reader-text wpa-sr">' . esc_html__('Page', 'wpack-registre-des-actes') . ' </span>';
                if ($i === $page) {
                    echo '<li><span aria-current="page">' . $sr . (int) $i . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sr est échappé
                } else {
                    echo '<li><a href="' . esc_url($url) . '">' . $sr . (int) $i . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sr est échappé
                }
            }
            echo '</ul></nav>';
        }
    }

    echo '</div>';
    return ob_get_clean();
}

// ── Page d'un acte ───────────────────────────────────────────────────────────

add_filter('the_content', function ($content) {
    // get_the_ID() plutôt que in_the_loop() : les thèmes à blocs de WordPress 6.2
    // et 6.3 n'ouvrent pas la boucle principale.
    if (!is_singular(WPACK_ACTES_CPT) || (int) get_the_ID() !== (int) get_queried_object_id()) return $content;
    $pid = get_the_ID();
    if (post_password_required($pid)) return $content; // formulaire de mot de passe de WordPress
    $a   = wpack_actes_get($pid);

    $html  = '<div class="wpa-acte">';
    if ($a['resume'] !== '') {
        $html .= '<div class="wpa-resume">' . wpautop(esc_html($a['resume'])) . '</div>';
    }
    $html .= '<dl class="wpa-fiche">';
    $lignes = array(
        __('Type', 'wpack-registre-des-actes')    => wpack_actes_type_label($a['type']),
        __('Numéro', 'wpack-registre-des-actes')  => $a['numero'],
        __('Date', 'wpack-registre-des-actes')    => wpack_actes_format_date($a['date']),
        __('Collectivité', 'wpack-registre-des-actes') => (string) wpack_actes_option('collectivite'),
        __('Matière', 'wpack-registre-des-actes') => $a['matiere'] && isset(wpack_actes_matieres()[$a['matiere']]) ? wpack_actes_matieres()[$a['matiere']] : '',
        __('Mis en ligne le', 'wpack-registre-des-actes') => wpack_actes_format_timestamp($a['mis_en_ligne']),
    );
    foreach ($lignes as $label => $val) {
        if ($val === '') continue;
        $html .= '<div><dt>' . esc_html($label) . '</dt><dd>' . esc_html($val) . '</dd></div>';
    }
    $html .= '</dl>';

    $lien = wpack_actes_lien_pdf($pid, $a, 'wpa-pdf wpa-pdf-bouton');
    if ($lien) $html .= '<p class="wpa-telecharger">' . wp_kses_post($lien) . '</p>';

    if ((int) wpack_actes_option('empreinte') && $a['sha256']) {
        $html .= '<p class="wpa-empreinte">' . esc_html__('Empreinte SHA-256 du document publié :', 'wpack-registre-des-actes')
            . ' <code>' . esc_html($a['sha256']) . '</code></p>';
    }
    $mention = (string) wpack_actes_option('mention');
    if ($mention !== '') $html .= '<p class="wpa-mention">' . esc_html($mention) . '</p>';

    $page = (int) wpack_actes_option('page_registre');
    if ($page && get_post_status($page) === 'publish') {
        $html .= '<p class="wpa-retour"><a href="' . esc_url(get_permalink($page)) . '">' . esc_html__('Voir tous les actes', 'wpack-registre-des-actes') . '</a></p>';
    }
    $html .= '</div>';
    return $html;
}, 20);

// Le résumé (stocké dans le contenu) est affiché par le filtre ci-dessus : on évite
// que des extraits automatiques n'exposent le numéro brut dans les listes du thème.
add_filter('get_the_excerpt', function ($excerpt, $post) {
    if ($post && $post->post_type === WPACK_ACTES_CPT) {
        $a = wpack_actes_get($post->ID);
        return $a['resume'] !== '' ? $a['resume'] : wpack_actes_type_label($a['type']) . ($a['date'] ? ' – ' . wpack_actes_format_date($a['date']) : '');
    }
    return $excerpt;
}, 10, 2);

// Les données mises en cache (années) sont invalidées à chaque changement.
function wpack_actes_vider_cache($post_id = 0) {
    if ($post_id && get_post_type($post_id) !== WPACK_ACTES_CPT) return;
    wp_cache_set('wpack_actes_gen', (int) wp_cache_get('wpack_actes_gen', 'wpack_actes') + 1, 'wpack_actes');
}
add_action('save_post_' . WPACK_ACTES_CPT, 'wpack_actes_vider_cache', 99);
add_action('trashed_post', 'wpack_actes_vider_cache');
add_action('untrashed_post', 'wpack_actes_vider_cache');
add_action('deleted_post', 'wpack_actes_vider_cache');
