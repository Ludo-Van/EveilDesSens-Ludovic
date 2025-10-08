<?php
/**
 * Script de test PHPMailer pour L'Éveil des Sens
 * À exécuter pour vérifier la fonctionnalité
 */

require_once 'vendor/autoload.php';
require_once 'config/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function testerPHPMailer() {
    echo "<h2>Test de configuration PHPMailer</h2>\n";
    
    // Test 1: Vérifier l'autoload
    echo "<h3>1. Test d'autoload des classes</h3>\n";
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "✅ PHPMailer chargé correctement<br>\n";
    } else {
        echo "❌ Erreur: PHPMailer non trouvé. Vérifiez composer install<br>\n";
        return false;
    }
    
    // Test 2: Configuration
    echo "<h3>2. Test de configuration</h3>\n";
    $config_ok = true;
    
    if (!defined('SMTP_HOST')) {
        echo "❌ SMTP_HOST non défini<br>\n";
        $config_ok = false;
    } else {
        echo "✅ SMTP_HOST: " . SMTP_HOST . "<br>\n";
    }
    
    if (!defined('SMTP_USERNAME') || empty(SMTP_USERNAME)) {
        echo "❌ SMTP_USERNAME non défini ou vide<br>\n";
        $config_ok = false;
    } else {
        echo "✅ SMTP_USERNAME: " . SMTP_USERNAME . "<br>\n";
    }
    
    if (!defined('SMTP_PASSWORD') || empty(SMTP_PASSWORD)) {
        echo "❌ SMTP_PASSWORD non défini ou vide<br>\n";
        $config_ok = false;
    } else {
        echo "✅ SMTP_PASSWORD: " . str_repeat('*', strlen(SMTP_PASSWORD)) . "<br>\n";
    }
    
    if (!$config_ok) {
        return false;
    }
    
    // Test 3: Connexion SMTP
    echo "<h3>3. Test de connexion SMTP</h3>\n";
    try {
        $mail = new PHPMailer(true);
        
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        // Test de connexion (sans envoyer d'email)
        if ($mail->smtpConnect()) {
            echo "✅ Connexion SMTP réussie<br>\n";
            $mail->smtpClose();
            
            // Test 4: Email de test
            echo "<h3>4. Test d'envoi d'email</h3>\n";
            return testerEnvoiEmail($mail);
        } else {
            echo "❌ Échec de connexion SMTP<br>\n";
            return false;
        }
        
    } catch (Exception $e) {
        echo "❌ Erreur SMTP: " . $e->getMessage() . "<br>\n";
        return false;
    }
}

function testerEnvoiEmail($mail) {
    try {
        // Réinitialiser la configuration
        $mail->clearAllRecipients();
        $mail->clearAttachments();
        $mail->clearCustomHeaders();
        
        // Configuration de base
        $mail->setFrom(SMTP_USERNAME, 'Test L\'Éveil des Sens');
        $mail->addAddress(SMTP_USERNAME); // S'envoyer à soi-même
        
        $mail->isHTML(true);
        $mail->Subject = 'Test PHPMailer - ' . date('Y-m-d H:i:s');
        $mail->Body = '
        <html>
        <body>
            <h2>Test PHPMailer réussi !</h2>
            <p>Ce test confirme que PHPMailer fonctionne correctement.</p>
            <ul>
                <li>Date: ' . date('d/m/Y H:i:s') . '</li>
                <li>Server: ' . $_SERVER['HTTP_HOST'] . '</li>
                <li>IP: ' . $_SERVER['SERVER_ADDR'] . '</li>
            </ul>
        </body>
        </html>';
        
        $mail->AltBody = 'Test PHPMailer réussi ! Date: ' . date('d/m/Y H:i:s');
        
        if ($mail->send()) {
            echo "✅ Email de test envoyé avec succès !<br>\n";
            echo "📧 Vérifiez votre boîte mail : " . SMTP_USERNAME . "<br>\n";
            return true;
        } else {
            echo "❌ Échec d'envoi de l'email de test<br>\n";
            return false;
        }
        
    } catch (Exception $e) {
        echo "❌ Erreur envoi email: " . $e->getMessage() . "<br>\n";
        return false;
    }
}

function testerEmailService() {
    echo "<h2>Test de la classe EmailService</h2>\n";
    
    try {
        // Test de création d'instance
        require_once 'services/EmailService.php';
        
        $emailService = new EmailService();
        echo "✅ EmailService instancié correctement<br>\n";
        
        // Test de configuration
        $test_config = $emailService->testerConfiguration();
        if ($test_config['success']) {
            echo "✅ Configuration EmailService: " . $test_config['message'] . "<br>\n";
            return true;
        } else {
            echo "❌ Problème configuration EmailService: " . $test_config['message'] . "<br>\n";
            return false;
        }
        
    } catch (Exception $e) {
        echo "❌ Erreur EmailService: " . $e->getMessage() . "<br>\n";
        return false;
    }
}

// Vérifications préliminaires
function verificationsPrelimineaires() {
    echo "<h2>Vérifications préliminaires</h2>\n";
    
    // Vérifier PHP
    if (version_compare(PHP_VERSION, '7.4.0', '<')) {
        echo "⚠️ Version PHP: " . PHP_VERSION . " (recommandé: 7.4+)<br>\n";
    } else {
        echo "✅ Version PHP: " . PHP_VERSION . "<br>\n";
    }
    
    // Vérifier extensions
    $extensions = ['openssl', 'mbstring', 'curl'];
    foreach ($extensions as $ext) {
        if (extension_loaded($ext)) {
            echo "✅ Extension $ext: chargée<br>\n";
        } else {
            echo "❌ Extension $ext: manquante<br>\n";
        }
    }
    
    // Vérifier composer
    if (file_exists('vendor/autoload.php')) {
        echo "✅ Composer autoload trouvé<br>\n";
    } else {
        echo "❌ Composer autoload manquant. Exécutez: composer install<br>\n";
        return false;
    }
    
    return true;
}

// Exécution des tests
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Test PHPMailer</title></head><body>\n";
echo "<h1>Test de fonctionnalité PHPMailer - L'Éveil des Sens</h1>\n";

if (verificationsPrelimineaires()) {
    if (testerPHPMailer()) {
        testerEmailService();
        echo "<h2>✅ Résultat final: PHPMailer est fonctionnel !</h2>\n";
    } else {
        echo "<h2>❌ Résultat final: Problèmes détectés</h2>\n";
    }
} else {
    echo "<h2>❌ Vérifications préliminaires échouées</h2>\n";
}

echo "</body></html>\n";
?>