# Proyecto RSU — Sistema de Gestión de Residuos Sólidos Urbanos

Aplicación web administrativa y API REST desarrollada en **Laravel 12** para la gestión operativa de recolección de residuos sólidos urbanos (vehículos, mantenimientos, personal, contratos, asistencias, vacaciones, zonas geográficas, programaciones, cambios operativos y control de acceso por permisos).

---

## 1. Descripción general y módulos principales

El sistema está compuesto por un panel administrativo web (`/admin`) construido sobre **AdminLTE 4**, **Bootstrap 5**, **Livewire / Jetstream** y **Spatie Laravel Permission**, además de una API REST v1 (`/api/v1`) autenticada con **Laravel Sanctum**.

### Módulos web (`/admin`)

- **Panel Principal y Seguridad**
  - Dashboard de bienvenida y resumen de catálogo (`/admin`).
  - Gestión de usuarios (`/admin/users`) y matriz de permisos por usuario (`/admin/users/{id}/permissions`), con protección de permisos críticos para el rol `ADMINISTRADOR` y verificación por ruta (`EnsureRsuPermission`).
- **Gestión de Vehículos y Mantenimiento**
  - Catálogos de marcas (`/admin/brands`), modelos (`/admin/brandmodels`), tipos de vehículos (`/admin/vehicletypes`) y colores (`/admin/colors`).
  - Vehículos con galería de imágenes (`/admin/vehicles`).
  - Mantenimientos programados (`/admin/maintenances`), horarios por mantenimiento y seguimiento diario de ejecución/evidencias.
- **Gestión de Personal**
  - Tipos de personal (`/admin/employeetypes`) y registro de empleados con foto y licencia (`/admin/employees`).
  - Contratos laborales con vigencia y tipo de contrato (`/admin/contracts`).
  - Control de asistencias (`/admin/attendances`): registro manual, edición por ventana horaria de turno y **Kiosco de Marcación** (`/admin/attendances/kiosk`) por DNI y contraseña.
  - Solicitudes de vacaciones con validación de saldo de días y flujo de aprobación/rechazo (`/admin/vacations`).
- **Gestión de Programación y Territorio**
  - Turnos (`/admin/shifts`), Ubigeo (departamentos, provincias y distritos) y Feriados con carga de feriados de Perú (`/admin/holidays`).
  - Zonas geográficas con dibujo de polígonos en mapa Leaflet y explorador general (`/admin/zones`, `/admin/zones/map`).
  - Grupos de personal (`/admin/staff-groups`) y generación de programaciones individuales, masivas (`/admin/schedules/bulk`), modificación/reprogramación (`/admin/schedules/{schedule}/modify`), historial por programación y Dashboard Operativo (`/admin/schedules/dashboard`).
- **Gestión de Cambios**
  - Catálogo de motivos de cambio (`/admin/change-reasons`).
  - Cambios masivos de programaciones (`/admin/schedule-changes`) por turno, conductor, ocupante/ayudante o vehículo, con validación de asistencia (Req. 08), detección de cruces horarios (Req. 05) y reversión al eliminar un cambio (Req. 09).

### API REST móvil (`/api/v1`)

- **API Conductor:** Programaciones asignadas, registro de asistencia de cuadrilla y ejecución/seguimiento de recorridos en ruta (`trips` y `locations`). Documentación en [`docs/api-conductor.md`](docs/api-conductor.md).
- **API Ciudadano:** Registro/autenticación ciudadana, ubicación por zona, consulta de programaciones, seguimiento de recorridos y calificaciones. Documentación en [`docs/api-ciudadano.md`](docs/api-ciudadano.md).

---

## 2. Requisitos previos

Según `composer.json`, `package.json`, `.env.example` y `docker/backend/Dockerfile`:

