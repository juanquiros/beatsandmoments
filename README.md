# Beats and Moments

Landing con panel de administración. Symfony 7.4, PHP 8.3 y MariaDB 10.11.

## Desarrollo

```sh
docker compose up -d
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:load-landing-content
php bin/console app:create-admin tu@correo.com
```

`DATABASE_URL` y `APP_SECRET` se definen en `.env.local`.

## Tests

Necesitan MariaDB. Usan una base aparte, terminada en `_test`, que se borra y se crea en cada corrida.

```sh
php bin/phpunit
```

## Producción

```sh
cp .env.prod.example .env.prod.local   # completar los valores
docker compose -f compose.prod.yaml --env-file .env.prod.local up -d --build
docker exec -it -u www-data beatsandmoments-app php bin/console app:create-admin tu@correo.com
docker exec -u www-data beatsandmoments-app php bin/console app:load-landing-content
```

Las migraciones corren al arrancar. En Nginx Proxy Manager el destino es `http://beatsandmoments-app:80`,
con certificado y "Force SSL". Hay que respaldar los volúmenes `beatsandmoments_db` y `beatsandmoments_uploads`.

### Recuperar la base del servidor anterior

Ese respaldo no tiene historial de migraciones. Antes del primer arranque de `app`:

```sh
docker compose -f compose.prod.yaml --env-file .env.prod.local up -d db
docker exec -i beatsandmoments-db sh -c 'mariadb -u beatsandmoments -p"$MARIADB_PASSWORD" beatsandmoments' < respaldo.sql
docker compose -f compose.prod.yaml --env-file .env.prod.local run --rm app php bin/console doctrine:migrations:version --add --no-interaction --range-from='DoctrineMigrations\Version20250211120000' --range-to='DoctrineMigrations\Version20250322120000'
```

Después hay que cambiar la contraseña de todos los usuarios con `app:create-admin`, porque aquel servidor estuvo comprometido.
De `public/uploads` se copian solo imágenes.
