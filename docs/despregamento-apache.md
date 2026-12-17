# Despregamento local con Apache

[Volver ao README de AulaFix](../README.md)

Os comandos con `sudo` deste apartado son para executar manualmente. A configuración supón Apache co módulo PHP 8.3 de Linux Mint.

1. Prepara unha copia de despregamento fóra do directorio persoal. Desde a raíz do proxecto, copia só os ficheiros necesarios; quedan fóra a documentación, as capturas, Git, as probas e o `.env` local:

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

   Abre <http://aulafix.test>. Comproba o inicio de sesión e que `/.env`, `/composer.json` e `/docs/capturas/01-acceso.png` devolven un 403 ou un 404. Esta configuración é só para acceso local; para expoñer o sitio fóra do equipo, configura HTTPS e `SESSION_SECURE_COOKIE=true`.
