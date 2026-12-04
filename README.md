# ElectroFix

Aplicación web para la gestión y venta de repuestos, herramientas e insumos para servicios técnicos. Esta nueva implementación utiliza Laravel, Blade, Vite y PostgreSQL.

## Requisitos

- PHP 8.3 o superior compatible con las dependencias del proyecto, con las extensiones `pdo_pgsql` y `pgsql` activas.
- Composer.
- PostgreSQL 15 o superior.
- Node.js y npm compatibles con las dependencias del proyecto.

Comprueba las extensiones PostgreSQL de PHP:

```bash
php -m | grep -E 'pdo_pgsql|pgsql'
```

## Configuración inicial

Desde la raíz del proyecto, instala las dependencias:

```bash
composer install
npm install
```

No uses `npm audit fix --force` sin revisar sus efectos: puede instalar versiones incompatibles.

## Base de datos PostgreSQL

El esquema de dominio se encuentra en:

```text
database/sql/00_crear_electrofix_db.sql
database/sql/01_esquema_electrofix_db.sql
```

El primer archivo crea la base `electrofix_db`; el segundo crea las tablas, índices, funciones y triggers de ElectroFix.
Si la base ya existe, después de aplicar el esquema inicial ejecuta una sola vez
`database/sql/08_integracion_pagos_qr.sql` para añadir los datos de los intentos QR.

### 1. Iniciar PostgreSQL y preparar el usuario

Si PostgreSQL aún no está iniciado:

```bash
sudo systemctl enable --now postgresql
```

Si el usuario de PostgreSQL `electrofix` **no existe**, créalo:

```bash
sudo -u postgres createuser --pwprompt electrofix
```

Si ya existe, reutilízalo según la configuración de tu entorno. No vuelvas a crearlo.

### 2. Crear la base y cargar el esquema

Para una instalación nueva, después de comprobar que la base `electrofix_db` no existe, ejecuta desde la raíz del proyecto:

```bash
sudo -u postgres psql -v ON_ERROR_STOP=1 -d postgres -f database/sql/00_crear_electrofix_db.sql
sudo -u postgres psql -v ON_ERROR_STOP=1 -d postgres -c "ALTER DATABASE electrofix_db OWNER TO electrofix;"
psql -v ON_ERROR_STOP=1 -h 127.0.0.1 -U electrofix -d electrofix_db -f database/sql/01_esquema_electrofix_db.sql
```

Si la base y el esquema ya están preparados, omite estos comandos. Carga el esquema solo una vez y únicamente en una base vacía; no ejecutes el archivo `01_esquema_electrofix_db.sql` de nuevo sobre tablas existentes.

### 3. Configurar Laravel

Si `.env` todavía no existe, cópialo y genera la clave:

```bash
cp .env.example .env
php artisan key:generate
```

No sobrescribas un `.env` existente ni regeneres la clave de una instalación en uso sin evaluar sus efectos. Configura en `.env` los datos de tu conexión:

```env
APP_NAME=ElectroFix
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=electrofix_db
DB_USERNAME=electrofix
DB_PASSWORD=TU_CONTRASENA

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

PAYMENT_QR_PROVIDER=pagosya_sandbox
PAGOSYA_SANDBOX_API_KEY=TU_CLAVE_SANDBOX
PAGOSYA_BASE_URL=https://nbjwpakpimrqfocsxkda.supabase.co/functions/v1
```

La contraseña de PostgreSQL no es la misma que las contraseñas de las cuentas de prueba de la aplicación.
No compartas ni subas la API key. El proveedor predeterminado crea checkouts de Sandbox; el QR no se puede pagar y PagosYa no confirma pagos ni envía webhooks. ElectroFix conserva la confirmación manual simulada, solo habilitada en `local`/`testing`, con `PAYMENT_SIMULATOR_ENABLED=true`, PostgreSQL y una base incluida en `PAYMENT_SIMULATOR_TEST_DATABASES`. Las URLs de retorno llevan al detalle del pedido y no confirman la operación.

Para volver al proveedor local de demostración, configura `PAYMENT_QR_PROVIDER=simulador`. Los códigos QR generados se reutilizan al recargar la pantalla. Si una solicitud de creación falla o su respuesta no puede validarse, ElectroFix revierte la creación local y muestra que el servicio no está disponible; por tratarse de Sandbox, no se realiza un cobro. Si el proveedor alcanzó a crear un QR pero la conexión se perdió antes de recibir su respuesta, ese intento remoto podría quedar huérfano hasta que venza; el Sandbox no ofrece webhooks ni una forma de recuperar ese QR.

### 4. Crear tablas técnicas y usuarios de prueba

Una vez cargado el esquema y verificada la conexión, revisa el estado de las migraciones:

```bash
php artisan migrate:status
```

Después ejecuta las migraciones pendientes y el seeder:

```bash
php artisan migrate --seed
```

Las migraciones de Laravel crean tablas técnicas como `sessions`, `cache`, `jobs` y `password_reset_tokens`; no crean una tabla `users` ni deben recrear las tablas de dominio. Si ya existen tablas técnicas sin su registro de migración, revisa el estado antes de continuar; no uses `migrate:fresh` sobre una base que quieras conservar.

