# Flyball-Zeit – automatische Zeitmessung aus Videos

Web-App, die Flyball-Läufe aus Zeitlupenvideos auswertet (Einzelzeiten, Wechsel, Teamzeit).
Dieses Repo wird auf dem Server nach `public_html/zeit` geklont (https://zeit.61015.de).

# Einrichtung

Ziel: Ihr filmt in der Kamera-App in Zeitlupe, die Videos landen automatisch auf
**zeit.61015.de**, und die App wertet sie aus. Kosten: keine (vorhandenes Hetzner-Webhosting).

Das Auswerten läuft immer auf dem Gerät. Internet braucht nur das Hoch- und Herunterladen.

---

## 1. Subdomain anlegen (konsoleH)

1. In der **konsoleH** das Webhosting-Paket öffnen, in dem das Portal läuft.
2. Eine **Subdomain** `zeit.61015.de` anlegen und ihr einen **eigenen Ordner** geben, z. B. `/zeit`.
3. Für die Subdomain ein **kostenloses SSL-Zertifikat (Let's Encrypt)** aktivieren.
   Ohne HTTPS funktionieren Kamera, Offline-Modus und schnelle Auswertung nicht.

## 2. App per Git auf den Server holen (SSH)

Der Ordner `public_html/zeit` darf dafür noch leer sein.

```bash
cd ~/public_html
rmdir zeit                      # den leeren Ordner entfernen
git clone https://github.com/Caverno123/zeitmess-app.git zeit
cd zeit
cp config.beispiel.php config.php
```

## 3. Team-Schlüssel eintragen

In `config.php` (nur auf dem Server, nie im Repo) die Zeile

    const SCHLUESSEL = 'HIER-EIGENEN-SCHLUESSEL-EINTRAGEN';

mit dem eigenen Team-Schlüssel füllen – z. B. per

```bash
sed -i "s/HIER-EIGENEN-SCHLUESSEL-EINTRAGEN/DEIN-SCHLUESSEL/" config.php
```

`AUFBEWAHRUNG_TAGE` legt fest, wann Videos automatisch gelöscht werden (Standard 14 Tage).

**Updates einspielen:** `cd ~/public_html/zeit && git pull` – `config.php` und die Videos
bleiben dabei unberührt.

| Datei | Zweck |
|---|---|
| `index.html` | die App |
| `upload.php` | nimmt Videos vom Kurzbefehl an |
| `liste.php` | liefert der App die Videoliste, löscht alte Videos |
| `config.beispiel.php` → `config.php` | Team-Schlüssel und Aufbewahrungsdauer |
| `.user.ini` | erlaubt große Uploads (bis 1 GB) |
| `.htaccess`, `videos/.htaccess` | Schutz von Einstellungen, Git-Ordner und Videoordner |
| `sw.js`, `manifest.webmanifest`, `icon-*.png` | App startet auch offline, Symbol für den Home-Bildschirm |
| `mp4box.all.min.js` | Hilfsbibliothek für die schnelle Auswertung (Lizenz in `mp4box-LICENSE.txt`) |

## 4. Testen

1. `https://zeit.61015.de` öffnen. Unter „Videos vom Team“ den Team-Schlüssel eingeben.
2. Erscheint „Noch keine Videos hochgeladen.“, funktioniert die Verbindung.
3. In Safari: **Teilen → Zum Home-Bildschirm**. Dann startet die App wie eine normale App.

Falls große Uploads scheitern („Keine Videodaten angekommen“): In der konsoleH bei den
**PHP-Einstellungen** des Pakets `upload_max_filesize` und `post_max_size` erhöhen
(z. B. 1024M) und `max_execution_time` auf 600. Die Datei `.user.ini` versucht das
bereits, nicht jeder Tarif erlaubt es aber.

## 5. Kurzbefehl auf jedem Handy einrichten (einmalig)

### 5a. Kurzbefehl „Flyball-Upload“

In der App **Kurzbefehle** → **+** → Name „Flyball-Upload“. Diese Aktionen hinzufügen:

1. **Neueste Videos abrufen** – Anzahl: 1
2. **Gerätedetails abrufen** – Detail: Gerätename
3. **URL-Codierung** – Eingabe: Gerätename (macht Leerzeichen URL-tauglich)
4. **Inhalte von URL abrufen**
   - URL:
     `https://zeit.61015.de/upload.php?schluessel=DEIN-SCHLÜSSEL&name=` **[Neueste Videos → Name]** `&geraet=` **[URL-codierter Text]**
     (die Teile in eckigen Klammern über die blauen Variablen einfügen; bei „Neueste Videos“
     auf die Variable tippen und „Name“ wählen)
   - Methode: **PUT**
   - Anforderungstext: **Datei** → **Neueste Videos**
5. **Mitteilung anzeigen** – Text: „Video hochgeladen“ (optional)

Zum Test: ein kurzes Zeitlupenvideo aufnehmen, Kurzbefehl antippen. In der App muss das
Video unter „Videos vom Team“ erscheinen.

**Nur im WLAN hochladen (optional):** Ganz am Anfang „Netzwerkdetails abrufen“ (WLAN →
Netzwerkname) und „Wenn … hat keinen Wert → Kurzbefehl stoppen“ einfügen.

### 5b. Automatisch nach dem Filmen

Kurzbefehle → **Automation** → **Neue Automation** → **App** → **Kamera** →
**„Ist geschlossen“** → **„Sofort ausführen“** → Kurzbefehl **Flyball-Upload** wählen.

Ab jetzt wird nach jedem Schließen der Kamera das neueste Video hochgeladen. Wird dasselbe
Video zweimal geschickt, speichert der Server es nur einmal.

## 6. Im Training

1. Kamera auf Höhe der Startlinie aufstellen (am besten auf der gegenüberliegenden
   Bahnseite), **Zeitlupe** wählen, filmen, Kamera schließen → Upload startet.
2. Am Auswerte-Gerät in der App **„Neue Videos automatisch laden und auswerten“** einschalten.
   Neue Videos werden dann von selbst geladen und ausgewertet.
3. Die gelben Linien einmal auf die beiden Sensorleisten legen – die App merkt sie sich.

## Noch zu prüfen

- Ob der Kurzbefehl die **Original-Zeitlupe** (volle Bildrate) hochlädt: Nach dem ersten
  Upload zeigt die App „ca. 200 Bilder/s“ oder „ca. 240 Bilder/s“. Steht dort 30, kommt eine
  verlangsamte Fassung an – dann bitte melden.
