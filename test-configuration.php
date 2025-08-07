<?php
/**
 * Script de test pour vérifier la configuration CinetPay
 * 
 * Ce script vérifie :
 * 1. La configuration RCP
 * 2. Les credentials CinetPay
 * 3. L'accessibilité des URLs
 * 4. La configuration de la page de retour
 * 
 * Utilisation : Placez ce fichier dans la racine de votre site WordPress
 * et accédez-y via : https://votresite.com/test-configuration.php
 */

// Charger WordPress
require_once( dirname( __FILE__ ) . '/wp-load.php' );

// Vérifier que l'utilisateur est admin
if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( 'Accès refusé' );
}

// Désactiver l'affichage des erreurs pour un affichage propre
error_reporting( 0 );
ini_set( 'display_errors', 0 );

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test Configuration CinetPay</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .success { background: #d4edda; border-color: #c3e6cb; color: #155724; }
        .error { background: #f8d7da; border-color: #f5c6cb; color: #721c24; }
        .warning { background: #fff3cd; border-color: #ffeaa7; color: #856404; }
        .info { background: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
        .test-item { margin: 10px 0; padding: 10px; background: rgba(255,255,255,0.5); border-radius: 3px; }
        .status { font-weight: bold; }
        .status.ok { color: #28a745; }
        .status.error { color: #dc3545; }
        .status.warning { color: #ffc107; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔧 Test Configuration CinetPay pour RCP</h1>
    
    <?php
    // Test 1: Vérifier que RCP est installé et activé
    echo '<div class="test-section info">';
    echo '<h2>1. Vérification Restrict Content Pro</h2>';
    
    if ( ! is_plugin_active( 'restrict-content-pro/restrict-content-pro.php' ) ) {
        echo '<div class="test-item error">';
        echo '<span class="status error">❌ ERREUR</span> Restrict Content Pro n\'est pas activé';
        echo '</div>';
    } else {
        echo '<div class="test-item success">';
        echo '<span class="status ok">✅ OK</span> Restrict Content Pro est activé';
        echo '</div>';
    }
    echo '</div>';

    // Test 2: Vérifier la configuration RCP
    echo '<div class="test-section info">';
    echo '<h2>2. Configuration RCP</h2>';
    
    $rcp_options = get_option( 'rcp_settings' );
    
    // Vérifier la page de redirection
    if ( empty( $rcp_options['redirect'] ) ) {
        echo '<div class="test-item error">';
        echo '<span class="status error">❌ ERREUR</span> Page de redirection non configurée dans RCP';
        echo '</div>';
    } else {
        $redirect_page = get_post( $rcp_options['redirect'] );
        if ( $redirect_page ) {
            echo '<div class="test-item success">';
            echo '<span class="status ok">✅ OK</span> Page de redirection configurée : ' . esc_html( $redirect_page->post_title );
            echo '<br><small>URL : ' . esc_url( get_permalink( $redirect_page->ID ) ) . '</small>';
            echo '</div>';
        } else {
            echo '<div class="test-item error">';
            echo '<span class="status error">❌ ERREUR</span> Page de redirection introuvable (ID: ' . esc_html( $rcp_options['redirect'] ) . ')';
            echo '</div>';
        }
    }
    
    // Vérifier la devise
    if ( empty( $rcp_options['currency'] ) ) {
        echo '<div class="test-item warning">';
        echo '<span class="status warning">⚠️ ATTENTION</span> Devise non configurée dans RCP';
        echo '</div>';
    } else {
        echo '<div class="test-item success">';
        echo '<span class="status ok">✅ OK</span> Devise configurée : ' . esc_html( $rcp_options['currency'] );
        echo '</div>';
    }
    echo '</div>';

    // Test 3: Vérifier les credentials CinetPay
    echo '<div class="test-section info">';
    echo '<h2>3. Credentials CinetPay</h2>';
    
    $is_sandbox = rcp_is_sandbox();
    echo '<div class="test-item info">';
    echo '<span class="status">ℹ️ INFO</span> Mode : ' . ( $is_sandbox ? 'Sandbox (Test)' : 'Production (Live)' );
    echo '</div>';
    
    if ( $is_sandbox ) {
        $site_id = $rcp_options['cinetpay_sandbox_site_id'] ?? '';
        $api_key = $rcp_options['cinetpay_sandbox_api_key'] ?? '';
        $secret_key = $rcp_options['cinetpay_sandbox_secret_key'] ?? '';
    } else {
        $site_id = $rcp_options['cinetpay_live_site_id'] ?? '';
        $api_key = $rcp_options['cinetpay_live_api_key'] ?? '';
        $secret_key = $rcp_options['cinetpay_live_secret_key'] ?? '';
    }
    
    if ( empty( $site_id ) ) {
        echo '<div class="test-item error">';
        echo '<span class="status error">❌ ERREUR</span> Site ID manquant';
        echo '</div>';
    } else {
        echo '<div class="test-item success">';
        echo '<span class="status ok">✅ OK</span> Site ID configuré';
        echo '</div>';
    }
    
    if ( empty( $api_key ) ) {
        echo '<div class="test-item error">';
        echo '<span class="status error">❌ ERREUR</span> API Key manquante';
        echo '</div>';
    } else {
        echo '<div class="test-item success">';
        echo '<span class="status ok">✅ OK</span> API Key configurée';
        echo '</div>';
    }
    
    if ( empty( $secret_key ) ) {
        echo '<div class="test-item error">';
        echo '<span class="status error">❌ ERREUR</span> Secret Key manquant';
        echo '</div>';
    } else {
        echo '<div class="test-item success">';
        echo '<span class="status ok">✅ OK</span> Secret Key configurée';
        echo '</div>';
    }
    echo '</div>';

    // Test 4: Vérifier l'accessibilité des URLs
    echo '<div class="test-section info">';
    echo '<h2>4. Test d\'accessibilité des URLs</h2>';
    
    $notification_url = admin_url( 'admin-ajax.php?action=cinetpay_notification' );
    $return_url = ! empty( $rcp_options['redirect'] ) ? get_permalink( $rcp_options['redirect'] ) : home_url();
    
    echo '<div class="test-item info">';
    echo '<strong>URL de notification :</strong><br>';
    echo '<code>' . esc_url( $notification_url ) . '</code>';
    echo '</div>';
    
    echo '<div class="test-item info">';
    echo '<strong>URL de retour :</strong><br>';
    echo '<code>' . esc_url( $return_url ) . '</code>';
    echo '</div>';
    
    // Test de l'URL de notification
    $response = wp_remote_post( $notification_url, array( 'timeout' => 10 ) );
    if ( is_wp_error( $response ) ) {
        echo '<div class="test-item error">';
        echo '<span class="status error">❌ ERREUR</span> Impossible d\'accéder à l\'URL de notification';
        echo '<br><small>Erreur : ' . esc_html( $response->get_error_message() ) . '</small>';
        echo '</div>';
    } else {
        $status_code = wp_remote_retrieve_response_code( $response );
        if ( $status_code === 403 ) {
            echo '<div class="test-item success">';
            echo '<span class="status ok">✅ OK</span> URL de notification accessible (403 attendu)';
            echo '</div>';
        } else {
            echo '<div class="test-item warning">';
            echo '<span class="status warning">⚠️ ATTENTION</span> URL de notification retourne le code ' . esc_html( $status_code );
            echo '</div>';
        }
    }
    echo '</div>';

    // Test 5: Vérifier les logs CinetPay
    echo '<div class="test-section info">';
    echo '<h2>5. Logs CinetPay</h2>';
    
    global $wpdb;
    $logs_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}cinetpay_rcp_logs" );
    
    if ( $logs_count > 0 ) {
        echo '<div class="test-item success">';
        echo '<span class="status ok">✅ OK</span> ' . esc_html( $logs_count ) . ' entrées dans les logs CinetPay';
        echo '</div>';
        
        // Afficher les 5 dernières entrées
        $recent_logs = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}cinetpay_rcp_logs ORDER BY date_created DESC LIMIT 5" );
        echo '<div class="test-item info">';
        echo '<strong>5 dernières entrées :</strong><br>';
        echo '<pre>';
        foreach ( $recent_logs as $log ) {
            echo esc_html( $log->date_created ) . ' - ' . esc_html( $log->type ) . ' - ' . esc_html( $log->payment_id ) . "\n";
        }
        echo '</pre>';
        echo '</div>';
    } else {
        echo '<div class="test-item warning">';
        echo '<span class="status warning">⚠️ ATTENTION</span> Aucune entrée dans les logs CinetPay';
        echo '</div>';
    }
    echo '</div>';

    // Test 6: Recommandations
    echo '<div class="test-section info">';
    echo '<h2>6. Recommandations</h2>';
    
    $recommendations = array();
    
    if ( empty( $rcp_options['redirect'] ) ) {
        $recommendations[] = 'Configurez une page de redirection dans RCP Settings > Misc';
    }
    
    if ( empty( $site_id ) || empty( $api_key ) || empty( $secret_key ) ) {
        $recommendations[] = 'Configurez tous les credentials CinetPay dans RCP Settings > Payments';
    }
    
    if ( $logs_count === 0 ) {
        $recommendations[] = 'Effectuez un test de paiement pour générer des logs';
    }
    
    if ( empty( $recommendations ) ) {
        echo '<div class="test-item success">';
        echo '<span class="status ok">✅ OK</span> Configuration correcte !';
        echo '</div>';
    } else {
        echo '<div class="test-item warning">';
        echo '<span class="status warning">⚠️ RECOMMANDATIONS</span>';
        echo '<ul>';
        foreach ( $recommendations as $rec ) {
            echo '<li>' . esc_html( $rec ) . '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }
    echo '</div>';
    ?>

    <div class="test-section info">
        <h2>📋 Actions à effectuer</h2>
        <div class="test-item info">
            <ol>
                <li>Vérifiez que tous les tests ci-dessus sont OK</li>
                <li>Effectuez un test de paiement en mode sandbox</li>
                <li>Vérifiez les logs CinetPay après le test</li>
                <li>Contactez le support si des erreurs persistent</li>
            </ol>
        </div>
    </div>

    <div class="test-section info">
        <h2>🔗 Liens utiles</h2>
        <div class="test-item info">
            <ul>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=rcp-settings' ) ); ?>">Paramètres RCP</a></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=cinetpay-payment-rcp-logs' ) ); ?>">Logs CinetPay</a></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=rcp-members' ) ); ?>">Membres RCP</a></li>
            </ul>
        </div>
    </div>

    <p><small>Test effectué le <?php echo esc_html( current_time( 'd/m/Y H:i:s' ) ); ?></small></p>
</body>
</html> 