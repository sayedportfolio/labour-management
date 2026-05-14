# Labour Management System - Project Analysis & Documentation

## Project Overview

This is a **Labour Management System** built with Laravel 11 (PHP 8.2+). It's a comprehensive SaaS platform designed for construction and industrial companies to manage their workforce efficiently. The system provides end-to-end functionality from labour onboarding to payroll processing, compliance management, and financial reporting.

### Technology Stack

- **Backend:** Laravel 11 (PHP 8.2+)
- **Database:** MySQL 8.0+
- **Authentication:** Laravel Sanctum (Bearer Token)
- **Frontend:** Blade Templates with Tailwind CSS
- **PDF Generation:** TCPDF/DOMPDF
- **File Storage:** Local filesystem
- **Queue System:** Laravel Queues (database driver)
- **Testing:** PHPUnit

### Design Patterns Used

- Repository Pattern - Data access abstraction
- Service Layer Pattern - Business logic encapsulation
- Observer Pattern - Model event handling
- Strategy Pattern - Dynamic salary calculation

---

## Project Purpose & Use Case

This system is designed for:

1. **Construction Companies** - Managing daily wage workers/labours
2. **Industrial Companies** - Factory worker management
3. **Contractors** - Managing on-site workers across multiple projects
4. **HR Agencies** - Staffing and workforce management

### Key Business Problems Solved

- Manual attendance tracking → Automated digital attendance
- Complex payroll calculations → Automated salary processing
- Compliance with government regulations (GST, PF/ESI) → Automated filings
- Paper-based document management → Digital document storage
- Disconnected hiring process → Integrated job portal

---

## Features List

### 1. User Management & Authentication

- **Multi-role System:**
  - Super Admin (platform-wide access)
  - Company Admin (company-level access)
  - Labour (personal data access)
- Token-based authentication (Laravel Sanctum)
- Role-based Access Control (RBAC)
- Audit logging for all actions

### 2. Labour Management

- Labour registration (by admin or self-registration)
- Comprehensive profile management
- Document upload (Aadhaar, PAN, bank details, certificates)
- Employment status tracking (active/inactive/terminated)
- Employee ID generation
- Category-based labour organization

### 3. Attendance System

- Individual attendance marking
- Bulk attendance marking (daily/monthly)
- Check-in/Check-out time tracking
- Overtime hours calculation
- Attendance summary and reports
- Daily/Monthly attendance reports

### 4. Salary & Payroll Management

- **Salary Components:**
  - Basic Salary (daily wage × present days)
  - Overtime Amount (1.5x hourly rate)
  - Allowances (Conveyance, HRA)
  - Deductions (PF 12%, ESI 0.75%, Advances)
- Bulk salary processing
- Individual salary processing
- PDF salary slip generation
- Salary history tracking
- Transaction ID generation

### 5. Advance Management

- Advance request and approval workflow
- Repayment planning (monthly installments)
- Automatic salary deductions
- Balance tracking (opening/closing)
- Advance balance history

### 6. Compliance Management

- **GST Filing:**
  - GSTR-1, GSTR-3B, GSTR-9 support
  - 18% GST for construction services
  - CSV generation for portal upload
  
- **PF/ESI Filing:**
  - PF (12% employee + 13.15% employer)
  - ESI (0.75% employee + 3.25% employer)
  - Minimum wage compliance checking

### 7. Invoice Management

- Custom invoice generation
- Automatic salary invoice creation
- GST calculation
- Invoice lifecycle management (Draft → Sent → Paid → Overdue)
- PDF download with company branding

### 8. Job Portal & Recruitment

- Company job posting
- Job application submission
- Application tracking
- Interview scheduling integration
- Job status management (active/closed)

### 9. Subscription & Billing

- **Plan Types:**
  - Starter (basic features, limited labours)
  - Professional (full features, higher limits)
  - Enterprise (unlimited usage)
- Feature gating based on subscription
- Automatic billing cycle
- Payment gateway integration
- Usage tracking

### 10. Notification System

- In-app notifications
- Salary payment confirmations
- Advance approval/rejection alerts
- Leave request status updates
- Compliance deadline reminders
- Subscription expiry warnings

### 11. Document Management

- Company documents upload/download
- Labour documents management
- Document type categorization
- Secure storage and retrieval

### 12. Leave Management

- Leave request submission
- Approval workflow
- Leave balance tracking
- Leave history

---

## Codebase Structure

