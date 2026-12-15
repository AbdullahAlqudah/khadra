# KHADRA — System Architecture

The original design overview below predates much of the implementation. For current interfaces and data ownership, see the [API documentation](API_DOCUMENTATION.md), [foundation ERD](DATABASE_ERD.md), and [database dictionary](DATABASE_DICTIONARY.md). Current operational decisions and unresolved boundaries are recorded in the [decision log](DECISION_LOG.md).

## 1. Architecture Overview

KHADRA is an integrated, intelligent agricultural platform
designed using an API-first Modular Monolith architecture.

The system separates the frontend presentation layer
from the backend business logic and data management.

## 2. Technology Stack

### Backend

- Laravel 12.74.0
- PHP 8.2+
- Laravel Sanctum
- Eloquent ORM
- RESTful API
- PHPUnit

### Frontend

- React 19.3.1
- Vite 8.4.0
- Tailwind CSS 4.3.5
- React Router
- Axios
- TanStack Query
- Zustand
- React Hook Form
- Zod
- i18next
- Lucide React
- Recharts
- Sonner
- Vitest

### Database

- Local development: MariaDB 10.4.32
- Production target: MySQL 8.4 LTS
- Character encoding: utf8mb4

### Development Tools

- Git
- GitHub
- Visual Studio Code
- XAMPP
- Composer
- NPM

## 3. Repository Structure

    khadra/
    ├── backend/
    ├── frontend/
    ├── docs/
    ├── infrastructure/
    ├── .github/
    ├── .gitignore
    └── README.md

## 4. Backend Architecture

The backend follows a domain-oriented modular structure.

    backend/app/
    ├── Modules/
    ├── Shared/
    ├── Models/
    ├── Http/
    └── Providers/

### Domain Modules

1. Identity
2. Customers
3. Organizations
4. Partners
5. Agriculture
6. Recommendations
7. PlantHealth
8. Commerce
9. Marketplace
10. Inventory
11. Procurement
12. Nursery
13. Services
14. Projects
15. Finance
16. Logistics
17. Workforce
18. Quality
19. CRM
20. Garden
21. Subscriptions
22. Sustainability
23. ArtificialIntelligence
24. Content
25. Reporting

Each module may contain:

- Models
- Controllers
- Requests
- Resources
- Services
- Actions
- Policies
- Enums
- Events
- Listeners
- Jobs
- Routes

Directories are introduced as required by implementation.

## 5. Backend Request Lifecycle

    HTTP Request
        ↓
    API Route
        ↓
    Middleware
        ↓
    Authentication
        ↓
    Authorization
        ↓
    Form Request Validation
        ↓
    Controller
        ↓
    Action / Service
        ↓
    Domain Business Logic
        ↓
    Eloquent / Database
        ↓
    API Resource
        ↓
    JSON Response

Authentication and authorization are applied
according to endpoint requirements.

## 6. Frontend Architecture

    frontend/src/
    ├── app/
    ├── assets/
    ├── components/
    ├── layouts/
    ├── pages/
    ├── features/
    ├── hooks/
    ├── services/
    ├── routes/
    ├── stores/
    ├── i18n/
    ├── styles/
    ├── utils/
    ├── constants/
    ├── config/
    └── tests/

### State Management

- TanStack Query: Server state
- Zustand: Shared client state when required
- React Hook Form: Form state
- Zod: Client-side schema validation

Backend validation remains authoritative.

## 7. API Architecture

Base URL:

    /api/v1

Local backend:

    http://localhost:8000

Local frontend:

    http://localhost:5173

Implemented endpoint:

    GET /api/v1/health

API responses use JSON.

Future endpoints will use consistent validation,
authorization, pagination, resources and error handling.

## 8. Authentication and Security

Planned security architecture:

- Laravel Sanctum stateful SPA authentication
- HTTP-only session cookies
- CSRF protection
- Restricted CORS origins
- Role-Based Access Control
- Resource-based authorization
- Organization and ownership scopes
- Rate limiting
- Server-side validation
- Audit logging
- Secure file storage
- Multi-factor authentication for sensitive operations

Authentication infrastructure is configured.
Full identity and authorization features are pending.

## 9. Entity Ownership

The platform adopts:

- One unified users table.
- Independent customer and partner entities.
- Unified organizations.
- Organization memberships.
- Multiple partner activities.
- Activity-specific verification.
- Internal employees separated from external partners.
- Roles separated from business activities.
- Explicit resource ownership and access scopes.

These entities will be implemented in subsequent phases.

## 10. Application Workspaces

The planned application workspaces are:

- Customer Workspace
- Partner Workspace
- Employee Workspace
- Admin Workspace

Navigation and functionality will depend on permissions,
ownership and approved business activities.

## 11. Internationalization

Supported languages:

- Arabic: Default, RTL
- English: LTR

Translation resources are maintained separately.

Language selection is persisted locally.

## 12. Design System

Primary brand colors:

| Token | Value |
|---|---|
| Forest | #1B4332 |
| Primary | #2D6A4F |
| Secondary | #40916C |
| Soft | #95D5B2 |
| Cream | #F7F5EE |
| Earth | #A98467 |

Typography:

- Arabic: Cairo
- English: Poppins

Icons:

- Lucide React

Accessibility target:

- WCAG 2.2 AA

## 13. Artificial Intelligence Architecture

Planned AI capabilities:

- Agricultural assistant
- Plant recommendations
- Plant health analysis
- Agricultural knowledge retrieval
- Expert referral
- Personalized guidance

AI providers will be accessed through a backend gateway.

AI operations will include:

- Provider abstraction
- Usage limits
- Prompt versioning
- Safety controls
- Approved knowledge sources
- Human review when required

AI services must not directly modify business records.

## 14. Testing Architecture

Backend:

- PHPUnit
- Unit tests
- Feature tests
- Integration tests
- Authorization tests

Frontend:

- Vitest
- React Testing Library
- Component tests
- Translation tests

Planned:

- End-to-end testing
- Performance testing
- Security testing

## 15. Production Architecture

Planned production infrastructure:

- Nginx
- PHP-FPM
- MySQL
- Redis
- Queue workers
- Laravel Scheduler
- Secure object storage
- Automated backups
- Monitoring and logging
- HTTPS
- CI/CD pipelines

Production infrastructure has not yet been deployed.

## 16. Current Implementation Status

Project foundation includes:

- Laravel backend initialization
- React frontend initialization
- Modular directory structure
- Database connection configuration
- Sanctum and CORS configuration
- Versioned API routing
- Health API
- Axios configuration
- Application providers
- React routing
- Arabic and English translations
- KHADRA design tokens
- System health interface
- Initial automated tests

Business database migrations and domain features
will be implemented in subsequent phases.
