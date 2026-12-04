# Deploy de Traigo con dominio y HTTPS

Esta guía publica Traigo en `https://traigo.ejemplo.com`, con Nginx, PHP-FPM, PostgreSQL en Docker, correo Zoho y archivos persistentes locales. Incluye emisión y renovación del certificado con Certbot. La configuración de Laravel y Compose permanece en un único `.env`.

El ejemplo usa **un dominio comprado en Cloudflare**, un servidor Ubuntu 24.04 dedicado a Traigo y `/opt/traigo`. Sustituye `traigo.ejemplo.com`, `203.0.113.10` y los correos por tus valores reales. No incluyas `www` salvo que también lo configures en DNS, certificado y Nginx.

Para la primera puesta en marcha, Cloudflare administrará el DNS con **nube gris, DNS only**. El certificado HTTPS lo servirá Nginx con Let's Encrypt. Comprar el dominio no proporciona el servidor: necesitas también el VPS y su IP pública.

## 1. Preparar el servidor o conservar la instalación existente

Para un VPS nuevo, completa [Preparar el servidor](deploy-preparacion.md): Docker, Compose, Git, código, `.env`, firewall y Zoho. Abre 80 y 443 para el sitio; PostgreSQL y PHP-FPM no se publican.

**Si ya desplegaste por IP**, no clones otra vez ni reinicialices la base. Conserva `/opt/traigo`, los volúmenes `traigo_base` y `traigo_archivos`, las credenciales de PostgreSQL y `APP_KEY`. Haz un respaldo con el comando de la guía sin dominio antes de continuar. Los pasos de generar clave y crear accesos se omiten si ya están hechos.

## 2. Configurar el dominio en Cloudflare

### 2.1. Abrir el dominio comprado

