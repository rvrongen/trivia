# 🎯 Trivia

Een Triviant-achtig quizspel voor **2 of meer spelers**, volledig in het Nederlands. Vragen staan in een **MySQL-database** en worden beheerd via een beveiligde **admin-omgeving**. Bij het starten van een spel kiest de server **willekeurige vragen** uit de database.

## Vereisten

- PHP 8.1+ met de extensies `pdo_mysql`, `session` en `mbstring`
- MySQL 5.7+ / MySQL 8 of MariaDB 10.4+
- Geen frameworks en geen Composer: gewone PHP-bestanden
- De frontend gebruikt **Bootstrap 5.3** via het jsDelivr-CDN, dus de browser heeft internettoegang nodig. Wil je volledig offline draaien, download dan `bootstrap.min.css` en `bootstrap.bundle.min.js` en pas de verwijzingen in `index.php` en `admin.php` aan.

## Installatie

1. Maak een database en gebruiker aan (of importeer `schema.sql`):

   ```sql
   CREATE DATABASE trivia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'trivia'@'localhost' IDENTIFIED BY 'sterk-wachtwoord';
   GRANT ALL PRIVILEGES ON trivia.* TO 'trivia'@'localhost';
   ```

2. Zet de verbindingsgegevens via omgevingsvariabelen (aanbevolen) of pas de standaardwaarden in `config.php` aan:

   | Variabele | Standaard | Betekenis |
   |---|---|---|
   | `DB_DRIVER` | `mysql` | `mysql` of `sqlite` (sqlite is handig om snel te testen) |
   | `DB_HOST` | `127.0.0.1` | MySQL-host |
   | `DB_PORT` | `3306` | MySQL-poort |
   | `DB_NAME` | `trivia` | Databasenaam |
   | `DB_USER` | `trivia` | Databasegebruiker |
   | `DB_PASSWORD` | *(leeg)* | Databasewachtwoord |
   | `ADMIN_PASSWORD` | `trivia-admin` | Wachtwoord voor de admin-omgeving — **verander dit!** |

3. Zet de map op je webserver (document root = deze map) en open `index.php`. De tabellen worden bij de eerste keer laden automatisch aangemaakt, inclusief een voorbeeldset van vier kennisgebieden.

Snel lokaal testen:

```bash
php -S localhost:8000
# of zonder MySQL:
DB_DRIVER=sqlite ADMIN_PASSWORD=mijn-wachtwoord php -S localhost:8000
```

## Spelen

- Open `index.php`, voeg 2–8 spelers toe en kies één of meer kennisgebieden.
- Stel in hoeveel punten nodig zijn om te winnen en hoeveel random vragen per kennisgebied de server uit de database kiest.
- Om de beurt kiest een speler een kennisgebied en beantwoordt een meerkeuzevraag. Goed = +1 punt.
- Wie als eerste het doelpuntenaantal haalt, wint. "Nieuw spel" trekt opnieuw willekeurige vragen uit de database.

## Admin-omgeving

Open `admin.php` en log in met `ADMIN_PASSWORD`. Je kunt daar:

- kennisgebieden aanmaken, hernoemen, activeren/deactiveren en verwijderen;
- per kennisgebied vragen toevoegen, wijzigen, (de)activeren en verwijderen;
- vragen met 4 antwoorden invullen en het juiste antwoord markeren;
- per vraag een optionele **uitleg** (maximaal 600 tekens) opnemen die na het beantwoorden in het spel wordt getoond, bijvoorbeeld: *"Met een top van 8848 meter is de Mount Everest de hoogste berg van het Himalaya-gebergte en van de wereld."*

Inactieve kennisgebieden en vragen worden niet gekozen in het spel.

Bestaande databases worden automatisch gemigreerd: de kolom `explanation` wordt bij het opstarten toegevoegd. Voorbeeldvragen met uitleg worden alleen ingevuld bij een **lege** database; bestaande vragen hebben een lege uitleg en kun je via de admin-omgeving aanvullen.

## Beveiliging

- Alle SQL gaat via **prepared statements** (PDO).
- De juiste antwoorden worden **niet naar de browser** gestuurd: bij de start van een spel slaat de server ze op in de tabel `games` en worden antwoorden gecontroleerd via `api.php?action=answer`. De uitleg bij een vraag wordt pas in het antwoord-response verstuurd, nádat de speler geantwoord heeft. Cheaten via de devtools van de browser is dus nutteloos.
- De admin-omgeving gebruikt een PHP-sessie (HttpOnly-cookie, SameSite=Lax) en vergelijkt het wachtwoord met `hash_equals`.
- Zet de admin-omgeving bij productie achter HTTPS, zodat het sessiecookie met het `Secure`-vlaggetje wordt verstuurd.

## Bestanden

| Bestand | Inhoud |
|---|---|
| `index.php` | Spelpagina (instellingen, spel, winnaar) |
| `game.js` | Spellogica in de browser |
| `admin.php` / `admin.js` | Admin-omgeving voor kennisgebieden en vragen |
| `api.php` | JSON-API (spel + admin) |
| `config.php` | Database- en wachtwoordconfiguratie |
| `lib/db.php` | PDO-verbinding, schema, seeddata en query's |
| `lib/helpers.php` | Validatie- en antwoordhelpers |
| `schema.sql` | Optioneel: handmatig MySQL-schema importeren |
| `style.css` | Eigen stijllaag bovenop Bootstrap 5 |

## Technische notities

- De tabel `games` bewaart 24 uur lang de juiste antwoorden van lopende spellen en wordt automatisch opgeschoond. Spelersscores worden in de browser bijgehouden.
- Bij SQLite wordt `ORDER BY RANDOM()` gebruikt en bij MySQL `ORDER BY RAND()`; dat wordt automatisch op basis van `DB_DRIVER` gekozen.
