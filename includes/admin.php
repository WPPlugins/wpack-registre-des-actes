<?php
/**
 * Administration : saisie d'un acte, contrôles avant publication, verrouillage
 * du PDF une fois l'acte mis en ligne, colonnes de la liste.
 */

defined('ABSPATH') or die();

// ── Scripts de l'écran d'édition ─────────────────────────────────────────────

add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== WPACK_ACTES_CPT) return;
    wp_enqueue_style('wpack-actes-admin', WPACK_ACTES_URL . 'assets/admin.css', array(), WPACK_ACTES_VERSION);
    if ($hook === 'post.php' || $hook === 'post-new.php') {
        wp_enqueue_media();
        wp_enqueue_script('wpack-actes-admin', WPACK_ACTES_URL . 'assets/admin.js', array('jquery'), WPACK_ACTES_VERSION, true);
        wp_localize_script('wpack-actes-admin', 'wpackActes', array(
            'frameTitle'  => __('Choisir le PDF de l’acte', 'wpack-registre-des-actes'),
            'frameButton' => __('Utiliser ce PDF', 'wpack-registre-des-actes'),
            'notPdf'      => __('Ce fichier n’est pas un PDF. Choisissez un fichier PDF.', 'wpack-registre-des-actes'),
        ));
    }
});

// Le titre de l'acte est son objet.
add_filter('enter_title_here', function ($text, $post) {
    return $post->post_type === WPACK_ACTES_CPT ? __('Objet de l’acte', 'wpack-registre-des-actes') : $text;
}, 10, 2);

// ── Boîte de saisie ──────────────────────────────────────────────────────────

add_action('add_meta_boxes_' . WPACK_ACTES_CPT, function () {
    add_meta_box('wpack_actes_details', __('Acte', 'wpack-registre-des-actes'), 'wpack_actes_render_box', WPACK_ACTES_CPT, 'normal', 'high');
    add_meta_box('wpack_actes_journal', __('Journal', 'wpack-registre-des-actes'), 'wpack_actes_render_journal', WPACK_ACTES_CPT, 'side', 'low');
});