- **PHP:** `^8.2` (en el entorno Docker del repositorio se usa PHP `8.4`) con las extensiones:
  - `bcmath`, `ctype`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pcre`, `tokenizer`, `xml`, `zip`
  - Driver PDO según el motor elegido: `pdo_sqlite` (por defecto), `pdo_mysql` o `pdo_pgsql`
- **Composer:** `2.x`
- **Node.js y NPM:** requeridos para ejecutar `node init` y compilar assets con **Vite** (`^7.0.7`)
- **Base de datos:** SQLite (opción por defecto en `.env.example`), MySQL/MariaDB o PostgreSQL (`postgres:16` en `compose.yaml`)
- **Git**
- *(Opcional)* **Docker y Docker Compose**, si deseas levantar el stack definido en `compose.yaml`.

---

## 3. Instalación paso a paso desde cero

### Paso 1: Clonar el repositorio y entrar a la carpeta del proyecto

```bash
git clone <URL_DEL_REPOSITORIO>
cd rsu_project
```

### Paso 2: Instalar dependencias de backend y frontend

```bash
composer install
npm install
npm run build
```

> El script `npm run build` definido en `package.json` ejecuta `node init && vite build` para inicializar el directorio temporal y compilar los assets en `public/build`.

### Paso 3: Configurar variables de entorno

1. Crea el archivo `.env` a partir de `.env.example`:

   **Linux / macOS / Git Bash:**
   ```bash
   cp .env.example .env
   ```

   **Windows PowerShell:**
   ```powershell
   Copy-Item .env.example .env
   ```

2. Genera la clave de aplicación:

   ```bash
   php artisan key:generate
   ```

3. Configura la conexión de base de datos en `.env`:

   - **Opción A — SQLite (configuración por defecto en `.env.example`):**
     Verifica que `.env` tenga:
     ```env
     DB_CONNECTION=sqlite
     ```
     Si el archivo `database/database.sqlite` aún no existe, créalo antes de migrar:
     ```bash
     # Linux / macOS / Git Bash
     touch database/database.sqlite
     ```
     ```powershell
     # Windows PowerShell
     New-Item -ItemType File -Path database/database.sqlite -Force
     ```

   - **Opción B — MySQL / MariaDB / PostgreSQL:**
     Ajusta `DB_CONNECTION` (`mysql`, `mariadb` o `pgsql`) y completa las credenciales en `.env`:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=nombre_base_datos
     DB_USERNAME=usuario
     DB_PASSWORD=contrasena
     ```

4. Revisa otras variables relevantes en `.env`:
   - `APP_URL=http://127.0.0.1:8000` (o la URL local que utilices, importante para enlaces de almacenamiento público).
   - `APP_LOCALE=es`
   - `FILESYSTEM_DISK=local` (o `s3` si utilizas MinIO/S3 configurando `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`).
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

### Paso 4: Ejecutar migraciones, seeders y enlace de storage

1. Ejecuta las migraciones de la base de datos:

   ```bash
   php artisan migrate
   ```

2. Ejecuta los seeders iniciales:

   ```bash
   php artisan db:seed
   ```

   `DatabaseSeeder` crea el usuario administrador de prueba (`test@example.com` con contraseña `password` según `UserFactory`) y ejecuta en orden:
   1. `UbigeoSeeder`
   2. `BrandSeeder`, `BrandModelSeeder`, `VehicleTypeSeeder`, `ColorSeeder`, `VehicleSeeder`, `VehicleImageSeeder`
   3. `ZoneSeeder`, `HolidaySeeder`, `ShiftSeeder`, `ChangeReasonSeeder`
   4. `RolesAndPermissionsSeeder`, `SyncUserRolesSeeder`
   5. `DemoMobileSeeder`

   Si necesitas ejecutar seeders específicos de manera individual:
   ```bash
   php artisan db:seed --class=RolesAndPermissionsSeeder
   php artisan db:seed --class=SyncUserRolesSeeder
   php artisan db:seed --class=ShiftSeeder
   # Opcional para datos demo del flujo ciudadano en entorno local:
   php artisan db:seed --class=DemoCitizenExperienceSeeder
   ```

