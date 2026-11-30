# 🎯 Trivia

Een Triviant-achtig quizspel voor **2 of meer spelers**, volledig in het Nederlands. Je maakt zelf je kennisgebieden en vragen — geen installatie of build nodig.

## Spelen

1. Open `index.html` in je browser (of host de map op een statische hosting zoals GitHub Pages).
2. Voeg per speler een naam toe (minimaal 2 spelers, maximaal 8).
3. Maak kennisgebieden aan (bijv. *Geschiedenis*, *Sport*) en vul ze met meerkeuzevragen: vraag + 4 antwoorden, waarvan 1 juist.
4. Kies het doelpuntenaantal (3–20) en klik op **Spel starten**.

## Spelverloop

- De spelers zijn om de beurt.
- De speler aan de beurt kiest een kennisgebied en krijgt een willekeurige vraag uit dat gebied.
- Goed antwoord = **+1 punt**; fout antwoord = geen punten (het juiste antwoord wordt getoond).
- Vragen komen niet twee keer achter elkaar terug; als de voorraad op is, wordt hij opnieuw geschud.
- Wie als eerste het doelpuntenaantal haalt, wint. 🏆

## Kenmerken

- Geen frameworks, geen build-stap: gewoon HTML, CSS en JavaScript.
- Vragen en spelersnamen worden lokaal in je browser bewaard (`localStorage`), zodat je de volgende keer meteen verder kunt.
- Handmatig verwijderde of gewijzigde vragen zijn direct zichtbaar in het spel.
- Een voorbeeldset met vier kennisgebieden is beschikbaar via de knop **Voorbeeldset laden**.

## Bestanden

| Bestand | Inhoud |
|---|---|
| `index.html` | Structuur: instellingen, spel en winnaarsscherm |
| `style.css` | Vormgeving, responsief voor mobiel en desktop |
| `app.js` | Spellogica: setup, beurten, punten, winnaar |
