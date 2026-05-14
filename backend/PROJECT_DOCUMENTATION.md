# Labour Management System - Complete Project Documentation

## Overview

The Labour Management System is a comprehensive SaaS platform built with Laravel 11 that streamlines labour management for construction and industrial companies. The system provides end-to-end functionality from labour onboarding to payroll processing, compliance management, and financial reporting.

**Key Features:**
- Multi-tenant architecture with role-based access control
- Complete labour lifecycle management
- Automated attendance tracking and payroll processing
- GST and PF/ESI compliance automation
- Advance management with repayment tracking
- Invoice generation and payment processing
- Job portal for labour recruitment
- Subscription-based pricing with feature gating
- Comprehensive audit trails and reporting

## Architecture

### Technology Stack
- **Framework:** Laravel 11 (PHP 8.1+)
- **Database:** MySQL 8.0+
- **Authentication:** Laravel Sanctum (Bearer Token)
- **Frontend:** Blade Templates with Tailwind CSS
- **PDF Generation:** TCPDF (via Laravel DOMPDF)
- **File Storage:** Local filesystem with cloud storage support
- **Queue System:** Laravel Queues (database driver)
- **Testing:** PHPUnit with comprehensive test suite

### Design Patterns
- **Repository Pattern:** Data access abstraction
- **Service Layer Pattern:** Business logic encapsulation
- **Observer Pattern:** Model event handling
- **Strategy Pattern:** Dynamic salary calculation
- **Factory Pattern:** Object creation for complex entities

## Core Entities & Features

## 1. User Management System

### User Types & Roles
The system supports three primary user types with hierarchical permissions:

#### 1.1 Super Admin (`super_admin`)
- **Purpose:** System administrators with full platform access
- **Capabilities:**
  - Manage all companies and users
  - Configure system settings
  - Manage subscription plans and pricing
  - View comprehensive audit logs
  - Configure payment gateways
  - Generate system-wide reports

#### 1.2 Company Admin (`company`)
- **Purpose:** Company representatives managing their workforce
- **Capabilities:**
  - Manage company profile and settings
  - Onboard and manage labour records
  - Track attendance and process payroll
  - Generate compliance filings (GST, PF/ESI)
  - Create and manage invoices
  - Post jobs and review applications
  - Manage subscriptions and billing

#### 1.3 Labour Users (`labour`)
- **Purpose:** Individual workers accessing personal data
- **Capabilities:**
  - View personal profile and employment details
  - Check attendance and salary records
  - Apply for leave and advances
  - Upload and manage documents
  - Browse and apply for jobs
  - View notifications and announcements

### Authentication & Security
- **Token-based Authentication:** Laravel Sanctum with Bearer tokens
- **Role-based Access Control (RBAC):** Granular permissions system
- **Subscription-based Feature Gating:** Feature access based on active subscriptions
- **Audit Logging:** All critical actions are logged with timestamps and user context

## 2. Labour Management

### Labour Lifecycle Management

#### 2.1 Labour Onboarding
**Process Flow:**
1. **Registration:** Labour users can register or be added by company admins
2. **Profile Creation:** Comprehensive profile with personal, banking, and employment details
3. **Document Upload:** Aadhaar, PAN, bank details, and employment documents
4. **Verification:** Admin verification of documents and employment eligibility
5. **Activation:** Labour becomes active and eligible for attendance/payroll

**Key Data Fields:**
- Personal Information: Name, DOB, gender, contact details, address
- Employment Details: Employee ID, designation, department, joining date
- Financial Information: Bank account, IFSC code, salary details
- Documents: Aadhaar card, PAN card, address proof, qualification certificates

#### 2.2 Labour Profile Management
**Features:**
- **Comprehensive Profile View:** Single endpoint returning all labour data
- **Document Management:** Upload, view, and manage all required documents
- **Employment History:** Track job changes and company movements
- **Performance Tracking:** Attendance records, salary history, advance balances

#### 2.3 Labour Categorization
**Active Status Management:**
- `active`: Currently employed and eligible for payroll
- `inactive`: Temporarily suspended (leave of absence, medical leave)
- `terminated`: Employment ended, records archived

## 3. Attendance Tracking System

### Core Functionality

#### 3.1 Attendance Recording
**Methods:**
- **Individual Marking:** Company admins can mark attendance for specific labours
- **Bulk Marking:** Process multiple labours for a single day
- **Time Tracking:** Record check-in/check-out times with working hours calculation
- **Overtime Tracking:** Automatic calculation of overtime hours

**Attendance Types:**
- `present`: Full day attendance
- `absent`: No attendance recorded
- `half_day`: Partial attendance (0.5 working day)

