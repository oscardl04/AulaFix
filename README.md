# AulaFix

AulaFix é unha aplicación web en galego para xestionar aulas, equipamentos e incidencias informáticas nun centro educativo. O persoal solicitante rexistra incidencias, o persoal técnico atende as que ten asignadas e a administración mantén o inventario, as contas e as asignacións.

## Tecnoloxías e requisitos

Linux Mint 22.3, PHP 8.3 ou superior, Composer 2, Laravel 13, MySQL 8 e Apache 2.4 para o despregamento. A interface usa Blade, HTML, CSS e JavaScript nativo; non precisa npm nin compilación de recursos.

PHP precisa, entre outras, as extensións PDO, PDO MySQL, Mbstring, XML/DOM, cURL, Fileinfo e OpenSSL. Para executar as probas tamén precisa PDO SQLite. Comproba a instalación con `php -v`, `php -m` e, despois de instalar os paquetes PHP do proxecto, `composer check-platform-reqs`. En Apache comproba tamén as extensións do PHP que usa o servidor, non só as da consola.

## Instalación local

1. Crea a base de datos. Se aínda non existe unha conta MySQL para AulaFix, estes comandos pódense executar nunha sesión de administración de MySQL:

   ```sql
   CREATE DATABASE IF NOT EXISTS aulafix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'aulafix'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
   GRANT ALL PRIVILEGES ON aulafix.* TO 'aulafix'@'localhost';
   ```

   Se a conta xa existe, reutilízaa e non volvas executar `CREATE USER`. Garda o contrasinal xerado nun lugar seguro. Non uses unha conta administradora de MySQL na aplicación.

2. Desde a raíz do proxecto:

   ```bash
   composer install
   (umask 077; test -f .env || cp .env.example .env)
   ```

   Completa `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` no teu `.env`. Non engadas este ficheiro ao repositorio. Usa `php artisan key:generate` só se `APP_KEY` aínda está baleira.

3. Prepara as táboas e crea a primeira conta administradora. O comando de AulaFix pide os datos de forma interactiva e non amosa o contrasinal ao escribilo.

   ```bash
   php artisan migrate
   php artisan aulafix:crear-admin
   php artisan serve
   ```

   Abre <http://127.0.0.1:8000>. As contas do formulario público sempre teñen o rol de solicitante.

## Datos de demostración

Nunha instalación local co esquema MySQL `aulafix`, podes cargar contas ficticias, aulas, equipamentos e incidencias co historial. Introduce un contrasinal exclusivo para a demo, de 12 a 72 bytes. Non o gardes no repositorio nin reutilices o dunha conta real.

```bash
read -rsp 'Contrasinal da demo: ' contrasinal_demo; printf '\n'
AULAFIX_DEMO_PASSWORD="$contrasinal_demo" php artisan db:seed --class=DemoSeeder
unset contrasinal_demo
```

Podes entrar con `admin@demo.aulafix.test`, `tecnico1@demo.aulafix.test` ou `solicitante1@demo.aulafix.test`. Repetir a carga non duplica os datos nin cambia o contrasinal. O panel de administración e as estatísticas son páxinas independentes; cada rol só ve as incidencias ás que ten acceso.

## Probas

```bash
php artisan test
```

A suite usa SQLite en memoria nas probas de base de datos. Non cambies ese destino á base principal. Se precisas repetir o fluxo en MySQL, crea un esquema separado, por exemplo `aulafix_pruebas`, e usa unha conta con permisos só nese esquema. Executa as migracións e abre unha instancia de proba que apunte a ese esquema, sen cambiar as credenciais da aplicación en uso.

## Despregamento local con Apache

Os comandos con `sudo` deste apartado son para executar manualmente. A configuración supón Apache co módulo PHP 8.3 de Linux Mint.

1. Prepara unha copia de despregamento fóra do directorio persoal. Desde a raíz do proxecto, copia só os ficheiros necesarios; quedan fóra as referencias, Git, as probas e o `.env` local:

   ```bash
   sudo install -d -o "$USER" -g www-data -m 2750 /var/www/aulafix
   cp -R app artisan composer.json composer.lock config database lang public resources routes .env.example /var/www/aulafix/
   install -d /var/www/aulafix/bootstrap/cache
   cp bootstrap/app.php bootstrap/providers.php /var/www/aulafix/bootstrap/
   cd /var/www/aulafix
   mkdir -p storage/app/{private,public} storage/framework/{cache/data,sessions,views} storage/logs
   (umask 077; test -f .env || cp .env.example .env)
   composer install --no-dev --optimize-autoloader
   composer check-platform-reqs --no-dev
   ```

   Edita o `.env` de despregamento e completa as credenciais do MySQL correspondente. Mantén sesións e caché en ficheiros, e a cola síncrona.

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=http://aulafix.test
   APP_LOCALE=gl
   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```

   Xera a clave só se aínda non existe. Revisa o destino da base antes de executar `php artisan migrate --force` e crea a conta inicial só se a precisas.

2. Dá ao grupo de Apache acceso de lectura e limita a escritura aos directorios de Laravel que a precisan. Estes comandos usan `setfacl` (paquete do sistema `acl`):

   ```bash
   cd /var/www/aulafix
   sudo chgrp -R www-data .
   chmod -R u=rwX,g=rX,o= .
   chmod 640 .env
   sudo setfacl -Rm u:www-data:rwX storage bootstrap/cache
   sudo find storage bootstrap/cache -type d -exec setfacl -m "d:u:$USER:rwx,d:u:www-data:rwx" {} +
   ```

   Se modificas o `.env` despois de executar `php artisan config:cache`, volve executar ese comando para actualizar a caché de configuración.

3. Engade esta liña a `/etc/hosts` con `sudoedit /etc/hosts`:

   ```text
   127.0.0.1 aulafix.test
   ```

   Crea `/etc/apache2/sites-available/aulafix.conf` con `sudoedit`:

   ```apache
   <VirtualHost *:80>
       ServerName aulafix.test
       DocumentRoot /var/www/aulafix/public

       <Directory /var/www/aulafix/public>
           Options +FollowSymLinks -Indexes -MultiViews
           AllowOverride FileInfo Options=Indexes,MultiViews
           Require local
           DirectoryIndex index.php
       </Directory>

       ErrorLog ${APACHE_LOG_DIR}/aulafix-error.log
       CustomLog ${APACHE_LOG_DIR}/aulafix-access.log combined
   </VirtualHost>
   ```

   A raíz pública debe ser sempre `public`, nunca a raíz do proxecto.

4. Activa e comproba o sitio:

   ```bash
   sudo a2enmod rewrite php8.3
   sudo a2ensite aulafix.conf
   sudo apache2ctl configtest
   sudo systemctl reload apache2
   ```

   Abre <http://aulafix.test>. Comproba o inicio de sesión e que `/.env`, `/composer.json` e `/referencias/01-acceso.png` devolven un 403 ou un 404. Esta configuración é só para acceso local; para expoñer o sitio fóra do equipo, configura HTTPS e `SESSION_SECURE_COOKIE=true`.

## Estrutura do proxecto

[Rutas web](./routes/web.php) → [controladores](./app/Http/Controllers) → [modelos Eloquent](./app/Models) e [vistas Blade](./resources/views). O middleware comproba a sesión e o rol; as consultas de incidencias aplican ademais a visibilidade de cada usuario. As migracións crean sete táboas de aplicación. As asignacións péchanse sen borrar o rexistro e os cambios dunha incidencia e o seu historial gárdanse na mesma transacción.
