# Configuration

Settings come from the `.env` file (start from `.env.example`). Standard Laravel variables (`APP_*`, `LOG_*`,
`MAIL_*`, `SESSION_*`, ...) work as described in the [Laravel docs](https://laravel.com/docs/configuration);
the ones that matter for Pixel Home are below.

## Application and database

| Variable | Example | Notes |
|---|---|---|
| `APP_URL` | `https://pixel.example.com` | Public URL; used when generating links such as the push URLs |
| `APP_KEY` | | Generate with `artisan key:generate` |
| `APP_ENV`, `APP_DEBUG` | `production`, `false` | Never run production with `APP_DEBUG=true` |
| `DB_CONNECTION` | `mysql` | MySQL in development and production, `sqlite` in CI |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | | In Sail the host is `mysql` and the same values create the MySQL container |

User timezones are stored per user in the `users.timezone` column, not in `.env`.

## Registration

| Variable | Default | Description |
|---|---|---|
| `REGISTRATION_ENABLED` | `false` | When `false`, the register and password-reset routes return a 404 |

Registration is closed by default because a new account gets full access to every device, sensor and reading.
The same switch also closes the password-reset pages (`/forgot-password` and `/reset-password/...`), and the
"Register a new membership" link is hidden.

To create the first user, either set `REGISTRATION_ENABLED=true` just long enough to register (then set it back),
use `artisan db:seed` in development, or create the user from `artisan tinker`. The setting is read at runtime, so
re-run `artisan config:cache` after changing it if the configuration is cached.

## Mail

Password-reset emails need a sender: set `MAIL_FROM_ADDRESS` (and `MAIL_FROM_NAME`) to a real address.
`.env.example` ships `MAIL_FROM_ADDRESS=null`, which makes sending fail with "An email must have a From or a
Sender header". In development Sail sends mail to Mailhog (<http://localhost:8025>).

## Access restriction

An optional global middleware (`App\Http\Middleware\RestrictAccessByLocation`) that returns a plain **404** to
everyone who is not on the allowed lists. It covers the whole site, including the login pages and the device push
endpoint. The settings live in `config/access.php`.

| Variable | Default | Description |
|---|---|---|
| `ACCESS_RESTRICTION_ENABLED` | `false` | Master switch. When `false` the middleware does nothing. |
| `ACCESS_ALLOWED_IPS` | empty | Comma separated IPv4/IPv6 addresses or CIDR ranges that are always allowed |
| `ACCESS_ALLOWED_COUNTRIES` | empty | Comma separated ISO 3166-1 alpha-2 codes, for example `PT,ES` |
| `ACCESS_COUNTRY_CACHE_TTL` | `86400` | Seconds to cache the country found for an IP address |
| `ACCESS_LOOKUP_URL` | `http://ip-api.com/json` | Geolocation endpoint |

Example:

```dotenv
ACCESS_RESTRICTION_ENABLED=true
ACCESS_ALLOWED_IPS=203.0.113.10,198.51.100.0/24
ACCESS_ALLOWED_COUNTRIES=PT,ES
ACCESS_COUNTRY_CACHE_TTL=86400
```

How a request is decided:

1. Restriction disabled: allowed.
2. The client IP matches `ACCESS_ALLOWED_IPS`: allowed, without any lookup.
3. Otherwise, if `ACCESS_ALLOWED_COUNTRIES` is set, the country of the IP is looked up (or read from the cache)
   and the request is allowed when it is on the list.
4. Anything else: `404`.

Good to know:

- **Free plan limits.** The free ip-api.com plan is HTTP only (no HTTPS) and allows 45 requests per minute per
  server. Cached countries don't count against that limit.
- **Fail closed.** If the lookup fails or is rate limited the visitor gets a 404. Failures aren't cached, and IPs
  on `ACCESS_ALLOWED_IPS` keep working. Failures are logged as warnings.
- **Private addresses.** Private and reserved IPs (`127.0.0.1`, `192.168.x.x`, Docker's `172.x.x.x`) can't be
  geolocated and are denied without a lookup. List them in `ACCESS_ALLOWED_IPS` for local development.
- **Proxies.** The app has no trusted-proxy configuration, so it uses the connection's address. Behind a reverse
  proxy or load balancer every visitor would look like the proxy; configure trusted proxies first.
- **Caching.** The country is cached in the default cache store (`CACHE_DRIVER`), under `ip-country:{ip}`.
