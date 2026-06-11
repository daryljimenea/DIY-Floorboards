---
name: Project Overview
description: DIYfloorboards2 local WordPress/Docker setup — ports, DB credentials, table prefix, theme
type: project
originSessionId: d5d61a96-b06a-4b75-928d-18ad787c4177
---
WordPress site for DIY Floorboards Online Australia running in Docker (restored from staging backup 2026-04-28).

- **WordPress:** http://localhost:8083
- **docker-compose.yml:** `/Users/daryljimenea/Documents/Projects/WEB PROJECTS/QUEENIE/DIYfloorboards2/docker-compose.yml`
- **DB name:** `wordpress` | user: `wordpress` | password: `wordpress` | root: `rootpassword`
- **DB table prefix:** `lzv_` (not the default `wp_`)
- **Active theme:** `woodmart-child` (child of Woodmart)
- **Child theme path:** `wp-content/themes/woodmart-child/`
- **ACF version:** 6.8.0 (free), plugin slug `advanced-custom-fields`
- **WooCommerce:** installed and active
- **Backup source:** `staging.diyfloorboards.com.au` (UpdraftPlus backup 2026-04-28)
- **wp-content/** is mounted as a local volume — edits to files are live immediately

**Why:** Local dev environment restored from a staging backup of the live site.
**How to apply:** Always use `lzv_` prefix for raw DB queries. Restart container after changing docker-compose.yml env vars.
