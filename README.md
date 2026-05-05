# Universal Drawing Planner

Laravel + Vite applicatie voor het uploaden, kalibreren en intekenen van bouwtekeningen. De basis is bewust universeel gehouden: producten zijn generiek, afmetingen worden in centimeters opgeslagen en de editor werkt op de originele pixelcoordinaten van de tekening.

## Functionaliteit

- Dashboard met projectoverzicht.
- Uploadpagina voor PNG, JPG en JPEG tekeningen.
- Editor met linker productbibliotheek, centrale canvas en rechter eigenschappenpaneel.
- Zoom en pan op de tekening.
- Schaal kalibreren met een getekende lijn en werkelijke afstand in cm of meter.
- Producten plaatsen via klik of drag-and-drop.
- Geplaatste producten selecteren, verplaatsen, aanpassen, roteren, noteren en verwijderen.
- Productprijzen, live materialenoverzicht en totale materiaalkosten.
- Opslag van projecten, schaalinformatie en geplaatste producten in SQLite.
- Seeder met fictieve producten: Wandcontactdoos, Lichtpunt, Sensor, Camera, Meterkast, Laadpunt, Router en Kabelgoot.

## Vereisten

- PHP 8.3 of hoger met SQLite-extensies
- Composer
- Node.js en npm

Aanbevolen PHP-extensies voor deze applicatie:

- `curl`
- `fileinfo`
- `intl`
- `mbstring`
- `openssl`
- `pdo_sqlite`
- `sqlite3`
- `zip`

## Installatie

Vanaf een schone checkout:

```bash
composer install
copy .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan storage:link --force
php artisan migrate --seed
npm install
npm run build
```

Op Windows kan hetzelfde via:

```powershell
.\scripts\setup.ps1
```

## Lokaal starten

```bash
composer run dev
```

Of via PowerShell:

```powershell
.\scripts\dev.ps1
```

De applicatie draait dan op:

- Laravel: `http://127.0.0.1:8000`
- Vite: `http://127.0.0.1:5173`

## Belangrijke bestanden

- `app/Models/Drawing.php`, `Product.php`, `PlacedProduct.php`, `ScaleCalibration.php`
- `app/Http/Controllers/DrawingController.php`
- `app/Http/Controllers/ScaleCalibrationController.php`
- `app/Http/Controllers/EditorPlacementController.php`
- `database/migrations/*drawings*`, `*products*`, `*scale_calibrations*`, `*placed_products*`
- `database/seeders/ProductSeeder.php`
- `resources/views/drawings/show.blade.php`
- `resources/js/editor/editor.js`
- `resources/js/editor/costs.js`
- `resources/js/editor/renderer.js`
- `resources/js/editor/geometry.js`
- `resources/css/app.css`

## Tests

```bash
composer check-platform-reqs
php artisan test
npm run build
```

## Later uitbreiden

- PDF-upload en rasterisatie naar canvases.
- Meerdere lagen, legenda's en visibility toggles.
- Echte productdatabase met artikelnummers, prijzen en leveranciers.
- Gebruikersrollen en projectrechten.
- Export naar PDF, afbeelding of calculatiebestand.
- Snapping, meetlijnen, vrije vormen en symbolen per branche.
