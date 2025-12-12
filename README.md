# Járművásárlás.hu - Ajánlatkérő rendszer

Modern, PHP alapú ajánlatkérő rendszer autófelvásárláshoz.

## Funkciók

- ✅ **Modern űrlap** - 3 lépéses, drag & drop képfeltöltés
- ✅ **Admin panel** - Kártyás listázás, keresés, szűrés
- ✅ **Státusz kezelés** - Új, feldolgozás alatt, lezárt, stb.
- ✅ **Email értesítés** - Automatikus admin értesítő
- ✅ **Képfeltöltés** - Max 5 kép, biztonságos tárolás
- ✅ **Reszponzív design** - Mobilon is működik

## Telepítés

### 1. Fájlok feltöltése

Töltsd fel a teljes mappát a szerverre:
```
jarmuvasarlas/
├── admin/
│   └── index.php
├── uploads/
│   └── .htaccess
├── config.php
├── form.html
├── process.php
└── README.md
```

### 2. Adatbázis létrehozása

Hozz létre egy MySQL adatbázist (pl. `jarmuvasarlas`).

### 3. Konfiguráció

Szerkeszd a `config.php` fájlt:

```php
// Adatbázis
define('DB_HOST', 'localhost');
define('DB_NAME', 'jarmuvasarlas');
define('DB_USER', 'felhasznalo');
define('DB_PASS', 'jelszo');

// Email
define('ADMIN_EMAIL', 'info@jarmuvasarlas.hu');

// Admin belépés - VÁLTOZTASD MEG!
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'titkos_jelszo');

// Alap URL
define('BASE_URL', 'https://jarmuvasarlas.hu');
```

### 4. Jogosultságok

```bash
chmod 755 uploads/
chmod 644 uploads/.htaccess
```

### 5. Tesztelés

- Űrlap: `https://domain.hu/jarmuvasarlas/form.html`
- Admin: `https://domain.hu/jarmuvasarlas/admin/`

## WordPress integráció

### Iframe beágyazás

```html
<iframe src="/jarmuvasarlas/form.html" width="100%" height="800" frameborder="0"></iframe>
```

### Shortcode (functions.php)

```php
function jarmuvasarlas_form_shortcode() {
    return '<iframe src="/jarmuvasarlas/form.html" width="100%" height="900" frameborder="0" style="border:none;"></iframe>';
}
add_shortcode('jarmuvasarlas_form', 'jarmuvasarlas_form_shortcode');
```

Használat: `[jarmuvasarlas_form]`

## SMTP Email (opcionális)

Ha a PHP mail() nem működik, használj SMTP-t. A config.php-ban állítsd be:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'email@gmail.com');
define('SMTP_PASS', 'app_password');
```

Ehhez telepíteni kell a PHPMailer-t composer-rel.

## Biztonság

- ⚠️ Változtasd meg az admin jelszót!
- ⚠️ HTTPS használata ajánlott
- ⚠️ Az uploads mappa csak képeket szolgál ki
- ⚠️ SQL injection ellen védett (PDO prepared statements)
- ⚠️ XSS ellen védett (htmlspecialchars)

## Státuszok

| Státusz | Szín | Leírás |
|---------|------|--------|
| Új | Kék | Frissen beérkezett |
| Feldolgozás alatt | Sárga | Átnézés folyamatban |
| Ajánlat elküldve | Lila | Ügyfélnek küldve |
| Lezárt | Zöld | Sikeres üzlet |
| Elutasítva | Piros | Nem releváns |

## Hibakeresés

### Adatbázis hiba
Ellenőrizd a config.php beállításokat és hogy létezik-e az adatbázis.

### Email nem megy
- Ellenőrizd az ADMIN_EMAIL címet
- Próbáld SMTP-vel
- Nézd meg a spam mappát

### Kép nem töltődik fel
- Ellenőrizd az uploads mappa jogosultságait
- Nézd meg a PHP upload_max_filesize beállítást

## Licenc

Szabad felhasználás.
