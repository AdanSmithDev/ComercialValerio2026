# Etapa 01 — Base profesional y aprendizaje del proyecto

Fecha de verificación: **2026-12-03**. Rama de trabajo: `codex/etapa-01-base-profesional`. Punto de partida documental: `7d5d882`. Los cambios de esta etapa están en el directorio de trabajo: no se han creado commits ni realizado pushes.

La implementación de esta etapa prepara un ciclo repetible para desarrollar, comprobar y explicar cambios. Actualiza dependencias con avisos de seguridad, configura las herramientas ya instaladas y reemplaza las pruebas de demostración de Playwright por comprobaciones del proyecto local. Todavía no implementa autenticación, clientes, inventario ni ventas.

## 1. Cómo estudiar esta etapa

1. Lee el objetivo de cada bloque y su motivo antes de ejecutar comandos.
2. Abre los archivos enlazados y sigue los recorridos de las secciones 5 y 7.
3. Ejecuta las verificaciones de la sección 10 desde la raíz del proyecto.
4. Haz primero el ejercicio básico y después el de configuración. Los ejercicios no cuentan como implementados hasta que se revisen.
5. Explica con tus palabras qué comprobaría cada herramienta si mañana añadimos una venta.

La documentación normalizada en `docs/` dirige el desarrollo. Los apuntes de `E:/DESARROLLO BAKEND` sirven para estudiar; algunos comandos y versiones allí son históricos. Por ejemplo, el apunte de PHP Metrics propone `phpmetrics-report`, mientras que aquí los reportes se generan bajo `build/phpmetrics` y se excluyen de Git. El archivo de apuntes de Laravel Boost está vacío en la revisión actual. No se modificaron esos apuntes durante esta etapa.

## 2. Roadmap y reparto de responsabilidades

Cada etapa tendrá su propio README dentro de `docs/06-aprendizaje/`, cuando se implemente. Esta tabla es el orden de trabajo, no una declaración de funcionalidades existentes.

| Etapa | Objetivo y requisitos | Implementación del asistente | Tu práctica | Dependencias y aprendizaje | Entregables |
|---|---|---|---|---|---|
| 01. Base profesional | Dependencias, entorno y calidad; avance parcial RNF-003/004/005 | Actualizaciones, configuración, pruebas y CI | Básico: Git y comandos. Intermedio: configuración local | Punto de partida; Composer, autoload, pruebas y variables | Este README, scripts, análisis, E2E y workflow |
| 02. Acceso y parámetros | RF-001…005, RF-045 y RNF-003 | Sesión, roles, bloqueo, bitácora, cuenta raíz y Policies | Básico/intermedio: validaciones y escenarios de acceso | Base técnica; HTTP, sesiones, permisos, transacciones | Login, parámetros mínimos, migraciones, pruebas y README |
| 03. Personas | RF-006…013, RF-026 y RF-044 aplicables | Empleados, clientes y eliminación condicionada | Intermedio: formularios, filtros y pruebas negativas | Acceso y permisos; Eloquent y consultas | Flujos de personas, pruebas y README |
| 04. Catálogo | RF-014…025 y RF-048 | Categorías, tres modalidades, variantes y cálculo de precios | Intermedio: factories, validación y consultas | Personas/permisos; relaciones y reglas de dominio | Catálogo, precios comprobados y README |
| 05. Inventario | RF-027…029 y RF-039 | Movimientos, ajustes, alertas y concurrencia en SQL Server | Intermedio/avanzado: reproducir escenarios de stock | Catálogo y entorno SQL Server verificado; locks y aislamiento | Inventario transaccional y pruebas en ambos motores |
| 06. Ventas y pagos | RF-030…033, RF-040, RF-042 y RF-048 | Venta atómica, pagos, cancelación, snapshots y comprobantes | Intermedio/avanzado: casos de error y cálculos | Inventario; decimales, idempotencia y trabajos posteriores al commit | Flujo de venta y documentos, pruebas y README |
| 07. Pedidos | RF-034…038, RF-041 y RF-042 | Domicilio, especiales, reservas, edición y entrega | Avanzado: transiciones, reversión y concurrencia | Ventas/inventario; máquinas de estado | Pedidos con sus diferencias de negocio y README |
| 08. Reportes e integración | RF-031, RF-043, RF-046/047 y RNF-001/002/004/006 | Reportes, integraciones aprobadas, OpenAPI, tres endpoints y operación | Avanzado: carga, consultas, recuperación y defensa técnica | Módulos previos; rendimiento, colas, despliegue y contratos | Evidencias de aceptación y guías operativas |

