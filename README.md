# Learning Database Sharding with Laravel, Docker, and MySQL

Welcome to the **Database Sharding** learning project! This repository demonstrates horizontal database sharding using multiple independent MySQL 8.4 instances running in Docker, coordinated by a Laravel 13 application.

---

## 1. What is Database Sharding? (ما هو تجزئة قواعد البيانات؟)

**Database Sharding** is a horizontal scaling technique where a large database is divided into smaller, faster, and more manageable parts called **shards**. Each shard is a completely independent database instance running on its own server or container, holding a specific subset of the overall data.

> **مفهوم التجزئة (Sharding) بالعربية:**
> تجزئة قواعد البيانات (Sharding) هي تقسيم قاعدة بيانات ضخمة أفقياً (Horizontal Partitioning) وتوزيعها على عدة خوادم أو حاويات مستقلة تماماً (Database Servers). كل خادم يُسمى "Shard" (شظية أو جزء)، ويحتوي على جزء من البيانات فقط. التطبيق (Laravel) يكون لديه "موجّه" (Router) يعرف أي سيرفر يحتوي على السجل المطلوب استناداً لمفتاح التجزئة (Sharding Key).

### Sharding vs. Table Partitioning (الفرق بين Sharding و Partitioning)

| Feature / الخاصية | Table Partitioning (التقسيم الداخلي) | Database Sharding (التجزئة الأفقية) |
| :--- | :--- | :--- |
| **Physical Scope** | Single database instance (خادم واحد) | Multiple independent servers/instances (عدة خوادم مستقلة) |
| **Resource Limits** | Bound by 1 CPU, 1 RAM, 1 Storage pool | Multiplies CPU, RAM, and I/O throughput linearly across servers |
| **Routing Layer** | Handled transparently by the database engine | Managed by the application layer (Laravel) or a proxy |
| **Failure Isolation** | If the server crashes, all data is down | If shard 1 fails, shards 0, 2, and 3 stay operational |
| **Complexity** | Low to moderate | High (Cross-shard queries, ID generation, distributed transactions) |

---

## 2. Architecture & Topology (المعمارية وطوبولوجيا النظام)

```mermaid
flowchart TD
    Client[Client / HTTP API / CLI] --> LaravelApp[Laravel 13 Application<br/>learn-sharding]
    
    subgraph RoutingLogic [Application Routing Layer]
        Router["ShardRouter Service<br/>(customer_id % 4)"]
    end
    
    LaravelApp --> Router
    
    subgraph DockerEnv [Docker Infrastructure: sharding_network]
        subgraph Shard0Container [Container: learn_sharding_mysql_shard_0]
            DB0[(MySQL 8.4<br/>shard_0_db<br/>Host: 3307 | Docker: 3306)]
            Vol0[(Volume: shard_0_data)]
            DB0 --- Vol0
        end

        subgraph Shard1Container [Container: learn_sharding_mysql_shard_1]
            DB1[(MySQL 8.4<br/>shard_1_db<br/>Host: 3308 | Docker: 3306)]
            Vol1[(Volume: shard_1_data)]
            DB1 --- Vol1
        end

        subgraph Shard2Container [Container: learn_sharding_mysql_shard_2]
            DB2[(MySQL 8.4<br/>shard_2_db<br/>Host: 3309 | Docker: 3306)]
            Vol2[(Volume: shard_2_data)]
            DB2 --- Vol2
        end

        subgraph Shard3Container [Container: learn_sharding_mysql_shard_3]
            DB3[(MySQL 8.4<br/>shard_3_db<br/>Host: 3310 | Docker: 3306)]
            Vol3[(Volume: shard_3_data)]
            DB3 --- Vol3
        end
    end

    Router -->|ID % 4 == 0| DB0
    Router -->|ID % 4 == 1| DB1
    Router -->|ID % 4 == 2| DB2
    Router -->|ID % 4 == 3| DB3
```

---

## 3. Container Networking vs. Localhost Port Mapping

A common point of confusion for backend developers is how networking works between Docker and the host operating system:

1. **Inside Docker (`sharding_network` Bridge):**
   - Containers communicate with each other using Docker's internal DNS.
   - Each MySQL container listens on the standard MySQL port `3306`.
   - Hostnames inside Docker are the service names: `shard_0:3306`, `shard_1:3306`, `shard_2:3306`, and `shard_3:3306`.
   
2. **From the Host Machine (Laragon / Windows CLI / GUI DB Clients):**
   - The host machine cannot reach internal Docker container IPs directly without exposed ports.
   - Since Laragon already occupies port `3306` on your Windows host machine, each container maps its internal port `3306` to a unique host port:
     - `shard_0`: `127.0.0.1:3307`
     - `shard_1`: `127.0.0.1:3308`
     - `shard_2`: `127.0.0.1:3309`
     - `shard_3`: `127.0.0.1:3310`

