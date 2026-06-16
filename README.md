# Letterboxd RSS Widget

Plugin WordPress leggero che mostra gli ultimi film dal feed RSS pubblico di [Letterboxd](https://letterboxd.com/).

Per ogni film visualizza:

- titolo
- anno
- valutazione con stelline (incluse mezze stelline)
- miniatura del poster
- link alla pagina del film su Letterboxd

Il plugin non richiede API key né configurazioni complesse: usa solo il feed RSS del profilo Letterboxd.

## Requisiti e compatibilità

| Requisito | Versione minima |
|-----------|-----------------|
| WordPress | 5.8 |
| PHP | 7.4 |
| Testato fino a | WordPress 6.8 |

Inoltre serve un **profilo Letterboxd pubblico** con feed RSS attivo.

## Limiti

| Limite | Valore |
|--------|--------|
| Film per shortcode | 1–50 |
| Cache feed RSS | 1 ora |
| API esterne | solo feed pubblico `letterboxd.com` |
| Database custom | nessuno (solo opzioni WP e transient) |

Il feed RSS di un utente è disponibile all’indirizzo:

```
https://letterboxd.com/yourusername/rss/
```

## Installazione

1. Scarica o clona questa repository.
2. Copia la cartella del plugin in `wp-content/plugins/` del tuo sito WordPress.
   - Esempio: `wp-content/plugins/letterboxd-plugin/`
3. Vai in **Plugin** nell’admin di WordPress e attiva **Letterboxd RSS Widget**.
4. Apri **Impostazioni → Letterboxd** e configura:
   - **Letterboxd username** (obbligatorio)
   - **Numero film** da mostrare (default: `10`, massimo: `50`)

## Configurazione

### Impostazioni admin

In **Impostazioni → Letterboxd** puoi definire i valori di default usati dallo shortcode `[letterboxd]` quando non specifichi attributi.

| Campo | Descrizione |
|-------|-------------|
| Letterboxd username | Il tuo username Letterboxd, senza `@` |
| Numero film | Quanti film mostrare (1–50) |

### Shortcode

Lo shortcode principale è:

```
[letterboxd]
```

#### Attributi

| Attributo | Tipo | Descrizione |
|-----------|------|-------------|
| `username` | stringa | Username Letterboxd. Se omesso, usa il valore nelle impostazioni admin. |
| `count` | numero | Numero di film da mostrare (1–50). Se omesso, usa il valore nelle impostazioni admin. |

#### Esempi

Mostra 6 film di un utente specifico:

```
[letterboxd username="yourusername" count="6"]
```

Usa username e numero film dalle impostazioni admin:

```
[letterboxd]
```

Sovrascrivi solo il numero di film:

```
[letterboxd count="8"]
```

## Uso in pagina

1. Crea o modifica una pagina/articolo in WordPress.
2. Aggiungi un blocco **Shortcode** (o inserisci lo shortcode nel contenuto).
3. Incolla ad esempio:

```
[letterboxd username="yourusername" count="10"]
```

4. Salva e visualizza la pagina.

## Uso nei widget (sidebar / footer)

Lo shortcode funziona anche nella sezione widget di WordPress.

### Widget a blocchi (consigliato, WordPress 5.8+)

1. Vai in **Aspetto → Widget** (o **Personalizza → Widget**).
2. Aggiungi un blocco **Shortcode** nell’area desiderata.
3. Incolla lo shortcode, ad esempio:

```
[letterboxd count="6"]
```

4. Salva.

### Widget classici

Se il tuo tema usa ancora i widget classici:

- usa un widget **Testo**, oppure
- usa un widget **HTML personalizzato**

e incolla lo stesso shortcode.

## Cosa viene mostrato

Per ogni voce del feed RSS il plugin estrae:

| Dato | Fonte |
|------|-------|
| Titolo | tag `letterboxd:filmTitle` (con fallback dal titolo RSS) |
| Anno | tag `letterboxd:filmYear` |
| Stelline | tag `letterboxd:memberRating` (scala 0.5–5.0) |
| Poster | immagine nel campo `description` del feed |
| Link | URL della recensione/vista su Letterboxd |

Esempio di output:

- **They Were Expendable** (1945)
- ★★★☆☆

## Cache

Il feed viene memorizzato in cache per **1 ora** tramite i transient di WordPress, per evitare richieste ripetute a Letterboxd ad ogni caricamento pagina.

La cache viene svuotata all’attivazione e alla disattivazione del plugin.

## Sicurezza

Il plugin è pensato per essere semplice e sicuro:

- nessuna API key
- nessun database custom
- fetch solo verso `letterboxd.com`
- input sanitizzati (`sanitize_text_field`, `absint`)
- output escapato (`esc_html`, `esc_url`, `esc_attr`)
- nessun AJAX o codice eseguibile lato client

## Struttura del progetto

```
letterboxd-plugin/
├── letterboxd-feed.php          # file principale del plugin
├── includes/
│   ├── class-feed.php           # lettura e parsing del feed RSS
│   └── class-shortcode.php      # rendering dello shortcode
├── assets/
│   └── style.css                # stili della griglia
├── readme.txt                   # readme per WordPress.org (formato WP)
└── README.md                    # documentazione GitHub
```

## Risoluzione problemi

### Compare “Imposta un username Letterboxd valido”

Configura l’username in **Impostazioni → Letterboxd** oppure passalo nello shortcode:

```
[letterboxd username="yourusername"]
```

### Compare “Feed non disponibile”

Possibili cause:

- username errato
- profilo Letterboxd non pubblico
- problemi temporanei di rete o di Letterboxd
- hosting che blocca richieste HTTP esterne

Verifica che il feed sia raggiungibile aprendo nel browser:

```
https://letterboxd.com/yourusername/rss/
```

### Vedo i poster ma non titolo/anno/stelline

Assicurati di usare l’ultima versione del plugin: i campi custom del feed RSS devono essere parsati correttamente.

## Changelog

### 1.0.0

- Prima release stabile
- Header e documentazione in stile WordPress.org
- Shortcode `[letterboxd]` per pagine e widget
- Impostazioni admin con help inline
- Cache transient del feed (1 ora)
- Requisiti minimi: WordPress 5.8+ e PHP 7.4+
- Script `uninstall.php` per pulizia opzioni e cache

## Licenza

GPLv2 or later

Vedi [GNU General Public License v2.0](https://www.gnu.org/licenses/gpl-2.0.html).