function wpack_actes_render_box($post) {
    $a      = wpack_actes_get($post->ID);
    $locked = $a['mis_en_ligne'] > 0;
    wp_nonce_field('wpack_actes_save_' . $post->ID, 'wpack_actes_nonce');
    ?>
    <table class="form-table wpa-form" role="presentation">
        <tr>
            <th scope="row"><label for="wpack_actes_type"><?php esc_html_e('Type d’acte', 'wpack-registre-des-actes'); ?> <span class="wpa-req">*</span></label></th>
            <td>
                <select id="wpack_actes_type" name="wpack_actes_type" required>
                    <option value=""><?php esc_html_e('— Choisir —', 'wpack-registre-des-actes'); ?></option>
                    <?php foreach (wpack_actes_types() as $k => $label) : ?>
                        <option value="<?php echo esc_attr($k); ?>" <?php selected($a['type'], $k); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="wpack_actes_numero"><?php esc_html_e('Numéro', 'wpack-registre-des-actes'); ?></label></th>
            <td>
                <input type="text" id="wpack_actes_numero" name="wpack_actes_numero" value="<?php echo esc_attr($a['numero']); ?>" class="regular-text" maxlength="50" placeholder="2026-045">
                <p class="description"><?php esc_html_e('Le numéro tel qu’il figure sur l’acte. Recommandé pour les délibérations.', 'wpack-registre-des-actes'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="wpack_actes_date"><?php esc_html_e('Date de l’acte ou de la séance', 'wpack-registre-des-actes'); ?> <span class="wpa-req">*</span></label></th>
            <td>
                <input type="date" id="wpack_actes_date" name="wpack_actes_date" value="<?php echo esc_attr($a['date']); ?>" required>
                <p class="description"><?php esc_html_e('Pour une délibération, une liste des délibérations ou un procès-verbal : la date de la séance du conseil.', 'wpack-registre-des-actes'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="wpack_actes_matiere"><?php esc_html_e('Matière', 'wpack-registre-des-actes'); ?></label></th>
            <td>
                <select id="wpack_actes_matiere" name="wpack_actes_matiere">
                    <option value=""><?php esc_html_e('— Non précisée —', 'wpack-registre-des-actes'); ?></option>
                    <?php foreach (wpack_actes_matieres() as $k => $label) : ?>
                        <option value="<?php echo esc_attr($k); ?>" <?php selected($a['matiere'], (string) $k); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="description"><?php esc_html_e('Facultatif. Nomenclature utilisée pour la transmission au contrôle de légalité.', 'wpack-registre-des-actes'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="wpack_actes_resume"><?php esc_html_e('Résumé', 'wpack-registre-des-actes'); ?></label></th>
            <td>
                <textarea id="wpack_actes_resume" name="wpack_actes_resume" rows="3" class="large-text"><?php echo esc_textarea($a['resume']); ?></textarea>
                <p class="description"><?php esc_html_e('Facultatif. Quelques lignes pour expliquer la décision aux habitants.', 'wpack-registre-des-actes'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Document PDF', 'wpack-registre-des-actes'); ?> <span class="wpa-req">*</span></th>
            <td>
                <?php if ($locked) : ?>
                    <?php $url = wp_get_attachment_url($a['pdf_id']); ?>
                    <p><strong><?php echo esc_html($url ? wp_basename($url) : __('(fichier introuvable)', 'wpack-registre-des-actes')); ?></strong>
                        <?php if ($url) : ?> — <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php esc_html_e('ouvrir', 'wpack-registre-des-actes'); ?></a><?php endif; ?></p>
                    <p class="wpa-locked">
                        <?php
                        /* translators: %s: date and time */
                        printf(esc_html__('Mis en ligne le %s. Le document ne peut plus être remplacé : pour corriger une erreur, publiez un nouvel acte.', 'wpack-registre-des-actes'), esc_html(wpack_actes_format_timestamp($a['mis_en_ligne'])));
                        ?>
                    </p>
                    <p class="description"><?php esc_html_e('Empreinte SHA-256 :', 'wpack-registre-des-actes'); ?> <code class="wpa-hash"><?php echo esc_html($a['sha256']); ?></code></p>
                    <?php wpack_actes_render_integrity(wpack_actes_integrity($post->ID)); ?>
                <?php else : ?>
                    <input type="hidden" id="wpack_actes_pdf_id" name="wpack_actes_pdf_id" value="<?php echo esc_attr($a['pdf_id'] ?: ''); ?>">
                    <p id="wpack_actes_pdf_name"><?php echo $a['pdf_id'] ? esc_html(wp_basename((string) wp_get_attachment_url($a['pdf_id']))) : esc_html__('Aucun document choisi.', 'wpack-registre-des-actes'); ?></p>
                    <p>
                        <button type="button" class="button" id="wpack_actes_pdf_choose"><?php esc_html_e('Choisir ou envoyer le PDF', 'wpack-registre-des-actes'); ?></button>
                        <button type="button" class="button-link wpa-remove" id="wpack_actes_pdf_remove" <?php echo $a['pdf_id'] ? '' : 'hidden'; ?>><?php esc_html_e('Retirer', 'wpack-registre-des-actes'); ?></button>
                    </p>
                    <p class="description"><?php esc_html_e('L’acte complet, signé, au format PDF. À la publication, la date et l’heure de mise en ligne sont enregistrées automatiquement, ainsi qu’une empreinte qui permet de prouver que le document n’a pas été modifié.', 'wpack-registre-des-actes'); ?></p>
                <?php endif; ?>
            </td>
        </tr>
    </table>
    <?php
}

function wpack_actes_render_integrity($etat) {
    if ($etat === 'ok') {
        echo '<p class="wpa-ok">' . esc_html__('Contrôle d’intégrité : le fichier en ligne est identique à celui publié.', 'wpack-registre-des-actes') . '</p>';
    } elseif ($etat === 'modifie') {
        echo '<p class="wpa-alert">' . esc_html__('Attention : le fichier en ligne ne correspond plus à celui publié. Il a été remplacé sur le serveur.', 'wpack-registre-des-actes') . '</p>';
    } elseif ($etat === 'absent') {
        echo '<p class="wpa-alert">' . esc_html__('Attention : le fichier PDF est introuvable sur le serveur.', 'wpack-registre-des-actes') . '</p>';
    }
}

function wpack_actes_render_journal($post) {
    $journal = get_post_meta($post->ID, '_wpack_actes_journal', true);
    if (!is_array($journal) || !$journal) {
        echo '<p>' . esc_html__('Rien pour l’instant.', 'wpack-registre-des-actes') . '</p>';
        return;
    }
    echo '<ul class="wpa-journal">';
    foreach (array_reverse($journal) as $l) {
        echo '<li><span>' . esc_html(wpack_actes_format_timestamp((int) $l['t'])) . ' — ' . esc_html($l['u']) . '</span><br>' . esc_html($l['msg']) . '</li>';
    }
    echo '</ul>';
}

// ── Contrôles avant enregistrement ───────────────────────────────────────────

function wpack_actes_posted_nonce_ok($post_id) {
    return isset($_POST['wpack_actes_nonce'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wpack_actes_nonce'])), 'wpack_actes_save_' . $post_id);
}

function wpack_actes_valid_date($ymd) {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) return false;
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/**
 * Valeurs saisies dans le formulaire de l'acte, nettoyées. Tableau vide si le
 * formulaire n'a pas été envoyé (modification rapide, XML-RPC, code) ou si son
 * jeton de sécurité est invalide.
 */
function wpack_actes_posted_values($post_id) {
    if (!isset($_POST['wpack_actes_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wpack_actes_nonce'])), 'wpack_actes_save_' . $post_id)) {
        return array();
    }
    return array(
        'type'    => isset($_POST['wpack_actes_type']) ? sanitize_key(wp_unslash($_POST['wpack_actes_type'])) : '',
        'date'    => isset($_POST['wpack_actes_date']) ? sanitize_text_field(wp_unslash($_POST['wpack_actes_date'])) : '',
        'numero'  => isset($_POST['wpack_actes_numero']) ? sanitize_text_field(wp_unslash($_POST['wpack_actes_numero'])) : '',
        'matiere' => isset($_POST['wpack_actes_matiere']) ? sanitize_key(wp_unslash($_POST['wpack_actes_matiere'])) : '',
        'resume'  => isset($_POST['wpack_actes_resume']) ? sanitize_textarea_field(wp_unslash($_POST['wpack_actes_resume'])) : '',
        'pdf_id'  => isset($_POST['wpack_actes_pdf_id']) ? absint($_POST['wpack_actes_pdf_id']) : 0,
    );
}

/**
 * Avant l'écriture en base : refuse la publication d'un acte incomplet (le remet
 * en brouillon) et recopie numéro et résumé dans les champs standard, pour que
 * la recherche de WordPress les trouve. Sans le formulaire de l'acte
 * (modification rapide ou groupée, XML-RPC), le contrôle porte sur les données
 * déjà enregistrées.
 */
add_filter('wp_insert_post_data', function ($data, $postarr) {
    if ($data['post_type'] !== WPACK_ACTES_CPT) return $data;
    $post_id = isset($postarr['ID']) ? (int) $postarr['ID'] : 0;
    if (!$post_id) return $data;

    $stored = wpack_actes_get($post_id);
    $locked = $stored['mis_en_ligne'] > 0;
    $posted = wpack_actes_posted_values($post_id);

    if ($posted) {
        $type   = $posted['type'];
        $date   = $posted['date'];
        $pdf_id = $locked ? $stored['pdf_id'] : $posted['pdf_id'];
        $data['post_excerpt'] = wp_slash($posted['numero']);
        $data['post_content'] = wp_slash($posted['resume']);
        $pdf_ok = $locked || wpack_actes_pdf_autorise($pdf_id);
    } else {
        $type   = $stored['type'];
        $date   = $stored['date'];
        $pdf_ok = wpack_actes_is_pdf($stored['pdf_id']);
    }

    if (in_array($data['post_status'], array('publish', 'future'), true) && !$locked) {
        $manque = array();
        if (!isset(wpack_actes_types()[$type])) $manque[] = 'type';
        if (!wpack_actes_valid_date($date))     $manque[] = 'date';
        if (trim((string) $data['post_title']) === '') $manque[] = 'objet';
        if (!$pdf_ok)                           $manque[] = 'pdf';
        if ($manque) {
            $data['post_status'] = 'draft';
            $GLOBALS['wpack_actes_refus'] = $manque;
        }
    }
    return $data;
}, 10, 2);

add_filter('redirect_post_location', function ($location, $post_id) {
    if (!empty($GLOBALS['wpack_actes_refus']) && get_post_type($post_id) === WPACK_ACTES_CPT) {
        $location = remove_query_arg('message', $location);
        $location = add_query_arg('wpack_actes_refus', implode(',', array_map('sanitize_key', $GLOBALS['wpack_actes_refus'])), $location);
    }
    return $location;
}, 10, 2);

add_action('admin_notices', function () {
    if (empty($_GET['wpack_actes_refus']) || !is_string($_GET['wpack_actes_refus'])) return; // phpcs:ignore WordPress.Security.NonceVerification -- affichage seul
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== WPACK_ACTES_CPT) return;
    $libelles = array(
        'type'  => __('le type d’acte', 'wpack-registre-des-actes'),
        'date'  => __('la date', 'wpack-registre-des-actes'),
        'objet' => __('l’objet (titre)', 'wpack-registre-des-actes'),
        'pdf'   => __('le document PDF', 'wpack-registre-des-actes'),
    );
    $brut = sanitize_text_field(wp_unslash($_GET['wpack_actes_refus'])); // phpcs:ignore WordPress.Security.NonceVerification
    if ($brut === 'horodatage') {
        echo '<div class="notice notice-error"><p>'
            . esc_html__('L’acte n’a pas été publié et reste en brouillon : sa mise en ligne n’a pas pu être enregistrée. Le journal de l’acte, à droite, en donne la raison.', 'wpack-registre-des-actes')
            . '</p></div>';
        return;
    }
    if ($brut === 'garde') {
        echo '<div class="notice notice-warning"><p>'
            . esc_html__('Un acte en ligne doit garder un type et une date : les valeurs précédentes ont été conservées.', 'wpack-registre-des-actes')
            . '</p></div>';
        return;
    }
    $manque = array();
    foreach (explode(',', $brut) as $k) {
        if (isset($libelles[$k])) $manque[] = $libelles[$k];
    }
    if (!$manque) return;
    echo '<div class="notice notice-error"><p>'
        . esc_html__('L’acte n’a pas été publié et reste en brouillon. Il manque :', 'wpack-registre-des-actes') . ' '
        . esc_html(implode(', ', $manque)) . '.</p></div>';
});

// ── Enregistrement des champs ────────────────────────────────────────────────

add_action('save_post_' . WPACK_ACTES_CPT, function ($post_id, $post) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    $p = wpack_actes_posted_values($post_id);
    if (!$p || !current_user_can('edit_post', $post_id)) return;

    $avant  = wpack_actes_get($post_id);
    $locked = $avant['mis_en_ligne'] > 0;

    $type    = isset(wpack_actes_types()[$p['type']]) ? $p['type'] : '';
    $date    = wpack_actes_valid_date($p['date']) ? $p['date'] : '';
    $matiere = isset(wpack_actes_matieres()[$p['matiere']]) ? $p['matiere'] : '';
    $ignores = array();
    if ($locked) {
        // Un acte en ligne garde toujours un type et une date valides.
        if ($type === '') { $type = $avant['type']; $ignores[] = 'type'; }
        if ($date === '') { $date = $avant['date']; $ignores[] = 'date'; }
    }

    $valeurs = array(
        '_wpack_actes_type'    => $type,
        '_wpack_actes_numero'  => $p['numero'],
        '_wpack_actes_date'    => $date,
        '_wpack_actes_matiere' => $matiere,
        '_wpack_actes_resume'  => $p['resume'],
    );
    if (!$locked) {
        $valeurs['_wpack_actes_pdf_id'] = wpack_actes_pdf_autorise($p['pdf_id']) ? $p['pdf_id'] : 0;
    }

    // Après la mise en ligne, toute correction des informations est tracée.
    $noms = array(
        '_wpack_actes_type'    => __('type', 'wpack-registre-des-actes'),
        '_wpack_actes_numero'  => __('numéro', 'wpack-registre-des-actes'),
        '_wpack_actes_date'    => __('date', 'wpack-registre-des-actes'),
        '_wpack_actes_matiere' => __('matière', 'wpack-registre-des-actes'),
        '_wpack_actes_resume'  => __('résumé', 'wpack-registre-des-actes'),
    );
    $changes = array();
    foreach ($valeurs as $key => $val) {
        if ((string) get_post_meta($post_id, $key, true) !== (string) $val) {
            if ($locked && isset($noms[$key])) $changes[] = $noms[$key];
            if ($val === '' || $val === 0) delete_post_meta($post_id, $key);
            else update_post_meta($post_id, $key, $val);
        }
    }
    if ($locked && $changes) {
        /* translators: %s: list of changed fields */
        wpack_actes_journal($post_id, sprintf(__('Informations corrigées : %s.', 'wpack-registre-des-actes'), implode(', ', $changes)));
    }
    if ($ignores) {
        $GLOBALS['wpack_actes_refus'] = array('garde');
    }
    // L'horodatage a lieu ensuite, sur wp_after_insert_post (voir core.php).
}, 10, 2);

// Changement d'objet après mise en ligne : tracé aussi.
add_action('post_updated', function ($post_id, $apres, $avant) {
    if ($apres->post_type !== WPACK_ACTES_CPT) return;
    if (!get_post_meta($post_id, '_wpack_actes_mis_en_ligne', true)) return;
    if ($apres->post_title !== $avant->post_title) {
        /* translators: 1: old title, 2: new title */
        wpack_actes_journal($post_id, sprintf(__('Objet modifié : « %1$s » devient « %2$s ».', 'wpack-registre-des-actes'), $avant->post_title, $apres->post_title));
    }
    if ($apres->post_status !== $avant->post_status) {
        /* translators: 1: old status, 2: new status */
        wpack_actes_journal($post_id, sprintf(__('Statut modifié : %1$s → %2$s.', 'wpack-registre-des-actes'), $avant->post_status, $apres->post_status));
    }
}, 10, 3);

// ── Liste des actes dans l'administration ────────────────────────────────────

add_filter('manage_' . WPACK_ACTES_CPT . '_posts_columns', function ($cols) {
    $new = array();
    foreach ($cols as $k => $v) {
        if ($k === 'title') {
            $new['wpack_actes_numero'] = __('N°', 'wpack-registre-des-actes');
            $new['title']      = __('Objet', 'wpack-registre-des-actes');
            $new['wpack_actes_type']   = __('Type', 'wpack-registre-des-actes');
            $new['wpack_actes_date']   = __('Date de l’acte', 'wpack-registre-des-actes');
            $new['wpack_actes_ligne']  = __('Mis en ligne', 'wpack-registre-des-actes');
            $new['wpack_actes_integ']  = __('Intégrité', 'wpack-registre-des-actes');
        } elseif ($k !== 'date') {
            $new[$k] = $v;
        }
    }
    return $new;
});

add_action('manage_' . WPACK_ACTES_CPT . '_posts_custom_column', function ($col, $post_id) {
    $a = wpack_actes_get($post_id);
    switch ($col) {
        case 'wpack_actes_numero': echo esc_html($a['numero']); break;
        case 'wpack_actes_type':   echo esc_html($a['type'] ? wpack_actes_type_label($a['type']) : '—'); break;
        case 'wpack_actes_date':   echo esc_html(wpack_actes_format_date($a['date']) ?: '—'); break;
        case 'wpack_actes_ligne':  echo esc_html($a['mis_en_ligne'] ? wpack_actes_format_timestamp($a['mis_en_ligne']) : __('Non publié', 'wpack-registre-des-actes')); break;
        case 'wpack_actes_integ':
            $e = wpack_actes_integrity($post_id);
            if ($e === 'ok')          echo '<span class="wpa-ok">' . esc_html__('Intègre', 'wpack-registre-des-actes') . '</span>';
            elseif ($e === 'modifie') echo '<span class="wpa-alert">' . esc_html__('Fichier modifié', 'wpack-registre-des-actes') . '</span>';
            elseif ($e === 'absent')  echo '<span class="wpa-alert">' . esc_html__('Fichier absent', 'wpack-registre-des-actes') . '</span>';
            else echo '—';
            break;
    }
}, 10, 2);

add_filter('manage_edit-' . WPACK_ACTES_CPT . '_sortable_columns', function ($cols) {
    $cols['wpack_actes_date']  = 'wpack_actes_date';
    $cols['wpack_actes_ligne'] = 'wpack_actes_ligne';
    return $cols;
});

// Filtre par type au-dessus de la liste.
add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== WPACK_ACTES_CPT) return;
    $cur = (isset($_GET['wpack_actes_type']) && is_string($_GET['wpack_actes_type'])) ? sanitize_key(wp_unslash($_GET['wpack_actes_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    echo '<label class="screen-reader-text" for="wpack_actes_type_filtre">' . esc_html__('Filtrer par type', 'wpack-registre-des-actes') . '</label>';
    echo '<select name="wpack_actes_type" id="wpack_actes_type_filtre"><option value="">' . esc_html__('Tous les types', 'wpack-registre-des-actes') . '</option>';
    foreach (wpack_actes_types() as $k => $label) {
        echo '<option value="' . esc_attr($k) . '"' . selected($cur, $k, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
});

add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== WPACK_ACTES_CPT) return;
    $type = (isset($_GET['wpack_actes_type']) && is_string($_GET['wpack_actes_type'])) ? sanitize_key(wp_unslash($_GET['wpack_actes_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    $meta = array();
    if ($type && isset(wpack_actes_types()[$type])) {
        $meta[] = array('key' => '_wpack_actes_type', 'value' => $type);
    }
    // Tri sur une donnée que les brouillons n'ont pas toujours : on garde aussi ceux-là.
    $tris = array('wpack_actes_date' => array('_wpack_actes_date', 'CHAR'), 'wpack_actes_ligne' => array('_wpack_actes_mis_en_ligne', 'NUMERIC'));
    $orderby = $q->get('orderby');
    if (is_string($orderby) && isset($tris[$orderby])) {
        list($cle, $genre) = $tris[$orderby];
        $meta[] = array(
            'relation'  => 'OR',
            'tri_ok'    => array('key' => $cle, 'compare' => 'EXISTS', 'type' => $genre),
            'tri_vide'  => array('key' => $cle, 'compare' => 'NOT EXISTS'),
        );
        $q->set('orderby', array('tri_ok' => strtoupper((string) $q->get('order')) === 'ASC' ? 'ASC' : 'DESC', 'date' => 'DESC'));
    }
    if ($meta) {
        $q->set('meta_query', $meta); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
    }
});

// Rappel sur la suppression des actes : dans l'onglet « Aide » de la liste, pas en bandeau.
add_action('load-edit.php', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'edit-' . WPACK_ACTES_CPT) return;
    $screen->add_help_tab(array(
        'id'      => 'wpack-actes-suppression',
        'title'   => __('Supprimer un acte', 'wpack-registre-des-actes'),
        'content' => '<p>' . esc_html__('Un acte publié doit rester consultable en ligne de façon permanente. Évitez de supprimer un acte déjà mis en ligne ; publiez plutôt un acte rectificatif.', 'wpack-registre-des-actes') . '</p>',
    ));
});