#### 3.2 Working Hours Calculation
**Formula:**
```
Working Hours = Check-out Time - Check-in Time - Break Time
Overtime Hours = MAX(0, Working Hours - Standard Working Hours)
```

**Standard Assumptions:**
- Standard working day: 8 hours
- Overtime rate: 1.5x base hourly rate
- Break time: Not deducted (can be configured)

#### 3.3 Attendance Analytics
**Reports Available:**
- Daily attendance summary (total present/absent/half-day)
- Monthly attendance patterns
- Individual labour attendance history
- Overtime hours tracking
- Working hours distribution

#### 3.4 Leave Management (Enhanced Feb 2026)
**Leave Types:**
- Sick Leave (10 days/year)
- Casual Leave (12 days/year)
- Annual Leave (15 days/year)
- Unpaid Leave (unlimited with approval)

**Features:**
- Leave balance tracking per labour (yearly quota)
- Leave approval workflow (approve/reject)
- Leave quota calculation
- Leave statistics for company

**API Endpoints:**
- `POST /api/v1/company/leave-requests/{id}/approve`
- `POST /api/v1/company/leave-requests/{id}/reject`
- `GET /api/v1/company/leave-requests/{labourId}/balance`
- `GET /api/v1/company/leave-requests/statistics`
- `GET /api/v1/company/leave-requests/pending`

## 4. Salary & Payroll Management

### Salary Calculation Engine

#### 4.1 Salary Components
**Earnings:**
- **Basic Salary:** Daily wage rate × Present days
- **Overtime Amount:** Overtime hours × Hourly rate × 1.5
- **Allowances:** Conveyance, HRA (configurable per company)

**Deductions:**
- **PF Employee Contribution:** 12% of basic salary
- **ESI Employee Contribution:** 0.75% of gross salary (max ₹1500)
- **Advance Repayments:** Monthly installments from approved advances
- **Other Deductions:** Loans, fines, etc.

#### 4.2 Payroll Processing
**Monthly Process:**
1. **Data Collection:** Gather attendance, overtime, and advance data
2. **Calculation:** Compute all earnings and deductions
3. **Approval:** Auto-approval for bulk processing, manual for individual
4. **Payment Processing:** Mock payment gateway integration
5. **Record Keeping:** Store salary records with transaction IDs
6. **Slip Generation:** PDF salary slips for download

#### 4.3 Salary Slip Generation
**PDF Features:**
- Company and employee details
- Salary breakdown (earnings and deductions)
- Net payable amount
- Payment status and date
- Bank transfer details
- Digital signature support

#### 4.4 Bulk Salary Processing
**Features:**
- Process all active labours for a month simultaneously
- Automatic invoice generation for total payroll amount
- Error handling with partial success reporting
- Transaction logging for audit trails

## 5. Advance Management System

### Advance Lifecycle

#### 5.1 Advance Request & Approval
**Process:**
1. **Request Submission:** Labour submits advance request with reason and amount
2. **Approval Workflow:** Company admin reviews and approves/rejects
3. **Repayment Planning:** Define monthly deduction amounts and duration
4. **Payment Disbursement:** Advance amount paid to labour

#### 5.2 Repayment Tracking
**Automatic Deductions:**
- Monthly salary deductions based on approved repayment plan
- Balance tracking with opening/closing balances
- Overdue handling and interest calculations (if applicable)
- Early repayment options

#### 5.3 Advance Balance Management
**Monthly Balance Calculation:**
```
Opening Balance = Previous Month Closing Balance
Advance Taken = New advances approved this month
Advance Repaid = Deductions from salary
Closing Balance = Opening + Taken - Repaid
```

**Balance History:**
- Complete audit trail of all advance transactions
- Monthly balance summaries
- Outstanding balance tracking
- Repayment schedule adherence

#### 5.4 Advance Workflow (Enhanced Feb 2026)
**New Features:**
- `approve` - Approve advance request
- `reject` - Reject advance request with reason
- `pending` - Get all pending advances
- `statistics` - Get advance statistics

**API Endpoints:**
- `POST /api/v1/company/labour-advances/{id}/approve`
- `POST /api/v1/company/labour-advances/{id}/reject`
- `GET /api/v1/company/labour-advances/pending`
- `GET /api/v1/company/labour-advances/statistics`

## 6. Compliance Management

### GST Filing Automation

#### 6.1 GST Return Types Supported
- **GSTR-1:** Monthly outward supplies (sales invoices)
- **GSTR-3B:** Monthly summary return
- **GSTR-9:** Annual return

