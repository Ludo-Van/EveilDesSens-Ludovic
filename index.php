<?php
$pageTitle = "L'Éveil des sens - Restaurant gastronomique";
include 'includes/header.php';
?>

<?php include 'includes/carousel.php'; ?>

    <!-- Section de présentation -->
    <section class="intro-section">
        <div class="intro-content">
            <h2>Bienvenue à L'Éveil des Sens</h2>
            <p class="sans-serif">
                Découvrez l'art de la haute gastronomie française dans un cadre d'exception. 
                Notre restaurant étoilé vous invite à un voyage culinaire unique, où chaque plat 
                raconte l'histoire de notre terroir et de notre passion pour l'excellence.
            </p>
            <p class="sans-serif">
                Depuis 2010, nous perpétuons la tradition gastronomique française en sublimant 
                les produits locaux et de saison. Notre chef étoilé et son équipe vous promettent 
                une expérience inoubliable dans un cadre élégant et chaleureux.
            </p>
        </div>
    </section>

    <!-- Sections principales -->
    <div class="content-section">
        <h2 class="section-title">Découvrez Notre Univers</h2>
        <div class="grid">
            <div class="card">
                <h3>Notre Philosophie</h3>
                <p class="sans-serif">
                    Une cuisine d'exception mettant à l'honneur les produits locaux et de saison, 
                    dans un cadre élégant et chaleureux. Découvrez notre approche unique de la 
                    gastronomie française contemporaine.
                </p>
                <br>
                <a href="restaurant.php" class="card-link">En savoir plus →</a>
            </div>
            
            <div class="card">
                <h3>Nos Menus</h3>
                <p class="sans-serif">
                    Découvrez nos créations culinaires, élaborées avec passion par notre chef étoilé 
                    et son équipe talentueuse. Des menus dégustation aux plats à la carte, 
                    laissez-vous surprendre par nos saveurs uniques.
                </p>
                <br>
                <a href="carte.php" class="card-link">Voir la carte →</a>
            </div>
            
            <div class="card">
                <h3>Réservation</h3>
                <p class="sans-serif">
                    Réservez votre table pour vivre une expérience gastronomique inoubliable 
                    dans notre restaurant. Service personnalisé et attention aux moindres détails 
                    pour un moment d'exception.
                </p>
                <br>
                <a href="reservation.php" class="card-link">Réserver →</a>
            </div>
        </div>

        <div class="grid" style="margin-top: 3rem;">
            <div class="card">
                <h3>Notre Équipe</h3>
                <p class="sans-serif">
                    Rencontrez notre chef étoilé Antoine Moreau et découvrez l'équipe passionnée 
                    qui œuvre chaque jour pour vous offrir une expérience culinaire d'exception. 
                    Savoir-faire, créativité et tradition française.
                </p>
                <br>
                <a href="restaurant.php#equipe" class="card-link">Découvrir l'équipe →</a>
            </div>
            
            <div class="card">
                <h3>Galerie Photos</h3>
                <p class="sans-serif">
                    Plongez dans l'ambiance raffinée de notre restaurant à travers notre galerie. 
                    Découvrez nos créations culinaires, notre cadre élégant et l'art du dressage 
                    qui fait notre réputation.
                </p>
                <br>
                <a href="galerie.php" class="card-link">Voir la galerie →</a>
            </div>
            
            <div class="card">
                <h3>Nous Contacter</h3>
                <p class="sans-serif">
                    Situés au cœur de Maubeuge, nous vous accueillons du mardi au samedi. 
                    Contactez-nous pour toute demande d'information, réservation ou 
                    organisation d'événement privé.
                </p>
                <br>
                <a href="contact.php" class="card-link">Nous contacter →</a>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>