En entornos `local` y `testing`, el seeder agrega estas cuentas activas:

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Administrador | `admin@electrofix.test` | `test123` |
| Vendedor | `vendedor@electrofix.test` | `test123` |
| Cliente | `cliente@electrofix.test` | `test123` |

Son credenciales de prueba y no deben utilizarse en producción. El seeder busca las cuentas por correo: al volver a ejecutarlo no las duplica ni actualiza las contraseñas existentes. PostgreSQL genera automáticamente `codigo_usuario` con el prefijo correspondiente al rol.

Para ejecutar solo el seeder:

```bash
php artisan db:seed --class=UsuariosPruebaSeeder
```

## Datos de demostración

Los archivos `02` a `06` contienen datos ficticios para desarrollo: usuarios, catálogo, inventario, compras, pagos, cambios y bitácora. Los precios, especificaciones e imágenes son de ejemplo. **No los uses en producción ni los confundas con datos reales del negocio.**

Después de preparar el esquema de dominio, revisa los datos existentes y ejecuta los archivos en orden:

| Archivo | Contenido y condiciones |
| --- | --- |
| `02_datos_maestros.sql` | Usuarios, marcas, categorías, equipos y configuración. Exige que no existan usuarios con ID igual o mayor a 11 y reinicia la secuencia de usuarios en 11. |
| `03_datos_catalogo.sql` | Catálogo y variantes de ejemplo; requiere los datos maestros y rechaza conflictos con el catálogo de prueba. |
| `04_datos_inventario.sql` | Movimientos de inventario; requiere las variantes de ejemplo sin stock ni movimientos previos. |
| `05_datos_operaciones.sql` | Compras, pagos, reservas y cambios simulados; requiere el inventario de ejemplo y que no existan compras, pagos ni cambios previos. |
| `06_datos_bitacora.sql` | Bitácora simulada; requiere los archivos anteriores y una bitácora completamente vacía. |

Para una base de desarrollo compatible con esas condiciones, desde la raíz del proyecto:

```bash
for archivo in database/sql/0{2,3,4,5,6}_*.sql; do
    psql -v ON_ERROR_STOP=1 -h 127.0.0.1 -U electrofix -d electrofix_db -f "$archivo" || break
done
```

Adapta la conexión si tu base o usuario tienen otros nombres. Cada archivo tiene su propia transacción: si uno falla, los anteriores pueden haber quedado cargados. **Revisa el error y el estado de la base antes de continuar; no repitas todo el ciclo a ciegas ni elimines datos existentes para forzar la carga.**

El archivo `07_verificacion_datos.sql` es opcional y de solo lectura:

```bash
psql -v ON_ERROR_STOP=1 -h 127.0.0.1 -U electrofix -d electrofix_db \
    -f database/sql/07_verificacion_datos.sql
```

Sus recuentos esperan una base de demostración inicialmente vacía; pueden mostrar diferencias si ya existían datos. Examina las filas `REVISAR` y las alertas: la ejecución sin errores SQL no significa necesariamente que todas las comprobaciones hayan pasado.

**Limitaciones conocidas:** PagosYa Sandbox no realiza cobros ni ofrece confirmaciones automáticas; el botón de confirmación simula el resultado. Los QR se solicitan por 5 minutos y ElectroFix conserva 2 minutos adicionales de espera. El plazo de reserva de 48 horas es provisional. Los datos y algunas comprobaciones temporales deben revisarse antes de usarlos para validar los flujos acordados.

## Ejecutar en desarrollo

Abre tres terminales en la raíz del proyecto. En la primera, inicia Laravel:

```bash
php artisan serve
```

En la segunda, inicia el scheduler para que los vencimientos de QR y reservas se procesen aunque no haya una página abierta:

```bash
php artisan schedule:work
```

En la tercera, inicia Vite:

```bash
npm run dev
```

Abre la dirección que indique Laravel en la terminal; normalmente es `http://127.0.0.1:8000`.

Si utilizas `composer dev`, el proceso `schedule:work` se inicia automáticamente en el entorno `local`.

En producción, configura el cron del servidor para ejecutar Laravel cada minuto desde la raíz de la aplicación:

```cron
* * * * * cd /ruta/a/electrofix && php artisan schedule:run >> /dev/null 2>&1
```

## Autenticación

La configuración de autenticación apunta al modelo `App\Models\Usuario` y a la tabla `usuario`:

- Identificador primario: `usuario.id`.
- Correo: `usuario.correo`.
- Contraseña con hash: `usuario.contrasena`.
- Estado de cuenta: `usuario.estado` (`1` activo, `0` inactivo).
- Roles: `CLIENTE`, `VENDEDOR` y `ADMINISTRADOR`.
- Sesiones: guard `web` y tabla técnica `sessions` de Laravel.

## Pruebas

Antes de ejecutar pruebas que accedan a datos, configura una base PostgreSQL **separada** de la de desarrollo y prepara allí el esquema de dominio y las tablas técnicas. Las pruebas que dependen de los triggers y restricciones del dominio no deben asumir que SQLite los reproduce.

Con el entorno de pruebas aislado y configurado:

```bash
php artisan test
```
