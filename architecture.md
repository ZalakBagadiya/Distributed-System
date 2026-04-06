┌────────────────────────┐
│     Frontend UI        │
│  Vue.js SPA — Port 3000│
│  Progress Report       │
└───────────┬────────────┘
            │
┌───────────▼──────────────────────────────────────────────────┐
│                         API Gateway                          │
│               (Rate limiting, Auth, Routing)                 │
│                     Nginx — Port 8080                        │
│                                                              │
│   /                     → Frontend SPA (port 3000)           │
│   /api/users/*          → User Service (port 8000)           │
│   /api/licenses/*       → License Service (port 8001)        │
│   /api/reports/*        → Aggregator Service (port 8002)     │
│   /api/health           → Aggregator Service (port 8002)     │
│   /progress-report      → User Service (HTML BFF)            │
│   /health               → 200 OK                            │
│                                                              │
│   Rate Limits:                                               │
│     API: 10 req/s per IP (burst 20)                          │
│     Web: 5 req/s per IP (burst 10)                           │
└──────┬──────────────────┬──────────────────┬─────────────────┘
       │                  │                  │
┌──────▼──────┐   ┌───────▼──────┐   ┌──────▼───────────────────────┐
│ User Service │   │License Service│   │     Aggregator Service       │
│   (REST)     │   │   (REST)     │   │        Port 8002             │
│  Port 8000   │   │  Port 8001   │   │                              │
│              │   │              │   │  ┌─────────────────────────┐  │
│  CRUD API:   │   │  CRUD API:   │   │  │   Redis Cache           │  │
│  GET /users  │   │  GET /licenses│   │  │   (response caching)    │  │
│  POST /users │   │  POST /licenses│  │  │   TTL: 60s              │  │
│  PUT /users  │   │  PUT /licenses │  │  │   Version-based keys    │  │
│  DELETE /users│  │  DELETE /licenses│ │  └─────────┬───────────────┘  │
│              │   │              │   │              │                │
│  Produces:   │   │  Produces:   │   │  ┌───────────▼─────────────┐  │
│  UserCreated │   │LicenseCreated│   │  │   Elasticsearch         │  │
│  UserUpdated │   │LicenseUpdated│   │  │   (full-text search)    │  │
│  UserDeleted │   │LicenseDeleted│   │  │   Index: user_progress  │  │
│              │   │LicenseProgress│  │  └───────────┬─────────────┘  │
│              │   │  Changed     │   │              │                │
│              │   │LicenseStatus │   │  ┌───────────▼─────────────┐  │
│              │   │  Changed     │   │  │   SQLite (source of     │  │
│              │   │              │   │  │   truth) user_progress   │  │
└──────┬───────┘   └───────┬──────┘   │  └─────────────────────────┘  │
       │                   │          │                              │
┌──────▼──────┐   ┌────────▼─────┐   │  Kafka consumer writes to:   │
│  Users DB   │   │  Licenses DB  │   │  SQLite → ES → invalidate   │
│  (MySQL)    │   │   (MySQL)     │   │  Redis cache                 │
└─────────────┘   └──────────────┘   └──────▲───────────────────────┘
                                             │
       ┌─────────────────────────────────────┘
       │
┌──────┴─────────────────────────────────────────────────────┐
│                    Apache Kafka (KRaft)                     │
│                      Port 9092                              │
│                                                             │
│   Topics:                                                   │
│   ┌─────────────────┐    ┌──────────────────┐              │
│   │  user-events     │    │  license-events   │              │
│   │                  │    │                   │              │
│   │  UserCreated     │    │  LicenseCreated   │              │
│   │  UserUpdated     │    │  LicenseUpdated   │              │
│   │  UserDeleted     │    │  LicenseDeleted   │              │
│   │                  │    │  LicenseProgress  │              │
│   │                  │    │    Changed        │              │
│   │                  │    │  LicenseStatus    │              │
│   │                  │    │    Changed        │              │
│   └─────────────────┘    └──────────────────┘              │
│                                                             │
│   Consumer Group: aggregator-service                        │
│   Kafka UI: Port 8092                                       │
└─────────────────────────────────────────────────────────────┘

Data Flow:
──────────

1. WRITE PATH (Event-Driven)
   User/License Service → Model Observer → Kafka Producer
   → Kafka Topic → Aggregator Consumer → SQLite → Elasticsearch
   → Redis cache invalidated (version increment)

2. READ PATH (Cached + Search)
   Frontend → API Gateway → Aggregator
   → Check Redis cache (version-based key, 60s TTL)
   → Cache HIT: return cached JSON
   → Cache MISS: query Elasticsearch → cache result → return
   → ES DOWN: fallback to SQLite query (uncached)

3. INITIAL SYNC
   php artisan backfill:user-progress
   (HTTP fetch from User + License services → SQLite → Elasticsearch)

Docker Network: distributed_shared
───────────────────────────────────
  api_gateway              (8080)
  distributed_frontend     (3000)
  laravel_user_service     (8000)
  laravel_nginx            (8001)  ← License Service
  laravel_aggregator_service (8002)
  laravel_aggregator_consumer       ← Kafka consumer process
  aggregator_redis                  ← Redis cache
  aggregator_elasticsearch (9200)   ← Elasticsearch
  kafka                    (9092)
  kafka-ui                 (8092)

Key Design Decisions:
─────────────────────
- Eventual consistency: writes go through Kafka, reads are local
- Model Observers produce events automatically on any write path
- Message key = user_id for ordering guarantees per user
- KRaft mode (no Zookeeper) for simpler Kafka deployment
- Materialized view pattern: user_progress denormalizes user + license data
- Fallback HTTP fetch in consumer when user info is missing (race condition handling)
- Elasticsearch for full-text search (wildcard queries on name, email, course)
- Redis caching with version-based invalidation (no stale data after Kafka events)
- SQLite remains source of truth; ES is the search layer; Redis is the cache layer
- Graceful degradation: if ES is down, controller falls back to SQLite queries
