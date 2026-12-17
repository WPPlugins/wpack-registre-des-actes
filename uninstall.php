<?php
// Exécuté uniquement lors de la désinstallation via l'écran Extensions de WordPress.
// Les actes publiés NE SONT PAS supprimés : ce sont des documents administratifs qui
// doivent rester conservés. Seuls les réglages de l'extension sont effacés.
if (!defined('WP_UNINSTALL_PLUGIN')) die();

delete_option('wpack_actes_reglages');
