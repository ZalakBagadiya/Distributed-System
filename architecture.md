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
┌──────▼──────┐   ┌───────▼──────┐   ┌──────▼───────────────┐
│ User Service │   │License Service│   │ Aggregator Service   │
│   (REST)     │   │   (REST)     │   │      Port 8002       │
│  Port 8000   │   │  Port 8001   │   │                      │
│              │   │              │   │  Reads from local    │
│  CRUD API:   │   │  CRUD API:   │   │  user_progress table │
│  GET /users  │   │  GET /licenses│   │  (SQLite)            │
│  POST /users │   │  POST /licenses│  │                      │
│  PUT /users  │   │  PUT /licenses │  │  Endpoints:          │
│  DELETE /users│  │  DELETE /licenses│ │  /api/reports/progress│
│              │   │              │   │  /api/health          │
│  Produces:   │   │  Produces:   │   │                      │
│  UserCreated │   │LicenseCreated│   │  Consumes all events │
│  UserUpdated │   │LicenseUpdated│   │  via kafka:consume   │
│  UserDeleted │   │LicenseDeleted│   │  artisan command     │
│              │   │LicenseProgress│  │                      │
│              │   │  Changed     │   │  Backfill command:   │
│              │   │LicenseStatus │   │  backfill:user-      │
│              │   │  Changed     │   │  progress            │
└──────┬───────┘   └───────┬──────┘   └──────▲───────────────┘
       │                   │                 │
┌──────▼──────┐   ┌────────▼─────┐           │
│  Users DB   │   │  Licenses DB  │           │
│  (MySQL)    │   │   (MySQL)     │           │
└─────────────┘   └──────────────┘           │
                                              │
       ┌──────────────────────────────────────┘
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
   → Kafka Topic → Aggregator Consumer → user_progress table (SQLite)

2. READ PATH (Fast, Local)
   Frontend → API Gateway → Aggregator → SELECT from user_progress
   (No cross-service HTTP calls on reads)

3. INITIAL SYNC
   php artisan backfill:user-progress
   (One-time HTTP fetch from User + License services to populate table)

Docker Network: distributed_shared
───────────────────────────────────
  api_gateway              (8080)
  distributed_frontend     (3000)
  laravel_user_service     (8000)
  laravel_nginx            (8001)  ← License Service
  laravel_aggregator_service (8002)
  laravel_aggregator_consumer       ← Kafka consumer process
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