```
labour-management/
│
├── backend/                          # Laravel Application
│   ├── app/
│   │   ├── Console/                  # Artisan commands
│   │   ├── Events/                   # Event classes
│   │   ├── Exceptions/               # Custom exceptions
│   │   │   ├── AuthorizationException.php
│   │   │   ├── BusinessException.php
│   │   │   └── ValidationException.php
│   │   ├── Http/
│   │   │   ├── Controllers/          # API Controllers
│   │   │   │   └── Api/             # All API endpoints
│   │   │   ├── Middleware/          # Custom middleware
│   │   │   ├── Requests/             # Form requests
│   │   │   └── Resources/            # API Resources
│   │   ├── Models/                   # Eloquent Models
│   │   │   ├── Attendance.php
│   │   │   ├── AuditLog.php
│   │   │   ├── Company.php
│   │   │   ├── CompanyDocument.php
│   │   │   ├── CompanyInvoice.php
│   │   │   ├── CompanySubscription.php
│   │   │   ├── GstFiling.php
│   │   │   ├── JobApplication.php
│   │   │   ├── JobPost.php
│   │   │   ├── Labour.php
│   │   │   ├── LabourAdvance.php
│   │   │   ├── LabourAdvanceBalance.php
│   │   │   ├── LabourDocument.php
│   │   │   ├── LabourOvertime.php
│   │   │   ├── LeaveRequest.php
│   │   │   ├── Notification.php
│   │   │   ├── Payment.php
│   │   │   ├── PaymentCredential.php
│   │   │   ├── PfEsiFiling.php
│   │   │   ├── Role.php
│   │   │   ├── SalaryAllowance.php
│   │   │   ├── SalaryDeduction.php
│   │   │   ├── SalaryRecord.php
│   │   │   ├── Setting.php
│   │   │   ├── SubscriptionPlan.php
│   │   │   └── User.php
│   │   ├── Observers/                # Model observers
│   │   │   ├── AttendanceObserver.php
│   │   │   ├── AuditLogObserver.php
│   │   │   ├── CompanyDocumentObserver.php
│   │   │   ├── CompanyObserver.php
│   │   │   ├── CompanySubscriptionObserver.php
│   │   │   ├── GstFilingObserver.php
│   │   │   ├── JobApplicationObserver.php
│   │   │   ├── JobPostObserver.php
│   │   │   ├── LabourAdvanceObserver.php
│   │   │   ├── LabourDocumentObserver.php
│   │   │   ├── LabourObserver.php
│   │   │   ├── LabourOvertimeObserver.php
│   │   │   ├── LeaveRequestObserver.php
│   │   │   ├── NotificationObserver.php
│   │   │   ├── PaymentCredentialObserver.php
│   │   │   ├── PaymentObserver.php
│   │   │   ├── PfEsiFilingObserver.php
│   │   │   ├── RoleObserver.php
│   │   │   ├── SalaryRecordObserver.php
│   │   │   ├── SettingObserver.php
│   │   │   ├── SubscriptionPlanObserver.php
│   │   │   └── UserObserver.php
│   │   ├── Policies/                 # Authorization policies
│   │   ├── Providers/                # Service providers
│   │   ├── Repositories/              # Repository pattern
│   │   │   ├── Contracts/            # Interfaces
│   │   │   └── Eloquent/             # Implementations
│   │   └── Services/                  # Business logic
│   │       ├── AttendanceService.php
│   │       ├── AuditLogService.php
│   │       ├── CompanyDocumentService.php
│   │       ├── CompanyInvoiceService.php
│   │       ├── CompanyService.php
│   │       ├── CompanySubscriptionService.php
│   │       ├── GstFilingService.php
│   │       ├── JobApplicationService.php
│   │       ├── JobPostService.php
│   │       ├── LabourAdvanceService.php
│   │       ├── LabourDocumentService.php
│   │       ├── LabourOvertimeService.php
│   │       ├── LabourService.php
│   │       ├── LeaveRequestService.php
│   │       ├── NotificationService.php
│   │       ├── PaymentCredentialService.php
│   │       ├── PaymentService.php
│   │       ├── PfEsiFilingService.php
│   │       ├── RoleService.php
│   │       ├── SalaryAllowanceService.php
│   │       ├── SalaryDeductionService.php
│   │       ├── SalaryRecordService.php
│   │       ├── SalarySlipService.php
│   │       ├── SettingService.php
│   │       ├── SubscriptionPlanService.php
│   │       └── UserService.php
│   │
│   ├── database/
│   │   ├── factories/                # Model factories
│   │   ├── migrations/               # Database migrations (40+ files)
│   │   └── seeders/                  # Database seeders
│   │
│   ├── routes/
│   │   ├── api.php                   # API routes
│   │   ├── web.php                   # Web routes
│   │   └── console.php               # Console routes
│   │
│   ├── config/                       # Configuration files
│   ├── resources/                    # Views & assets
│   ├── storage/                      # File storage
│   ├── tests/                        # Test files
│   ├── composer.json                 # PHP dependencies
│   ├── package.json                  # Node dependencies
│   └── artisan                       # Laravel CLI
│
└── frontend/                          # (Future: Frontend application)
```

