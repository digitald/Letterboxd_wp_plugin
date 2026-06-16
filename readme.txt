=== Letterboxd RSS Widget ===
Contributors: Letterboxd RSS Widget
Tags: letterboxd, rss, movies, widget
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

== Description ==
Mostra gli ultimi film dal feed RSS di Letterboxd in una griglia con: titolo, anno, stelline, miniatura poster e link al film su Letterboxd.

È utilizzabile sia tramite shortcode che dentro la sezione Widget (blocco Shortcode o widget HTML/Testo).

== Installation ==
1. Copia la cartella del plugin in `wp-content/plugins/letterboxd-plugin/` (oppure rinominala a tuo piacimento).
2. Attiva il plugin in WordPress (Plugins).
3. Vai su `Impostazioni -> Letterboxd` e imposta il tuo username Letterboxd e il numero di film da mostrare.

== Shortcode ==
`[letterboxd]`

Attributi:
* `username` (string, opzionale): username Letterboxd (default: impostazione in admin)
* `count` (int, opzionale): numero film da mostrare (default: impostazione in admin, es. `10`, max 50)

Esempi:
* `[letterboxd username="yourusername" count="6"]`
* `[letterboxd count="8"]` (usa username e count dalle impostazioni)

== Widget ==
Puoi inserire lo shortcode in un widget:
* Widget classico: `Testo` o `HTML personalizzato`
* Widget a blocchi: blocco `Shortcode`

== Changelog ==
= 0.1.0 =
* Prima versione: feed RSS + cache transient + stelline + poster + shortcode per pagine e widget.

