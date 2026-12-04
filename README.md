# Traigo · backend

Backend Laravel 13 de la app **Traigo Equipo** y de la tienda web de TRAIGO.
El contrato de la API móvil está en el repositorio de la app, en
`docs/api-contract.md`.

## Qué hay hecho

| Fase | Contenido | Estado |
|---|---|---|
| 1 | Base de la API e ingreso: `POST /auth/login`, `/auth/two-factor`, `/auth/two-factor/resend`, `/auth/logout` y `GET /me` | Hecha |
| 2 | Catálogo (`/catalog`) y ventas (`/orders`): registrar, listar, cancelar y subir el comprobante | Hecha |
| 3 | Inicio (`/home`), «Equipo» (`/team/week`), «Mi semana» (`/me/week`), evidencia y entregas de Sistemas | Hecha |
| 4 | Almacén: despachos (`/warehouse`), caja del día y cierres (`/cash`), stock y conteos (`/inventory`) | Hecha |
| 5 | Panel de Jime (`/control`): resumen y pendientes, pagos, evidencia y valores, cajas, entregas, devoluciones y duplicados, cumplimiento, cierre semanal, bono y comisiones | Hecha |
| 6 | «Más» y Dirección: precios y sus cambios, autorizaciones (`/management`), historial, reportes en Excel, estado de respaldos y accesos | Hecha |

La tienda web usa el mismo catálogo, pedidos e inventario que la app.
El cliente realiza el pago por QR y carga su comprobante. Jime lo revisa y
almacén prepara y despacha el pedido.

## Con Docker

Guías de despliegue paso a paso:

- [Sin dominio: acceso por IP](docs/deploy-sin-dominio.md).
- [Con dominio en Cloudflare y HTTPS: DNS, Zoho, certificado y renovación](docs/deploy-con-dominio.md).
- [Preparación común del servidor Ubuntu](docs/deploy-preparacion.md).

Se usa **un único `.env` en la raíz** para Docker Compose y Laravel. Ya está
preparado en esta instalación; no se generan archivos por ambiente. Contiene
secretos, por eso Git y la construcción de imágenes lo excluyen. En un clon
nuevo debes crear ese archivo o transferirlo de forma segura antes de arrancar.

El flujo es **PostgreSQL → PHP-FPM → Nginx**. PHP 8.4 ejecuta Laravel; Nginx
sirve la tienda, la API y las imágenes públicas. PostgreSQL 15 guarda sus datos
en un volumen y no publica puertos. El correo sale directamente por Zoho Mail;
las imágenes se guardan en el servidor, sin servicios de imágenes externos.

Hace falta Docker Desktop o Docker Engine con Compose, e internet durante la
primera construcción. Se conservan los nombres de proyecto y los volúmenes
anteriores: desarrollo (`traigo-dev`) y servidor (`traigo`) tienen datos separados.

### En tu PC

Comprueba en `.env`: `APP_ENV=local`, `APP_DEBUG=true`, `DB_HOST=db`,
`DOMAIN=localhost`, `HTTP_PORT=8000`, `APP_URL=http://localhost:8000` y
`SESSION_SECURE_COOKIE=false`. Completa las credenciales de correo de Zoho.

```powershell
docker compose up -d --build
```

La primera vez instala dependencias, migra, carga los datos de Traigo (catálogo
e inventario incluidos) con el PIN de prueba `1234`, y compila la tienda. Nginx
espera a que Laravel y los recursos estén listos. Abre <http://localhost:8000>. Si cambias el puerto,
actualiza tanto `HTTP_PORT` como `APP_URL` en el mismo `.env`.

La app en el emulador usa `API_BASE_URL=http://10.0.2.2:8000/api/v1`.
Para un celular físico, usa la IP de tu PC en `APP_URL` y en la URL de la API.

```powershell
docker compose logs -f nginx app programador
```

```powershell
docker compose exec -u www-data app php artisan traigo:pin ALI-04
```

