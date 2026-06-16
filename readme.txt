=== Letterboxd RSS Widget ===
Contributors: digitald
Tags: letterboxd, rss, movies, widget, shortcode, films
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Mostra gli ultimi film dal feed RSS pubblico di Letterboxd con titolo, anno, stelline, poster e link.

== Description ==

Letterboxd RSS Widget è un plugin leggero che legge il feed RSS pubblico di un profilo Letterboxd e mostra gli ultimi film in una griglia responsive.

Per ogni film vengono mostrati:

* titolo
* anno
* valutazione con stelline (incluse mezze stelline)
* miniatura del poster
* link alla pagina del film su Letterboxd

Il plugin non richiede API key né configurazioni complesse.

= Limiti =

* Richiede un profilo Letterboxd pubblico con feed RSS attivo.
* Numero massimo di film per shortcode: 50.
* Cache del feed: 1 ora.
* Compatibile con WordPress 5.8+ e PHP 7.4+.

= Shortcode =

`[letterboxd]`

Attributi opzionali:

* `username` — username Letterboxd
* `count` — numero di film da mostrare (1-50)

= Widget =

Lo shortcode può essere inserito anche in sidebar o footer tramite il blocco Shortcode di WordPress, oppure in un widget Testo/HTML classico.

== Installation ==

1. Carica la cartella del plugin in `/wp-content/plugins/letterboxd-plugin/`.
2. Attiva il plugin dalla schermata Plugin di WordPress.
3. Vai in `Impostazioni -> Letterboxd` e imposta il tuo username Letterboxd.
4. Inserisci `[letterboxd]` in una pagina, un articolo o un widget.

== Frequently Asked Questions ==

= Serve un account Letterboxd a pagamento? =

No. Basta un profilo pubblico con feed RSS attivo.

= Posso usare più username diversi? =

Sì. Puoi passare `username` nello shortcode, ad esempio `[letterboxd username="yourusername" count="6"]`.

= Perché non vedo subito l'ultimo film aggiunto? =

Il feed viene messo in cache per 1 ora per ridurre le richieste a Letterboxd.

= Il plugin modifica il database? =

Salva solo due opzioni di configurazione e una cache temporanea tramite i transient di WordPress.

== Screenshots ==

1. Griglia dei film con poster, titolo, anno e stelline.
2. Pagina impostazioni con help per shortcode e widget.

== Changelog ==

= 1.0.0 =
* Prima release stabile.
* Shortcode `[letterboxd]` per pagine e widget.
* Impostazioni admin con help inline.
* Cache transient del feed RSS (1 ora).
* Supporto stelline con mezzi punti.
* Requisiti minimi: WordPress 5.8+ e PHP 7.4+.

== Upgrade Notice ==

= 1.0.0 =
Prima release stabile del plugin.
