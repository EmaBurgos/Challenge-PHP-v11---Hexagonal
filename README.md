# Challenge PHP Hexagonal: API de GIFs (GIPHY)

API REST en **Laravel 12 + PHP 8.3** que se integra con la [API de GIPHY](https://developers.giphy.com/docs/api). Usa **arquitectura Hexagonal + DDD** y **autenticación OAuth2** (Laravel Passport), con tokens que vencen a los **30 minutos**.

Ofrece 4 servicios:

| Servicio | Endpoint | Datos |
|---|---|---|
| Login | `POST /api/auth/login` | `email`, `password` |
| Buscar GIFs | `GET /api/gifs` | `query` (obligatorio), `limit` y `offset` (opcionales) |
| Buscar GIF por ID | `GET /api/gifs/{id}` | `id` (obligatorio) |
| Guardar GIF favorito | `POST /api/favorites` | `gif_id`, `alias`, `user_id` (obligatorios) |

Cada interacción con la API queda registrada en la base de datos: servicio, cuerpos de la petición y la respuesta, código HTTP, IP de origen y usuario.

---

## Tecnologías

- **PHP 8.3** y **Laravel 12**
- **Laravel Passport 12** (OAuth2)
- **MySQL 8.0**
- **Nginx 1.27** + PHP-FPM
- **Docker** y Docker Compose
- **PHPUnit 11** (tests unitarios y de integración) y **Laravel Pint** (formato de código)

---

## Instalación con Docker

### 1. Requisitos

- Docker con Docker Compose v2.
- Una API key de GIPHY. Es gratuita: en https://developers.giphy.com/dashboard/ hay que crear una app de tipo **API**.

### 2. Clonar y configurar

```bash
git clone https://github.com/EmaBurgos/Challenge-PHP-v11---Hexagonal.git
cd Challenge-PHP-v11---Hexagonal
cp .env.example .env
```

Editar `.env`:

```dotenv
GIPHY_API_KEY=tu_api_key_de_giphy

# Opcional: si el puerto 8000 o el 3306 ya están en uso en tu máquina
APP_PORT=8000
DB_FORWARD_PORT=3306
```

### 3. Levantar los contenedores

```bash
docker compose up -d --build
```

Levanta 3 servicios:

| Servicio | Imagen | Función |
|---|---|---|
| `app` | PHP 8.3 FPM ([docker/php/Dockerfile](docker/php/Dockerfile)) | Ejecuta Laravel, Composer y Artisan |
| `nginx` | nginx:1.27-alpine | Servidor web en `http://localhost:${APP_PORT}` |
| `db` | mysql:8.0 | Base de datos (volumen persistente) |

### 4. Instalar dependencias y preparar la base de datos

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan passport:keys
docker compose exec app php artisan passport:client --personal --name="API Personal Access Client"
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
```

| Comando | Para qué |
|---|---|
| `composer install` | Instala las dependencias PHP |
| `key:generate` | Genera `APP_KEY` en `.env` |
| `migrate --seed` | Crea las tablas y los usuarios de prueba |
| `passport:keys` | Genera las claves RSA con las que Passport firma los tokens |
| `passport:client --personal` | Crea el cliente OAuth2 que emite los tokens del login |
| `chown ...` | Los comandos anteriores corren como `root`, pero PHP-FPM corre como `www-data`. Sin este paso, PHP-FPM no puede leer la clave privada y **el login responde 500** |

Usuarios de prueba que crea el seeder:

| Email | Password | ID |
|---|---|---|
| `demo@phptest.local` | `password` | 1 |
| `other@phptest.local` | `password` | 2 (sirve para probar el 403) |

### 5. Probar

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"demo@phptest.local","password":"password"}'
```

Si devuelve un `access_token`, la API está lista. Los demás endpoints se describen en [Endpoints](#endpoints), y en [Postman](#postman) está la colección para probarlos.

---

## Endpoints

Todos responden JSON. Los endpoints de GIFs y favoritos requieren el header `Authorization: Bearer <access_token>`.

### Login: `POST /api/auth/login`

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"demo@phptest.local","password":"password"}'
```

```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "token_type": "Bearer",
  "expires_in": 1800,
  "expires_at": "2026-12-03T18:30:00+00:00"
}
```

| Campo | Reglas |
|---|---|
| `email` | obligatorio, email válido |
| `password` | obligatorio |

### Buscar GIFs: `GET /api/gifs`

```bash
TOKEN="pegar_acá_el_access_token"

