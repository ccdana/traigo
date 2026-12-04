# Preparar el servidor de Traigo

Esta preparación se hace una vez y sirve para las dos guías:

- [Deploy sin dominio, por IP](deploy-sin-dominio.md).
- [Deploy con dominio y HTTPS](deploy-con-dominio.md).

Los comandos del servidor son para **Ubuntu Server 24.04 LTS, Bash y un usuario con sudo**. Los bloques indicados como PowerShell se ejecutan en tu PC Windows. La ruta elegida para el proyecto es `/opt/traigo`. Si la cambias, ajusta también las rutas de los comandos y de los hooks de certificados.

## 1. Tener a mano los accesos

Necesitas la IP pública del servidor, acceso SSH, acceso al repositorio del backend y una cuenta Zoho con envío SMTP habilitado. Para HTTPS, también necesitarás acceso al DNS de un dominio.

En los ejemplos, `203.0.113.10` es una IP ilustrativa y `ubuntu` es el usuario SSH. Reemplázalos por tus datos. Desde PowerShell:

```powershell
ssh ubuntu@203.0.113.10
```

Comprueba el sistema y el espacio disponible:

```bash
cat /etc/os-release
df -h
```

## 2. Instalar Docker Engine y Compose

Instala primero las utilidades del servidor:

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl git openssl nano ufw dnsutils
```

Si ya tienes Docker Engine y el comando `docker compose` funcionando, pasa al punto 3. La instalación siguiente presupone un servidor nuevo; si tiene Docker de otra distribución, revisa primero los conflictos indicados en la [instalación oficial para Ubuntu](https://docs.docker.com/engine/install/ubuntu/).

```bash
sudo install -d -m 0755 /etc/apt/keyrings
sudo curl --fail --silent --show-error --location \
  --output /etc/apt/keyrings/docker.asc \
  https://download.docker.com/linux/ubuntu/gpg
