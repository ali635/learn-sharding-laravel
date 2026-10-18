# Database Sharding Playground — Laravel 13, Docker & MySQL 8.4

Welcome to the **Database Sharding Learning Project**! This project demonstrates practical, horizontal database sharding using multiple independent MySQL 8.4 databases in Docker, coordinated by a Laravel 13 backend and an interactive web dashboard.

---

## 1. Core Concepts Explained (المفاهيم الأساسية بالعربية والإنجليزية)

### What is Database Sharding? (ما هو تجزئة قواعد البيانات؟)
**Database Sharding** is a horizontal scaling architecture where data is partitioned across multiple physically independent database instances (**shards**). Each shard runs on its own server or container with its own CPU, RAM, and storage volume.

> **شرح بالعربية:**
> تجزئة قواعد البيانات (**Database Sharding**) تعني تقسيم البيانات وتوزيعها أفقياً على عدة خوادم أو حاويات منفصلة تماماً (Database Servers). كل خادم يسمى **Shard** ويحتفظ بجزء محدد من البيانات. لا تشترك هذه الخوادم في القرص الصلب أو الرامات أو المعالج، مما يعطي قدرة غير محدودة على التوسع الأفقي (Horizontal Scalability).

---

### Key Sharding Terminology (المصطلحات الجوهرية)

#### 1. Shard Key (مفتاح التجزئة)
- **Concept:** The column used by the routing logic to decide which shard will store or retrieve a record. In our learning project, the Shard Key is `customer_id`.
- **بالعربية:** هو الحقل الذي يعتمد عليه النظام لتحديد مكان تخزين السجل (في مشروعنا هو `customer_id`). اختيار مفتاح تجزئة جيد يضمن توزيع البيانات بشكل متوازن بين الخوادم.

#### 2. Shard Router (موجّه التجزئة)
- **Concept:** A central service in the application layer (`App\Services\ShardRouter`) that executes the mathematical routing formula (`customer_id % 4`) to map an ID to a specific connection (`shard_0`, `shard_1`, `shard_2`, `shard_3`).
- **بالعربية:** الخدمة المسؤولة في كود Laravel عن توجيه الاستعلامات إلى قاعدة البيانات المناسبة بناءً على معادلة حسابية محددة.

#### 3. ID Allocation (توليد المعرّفات الفريدة)
- **Concept:** In a sharded system, each shard **cannot** rely on its own MySQL `AUTO_INCREMENT`. If Shard 0 generated ID 1 and Shard 1 generated ID 1, you would have duplicate IDs across the cluster! Our `App\Services\CustomerIdAllocator` generates cluster-wide unique IDs that cycle evenly through the shards:
  - `100 % 4 = 0` → Shard 0
  - `101 % 4 = 1` → Shard 1
  - `102 % 4 = 2` → Shard 2
  - `103 % 4 = 3` → Shard 3
  - `104 % 4 = 0` → Shard 0
- **بالعربية:** لا يمكن استخدام الترقيم التلقائي التقليدي (`AUTO_INCREMENT`) داخل كل خادم على حدة، لأن خادم 0 وخادم 1 سيولدان نفس الرقم (ID 1)، وسيحدث تصادم. لذلك نستخدم مولّد معرّفات مركزي يضمن أن المعرف فريد على مستوى كل الخوادم ويتبع معادلة التوجيه.

#### 4. Targeted Query (الاستعلام الموجّه)
- **Concept:** When a query includes the Shard Key (`SELECT * FROM customers WHERE id = 101`), the application knows immediately that the record exists only on `shard_1`. It executes exactly **1 database call**, leaving Shards 0, 2, and 3 completely idle.
- **بالعربية:** استعلام يستهدف خادماً واحداً مباشرة لأننا نعرف المعرف (`id`). هذا النوع سريع جداً ويستهلك موارد خادم واحد فقط (O(1)).

#### 5. Scatter-Gather Query (استعلام التشتيت والتجميع)
- **Concept:** When a query searches without the Shard Key (e.g., `SELECT * FROM customers WHERE city = 'Riyadh'`), the application does not know which shard holds matching records. It must **scatter** (broadcast) the query to all 4 shards, wait for their responses, and **gather** (merge) the results in Laravel.
- **بالعربية:** استعلام يبحث بحقل ليس مفتاح التجزئة (مثل اسم المدينة). يضطر التطبيق إلى إرسال الاستعلام لجميع الخوادم الأربعة بالتوازي ثم تجميع النتائج في الذاكرة. في الأنظمة الضخمة، يُستعاض عن هذا بمحرك بحث خارجي مثل Elasticsearch لتجنب إرهاق قواعد البيانات.