curl "http://localhost:8000/api/gifs?query=cats&limit=2&offset=0" \
  -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "id": "xUd1OEXqJjAywiWD66",
      "title": "Dance Dancing GIF",
      "url": "https://media3.giphy.com/media/.../xUd1OEXqJjAywiWD66/giphy.gif",
      "preview_url": "https://media3.giphy.com/media/.../xUd1OEXqJjAywiWD66/giphy-preview.gif",
      "username": "Hakimkurdi",
      "width": 480,
      "height": 480
    },
    { "id": "KyXefl39CoZWWj21w1", "title": "Merry Christmas Cat GIF", "...": "..." }
  ],
  "meta": { "query": "cats", "count": 2, "total_count": 500, "limit": 2, "offset": 0 }
}
```

| Parámetro | Reglas |
|---|---|
| `query` | obligatorio, máximo 50 caracteres |
| `limit` | opcional, entero entre 1 y 50 (por defecto 25) |
| `offset` | opcional, entero entre 0 y 4999 (por defecto 0) |

### Buscar GIF por ID: `GET /api/gifs/{id}`

```bash
curl "http://localhost:8000/api/gifs/xUd1OEXqJjAywiWD66" \
  -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": {
    "id": "xUd1OEXqJjAywiWD66",
    "title": "Dance Dancing GIF",
    "url": "https://media3.giphy.com/media/.../giphy.gif",
    "preview_url": "https://media3.giphy.com/media/.../giphy-preview.gif",
    "username": "Hakimkurdi",
    "width": 480,
    "height": 480
  }
}
```

| Parámetro | Reglas |
|---|---|
| `id` | obligatorio, alfanumérico (ver [Decisiones de diseño](#decisiones-de-diseño)) |

### Guardar GIF favorito: `POST /api/favorites`

```bash
curl -X POST http://localhost:8000/api/favorites \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"gif_id":"xUd1OEXqJjAywiWD66","alias":"Gato bailando","user_id":1}'
```

```json
{
  "data": {
    "id": 1,
    "user_id": 1,
    "gif_id": "xUd1OEXqJjAywiWD66",
    "alias": "Gato bailando",
    "created_at": "2026-12-03T17:06:48+00:00"
  }
}
```

| Campo | Reglas |
|---|---|
| `gif_id` | obligatorio, alfanumérico; tiene que existir en GIPHY (si no, 404) |
| `alias` | obligatorio, máximo 100 caracteres |
| `user_id` | obligatorio, entero; tiene que ser el usuario autenticado (si no, 403) |

### Formato de los errores

```json
{ "message": "GIF \"zzzzzzzzzzzzzzzzzz\" was not found." }
```

Los errores de validación (422) indican qué campo falló:

```json
{
  "message": "The gif id field is required. (and 2 more errors)",
  "errors": {
    "gif_id": ["The gif id field is required."],
    "alias": ["The alias field is required."],
    "user_id": ["The user id field is required."]
  }
}
```

---

## Códigos HTTP

| Código | Cuándo |
|---|---|
| `200` | Login correcto, búsqueda y GIF por ID |
| `201` | Favorito guardado |
| `401` | Credenciales incorrectas, o falta el token, es inválido o venció |
| `403` | `user_id` no es el usuario autenticado |
| `404` | El GIF no existe en GIPHY |
| `409` | El GIF ya es favorito de ese usuario |
| `422` | Datos de entrada inválidos |
| `502` | GIPHY no responde o responde con error |

---

## Arquitectura

El código de negocio vive en `src/`, separado en tres capas. `app/` es la capa de Laravel: recibe el HTTP y llama a los casos de uso.

```
├── app/                              Capa de Laravel (entrada HTTP)
│   ├── Http/Controllers/Api/         AuthController, GifController, FavoriteController
│   ├── Http/Requests/                Validación de cada endpoint (FormRequest)
│   ├── Http/Middleware/              AuditRequestMiddleware (auditoría)
│   ├── Rules/                        ValidGifId (delega en el Value Object GifId)
│   ├── Models/User.php               Modelo Eloquent del usuario (lo necesita Passport)
│   └── Providers/                    AppServiceProvider: conecta cada puerto con su adapter
├── src/
│   ├── Domain/                       Entidades, Value Objects, puertos (interfaces) y excepciones
│   │   ├── User/   Gif/   Audit/   Shared/
│   ├── Application/                  Casos de uso, DTOs y puertos propios de la aplicación
│   │   ├── Auth/   Gif/   Audit/
│   └── Infrastructure/               Adapters: implementan los puertos
│       ├── Auth/                     PassportTokenIssuer, BcryptPasswordHasher
│       ├── Http/Giphy/               GiphyHttpGifRepository, GiphyResponseMapper
│       └── Persistence/Eloquent/     Repositorios Eloquent (usuarios, favoritos, auditoría)
├── tests/Unit/  tests/Feature/
├── database/migrations/              users, favorite_gifs, interaction_logs, oauth_*
├── docs/                             Diagramas UML y colección de Postman
└── docker/  docker-compose.yml
```

Reglas de dependencia:

- **Domain** no depende de nada: ni de Laravel ni de las otras capas.
- **Application** depende solo de Domain. Los casos de uso reciben **puertos** (interfaces) por constructor.
- **Infrastructure** implementa esos puertos con Eloquent, Passport y el cliente HTTP de Laravel.
- Los **controllers** solo validan la entrada (FormRequest) y llaman a un caso de uso. Nunca usan Eloquent ni llaman a GIPHY directamente.
- [AppServiceProvider](app/Providers/AppServiceProvider.php) es el único lugar que decide qué adapter implementa cada puerto. Para cambiar de proveedor de GIFs o de base de datos alcanza con cambiar ese binding, sin tocar los casos de uso.

---

## Decisiones de diseño

- **OAuth2 con Laravel Passport, no Sanctum.** La consigna pide OAuth2. Sanctum es más simple, pero emite tokens propios y no implementa el estándar.
- **El ID de GIF es alfanumérico, no numérico.** La consigna no define el tipo, y los IDs de GIPHY son cadenas como `xUd1OEXqJjAywiWD66`. El Value Object [GifId](src/Domain/Gif/ValueObject/GifId.php) acepta solo letras y números (máximo 64). Un ID con otros caracteres se rechaza con 422 sin consultar a GIPHY.
- **`user_id` tiene que ser el usuario autenticado (403).** La consigna pide `user_id` en el body; sin este control, cualquier usuario podría guardar favoritos a nombre de otro.
- **GIPHY caído → 502 Bad Gateway, no 500.** El error es del proveedor externo, no de la API. El adapter traduce cualquier falla (sin conexión, timeout, 5xx, 4xx inesperado) a la excepción de dominio `GifProviderUnavailableException`. El cliente recibe un mensaje genérico; el detalle queda en el log.
- **Reintento solo ante errores transitorios.** La conexión con GIPHY tiene un timeout de 3 s, y la respuesta, de 10 s. Si hay un error de conexión o un 5xx, se reintenta una vez a los 200 ms. Un 4xx (por ejemplo, una API key inválida) no se reintenta, porque repetir no lo arregla.
- **Validaciones alineadas con los límites de GIPHY.** GIPHY rechaza búsquedas de más de 50 caracteres (414), devuelve como máximo 50 resultados por página y no devuelve resultados después del offset 4999. Por eso `query` ≤ 50, `limit` ≤ 50 y `offset` ≤ 4999 se validan antes, con un 422 claro.
- **Orden de los controles al guardar un favorito: 403 → 409 → 404.** Primero los controles locales y baratos, y por último la consulta a GIPHY. Un pedido inválido no genera una llamada externa.
- **Favoritos duplicados con requests simultáneos.** Además del control en el caso de uso, la tabla tiene un índice `UNIQUE (user_id, gif_id)`. Si dos requests iguales llegan a la vez, el repositorio traduce la violación del índice a un 409, no a un 500.
- **El token dura exactamente 30 minutos** (`expires_in: 1800`). Es configurable con `PASSPORT_TOKEN_TTL_MINUTES`.
- **El login no revela qué emails existen.** Un email inexistente y un password incorrecto responden el mismo 401 con el mismo mensaje.
- **La auditoría envuelve a la autenticación.** Laravel ejecuta el middleware `auth:api` antes que los demás. Si la auditoría quedara detrás, los requests sin token (401) se cortarían antes de registrarse. Por eso se le da prioridad en [bootstrap/app.php](bootstrap/app.php).

---

## Auditoría de interacciones

[AuditRequestMiddleware](app/Http/Middleware/AuditRequestMiddleware.php) se aplica a todas las rutas `/api/*`. Después de generar la respuesta llama al caso de uso `RegisterInteractionUseCase`, que guarda el registro en la tabla `interaction_logs` a través del puerto `InteractionLogRepositoryInterface`.

| Columna | Contenido |
|---|---|
| `service` | Nombre de la ruta: `auth.login`, `gifs.search`, `gifs.show`, `favorites.store` |
| `method`, `path` | Método HTTP y ruta |
| `request_body` | Cuerpo de la petición (en los GET, los parámetros de la URL) |
| `response_body` | Cuerpo de la respuesta |
| `http_status` | Código HTTP, también de los errores (401, 422, 502...) |
| `ip` | IP de origen |
| `user_id` | Usuario autenticado (`NULL` si no lo estaba) |
| `created_at` | Fecha y hora |

- `password` y `access_token` se guardan como `"***"`, tanto en la petición como en la respuesta.
- Si guardar el registro falla, la respuesta al cliente no se ve afectada. El error queda en el log de Laravel.
- En Docker local, la IP registrada es la del gateway de la red de Docker (por ejemplo `172.22.0.1`), no la de tu máquina. Detrás de un proxy o un balanceador en producción hay que configurar [TrustProxies](https://laravel.com/docs/12.x/requests#configuring-trusted-proxies) para registrar la IP real del cliente.

Para ver los últimos registros:

```bash
docker compose exec db mysql -uphptest -pphptest phptest \
  -e "SELECT id, user_id, service, http_status, ip, created_at FROM interaction_logs ORDER BY id DESC LIMIT 20"
```

---

## Tests

```bash
docker compose exec app php artisan test
```

```
Tests:    30 passed
```

Los tests usan SQLite en memoria, así que no tocan la base MySQL. GIPHY se simula con `Http::fake()`: ningún test llama a la API real ni necesita la API key.

| Tipo | Archivos | Qué prueban |
|---|---|---|
| Unitarios (13) | `tests/Unit/*UseCaseTest.php`, `GiphyResponseMapperTest.php` | Casos de uso con los puertos reemplazados por fakes escritos a mano. Son PHP puro, sin Laravel ni base de datos. |
| Integración (17) | `tests/Feature/*EndpointTest.php`, `InteractionLogTest.php` | Cada endpoint de punta a punta: HTTP, validación, caso de uso, base de datos y GIPHY simulado. Cubren todos los códigos HTTP de la tabla, incluido el 502. |

Formato del código (Laravel Pint):

```bash
docker compose exec app vendor/bin/pint --test
```

---

## Postman

- [docs/postman_collection.json](docs/postman_collection.json): la colección, con 12 requests.
- [docs/postman_environment.json](docs/postman_environment.json): el environment.

Pasos:

1. En Postman, **Import** de los dos archivos.
2. Seleccionar el environment **Challenge PHP Hexagonal (local)**. Si `APP_PORT` no es 8000, cambiar `base_url`.
3. Ejecutar **Auth → Login**. Su script guarda `access_token` y `access_token_expires_at` en el environment.
4. El resto de los requests usan ese token automáticamente: la colección tiene la autenticación Bearer configurada a nivel colección.
5. **GIFs → Buscar GIFs** guarda el primer ID encontrado en `gif_id`, que usan *Buscar GIF por ID* y *Guardar GIF favorito*.

La carpeta **Errores** tiene un request por cada código de error (401, 403, 404, 409 y 422). Cada request tiene tests que verifican el código HTTP, así que la colección completa se puede correr con el **Collection Runner**. Al correrla por segunda vez, *Guardar GIF favorito* responde 409, porque ese GIF ya quedó guardado.

---

## Diagramas UML

Están en [docs/](docs/) en dos formatos: **PlantUML** (`.puml`) y **Mermaid** (`.mmd`). Los de Mermaid se incluyen abajo, y GitHub los dibuja directamente.

| Diagrama | PlantUML | Mermaid |
|---|---|---|
| Casos de uso | [use-case-diagram.puml](docs/use-case-diagram.puml) | [use-case-diagram.mmd](docs/use-case-diagram.mmd) |
| Secuencia (los 4 casos de uso + auditoría) | [sequence-diagram.puml](docs/sequence-diagram.puml) | [sequence-diagram.mmd](docs/sequence-diagram.mmd) |
| Entidad-Relación (DER) | [der.puml](docs/der.puml) | [der.mmd](docs/der.mmd) |

### Casos de uso

```mermaid
flowchart LR
    User(["Usuario<br/>(cliente de la API)"])
    Giphy(["GIPHY API<br/>«sistema externo»"])

    subgraph API["API REST (Laravel 12 - Hexagonal + DDD)"]
        UC1(["Login<br/>(email + password)"])
        UC2(["Buscar GIFs<br/>(query, limit, offset)"])
        UC3(["Buscar GIF por ID<br/>(id)"])
        UC4(["Guardar GIF favorito<br/>(gif_id, alias, user_id)"])
        UC5(["Validar token OAuth2<br/>(Bearer)"])
        UC6(["Registrar interacción<br/>(auditoría)"])
    end

    User --> UC1
    User --> UC2
    User --> UC3
    User --> UC4

    UC2 --- Giphy
    UC3 --- Giphy
    UC4 --- Giphy

    UC2 -. "«include»" .-> UC5
    UC3 -. "«include»" .-> UC5
    UC4 -. "«include»" .-> UC5

    UC1 -. "«include»" .-> UC6
    UC2 -. "«include»" .-> UC6
    UC3 -. "«include»" .-> UC6
    UC4 -. "«include»" .-> UC6

    N1>"Token OAuth2 (Passport) que vence a los 30 minutos.<br/>401 si las credenciales son incorrectas."]
    N2>"403 si user_id no es el usuario autenticado.<br/>409 si ya es favorito. 404 si el GIF no existe."]
    N3>"Se registra cada request, también los errores:<br/>servicio, cuerpo de petición y respuesta, código HTTP,<br/>IP y usuario. password y access_token se ocultan."]
    N4>"Si GIPHY falla, la API responde 502."]

    UC1 -.- N1
    UC4 -.- N2
    UC6 -.- N3
    Giphy -.- N4

    classDef actor fill:#fde68a,stroke:#b45309,color:#1f2937
    classDef external fill:#e0e7ff,stroke:#4338ca,color:#1f2937
    classDef system fill:#ede9fe,stroke:#6d28d9,color:#1f2937
    classDef note fill:#fef9c3,stroke:#ca8a04,color:#1f2937
    class User actor
    class Giphy external
    class UC5,UC6 system
    class N1,N2,N3,N4 note
```

### Secuencia

Cada request entra por `AuditRequestMiddleware`, que lo registra al final (bloque 5).

```mermaid
sequenceDiagram
    autonumber
    actor Client as Cliente

    box rgb(232,240,254) Entrada HTTP (app/)
        participant AM as AuditRequestMiddleware
        participant AUTH as Autenticación (Passport)
        participant C as Controller + FormRequest
    end
    box rgb(232,245,233) Aplicación (src/Application)
        participant UC as Caso de uso
    end
    box rgb(255,243,224) Infraestructura (src/Infrastructure)
        participant R as Repositorios Eloquent
        participant TI as PassportTokenIssuer
        participant GH as GiphyHttpGifRepository
    end
    participant DB as MySQL
    participant GIPHY as GIPHY API

    rect rgb(248,250,255)
    Note over Client,GIPHY: 1. Login (ruta pública)
    Client->>AM: POST /api/auth/login {email, password}
    AM->>C: ruta pública, sin token
    Note over C: LoginRequest valida email y password (422)
    C->>UC: LoginUseCase.execute(LoginCommand)
    UC->>R: findByEmail(Email)
    R->>DB: SELECT users
    DB-->>R: fila o nada
    R-->>UC: User o null
    UC->>UC: PasswordHasherInterface.check() (Bcrypt)
    alt credenciales correctas
        UC->>TI: issueFor(User)
        TI->>DB: INSERT oauth_access_tokens (vence en 30 min)
        TI-->>UC: IssuedToken
        UC-->>C: IssuedToken
        C-->>AM: 200 {access_token, token_type, expires_in 1800, expires_at}
    else usuario inexistente o password incorrecto
        UC-->>C: InvalidCredentialsException
        C-->>AM: 401 (mismo mensaje en ambos casos)
    end
    AM->>AM: registra la interacción (bloque 5)
    AM-->>Client: 200 / 401 / 422
    end

    rect rgb(247,255,248)
    Note over Client,GIPHY: 2. Buscar GIFs
    Client->>AM: GET /api/gifs?query=cats&limit=10&offset=0 (Bearer)
    AM->>AUTH: valida el token
    alt sin token, inválido o vencido
        AUTH-->>AM: 401
    else token válido
        AUTH->>C: request autenticado
        Note over C: SearchGifsRequest: query 1-50, limit 1-50, offset 0-4999 (422)
        C->>UC: SearchGifsUseCase.execute(SearchGifsQuery)
        UC->>GH: search(query, Pagination)
        GH->>GIPHY: GET /v1/gifs/search?q=cats&limit=10&offset=0
        alt GIPHY responde 200
            GIPHY-->>GH: JSON
            GH-->>UC: GifSearchResult (GiphyResponseMapper)
            UC-->>C: GifSearchResult
            C-->>AM: 200 {data, meta}
        else 5xx o timeout (1 reintento), o 4xx
            GH-->>UC: GifProviderUnavailableException
            UC-->>C: excepción
            C-->>AM: 502
        end
    end
    AM->>AM: registra la interacción (bloque 5)
    AM-->>Client: 200 / 401 / 422 / 502
    end

    rect rgb(255,252,245)
    Note over Client,GIPHY: 3. Buscar GIF por ID
    Client->>AM: GET /api/gifs/{id} (Bearer)
    AM->>AUTH: valida el token (401 si falla, como en 2)
    AUTH->>C: request autenticado
    Note over C: GetGifByIdRequest: id alfanumérico (422)
    C->>UC: GetGifByIdUseCase.execute(id)
    UC->>GH: findById(GifId)
    GH->>GIPHY: GET /v1/gifs/{id}
    alt el GIF existe
        GIPHY-->>GH: 200 JSON
        GH-->>UC: Gif
        UC-->>C: Gif
        C-->>AM: 200 {data}
    else el GIF no existe
        GIPHY-->>GH: 404
        GH-->>UC: null
        UC-->>C: GifNotFoundException
        C-->>AM: 404
    else GIPHY falla
        GH-->>UC: GifProviderUnavailableException
        UC-->>C: excepción
        C-->>AM: 502
    end
    AM->>AM: registra la interacción (bloque 5)
    AM-->>Client: 200 / 401 / 404 / 422 / 502
    end

    rect rgb(255,247,250)
    Note over Client,GIPHY: 4. Guardar GIF favorito
    Client->>AM: POST /api/favorites {gif_id, alias, user_id} (Bearer)
    AM->>AUTH: valida el token (401 si falla, como en 2)
    AUTH->>C: request autenticado
    Note over C: SaveFavoriteRequest: 3 campos obligatorios, gif_id alfanumérico (422)
    C->>UC: SaveFavoriteGifUseCase.execute(SaveFavoriteCommand)
    alt user_id distinto del usuario autenticado
        UC-->>C: FavoriteOwnershipException
        C-->>AM: 403
    else user_id es el usuario autenticado
        UC->>R: existsFor(UserId, GifId)
        R->>DB: SELECT favorite_gifs
        DB-->>R: existe o no
        alt ya es favorito
            UC-->>C: FavoriteAlreadyExistsException
            C-->>AM: 409
        else no es favorito
            UC->>GH: findById(GifId)
            GH->>GIPHY: GET /v1/gifs/{id}
            alt el GIF no existe
                GIPHY-->>GH: 404
                GH-->>UC: null
                UC-->>C: GifNotFoundException
                C-->>AM: 404
            else el GIF existe
                GIPHY-->>GH: 200 JSON
                GH-->>UC: Gif
                UC->>R: save(FavoriteGif)
                R->>DB: INSERT favorite_gifs (UNIQUE user_id + gif_id, 409 si se duplica)
                R-->>UC: FavoriteGif (con id y created_at)
                UC-->>C: FavoriteGif
                C-->>AM: 201 {data}
            end
        end
    end
    AM->>AM: registra la interacción (bloque 5)
    AM-->>Client: 201 / 401 / 403 / 404 / 409 / 422 / 502
    end

    rect rgb(250,245,255)
    Note over Client,GIPHY: 5. Registrar interacción (en todos los requests)
    Note over AM: Corre después de generar la respuesta, por eso también registra los errores
    AM->>AM: oculta password y access_token ("***")
    AM->>UC: RegisterInteractionUseCase.execute(RegisterInteractionCommand)
    UC->>R: save(InteractionLog)
    R->>DB: INSERT interaction_logs (servicio, bodies, código HTTP, IP, usuario)
    Note over AM: Si falla, se reporta en el log y la respuesta al cliente sale igual
    end
```

### Entidad-Relación (DER)

Incluye las tablas propias, `users` y las dos tablas principales de Passport (clientes y tokens). No se dibujan las tablas estándar de Laravel que la API no usa (cache, jobs, sessions, password_reset_tokens) ni las auxiliares de Passport.

```mermaid
erDiagram
    users ||--o{ favorite_gifs : "guarda"
    users |o--o{ interaction_logs : "realiza (user_id nullable)"
    users |o--o{ oauth_access_tokens : "tiene"
    oauth_clients ||--o{ oauth_access_tokens : "emite"

    users {
        BIGINT id PK
        VARCHAR name
        VARCHAR email UK
        TIMESTAMP email_verified_at
        VARCHAR password "hash bcrypt"
        VARCHAR remember_token
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    favorite_gifs {
        BIGINT id PK
        BIGINT user_id FK "UNIQUE (user_id, gif_id)"
        VARCHAR gif_id "ID de GIPHY, max 64"
        VARCHAR alias "max 100"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    interaction_logs {
        BIGINT id PK
        BIGINT user_id FK "nullable"
        VARCHAR service "nombre de la ruta, ej. gifs.search"
        VARCHAR method "max 10"
        VARCHAR path
        JSON request_body "password oculto"
        JSON response_body "access_token oculto"
        SMALLINT http_status
        VARCHAR ip "max 45, IPv6"
        TIMESTAMP created_at
    }

    oauth_access_tokens {
        VARCHAR id PK
        BIGINT user_id "nullable"
        BIGINT client_id
        VARCHAR name
        TEXT scopes
        BOOLEAN revoked
        TIMESTAMP created_at
        TIMESTAMP updated_at
        DATETIME expires_at "30 minutos"
    }

    oauth_clients {
        BIGINT id PK
        BIGINT user_id "nullable"
        VARCHAR name
        VARCHAR secret
        VARCHAR provider
        TEXT redirect
        BOOLEAN personal_access_client
        BOOLEAN password_client
        BOOLEAN revoked
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
```

- `favorite_gifs.gif_id` es el ID de GIPHY: apunta a un sistema externo, por eso no es una clave foránea.
- Si se borra un usuario, se borran sus favoritos, y sus registros de auditoría se conservan con `user_id` en `NULL`.
- Passport no crea claves foráneas: las relaciones de las tablas `oauth_*` son lógicas.

---

## Comandos útiles

```bash
# Logs de los contenedores
docker compose logs -f app
docker compose logs -f nginx

# Log de Laravel
docker compose exec app tail -f storage/logs/laravel.log

# Consola dentro del contenedor de la app
docker compose exec app bash

# Recrear la base desde cero (borra todos los datos)
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan passport:client --personal --name="API Personal Access Client"

# Detener los contenedores
docker compose down

# Detener y borrar también el volumen de MySQL
docker compose down -v
```
