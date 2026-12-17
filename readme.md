# app-php

PHP 8.3 + Nginx + PostgreSQL 18 的 Docker 项目。页面由 Twig 渲染，路由使用 FastRoute。源码和 Nginx 配置在构建时打进镜像，运行时不挂载代码目录。

## 服务

| 服务 | 容器名 | 说明 |
| --- | --- | --- |
| `app_php` | `app-php` | PHP-FPM，镜像 `lincenying/app-php` |
| `nginx_php` | `nginx-php` | Nginx，宿主机 `8084` 映射容器 `80` |
| `postgres` | `postgres-db-php` | PostgreSQL 18，宿主机 `127.0.0.1:5432` |

访问：<http://localhost:8084>

## 配置

[`.env`](.env) 提供镜像标签，会提交到仓库：

```bash
TAG=1.26.1217
```

数据库路径和账号放在 [`.env.local`](.env.local)（已加入 `.gitignore`）。Compose 默认只读取 `.env`，启动时需要同时指定这两个文件。

```bash
POSTGRES_DIR=/path/to/postgresql/data
POSTGRES_HOST=postgres
POSTGRES_PORT=5432
POSTGRES_USER=postgres
POSTGRES_PASSWORD=这是数据库密码
POSTGRES_DB=mmfblog_v2
QINIU_ACCESS_KEY=七牛AccessKey
QINIU_SECRET_KEY=七牛SecretKey
UPLOAD_TOKEN=本地上传接口的token
```

`POSTGRES_DIR` 会挂载到容器的 `/var/lib/postgresql`（PostgreSQL 18 镜像的数据目录）。未设置时使用项目下的 `./data/postgres`。请写绝对路径，`~` 不会被 Compose 展开。这个目录如果已经由另一套 Compose 里的 PostgreSQL 占用，先停掉那个容器，不能同时挂载同一份数据。

PHP 连接数据库时优先读环境变量 `DB_HOST`、`DB_PORT`、`DB_DATABASE`、`DB_USERNAME`、`DB_PASSWORD`（在 `docker-compose.yml` 里与上面的 Postgres 变量对应，容器内端口固定为 `5432`）。没有环境变量时，回退到 [`app/inc/settings.ini.php`](app/inc/settings.ini.php)。

七牛上传读 `QINIU_ACCESS_KEY`、`QINIU_SECRET_KEY`，同样由 `docker-compose.yml` 从 `.env.local` 注入。这两个值不要写进 PHP 源码。存储空间和访问域名可用 `QINIU_BUCKET`、`QINIU_DOMAIN` 覆盖，默认是 `default` 和 `http://cdn.mmxiaowu.com`。

`/api/upload` 和 `/api/qiniu` 都会把请求里的 `token`（或 `Authorization: Bearer`）和 `UPLOAD_TOKEN` 比较，不一致则拒绝上传。两个接口都只接受 jpg、png、gif、webp，单文件最大 5MB。`APP_DEBUG=1` 时才把详细错误返回给浏览器。

改端口、域名或 HTTPS 时编辑 [`nginx/conf.d/php.conf`](nginx/conf.d/php.conf)。站点根目录是容器内的 `/home/web/app-php/`。改完需要重新构建 Nginx 镜像。

使用外部数据库时，删掉 `docker-compose.yml` 里的 `postgres`，以及 `app_php` 的 `depends_on`，再把 `DB_HOST` 等改成外部地址。

## 启动

基础镜像拉不下来时，可以先换国内源再打标签：

```bash
docker pull swr.cn-north-4.myhuaweicloud.com/ddn-k8s/docker.io/php:8.3.36-fpm
docker tag swr.cn-north-4.myhuaweicloud.com/ddn-k8s/docker.io/php:8.3.36-fpm php:8.3-fpm
docker rmi swr.cn-north-4.myhuaweicloud.com/ddn-k8s/docker.io/php:8.3.36-fpm
```

构建并启动：

```bash
docker compose --env-file .env --env-file .env.local build
docker compose --env-file .env --env-file .env.local up -d
```

PHP 依赖在构建 `app-php` 镜像时执行 `composer install`，不需要再进容器安装。

数据目录第一次初始化时，会自动执行 [`app/postgres.sql`](app/postgres.sql)，只建空的 `archive` 表。已有数据目录不会再执行。需要导入备份时：

```bash
docker exec -i postgres-db-php psql -U postgres -d mmfblog_v2 < backup.sql
```

常用命令：

```bash
docker exec -it app-php sh
docker exec -it postgres-db-php sh
docker compose --env-file .env --env-file .env.local logs -f
docker compose --env-file .env --env-file .env.local down
```

修改 PHP、静态文件或 Nginx 配置后重新构建对应镜像再启动。代码不会通过 volume 热更新。

## 路由

页面路由在 [`app/index.php`](app/index.php)：

- `/` 首页
- `/detail/{id}`、`/detail/{id}/{page}` 文章详情
- `/archive` 归档、`/about` 关于
- `/api/article/list`、`/api/article/lists`、`/api/article/detail`
- `POST /api/upload`、`/api/qiniu`