#### 6. Partial Failure & Fault Isolation (التعطل الجزئي وعزل الأخطاء)
- **Concept:** In a single monolithic database, if the MySQL server crashes, 100% of the application goes offline. In our 4-shard cluster, if `shard_2` crashes, **75% of customer data (Shards 0, 1, and 3) remains fully online and accessible!**
- **بالعربية:** في قاعدة البيانات الموحدة، إذا تعطل الخادم يتعطل النظام كاملاً (Single Point of Failure). في نظام التجزئة، إذا توقف خادم واحد، تظل باقي الخوادم (75% من البيانات) تعمل بكفاءة تامة.

#### 7. Why Cross-Shard JOINs are Hard (صعوبة الـ JOIN عبر الخوادم)
- **Concept:** MySQL engines cannot perform an SQL `JOIN` across independent physical TCP network sockets. If `orders` are on Shard 0 and `customers` are on Shard 1, MySQL cannot join them with a single SQL query. The application layer must execute two queries and join them in memory, or data must be co-located using a shared sharding key.
- **بالعربية:** خوادم MySQL لا تستطيع عمل `JOIN` شبكي مباشر بين خوادم فيزيائية مختلفة. أي ربط بين الجداول الموزعة يجب أن يتم على مستوى كود التطبيق أو بوضع الجداول المرتبطة على نفس الخادم (Co-location).

---

## 2. System Architecture & Topology