Las bibliotecas de PDF, Sanctum y cualquier proveedor externo se decidirán al necesitarse. La existencia de esta hoja de ruta no inventa endpoints ni amplía el alcance del negocio. La API necesita contrato OpenAPI aprobado antes de implementarse.

**Trabajo asignado al asistente en esta etapa:** dependencias, configuración de calidad, pruebas PHP/E2E, workflow y documentación. **Archivos reservados para tu ejercicio:** `.env.example` y `config/app.php`; no se modificaron. Tu `.env` local tampoco se publica. Puedo avanzar en tareas independientes mientras haces tus ejercicios, evitando esos archivos.

## 3. Requisitos y alcance demostrado

| Requisito | Evidencia de esta etapa | Lo que todavía no demuestra |
|---|---|---|
| RNF-002 | `/up` responde 200 | Disponibilidad del 99 %, backups o recuperación |
| RNF-003 | Hash verificable, rechazo de contraseña incorrecta, credenciales ocultas y auditorías de dependencias | Login, roles, bloqueo, CSRF de formularios propios o Argon2id predeterminado |
| RNF-004 | Inicio local en tres motores y perfil tablet | Venta usable, interfaz en español o accesibilidad completa |
| RNF-005 | Puertas automáticas de pruebas, tipos, análisis, formato, refactor y métricas | Mantenibilidad de módulos que aún no existen o logs operativos |

La [matriz de trazabilidad](../../01-requirements/traceability.md) conserva todos los RF/CU de negocio como pendientes. Los nombres de las pruebas incluyen identificadores RNF para relacionar evidencia y requisito sin declarar que todo el requisito esté cumplido.

## 4. Dependencias y plataforma: qué cambió y por qué

### PHP del equipo, requisito del proyecto y paquetes

El ejecutable observado es `C:\php\php.exe`, PHP **8.5.13**, con Xdebug **3.5.3**. Laravel estaba en **13.25.0** y ahora está en **13.45.0**. Actualizar PHP en Windows no actualiza Laravel ni los paquetes de `vendor/`; Composer administra estos últimos.

Se cambió el requisito raíz de PHP de `^8.3` a `^8.5` para cumplir la plataforma canónica de `AGENTS.md` y ADR-0001. El rango anterior era engañoso como promesa de compatibilidad: el lockfile incluía PHPUnit y componentes Symfony que ya requerían PHP 8.4.1 o superior. El objetivo probado es PHP 8.5; no se promete compatibilidad con 8.3 ni con versiones futuras sin verificarlas.

Puedes comprobar las tres capas por separado:

```powershell
Get-Command php
php -v
php --ini
composer show laravel/framework
composer check-platform-reqs
```

El primer comando identifica el ejecutable; el segundo su versión; el tercero su configuración. Composer comprueba los requisitos del conjunto instalado. Un servidor web, un contenedor o un cliente MCP pueden usar otro PHP: hay que revisar su configuración, no inferirla desde la terminal.

### Actualización de Composer

La auditoría fresca previa a esta intervención informó **40 avisos repartidos entre 9 paquetes**. Los avisos cambian con el tiempo; una auditoría anterior había mostrado menos. Después de la actualización, `composer audit --locked` informa **0 avisos conocidos** y ningún paquete abandonado.

Se simuló primero la resolución y se eligió una actualización dirigida con `--with-all-dependencies --minimal-changes`, manteniendo los rangos de los paquetes existentes. Cambiaron Laravel, Prompts, CommonMark, Flysystem y componentes Symfony; apareció `symfony/polyfill-deepclone` como dependencia transitiva requerida por la resolución. No se añadió una nueva biblioteca funcional a los requisitos raíz.

| Paquete representativo | Antes | Después |
|---|---|---|
| `laravel/framework` | 13.25.0 | 13.45.0 |
| `league/commonmark` | 2.10.0 | 2.10.11 |
| `league/flysystem` | 3.35.2 | 3.36.0 |
| `symfony/http-foundation` | 8.1.4 | 8.2.0 |
| `symfony/http-kernel` | 8.1.4 | 8.1.13 |
| `phpmetrics/phpmetrics` | 2.11.0 | 2.12.0 |

PHP Metrics se actualizó después, de forma individual: la versión anterior generaba avisos por propiedades dinámicas y argumentos `null` al ejecutarse con PHP 8.5. La 2.12.0 generó el reporte sin esos avisos. No se editó `vendor/` ni se ocultaron deprecaciones para obtener un resultado limpio.

Los comandos aplicados fueron:

