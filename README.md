# Daybook

A news site with articles, pictures, video, comments, likes, groups and ads. Made by Beyondchat Team.

<!-- github -->
![Front page](screenshots/front.png)

![Article](screenshots/article.png)

![Writing an article](screenshots/writing.png)

![Phone](screenshots/phone.png)

Download the zip from [Releases](https://github.com/BobBobsona13/daybook-news-site/releases).

<!-- /github -->
Needs PHP 8.1 or newer with pdo_mysql, mbstring and gd, and MySQL 8 or MariaDB 10.6.

## Install

1. Create an empty database.
2. Upload everything inside `upload` to your site.
3. Open your site and fill in the form.

## Update

1. Back up your database and the `media` folder.
2. Upload everything inside `upload` over the old files.
3. Open your site.

## Licence

GPL-2.0, see `LICENSE`. The fonts have their own licence (OFL), next to them in `assets/fonts`.

## nginx

```
location / { try_files $uri /index.php?$query_string; }
location ~ ^/(app|data)/ { deny all; }
location ~ ^/config\.php { deny all; }
location ~ ^/media/.*\.php$ { deny all; }
```
