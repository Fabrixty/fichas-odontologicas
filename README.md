# Sistema seguro de gestión de fichas de pacientes para una consulta odontológica

Prototipo funcional de un sistema web para reemplazar las planillas de una consulta odontológica
particular por un sistema con control de acceso, bitácora de modificaciones, cifrado de datos
sensibles y respaldos. Proyecto académico (Taller de Proyecto de Especialidad, AIEP).

> **Solo para demostración.** El prototipo se ejecuta en un entorno local (XAMPP) y usa
> **pacientes ficticios**. No está pensado para guardar fichas reales ni para publicarse en internet.

## Qué hace

- **Pacientes:** registrar, editar, desactivar, buscar por nombre o RUT y consultar la ficha completa.
- **Atenciones:** registrar y editar atenciones con antecedentes de salud, diagnósticos, tratamientos y próximo control.
- **Odontograma simplificado:** 32 piezas con seis estados; se guardan solo los cambios de cada atención.
- **Radiografías y fotos:** archivos JPG guardados fuera de la carpeta pública, visibles solo con sesión iniciada.
- **Controles pendientes:** lista ordenada por urgencia, con acceso a WhatsApp (el sistema no envía mensajes).
- **Exportar la ficha** a PDF y a un archivo compatible con Excel (CSV).
- **Respaldos:** generar y descargar copias de la base de datos, alerta de respaldo pendiente y restauración guiada por comando.
- **Seguridad:** inicio de sesión sin registro público, permisos por rol (cirujano dentista y asistente), cifrado de campos sensibles y bitácora de modificaciones.

## Tecnologías

Laravel 13 (PHP) · Livewire 4 y Flux · MySQL/MariaDB (XAMPP) · Tailwind CSS (Vite) · dompdf.

## Requisitos

- XAMPP con **PHP 8.3 o superior** (probado con PHP 8.5) y MySQL/MariaDB.
- En el archivo `php.ini` de XAMPP, la extensión `zip` activada (línea `extension=zip` sin punto y coma).
- [Composer](https://getcomposer.org/).
- [Node.js](https://nodejs.org/) (versión LTS).

## Instalación

Todos los comandos se escriben en el **Shell del panel de control de XAMPP**, dentro de la carpeta del proyecto.

1. **Obtener el código** dentro de `htdocs`:

   ```
   cd c:\xampp\htdocs
   git clone https://github.com/USUARIO/fichas-odontologicas.git
   cd fichas-odontologicas
   ```

2. **Instalar las dependencias:**

   ```
   composer install
   npm install
   npm run build
   ```

3. **Crear el archivo de configuración y la clave de la aplicación:**

   ```
   copy .env.example .env
   php artisan key:generate
   ```

4. **Crear la base de datos.** Con MySQL encendido en el panel de XAMPP:

   ```
   mysql -u root -e "CREATE DATABASE fichas_odontologicas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

5. **Completar la cuenta del cirujano** en el archivo `.env` (ábrelo con `notepad .env`):

   ```
   CIRUJANO_NOMBRE="Nombre del cirujano"
   CIRUJANO_EMAIL=correo@ejemplo.cl
   CIRUJANO_PASSWORD=una_contraseña_segura_de_12_o_más_caracteres
   ```

6. **Crear las tablas y cargar los datos de prueba** (roles, tipos de atención, la cuenta del cirujano y 100 pacientes ficticios):

   ```
   php artisan migrate
   php artisan db:seed
   ```

7. **Encender el sistema:**

   ```
   php artisan serve
   ```

   Abrir <http://127.0.0.1:8000> e iniciar sesión con el correo y la contraseña del paso 5.

## Uso habitual

| Tarea | Cómo |
|---|---|
| Crear otra cuenta (por ejemplo, un asistente) | `php artisan usuario:crear correo@ejemplo.cl "Nombre" Asistente` (el comando pide la contraseña) |
| Generar un respaldo | Menú **Respaldos** > *Generar respaldo ahora* |
| Restaurar un respaldo | `php artisan respaldo:restaurar` (pide confirmación y guarda antes una copia del estado actual) |
| Ver la bitácora | `mysql -u root -e "USE fichas_odontologicas; SELECT * FROM bitacoras ORDER BY id DESC LIMIT 20;"` |

Roles: el **cirujano dentista** puede ver, crear y modificar fichas y gestionar respaldos; el **asistente** solo puede consultar.

## Cuidados de seguridad

- **No subir a GitHub** el archivo `.env` ni los respaldos. El archivo `.gitignore` ya los excluye; compruébalo antes de cada subida con `git status`.
- **Guardar la clave `APP_KEY`** del archivo `.env` aparte y en un lugar seguro. Los campos cifrados (teléfono, correo, diagnósticos, etc.) no se pueden leer sin ella, y **no** va dentro de los respaldos.
- Los respaldos (`storage\app\private\respaldos`) y las imágenes (`storage\app\private\adjuntos`) contienen información de salud: no enviarlos por correo ni subirlos a servicios en línea. Las imágenes **no** van dentro del respaldo de la base de datos; hay que copiar esa carpeta aparte.
- Usar solo datos ficticios en el prototipo.

## Alcance y limitaciones

No incluye: despliegue en un servidor en la nube, facturación o cobros, recordatorios automáticos por mensajería, interoperabilidad con otros prestadores, firma electrónica avanzada ni migración de fichas reales. Los archivos no se cifran en el disco, y la pantalla de bitácora no existe todavía (se consulta con SQL).

## Estructura principal

```
app/Models/                 Modelos y cifrado de campos sensibles
app/Policies/               Permisos por rol
app/Services/               Respaldos
app/Console/Commands/       Comandos: restaurar respaldo y crear usuario
database/migrations/        Tablas del modelo entidad-relación
database/seeders/           Datos de prueba (ficticios)
resources/views/pages/      Pantallas del sistema
routes/web.php              Rutas
```
