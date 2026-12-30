# Deployment

Install without the development packages, point the web server at `public/`, and switch the environment to production.

## 1. Install

```bash
composer install --no-dev -o
```

`composer.lock` is ignored by git in a new project. Remove that line from `.gitignore` and commit the file, so that the server gets the same versions you tested.

## 2. Configure

Write a `.env` on the server. It is not part of the code, so never copy your own over:

```ini
ENVIRONMENT  =  production
DB_ENGINE    =  mysql
DB_APP       =  true
DB_HOST      =  127.0.0.1
DB_USER      =  tasks_app
DB_PASSWORD  =  a-long-random-password
DB_DATABASE  =  tasks_api
DB_CHARSET   =  utf8mb4
DB_SSL       =  false
```

Give the app its own database account, with rights on its own database only. The web server's user must be able to write to `logs/` and `cache/`.

## 3. Point the web server at public/

> [!WARNING]
> The document root must be `public/`, never the project's folder. One level too high puts `.env` and your code on the internet.

### Apache

`public/.htaccess` already sends every URL to `index.php`. It needs `mod_rewrite`, `mod_headers` and `AllowOverride All`:

```apache
<VirtualHost *:80>
    ServerName api.example.com
    DocumentRoot /var/www/tasks-api/public
    <Directory /var/www/tasks-api/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Remove the three `ErrorDocument` lines from that `.htaccess`. They point at a placeholder domain.

### nginx

```nginx
server {
    listen 80;
    server_name api.example.com;
    root /var/www/tasks-api/public;
    index index.php;

    location / {
        try_files $uri /index.php$is_args$args;
    }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
    }
}
```

Change the socket to your PHP version. Serve the API over HTTPS, and set the [cookie options](sessions-and-access.md) if it uses sessions.

## 4. Build the tables

```bash
php zlight build:schema tasks
```

A new database knows no schemas, so build each one by name.

## 5. Check it

```bash
curl -i https://api.example.com/api/nope
curl -i https://api.example.com/.env
```

Both must answer the JSON 404. If the first is an HTML page, the rewrite is not working. If the second shows your settings, stop the server and fix the document root.

## Update the framework

```bash
composer update vilshub/zionlight-core
```

It gets the newest version that fits the one you have, and changes none of your files. Try it on your own machine and run your [tests](testing.md) before you update the server.

To give the server exactly the version you tested, take `composer.lock` out of `.gitignore`, commit it, and run `composer install` there.

Composer leaves out a new major version, since it can need changes in your project. To take it, read the upgrade notes in the [release notes](../../changelog.md), raise the number in `composer.json` and run the command again.

A project made before version 2.0.0 has the framework among its own files. The [release notes](../../changelog.md) say how to move it over once.