```powershell
docker compose run --rm recursos
```

```powershell
docker compose run --rm pruebas
```

`pruebas` usa `traigo_test` y correo en memoria, sin enviar mensajes por Zoho.
En un volumen de desarrollo creado antes de añadir la base de pruebas, créala
una vez con `docker compose exec db sh -c 'createdb -U "$POSTGRES_USER" traigo_test'`.
`docker compose down` conserva los datos; `docker compose down -v` los **borra**.
Cambiar `DB_USERNAME`, `DB_DATABASE` o `DB_PASSWORD` en `.env` no cambia un
PostgreSQL que ya tiene datos: hay que modificar también la base existente.

### Correo de Zoho

Todos los correos usan el mismo SMTP: acceso del equipo, registro y
recuperación de contraseña. No hace falta otro contenedor ni otra configuración
de correo. En el único `.env`, completa `MAIL_USERNAME`, `MAIL_PASSWORD` y
`MAIL_FROM_ADDRESS` con la cuenta o un alias autorizado de Zoho. Las credenciales
conservadas del proveedor anterior deben reemplazarse.

La configuración inicial usa `MAIL_SCHEME=smtp`, `MAIL_PORT=587` (STARTTLS) y
`MAIL_HOST=smtppro.zoho.com` para una organización de pago. Las cuentas
personales/gratuitas pueden usar `smtp.zoho.com`. Confirma el servidor en tu
cuenta: depende del plan y del centro de datos. Con 2FA, utiliza una contraseña
de aplicación. Consulta la [configuración SMTP oficial de Zoho](https://www.zoho.com/mail/help/zoho-smtp.html).

Después de cambiar `.env`, recrea los contenedores con el comando `up -d` de
su ambiente. Un simple `restart` no vuelve a cargar las variables de Compose.

### En un servidor

Usa `compose.prod.yaml` directamente, sin combinarlo con el de desarrollo.
En el mismo `.env`, configura `APP_ENV=production`, `APP_DEBUG=false`,
`HTTP_PORT=80` y una contraseña de base propia del servidor. Conserva
`DB_HOST=db` y la clave `APP_KEY`. Antes de tener dominio puedes usar
`DOMAIN=localhost` y `APP_URL=http://IP-DEL-SERVIDOR`; deja
`SESSION_SECURE_COOKIE=false` mientras uses HTTP.

```bash
docker compose -f compose.prod.yaml up -d --build
```

Se levantan `db`, `app`, `nginx`, `programador` y `respaldo`. Laravel migra y
carga los datos reales iniciales, sin PIN ni stock de prueba. Nginx y PHP llevan
los recursos de la misma compilación. PHP y PostgreSQL solo son accesibles
dentro de Docker. La base y los archivos subidos persisten al reconstruir.

Si es una instalación nueva y `APP_KEY` está vacío, construye la imagen,
genera la clave y pega el resultado en `APP_KEY` del mismo `.env`:

```bash
docker compose -f compose.prod.yaml build app
```

```bash
docker compose -f compose.prod.yaml run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Luego ejecuta `up -d --build` y configura el correo y PIN de las personas:

```bash
docker compose -f compose.prod.yaml exec -u www-data app php artisan traigo:correo JIM-01 correo@ejemplo.com
```

```bash
docker compose -f compose.prod.yaml exec -u www-data app php artisan traigo:pin JIM-01
```

Para actualizar, descarga el código y repite `up -d --build`. Puedes consultar
los registros con `docker compose -f compose.prod.yaml logs -f nginx app programador respaldo`.

### Añadir un dominio y HTTPS

1. Apunta el DNS del dominio al servidor y abre los puertos 80 y 443.
2. En `.env`, cambia `DOMAIN=tu-dominio.com`, `APP_URL=https://tu-dominio.com`,
   `HTTP_PORT=80`, `HTTPS_PORT=443` y `SESSION_SECURE_COOKIE=true`.
3. Coloca un certificado válido y su clave en
   `docker/nginx/certs/fullchain.pem` y `docker/nginx/certs/privkey.pem`.
   Esos archivos están excluidos de Git y de las imágenes.
4. Activa la configuración HTTPS preparada:

```bash
docker compose -f compose.prod.yaml -f compose.https.yaml up -d --build
```

Nginx redirige HTTP a HTTPS. El certificado debe obtenerse y renovarse con tu
proveedor o cliente ACME; esta configuración no lo emite ni lo renueva sola.
Después de renovarlo, ejecuta
`docker compose -f compose.prod.yaml -f compose.https.yaml exec nginx nginx -s reload`.
Usa ambos archivos Compose también en las siguientes actualizaciones con HTTPS.
La app móvil usará `API_BASE_URL=https://tu-dominio.com/api/v1`.
No hace falta `TRUSTED_PROXIES` cuando este Nginx termina el TLS: comunica el
HTTPS directamente a PHP-FPM.

### Respaldos

En producción, cada día a `RESPALDO_HORA` (03:00 en Bolivia por defecto),
`respaldo` guarda la base y los archivos subidos en `respaldos/`. Conserva
`RESPALDO_DIAS` días (14 por defecto). Copia esos respaldos fuera del servidor.
Para generar uno ahora:

```bash
docker compose -f compose.prod.yaml exec respaldo traigo-respaldo ahora
```

Restaurar **reemplaza la base actual**. Con el sistema detenido para escrituras,
restaura la base y los archivos del mismo respaldo. Cambia `FECHA` por el sello
real del archivo:

```bash
docker compose -f compose.prod.yaml stop nginx app programador respaldo
```

```bash
docker compose -f compose.prod.yaml exec db sh -c 'dropdb -U "$POSTGRES_USER" "$POSTGRES_DB" && createdb -U "$POSTGRES_USER" "$POSTGRES_DB"'
```

```bash
cat respaldos/traigo-FECHA.base.dump | docker compose -f compose.prod.yaml exec -T db sh -c 'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner'
```

```bash
docker compose -f compose.prod.yaml run --rm --no-deps -v "$PWD/respaldos:/respaldos:ro" --entrypoint tar app -xzf /respaldos/traigo-FECHA.archivos.tar.gz -C /var/www/html/storage
```

```bash
docker compose -f compose.prod.yaml up -d
```

Añade `-f compose.https.yaml` a estos comandos si ya activaste HTTPS. Si era
una prueba de restauración, registra el resultado:

```bash
docker compose -f compose.prod.yaml exec -u www-data app php artisan traigo:respaldo restauracion
```

## Instalar en una PC de desarrollo sin Docker

Requiere PHP 8.3 o superior (con `pdo_pgsql` y `zip`, para los Excel) y
PostgreSQL 13 o superior. Laragon ya trae todo.

```powershell
composer install
# Configura el único .env de esta instalación (ver «Con Docker»).
php artisan key:generate
```

Crea la base `traigo` y completa `DB_*` en `.env`. Después:

```powershell
php artisan migrate --seed
```

Si una instalación de desarrollo se interrumpe al crear los tipos de
PostgreSQL, vuelve a ejecutar `php artisan migrate --seed`. La migración
reutiliza los tipos que coinciden con el esquema. Usa
`php artisan migrate:fresh --seed` solo para reiniciar una base descartable,
porque borra sus tablas y datos.

Para abrir la tienda en la raíz del servidor, instala y compila sus recursos:

```powershell
npm ci
npm run build
```

La tienda requiere que Dirección cargue el QR de pago en el panel y que haya
stock disponible para recibir pedidos.

Los archivos subidos se guardan en el servidor. Ejecuta
`php artisan storage:link` si usas Laravel fuera de Docker; Nginx ya publica
las imágenes desde `storage/app/public`. El QR local debe existir en
`storage/app/public/qr` de la instalación que atiende la solicitud. Si varias
instancias comparten la base, deben compartir también el almacenamiento.
Git no incluye los archivos subidos.

### Tienda y administración web

La web admite clientes y Dirección. En `/registro`, el cliente confirma su
correo con un código de seis dígitos antes de que se cree la cuenta. Luego
ingresa por `/ingresar` con su correo y contraseña. En el mismo formulario,
Dirección usa su usuario `DIR-08` (configurable mediante
`TRAIGO_WEB_ADMIN_CODE`) y su PIN actual. El acceso directo
`/equipo/ingresar` redirige al formulario común.
El enlace anterior `/bolsa` redirige al carrito. Para abrir el carrito hay que
ingresar. Si el cliente agregó productos antes, los conserva al autenticarse.

#### Correo y WhatsApp

Los formularios piden una dirección con el formato `nombre@dominio.extensión`.
Se aceptan proveedores como `gmail.com`, `outlook.com`, `hotmail.com`,
`yahoo.com` e `icloud.com`, además de dominios propios como `empresa.com.bo`
o institucionales. La lista es ilustrativa. El código de registro confirma
que el cliente tiene acceso al buzón.

El país del número de WhatsApp viene marcado como Bolivia. El formulario
muestra su prefijo y las longitudes nacionales de celular. Se escribe el
número después del prefijo. Para Bolivia son ocho dígitos después de `+591`.

Para entregar el código de registro al buzón del cliente, configura
`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`,
`MAIL_USERNAME`, `MAIL_PASSWORD` y un `MAIL_FROM_ADDRESS` autorizado por tu
proveedor. Usa los valores de conexión de ese proveedor y guarda las
credenciales en el entorno local o en el gestor de secretos del servidor.
Ejecuta `php artisan config:clear` y reinicia Laravel después de cambiar el
transporte. Desde la pantalla de verificación se puede pedir otro código.
El registro también utiliza `MAIL_MAILER` si ya apunta a un transporte de
envío y `MAIL_REGISTRATION_MAILER` está vacío. Si solo está configurado
`log`, la web informa que el envío aún no está disponible.

En `/equipo/estadisticas`, Dirección consulta cobros confirmados, pedidos,
unidades entregadas y productos más vendidos, con filtros de fechas y canal.
El inventario compartido y los pendientes muestran su situación actual.
Los accesos a inventario y ofertas mantienen los permisos existentes:
Dirección consulta stock y autoriza o retira ofertas; los movimientos de
almacén y las propuestas siguen realizándose desde la app con sus roles.

Al elegir delivery, el cliente escribe su dirección y selecciona un punto
en el mapa, mediante búsqueda, clic o ubicación del dispositivo. Puede mover
el marcador y añadir una referencia. El pedido guarda las coordenadas en
`order_delivery_locations`, dentro de la misma transacción. También incorpora
un enlace al mapa en `shipping_address`, que la app ya recibe. No cambia el
contrato de su API. En la web, las coordenadas solo se muestran al dueño del
pedido y a Dirección; la app conserva sus permisos de consulta de pedidos.
Los pedidos anteriores sin ubicación siguen siendo consultables.

Después de actualizar, ejecuta `php artisan migrate` y `npm run build`.
El mapa usa Leaflet y teselas de OpenStreetMap. La búsqueda ofrece sugerencias
de Photon al dejar de escribir, con caché y límites sobre las consultas.
La ubicación del dispositivo se solicita al pulsar el botón y requiere que
el sitio tenga permiso y esté en HTTPS o en localhost. Para probar desde otro
dispositivo mediante la IP local, abre la tienda con HTTPS para usar esa
opción. Si la precisión es baja o falla un proveedor, el punto se puede
marcar manualmente o ingresar mediante coordenadas.
`config/delivery-map.php` permite sustituir los proveedores con
`DELIVERY_MAP_TILES_URL`, `DELIVERY_MAP_ATTRIBUTION`,
`DELIVERY_MAP_ATTRIBUTION_URL` y `DELIVERY_MAP_SEARCH_URL`.
Antes de escalar tráfico, configura proveedores con capacidad adecuada o
una instancia propia de Photon; el servicio público no garantiza disponibilidad.

Para entrar con el PIN `1234`, como en la demo de la app (solo con
`APP_ENV=local`). También pone un correo de prueba a Jime y Dirección:

```powershell
php artisan db:seed --class=LocalPinSeeder
```

La carga inicial (`--seed`) deja el catálogo y el inventario del 04/12/2026:
lo que llegó, menos lo dañado. No registra ventas: cada una se anota desde la
app, para que quede a nombre de quien vendió. Los datos están en
`database/seeders/data/catalog.php`.

Levanta la API. `0.0.0.0` permite entrar desde un celular de la misma red:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

La app se conecta así (en el emulador, `10.0.2.2` es tu PC; en un celular real
usa la IP de tu PC):

```powershell
flutter run --dart-define=API_MODE=live --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Con `MAIL_MAILER=log`, los códigos del segundo paso de la app se leen en
`storage/logs/laravel.log`. El registro web tiene su propia configuración de
envío, descrita en «Correo y WhatsApp».

La caja diaria se habilita al registrar el primer movimiento de cobro. Desde
ese día, Isaí puede cerrar hoy o una fecha pendiente, incluso en cero. Los
cobros de días anteriores que sigan sin conciliar se asignan al primer cierre
posterior que se envíe.

La app usa el QR que Miguel configura en el panel web. Miguel verifica los
comprobantes QR de las ventas internas. Jimena revisa los comprobantes de la
tienda y valida los cierres de caja.

## Antes de producción

Con Docker, completa el único `.env` para producción y Zoho, activa HTTPS
cuando tengas dominio y certificado, y configura los PIN (ver «Con Docker»).
Sin Docker, hay que cubrir todo esto:

- `APP_ENV=production`, `APP_DEBUG=false` y **HTTPS**.
- Correo real en `MAIL_*`. Con `MAIL_MAILER=log` la API **no envía** códigos en
  producción.
- El PIN de cada persona y el correo de Jime y Dirección:

```powershell
php artisan traigo:correo JIM-01 correo@ejemplo.com
```

```powershell
php artisan traigo:pin JIM-01
```

  El PIN se escribe sin que se vea. Cambiarlo cierra las sesiones de la persona.
  Las cuentas del equipo también las repone Jime desde «Más» → Accesos; las de
  Jime y Dirección, solo con este comando.
- Tareas programadas (borran códigos y tokens vencidos): ejecuta
  `php artisan schedule:run` cada minuto.
- **Archivos**: comprobantes, evidencias y entregas se guardan en
  `storage/app/private`. Esa carpeta tiene que entrar en el **respaldo**, junto
  con la base.
  Las imágenes subidas (productos, QR, comprobantes, evidencias y entregas)
  se convierten a WebP sin pérdidas antes de almacenarse, también con Cloudinary.
  PHP necesita GD con soporte WebP; el Dockerfile ya lo incluye. Los PDF
  siguen siendo documentos PDF. Los archivos anteriores conservan su formato.
  Los enlaces privados firmados usan `/archivos-privados/`, que debe pasar a
  Laravel; `/storage/` queda reservado para imágenes públicas en Nginx.
- **Respaldos**: el backend no los hace. Que el hosting (o un script) respalde
  cada día la base y esa carpeta y, al terminar, ejecute:

```powershell
php artisan traigo:respaldo
```

  Cada vez que se pruebe restaurar uno (el Excel lo exige):

```powershell
php artisan traigo:respaldo restauracion
```

  Con `--fecha="2026-12-06 03:00"` se anota otra hora. La app lo muestra en
  «Más»; mientras no se anote, dice que no hay datos.
- PHP debe aceptar archivos de 5 MB: `upload_max_filesize` de 6M o más y
  `post_max_size` de 8M o más (por defecto PHP solo acepta 2M).
- Si el servidor está detrás de un proxy que pone el HTTPS, indica en
  `TRUSTED_PROXIES` su IP (o `REMOTE_ADDR` si es el único que llega a Laravel);
  si no, los enlaces de los comprobantes saldrían con `http`.

## Cómo está armado

Jimena y Miguel pueden usar **Más → Programar KPI** en la app para definir los
indicadores de una persona, sus metas, unidades (cantidad o porcentaje), pesos
y cumplimiento mínimo. Los pesos deben sumar 100 %. Pueden elegir una semana
de campaña o un rango propio; tanto la creación como la edición exigen que el
inicio sea posterior al día actual en Bolivia. Desde el día de inicio se bloquea
la definición, aunque se intente cambiar la fecha por la API.

Al coincidir exactamente con una semana de campaña, los KPI y el mínimo se
usan en su bono. Los rangos personalizados tienen evaluación independiente,
con las mismas evidencias y revisión; no duplican el cálculo de bonos. Cada
integrante los consulta desde **Mi cuenta → Mis KPI programados** o **Mi semana**.
La migración `2026_12_04_120000_schedule_kpi_plans` incorpora las programaciones
existentes sin modificar sus metas ni resultados. Para habilitarlo en un
servidor existente, despliega el backend, ejecuta `php artisan migrate --force`
y distribuye la app actualizada. La reversión se rechaza si perdería KPI
personalizados o sus definiciones históricas.

El catálogo móvil y las categorías web muestran primero lo disponible para
vender (`stock - reserved > 0`), manteniendo el orden por nombre o precio dentro
de cada grupo y aplicándolo antes de paginar.

- `routes/web.php`: tienda pública y panel web del equipo.
- `routes/api.php`: rutas de la app móvil, bajo `/api/v1`.
- `app/Services/Auth`: PIN con bloqueo y el segundo paso por correo.
- `app/Services/Sales`: precios (misma regla que la app), stock apartado,
  registrar y cancelar ventas y los comprobantes.
- `app/Services/Team`: Inicio, «Equipo», evidencia y entregas. El puntaje y
  el «cumple» salen de las vistas de la base (las fórmulas del Excel).
  `WeekLock` congela la semana mientras su cierre está con Dirección.
- `app/Services/Control`: el panel de Jime. La semana que se muestra, la
  conciliación, las validaciones, las devoluciones, el cierre semanal con la
  foto del bono, las liquidaciones de comisiones, los cambios de precio, el
  historial en palabras y el estado de los respaldos.
- `app/Services/Management`: lo que Dirección autoriza o devuelve (bono,
  comisiones, precios y promociones).
- `app/Services/Reports`: los tres Excel, con `openspout`. Los textos van como
  texto para que nada de lo que escribe la gente se vuelva una fórmula.
- `app/Services/Cash`: la caja del día y su envío. Cada cobro queda en un solo
  cierre; el que llega después de enviarlo pasa al siguiente.
- `app/Services/Warehouse`: despachos (al entregar sale del stock, con su
  movimiento en el kardex; de un combo salen sus componentes), entradas, ajustes
  y conteos.
- `app/Exceptions`: errores en el formato del contrato
  (`{ "message", "code"?, "data"? }`) y en español. Los mensajes de validación
  están en `lang/es`.
- `app/Http/Middleware`: cuenta activa, permisos por rol, quién actúa (para el
  historial de la base) e `Idempotency-Key` para que un envío repetido se haga
  una sola vez.
- `config/traigo.php`: límites de seguridad (intentos, bloqueo, códigos).

La base de datos (`database/`) sale de los Excel de la campaña: ella también
impide romper las reglas de negocio y escribe el historial.

## Migración del esquema relacional

Las entidades de negocio usan IDs incrementales `bigint`. Las relaciones
conservan la unicidad de sus claves de negocio. La API serializa los IDs como
texto decimal para mantener la compatibilidad con la app. Los tokens de
seguimiento y del segundo paso, y las claves de idempotencia conservan su
formato opaco. `legacy_internal_identifiers` mantiene las equivalencias de los
UUID históricos y permite resolver referencias que ya se habían emitido.

Los archivos nuevos incluyen la referencia del negocio y una fecha UTC en el
nombre. Por ejemplo, `producto-8107-foto-20261204-142530-a1b2c3d4e5f6.jpg`.
Los archivos anteriores conservan sus rutas.

- **1FN.** Las líneas, los cobros, los atributos y las evidencias se guardan
  como filas. El JSON de auditoría conserva los documentos de antes y después.
- **2FN.** El resultado semanal usa la combinación de semana e indicador.
  El responsable se obtiene del indicador. La meta y peso guardados son los
  efectivos de esa semana.
- **3FN.** Cada comisión tiene una fuente. Se llega al vendedor por el pedido
  de la línea o por el pedido del ajuste sin línea. Los importes, tasas y
  estados históricos siguen en sus respectivos hechos.
- **4FN.** Imágenes, atributos, componentes, evidencias y cobros permanecen
  en relaciones con sus propias claves. Los totales se agregan por separado.
- **5FN.** Las asignaciones persona, sede e intervalo representan una
  autorización específica. Los componentes pertenecen a la línea que se
  vendió. Deducir esas combinaciones cruzando listas independientes introduciría
  datos que nunca se autorizaron ni se vendieron.

Para aplicar en un entorno con datos, probar primero un respaldo restaurado
de la base y de los archivos privados. Comparar ventas, cobros, saldos por
SKU, comisiones por período, KPI y cierres. La conversión de tipos toma
bloqueos exclusivos. Planificar una ventana, detener las escrituras y aplicar
el código y las migraciones en conjunto. Para revertir los cambios de claves
y de estructura, restaurar ese respaldo con la versión anterior del código.

En combos anteriores a la migración, completar `order_item_components`
solo con evidencia del pedido original. El backend pide esa verificación
antes de afectar el inventario de un combo sin composición histórica.
Cada semana nueva requiere su política y sus integrantes explícitos.
Antes de publicar una nueva política, crear otro código y sus escalones
para preservar las condiciones de semanas ya asignadas.

## Asistencia y ventas del equipo

En **Inicio → Asistencia** o **Más → Asistencia** se registra una entrada y
una salida propias por día, en hora de Bolivia. No hay turnos que asignar.
El servidor comprueba que la ubicación esté a 50 m o menos de la sede y que
la imprecisión del GPS no supere 30 m. Conserva el resultado y la hora,
sin guardar las coordenadas del teléfono.

Jimena y Miguel pueden abrir **Asistencia → Configurar sede**, elegir el
centro en el mapa o usar su ubicación actual y confirmar con **Guardar sede**.
La nueva ubicación crea una versión del perímetro. Los clientes de la tienda
no tienen acceso a estas funciones.

Todas las cuentas del equipo pueden registrar ventas y consultar sus pedidos
y comisiones. Las validaciones de pagos y las autorizaciones siguen separadas.
Si un cierre de caja contiene cobros de quien lo revisa, otra cuenta de Control
debe validarlos. Una liquidación que incluye comisiones propias requiere otra
cuenta de Dirección.

## Pruebas

Usan PostgreSQL y **borran las tablas** de la base de pruebas. Crea una aparte
una sola vez:

```powershell
createdb -U postgres traigo_test
```

```powershell
php artisan test
```

Solo corren sobre una base cuyo nombre termine en `_test`. Si tu PostgreSQL usa
otro puerto o contraseña, define `DB_PORT` o `DB_PASSWORD` antes.

```powershell
vendor\bin\pint
```
