<?php
/**
 * Cœur : type de contenu « Acte », listes de référence, horodatage de mise en
 * ligne, empreinte d'intégrité et protection des PDF publiés.
 *
 * Base légale : art. L2131-1 et R2131-1 du CGCT (réforme du 1er juillet 2022).
 * L'acte est mis en ligne « dans son intégralité, sous un format non modifiable
 * et dans des conditions propres à en assurer la conservation, à en garantir
 * l'intégrité et à en effectuer le téléchargement », avec sa date de mise en ligne.
 */

defined('ABSPATH') or die();

// ── Listes de référence ──────────────────────────────────────────────────────

function wpack_actes_types() {
    return array(
        'deliberation'        => __('Délibération', 'wpack-registre-des-actes'),
        'liste_deliberations' => __('Liste des délibérations', 'wpack-registre-des-actes'),
        'proces_verbal'       => __('Procès-verbal de séance', 'wpack-registre-des-actes'),
        'arrete'              => __('Arrêté', 'wpack-registre-des-actes'),
        'decision'            => __('Décision', 'wpack-registre-des-actes'),
        'autre'               => __('Autre acte', 'wpack-registre-des-actes'),
    );
}

/** Matières de premier niveau de la nomenclature ACTES (contrôle de légalité). */
function wpack_actes_matieres() {
    return array(
        '1' => __('1 – Commande publique', 'wpack-registre-des-actes'),
        '2' => __('2 – Urbanisme', 'wpack-registre-des-actes'),
        '3' => __('3 – Domaine et patrimoine', 'wpack-registre-des-actes'),
        '4' => __('4 – Fonction publique', 'wpack-registre-des-actes'),
        '5' => __('5 – Institutions et vie politique', 'wpack-registre-des-actes'),
        '6' => __('6 – Libertés publiques et pouvoirs de police', 'wpack-registre-des-actes'),
        '7' => __('7 – Finances locales', 'wpack-registre-des-actes'),
        '8' => __('8 – Domaines de compétences par thèmes', 'wpack-registre-des-actes'),
        '9' => __('9 – Autres domaines de compétences', 'wpack-registre-des-actes'),
    );
}

// ── Type de contenu ──────────────────────────────────────────────────────────

add_action('init', 'wpack_actes_register_cpt');
function wpack_actes_register_cpt() {
    register_post_type(WPACK_ACTES_CPT, array(
        'labels' => array(
            'name'               => __('Actes', 'wpack-registre-des-actes'),
            'singular_name'      => __('Acte', 'wpack-registre-des-actes'),
            'menu_name'          => __('Actes publiés', 'wpack-registre-des-actes'),
            'add_new'            => __('Publier un acte', 'wpack-registre-des-actes'),
            'add_new_item'       => __('Publier un nouvel acte', 'wpack-registre-des-actes'),
            'edit_item'          => __('Modifier l’acte', 'wpack-registre-des-actes'),
            'view_item'          => __('Voir l’acte', 'wpack-registre-des-actes'),
            'all_items'          => __('Tous les actes', 'wpack-registre-des-actes'),
            'search_items'       => __('Rechercher un acte', 'wpack-registre-des-actes'),
            'not_found'          => __('Aucun acte.', 'wpack-registre-des-actes'),
            'not_found_in_trash' => __('Aucun acte dans la corbeille.', 'wpack-registre-des-actes'),
        ),
        'public'              => true,
        'has_archive'         => false,
        'show_in_rest'        => false, // éditeur classique : les champs sont enregistrés avant l'horodatage
        'supports'            => array('title'),
        'rewrite'             => array('slug' => 'acte', 'with_front' => false),
        'menu_icon'           => 'dashicons-media-document',
        'menu_position'       => 21,
        'exclude_from_search' => false,
        'delete_with_user'    => false, // supprimer un compte ne supprime jamais les actes
    ));
}

// ── Lecture des données d'un acte ────────────────────────────────────────────

function wpack_actes_get($post_id) {
    $pdf_id = (int) get_post_meta($post_id, '_wpack_actes_pdf_id', true);
    return array(
        'type'        => (string) get_post_meta($post_id, '_wpack_actes_type', true),
        'numero'      => (string) get_post_meta($post_id, '_wpack_actes_numero', true),
        'date'        => (string) get_post_meta($post_id, '_wpack_actes_date', true),   // AAAA-MM-JJ
        'matiere'     => (string) get_post_meta($post_id, '_wpack_actes_matiere', true),
        'resume'      => (string) get_post_meta($post_id, '_wpack_actes_resume', true),
        'pdf_id'      => $pdf_id,
        'mis_en_ligne'=> (int) get_post_meta($post_id, '_wpack_actes_mis_en_ligne', true), // horodatage UTC
        'sha256'      => (string) get_post_meta($post_id, '_wpack_actes_sha256', true),
        'taille'      => (int) get_post_meta($post_id, '_wpack_actes_taille', true),
    );
}

