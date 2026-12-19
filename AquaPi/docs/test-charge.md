# Test de charge contrôlé — ingestion IoT AquaPi

Le script `tests/load/iot-ingestion.js` permet un test k6 progressif de l'endpoint HMAC sur une instance de test. Il utilise un capteur dédié, enregistre de vraies mesures et respecte l'ordre de grandeur de la limite de 120 requêtes/minute/capteur.

À lancer uniquement sur une instance autorisée et non sur la production, avec une base de données de test isolée. Le secret est fourni par variable d'environnement et n'est ni écrit dans le script ni passé en argument de commande :

```powershell
$env:AQUAPI_URL = 'https://staging.example.test'
$env:SENSOR_ID = 'ID_DU_CAPTEUR_DE_TEST'
$env:SENSOR_SECRET = 'SECRET_DE_TEST'
k6 run .\tests\load\iot-ingestion.js
Remove-Item Env:SENSOR_SECRET
```

Le test fait monter la charge jusqu'à trois utilisateurs virtuels, vérifie que les réponses sont acceptées ou explicitement limitées (`201`/`429`), et mesure le p95. Il ne remplace pas une campagne professionnelle : relever les versions PHP/MySQL, la configuration du worker, la latence p95, le débit, les erreurs et la taille de la base, puis nettoyer les données de test selon la procédure de l'environnement.