3. Crea el enlace simbólico para archivos públicos (`public/storage` → `storage/app/public`), necesario para visualizar fotos de perfil y archivos almacenados en el disco `public`:

   ```bash
   php artisan storage:link
   ```

### Paso 5: Levantar el servidor local / entorno de desarrollo

**Opción 1 — Servidor Laravel estándar** (tras haber ejecutado `npm run build`):

```bash
php artisan serve
```

La aplicación quedará disponible en `http://127.0.0.1:8000` (redirige a `/admin` e inicia sesión con el usuario administrador de prueba `test@example.com` / `password` si ejecutaste `db:seed`).

**Opción 2 — Entorno completo concurrente** (definido en el script `dev` de `composer.json`):

```bash
composer run dev
```

Este comando inicia en paralelo `php artisan serve`, `php artisan queue:listen`, `php artisan pail` y `npm run dev`.

**Opción 3 — Contenedores Docker** (`compose.yaml`):

Si prefieres levantar el entorno con Docker (Nginx en puerto `8080`, PHP-FPM, PostgreSQL 16 y MinIO en puerto `9001`), define en tu entorno/archivo `.env` las variables `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD`, `MINIO_ROOT_USER` y `MINIO_ROOT_PASSWORD`, y ejecuta:

```bash
docker compose up -d --build
```

Luego ejecuta las migraciones y seeders dentro del contenedor `backend`:

```bash
docker compose exec backend php artisan migrate
docker compose exec backend php artisan db:seed
docker compose exec backend php artisan storage:link
```

---

## 4. Comandos útiles y pruebas

- **Setup rápido inicial** (script en `composer.json`; requiere base configurada y luego ejecutar `db:seed` y `storage:link` aparte):
  ```bash
  composer run setup
  ```
- **Ejecutar pruebas automatizadas** (`phpunit.xml` usa `APP_ENV=testing`):
  ```bash
  composer test
  # o directamente:
  php artisan test
  ```
- **Limpiar cachés de Laravel y permisos Spatie:**
  ```bash
  php artisan optimize:clear
  php artisan permission:cache-reset
  ```
- **Formateador de código PHP (Laravel Pint):**
  ```bash
  ./vendor/bin/pint --test
  ```
- **Script auxiliar SQLite → PostgreSQL:** el repositorio incluye `migrar_sqlite_postgresql.php` en la raíz para migrar datos existentes entre ambos motores.

---

## 5. Notas y consideraciones de entorno

- **Requisito `APP_ENV=local` para seeders demo:** tanto `DemoMobileSeeder` (invocado por `DatabaseSeeder`) como `DemoCitizenExperienceSeeder` verifican `app()->environment('local')` y lanzan una excepción si `APP_ENV` tiene otro valor (por ejemplo `production`). Si despliegas fuera de desarrollo local, ejecuta únicamente los seeders de catálogo y roles/permisos en lugar de `DatabaseSeeder` completo.
- **Sesiones, caché y colas en base de datos:** `.env.example` configura `SESSION_DRIVER=database`, `CACHE_STORE=database` y `QUEUE_CONNECTION=database`, por lo que `php artisan migrate` debe completarse antes de ingresar al sistema web.
- **Permisos directos por usuario:** el middleware `EnsureRsuPermission` (`rsu.permission`) evalúa permisos directos del usuario (`model_has_permissions`) además del rol. Al crear usuarios desde el módulo web `/admin/users` o ejecutar `SyncUserRolesSeeder`, los permisos del rol seleccionado se sincronizan automáticamente.
- **Dependencias CDN en vistas administrativas:** aunque Vite compila los assets base del proyecto (`resources/css/app.css` y `resources/js/app.js`), varias pantallas del panel usan DataTables, Select2, SweetAlert2 y mapas Leaflet mediante CDN en las plantillas Blade, por lo que se requiere acceso a internet en el navegador para cargar esos recursos y los mapas.
- **Compilación de assets frontend:** tanto `npm run dev` como `npm run build` ejecutan primero `node init`, que asegura la existencia de la carpeta `.tmp` antes de lanzar Vite.
