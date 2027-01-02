# Architecture

Pixel Home is a classic server-rendered Laravel application: Blade views, controllers, Eloquent models. The
only machine-facing part is the push endpoint that Shelly devices call.

## Domain model

| Model | Table | Purpose |
|---|---|---|
| `Device` | `devices` | A physical Shelly device. Has a secret `code` used to authorize its pushes, an `active` flag and soft deletes. |
| `Sensor` | `sensors` | A kind of measurement (temperature, humidity, ...) with `unit`, `unit_symbol` and an `active` flag. |
| `Point` | `points` | One reading: `value` and `added_on`, belonging to a device and a sensor. No `created_at`/`updated_at`; `added_on` is an immutable datetime. |
| `User` | `users` | A person who can log in. Has a `timezone` column (default `Europe/Lisbon`) used to display times. |

Devices and sensors are linked many-to-many through the `device_sensor` pivot table. The pivot also stores
`chart_type` (default `LineSeries`), the [amCharts 5](https://www.amcharts.com/docs/v5/) series type used to
draw that device and sensor pair on the graph page.

```
User            Device ──< Point >── Sensor
                  │                    │
                  └──── device_sensor ─┘   (chart_type)
```

## Routes

Defined in `routes/web.php`; the authentication routes (Laravel Breeze) are in `routes/auth.php`.

| Route | Controller | Auth | Description |
|---|---|---|---|
| `GET /point/push/{deviceId}/{sensorId}?value=X` | `PointController@push` | none | Receives a reading from a device, see [Device integration](device-integration.md) |
| `GET /point/push/{code}/{deviceId}/{sensorId}?value=X` | `PointController@pushLegacy` | none | Deprecated code-in-URL form, see [migration](device-integration.md#migrating-from-the-code-in-url-form) |
| `GET /dashboard` | `DashboardController` | yes | Landing page after login (`/` redirects here) |
| `GET /graph/show` | `GraphController@show` | yes | Graph for a device, sensor and date range |
| `/device/...` | `DeviceController` | yes | List, create, edit, delete devices and detach sensors |
| `/sensor/...` | `SensorController` | yes | List, create, edit, delete sensors |
| `GET /data-points/list` | `PointController@index` | yes | Paginated raw readings with device / sensor filters |
| `/login`, `/logout` | `Auth\*` | guest / yes | Breeze authentication |
| `/register`, `/forgot-password`, `/reset-password/...` | `Auth\*` | guest | Only available when registration is enabled, otherwise 404 |

Registration is **disabled by default**. While `REGISTRATION_ENABLED` is not `true`, the register routes and the
password-reset routes (`/forgot-password`, `/reset-password/...`) return a 404 through the
`EnsureRegistrationIsEnabled` middleware (`registration.enabled`), so users can't reset a password either; see
[configuration](configuration.md#registration). You can also restrict who can reach the site at all, see
[access restriction](configuration.md#access-restriction).

## Request flow

1. Every request goes through the global middleware in `app/Http/Kernel.php`. `RestrictAccessByLocation` runs
   right after the maintenance-mode check and returns a 404 for visitors that are not allowed (when enabled).
2. Browser routes use the `web` middleware group (sessions, CSRF) and, behind login, the `auth` middleware.
3. The push endpoint has no session or user: the device code in the `X-Device-Code` header is the credential.

## Graph page

`GraphController` loads the points of the selected device and sensor between the start and end dates, computes
min / average / max in SQL, converts each `added_on` to the logged-in user's timezone and hands the data and the
pivot `chart_type` to the view, which draws it with amCharts.

## Frontend

Blade views live in `resources/views` (`partials/device`, `partials/sensor`, `partials/point`,
`partials/graph`). The AdminLTE, jQuery, Bootstrap and FontAwesome files are vendored in `resources/css`,
`resources/js` and `resources/plugins` and copied to `public/` by `tools/build-assets.php`. See
[Development](development.md#frontend-assets).

## Services

`App\Services\IpCountryLookup` resolves an IP address to a country through [ip-api.com](https://ip-api.com/docs/api:json)
and caches the result. It is only used by the access restriction middleware.
