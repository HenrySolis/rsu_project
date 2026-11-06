# API móvil para conductores municipales

API versionada para la operación de los servicios municipales de recolección. La aplicación móvil consume estos endpoints; este proyecto entrega únicamente el backend.

## Base y autenticación

- Base local: `/api/v1`
- Formato: JSON UTF-8. Enviar `Accept: application/json`.
- Acceso protegido: `Authorization: Bearer <access_token>`.
- El inicio de sesión acepta exclusivamente personal activo de tipo **Conductor**.
- Las fechas y horas se interpretan con la zona horaria configurada para la aplicación.
- El token se revoca al cerrar sesión. El límite de inicio de sesión es de 6 intentos por minuto.

### Sesión

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/auth/login` | Iniciar sesión móvil |
| GET | `/auth/me` | Consultar conductor autenticado |
| POST | `/auth/logout` | Revocar el token actual |

Ejemplo de inicio:

```json
{
  "email": "conductor@municipalidad.gob.pe",
  "password": "contraseña",
  "device_name": "Android municipal"
}
```

La respuesta contiene `access_token`, `token_type` y el perfil público del conductor (`id`, nombres, correo, teléfono, licencia, URL de foto y tipo de personal). No se envían contraseñas ni datos internos del empleado.

## Programaciones y asistencia

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/schedules` | Programaciones asignadas al conductor |
| GET | `/schedules/today` | Programación del día |
| GET | `/schedules/{schedule}` | Detalle de una programación propia |
| POST | `/schedules/{schedule}/attendance` | Registrar asistencia de la cuadrilla |

`GET /schedules` acepta `start_date`, `end_date`, `status` y `page`. Si no se indican fechas, lista desde hoy en adelante. Las respuestas incluyen turno, zona municipal (departamento, provincia y distrito), vehículo, conductor, cuadrilla, asistencia y estado del recorrido.

Para registrar asistencia se debe enviar una entrada para cada integrante asignado (conductor y auxiliares), y no se permiten integrantes ajenos a la programación:

```json
{
  "attendance": [
    { "employee_id": 12, "status": "Presente" },
    { "employee_id": 18, "status": "Ausente", "notes": "Descanso médico" }
  ]
}
```

La asistencia se asocia a la programación y se registra una sola vez. Solo se puede registrar el día programado.

## Recorrido y ubicación

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/schedules/{schedule}/trips` | Iniciar recorrido municipal |
| GET | `/trips/current` | Consultar recorrido activo |
| POST | `/trips/{trip}/locations` | Añadir una posición GPS |
| POST | `/trips/{trip}/finish` | Finalizar recorrido |
| GET | `/trips` | Historial del conductor |
| GET | `/trips/{trip}` | Detalle y trazo del recorrido |

Inicio, posiciones y finalización requieren `latitude` (-90 a 90) y `longitude` (-180 a 180). `accuracy_meters` y `recorded_at` son opcionales para ubicaciones. Solo se inicia el recorrido del día, después de registrar toda la asistencia; el conductor solo puede consultar y actualizar sus propios recorridos.

El historial admite `start_date`, `end_date` y `page`. El detalle incluye `locations` ordenadas cronológicamente y un `track` GeoJSON `LineString` con coordenadas `[longitud, latitud]`, listo para representar el recorrido sobre el mapa municipal.

Los errores usan códigos HTTP convencionales: `401` para sesión/credenciales inválidas, `403` para cuenta inactiva, `404` para recursos fuera de las asignaciones del conductor, `409` para acciones duplicadas o incompatibles, y `422` para datos o estados no válidos.

## Puesta en marcha

Aplicar migraciones con `php artisan migrate`. Las tablas nuevas guardan la asociación de asistencia a la programación, el estado del recorrido y el historial de posiciones GPS.
