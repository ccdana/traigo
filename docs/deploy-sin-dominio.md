# Deploy de Traigo sin dominio

Esta guía publica la tienda y la API en `http://IP-DEL-SERVIDOR`, con Nginx, PHP-FPM, PostgreSQL en Docker, correo externo de Zoho y archivos locales. Usa el Compose de producción y un único `.env`.

**El acceso por IP que se describe aquí usa HTTP: la conexión del visitante no está cifrada. Úsalo para pruebas con datos de prueba; para operar con cuentas, comprobantes y clientes reales, sigue la [guía con HTTPS](deploy-con-dominio.md).** La geolocalización de la web requiere un [contexto seguro](https://developer.mozilla.org/en-US/docs/Web/API/Geolocation_API) y no estará disponible normalmente sobre una IP pública con HTTP.

## 1. Preparar el VPS

Completa [Preparar el servidor](deploy-preparacion.md): Ubuntu 24.04, Docker, Compose, código en `/opt/traigo`, puerto 80 disponible, firewall y acceso SMTP de Zoho. No necesitas comprar ni configurar un dominio para esta modalidad.

Los comandos siguientes se ejecutan por SSH en el servidor, salvo los que se indiquen para la PC. Reemplaza la IP ilustrativa `203.0.113.10` por tu IP pública.

## 2. Completar el único .env

```bash
cd /opt/traigo
nano .env
```

Usa estos valores como referencia. Si conservas datos existentes, conserva también su `APP_KEY`. Los textos `REEMPLAZAR_...` deben sustituirse antes de arrancar:

```dotenv
APP_NAME=Traigo
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://203.0.113.10
APP_LOCALE=es

DOMAIN=203.0.113.10
HTTP_PORT=80
HTTPS_PORT=443

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=traigo
DB_USERNAME=traigo
DB_PASSWORD='REEMPLAZAR_POR_UNA_CONTRASENA_LARGA'

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
LOG_CHANNEL=stderr
LOG_LEVEL=info
SANCTUM_EXPIRATION=

MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtppro.zoho.com
MAIL_PORT=587
MAIL_USERNAME='REEMPLAZAR_POR_TU_CUENTA_ZOHO'
MAIL_PASSWORD='REEMPLAZAR_POR_TU_CLAVE_ZOHO'
MAIL_FROM_ADDRESS='REEMPLAZAR_POR_TU_REMITENTE_AUTORIZADO'
MAIL_FROM_NAME="${APP_NAME}"

RESPALDO_HORA=03:00
RESPALDO_DIAS=14
```

`DOMAIN` no lleva `http://` ni puerto; `APP_URL` sí lleva protocolo. `HTTPS_PORT` queda preparado y no publica un puerto hasta activar la configuración HTTPS. Adapta el host SMTP a tu cuenta según la [preparación de Zoho](deploy-preparacion.md#6-preparar-zoho-mail).

No agregues Cloudinary, Redis, Mailpit ni otra configuración de correo. No pongas `DB_HOST=localhost`: dentro del contenedor, PostgreSQL está en `db`.

## 3. Definir el comando de administración

Para evitar errores de archivo Compose y de ubicación, define esta función en tu sesión Bash:

```bash
traigo() {
  sudo docker compose \
    --project-directory /opt/traigo \
    --env-file /opt/traigo/.env \
    -f /opt/traigo/compose.prod.yaml "$@"
}
```

Todos los comandos `traigo` de esta guía usan esa función. Si abres otra sesión SSH, vuelve a definirla. El parámetro `--env-file` apunta al mismo y único `.env`.

Valida la configuración sin imprimir credenciales:

```bash
traigo config --quiet
```

## 4. Construir y preparar APP_KEY

```bash
traigo build --pull app nginx
```

Si `APP_KEY` ya tiene una clave de la instalación que conservarás, no la cambies. Si es una instalación nueva y está vacío:

```bash
traigo run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Copia el resultado completo, incluido `base64:`, en `APP_KEY` del `.env`:

```bash
nano /opt/traigo/.env
chmod 600 /opt/traigo/.env
traigo config --quiet
```

El comando anterior solo muestra la clave; no la guarda automáticamente en el archivo del host.

## 5. Levantar producción

```bash
traigo up -d --build --wait --wait-timeout 600
traigo ps
```

Quedan en marcha `db`, `app`, `nginx`, `programador` y `respaldo`. Laravel aplica migraciones y, si la base está vacía, carga los datos iniciales de Traigo. En producción no carga PIN `1234` ni stock de ejemplo. Los estilos se compilan durante la construcción; no se usa el servicio de desarrollo `recursos`.

Si falla el arranque, consulta los errores antes de volver a ejecutarlo:

```bash
traigo logs --tail=150 db app nginx programador respaldo
```

## 6. Verificar base, web y API

```bash
curl --fail --show-error http://127.0.0.1/up
traigo exec -T -u www-data app php artisan migrate:status
traigo exec nginx nginx -t
```

Comprueba la portada desde el navegador de tu PC: `http://203.0.113.10`. Desde PowerShell también puedes consultar:

```powershell
curl.exe -I http://203.0.113.10/up
curl.exe -I http://203.0.113.10/
```

`/up` debe devolver 200. La ruta base de la API es `http://203.0.113.10/api/v1`; esa raíz no tiene por qué devolver una página. Para comprobar una ruta protegida sin token:

```bash
curl -i -H 'Accept: application/json' http://203.0.113.10/api/v1/me
```

Debe devolver 401, porque requiere autenticación. `/up` comprueba Laravel; `migrate:status` comprueba además el acceso a PostgreSQL.

## 7. Probar Zoho y preparar los accesos

Reemplaza el destinatario antes de ejecutar esta prueba real de envío:

```bash
traigo exec -T -u www-data app php artisan tinker --execute='Illuminate\Support\Facades\Mail::raw("Prueba SMTP de Traigo", function ($message) { $message->to("tu-correo@ejemplo.com")->subject("Prueba de correo Traigo"); });'
```

Verifica también el buzón y la carpeta de spam. Si falla, revisa `traigo logs --tail=100 app` y las credenciales de Zoho.

Configura los correos reales de Jime y Dirección. Cada cuenta debe tener un correo distinto:

```bash
traigo exec -u www-data app php artisan traigo:correo JIM-01 jime@ejemplo.com
traigo exec -u www-data app php artisan traigo:correo DIR-08 direccion@ejemplo.com
traigo exec -u www-data app php artisan traigo:pin JIM-01
traigo exec -u www-data app php artisan traigo:pin DIR-08
```

El comando solicita el PIN de cuatro dígitos sin mostrarlo y pide repetirlo. Configura también los accesos del equipo que necesites. Cambiar un PIN cierra las sesiones de esa persona.

En `/ingresar`, Dirección usa `DIR-08` y su PIN, y confirma el código que llega por correo. Antes de recibir pedidos, carga el QR de cobro en el panel y registra el stock real desde la app. Comprueba que las fotos y el QR se vean; el inventario de producción comienza sin stock de prueba.

## 8. Conectar la app móvil para pruebas

En tu PC, dentro del proyecto Flutter, para **Android en debug**:

```powershell
flutter run --dart-define=API_MODE=live --dart-define=API_BASE_URL=http://203.0.113.10/api/v1
```

La configuración actual de Android permite HTTP en debug; no lo habilita para release. Android documenta el [control del tráfico sin cifrar](https://developer.android.com/privacy-and-security/security-config#CleartextTrafficPermitted). No publiques una APK de producción apuntando a este HTTP. iOS tampoco tiene una excepción HTTP configurada. Usa la guía con HTTPS para las compilaciones de distribución.

El `API_BASE_URL` de Flutter se decide al compilar; editar el `.env` del backend no cambia una app ya instalada.

## 9. Respaldos y archivos

Los datos están en los volúmenes `traigo_base` y `traigo_archivos`. Las imágenes y los comprobantes no están dentro de Git ni se suben a un proveedor externo. Reconstruir las imágenes no los borra.

El servicio de respaldo se ejecuta todos los días a las 03:00 de Bolivia y conserva 14 días, según `.env`. Para hacerlo ahora:

```bash
traigo exec respaldo traigo-respaldo ahora
traigo logs --tail=80 respaldo
sudo ls -lh /opt/traigo/respaldos/
```

Cada respaldo genera un archivo `.base.dump` y otro `.archivos.tar.gz` con el mismo sello de tiempo. Copia ambos fuera del servidor. Los crea root con permisos restringidos; para preparar una descarga al usuario SSH puedes hacer:

```bash
mkdir -p "$HOME/traigo-respaldo"
chmod 700 "$HOME/traigo-respaldo"
# Sustituye FECHA por el sello real y usa los dos archivos de ese mismo respaldo.
sudo install -o "$(id -un)" -g "$(id -gn)" -m 600 \
  /opt/traigo/respaldos/traigo-FECHA.base.dump \
  "$HOME/traigo-respaldo/traigo-FECHA.base.dump"
sudo install -o "$(id -un)" -g "$(id -gn)" -m 600 \
  /opt/traigo/respaldos/traigo-FECHA.archivos.tar.gz \
  "$HOME/traigo-respaldo/traigo-FECHA.archivos.tar.gz"
```

Desde PowerShell:

```powershell
New-Item -ItemType Directory -Path 'C:\traigo\respaldos-servidor' -Force
scp ubuntu@203.0.113.10:traigo-respaldo/traigo-FECHA.base.dump 'C:\traigo\respaldos-servidor\'
scp ubuntu@203.0.113.10:traigo-respaldo/traigo-FECHA.archivos.tar.gz 'C:\traigo\respaldos-servidor\'
```

Guarda también el `.env` de forma segura. La carpeta `traigo-respaldo` del usuario es solo una copia para transferir y no participa en la limpieza automática de 14 días.

Si trasladas datos de tu instalación local, necesitas **base y archivos**, junto con el mismo `APP_KEY`; copiar solamente el repositorio no los transfiere. El [procedimiento de restauración del README](../README.md#respaldos) reemplaza la base: detén las escrituras, selecciona un respaldo correcto y conserva una copia de lo que vas a reemplazar. Para una vuelta atrás tras una migración de esquema, restaura también la versión de código compatible.

## 10. Actualizar, reiniciar y cambiar el .env

Antes de actualizar, guarda un respaldo y el identificador de la versión actual:

```bash
cd /opt/traigo
git rev-parse HEAD
traigo exec respaldo traigo-respaldo ahora
git status
git pull --ff-only
traigo config --quiet
traigo build --pull app nginx
traigo up -d --wait --wait-timeout 600
curl --fail --show-error http://127.0.0.1/up
```

Las migraciones corren durante el arranque de `app`; planifica una ventana sin escrituras para actualizaciones que cambien el esquema. Este Compose no proporciona despliegues sin interrupciones.

Tras cambiar `.env`, ejecuta `traigo up -d --wait --wait-timeout 600`. Un `restart` por sí solo no recarga las variables inyectadas por Compose.

Para reiniciar procesos sin cambiar configuración: `traigo restart`. Para detenerlos conservando los datos: `traigo stop`. Para reanudarlos: `traigo start`. Evita `docker compose up` sin `-f`: cargaría el ambiente de desarrollo.

**No uses `down -v`, `migrate:fresh` ni limpieza de volúmenes sobre los datos de producción.** Para liberar espacio, revisa primero `sudo docker system df` y `df -h`; no elimines volúmenes de la base ni de archivos.

## 11. Resolver problemas habituales

| Síntoma | Qué revisar |
| --- | --- |
| Se abre en el servidor pero no desde tu PC | IP pública, firewall del proveedor y puerto 80 |
| `Falta DB_PASSWORD` | Valor no vacío en el único `.env` y `traigo config --quiet` |
| PostgreSQL rechaza la contraseña | Credenciales con las que se inicializó el volumen; no se corrigen cambiando solo `.env` |
| Nginx devuelve 502 | `traigo ps` y `traigo logs --tail=100 app nginx`; espera a que terminen migraciones |
| Error 500 | Registros de `app`, `APP_KEY` y acceso a la base; conserva `APP_DEBUG=false` |
| No llegan correos | Host regional, usuario completo, contraseña de aplicación, remitente y salida SMTP |
| No se mantiene la sesión en HTTP | `SESSION_SECURE_COOKIE=false`, `APP_URL` correcto y recreación con `up -d` |
| Fotos con localhost o la IP anterior | Las URL de producto están guardadas en la base; al cambiar de dirección usa el paso de actualización de fotos de la guía con dominio |
| No hay pedidos disponibles | QR de cobro y stock real; `/up` en 200 no comprueba esas condiciones |

## 12. Pasar después a dominio

Sigue [Deploy con dominio](deploy-con-dominio.md), aplicando las indicaciones del primer paso para conservar una instalación existente. Mantén el nombre de proyecto `traigo`, los volúmenes y `APP_KEY`. No crees una base nueva por cambiar la dirección del sitio.

Al terminar las pruebas por IP, el siguiente paso es activar HTTPS antes de usar datos reales.