1. Entra en el [panel de Cloudflare](https://dash.cloudflare.com/).
2. Selecciona la cuenta donde compraste el dominio y abre ese dominio.
3. Comprueba en **Overview / Información general** que la zona esté activa. Si Cloudflare te solicita verificar el correo de registro, completa esa verificación.
4. Abre **DNS → Records / Registros**.

Si lo compraste directamente en Cloudflare Registrar, ya utiliza sus nameservers: no tienes que copiar nameservers a otro proveedor ni cambiarlos por los del VPS. [Referencia de Cloudflare Registrar](https://developers.cloudflare.com/registrar/get-started/register-domain/).

### 2.2. Elegir la dirección pública

Escoge una dirección principal para la tienda y la API:

| Dirección deseada | Nombre del registro A en Cloudflare | `DOMAIN` en `.env` | `APP_URL` en `.env` |
| --- | --- | --- | --- |
| Dominio raíz: `ejemplo.com` | `@` | `ejemplo.com` | `https://ejemplo.com` |
| Subdominio: `traigo.ejemplo.com` | `traigo` | `traigo.ejemplo.com` | `https://traigo.ejemplo.com` |

Los comandos de esta guía siguen usando `traigo.ejemplo.com`. Si eliges el raíz, sustituye ese nombre en **todos** los comandos, incluido Certbot y Flutter. No necesitas un subdominio `api`: la API comparte el sitio bajo `/api/v1`.

### 2.3. Crear el registro A

En **DNS → Records**, pulsa **Add record / Añadir registro** y completa:

| Campo | Valor |
| --- | --- |
| Type / Tipo | `A` |
| Name / Nombre | `@` para el raíz, o `traigo` para el ejemplo de esta guía |
| IPv4 address / Dirección IPv4 | IP pública real del VPS |
| Proxy status / Estado del proxy | **DNS only / Solo DNS**, nube gris |
| TTL | **Auto** |

Pulsa **Save / Guardar**. Si ya hay un A para ese mismo nombre, edítalo para apuntar al VPS. Revisa que no queden otros A o CNAME incompatibles apuntando ese nombre a un sitio anterior. Conserva los registros de otros servicios. [Cómo administrar registros en Cloudflare](https://developers.cloudflare.com/dns/manage-dns-records/how-to/create-dns-records/).

No pongas `https://`, rutas, puertos ni una IP privada en el campo IPv4. La dirección ilustrativa `203.0.113.10` debe reemplazarse por tu IP real.

Para esta puesta en marcha basta el registro de la dirección elegida. No añadas un CNAME `www` suponiendo que configura la web completa: para atender también `www` necesitas cubrir ese nombre en el certificado y en Nginx.

### 2.4. Comprobar la resolución

Desde el servidor:

```bash
dig +short A traigo.ejemplo.com @1.1.1.1
dig +short AAAA traigo.ejemplo.com @1.1.1.1
```

Desde PowerShell puedes usar:

```powershell
Resolve-DnsName traigo.ejemplo.com -Type A -Server 1.1.1.1
```

Con **DNS only**, el A debe devolver tu IP pública. Espera a que el DNS público refleje la dirección correcta antes de pedir el certificado. Si publicas AAAA, su IPv6 también debe llegar al VPS y a los puertos web; si no tienes IPv6 operativo, no publiques ese registro.

Con la nube naranja, Cloudflare devuelve sus propias IP en lugar de la del VPS. Esa diferencia es esperable si más adelante activas el proxy. [Estados del proxy de Cloudflare](https://developers.cloudflare.com/dns/proxy-status/).

### 2.5. Entender HTTPS y el proxy

Mientras mantengas **DNS only**, los visitantes se conectan directamente a Nginx. Las opciones SSL/TLS del proxy de Cloudflare no sustituyen el certificado del VPS. Continúa con los pasos 3 a 6 de esta guía para instalar el certificado y arrancar HTTPS.

Para una futura activación del proxy, el modo adecuado es **SSL/TLS → Overview → Full (strict) / Completo (estricto)**, una vez que el VPS ya atienda HTTPS con un certificado válido para el nombre elegido. Ese modo verifica también el certificado del servidor de origen. [Requisitos de Full (strict)](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/).

Mantén la nube gris durante el despliegue descrito aquí. Antes de cambiarla a naranja, revisa el apartado de proxy después del paso 6; incluye ajustes adicionales para la renovación y la IP de los visitantes.

Los registros MX, SPF y DKIM del correo se configuran aparte. El paso 8 explica cómo añadirlos en Cloudflare si el remitente de Zoho usará el dominio comprado.

## 3. Completar el único .env

```bash
cd /opt/traigo
nano .env
chmod 600 .env
```

Referencia para una instalación nueva; conserva las claves y credenciales existentes cuando estés pasando de IP a dominio:

```dotenv
APP_NAME=Traigo
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://traigo.ejemplo.com
APP_LOCALE=es

DOMAIN=traigo.ejemplo.com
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
SESSION_SECURE_COOKIE=true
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

`DOMAIN` solo contiene el nombre; `APP_URL` contiene `https://` y no termina en `/`. No agregues `SESSION_DOMAIN` para este único sitio: la cookie puede conservar su ámbito de host. Nginx comunica HTTPS directamente a PHP; no necesitas habilitar confianza en proxies externos para este montaje.

Completa todos los valores `REEMPLAZAR_...`. El SMTP se adapta al plan y región de Zoho, como explica la [preparación](deploy-preparacion.md#6-preparar-zoho-mail). El correo se puede alojar en un dominio distinto al de la web.

## 4. Definir el comando de administración HTTPS

En la sesión Bash del servidor:

```bash
traigo() {
  sudo docker compose \
    --project-directory /opt/traigo \
    --env-file /opt/traigo/.env \
    -f /opt/traigo/compose.prod.yaml \
    -f /opt/traigo/compose.https.yaml "$@"
}
```

Esta función sustituye a la de la guía por IP. Vuelve a definirla al abrir otra sesión SSH. **Usa siempre los dos archivos Compose** en esta modalidad; el segundo activa TLS y conserva el puerto HTTP para la redirección y las validaciones del certificado.

```bash
traigo config --quiet
traigo build --pull app nginx
```

Para una instalación nueva con `APP_KEY` vacío:

```bash
traigo run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Pega el resultado completo en `APP_KEY` del mismo `.env`. El comando solo muestra la clave. Si migras la instalación por IP, conserva la clave existente.

## 5. Obtener el certificado

La configuración actual de Nginx carga los certificados desde `docker/nginx/certs/`. Certbot se ejecutará en el host en modo **standalone**, por lo que el puerto 80 debe quedar libre durante la validación. Eso supone una interrupción breve al emitir o renovar; no cambia la base ni los archivos. [Funcionamiento de Certbot standalone](https://eff-certbot.readthedocs.io/en/stable/using.html#standalone).

Instala Certbot y prepara el directorio:

```bash
sudo apt-get update
sudo apt-get install -y certbot
sudo install -d -m 0700 /opt/traigo/docker/nginx/certs
```

Si Nginx ya está en marcha por IP, detenlo usando únicamente el Compose de producción. En una instalación nueva puedes omitir este comando:

```bash
sudo docker compose --project-directory /opt/traigo \
  --env-file /opt/traigo/.env \
  -f /opt/traigo/compose.prod.yaml stop nginx
```

Confirma que el puerto 80 está libre:

```bash
sudo ss -ltnp '( sport = :80 )'
```

Solicita el certificado. Se usa `--cert-name traigo` para que la ruta no dependa del nombre del dominio:

```bash
sudo certbot certonly --standalone --preferred-challenges http \
  --cert-name traigo \
  --domain traigo.ejemplo.com \
  --email tu-correo@ejemplo.com \
  --agree-tos
```

Cuando termine correctamente, copia **el contenido** de los certificados a la carpeta montada por Docker:

```bash
sudo install -m 0644 /etc/letsencrypt/live/traigo/fullchain.pem \
  /opt/traigo/docker/nginx/certs/fullchain.pem
sudo install -m 0600 /etc/letsencrypt/live/traigo/privkey.pem \
  /opt/traigo/docker/nginx/certs/privkey.pem
sudo certbot certificates
```

`install` copia el archivo al que apunta el enlace de Certbot. No copies solamente los enlaces simbólicos: apuntarían fuera del directorio que ve el contenedor. La clave privada queda fuera de Git y de las imágenes.

Si la emisión falla, revisa DNS A/AAAA, acceso público al 80 y otros procesos que lo ocupen. No arranques la configuración HTTPS hasta tener ambos archivos. Si necesitas recuperar temporalmente el acceso por IP, restaura sus valores de `.env` y arranca con la función de la guía sin dominio.

## 6. Arrancar con HTTPS

```bash
traigo up -d --build --wait --wait-timeout 600
traigo ps
traigo exec nginx nginx -t
traigo exec -T -u www-data app php artisan migrate:status
```

Laravel migra y carga los datos iniciales solo si no existen usuarios. Los servicios son `db`, `app`, `nginx`, `programador` y `respaldo`. No ejecuta datos de demo ni levanta Mailpit.

Valida desde el servidor y después desde otra red:

```bash
curl -I http://traigo.ejemplo.com/
curl --fail --show-error https://traigo.ejemplo.com/up
curl -I https://traigo.ejemplo.com/
curl -i -H 'Accept: application/json' https://traigo.ejemplo.com/api/v1/me
```

La portada HTTP debe redirigir a HTTPS, `/up` debe devolver 200 y `/api/v1/me` debe devolver 401 sin token. `/up` en HTTP se conserva como comprobación interna de salud y no redirige. No uses `curl -k`: queremos verificar que el certificado sea válido.

Abre `https://traigo.ejemplo.com` en el navegador. Comprueba que el certificado cubra el nombre exacto y que no aparezcan recursos bloqueados por HTTP.

### Cloudflare después de comprobar HTTPS

Puedes dejar **DNS only** como configuración final: el dominio seguirá administrado por Cloudflare y HTTPS funcionará con el certificado de Nginx. No necesitas activar el proxy para usar tu dominio.

Si quieres añadir el proxy de Cloudflare, prepara primero estos cambios:

1. Verifica que el HTTPS directo del paso 6 funcione. Conserva el certificado de Let's Encrypt en el VPS.
2. Configura **SSL/TLS → Overview → Full (strict)**. Evita **Flexible**, que conectaría Cloudflare al origen por HTTP y puede causar bucles con la redirección de Nginx.
3. Prepara la [restauración de la IP del visitante en Nginx](https://developers.cloudflare.com/support/troubleshooting/restoring-visitor-ips/restoring-original-visitor-ips/), confiando únicamente en los rangos oficiales de Cloudflare. Las plantillas actuales no incluyen ese ajuste: sin él, Laravel verá IP de Cloudflare y los límites por IP pueden agrupar a distintos usuarios. No confíes en cabeceras de IP enviadas por cualquier origen.
4. Verifica la renovación del certificado con el proxy y tus reglas activas. Una alternativa es migrar Certbot a [DNS-01 con el plugin de Cloudflare](https://certbot-dns-cloudflare.readthedocs.io/en/stable/), que requiere su propia configuración. Los hooks del paso 10 están preparados para **standalone HTTP con nube gris**; no cambian el estado del proxy ni configuran DNS-01.
5. Cuando esos ajustes estén listos, abre **DNS → Records → Edit** en el A de Traigo, cambia **DNS only** por **Proxied / Con proxy**, nube naranja, y guarda.
6. Repite las pruebas de web, API, ingreso, comprobantes y renovación. Evita reglas de caché que guarden todas las páginas y desafíos interactivos sobre la API móvil.

Con proxy activo, comprueba también que el certificado de borde aparezca activo en **SSL/TLS → Edge Certificates**. Si decides habilitar **Always Use HTTPS** en esa pantalla, vuelve a verificar el flujo completo de renovación. [Opción Always Use HTTPS](https://developers.cloudflare.com/ssl/edge-certificates/additional-options/always-use-https/).

Estos pasos explican la activación futura del proxy; **para seguir esta guía sin modificar Nginx ni Certbot, conserva DNS only**. El modo SSL no necesita cambiarse a Flexible para resolver errores.

## 7. Actualizar las fotos si antes usabas otra dirección

En esta aplicación, `product_images.url` guarda la dirección completa de cada foto. Cambiar `APP_URL` no reescribe las fotos ya registradas. Si pasaste desde IP, localhost u otro dominio, primero genera un respaldo:

```bash
traigo exec respaldo traigo-respaldo ahora
```

Después actualiza **solo las fotos locales**, usando el `public_id` que ya identifica su archivo:

```bash
traigo exec -T -u www-data app php artisan tinker --execute='
$prefix = rtrim(config("app.url"), "/")."/storage/";
Illuminate\Support\Facades\DB::transaction(function () use ($prefix) {
    $images = Illuminate\Support\Facades\DB::table("product_images")
        ->where("public_id", "like", "local:%")
        ->get(["id_product_image", "public_id"]);
    foreach ($images as $image) {
        Illuminate\Support\Facades\DB::table("product_images")
            ->where("id_product_image", $image->id_product_image)
            ->update(["url" => $prefix.substr($image->public_id, 6)]);
    }
});
'
```

El comando cambia las URL de esas fotos a `APP_URL`; no mueve ni elimina archivos. Omítelo en una instalación nueva sin fotos. Verifica el catálogo web y móvil. El QR local se resuelve por su ruta en la aplicación; comprueba que su archivo exista en el volumen y que se pueda abrir.

## 8. Zoho, accesos y primera operación

### 8.1. Configurar el correo del dominio en Cloudflare

Si ya tienes una cuenta Zoho en otro dominio y la usarás como remitente, puedes conservarla y pasar a la prueba SMTP. Si quieres enviar desde una dirección del dominio comprado, por ejemplo `notificaciones@ejemplo.com`:

1. Entra en **Zoho Mail Admin Console → Domains / Dominios → Add / Añadir** y agrega el dominio del correo, por ejemplo `ejemplo.com`. No tiene que ser el subdominio donde está la web.
2. Elige la verificación DNS manual y copia el registro TXT o CNAME que Zoho muestre para verificar propiedad.
3. En **Cloudflare → tu dominio → DNS → Records → Add record**, añade el tipo, nombre y contenido exactos. Si usas CNAME para el correo o la verificación, déjalo en **DNS only**.
4. Vuelve a Zoho y verifica el dominio.
5. En las secciones **MX, SPF y DKIM** de la configuración de correo de Zoho, obtiene los registros y créalos en Cloudflare con sus valores y prioridades exactos. Para DKIM, crea el selector en Zoho, publica el registro indicado y vuelve a verificarlo allí.
6. Crea la cuenta remitente o el alias autorizado en Zoho y confirma que puedes enviar y recibir. Luego carga sus credenciales en el único `.env` de Traigo.

Referencia de los registros que encontrarás:

| Finalidad | Tipo habitual | Nombre y contenido |
| --- | --- | --- |
| Verificar propiedad | TXT o CNAME | Los que muestre Zoho para tu dominio |
| Recibir correo en Zoho | MX | Servidores y prioridades de tu centro de datos |
| Autorizar envío | TXT, SPF | Un único registro SPF para ese nombre, con los emisores que correspondan |
| Firmar correo | TXT, DKIM | Selector y clave pública indicados por Zoho |

No copies valores MX de otra región ni publiques dos registros SPF separados para el mismo nombre. Si ya usas otro servicio de correo, revisa su migración antes de reemplazar los MX. No actives Cloudflare Email Routing sobre los mismos buzones de este procedimiento: aquí el correo se entrega en Zoho.

Zoho también ofrece integración **Login to my DNS / Iniciar sesión en mi DNS** para automatizar registros en Cloudflare. Si la usas, revisa los cambios solicitados antes de autorizarlos. [Guía oficial de Zoho para Cloudflare](https://www.zoho.com/mail/help/adminconsole/cloudflare.html).

Para comprobar desde el servidor, usando el dominio real del correo y el selector real de DKIM:

```bash
dig +short MX ejemplo.com @1.1.1.1
dig +short TXT ejemplo.com @1.1.1.1
dig +short TXT SELECTOR._domainkey.ejemplo.com @1.1.1.1
```

El A de la web sigue apuntando al VPS. El MX apunta a Zoho; no a la IP del VPS.

### 8.2. Probar SMTP y preparar las cuentas

Envía una prueba real al destinatario que reemplaces en este comando:

```bash
traigo exec -T -u www-data app php artisan tinker --execute='Illuminate\Support\Facades\Mail::raw("Prueba SMTP de Traigo", function ($message) { $message->to("tu-correo@ejemplo.com")->subject("Prueba de correo Traigo"); });'
```

Configura los correos y PIN de las cuentas iniciales si todavía no lo hiciste:

```bash
traigo exec -u www-data app php artisan traigo:correo JIM-01 jime@ejemplo.com
traigo exec -u www-data app php artisan traigo:correo DIR-08 direccion@ejemplo.com
traigo exec -u www-data app php artisan traigo:pin JIM-01
traigo exec -u www-data app php artisan traigo:pin DIR-08
```

Los correos deben ser distintos y los PIN se introducen de forma oculta. En `/ingresar`, Dirección usa `DIR-08`, su PIN y el código recibido por correo. Configura el resto del equipo, carga el QR bancario y registra el stock real. Verifica registro de cliente, recepción del código, ingreso, fotos, creación de un pedido y carga del comprobante antes de abrir las ventas.

## 9. Conectar la app móvil

En tu PC, dentro del proyecto Flutter:

```powershell
flutter run --dart-define=API_MODE=live --dart-define=API_BASE_URL=https://traigo.ejemplo.com/api/v1
```

Para generar una APK de distribución, con la configuración de firma de Android ya preparada:

```powershell
flutter build apk --release --dart-define=API_MODE=live --dart-define=API_BASE_URL=https://traigo.ejemplo.com/api/v1
```

Si distribuyes por Play Store, genera el bundle con `flutter build appbundle --release` y los mismos `--dart-define`. La firma y publicación en la tienda son pasos independientes del deploy del backend.

Las direcciones se incorporan al compilar: al cambiar de IP a dominio, recompila y distribuye la app. El backend no puede cambiar esa constante en una app ya instalada.

## 10. Automatizar la renovación del certificado

Certbot renueva su copia bajo `/etc/letsencrypt`, pero Nginx usa las copias de `/opt/traigo/docker/nginx/certs`. Configura tres hooks: detener Nginx para liberar el 80, copiar el certificado renovado y volver a iniciar Nginx. Los hooks de despliegue se ejecutan al renovar correctamente. [Referencia de hooks de Certbot](https://eff-certbot.readthedocs.io/en/stable/using.html#renewing-certificates).

Este procedimiento supone que el VPS usa estos hooks para Traigo. Si ya administras otros certificados en el mismo servidor, integra los hooks con esa configuración antes de activarlos.

```bash
sudo install -d /etc/letsencrypt/renewal-hooks/pre \
  /etc/letsencrypt/renewal-hooks/deploy \
  /etc/letsencrypt/renewal-hooks/post
```

Hook previo:

```bash
sudo tee /etc/letsencrypt/renewal-hooks/pre/traigo-stop >/dev/null <<'SH'
#!/bin/sh
set -eu
cd /opt/traigo
/usr/bin/docker compose --env-file .env -f compose.prod.yaml -f compose.https.yaml stop nginx
SH
```

Hook de copia; se limita al certificado llamado `traigo`:

```bash
sudo tee /etc/letsencrypt/renewal-hooks/deploy/traigo-copy >/dev/null <<'SH'
#!/bin/sh
set -eu
[ "${RENEWED_LINEAGE:-}" = /etc/letsencrypt/live/traigo ] || exit 0
install -m 0644 "$RENEWED_LINEAGE/fullchain.pem" /opt/traigo/docker/nginx/certs/fullchain.pem
install -m 0600 "$RENEWED_LINEAGE/privkey.pem" /opt/traigo/docker/nginx/certs/privkey.pem
SH
```

Hook posterior:

```bash
sudo tee /etc/letsencrypt/renewal-hooks/post/traigo-start >/dev/null <<'SH'
#!/bin/sh
set -eu
cd /opt/traigo
/usr/bin/docker compose --env-file .env -f compose.prod.yaml -f compose.https.yaml start nginx
SH
sudo chmod 0755 /etc/letsencrypt/renewal-hooks/pre/traigo-stop \
  /etc/letsencrypt/renewal-hooks/deploy/traigo-copy \
  /etc/letsencrypt/renewal-hooks/post/traigo-start
```

Prueba el flujo completo. Esta prueba detiene y vuelve a iniciar Nginx; hazla en un momento en que puedas tolerar una interrupción breve:

```bash
sudo certbot renew --cert-name traigo --dry-run --run-deploy-hooks
traigo ps
curl --fail --show-error https://traigo.ejemplo.com/up
```

El dry run con `--run-deploy-hooks` usa el certificado activo para el hook de copia; no instala el certificado de prueba. Después habilita el temporizador del paquete de Ubuntu:

```bash
sudo systemctl enable --now certbot.timer
sudo systemctl list-timers certbot.timer
```

Si necesitas diagnosticarlo:

```bash
sudo journalctl -u certbot.service --since '7 days ago'
sudo certbot certificates
```

Mantén el registro A de Traigo en **Cloudflare → DNS → Records → DNS only**, y el puerto 80 públicamente accesible para este procedimiento de renovación HTTP. El contenedor Nginx no obtiene ni renueva certificados por sí mismo. Si falla un hook, revisa los registros de Certbot y verifica que Nginx haya vuelto a arrancar. Si cambias el DNS o activas el proxy, vuelve a probar la renovación; el temporizador no modifica Cloudflare automáticamente.

## 11. Respaldos y restauración

PostgreSQL y archivos viven en los volúmenes `traigo_base` y `traigo_archivos`; los respaldos diarios quedan en `/opt/traigo/respaldos`, a las 03:00 de Bolivia, con 14 días de retención por defecto.

```bash
traigo exec respaldo traigo-respaldo ahora
traigo logs --tail=100 respaldo
sudo ls -lh /opt/traigo/respaldos/
```

Copia fuera del servidor el `.base.dump` y `.archivos.tar.gz` del mismo momento, y guarda el `.env` de forma segura. El [paso de transferencia de la guía por IP](deploy-sin-dominio.md#9-respaldos-y-archivos) muestra cómo descargarlos desde Windows. Los certificados y la configuración de Certbot tampoco están incluidos en el respaldo diario; se pueden volver a emitir, pero conserva su configuración para recuperar la renovación automática.

Para restaurar, sigue el [procedimiento del README](../README.md#respaldos), agregando `-f compose.https.yaml` a todos los comandos Compose. Reemplaza datos solo con un respaldo verificado y con las escrituras detenidas. Conserva `APP_KEY`; si vuelves a una base previa a una migración, usa también el código compatible. Una prueba de restauración debe hacerse en un ambiente aislado, sin enviar correos reales.

## 12. Actualizar y mantener

Vuelve a definir la función HTTPS del paso 4 en cada sesión nueva. Antes de actualizar:

```bash
cd /opt/traigo
git rev-parse HEAD
traigo exec respaldo traigo-respaldo ahora
git status
git pull --ff-only
traigo config --quiet
traigo build --pull app nginx
traigo up -d --wait --wait-timeout 600
traigo exec nginx nginx -t
curl --fail --show-error https://traigo.ejemplo.com/up
```

Las migraciones se aplican en el arranque de `app`. Planifica una ventana sin escrituras cuando cambie el esquema; este Compose no implementa actualizaciones sin interrupción. Guardar el commit y un respaldo permite preparar una recuperación consistente si algo falla.

Tras editar `.env`, usa `traigo up -d --wait --wait-timeout 600` para recrear los servicios afectados. `restart` no recarga las variables de Compose. Para revisar registros:

```bash
traigo logs --tail=150 nginx app db programador respaldo
```

`traigo stop` detiene conservando los datos; `traigo start` reanuda. No uses el Compose de desarrollo ni cambies el nombre de proyecto para actualizar. No ejecutes `down -v`, `migrate:fresh` o limpieza de volúmenes en producción.

## 13. Resolver problemas habituales

| Síntoma | Qué revisar |
| --- | --- |
| El dominio comprado no resuelve | Zona activa en Cloudflare, verificación de registro y registro A correcto; no hace falta cambiar nameservers a los del VPS |
| DNS devuelve IP de Cloudflare | El registro está en Proxied; con DNS only debe verse la IP del VPS |
| Error 521 o 522 de Cloudflare | Nginx en marcha, IP de origen y conectividad desde Cloudflare al puerto del sitio |
| Error 525 o 526 de Cloudflare | TLS del origen, certificado vigente y nombre correcto; comprueba HTTPS directo y Full (strict) |
| Bucle de redirecciones tras activar proxy | Modo Flexible o reglas de redirección contradictorias; usa Full (strict) con origen HTTPS válido |
| Certbot no valida | DNS público A/AAAA, puerto 80, proxy DNS y que no haya otro proceso usando ese puerto |
| Nginx no arranca por certificado | Ambos archivos, permisos, contenido copiado y correspondencia entre clave y certificado |
| El certificado no coincide con la web | Dominio exacto pedido a Certbot y configurado en `.env`; no se incluye `www` automáticamente |
| HTTP no redirige o HTTPS desaparece al actualizar | La función debe incluir los dos `-f` de producción y HTTPS |
| Nginx devuelve 502 | Salud de `app`, migraciones y registros de Nginx/PHP |
| Navegador bloquea imágenes por HTTP | Ejecuta el paso de fotos locales después de respaldar y confirma `APP_URL=https://...` |
| Error de sesión o redirección | `APP_URL`, `SESSION_SECURE_COOKIE=true`, cookies del sitio anterior y recreación de servicios |
| No llegan códigos | Zoho, SMTP saliente, remitente autorizado y correo real de Jime/Dirección |
| La app sigue llamando a la IP anterior | Recompila con el `API_BASE_URL` HTTPS y reinstala la compilación correcta |
| Certbot renueva pero se ve el certificado viejo | Hook de copia, reinicio de Nginx y certificado que realmente se sirve |

La verificación final debe incluir HTTPS sin advertencias, correo recibido, accesos, catálogo y QR, comprobantes, conexión de la app, respaldo fuera del servidor y una prueba satisfactoria de renovación.