sudo chmod 0644 /etc/apt/keyrings/docker.asc
```

Registra el repositorio oficial para la versión del servidor:

```bash
ubuntu_version=$(. /etc/os-release; printf '%s' "${UBUNTU_CODENAME:-$VERSION_CODENAME}")
server_arch=$(dpkg --print-architecture)
sudo tee /etc/apt/sources.list.d/docker.sources >/dev/null <<EOF
Types: deb
URIs: https://download.docker.com/linux/ubuntu
Suites: $ubuntu_version
Components: stable
Architectures: $server_arch
Signed-By: /etc/apt/keyrings/docker.asc
EOF
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
sudo docker run --rm hello-world
sudo docker compose version
```

No necesitas instalar PHP, Composer, Node, PostgreSQL ni Nginx en el host: los ejecutan los contenedores. La construcción descarga dependencias y fuentes; necesita conexión a internet.

## 3. Definir los puertos y el firewall

En el firewall del proveedor del VPS permite:

| Uso | Entrada TCP | Origen |
| --- | --- | --- |
| SSH | Tu puerto SSH, normalmente 22 | Tu IP de administración |
| Sitio por IP o validación del certificado | 80 | Visitantes; con Certbot debe ser accesible públicamente |
| Sitio con HTTPS | 443 | Visitantes, cuando actives HTTPS |

No publiques 5432 ni 9000. El Compose de producción conecta PostgreSQL y PHP-FPM por la red interna de Docker.

Si usarás UFW, **primero permite el puerto SSH real**. El ejemplo supone el puerto 22; si lo cambiaste, sustituye esa regla antes de activar UFW:

```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
# Ejecuta esta regla solo para la opción con HTTPS:
sudo ufw allow 443/tcp
sudo ufw enable
sudo ufw status
```

Los puertos publicados por Docker pueden evitar las reglas de UFW. Usa también el firewall del proveedor para restringir el acceso; no confíes únicamente en UFW para esos puertos. [Referencia de Docker](https://docs.docker.com/engine/network/packet-filtering-firewalls/#docker-and-ufw).

Comprueba que otro servicio no esté ocupando 80 o 443:

```bash
sudo ss -ltnp '( sport = :80 or sport = :443 )'
```

En un servidor nuevo no debería aparecer otro servidor web. Si ya existe uno, identifica qué atiende antes de liberar esos puertos.

## 4. Subir el código del backend

El repositorio debe contener los cambios de Docker: `compose.prod.yaml`, `compose.https.yaml`, `Dockerfile` y `docker/nginx/templates/`. Los cambios que solo existen en tu PC no aparecen al clonar; deben estar en la revisión que desplegarás.

```bash
sudo install -d -o "$(id -un)" -g "$(id -gn)" /opt/traigo
git clone https://github.com/ccdana/traigo.git /opt/traigo
cd /opt/traigo
git rev-parse --short HEAD
ls compose.prod.yaml compose.https.yaml Dockerfile docker/nginx/templates/
mkdir -p respaldos
chmod 700 respaldos
```

Si el repositorio es privado, autentícate con tu acceso de Git o una clave de despliegue. Si `/opt/traigo` ya contiene el proyecto, entra en esa carpeta y revisa `git status`; no vuelvas a clonarlo encima.

## 5. Preparar un único .env

Cada instalación tiene **un solo `/opt/traigo/.env`**. Docker Compose y Laravel leen ese mismo archivo. No crees `.env.production` ni otro archivo para Zoho.

Si transfieres la instalación existente, puedes copiar su `.env` desde PowerShell y después editar los valores del servidor:

```powershell
scp 'C:\laragon\www\traigo\.env' ubuntu@203.0.113.10:/opt/traigo/.env
```

En el servidor:

```bash
cd /opt/traigo
touch .env
chmod 600 .env
nano .env
```

La guía elegida incluye el contenido de referencia. Sustituye los valores de ejemplo; no sobrescribas automáticamente un `.env` de una instalación que ya funciona.

- Conserva `APP_KEY` si vas a restaurar datos de esa instalación.
- Para una instalación nueva puedes generar una clave; cada guía explica cómo.
- Usa una contraseña de PostgreSQL propia del servidor. Puedes generar una con `openssl rand -hex 24` y pegarla en `DB_PASSWORD`.
- Cambiar `DB_PASSWORD` en el archivo no cambia la contraseña dentro de un volumen PostgreSQL ya inicializado.
- El `.env` queda fuera de Git y de las imágenes. Guarda una copia segura fuera del servidor junto con los respaldos; no se incluye en los respaldos diarios de la aplicación.

## 6. Preparar Zoho Mail

En el `.env` de cada guía se usa un solo SMTP para códigos del equipo, registro y recuperación de contraseña. Completa el usuario completo, la contraseña de la cuenta o de aplicación y un remitente autorizado. El servidor depende del plan y de la región: confirma los datos dentro de Zoho. Con 2FA puede requerirse una contraseña de aplicación. [Configuración oficial de Zoho](https://www.zoho.com/mail/help/zoho-smtp.html).

Como referencia: `smtppro.zoho.com` para una organización de pago; `smtp.zoho.com` para cuentas personales/gratuitas. `MAIL_SCHEME=smtp` con puerto 587 usa STARTTLS; `smtps` con 465 usa TLS implícito. No uses `tls` como valor de `MAIL_SCHEME`.

El servidor necesita salida al SMTP elegido. Si el proveedor bloquea 587 o 465, solicita su habilitación. No abras un puerto SMTP entrante para Traigo.

Puedes usar una cuenta Zoho ya existente aunque la web todavía funcione por IP. Si usarás un remitente con tu nuevo dominio, verifica ese dominio y configura los registros de correo que te indique Zoho. Los registros A de la web y los de correo son configuraciones independientes.

Continúa con la [guía sin dominio](deploy-sin-dominio.md) o con la [guía con dominio](deploy-con-dominio.md).
