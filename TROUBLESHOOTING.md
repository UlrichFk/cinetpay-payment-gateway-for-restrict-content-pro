# Guide de Dépannage - CinetPay pour Restrict Content Pro

## 🔧 Problème : Le lien de retour reste sur CinetPay

### Symptômes
- L'utilisateur effectue le paiement sur CinetPay
- Après le paiement, il reste sur la page CinetPay au lieu de revenir sur votre site
- Le paiement n'est pas confirmé dans RCP

### Causes possibles

#### 1. Configuration incorrecte de la page de retour dans RCP
**Solution :**
1. Allez dans **Restrict Content Pro > Settings > Misc**
2. Vérifiez que la **Page de redirection** est correctement configurée
3. Assurez-vous que cette page existe et est accessible

#### 2. URL de retour incorrecte dans CinetPay
**Solution :**
1. Vérifiez les logs CinetPay dans **RCP > CinetPay Logs**
2. Regardez le `return_url` dans les logs de type `payment-request`
3. L'URL doit pointer vers votre page de redirection RCP

#### 3. Problème de notification CinetPay
**Solution :**
1. Vérifiez que l'URL de notification est accessible : `https://votresite.com/wp-admin/admin-ajax.php?action=cinetpay_notification`
2. Testez l'URL dans votre navigateur (elle doit retourner une erreur 403, pas 404)
3. Vérifiez que votre serveur peut recevoir des requêtes POST

### 🔍 Diagnostic étape par étape

#### Étape 1 : Vérifier la configuration RCP
```php
// Dans WordPress Admin > Restrict Content Pro > Settings > Misc
// Vérifiez que "Page de redirection" est configurée
```

#### Étape 2 : Vérifier les logs CinetPay
1. Allez dans **RCP > CinetPay Logs**
2. Cherchez les entrées de type `payment-request`
3. Vérifiez le `return_url` dans les données

#### Étape 3 : Tester l'URL de notification
```bash
# Testez l'URL de notification
curl -X POST https://votresite.com/wp-admin/admin-ajax.php?action=cinetpay_notification
# Doit retourner "Invalid request" (403)
```

#### Étape 4 : Vérifier les paramètres CinetPay
1. Connectez-vous à votre dashboard CinetPay
2. Vérifiez que l'URL de notification est correcte
3. Vérifiez que l'URL de retour est correcte

### 🛠️ Solutions

#### Solution 1 : Forcer la page de retour
Si le problème persiste, vous pouvez forcer une page de retour spécifique :

```php
// Dans includes/class-payment-gateway.php, ligne ~570
'return_url' => add_query_arg(
    array(
        'cinetpay-thanks' => $transaction_id,
        'nonce'           => wp_create_nonce( 'cinetpay-payment-rcp-nonce' ),
    ),
    // Forcer une URL spécifique
    home_url( '/page-de-retour/' )
),
```

#### Solution 2 : Vérifier les permissions serveur
Assurez-vous que votre serveur peut :
- Recevoir des requêtes POST
- Accéder aux URLs WordPress
- Traiter les notifications CinetPay

#### Solution 3 : Mode debug
Activez le mode debug WordPress pour voir les erreurs :

```php
// Dans wp-config.php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

### 📋 Checklist de vérification

- [ ] Page de redirection configurée dans RCP
- [ ] URL de notification accessible
- [ ] Credentials CinetPay corrects
- [ ] Logs CinetPay sans erreur
- [ ] Serveur accessible depuis Internet
- [ ] Pas de conflit avec d'autres plugins

### 🚨 Problèmes courants

#### Problème : "Invalid request" dans les logs
**Cause :** L'URL de notification n'est pas correctement configurée
**Solution :** Vérifiez que l'URL pointe vers `admin-ajax.php?action=cinetpay_notification`

#### Problème : "Order not found" dans les logs
**Cause :** Le `transaction_id` ne correspond pas à un paiement RCP
**Solution :** Vérifiez que le paiement existe dans RCP

#### Problème : "Amount mismatch" dans les logs
**Cause :** Le montant reçu de CinetPay ne correspond pas au montant RCP
**Solution :** Vérifiez la configuration des devises et des montants

### 📞 Support

Si le problème persiste :
1. Collectez les logs CinetPay
2. Vérifiez les logs WordPress
3. Contactez le support CinetPay avec les logs
4. Contactez le support RCP si nécessaire

### 🔄 Test après correction

1. Effectuez un test de paiement en mode sandbox
2. Vérifiez que l'utilisateur revient sur votre site
3. Vérifiez que le paiement est marqué comme "complete" dans RCP
4. Vérifiez que l'adhésion est activée

---

**Note :** Ce guide est mis à jour régulièrement. Si vous trouvez une solution non documentée, n'hésitez pas à la partager. 