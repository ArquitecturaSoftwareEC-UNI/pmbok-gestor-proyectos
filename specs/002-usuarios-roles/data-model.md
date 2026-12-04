# Modelo de Datos MongoDB — Spec 002

**Base de datos:** MongoDB 7 (`mongodb/laravel-mongodb` v5)

---

## 1. Colección `users`
Almacena las cuentas de Superadmin (PMO) y Administrador (Gerente de proyecto).

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | ObjectId | Sí | Identificador único del usuario |
| `name` | string | Sí | Nombre completo del usuario |
| `email` | string | Sí | Correo electrónico único (normalizado en minúsculas) |
| `password` | string | Sí | Hash bcrypt/argon2 de la contraseña |
| `role` | string | Sí | Rol: `superadmin` o `administrador` |
| `is_active` | bool | Sí | Estado activo/desactivado (`true` por defecto) |
| `remember_token` | string \| null | No | Token de sesión persistente |
| `created_at` / `updated_at` | ISODate | Sí | Marcas de tiempo |

**Índices recomendados:**
- `{ email: 1 }` (único)
- `{ role: 1, is_active: 1 }`

---

## 2. Colección `audit_logs`
Registro inmutable de trazabilidad (referencia al actor por `actor_id` y copia desnormalizada de `actor_email`/`actor_name` para conservar el histórico aunque el usuario cambie de nombre o correo).

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | ObjectId | Sí | Identificador único del evento |
| `actor_id` | string \| null | No | ID del usuario que ejecutó la acción (`null` si fue anónimo/sistema) |
| `actor_name` | string | Sí | Nombre del actor en el momento del evento |
| `actor_email` | string \| null | No | Correo del actor en el momento del evento |
| `action` | string | Sí | Código de acción (ej. `auth.login`, `auth.logout`, `auth.password_reset`, `user.created`, `user.updated`, `user.deactivated`, `user.activated`) |
| `entity_type` | string | Sí | Entidad afectada (ej. `User`, `Auth`, `Project`) |
| `entity_id` | string \| null | No | ID de la entidad afectada |
| `old_values` | object | No | Estado anterior de los campos modificados (embebido) |
| `new_values` | object | No | Estado nuevo de los campos modificados (embebido) |
| `ip_address` | string \| null | No | Dirección IP de origen |
| `created_at` | ISODate | Sí | Fecha y hora exacta del evento |

**Decisión de diseño (embebido vs. referencia):**
- `old_values` y `new_values` se **embeben** directamente en cada documento `audit_logs` porque son inmutables y se consultan siempre junto al evento.
- `actor_id` **referencia** a `users._id`, acompañado de `actor_name` y `actor_email` como snapshot histórico.

**Índices recomendados:**
- `{ created_at: -1 }`
- `{ action: 1, created_at: -1 }`
- `{ entity_type: 1, entity_id: 1, created_at: -1 }`
- `{ actor_id: 1, created_at: -1 }`

---

## 3. Colección `password_reset_tokens`
Utilizada por el broker nativo de Laravel para recuperación de contraseña.

| Campo | Tipo | Descripción |
|---|---|---|
| `email` | string | Correo electrónico del solicitante |
| `token` | string | Token hasheado de recuperación |
| `created_at` | ISODate | Fecha de emisión (expira en 60 minutos) |

**Índice recomendado:**
- `{ email: 1 }`