#### 6.2 GST Calculation Logic
**For Construction Services (18% GST):**
- Service Accounting Code (SAC): 995412
- Tax rates: CGST 9% + SGST 9% (intra-state)
- IGST 18% (inter-state supplies)

**Automatic Data Extraction:**
- Invoice data aggregation by period
- Tax amount calculations
- Recipient GSTIN validation
- SAC code assignment

#### 6.3 GST Filing Process
1. **Data Generation:** Automatic extraction from invoices
2. **CSV Generation:** Portal-ready CSV files
3. **Filing Tracking:** Status updates and deadline monitoring
4. **Payment Integration:** Challan generation and tracking

### PF/ESI Filing Automation

#### 6.4 PF Compliance
**Establishment Registration:**
- Automatic PF code generation
- Employee contribution tracking (12%)
- Employer contribution calculation (13.15%)
- Monthly filing preparation

**PF Return Types:**
- Monthly ECR (Electronic Challan cum Return)
- Annual PF statements
- Form 12A and 3A generation

#### 6.5 ESI Compliance
**Coverage:**
- Employees earning up to ₹21,000/month
- Automatic eligibility checking
- Contribution calculation (0.75% employee, 3.25% employer)
- Monthly return filing

#### 6.6 Minimum Wage Compliance
**Features:**
- State-wise minimum wage database
- Skill-level based wage categories
- Compliance checking against current wages
- Automated reporting for violations

## 7. Invoice Management

### Company Invoices

#### 7.1 Invoice Types
- **Custom Invoices:** Client billing for services
- **Salary Invoices:** Automatic payroll invoices
- **GST Filing Invoices:** Compliance fee invoices

#### 7.2 Invoice Generation
**Custom Invoice Process:**
1. Client details and billing information
2. Line items with descriptions, quantities, rates, and taxes
3. Automatic tax calculation (GST)
4. PDF generation with company branding
5. Email delivery and payment tracking

#### 7.3 Invoice Lifecycle
- **Draft:** Initial creation state
- **Sent:** Delivered to client
- **Paid:** Payment received
- **Overdue:** Past due date
- **Cancelled:** Invoice voided

### Salary Invoice Automation
**Automatic Generation:**
- Monthly payroll summary invoice
- Individual salary breakdown
- Compliance cost inclusion
- Tax calculations for payroll services

## 8. Job Portal & Recruitment

### Job Management

#### 8.1 Job Posting
**Features:**
- Company job posting with detailed requirements
- Location-based and skill-based filtering
- Application deadline management
- Salary range specification
- Employment type categorization

#### 8.2 Job Applications
**Application Process:**
- Labour browsing available positions
- Online application submission
- Document attachment support
- Application status tracking
- Interview scheduling integration

#### 8.3 Recruitment Workflow
- Application review and shortlisting
- Interview scheduling and feedback
- Offer letter generation
- Onboarding integration

#### 8.4 Application Workflow (Enhanced Feb 2026)
**New Features:**
- `shortlist` - Shortlist candidate for interview
- `schedule-interview` - Schedule interview date, time, location
- `approve` - Approve application after interview
- `reject` - Reject application with reason
- `extend-offer` - Extend job offer with salary and start date

**Application Statuses:**
- `pending` → `shortlisted` → `interview_scheduled` → `approved` → `offer_extended`
- `rejected` (at any stage)

## 9. Subscription & Billing System

### Subscription Model

#### 9.1 Plan Types
**Available Plans:**
- **Starter:** Basic features, limited labours
- **Professional:** Full feature access, higher limits
- **Enterprise:** Unlimited usage, premium support

#### 9.2 Feature Gating
**Subscription-based Features:**
- Labour management limits
- GST filing access
- PF/ESI filing access
- Advanced reporting
- Priority support

#### 9.3 Billing Management
**Features:**
- Automatic billing cycle management
- Payment gateway integration
- Invoice generation
- Subscription renewal handling
- Trial period management
- Plan upgrade/downgrade

### Payment Processing
**Supported Methods:**
- Bank transfer integration
- UPI payments
- Credit/debit cards
- Digital wallet payments

#### 9.4 Dynamic Payment Gateway (Enhanced Feb 2026)
**New Features:**
- Company-specific payment gateway configuration
- System default gateway for labour registration
- Support for Razorpay, Stripe, Paytm, Cashfree
- UPI/Bank transfer for salary payments
- Webhook handling for payment status
- Refund processing

**Payment Flow:**
- **Company Subscription** → Uses Company Gateway (falls back to System Gateway)
- **Salary Payment** → Uses Company's configured gateway
- **Labour Registration** → Uses System default gateway

