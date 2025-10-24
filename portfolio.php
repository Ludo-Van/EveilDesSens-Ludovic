<?php
$pageTitle = "Portfolio - Mes Créations";
include 'includes/header.php';
?>

<?php include 'includes/carousel.php'; ?>

<div class="content-section" aria-label="Portfolio de projets">
    <h2 class="section-title">Mes Projets de Développement</h2>
    <p class="sans-serif" style="text-align: center; max-width: 750px; margin: 0 auto 2.5rem; color: var(--text-light);">
        Découvrez une sélection de mes réalisations: applications web, intégrations, et outils.
        Chaque carte contient une courte description, les technologies utilisées et des liens utiles.
    </p>

    <div class="grid">
        <!-- Projet 1 -->
        <div class="card">
            <h3>🔐 Auth & Espace Membre</h3>
            <p class="sans-serif" style="margin: 0.5rem 0 1rem; color: var(--primary-color);">
                Système d'inscription, connexion, récupération de mot de passe et profils.
            </p>
            <div class="portfolio-tags" aria-label="Technologies">
                <span class="tag">PHP</span>
                <span class="tag">MySQL</span>
                <span class="tag">Security</span>
            </div>
            <div class="portfolio-actions">
                <a class="btn-link" href="connexion.php">Voir la fonctionnalité</a>
            </div>
        </div>

        <!-- Projet 2 -->
        <div class="card">
            <h3>📧 Emailing transactionnel</h3>
            <p class="sans-serif" style="margin: 0.5rem 0 1rem; color: var(--primary-color);">
                Intégration de PHPMailer pour envoi d'emails (contact, notifications).
            </p>
            <div class="portfolio-tags" aria-label="Technologies">
                <span class="tag">PHPMailer</span>
                <span class="tag">SMTP</span>
                <span class="tag">HTML</span>
            </div>
            <div class="portfolio-actions">
                <a class="btn-link" href="contact.php">Voir un exemple</a>
            </div>
        </div>

        <!-- Projet 3 -->
        <div class="card">
            <h3>🗓️ Réservation en ligne</h3>
            <p class="sans-serif" style="margin: 0.5rem 0 1rem; color: var(--primary-color);">
                Gestion des créneaux, validation et expérience mobile-friendly.
            </p>
            <div class="portfolio-tags" aria-label="Technologies">
                <span class="tag">PHP</span>
                <span class="tag">JS</span>
                <span class="tag">UX</span>
            </div>
            <div class="portfolio-actions">
                <a class="btn-link" href="reservation.php">Parcourir</a>
            </div>
        </div>

        <!-- Projet 4 -->
        <div class="card">
            <h3>🖼️ Galerie dynamique</h3>
            <p class="sans-serif" style="margin: 0.5rem 0 1rem; color: var(--primary-color);">
                Grille responsive avec overlay, animations et accessibilité.
            </p>
            <div class="portfolio-tags" aria-label="Technologies">
                <span class="tag">CSS Grid</span>
                <span class="tag">Accessibilité</span>
                <span class="tag">Animations</span>
            </div>
            <div class="portfolio-actions">
                <a class="btn-link" href="galerie.php">Voir la galerie</a>
            </div>
        </div>

        <!-- Projet 5 (placeholder) -->
        <div class="card">
            <h3>🧾 Génération PDF</h3>
            <p class="sans-serif" style="margin: 0.5rem 0 1rem; color: var(--primary-color);">
                Exports documents avec Dompdf (factures, confirmations, devis). Placeholder.
            </p>
            <div class="portfolio-tags" aria-label="Technologies">
                <span class="tag">Dompdf</span>
                <span class="tag">PHP</span>
            </div>
            <div class="portfolio-actions">
                <a class="btn-link disabled" aria-disabled="true" href="#">Bientôt</a>
            </div>
        </div>

        <!-- Projet 6 (placeholder) -->
        <div class="card">
            <h3>📊 Dashboard Admin</h3>
            <p class="sans-serif" style="margin: 0.5rem 0 1rem; color: var(--primary-color);">
                Tableau de bord analytique et gestion de contenu. Placeholder.
            </p>
            <div class="portfolio-tags" aria-label="Technologies">
                <span class="tag">Charts</span>
                <span class="tag">Admin</span>
                <span class="tag">Security</span>
            </div>
            <div class="portfolio-actions">
                <a class="btn-link disabled" aria-disabled="true" href="#">Bientôt</a>
            </div>
        </div>
    </div>

    <div class="card" style="max-width: 900px; margin: 2rem auto 0;">
        <h3>💡 Comment mettre à jour ce portfolio ?</h3>
        <p class="sans-serif" style="color: var(--text-light); margin-top: 0.5rem;">
            Modifiez le contenu de <code>portfolio.php</code> pour ajouter vos projets, liens GitHub, et captures.
            Les composants réutilisent les styles existants pour rester cohérents avec le site.
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
