<?php

$carousel_slides = [
    [
        'class' => 'slide-1',
        'background_image' => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1920&h=1080&fit=crop&auto=format&q=75',
        'title' => "L'Éveil des Sens",
        'subtitle' => '"Une symphonie de saveurs authentiques dans un écrin de raffinement"',
        'button_text' => 'Nous contacter',
        'button_link' => 'contact.php'
    ],
    [
        'class' => 'slide-2', 
        'background_image' => 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=1920&h=1080&fit=crop&auto=format&q=75',
        'title' => 'Gastronomie Locale',
        'subtitle' => '"Des produits de saison, un terroir d\'exception"',
        'button_text' => 'Découvrir la carte',
        'button_link' => 'carte.php'
    ],
    [
    'class' => 'slide-3',
    'background_image' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=1920&h=1080&fit=crop&auto=format&q=75',
    'title' => 'Excellence Culinaire',
    'subtitle' => '"L\'art de sublimer chaque instant"',
    'button_text' => 'Notre histoire',
    'button_link' => 'restaurant.php'
    ]
];
?>

<!-- Hero Section avec Carousel -->
<section class="hero">
    <div class="carousel-container" id="carouselContainer">
        <div class="carousel-track" id="carouselTrack">
            <?php foreach ($carousel_slides as $index => $slide): ?>
                <div class="carousel-slide <?php echo htmlspecialchars($slide['class']); ?>" 
                    style="background: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('<?php echo htmlspecialchars($slide['background_image']); ?>'); background-size: cover; background-position: center; background-repeat: no-repeat;">
                    <div class="slide-content">
                        <h2><?php echo htmlspecialchars($slide['title']); ?></h2>
                        <p class="subtitle"><?php echo $slide['subtitle']; ?></p>
                        <a href="<?php echo htmlspecialchars($slide['button_link']); ?>" class="cta-button">
                            <?php echo htmlspecialchars($slide['button_text']); ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Navigation -->
        <button class="carousel-nav prev" onclick="changeSlide(-1)">◄</button>
        <button class="carousel-nav next" onclick="changeSlide(1)">►</button>
        
        <!-- Indicateurs -->
        <div class="carousel-indicators">
            <?php foreach ($carousel_slides as $index => $slide): ?>
                <div class="indicator <?php echo $index === 0 ? 'active' : ''; ?>" 
                    onclick="goToSlide(<?php echo $index; ?>)">
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Barre de progression -->
        <div class="progress-bar" id="progressBar"></div>
    </div>
</section>

<!-- Test de fonctionnement -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier que le carousel est correctement configuré
    const container = document.getElementById('carouselContainer');
    const track = document.getElementById('carouselTrack');
    const slides = document.querySelectorAll('.carousel-slide');
    
    console.log('=== DIAGNOSTIC CAROUSEL ===');
    console.log('Container:', {
        width: container.offsetWidth + 'px',
        overflow: window.getComputedStyle(container).overflow
    });
    console.log('Track:', {
        width: track.offsetWidth + 'px', 
        slidesCount: slides.length
    });
    console.log('Premier slide:', {
        width: slides[0] ? slides[0].offsetWidth + 'px' : 'N/A'
    });
    
    // Test automatique
    setTimeout(() => {
        console.log('Test: changement vers slide 2...');
        if (typeof changeSlide === 'function') {
            changeSlide(1);
        } else {
            console.error('Fonction changeSlide non disponible');
        }
    }, 3000);
});
</script>