```mermaid
flowchart TD
    Client[Browser / HTTP Client / Artisan CLI] --> LaravelApp[Laravel 13 Application<br/>learn-sharding]

    subgraph AppLayer [Application Logic]
        Router["ShardRouter Service<br/>Formula: customer_id % 4"]
        Allocator["CustomerIdAllocator<br/>Monotonic Global Unique Sequence"]
        Service["CustomerService<br/>Targeted & Scatter-Gather Operations"]
    end

    LaravelApp --> Service
    Service --> Allocator
    Service --> Router

    subgraph DockerNet [Docker Network: sharding_network]
        subgraph Shard0Container [Container: learn_sharding_mysql_shard_0]
            DB0[(MySQL 8.4<br/>shard_0_db<br/>Host Port: 3307)]
            Vol0[(Volume: shard_0_data)]
            DB0 --- Vol0
        end

        subgraph Shard1Container [Container: learn_sharding_mysql_shard_1]
            DB1[(MySQL 8.4<br/>shard_1_db<br/>Host Port: 3308)]
            Vol1[(Volume: shard_1_data)]
            DB1 --- Vol1
        end

        subgraph Shard2Container [Container: learn_sharding_mysql_shard_2]
            DB2[(MySQL 8.4<br/>shard_2_db<br/>Host Port: 3309)]
            Vol2[(Volume: shard_2_data)]
            DB2 --- Vol2
        end

        subgraph Shard3Container [Container: learn_sharding_mysql_shard_3]
            DB3[(MySQL 8.4<br/>shard_3_db<br/>Host Port: 3310)]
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

## 3. Quick Start & Setup Instructions

### Step 1: Start the 4 MySQL Shard Containers
```powershell
docker compose up -d shard_0 shard_1 shard_2 shard_3
```

Check their health status:
```powershell
docker compose ps
```
*(All 4 containers will show `healthy` within 10–15 seconds).*

### Step 2: Run Independent Migrations Across All Shards
Run the safe, idempotent shard migration command:
```powershell
php artisan shards:migrate
```
*(Creates the `customers` table independently on each of the 4 databases).*

### Step 3: Seed Sample Customers Distributed Across Shards
```powershell
php artisan shards:seed --count=100
```
*(Generates 100 fictional customer records evenly distributed: 25 on each shard).*

### Step 4: Start the Laravel Development Server
```powershell
php artisan serve
```

### Step 5: Open the Interactive Dashboard in Your Browser
Visit:
```text
http://127.0.0.1:8000/sharding
```

---

## 4. Interactive Dashboard Features

The web dashboard (`/sharding`) provides a playground with:

1. **Overview Metric Cards:** Real-time customer counts, healthy shard count, and unavailable shard alerts.
2. **Shard Status Cards:** Live latency in milliseconds, database names, MySQL versions, and record counts for Shards 0 to 3.
3. **Add Customer & Route:** Form that validates input, allocates a globally unique ID, computes the destination shard in real-time (`id % 4`), and saves the customer to the target database.
4. **Browse Customers Across Shards:** Paginated table with shard filter (`All Shards` or specific shard), live search by ID/name/email/city, view details, edit, and delete actions.
5. **Interactive Query Playground (6 Predefined Experiments):**
   - **Experiment 1:** Targeted Shard Lookup by ID (1 DB call).
   - **Experiment 2:** List Customers on One Shard (1 DB call).
   - **Experiment 3:** Count Across All Shards (Scatter-Gather, 4 DB calls).
   - **Experiment 4:** Scatter-Gather Search across all nodes (4 DB calls).
   - **Experiment 5:** Targeted vs Scatter-Gather Benchmark (Side-by-side comparison of latency and DB calls).
   - **Experiment 6:** Aggregation by City (Application-level merge of `GROUP BY` counts).
6. **Live Routing Visualizer:** Interactive flow showing how `customer_id` is divided by 4 with remainder mapping.
7. **Hands-On Shard Failure Simulation Guide:** Step-by-step instructions for testing fault isolation.

---

## 5. Simulating a Shard Failure (تجربة عملية: محاكاة تعطل خادم)

To experience how a sharded system isolates failures:

### 1. Stop Shard 2 in Terminal
```powershell
docker compose stop shard_2
```

### 2. Refresh the Dashboard
- Click **"Refresh Cluster"** at the top right of `/sharding`.
- Notice that **Shard 2 turns RED (`UNAVAILABLE`)**.
- Notice that **Shards 0, 1, and 3 remain GREEN (`HEALTHY`)**.
- Browse customers: Records on Shards 0, 1, and 3 still load normally!
- Run Experiment 1 (Targeted lookup) for ID `100` (Shard 0): Succeeded!
- Run Experiment 4 (Scatter-Gather): Returns matching results from Shards 0, 1, 3 and reports partial failure for Shard 2!

### 3. Recover and Restart Shard 2
```powershell
docker compose start shard_2
```
Click **"Refresh Cluster"** again. Shard 2 reconnects and all its data is intact!

---

## 6. Inspecting MySQL Shards Directly (الوصول المباشر للخوادم)

Each container exposes a unique port on your host machine to avoid collisions with local MySQL services:

| Shard | Docker Container Name | Host Port | Container Port | Database Name | Username | Password |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Shard 0** | `learn_sharding_mysql_shard_0` | `3307` | `3306` | `shard_0_db` | `shard_user` | `shard_secret_password` |
| **Shard 1** | `learn_sharding_mysql_shard_1` | `3308` | `3306` | `shard_1_db` | `shard_user` | `shard_secret_password` |
| **Shard 2** | `learn_sharding_mysql_shard_2` | `3309` | `3306` | `shard_2_db` | `shard_user` | `shard_secret_password` |
| **Shard 3** | `learn_sharding_mysql_shard_3` | `3310` | `3306` | `shard_3_db` | `shard_user` | `shard_secret_password` |

You can connect directly using your favorite GUI (TablePlus, DBeaver, HeidiSQL) to `127.0.0.1` on ports `3307`, `3308`, `3309`, or `3310`.

---

## 7. Example API Requests (cURL)

### Create a Customer
```bash
curl -X POST http://127.0.0.1:8000/sharding/api/customers \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name": "Zaid Al-Mansoor", "email": "zaid@example.com", "city": "Riyadh"}'
```

### Targeted Customer Lookup by ID
```bash
curl -X GET http://127.0.0.1:8000/sharding/api/customers/100 \
  -H "Accept: application/json"
```

### Browse Customers on a Specific Shard
```bash
curl -X GET "http://127.0.0.1:8000/sharding/api/customers?shard=shard_1&page=1" \
  -H "Accept: application/json"
```

### Run Query Experiment (Targeted vs Scatter-Gather Comparison)
```bash
curl -X POST http://127.0.0.1:8000/sharding/api/experiment \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"experiment": "compare_lookup", "customer_id": 101}'
```

---

## 8. Managing Local Data

### Stop Containers (Preserves All Shard Data)
```powershell
docker compose stop
```
*(Or `docker compose down` without `-v`)*

### Safe Complete Reset (Wipes All Test Data)
```powershell
docker compose down -v
docker compose up -d shard_0 shard_1 shard_2 shard_3
php artisan shards:migrate
php artisan shards:seed --count=40
```

---

## 9. Automated Test Suite

Run the automated test suite verifying routing calculations, ID allocation, CRUD lifecycle, scatter-gather search, and API endpoints:
```powershell
php artisan test
```
*(All 11 tests with 74 assertions pass cleanly).*
