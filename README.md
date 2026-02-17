# MoliApi — Laravel Backend Template

Plantilla backend lista para usar en nuevos proyectos. Incluye autenticación, roles/permisos, documentación API y respuestas JSON estandarizadas.

## Stack Tecnológico

- **PHP** ^8.2
- **Laravel** ^12.0
- **Laravel Sanctum** — Autenticación API con tokens
- **L5-Swagger** — Documentación OpenAPI automática
- **Spatie Permission** — Roles y permisos
- **Pest** — Testing

## Instalación Rápida

```bash
# 1. Clonar el repositorio
git clone <URL_DEL_REPOSITORIO>
cd MoliApi

# 2. Instalar dependencias
composer install

# 3. Configurar entorno
cp .env.example .env
php artisan key:generate

# 4. Configurar base de datos en .env
# Editar DB_CONNECTION, DB_HOST, DB_DATABASE, etc.

# 5. Ejecutar migraciones y seeders
php artisan migrate --seed

# 6. Iniciar servidor
php artisan serve
```

## Bases de Datos Soportadas

Cambia `DB_CONNECTION` en tu `.env`:

| Motor | Valor | Puerto Default |
|---|---|---|
| SQLite | `sqlite` | — |
| PostgreSQL | `pgsql` | 5432 |
| MySQL | `mysql` | 3306 |
| SQL Server | `sqlsrv` | 1433 |

## Endpoints de Autenticación

| Método | Ruta | Descripción | Auth |
|---|---|---|---|
| POST | `/api/register` | Registrar usuario | No |
| POST | `/api/login` | Iniciar sesión | No |
| POST | `/api/logout` | Cerrar sesión | Bearer |
| POST | `/api/forgot-password` | Solicitar reset | No |
| POST | `/api/reset-password` | Resetear contraseña | No |
| GET | `/api/verify-email/{id}/{hash}` | Verificar email | Bearer |
| POST | `/api/email/verification-notification` | Reenviar verificación | Bearer |

## Endpoints de Roles (Admin)

| Método | Ruta | Descripción | Auth |
|---|---|---|---|
| GET | `/api/roles` | Listar roles | Bearer + admin |
| POST | `/api/roles` | Crear rol | Bearer + admin |
| GET | `/api/roles/{id}` | Ver rol | Bearer + admin |
| PUT | `/api/roles/{id}` | Actualizar rol | Bearer + admin |
| DELETE | `/api/roles/{id}` | Eliminar rol | Bearer + admin |
| POST | `/api/users/{id}/assign-role` | Asignar rol a usuario | Bearer + admin |
| POST | `/api/users/{id}/remove-role` | Quitar rol a usuario | Bearer + admin |

## Roles por Defecto

| Rol | Permisos |
|---|---|
| `admin` | `manage-users`, `manage-roles`, `view-dashboard` |
| `moderator` | `manage-users`, `view-dashboard` |
| `user` | `view-dashboard` |

## Documentación API

Disponible en: `http://localhost:8000/api/documentation`

## Estructura del Proyecto

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Api/          ← Tus controllers de negocio aquí
│   │   └── Auth/         ← Controllers de autenticación
│   ├── Middleware/
│   └── Requests/
├── Models/
└── Traits/
    └── ApiResponse.php   ← Respuestas JSON estandarizadas
```

## Formato de Respuesta JSON

Todas las respuestas siguen este formato:

```json
{
    "success": true,
    "message": "Operación exitosa",
    "data": { ... }
}
```

## Tests

```bash
php artisan test
```

Los tests usan SQLite en memoria, independiente de tu BD de producción.

## Licencia

MIT