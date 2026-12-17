<?php
/**
 * Réglages : nom de la collectivité, page du registre, mention « copie papier »,
 * nombre d'actes par page, affichage de l'empreinte.
 */

defined('ABSPATH') or die();

function wpack_actes_option($key) {
    $defaults = array(
        'collectivite'  => '',
        'page_registre' => 0,
        'mention'       => __('Toute personne peut obtenir une copie papier de cet acte sur simple demande auprès de la mairie.', 'wpack-registre-des-actes'),
        'par_page'      => 20,
        'empreinte'     => 1,
    );
    $opts = get_option('wpack_actes_reglages', array());
    if (!is_array($opts)) $opts = array();
    return array_key_exists($key, $opts) ? $opts[$key] : $defaults[$key];
}

add_action('admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=' . WPACK_ACTES_CPT,
        __('Réglages de la publication des actes', 'wpack-registre-des-actes'),
        __('Réglages', 'wpack-registre-des-actes'),
        'manage_options',
        'wpack-actes-reglages',
        'wpack_actes_render_settings'
    );
});

add_action('admin_init', function () {
    register_setting('wpack_actes', 'wpack_actes_reglages', array(
        'type'              => 'array',
        'sanitize_callback' => 'wpack_actes_sanitize_settings',
        'default'           => array(),
    ));
});

function wpack_actes_sanitize_settings($in) {
    $in = is_array($in) ? $in : array();
    return array(
        'collectivite'  => isset($in['collectivite']) ? sanitize_text_field($in['collectivite']) : '',
        'page_registre' => isset($in['page_registre']) ? absint($in['page_registre']) : 0,
        'mention'       => isset($in['mention']) ? sanitize_textarea_field($in['mention']) : '',
        'par_page'      => isset($in['par_page']) ? min(100, max(5, absint($in['par_page']))) : 20,
        'empreinte'     => empty($in['empreinte']) ? 0 : 1,
    );
}

function wpack_actes_render_settings() {
    if (!current_user_can('manage_options')) return;
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Réglages de la publication des actes', 'wpack-registre-des-actes'); ?></h1>
        <form method="post" action="options.php">
            <?php settings_fields('wpack_actes'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="wpack_actes_collectivite"><?php esc_html_e('Nom de la collectivité', 'wpack-registre-des-actes'); ?></label></th>
                    <td><input type="text" id="wpack_actes_collectivite" name="wpack_actes_reglages[collectivite]" value="<?php echo esc_attr(wpack_actes_option('collectivite')); ?>" class="regular-text" placeholder="<?php esc_attr_e('Commune de …', 'wpack-registre-des-actes'); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="wpack_actes_page_registre"><?php esc_html_e('Page du registre des actes', 'wpack-registre-des-actes'); ?></label></th>
                    <td>
                        <?php
                        wp_dropdown_pages(array(
                            'name'              => 'wpack_actes_reglages[page_registre]',
                            'id'                => 'wpack_actes_page_registre',
                            'selected'          => (int) wpack_actes_option('page_registre'),
                            'show_option_none'  => esc_html__('— Aucune —', 'wpack-registre-des-actes'),
                            'option_none_value' => '0',
                        ));
                        ?>
                        <p class="description"><?php esc_html_e('La page où vous avez placé le code [wpack_actes]. Chaque acte affichera un lien de retour vers elle.', 'wpack-registre-des-actes'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wpack_actes_mention"><?php esc_html_e('Mention sous chaque acte', 'wpack-registre-des-actes'); ?></label></th>
                    <td>
                        <textarea id="wpack_actes_mention" name="wpack_actes_reglages[mention]" rows="2" class="large-text"><?php echo esc_textarea(wpack_actes_option('mention')); ?></textarea>
                        <p class="description"><?php esc_html_e('La loi permet à toute personne de demander une copie papier d’un acte publié en ligne.', 'wpack-registre-des-actes'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wpack_actes_par_page"><?php esc_html_e('Actes par page', 'wpack-registre-des-actes'); ?></label></th>
                    <td><input type="number" id="wpack_actes_par_page" name="wpack_actes_reglages[par_page]" value="<?php echo esc_attr((int) wpack_actes_option('par_page')); ?>" min="5" max="100" class="small-text"></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Empreinte du document', 'wpack-registre-des-actes'); ?></th>
                    <td><label><input type="checkbox" name="wpack_actes_reglages[empreinte]" value="1" <?php checked((int) wpack_actes_option('empreinte'), 1); ?>> <?php esc_html_e('Afficher l’empreinte SHA-256 sur la page de chaque acte (preuve que le document n’a pas été modifié).', 'wpack-registre-des-actes'); ?></label></td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>

        <h2><?php esc_html_e('Afficher les actes sur le site', 'wpack-registre-des-actes'); ?></h2>
        <p><?php esc_html_e('Placez l’un de ces codes dans une page (bloc « Code court ») :', 'wpack-registre-des-actes'); ?></p>
        <ul class="ul-disc">
            <li><code>[wpack_actes]</code> — <?php esc_html_e('le registre complet, avec recherche et filtres par type et par année ;', 'wpack-registre-des-actes'); ?></li>
            <li><code>[wpack_actes recents="1"]</code> — <?php esc_html_e('les actes mis en ligne depuis moins de deux mois (durée minimale de publicité), par exemple en page d’accueil ;', 'wpack-registre-des-actes'); ?></li>
            <li><code>[wpack_actes type="deliberation,liste_deliberations,proces_verbal"]</code> — <?php esc_html_e('seulement certains types d’actes.', 'wpack-registre-des-actes'); ?></li>
        </ul>
        <p class="description"><?php esc_html_e('Types possibles : deliberation, liste_deliberations, proces_verbal, arrete, decision, autre.', 'wpack-registre-des-actes'); ?></p>
    </div>
    <?php
}