---

## Database Tables

The system has **40+ migrations** creating the following main tables:

| Table | Purpose |
|-------|---------|
| `users` | User accounts (Super Admin, Company Admins) |
| `roles` | User roles and permissions |
| `user_roles` | Role assignments |
| `companies` | Company/organization records |
| `labours` | Worker/labour profiles |
| `attendances` | Daily attendance records |
| `salary_records` | Monthly salary processing |
| `salary_allowances` | Dynamic allowances |
| `salary_deductions` | Dynamic deductions |
| `labour_advances` | Advance requests and approvals |
| `labour_advance_balances` | Monthly balance tracking |
| `labour_overtimes` | Overtime records |
| `labour_documents` | Labour document storage |
| `company_documents` | Company document storage |
| `job_posts` | Job listings |
| `job_applications` | Job applications |
| `leave_requests` | Leave management |
| `notifications` | System notifications |
| `payments` | Payment records |
| `payment_credentials` | Payment gateway configs |
| `company_invoices` | Invoice generation |
| `subscription_plans` | Pricing plans |
| `company_subscriptions` | Active subscriptions |
| `gst_filings` | GST return filings |
| `pf_esi_filings` | PF/ESI filings |
| `audit_logs` | Activity logging |
| `settings` | System settings |

---

## API Endpoints Overview

### Authentication
- `POST /api/register` - User registration
- `POST /api/login` - User login
- `POST /api/logout` - User logout
- `GET /api/profile` - Get current user profile

### Super Admin Routes (prefix: `/api/v1/admin`)
- Users management
- Companies management
- Roles management
- Settings management
- Subscription plans management
- Audit logs viewing
- Payment credentials management

### Company Admin Routes (prefix: `/api/v1/company`)
- Company profile management
- Labour CRUD operations
- Attendance marking (individual/bulk)
- Salary processing (individual/bulk)
- Salary slip generation
- Advance management
- Leave request management
- Job posting management
- Invoice generation
- Payment processing
- GST/PF/ESI filing (premium feature)

### Labour Routes (prefix: `/api/v1/labour`)
- View own profile
- View attendance
- View salary records
- Submit leave requests
- Upload documents
- Apply for jobs

---

## Subscription Plans

| Feature | Starter | Professional | Enterprise |
|---------|---------|--------------|------------|
| Labour Limit | 50 | 200 | Unlimited |
| Attendance | ✓ | ✓ | ✓ |
| Payroll | ✓ | ✓ | ✓ |
| GST Filing | ✗ | ✓ | ✓ |
| PF/ESI Filing | ✗ | ✓ | ✓ |
| Job Portal | ✓ | ✓ | ✓ |
| Invoices | Limited | Unlimited | Unlimited |
| Support | Email | Priority | Dedicated |

---

## Security Features

- Password hashing with bcrypt
- Token-based authentication
- Role-based access control
- Subscription-based feature gating
- Audit logging
- IP-based restrictions (configurable)
- Session management

---

## Getting Started

### Prerequisites
- PHP 8.2+
- MySQL 8.0+
- Composer
- Node.js & NPM

### Installation

```bash
# Clone and navigate to project
cd labour-management/backend

# Install PHP dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate

# Install frontend dependencies (if using)
npm install
npm run build

# Start server
php artisan serve
```

---

## Project Status

- ✅ Core backend complete
- ✅ API endpoints implemented
- ✅ Authentication & Authorization
- ✅ Labour Management
- ✅ Attendance System
- ✅ Salary Processing
- ✅ Advance Management
- ✅ Compliance (GST/PF/ESI)
- ✅ Invoice Generation
- ✅ Subscription System
- ✅ Job Portal
- ✅ Document Management
- ⏳ Frontend (future development)

---

## Future Enhancements

1. **Frontend Application** - React/Vue.js dashboard
2. **Mobile App** - Android & iOS apps for labours
3. **Biometric Integration** - Fingerprint/RFID attendance
4. **GPS Tracking** - Worker location tracking
5. **Payment Gateway Integration** - Real payment processing
6. **SMS Notifications** - SMS alerts for workers
7. **Multi-language Support** - Regional language interfaces
8. **Advanced Analytics** - AI-powered insights
9. **Project Management** - Work order and project tracking
10. **Asset Management** - Tool and equipment tracking

---

*Documentation generated on: February 16, 2026*
*Project: Labour Management System*
*Framework: Laravel 11*