```powershell
composer update laravel/framework league/commonmark league/flysystem symfony/http-foundation symfony/http-kernel symfony/mailer symfony/mime symfony/routing symfony/yaml --with-all-dependencies --minimal-changes --no-scripts --no-interaction
composer update phpmetrics/phpmetrics --minimal-changes --no-scripts --no-interaction
composer update --lock --no-install --no-scripts --no-interaction
composer install --no-interaction --no-progress
```

Los dos primeros resolvieron paquetes; el tercero sincronizó el requisito PHP del manifiesto con el lockfile; el último verificó la instalación bloqueada y regeneró autoload y descubrimiento de paquetes. No es una secuencia que debas repetir como rutina diaria. Para entender las opciones, consulta la [documentación de Composer](https://getcomposer.org/doc/03-cli.md).

### Dependencias JavaScript

`npm update --ignore-scripts` actualizó dentro de los rangos existentes. El lockfile final tiene, entre otros, Playwright **1.65.2**, Vite **8.4.1**, Tailwind **4.3.5**, `laravel-vite-plugin` **3.2.1** y `concurrently` **10.1.0**. La auditoría final del lockfile completo informa **0 vulnerabilidades conocidas**.

`@laravel/multiplex` continúa como dependencia opcional y no está instalado en este Windows; `npm ls` lo indica como `UNMET OPTIONAL DEPENDENCY`. No se añadió para hacer pasar las pruebas. El workflow instala usando `npm ci --ignore-scripts` y el lockfile, no vuelve a resolver versiones con `npm update`.

**Idea para entrevista:** el manifiesto expresa restricciones; el lockfile fija la resolución; la carpeta instalada contiene el código ejecutado. Una auditoría sin avisos es una observación de los registros en esa fecha, no una garantía de ausencia de vulnerabilidades.

## 5. Pruebas PHP: entrada, recorrido y salida

Los archivos principales son [composer.json](../../../composer.json), [phpunit.xml](../../../phpunit.xml), [tests/Pest.php](../../../tests/Pest.php) y [UserSecurityTest.php](../../../tests/Feature/UserSecurityTest.php).

```mermaid
flowchart TD
    A[composer quality] --> B[Limpiar configuración cacheada]
    B --> C[Pest y configuración phpunit.xml]
    C --> D[Autoload de Composer]
    D --> E[tests/Pest.php conecta Tests/TestCase]
    E --> F[Laravel arranca bootstrap/app.php]
    F --> G[UserSecurityTest y UserFactory]
    G --> H[User: cast hashed y atributos Hidden]
    H --> I[SQLite en memoria]
    I --> J[fresh: volver a leer lo persistido]
    J --> K[Aserciones y reversión de la transacción]
    K --> L[Resultado, cobertura y código de salida]
```

### Aislar la base de datos

`phpunit.xml` contiene:

```xml
<env name="DB_CONNECTION" value="sqlite" force="true"/>
<env name="DB_DATABASE" value=":memory:" force="true"/>
<env name="DB_URL" value="" force="true"/>
<server name="DB_CONNECTION" value="sqlite"/>
<server name="DB_DATABASE" value=":memory:"/>
<server name="DB_URL" value=""/>
```

**Por qué:** una prueba que prepara tablas y revierte transacciones debe trabajar en datos desechables. `force` sustituye el entorno del proceso y `$_ENV`, pero PHPUnit no actualiza con ello `$_SERVER`. Dotenv consulta primero este último: por eso también se declaran los tres valores como `server`. `DB_URL` vacío evita que una URL de conexión prevalezca sobre los otros valores. `composer quality` limpia antes la configuración cacheada: forzar variables no sobrescribe una configuración de Laravel que ya estuviera cacheada.

Esta configuración fuerza SQLite incluso si cambias `.env.testing` a SQL Server. El entorno de integración SQL Server necesitará una configuración separada, aún pendiente. No ejecutes migraciones destructivas para intentar cambiar el motor de esta suite.

### Conectar Pest con Laravel

El punto de unión en `tests/Pest.php` es:

```php
pest()->extend(TestCase::class)->in('Feature');
```

`Tests\TestCase` extiende la clase de pruebas de Laravel; aporta arranque de la aplicación, contenedor y helpers HTTP. `in('Feature')` limita esa integración al directorio Feature. Se retiraron el helper vacío y la expectativa de ejemplo sin uso del archivo de configuración; las dos pruebas originales del esqueleto siguen presentes.

### Preparar datos y comprobar el hash

La nueva suite usa `LazilyRefreshDatabase`. Prepara el esquema cuando se accede a la base y encapsula los casos en transacciones que revierte. No ejecuta el seeder funcional ni necesita usuarios reales. En estos casos todas las pruebas consultan la base; la preparación diferida no implica una mejora significativa de tiempo aquí.

Fragmento real:

```php
config()->set('hashing.driver', $driver);

$user = User::factory()->create(['password' => 'Example-password-123!']);
$storedPassword = $user->fresh()->getAuthPassword();

expect($storedPassword)->not->toBe('Example-password-123!')
    ->and(Hash::check('Example-password-123!', $storedPassword))->toBeTrue()
    ->and(Hash::check('Wrong-password', $storedPassword))->toBeFalse();
```

El dataset `['bcrypt', 'argon2id']` ejecuta ese caso dos veces. `config()->set` cambia el driver solo para ese arranque de prueba. `User::factory()` crea datos artificiales; `create()` los guarda mediante Eloquent; `fresh()` recupera otra instancia desde SQLite para comprobar lo realmente persistido. `Hash::check()` verifica una contraseña contra su hash: no descifra nada.

El comportamiento probado ya existía en [User.php](../../../app/Models/User.php): `casts()` configura `password => hashed`. La prueba documenta y protege esa garantía antes de construir el login; no se agregó un segundo mecanismo de hash ni se cambió ese modelo.

### Serialización y actualización

El atributo PHP `#[Hidden(['password', 'remember_token'])]` del modelo excluye esos campos de `toArray()` y de la serialización habitual. La prueba exige campos públicos y comprueba por separado que cada secreto esté ausente. Ocultar un campo en JSON no significa cifrarlo en la base ni sustituye una Policy.

Otro caso actualiza el nombre pasando el hash existente. Comprueba que no se transforma en un hash de otro hash y que la contraseña original sigue validándose. Esto protege un comportamiento útil en modificaciones del perfil.

Son tres declaraciones de prueba, una parametrizada en dos algoritmos: **cuatro ejecuciones nuevas**. Sumadas a las dos originales, el total es **seis pruebas y quince aserciones**.

La configuración predeterminada del entorno sigue pendiente de tu ejercicio: probar Argon2id explícitamente no lo activa automáticamente para toda la aplicación. Referencias: [hashing en Laravel](https://laravel.com/docs/13.x/hashing) y [pruebas en Laravel](https://laravel.com/docs/13.x/testing).

## 6. Herramientas de calidad: qué aporta cada una

| Archivo o comando | Qué hace | Por qué se incorpora ahora |
|---|---|---|
| `composer test:coverage` | Ejecuta Pest con Xdebug y exige mínimo 75 % | Detectar código propio sin ejecutar por pruebas |
| `composer test:types` | Exige 100 % de declaraciones de tipos en `app/` | Hacer explícitos los contratos de métodos y propiedades |
| [phpstan.neon](../../../phpstan.neon) / `composer analyse` | PHPStan en nivel `max` con extensión Larastan | Detectar incoherencias de tipos con conocimiento de Laravel |
| `composer format:check` | Pint en modo comprobación, sin modificar | Evitar diferencias de formato en CI |
| [rector.php](../../../rector.php) / `composer refactor:check` | Reglas PHP de Rector en `app/`, solo dry-run | Revisar modernizaciones sin aceptarlas automáticamente |
| `composer metrics` | Genera HTML de complejidad y acoplamiento | Establecer una referencia antes de crecer |

Larastan amplía PHPStan; no son dos análisis que deban duplicarse. `phpstan.neon` no contiene un baseline para ocultar errores. `tmpDir` dirige su caché a `build/phpstan`.

Rector usa `withPhpSets()`, que toma el mínimo PHP declarado en Composer, ahora 8.5. Su alcance es `app/`; no transforma automáticamente `vendor/` ni el proyecto entero. Si devuelve propuestas, se revisan y prueban antes de aplicarlas.

`composer quality` encadena todas las verificaciones PHP. Composer detiene la secuencia si un paso devuelve un código distinto de cero. Las auditorías online, build y E2E son pasos adicionales del workflow; no están escondidos dentro de ese comando.

La cobertura subió de **33,3 % a 100 %** sobre las tres clases actuales de `app/`. No se excluyeron archivos para lograrlo. El código del esqueleto es pequeño: una cobertura alta aquí no prueba que el negocio esté implementado ni que existan buenos casos negativos para futuros módulos.

PHP Metrics informa actualmente **3 clases, 3 métodos, complejidad ciclomática media por clase de 1 y 0 violaciones**. Su reporte es informativo: el script no define un umbral numérico de complejidad como puerta de fallo. Se generó [el reporte local](../../../build/phpmetrics/index.html), que se regenera y no se versiona.

## 7. Playwright: probar nuestra aplicación

Antes, `e2e/example.spec.ts` visitaba `playwright.dev`. Eso comprobaba la herramienta y una web externa, pero no el arranque de Comercial's Valerio. Ahora visita la aplicación local y comprueba:

- Respuesta HTTP 200 de la página inicial.
- Título esperado, cuerpo visible y presencia de CSS compilado.
- Ausencia de errores de JavaScript y errores de consola durante la carga.
- Respuesta HTTP 200 de `/up`.

```mermaid
flowchart LR
    A[npm run test:e2e] --> B[playwright.config.ts]
    B --> C[Iniciar Laravel temporal]
    C --> D[Esperar respuesta de /up]
    D --> E[e2e/example.spec.ts]
    E --> F[GET /]
    F --> G[public/index.php]
    G --> H[bootstrap/app.php]
    H --> I[routes/web.php]
    I --> J[resources/views/welcome.blade.php]
    J --> K[Recursos compilados por Vite]
    K --> L[Aserciones y reporte]
    L --> M[Cerrar servidor]
```

El archivo [playwright.config.ts](../../../playwright.config.ts) configura un puerto local fijo de prueba, espera a que Laravel esté listo y usa `reuseExistingServer: false`. Así una ejecución no pasa accidentalmente contra otro servidor que ya estuviera abierto. Si el puerto está ocupado, se investiga el proceso; no se reutiliza a ciegas.

`randomBytes(32)` produce una clave de aplicación efímera para ese servidor. Sesión, caché y correo usan drivers de prueba; la cola usa `sync`. No es una clave de producción ni modifica `.env`. SQLite en memoria no conserva datos entre peticiones HTTP: es suficiente para estos smoke tests, pero los futuros tests de login y ventas requerirán otra preparación aislada.

Los proyectos de Playwright son Chromium, Firefox, WebKit y un perfil tablet con Chromium. **2 casos × 4 perfiles = 8 comprobaciones**. La prueba de `/up` usa un cliente HTTP, no la interfaz del navegador. El perfil tablet emula características de dispositivo; no acredita Safari en un iPad físico ni las dos últimas versiones de todos los navegadores.

Primero se ejecuta `npm run build` para generar el manifiesto y los recursos bajo `public/build`. Playwright conserva trazas en fallos, capturas cuando corresponden y un reporte HTML. Consulta la [configuración de servidor de Playwright](https://playwright.dev/docs/test-webserver) para entender su ciclo de inicio y cierre.

## 8. Integración continua y Git

El workflow generado originalmente para Playwright se sustituyó por [.github/workflows/quality.yml](../../../.github/workflows/quality.yml). Configura PHP 8.5 con Xdebug y Node 24, instala dependencias bloqueadas, prepara una `.env` efímera y ejecuta:

1. Auditorías de Composer y npm.
2. `composer quality`.
3. Regresión de aislamiento: ejecutar `UserSecurityTest` con variables de conexión externas deliberadamente inválidas.
4. Build de Vite.
5. Instalación de navegadores y E2E.
6. Conservación de reportes durante 14 días, incluso si falla una comprobación y el trabajo no fue cancelado.

Se activa para pushes a `main` y `codex/**`, pull requests hacia `main` y ejecución manual. Usa permisos de lectura del repositorio y no conserva las credenciales del checkout. La concurrencia cancela una ejecución anterior de la misma referencia cuando llega una nueva.

El YAML se validó localmente. **No se ha ejecutado este workflow en GitHub:** no hubo push. Publicarlo y comprobar el runner remoto será otro paso autorizado, y puede revelar diferencias entre Windows y Linux.

`.gitignore` excluye `build/` además de los reportes de Playwright ya previstos. Se versionan código, configuración y lockfiles; se regeneran `vendor/`, `node_modules/`, assets y reportes. El PDF original sigue sin rastrear bajo `docs/source/`, pendiente de decidir su publicación. No se añadió al índice.

El árbol ya tenía cambios antes de esta intervención. Por eso `git diff` contra HEAD incluye tanto la preparación anterior como esta etapa. No uses un reset global para deshacer un bloque: revisa archivos y fragmentos para conservar el trabajo previo. Tampoco se hizo `git add .`, commit ni push.

## 9. Skills y Laravel Boost

Las cuatro skills declaradas están presentes y Boost las enumera:

| Skill | Uso en el proyecto |
|---|---|
| `infer-conventions` | Identificar convenciones cuando haya suficiente código; no inventarlas a partir de un esqueleto |
| `laravel-best-practices` | Consultar reglas de configuración, pruebas y convenciones Laravel |
| `pest-testing` | Diseñar pruebas, datasets, factories y aserciones |
| `tailwindcss-development` | Aplicar al trabajo de interfaz y estilos de próximas etapas |

En esta etapa se aplicaron las skills Laravel/Pest del proyecto y las guías del entorno para resolver alertas de dependencias, depurar fallos y verificar resultados antes de declararlos terminados. No se instalaron skills adicionales: el siguiente problema concreto determinará si hace falta otra.

La lista de tu captura —Composer, Pest, Code Coverage, PHPStan, etc.— es principalmente un inventario de herramientas y mediciones. No tiene que existir una skill independiente por cada herramienta. PHP Insights aparece en los apuntes, pero la herramienta de métricas elegida e instalada es PHP Metrics.

Se corrigió [.junie/mcp/mcp.json](../../../.junie/mcp/mcp.json): apuntaba a un ejecutable PHP que no existía; ahora invoca `php` por PATH. Conserva la ruta absoluta de `artisan` del equipo. Se comprobó una inicialización MCP satisfactoria del servidor Laravel Boost.

Las herramientas MCP de Boost no estaban expuestas al asistente en esta sesión. Por eso se consultaron documentación oficial e implementaciones instaladas. Que el servidor arranque y Junie tenga configuración no significa que Codex ya esté conectado; la conexión del cliente y su PATH deben comprobarse al habilitarla. No se modificó la configuración privada de Codex.

## 10. Reproducir las verificaciones

Abre PowerShell en el proyecto. Los comandos siguientes comprueban la instalación existente; no actualizan dependencias:

```powershell
Set-Location 'C:\Projects\ComercialValerio2026'
composer validate --strict
composer check-platform-reqs
composer audit --locked
npm audit --package-lock-only
composer quality
npm run build
npm run test:e2e
git diff --check
git status --short
```

En una máquina nueva se instalan primero las versiones bloqueadas con `composer install --no-interaction`, `npm ci --ignore-scripts` y los navegadores mediante `npx playwright install chromium firefox webkit`; la preparación de `.env` está en [desarrollo local](../../04-engineering/local-development.md). No ejecutes `composer setup` como si fuera una comprobación: también genera una clave y ejecuta migraciones sobre la base configurada.

Para modificar PHP, aplica el formato requerido y revisa las diferencias:

```powershell
php vendor/bin/pint --dirty --format agent
git diff --check
```

Para diagnosticar una prueba concreta:

```powershell
composer test -- --compact --filter=UserSecurityTest
```

`composer test` limpia la configuración cacheada. Si ejecutas Pest directamente o `composer test:coverage`, ejecuta antes `php artisan config:clear`. Los resultados y reportes generados son locales; no se comparten archivos `.env` ni valores de claves.

## 11. Fallos encontrados y lecciones

| Síntoma | Causa comprobada | Resolución y aprendizaje |
|---|---|---|
| PHPUnit no podía abrir `vendor/autoload.php`; Laravel decía que `bootstrap/cache` no era escribible | En el sandbox de esta sesión, las comprobaciones PHP de permisos fallaban aunque los archivos existían | Se repitió con autorización fuera del sandbox; no se alteraron permisos globales ni `vendor/`. Un fallo del entorno de ejecución no siempre es un fallo de la aplicación |
| npm falló con `ENOTFOUND` | La resolución de red estaba restringida en el sandbox | Se repitió con acceso autorizado y terminó; un error de red no es una auditoría limpia |
| La cobertura inicial no alcanzaba el mínimo | Las dos pruebas de ejemplo dejaban `User::casts()` sin ejecutar | Se añadieron escenarios útiles de credenciales; no se redujo el umbral ni se excluyó el modelo |
| PHP Metrics emitía deprecaciones | Incompatibilidades de su versión 2.11.0 con el PHP instalado | Se simuló y aplicó la actualización compatible 2.12.0; después se comprobó el reporte |
| `UserSecurityTest` falló en sus cuatro casos al heredar `DB_CONNECTION=must_not_be_used` | `<env force="true">` no sustituía la copia de la variable en `$_SERVER`, que Dotenv lee primero | Se añadieron entradas `<server>` para los tres valores DB. La misma reproducción pasó después: 4 casos y 13 aserciones. El workflow conserva el escenario de regresión |
| El build avisa que `fontaine` es opcional | La optimización adicional de fuentes de reserva no tiene esa dependencia instalada | El build terminó correctamente; no se añadió una dependencia solo para silenciar el aviso |
| Node avisa sobre `NO_COLOR` y `FORCE_COLOR` | El entorno de ejecución define ambas opciones de color | Las ocho pruebas pasaron; no se cambió la configuración global de la terminal |

El fallo de aislamiento se investigó siguiendo la cadena PowerShell → variables PHP → configuración de PHPUnit → adaptadores de Dotenv → conexión Laravel. Se reprodujo usando una conexión ficticia, sin intentar conectarse a una base real. Es un ejemplo concreto de **fallo reproducido → causa identificada → cambio mínimo → misma prueba aprobada**.

## 12. Inventario de cambios y resultados

| Archivos | Cambio y motivo |
|---|---|
| `composer.json`, `composer.lock` | PHP 8.5, actualizaciones verificadas y scripts de calidad |
| `package.json`, `package-lock.json` | Scripts E2E y versiones JavaScript actualizadas |
| `phpunit.xml`, `tests/Pest.php`, `tests/Feature/UserSecurityTest.php` | Integración Pest/Laravel, aislamiento SQLite y garantías de credenciales |
| `phpstan.neon`, `rector.php` | Configuración ejecutable de análisis y refactor revisable |
| `playwright.config.ts`, `e2e/example.spec.ts` | Servidor efímero y pruebas del proyecto local |
| `.github/workflows/quality.yml` | Pipeline con dependencias bloqueadas y comprobaciones PHP/web |
| `.junie/mcp/mcp.json` | Ejecutable PHP de Boost resuelto por PATH |
| `.gitignore` | Reportes y cachés fuera del repositorio |
| `README.md` y documentos de requisitos/ingeniería | Enlaces, versiones, comandos y estado de implementación actualizado |
| Este README | Recorridos, decisiones, evidencia y ejercicios de la etapa |

`boost.json`, las skills y las clases de `app/` se revisaron, pero no se reescribieron. Las configuraciones funcionales reservadas para tu ejercicio permanecen pendientes.

| Comprobación | Resultado observado |
|---|---|
| Composer: validación, instalación bloqueada y plataforma | Correctos sobre PHP 8.5.13 |
| Auditorías de Composer y npm | 0 avisos conocidos en los lockfiles actuales |
| Pest completo | 6 pruebas, 15 aserciones |
| Regresión con variables DB heredadas inválidas | 4 pruebas, 13 aserciones después de corregir el fallo |
| Cobertura de código / tipos | 100 % / 100 % en `app/` |
| Larastan/PHPStan | Nivel max, 0 errores |
| Pint | Correcto |
| Rector dry-run | 0 archivos propuestos, 0 errores |
| PHP Metrics | Reporte generado sin las deprecaciones de 2.11; 0 violaciones |
| Vite | Build correcto; aviso de optimización opcional de fuentes |
| Playwright | 8 comprobaciones aprobadas |
| Boost | 4 skills enumeradas e inicialización MCP comprobada |

Quedan pendientes la ejecución remota de CI, SQL Server y sus extensiones, los ejercicios, la configuración local en español/Argon2id y todos los RF de negocio. Ninguno de esos pendientes queda validado por el porcentaje de cobertura.

## 13. Ejercicios: práctica separada de la implementación

### Básico — Explicar el estado de una entrega

**Contexto:** un compañero necesita saber si puede continuar tu rama. **Objetivo:** interpretar Git y las herramientas, sin modificar archivos.

Ejecuta `git status --short`, `git diff --stat`, `composer show laravel/framework`, `composer quality` y `npm run test:e2e`. Explica qué significan `M` y `??`, qué diferencia hay entre un cambio preparado y uno sin preparar, y por qué tener seis pruebas no equivale a tener seis funciones de negocio.

**Restricciones:** no hagas commit, push, reset ni instalaciones. **Aceptación:** presenta la rama, versión instalada, resultado de cada comando y dos límites reales de esas pruebas; no pegues secretos ni el contenido de `.env`.

**Por qué se hace:** aprender a entregar evidencia y a distinguir código guardado localmente, código versionado y código publicado.

### Intermedio — Configuración local comprensible

**Contexto:** el negocio opera en Perú y la aplicación todavía conserva valores del esqueleto. **Objetivo:** preparar configuración en español, zona `America/Lima` y hash Argon2id conforme a los requisitos.

Tus archivos son [.env.example](../../../.env.example) y [config/app.php](../../../config/app.php). Identifica qué ajustes ya usan variables de entorno y cuál está fijo. El resultado debe admitir `APP_TIMEZONE`, usar español para locale/fallback y documentar `HASH_DRIVER=argon2id` en la plantilla. Actualiza tu `.env` privado solo para comprobarlo localmente.

**Restricciones:** no copies una clave real a `.env.example`, no cambies dependencias, no uses `env()` dentro de controladores/modelos y no implementes aún login. Seleccionar locale no traduce por sí solo la vista de bienvenida.

**Aceptación:** explica el flujo de cada ajuste hasta `config()`, conserva un valor predeterminado razonable, muestra únicamente los valores no sensibles de zona/idioma/driver, aplica Pint al PHP modificado y ejecuta la suite. Al entregar el diff, revisaremos juntos configuración, formato y comportamiento. El requisito Argon2id seguirá parcial hasta verificar su uso predeterminado.

**Por qué se hace:** separar configuración del código y comprender qué cambia al cachear configuración. Referencia: [configuración Laravel](https://laravel.com/docs/13.x/configuration).

### Intermedio — Defender una prueba existente

**Contexto:** una revisión propone quitar la prueba de serialización porque «la contraseña ya está hasheada». **Objetivo:** explicar por qué esa eliminación sería incorrecta.

Recorre factory → modelo → SQLite → `fresh()` → `toArray()` → aserciones. Identifica qué cambio de producción haría fallar cada prueba y qué parte del requisito todavía falta.

**Restricciones:** no alteres el modelo para introducir errores en la rama principal ni borres tests. **Aceptación:** distingue hash, cifrado, serialización, autorización y protección de un token; explica el dataset y el aislamiento entre casos.

**Por qué se hace:** una prueba útil debe proteger un comportamiento que puedas nombrar y defender, no existir solamente para aumentar cobertura.

### Avanzado — Investigar una dependencia sin actualizarla

**Contexto:** llega un aviso sobre un paquete transitivo. **Objetivo:** reconstruir por qué está en el proyecto usando `composer why symfony/http-foundation` y el lockfile.

Propón un procedimiento para comprobar versiones afectadas, simular la resolución, revisar el diff y validar la aplicación. Diferencia paquetes de ejecución y desarrollo, y señala cómo podrían afectar CI o el proceso de build.

**Restricciones:** ejercicio de análisis; no actualices ni edites `vendor/`, no desactives auditorías y no generes un commit. **Aceptación:** explica una cadena real de dependencias, el mínimo cambio propuesto y cómo detectar una regresión.

**Por qué se hace:** en un trabajo real debes justificar una actualización y su alcance, además de ejecutar el comando.

### Avanzado — Diseñar la siguiente evidencia de persistencia

**Contexto:** dos vendedores intentan consumir la última unidad. **Objetivo:** proponer la prueba de concurrencia que necesitaremos en SQL Server antes de implementar inventario.

**Restricciones:** solo diseño del escenario; no crees tablas ni ejecutes migraciones. **Aceptación:** identifica transacciones concurrentes, resultado permitido, resultado prohibido, preparación aislada y aserciones; explica por qué SQLite en memoria no demuestra ese comportamiento productivo.

**Por qué se hace:** conectar la herramienta de pruebas con un riesgo de negocio concreto y aprender los límites de un entorno rápido.

## 14. Preguntas para entrevista

1. ¿Qué diferencias hay entre PHP, Laravel y Composer? ¿Qué actualiza cada comando?
2. ¿Por qué un `composer.json` compatible no garantiza por sí solo que el lockfile funcione en una versión PHP?
3. ¿Cómo participa el autoload PSR-4 al ejecutar `User::factory()`?
4. ¿Qué añade `Tests\TestCase` a una prueba Feature frente a una Unit pura?
5. ¿Por qué `fresh()` mejora la evidencia de persistencia en estos casos?
6. ¿Qué protegen el cast `hashed` y el atributo `Hidden`? ¿Qué no protegen?
7. ¿Por qué hash, cifrado y autorización son conceptos diferentes?
8. ¿Cómo se contaminó la conexión de pruebas y por qué no bastó `<env force="true">`?
9. ¿Qué diferencia hay entre Code Coverage, Type Coverage y análisis estático?
10. ¿Qué puedes concluir y qué no de un 100 % de cobertura en un esqueleto?
11. ¿Qué significa que Rector no proponga cambios? ¿Demuestra buen diseño?
12. ¿Qué diferencia una prueba HTTP de `/up` de una prueba E2E de una venta?
13. ¿Por qué instalar desde lockfiles en CI? ¿Qué riesgos quedan aunque una auditoría no encuentre avisos?
14. ¿Qué cambia al llevar una prueba de SQLite a SQL Server?
15. ¿Qué evidencia pedirías antes de decir que la aplicación está lista para producción?

La siguiente etapa funcional será acceso y parámetros: sesión, roles, bloqueo y bitácora antes de permitir mutaciones de inventario o ventas. Tus ejercicios se revisan por separado y su estado no se confunde con las implementaciones verificadas aquí.