function wpack_actes_type_label($type) {
    $types = wpack_actes_types();
    return isset($types[$type]) ? $types[$type] : $types['autre'];
}

/** Date AAAA-MM-JJ → « 12 mars 2026 » (dans la langue du site). */
function wpack_actes_format_date($ymd) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) return '';
    $ts = strtotime($ymd . ' 12:00:00 UTC');
    return $ts ? wp_date(get_option('date_format'), $ts, new DateTimeZone('UTC')) : '';
}

/** Horodatage → « 12 mars 2026 à 14 h 05 » dans le fuseau du site. */
function wpack_actes_format_timestamp($ts) {
    if (!$ts) return '';
    /* translators: 1: date, 2: time */
    return sprintf(__('%1$s à %2$s', 'wpack-registre-des-actes'),
        wp_date(get_option('date_format'), $ts),
        wp_date(get_option('time_format'), $ts));
}

function wpack_actes_is_pdf($attachment_id) {
    if (!$attachment_id || get_post_type($attachment_id) !== 'attachment') return false;
    if (get_post_mime_type($attachment_id) !== 'application/pdf') return false;
    $file = get_attached_file($attachment_id);
    if (!$file || !is_readable($file)) return false;
    // La signature %PDF- peut se trouver dans les 1 024 premiers octets.
    $head = file_get_contents($file, false, null, 0, 1024); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local de la médiathèque
    return is_string($head) && strpos($head, '%PDF-') !== false;
}

/** Le PDF peut-il être rattaché à l'acte par l'utilisateur courant ? */
function wpack_actes_pdf_autorise($attachment_id) {
    return wpack_actes_is_pdf($attachment_id) && current_user_can('edit_post', $attachment_id);
}

// ── Horodatage de mise en ligne + empreinte (une seule fois, à la publication) ─

function wpack_actes_stamp($post_id) {
    if (get_post_type($post_id) !== WPACK_ACTES_CPT) return;
    if (get_post_status($post_id) !== 'publish') return;
    if (get_post_meta($post_id, '_wpack_actes_mis_en_ligne', true)) return; // déjà horodaté : on ne touche plus

    $a    = wpack_actes_get($post_id);
    $file = wpack_actes_is_pdf($a['pdf_id']) ? get_attached_file($a['pdf_id']) : '';
    $hash = $file ? hash_file('sha256', $file) : false;
    $ok   = $hash && isset(wpack_actes_types()[$a['type']]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $a['date']);
    if (!$ok) {
        wpack_actes_refuser_publication($post_id);
        return;
    }

    /**
     * Heure de mise en ligne enregistrée (horodatage Unix). Permet à un module
     * complémentaire d'enregistrer l'heure exacte écrite sur le document, ou de
     * refuser la mise en ligne en renvoyant false (heure invérifiable).
     */
    $t = apply_filters('wpack_actes_mis_en_ligne', time(), $post_id);
    if ($t === false) {
        wpack_actes_refuser_publication($post_id, __('Publication interrompue : l’heure écrite sur le document n’a pas pu être confirmée. Cliquez de nouveau sur « Publier ».', 'wpack-registre-des-actes'));
        return;
    }
    $t = (int) $t;
    if ($t <= 0 || abs(time() - $t) > HOUR_IN_SECONDS) $t = time();

    update_post_meta($post_id, '_wpack_actes_mis_en_ligne', $t);
    update_post_meta($post_id, '_wpack_actes_sha256', $hash);
    update_post_meta($post_id, '_wpack_actes_taille', (int) filesize($file));
    wpack_actes_journal($post_id, __('Mise en ligne de l’acte.', 'wpack-registre-des-actes'));
    do_action('wpack_actes_mis_en_ligne_fait', $post_id);
}

/**
 * Un acte passé « publié » sans pouvoir être horodaté (PDF supprimé avant une
 * publication programmée, modification rapide…) repasse en brouillon : il ne
 * doit jamais être en ligne sans document ni date de mise en ligne.
 */
function wpack_actes_refuser_publication($post_id, $raison = '') {
    if ($raison === '') {
        $raison = __('Publication refusée : document PDF, type ou date manquant. L’acte est resté en brouillon.', 'wpack-registre-des-actes');
    }
    $GLOBALS['wpack_actes_refus'] = array('horodatage');
    remove_action('wp_after_insert_post', 'wpack_actes_after_insert', 10);
    wp_update_post(array('ID' => $post_id, 'post_status' => 'draft'));
    add_action('wp_after_insert_post', 'wpack_actes_after_insert', 10, 2);
    wpack_actes_journal($post_id, $raison);
    if (!is_user_logged_in()) {
        // Publication programmée : personne n'est devant l'écran, on prévient par courriel.
        wp_mail(
            get_option('admin_email'),
            /* translators: %s: site name */
            sprintf(__('[%s] Un acte n’a pas pu être publié', 'wpack-registre-des-actes'), wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)),
            sprintf(
                /* translators: 1: act title, 2: edit link */
                __("L’acte « %1\$s » devait être publié automatiquement, mais son document PDF, son type ou sa date manque. Il est resté en brouillon.\n\nPour le compléter : %2\$s", 'wpack-registre-des-actes'),
                wp_specialchars_decode(get_the_title($post_id), ENT_QUOTES),
                admin_url('post.php?post=' . (int) $post_id . '&action=edit')
            )
        );
    }
}

