<?php
$pageTitle = "Politique des Cookies - L'Éveil des Sens";

// Include header
include 'includes/header.php';
?>
    
    <main>
        <div class="content-section" style="max-width: 800px; margin: 50px auto;">
            <div class="card">
                <h1>Politique des Cookies</h1>
                
                <p class="sans-serif" style="font-style: italic;">
                    Dernière mise à jour : 15 janvier 2025
                </p>

                <p class="sans-serif">
                    Cette politique vous informe sur l'utilisation des cookies sur le site www.eveil-des-sens.fr. En continuant à naviguer sur notre site, vous acceptez l'utilisation des cookies conformément à cette politique.
                </p>

                <h2>1. Qu'est-ce qu'un cookie ?</h2>
                <p class="sans-serif">
                    Un cookie est un petit fichier texte déposé sur votre terminal (ordinateur, tablette, smartphone) lors de votre visite sur notre site web. Il permet de reconnaître votre navigateur et de stocker certaines informations vous concernant ou concernant vos préférences.
                </p>

                <h2>2. Pourquoi utilisons-nous des cookies ?</h2>
                <p class="sans-serif">
                    Nous utilisons des cookies pour :
                </p>
                <ul class="sans-serif">
                    <li><strong>Assurer le bon fonctionnement du site</strong> (cookies techniques)</li>
                    <li><strong>Mémoriser vos préférences</strong> (langue, affichage)</li>
                    <li><strong>Sécuriser votre connexion</strong> (authentification)</li>
                    <li><strong>Analyser le trafic</strong> et améliorer nos services</li>
                    <li><strong>Personnaliser votre expérience</strong> utilisateur</li>
                </ul>

                <h2>3. Types de cookies utilisés</h2>

                <h3>3.1 Cookies strictement nécessaires</h3>
                <div style="background: #e8f5e8; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #28a745; margin: 1rem 0;">
                    <p class="sans-serif">
                        <strong>Ces cookies sont indispensables au fonctionnement du site et ne peuvent pas être désactivés.</strong>
                    </p>
                    <ul class="sans-serif">
                        <li><strong>PHPSESSID :</strong> Gestion des sessions utilisateur - <em>Durée : Session</em></li>
                        <li><strong>csrf_token :</strong> Protection contre les attaques CSRF - <em>Durée : Session</em></li>
                        <li><strong>cookie_consent :</strong> Mémorisation de vos choix de cookies - <em>Durée : 12 mois</em></li>
                    </ul>
                </div>

                <h3>3.2 Cookies de fonctionnalité</h3>
                <div style="background: #fff3cd; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #ffc107; margin: 1rem 0;">
                    <p class="sans-serif">
                        <strong>Ces cookies améliorent votre expérience de navigation.</strong>
                    </p>
                    <ul class="sans-serif">
                        <li><strong>user_preferences :</strong> Sauvegarde de vos préférences d'affichage - <em>Durée : 6 mois</em></li>
                        <li><strong>remember_login :</strong> Option "Se souvenir de moi" - <em>Durée : 30 jours</em></li>
                        <li><strong>cart_items :</strong> Mémorisation de votre sélection - <em>Durée : 7 jours</em></li>
                    </ul>
                </div>

                <h3>3.3 Cookies analytiques</h3>
                <div style="background: #cce5ff; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #0066cc; margin: 1rem 0;">
                    <p class="sans-serif">
                        <strong>Ces cookies nous aident à comprendre comment vous utilisez notre site.</strong>
                    </p>
                    <ul class="sans-serif">
                        <li><strong>_ga :</strong> Google Analytics - Identification unique - <em>Durée : 2 ans</em></li>
                        <li><strong>_ga_XXXXXXXXXX :</strong> Google Analytics GA4 - <em>Durée : 2 ans</em></li>
                        <li><strong>_gid :</strong> Google Analytics - Identification session - <em>Durée : 24 heures</em></li>
                        <li><strong>_gat :</strong> Google Analytics - Limitation du taux de requête - <em>Durée : 1 minute</em></li>
                    </ul>
                </div>

                <h3>3.4 Cookies marketing (optionnels)</h3>
                <div style="background: #f8d7da; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #dc3545; margin: 1rem 0;">
                    <p class="sans-serif">
                        <strong>Ces cookies sont utilisés pour la publicité personnalisée.</strong>
                    </p>
                    <ul class="sans-serif">
                        <li><strong>facebook_pixel :</strong> Suivi des conversions Facebook - <em>Durée : 3 mois</em></li>
                        <li><strong>google_ads :</strong> Publicité Google - <em>Durée : 90 jours</em></li>
                        <li><strong>newsletter_tracking :</strong> Suivi des campagnes email - <em>Durée : 6 mois</em></li>
                    </ul>
                </div>

                <h2>4. Cookies tiers</h2>
                <p class="sans-serif">
                    Certains cookies sont déposés par des services tiers que nous utilisons :
                </p>
                <ul class="sans-serif">
                    <li><strong>Google Analytics :</strong> Analyse d'audience et de performance</li>
                    <li><strong>Google Maps :</strong> Affichage de cartes interactives</li>
                    <li><strong>Facebook Pixel :</strong> Publicité ciblée (avec votre consentement)</li>
                    <li><strong>Mailchimp :</strong> Gestion de la newsletter</li>
                </ul>

                <h2>5. Gestion de vos cookies</h2>
                <h3>5.1 Paramétrage via notre site</h3>
                <p class="sans-serif">
                    Vous pouvez à tout moment modifier vos préférences de cookies via le bandeau qui apparaît lors de votre première visite ou en cliquant sur le bouton ci-dessous :
                </p>
                <div style="text-align: center; margin: 2rem 0;">
                    <button onclick="openCookieSettings()" style="background: var(--accent-gold); color: white; border: none; padding: 12px 24px; border-radius: 5px; font-weight: 600; cursor: pointer;">
                        Gérer mes cookies
                    </button>
                </div>

                <h3>5.2 Paramétrage via votre navigateur</h3>
                <p class="sans-serif">
                    Vous pouvez également configurer votre navigateur pour accepter ou refuser les cookies :
                </p>
                <ul class="sans-serif">
                    <li><strong>Chrome :</strong> Paramètres > Confidentialité et sécurité > Cookies</li>
                    <li><strong>Firefox :</strong> Paramètres > Vie privée et sécurité > Cookies</li>
                    <li><strong>Safari :</strong> Préférences > Confidentialité > Cookies</li>
                    <li><strong>Edge :</strong> Paramètres > Cookies et autorisations de site</li>
                </ul>

                <h3>5.3 Outils de désactivation</h3>
                <p class="sans-serif">
                    Pour désactiver spécifiquement certains cookies :
                </p>
                <ul class="sans-serif">
                    <li><strong>Google Analytics :</strong> <a href="https://tools.google.com/dlpage/gaoptout" target="_blank">Module de désactivation</a></li>
                    <li><strong>Publicité personnalisée :</strong> <a href="https://www.youronlinechoices.eu/" target="_blank">Your Online Choices</a></li>
                </ul>

                <h2>6. Conséquences de la désactivation</h2>
                <div style="background: #fff3cd; padding: 1.5rem; border-radius: 8px; margin: 1rem 0;">
                    <p class="sans-serif">
                        <strong>Attention :</strong> La désactivation de certains cookies peut affecter votre expérience :
                    </p>
                    <ul class="sans-serif">
                        <li>Impossibilité de rester connecté à votre compte</li>
                        <li>Perte de vos préférences personnalisées</li>
                        <li>Fonctionnalités du site moins optimales</li>
                        <li>Formulaires de réservation non fonctionnels</li>
                    </ul>
                </div>

                <h2>7. Cookies et données personnelles</h2>
                <p class="sans-serif">
                    Certains cookies peuvent contenir des données personnelles. Le traitement de ces données est décrit dans notre <a href="pdconf.php">Politique de Confidentialité</a> et respecte le RGPD.
                </p>

                <h2>8. Cookies sur mobile</h2>
                <p class="sans-serif">
                    Sur les appareils mobiles, les cookies fonctionnent de la même manière. Vous pouvez gérer vos préférences directement dans les paramètres de votre navigateur mobile.
                </p>

                <h2>9. Mise à jour de cette politique</h2>
                <p class="sans-serif">
                    Cette politique des cookies peut être mise à jour pour refléter les changements dans nos pratiques ou la réglementation. La date de dernière mise à jour est indiquée en haut de cette page.
                </p>

                <h2>10. Contact</h2>
                <p class="sans-serif">
                    Pour toute question concernant notre utilisation des cookies :
                </p>
                <ul class="sans-serif">
                    <li><strong>Email :</strong> dpo@eveil-des-sens.fr</li>
                    <li><strong>Téléphone :</strong> +33 3 27 64 85 92</li>
                    <li><strong>Courrier :</strong> L'Éveil des Sens - DPO, 15 Avenue de la Gastronomie, 59600 Maubeuge</li>
                </ul>

                <h2>11. Tableau récapitulatif</h2>
                <div style="overflow-x: auto; margin: 2rem 0;">
                    <table style="width: 100%; border-collapse: collapse; border: 1px solid #ddd;">
                        <thead style="background: #f8f9fa;">
                            <tr>
                                <th style="border: 1px solid #ddd; padding: 12px; text-align: left;">Nom du cookie</th>
                                <th style="border: 1px solid #ddd; padding: 12px; text-align: left;">Finalité</th>
                                <th style="border: 1px solid #ddd; padding: 12px; text-align: left;">Durée</th>
                                <th style="border: 1px solid #ddd; padding: 12px; text-align: left;">Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="border: 1px solid #ddd; padding: 12px;">PHPSESSID</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">Session utilisateur</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">Session</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">Technique</td>
                            </tr>
                            <tr>
                                <td style="border: 1px solid #ddd; padding: 12px;">_ga</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">Statistiques de visite</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">2 ans</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">Analytique</td>
                            </tr>
                            <tr>
                                <td style="border: 1px solid #ddd; padding: 12px;">cookie_consent</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">Choix cookies</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">12 mois</td>
                                <td style="border: 1px solid #ddd; padding: 12px;">Préférence</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="sans-serif" style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee; font-style: italic;">
                    Cette politique des cookies a été mise à jour le 15 janvier 2025.
                </p>
            </div>
        </div>
    </main>

    <script>
        function openCookieSettings() {
            alert('Fonctionnalité de gestion des cookies à implémenter avec un système de consentement.');
            // Ici, vous pourriez ouvrir une modal ou rediriger vers une page de gestion des cookies
        }
    </script>

<?php include 'includes/footer.php'; ?>