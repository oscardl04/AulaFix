# AulaFix

AulaFix é unha aplicación web en galego para xestionar aulas, equipamentos e incidencias informáticas nun centro educativo. O persoal solicitante rexistra incidencias, o persoal técnico atende as que ten asignadas e a administración mantén o inventario, as contas e as asignacións.

## Executar con Docker

O único requisito no equipo é **Docker con Compose v2** (`docker compose version`). O [Dockerfile](./Dockerfile) constrúe Laravel coas dependencias de `composer.lock` sobre PHP 8.5 e Apache 2.4. [Compose](./compose.yaml) arranca MySQL 8.4 LTS nun servizo separado; non é preciso instalar PHP, Composer, Apache, MySQL nin Node no equipo. Apache só serve o directorio [public](./public) e MySQL non publica ningún porto.

1. Desde a raíz do proxecto, crea `.env.docker` a partir de [`.env.docker.example`](./.env.docker.example), **só se aínda non existe**. En Bash:

   ```bash
   (umask 077; test -e .env.docker || cp .env.docker.example .env.docker)
   ```

   En PowerShell podes usar `Copy-Item .env.docker.example .env.docker` se o ficheiro non existe. Para xerar os tres valores nunha instalación nova, executa:

   ```sh
   docker run --rm php:8.5-apache-bookworm php -r "echo 'base64:', base64_encode(random_bytes(32)), PHP_EOL, bin2hex(random_bytes(24)), PHP_EOL, bin2hex(random_bytes(24)), PHP_EOL;"
   ```

   Copia as tres liñas sen comiñas nos campos `APP_KEY`, `MYSQL_PASSWORD` e `MYSQL_ROOT_PASSWORD`, respectivamente. Nunha migración dunha instalación existente, conserva a súa `APP_KEY`. Non compartas nin subas `.env.docker` ao repositorio: contén segredos. Non fai falta modificar o `.env` previo.

