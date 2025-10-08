<?php
// Script de diagnostic pour vérifier les images du carousel
echo "<h1>🔍 Diagnostic des Images du Carousel</h1>";

// Chemins possibles pour les images
$possiblePaths = [
    'Assets/img/',
    'assets/img/',
    'img/',
    'images/',
    './Assets/img/',
    './assets/img/',
    '../Assets/img/',
    '../assets/img/'
];

$imageNames = ['restaurant', 'client', 'plat1'];
$extensions = ['jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'];

echo "<h2>📂 Structure des dossiers détectée :</h2>";
echo "<ul>";
foreach ($possiblePaths as $path) {
    if (is_dir($path)) {
        echo "<li style='color: green;'>✅ Dossier trouvé : <strong>{$path}</strong></li>";
        
        // Lister les fichiers dans ce dossier
        $files = scandir($path);
        echo "<ul>";
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                echo "<li>📄 {$file}</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<li style='color: red;'>❌ Dossier non trouvé : {$path}</li>";
    }
}
echo "</ul>";

echo "<h2>🖼️ Vérification des images :</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Image</th><th>Chemin</th><th>Statut</th></tr>";

foreach ($imageNames as $imageName) {
    $found = false;
    foreach ($possiblePaths as $path) {
        foreach ($extensions as $ext) {
            $fullPath = $path . $imageName . '.' . $ext;
            if (file_exists($fullPath)) {
                echo "<tr style='background-color: #d4edda;'>";
                echo "<td><strong>{$imageName}</strong></td>";
                echo "<td>{$fullPath}</td>";
                echo "<td style='color: green;'>✅ Trouvée</td>";
                echo "</tr>";
                $found = true;
                break 2; // Sortir des deux boucles
            }
        }
    }
    
    if (!$found) {
        echo "<tr style='background-color: #f8d7da;'>";
        echo "<td><strong>{$imageName}</strong></td>";
        echo "<td>Non trouvée</td>";
        echo "<td style='color: red;'>❌ Manquante</td>";
        echo "</tr>";
    }
}
echo "</table>";

// Génération des chemins CSS automatique
echo "<h2>🎨 CSS généré automatiquement :</h2>";
echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";

$slideCounter = 1;
foreach ($imageNames as $imageName) {
    foreach ($possiblePaths as $path) {
        foreach ($extensions as $ext) {
            $fullPath = $path . $imageName . '.' . $ext;
            if (file_exists($fullPath)) {
                echo ".slide-{$slideCounter} {\n";
                echo "    background: \n";
                echo "        linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)),\n";
                echo "        url('{$fullPath}');\n";
                echo "    background-size: cover;\n";
                echo "    background-position: center;\n";
                echo "    background-repeat: no-repeat;\n";
                echo "}\n\n";
                break 2; // Passer à l'image suivante
            }
        }
    }
    $slideCounter++;
}

echo "</pre>";

echo "<h2>🛠️ Actions recommandées :</h2>";
echo "<ol>";
echo "<li><strong>Vérifiez les noms de fichiers :</strong> Assurez-vous que vos images s'appellent exactement 'restaurant', 'client', et 'plat1'</li>";
echo "<li><strong>Vérifiez les extensions :</strong> Utilisez .jpg, .jpeg ou .png</li>";
echo "<li><strong>Vérifiez les permissions :</strong> Les fichiers doivent être lisibles par le serveur web</li>";
echo "<li><strong>Respectez la casse :</strong> Sur Linux, 'Assets' ≠ 'assets'</li>";
echo "</ol>";

echo "<h2>🧪 Test de chargement :</h2>";
echo "<div style='display: flex; gap: 20px; flex-wrap: wrap;'>";

foreach ($imageNames as $imageName) {
    foreach ($possiblePaths as $path) {
        foreach ($extensions as $ext) {
            $fullPath = $path . $imageName . '.' . $ext;
            if (file_exists($fullPath)) {
                echo "<div style='border: 2px solid #28a745; padding: 10px; border-radius: 5px;'>";
                echo "<h4>{$imageName}</h4>";
                echo "<img src='{$fullPath}' style='max-width: 200px; max-height: 150px; object-fit: cover;' alt='{$imageName}'>";
                echo "<p><small>{$fullPath}</small></p>";
                echo "</div>";
                break 2;
            }
        }
    }
}

echo "</div>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { width: 100%; border-collapse: collapse; margin: 20px 0; }
th { background-color: #f8f9fa; }
pre { overflow-x: auto; }
</style>