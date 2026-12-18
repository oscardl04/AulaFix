# AulaFix

**Xestión de incidencias informáticas e inventario para centros educativos.**

AulaFix é o meu proxecto final do ciclo de Desenvolvemento de Aplicacións Web (DAW). É unha aplicación web en galego pensada para que un centro educativo poida levar nun mesmo sitio o inventario informático e as incidencias dos seus equipamentos.

O persoal do centro pode rexistrar unha avaría, consultar o seu estado e seguir as intervencións ata que se resolva, sen ter que repartir os avisos entre correos e conversas.

[![Probas](https://github.com/oscardl04/AulaFix/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/oscardl04/AulaFix/actions/workflows/tests.yml)

[Como funciona](#como-funciona) · [Capturas](#capturas) · [Instalación](#instalación-local) · [Probas](#probas)

![Panel de administración de AulaFix con resumo e incidencias recentes](docs/capturas/09-panel-administracion.png)

## Como funciona

1. **Rexistrar.** O persoal solicitante escolle un equipamento dispoñible, describe o problema e indica a prioridade.
2. **Asignar.** A administración consulta as incidencias e asigna un ou varios técnicos a cada unha.
3. **Atender.** O persoal técnico consulta as incidencias que ten asignadas e pode actualizar o seu estado: pendente, en proceso ou resolta.
4. **Consultar o historial.** As asignacións, os cambios de estado e as observacións quedan rexistrados na incidencia.

| Perfil | Que pode facer |
| --- | --- |
| **Solicitante** | Crear incidencias, consultar as propias e engadir observacións. |
| **Técnico** | Consultar as incidencias asignadas, cambiar o seu estado e documentar as intervencións. |
| **Administración** | Ver todas as incidencias, xestionar asignacións, aulas, equipamentos e contas, e consultar as estatísticas. |

O catálogo identifica en que aula está cada equipamento e cal é o seu estado técnico. As listaxes permiten buscar ou filtrar os rexistros; o panel de cada perfil resume a actividade á que ten acceso.

## Capturas

As imaxes corresponden á aplicación en funcionamento con **datos ficticios de demostración**.

<details>
<summary>Acceso e rexistro</summary>

![Formulario de inicio de sesión](docs/capturas/01-acceso.png)

![Formulario de rexistro dunha conta solicitante](docs/capturas/02-rexistro.png)

</details>

<details>
<summary>Solicitante: panel, nova incidencia e listaxe</summary>

![Panel persoal da solicitante co resumo das súas incidencias](docs/capturas/03-panel-solicitante.png)

![Formulario para asociar unha nova incidencia a un equipamento](docs/capturas/04-nova-incidencia.png)

![Listaxe de incidencias con filtros por título, estado, prioridade, equipamento e datas](docs/capturas/05-listaxe-incidencias.png)

</details>

<details>
<summary>Técnico: traballo asignado, seguimento e historial</summary>

![Panel técnico co resumo das incidencias asignadas](docs/capturas/06-panel-tecnico.png)

![Detalle dunha incidencia co selector de estado](docs/capturas/07-seguimento-incidencia.png)

![Historial cronolóxico dunha incidencia e formulario de nova observación](docs/capturas/08-historial-incidencia.png)

</details>

<details>
<summary>Administración: estatísticas, asignacións, inventario e contas</summary>

![Estatísticas de incidencias e equipamentos](docs/capturas/10-estatisticas.png)

![Formulario de asignación de técnicos a unha incidencia](docs/capturas/11-asignacion-tecnica.png)

![Catálogo de aulas e estado de actividade](docs/capturas/12-aulas.png)

![Formulario de edición dunha aula](docs/capturas/13-editar-aula.png)

![Inventario de equipamentos con filtros e accións de xestión](docs/capturas/14-equipamentos.png)

![Formulario de edición dun equipamento](docs/capturas/15-editar-equipamento.png)

![Listaxe administrativa de contas e roles](docs/capturas/16-usuarios.png)

![Formulario de edición dunha conta técnica](docs/capturas/17-editar-usuario.png)

</details>

<details>
<summary>Vista móbil</summary>

<img src="docs/capturas/18-panel-mobil.png" alt="Panel de solicitante nunha pantalla móbil" width="360">

</details>

## Tecnoloxías e requisitos

| Compoñente | Tecnoloxía |
| --- | --- |
| Aplicación | PHP 8.3 ou superior, Laravel 13 e Composer 2 |
| Base de datos | MySQL 8 |
| Interface | Blade, CSS e JavaScript nativo, sen npm nin compilación de recursos |
| Despregamento | Apache 2.4; consulta a [guía de Apache](docs/despregamento-apache.md) |
| Probas | PHPUnit con SQLite en memoria |

Para a aplicación, PHP precisa PDO MySQL, Mbstring, XML/DOM, cURL, Fileinfo e OpenSSL, entre outras extensións. As probas tamén precisan PDO SQLite. Tras instalar as dependencias, comproba o entorno con `composer check-platform-reqs`.

## Instalación local

Descarga o repositorio e entra no directorio do proxecto:

```bash
git clone https://github.com/oscardl04/AulaFix.git
cd AulaFix
```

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

GitHub Actions tamén executa as probas ao subir cambios a `main` ou abrir unha pull request para esa rama.

A suite usa SQLite en memoria nas probas de base de datos. Non cambies ese destino á base principal. Se precisas repetir o fluxo en MySQL, crea un esquema separado, por exemplo `aulafix_pruebas`, e usa unha conta con permisos só nese esquema. Executa as migracións e abre unha instancia de proba que apunte a ese esquema, sen cambiar as credenciais da aplicación en uso.

## Estrutura do proxecto

| Directorio | Responsabilidade |
| --- | --- |
| [routes](routes/) | Rutas web e acceso segundo o perfil. |
| [app/Http/Controllers](app/Http/Controllers/) | Operacións de autenticación, incidencias, inventario e contas. |
| [app/Models](app/Models/) | Modelos Eloquent e relacións entre os rexistros. |
| [database](database/) | Migracións e datos ficticios para a demostración. |
| [resources/views](resources/views/) e [public](public/) | Vistas Blade e recursos da interface. |
| [tests](tests/) | Probas de autenticación, permisos, catálogo e seguimento de incidencias. |

Cando cambia unha incidencia, AulaFix garda o cambio e o seu evento na mesma transacción. Ao retirar un técnico péchase a asignación, pero consérvase no historial.