2. Se traes datos existentes, segue primeiro a sección de [migración](#migrar-unha-instalación-existente). Nunha instalación nova:

   ```sh
   docker compose --env-file .env.docker up -d --build --wait
   docker compose --env-file .env.docker exec --user www-data app php artisan aulafix:crear-admin
   ```

   O arranque espera a que MySQL acepte conexións, aplica as migracións pendentes sen cargar datos de demostración e inicia Apache. O comando de administración pide os datos de forma interactiva e non amosa o contrasinal. As contas do formulario público sempre teñen o rol de solicitante.

3. Abre <http://127.0.0.1:8000>. Se ese porto está en uso, cambia `APP_PORT` en `.env.docker` e volve executar `up`; o URL predeterminado usa ese mesmo porto. Se xa fixaches `APP_URL` explicitamente, actualízao tamén. O porto web só se publica na interface local do equipo.

### Estado, actualizacións e persistencia

```sh
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs --tail=100 app db
docker compose --env-file .env.docker down
```

O comando `down` detén a instalación sen borrar a base de datos, os ficheiros da aplicación nin as sesións: gárdanse en volumes de Docker. **Non uses `down -v`** se queres conservar eses datos. Para iniciar de novo ou actualizar o código, repite `up -d --build --wait`; o código cópiase na imaxe, así que os cambios non se cargan ata reconstruíla. Fai unha copia da base antes dunha actualización que inclúa migracións.

Para actualizar tamén as imaxes base dentro das versións configuradas:

```sh
docker compose --env-file .env.docker pull db
docker compose --env-file .env.docker build --pull app
docker compose --env-file .env.docker up -d --wait
```

MySQL usa os contrasinais de `.env.docker` para crear as contas cando o volume está baleiro. Se necesitas rotalos máis adiante, cambia tamén as contas dentro de MySQL: editar só ese ficheiro non modifica unha base xa inicializada.

## Migrar unha instalación existente

Estes comandos usan Bash (en Windows, por exemplo, WSL). Conserva unha copia de `.env.docker` e do volcado nun lugar seguro. A importación debe facerse nunha instalación Docker nova, co esquema de destino baleiro; non sobre unha base Docker que xa conteña datos.

1. Pon a instalación antiga en mantemento ou detén as escrituras durante o traslado definitivo. Exporta só o esquema da aplicación, sen `--databases`, para poder restauralo en `aulafix`. Usa o cliente MySQL do equipo de orixe e adapta o servidor, o usuario e o nome da base:

   ```bash
   mkdir -p backups
   (umask 077; set -o noclobber; mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF -h 127.0.0.1 -u USUARIO_ANTIGO -p BASE_ANTIGA > backups/aulafix-orixe.sql)
   ```

2. Mantén en `.env.docker` a mesma `APP_KEY` da instalación antiga. Inicia só MySQL e, unha vez dispoñible, importa o volcado sen pasar polo arranque automático da aplicación:

   ```bash
   docker compose --env-file .env.docker up -d --wait db
   docker compose --env-file .env.docker exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql --host=127.0.0.1 --user="$MYSQL_USER" "$MYSQL_DATABASE"' < backups/aulafix-orixe.sql
   ```

3. Só cando a importación remate sen erros, arranca a aplicación:

   ```sh
   docker compose --env-file .env.docker up -d --build --wait
   ```

   Entra cunha conta existente e comproba as aulas, os equipamentos e o historial de incidencias antes de retirar a instalación antiga. Non é preciso volver crear as contas. Se a instancia antiga gardaba ficheiros en `storage/app`, o volcado SQL non os inclúe. Cópiaos ao volume indicando a ruta do despregamento antigo:

   ```bash
   docker compose --env-file .env.docker cp /ruta/instalacion-antiga/storage/app/. app:/var/www/html/storage/app/
   docker compose --env-file .env.docker exec --user root app chown -R www-data:www-data storage/app
   ```

Para facer un volcado posterior da base en Docker:

```bash
mkdir -p backups
volcado="backups/aulafix-$(date +%Y%m%d-%H%M%S).sql"
(umask 077; set -o noclobber; docker compose --env-file .env.docker exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump --host=127.0.0.1 --single-transaction --no-tablespaces --set-gtid-purged=OFF --user="$MYSQL_USER" "$MYSQL_DATABASE"' > "$volcado.partial") && mv -n -- "$volcado.partial" "$volcado"
```

## Datos de demostración

Nunha instalación Docker de proba (non nunha base real), pódense cargar contas ficticias, aulas, equipamentos e incidencias co historial. Desde Bash, introduce un contrasinal exclusivo para a demo, de 12 a 72 bytes:

```bash
read -rsp 'Contrasinal da demo: ' AULAFIX_DEMO_PASSWORD; printf '\n'
export AULAFIX_DEMO_PASSWORD
docker compose --env-file .env.docker run --rm --no-deps --user www-data -e APP_ENV=local -e AULAFIX_DEMO_PASSWORD app php artisan db:seed --class=DemoSeeder
unset AULAFIX_DEMO_PASSWORD
```

Podes entrar con `admin@demo.aulafix.test`, `tecnico1@demo.aulafix.test` ou `solicitante1@demo.aulafix.test`. Repetir a carga non duplica os datos nin cambia o contrasinal.

## Probas

```sh
docker build --target test -t aulafix-test .
docker run --rm --network none aulafix-test
```

As probas executan Laravel con SQLite en memoria nunha imaxe separada, sen conexión a MySQL e sen usar `.env.docker`. A imaxe web non inclúe PHPUnit nin as dependencias de desenvolvemento.

O [fluxo de GitHub Actions](./.github/workflows/docker.yml) executa estas probas e comproba o arranque da imaxe web con MySQL en cada cambio subido. Non publica imaxes nin desprega a aplicación.

## Estrutura do proxecto

[Rutas web](./routes/web.php) → [controladores](./app/Http/Controllers) → [modelos Eloquent](./app/Models) e [vistas Blade](./resources/views). O middleware comproba a sesión e o rol; as consultas de incidencias aplican ademais a visibilidade de cada usuario. As migracións crean sete táboas de aplicación. As asignacións péchanse sen borrar o rexistro e os cambios dunha incidencia e o seu historial gárdanse na mesma transacción.