**API Endpoints:**
- `POST /api/v1/company/payments/process-subscription` - Process subscription payment
- `POST /api/v1/company/payments/process-salary` - Process salary payment
- `POST /api/v1/company/payments/bulk-salary` - Process bulk salary payments
- `POST /api/v1/payments/webhook` - Handle payment gateway webhook
- `POST /api/v1/payments/{id}/refund` - Process refund
- `GET /api/v1/company/payments/statistics` - Get payment statistics

## 10. Notification System

### Notification Types

#### 10.1 System Notifications
- Salary payment confirmations
- Advance approval/rejection
- Leave request status updates
- Compliance deadline reminders
- Subscription expiry warnings

#### 10.2 Auto-Notification Triggers (Enhanced Feb 2026)
**New Automated Notifications:**
- `salary_processed` - When salary is processed
- `advance_requested` - When labour requests advance
- `advance_approved` - When advance is approved
- `advance_rejected` - When advance is rejected
- `leave_requested` - When labour applies for leave
- `leave_approved` - When leave is approved
- `leave_rejected` - When leave is rejected
- `subscription_expiring` - Days before subscription expires
- `trial_ending` - Trial period ending reminder
- `attendance_alert` - Attendance related alerts

**API Endpoints:**
- `GET /api/v1/notifications` - List notifications
- `GET /api/v1/notifications/unread-count` - Get unread count
- `POST /api/v1/notifications/{id}/mark-read` - Mark as read
- `POST /api/v1/notifications/mark-all-read` - Mark all as read

#### 10.3 Communication Channels
- **In-app Notifications:** Dashboard alerts
- **Email Notifications:** Important updates
- **SMS Integration:** Critical alerts (future feature)

#### 10.4 Notification Management
- Read/unread status tracking
- Notification preferences
- Bulk notification sending
- Notification history and archiving

## 11. Audit & Reporting

### Audit Logging

#### 11.1 Comprehensive Tracking
**Audited Actions:**
- User authentication events
- Data modifications (create/update/delete)
- Financial transactions
- Compliance filings
- System configuration changes

#### 11.2 Audit Trail Features
- Timestamp recording
- User identification
- IP address logging
- Action details and metadata
- Change history tracking

### Reporting System

#### 11.3 Available Reports
**Operational Reports:**
- Attendance summaries
- Salary payment reports
- Advance balance reports
- Compliance filing status

**Financial Reports:**
- Payroll cost analysis
- GST liability reports
- PF/ESI contribution reports
- Invoice and payment summaries

**HR Reports:**
- Labour turnover analysis
- Performance metrics
- Leave utilization reports
- Recruitment pipeline reports

## 12. Security & Data Protection

### Data Security Measures

#### 12.1 Encryption
- Password hashing with bcrypt
- Sensitive data encryption at rest
- TLS encryption for data in transit
- API token security

#### 12.2 Access Control
- Multi-factor authentication support
- Session management with automatic expiry
- IP-based access restrictions
- Role-based data filtering

#### 12.3 Data Privacy
- GDPR compliance features
- Data retention policies
- Right to data portability
- Data deletion on request

## 13. Integration Capabilities

### External System Integration

#### 13.1 Payment Gateways
- Razorpay integration
- Stripe payment processing
- Bank API integration
- UPI payment support

#### 13.2 Government Portals
- GST portal API integration
- PF/ESI portal connectivity
- Aadhaar verification services
- Bank account validation

#### 13.3 Third-party Services
- SMS gateway integration
- Email service providers
- Document verification services
- Background check APIs

## 14. Performance & Scalability

### System Performance

#### 14.1 Optimization Features
- Database query optimization
- Caching layer implementation
- Queue-based processing for heavy operations
- Background job processing
- CDN integration for static assets

#### 14.2 Scalability Measures
- Horizontal scaling support
- Database sharding capabilities
- Microservices architecture preparation
- Cloud-native deployment ready

## 15. Testing & Quality Assurance

### Test Coverage

#### 15.1 Test Categories
- **Unit Tests:** Individual component testing
- **Feature Tests:** End-to-end workflow testing
- **API Tests:** Endpoint validation
- **Integration Tests:** External service testing

#### 15.2 Test Automation
- PHPUnit test framework
- Continuous integration pipeline
- Automated deployment testing
- Performance testing suite

## Conclusion

The Labour Management System provides a comprehensive, scalable solution for construction and industrial companies to manage their workforce efficiently. With robust compliance automation, comprehensive payroll management, and modern SaaS architecture, it addresses the critical needs of labour-intensive industries while ensuring regulatory compliance and operational efficiency.

The system's modular design allows for easy customization and extension to meet specific business requirements while maintaining high standards of security, performance, and user experience.