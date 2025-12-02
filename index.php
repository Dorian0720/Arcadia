<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcadia</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="" crossorigin=""/>
    <style>
        /* petite mise en forme locale pour la carte */
        #cerza-map { width: 100%; height: 420px; border-radius:12px; box-shadow: 0 8px 30px rgba(10,20,10,0.06); margin: 18px 0; }
        .map-card { max-width: 1100px; margin: 18px auto; padding: 16px; background:#fff; border-radius:12px; }
    </style>
</head>
<body>
    <nav>
    <a href="index.php">Voir les espèces</a>
    <a href="contact.php">nous contacter</a>
    <a href="about.php">à propos de nous</a>
</nav>
    <h1>Bienvenue à Arcadia</h1>
    <h3>Apprenez en plus sur les espèces. Venez visiter notre parc et rencontrer toutes les personnes qui le font vivre.
    </h3>
    <main style="max-width:1200px;margin:0 auto;padding:0 18px 48px;">
    <section class="map-card" aria-labelledby="map-title">
        <h2 id="map-title">Localisation — Parc animalier de Cerza</h2>
        <p class="small">Carte interactive : le marqueur localise automatiquement "Parc animalier de Cerza" via OpenStreetMap (Nominatim).</p>
        <div id="cerza-map" role="region" aria-label="Carte du parc animalier de Cerza"></div>
    </section>
  <h1>Galerie d'images du Zoo</h1>
  <div class="gallery">
    <a href="detail.php?id=1"><img src="image/rhinoceros.jpg" alt="Rhinocéros"></a>
    <a href="detail.php?id=2"><img src="image/tigre.jpg" alt="Tigre"></a>
    <a href="detail.php?id=3"><img src="image/elephant.jpg" alt="Éléphant"></a>
    <a href="detail.php?id=4"><img src="image/giraphe.jpg" alt="Girafe"></a>
    <a href="detail.php?id=5"><img src="image/zebre.jpg" alt="Zèbre"></a>
    <a href="detail.php?id=6"><img src="image/singe.jpg" alt="Singe"></a>
  </div>
  <!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="" crossorigin=""></script>
<script>
    (async function () {
        // initialisation map (fallback coords centre Normandie)
        const map = L.map('cerza-map').setView([49.15, 0.20], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // recherche Nominatim pour "Parc animalier de Cerza"
        const query = 'Parc animalier de Cerza';
        try {
            const url = 'https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (Array.isArray(data) && data.length > 0) {
                const best = data[0];
                const lat = parseFloat(best.lat);
                const lon = parseFloat(best.lon);

                // recentrer et ajouter marqueur
                map.setView([lat, lon], 15);
                const marker = L.marker([lat, lon]).addTo(map);
                const name = best.display_name || 'Parc animalier de Cerza';
                marker.bindPopup(`<strong>${name}</strong><br><a href="https://www.openstreetmap.org/?mlat=${lat}&mlon=${lon}#map=18/${lat}/${lon}" target="_blank" rel="noopener">Voir sur OSM</a>`).openPopup();
            } else {
                // message si pas trouvé
                L.popup({ maxWidth: 300 })
                    .setLatLng(map.getCenter())
                    .setContent('Localisation "Parc animalier de Cerza" non trouvée automatiquement — vous pouvez zoomer manuellement.')
                    .openOn(map);
            }
        } catch (err) {
            console.error(err);
            L.popup({ maxWidth: 30 })
                .setLatLng(map.getCenter())
                .setContent('Erreur lors de la recherche de la localisation.');
        }
    })();
</script>
</body>
</html>



</body>
</html>