> **توضيح بالعربية:**
> عندما يعمل كود Laravel على جهازك مباشرة (عبر Laragon أو PHP CLI)، فإنه يتصل عبر `127.0.0.1` والمنافذ المعينة (3307، 3308، 3309، 3310). أما إذا شغّلت Laravel داخل حاوية Docker (Container)، فإنه يتصل عبر شبكة الدوكر الداخلية باستخدام أسماء الخدمات ومنافذها الأصلية (`shard_0:3306`). إعدادات `.env` و `docker-compose.yml` تدعم الحالتين تلقائياً وبكل سلاسة.

---

## 4. Environment Configuration

The database shard settings are defined in `.env` and `.env.example`:

```dotenv
# --- Database Sharding Configuration (4 Shards) ---
DB_SHARD_ROOT_PASSWORD=secret_root_password
DB_SHARD_USERNAME=shard_user
DB_SHARD_PASSWORD=shard_secret_password

# Shard 0 (Host port 3307 -> Docker port 3306)
DB_SHARD_0_HOST=127.0.0.1
DB_SHARD_0_PORT=3307
DB_SHARD_0_PORT_HOST=3307
DB_SHARD_0_DATABASE=shard_0_db
DB_SHARD_0_USERNAME=shard_user
DB_SHARD_0_PASSWORD=shard_secret_password

# Shard 1 (Host port 3308 -> Docker port 3306)
DB_SHARD_1_HOST=127.0.0.1
DB_SHARD_1_PORT=3308
DB_SHARD_1_PORT_HOST=3308
DB_SHARD_1_DATABASE=shard_1_db
DB_SHARD_1_USERNAME=shard_user
DB_SHARD_1_PASSWORD=shard_secret_password

# Shard 2 (Host port 3309 -> Docker port 3306)
DB_SHARD_2_HOST=127.0.0.1
DB_SHARD_2_PORT=3309
DB_SHARD_2_PORT_HOST=3309
DB_SHARD_2_DATABASE=shard_2_db
DB_SHARD_2_USERNAME=shard_user
DB_SHARD_2_PASSWORD=shard_secret_password

# Shard 3 (Host port 3310 -> Docker port 3306)
DB_SHARD_3_HOST=127.0.0.1
DB_SHARD_3_PORT=3310
DB_SHARD_3_PORT_HOST=3310
DB_SHARD_3_DATABASE=shard_3_db
DB_SHARD_3_USERNAME=shard_user
DB_SHARD_3_PASSWORD=shard_secret_password
```

---

## 5. Quick Start & Verification Commands

### Step 1: Start the MySQL Shard Containers
```powershell
docker compose up -d shard_0 shard_1 shard_2 shard_3
```

### Step 2: Check Container Health Status
```powershell
docker compose ps
```
All four shard containers will transition to `(healthy)` once the health check (`mysqladmin ping`) succeeds.

### Step 3: Verify Connections from Laravel
You can verify that Laravel can independently connect to each shard using Tinker:
```powershell
php artisan tinker --execute="foreach(['shard_0','shard_1','shard_2','shard_3'] as \$s) { \$row = DB::connection(\$s)->select('SELECT DATABASE() as db, @@hostname as host, VERSION() as v')[0]; echo \$s.' -> Host: '.\$row->host.' | DB: '.\$row->db.' | MySQL: '.\$row->v.PHP_EOL; }"
```

Expected Output:
```text
shard_0 -> Host: <container_id_0> | DB: shard_0_db | MySQL: 8.4.x
shard_1 -> Host: <container_id_1> | DB: shard_1_db | MySQL: 8.4.x
shard_2 -> Host: <container_id_2> | DB: shard_2_db | MySQL: 8.4.x
shard_3 -> Host: <container_id_3> | DB: shard_3_db | MySQL: 8.4.x
```

### Step 4: Shutting Down Safely (Preserving Data)
To stop the shard containers without losing any database data:
```powershell
docker compose stop
```
Or to remove containers while keeping the persistent data volumes:
```powershell
docker compose down
```

### Step 5: Complete Reset (Wipe All Shard Data)
> [!CAUTION]
> This command will permanently erase all data in all shards by removing the Docker volumes:
```powershell
docker compose down -v
```

---

## 6. Project Roadmap

- [x] **Phase 1: Inspection & Architectural Plan**
- [x] **Phase 2: Docker Infrastructure (4 MySQL 8.4 Shards, Volumes, Networking, Health Checks)**
- [ ] **Phase 3: Sharding Architecture Implementation (`ShardRouter`, `CustomerService`, Model, API endpoints)**
- [ ] **Phase 4: Globally Unique ID Strategy (Modulo-compatible allocation)**
- [ ] **Phase 5: Multi-Shard Migrations & Seeders (`php artisan shards:migrate`)**
- [ ] **Phase 6: Practical Sharding Demonstration & Cross-Shard Diagnostics**
- [ ] **Phase 7: Automated Feature & Unit Tests**
- [ ] **Phase 8: Comprehensive Learning Documentation & Practical Exercises**
