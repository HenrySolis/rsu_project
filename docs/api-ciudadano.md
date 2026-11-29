# API móvil para ciudadanos

API versionada bajo `/api/v1/citizen`, separada de las rutas móviles de conductores. Las respuestas usan JSON UTF-8 y requieren `Accept: application/json`. Las rutas protegidas usan `Authorization: Bearer <access_token>`.

## Cuenta y zonas

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/auth/register` | Público | Registrar ciudadano y emitir token |
| POST | `/auth/login` | Público | Iniciar sesión ciudadana |
| GET | `/zones` | Público | Listar zonas activas con su perímetro |
| GET | `/zones/locate?latitude=...&longitude=...` | Público | Identificar la zona que contiene la ubicación |
| GET | `/auth/me` | Ciudadano | Consultar perfil y zona asignada |
| POST | `/auth/logout` | Ciudadano | Revocar el token actual |
| PUT | `/zone` | Ciudadano | Cambiar la zona seleccionada |

El registro acepta `dni` (8 dígitos), `name`, `surnames`, `email`, `password` (mínimo 8 caracteres), `zone_id` y `device_name` opcional. Solo se pueden seleccionar zonas activas. La búsqueda geográfica incluye los límites del polígono; responde `404` si el punto no pertenece a una zona y `409` si pertenece a más de una.

Ejemplo de registro:

```json
{
  "dni": "12345678",
  "name": "Rosa",
  "surnames": "Pérez Soto",
  "email": "rosa@example.com",
  "password": "contraseña-segura",
  "zone_id": 3,
  "device_name": "RSU Ciudadano Android"
}
```

El inicio de sesión y el registro devuelven `access_token`, `token_type` y un perfil ciudadano con `id`, `dni`, `name`, `surnames`, `email` y `zone`.

## Programaciones y recorridos

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/schedules` | Próximas programaciones de la zona del ciudadano |
| GET | `/schedules/{schedule}` | Detalle de una programación de esa zona |
| GET | `/trips` | Historial de recorridos de la zona |
| GET | `/trips/{trip}` | Detalle, puntos GPS y trazo del recorrido |
| POST | `/trips/{trip}/rating` | Calificar un recorrido finalizado |

Las programaciones incluyen turno, perímetro de la zona, vehículo, conductor, ayudantes y el resumen del recorrido, si ya existe. Admiten `start_date`, `end_date` y `page`; sin fechas se muestran las programaciones desde hoy, y con fechas se puede consultar el mes escogido. El historial admite `start_date`, `end_date` y `page`. Los detalles incluyen ubicaciones cronológicas para dibujar el trazo en el mapa. La app consulta de nuevo un recorrido activo cada 15 segundos para mostrar su progreso.

Una calificación acepta `rating` de 1 a 5 y `comment` opcional de hasta 1000 caracteres. Cada ciudadano puede valorar cada recorrido una sola vez; una segunda solicitud responde `409`. El detalle del recorrido devuelve `average_rating`, `rating_count` y `my_rating`.

Todas las programaciones y recorridos se limitan a la zona seleccionada por el ciudadano. Los tokens de conductores no autorizan las rutas ciudadanas, ni los tokens ciudadanos autorizan las rutas de operación de conductores.

## Puesta en marcha

Aplicar migraciones con `php artisan migrate`. Las nuevas migraciones agregan la zona del ciudadano y la tabla `trip_ratings`.