// L'horodatage a lieu une fois tous les champs enregistrés (y compris pour une
// publication programmée, que wp_publish_post() termine aussi par ce crochet).
add_action('wp_after_insert_post', 'wpack_actes_after_insert', 10, 2);
function wpack_actes_after_insert($post_id, $post) {
    if ($post && $post->post_type === WPACK_ACTES_CPT && $post->post_status === 'publish') {
        wpack_actes_stamp($post_id);
    }
}

/** Journal des opérations sur un acte (qui, quand, quoi). */
function wpack_actes_journal($post_id, $message) {
    $journal = get_post_meta($post_id, '_wpack_actes_journal', true);
    if (!is_array($journal)) $journal = array();
    $user = wp_get_current_user();
    $journal[] = array(
        't'   => time(),
        'uid' => $user && $user->exists() ? (int) $user->ID : 0,
        'u'   => $user && $user->exists() ? $user->display_name . ' (#' . (int) $user->ID . ')' : __('système', 'wpack-registre-des-actes'),
        'msg' => $message,
    );
    // On garde la première entrée (la mise en ligne) et les 199 plus récentes.
    if (count($journal) > 200) {
        $journal = array_merge(array_slice($journal, 0, 1), array_slice($journal, -199));
    }
    update_post_meta($post_id, '_wpack_actes_journal', $journal);
}

// ── Contrôle d'intégrité ─────────────────────────────────────────────────────

/**
 * Compare le PDF actuel à l'empreinte enregistrée à la mise en ligne.
 * Renvoie 'ok', 'modifie', 'absent' ou '' (acte pas encore mis en ligne).
 */
function wpack_actes_integrity($post_id) {
    $a = wpack_actes_get($post_id);
    if (!$a['mis_en_ligne'] || !$a['sha256']) return '';
    $file = $a['pdf_id'] ? get_attached_file($a['pdf_id']) : '';
    if (!$file || !is_readable($file)) return 'absent';
    $cache_key = 'wpack_actes_int_' . $post_id . '_' . filemtime($file) . '_' . filesize($file);
    $cached = get_transient($cache_key);
    if ($cached !== false) return $cached;
    $etat = hash_equals($a['sha256'], (string) hash_file('sha256', $file)) ? 'ok' : 'modifie';
    set_transient($cache_key, $etat, DAY_IN_SECONDS);
    return $etat;
}

/**
 * ID des actes qui protègent ce PDF : actes déjà mis en ligne (y compris à la
 * corbeille) et actes dont la publication est programmée.
 */
function wpack_actes_using_pdf($attachment_id) {
    $ids = get_posts(array(
        'post_type'      => WPACK_ACTES_CPT,
        'post_status'    => array_keys(get_post_stati()),
        'fields'         => 'ids',
        'posts_per_page' => 50,
        'no_found_rows'  => true,
        'meta_key'       => '_wpack_actes_pdf_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        'meta_value'     => (int) $attachment_id,  // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
    ));
    return array_values(array_filter($ids, function ($id) {
        return get_post_meta($id, '_wpack_actes_mis_en_ligne', true) || get_post_status($id) === 'future';
    }));
}

// Un PDF publié ne peut pas être supprimé de la médiathèque (conservation).
add_filter('pre_delete_attachment', function ($delete, $post) {
    if ($post && wpack_actes_using_pdf($post->ID)) {
        return false;
    }
    return $delete;
}, 10, 2);

// Dans la médiathèque, on explique pourquoi ce PDF ne peut pas être supprimé.
add_filter('attachment_fields_to_edit', function ($fields, $post) {
    if ($post && $post->post_mime_type === 'application/pdf' && wpack_actes_using_pdf($post->ID)) {
        $fields['wpack_actes_protege'] = array(
            'label' => __('Acte publié', 'wpack-registre-des-actes'),
            'input' => 'html',
            'html'  => '<p>' . esc_html__('Ce PDF est le document d’un acte publié ou programmé. Il est conservé et ne peut pas être supprimé.', 'wpack-registre-des-actes') . '</p>',
        );
    }
    return $fields;
}, 10, 2);

// Un acte mis en ligne doit rester consultable : seuls les administrateurs
// peuvent le supprimer définitivement.
add_filter('map_meta_cap', function ($caps, $cap, $user_id, $args) {
    if ($cap !== 'delete_post' || empty($args[0])) return $caps;
    $post_id = (int) $args[0];
    if (get_post_type($post_id) === WPACK_ACTES_CPT
        && get_post_meta($post_id, '_wpack_actes_mis_en_ligne', true)
        && !user_can($user_id, 'manage_options')) {
        $caps[] = 'do_not_allow';
    }
    return $caps;
}, 10, 4);
