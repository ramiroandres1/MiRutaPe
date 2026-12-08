# Mi Ruta Pe · MVP

Prototipo (producto mínimo viable) de una app web de transporte público para Lima. El pasajero ve dónde viene su bus, cuánto falta, qué tan lleno va y paga el pasaje con QR. El chofer maneja su ruta, ve quién espera en cada paradero y cobra con QR. El dueño o el administrador ve lo recaudado y la flota en vivo.

> **Modo demostración:** el GPS de los buses es simulado y los pagos (Yape, Plin, tarjeta y transferencia) no cobran dinero real. No hay ninguna pasarela conectada.

## Qué incluye

| Rol | Pantallas |
|---|---|
| **Pasajero** | Mapa con los buses en vivo y el tiempo de llegada a su paradero · aviso «Estoy esperando» · detalle de la ruta con la hora en cada paradero · planificador de viaje · pestaña **Pagar** con saldo, QR, recargas con los 4 métodos e historial · favoritos · después de pagar, la pregunta de qué tan lleno va el bus (5 niveles) |
| **Chofer** | Iniciar y cerrar ruta · siguiente parada con distancia y minutos · pasajeros esperando por paradero · confirmar recogida · cobrar con QR (cámara o código) · pasajeros a bordo (pagos menos bajadas) |
| **Dueño** | Recaudado hoy, pasajeros y viajes · mapa con sus buses en vivo · recaudación de 7 días · liquidación por vehículo (70 % dueño / 30 % chofer) |
| **Administrador** | Todo lo del dueño para toda la flota · recargas por método · alta de vehículos y choferes · rutas y paraderos · pagos con filtros |

**Ocupación del bus:** la reportan los pasajeros que pagaron en ese viaje. El mapa muestra el nivel más votado en los últimos 15 minutos (si hay empate, el más alto) y cuántos pasajeros lo reportaron.

## Tecnología

- PHP 8.2+ con **Laravel 12**, vistas Blade y CSS propio (no hace falta `npm`)
- MySQL o MariaDB (probado con el MariaDB de XAMPP)
- Mapas con **Leaflet** y **OpenStreetMap**; QR con `qrcodejs` y lector con `html5-qrcode` (se cargan por CDN, así que la demo necesita internet)
- Se puede instalar en el celular como app web (manifest PWA)

## Cómo levantarlo (XAMPP)

1. Inicia **MySQL** en el panel de XAMPP.
2. En la carpeta del proyecto:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

3. Crea la base de datos `miruta_pe` (en phpMyAdmin o con `mysql -u root -e "CREATE DATABASE miruta_pe"`).
4. Carga las tablas y los datos de prueba:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

5. Abre <http://127.0.0.1:8000>.

Para probarlo desde el celular en la misma red Wi-Fi: `php artisan serve --host=0.0.0.0` y entra con la IP de tu PC. La cámara para leer el QR solo funciona con HTTPS o en `localhost`; sin eso, el chofer puede escribir el código que aparece debajo del QR.

## Publicar la demo en Render (gratis)

El repositorio trae un `Dockerfile` y un `render.yaml`. En el hosting la app usa SQLite dentro del contenedor y carga los datos de prueba cada vez que arranca, así que no hace falta una base de datos aparte.

1. Crea una cuenta en <https://render.com> (se puede entrar con GitHub).
2. **New → Blueprint**, elige este repositorio y confirma. Render lee `render.yaml` y construye la imagen (tarda unos minutos).
3. Al terminar, la app queda en `https://miruta-pe-xxxx.onrender.com`.

En el plan gratuito el servicio se duerme tras 15 minutos sin visitas y tarda alrededor de un minuto en despertar. Al despertar, los datos vuelven a los de prueba.

## Cuentas de prueba

En la pantalla de inicio de sesión hay botones de **entrada rápida** (solo con `APP_DEMO=true`). Todas usan la contraseña `demo1234`:

| Rol | Correo |
|---|---|
| Pasajero | `pasajero@miruta.pe` (Lucía, con S/ 15.50 de saldo) |
| Chofer | `chofer@miruta.pe` (Carlos, bus ABC-123 de la ruta 24A) |
| Dueño | `dueno@miruta.pe` (Jorge, 3 vehículos) |
| Administrador | `admin@miruta.pe` |

## Guion para la demo

1. **Pasajero:** mira el bus que se acerca a Av. Javier Prado y toca «Estoy esperando aquí».
2. **Chofer** (otra ventana o en incógnito): «Iniciar ruta», revisa los pasajeros que esperan, «Confirmar recogida» y «Cobrar con QR». El botón «Demo: simular el QR de Lucía» cobra sin usar la cámara.
3. **Pasajero:** aparece «Pasaje pagado» con la pregunta de qué tan lleno va el bus.
4. **Pagar → Recargar:** prueba los 4 métodos. La tarjeta que termina en `0002` simula un rechazo.
5. **Dueño o administrador:** revisa la recaudación, la liquidación y los buses en el mapa.

## Simplificaciones respecto al diseño final

| En el MVP | En la versión final (Informe 2) |
|---|---|
| GPS simulado según el tiempo transcurrido | GPS real desde el celular del chofer |
| Consultas cada 4–5 s | Laravel Reverb y Echo |
| Llegada = distancia ÷ velocidad promedio | Modelo propio con scikit-learn |
| Pagos simulados | Pasarela real (por decidir) |
| Recorrido guardado como JSON | `LINESTRING` con SRID 4326 |
| 7 rutas de ejemplo: Centro–Miraflores (24A), San Isidro–Monterrico (15), Miraflores–Chorrillos (73 y 18), Jesús María–Miraflores (9 y 40) y Callao–Aeropuerto (12C) | Ruta real del piloto |
