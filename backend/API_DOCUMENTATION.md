# Labour Management System API Documentation

## Overview
This API provides comprehensive labour management functionality with role-based access control for companies, labours, and system administrators.

**Base URL:** `http://localhost:8000/api`
**API Version:** v1 (use `/api/v1/` prefix for versioned endpoints)
**Authentication:** Laravel Sanctum (Bearer Token)
**Format:** JSON
**Framework:** Laravel 11
**Status:** ✅ All endpoints tested and functional (83/83 tests passing)

## 📋 Recent Updates (v1.1.0)

### ✅ **Test Suite Status**
- **83 tests passing** across all modules
- **0 test failures**
- Comprehensive coverage for all business operations

### 🔧 **New Features Added (Feb 2026)**
- **Job Application Management**: Shortlist, schedule interview, approve, reject, extend job offer
- **Enhanced Leave Management**: Approve/reject requests, balance check, statistics
- **Enhanced Advance Management**: Approve/reject advances, statistics
- **Application Statistics**: Get job application statistics for company
- **Payment Gateway**: Company-specific and system-wide payment credentials

### � **Key Improvements**
- **Data Filtering**: All endpoints properly filter data by authenticated user/company
- **Route Consistency**: Standardized API resource usage across all controllers
- **Error Handling**: Enhanced error responses with detailed messages
- **Security**: Proper role-based access control implemented
- **Validation**: Comprehensive request validation for all endpoints

### �🗄️ **Database Schema**
- Updated attendance table with correct field names (`attendance_date`, `check_in_time`, `check_out_time`)
- Labour overtime table with proper nullable constraints
- Leave requests table with all required fields
- Proper foreign key relationships maintained

## Authentication

### Login
```http
POST /api/login
Content-Type: application/json

{
  "email": "admin@labourmanagement.com",
  "password": "admin123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "Super Admin",
    "email": "admin@labourmanagement.com",
    "roles": [
      {
        "id": 1,
        "name": "super_admin",
        "display_name": "Super Administrator"
      }
    ]
  },
  "token": "1|abc123...",
  "token_type": "Bearer"
}
```

### Logout
```http
POST /api/logout
Authorization: Bearer {token}
```

### Register (Admin Only)
```http
POST /api/register
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "company"
}
```

### Get Profile
```http
GET /api/profile
Authorization: Bearer {token}
```

### Refresh Token
```http
POST /api/refresh-token
Authorization: Bearer {token}
```

## API Endpoints

### Authentication Required
All endpoints below require `Authorization: Bearer {token}` header.

---

## 👑 Super Admin Endpoints (`/api/v1/admin/`)

### Users Management

#### List All Users
```http
GET /api/v1/admin/users?page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Query Parameters:**
- `page` (optional): Page number for pagination (default: 1)
- `per_page` (optional): Records per page (default: 15, max: 100)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Super Admin",
      "email": "admin@labourmanagement.com",
      "phone": "+1234567890",
      "role": "super_admin",
      "is_active": true,
      "email_verified": true,
      "last_login_at": "2026-01-08T10:30:00.000000Z",
      "created_at": "2026-01-01T00:00:00.000000Z",
      "updated_at": "2026-01-08T10:30:00.000000Z",
      "roles": [
        {
          "id": 1,
          "name": "super_admin",
          "display_name": "Super Administrator"
        }
      ],
      "status": "active",
      "profile_complete": true
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 25,
    "last_page": 2
  }
}
```

#### Create User
```http
POST /api/v1/admin/users
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "+1234567890",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "company",
  "is_active": true
}
```

**Request Body:**
- `name` (required): User's full name
- `email` (required): User's email address (unique)
- `phone` (optional): User's phone number
- `password` (required): User's password (min 8 characters)
- `password_confirmation` (required): Password confirmation
- `role` (optional): User role (super_admin, company, labour)
- `is_active` (optional): User active status (default: true)

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+1234567890",
    "role": "company",
    "is_active": true,
    "email_verified": false,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z",
    "roles": [],
    "status": "active",
    "profile_complete": false
  }
}
```

#### Get User Details
```http
GET /api/v1/admin/users/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+1234567890",
    "role": "company",
    "is_active": true,
    "email_verified": false,
    "last_login_at": null,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z",
    "roles": [],
    "company": null,
    "labour_profile": null,
    "status": "active",
    "profile_complete": false
  }
}
```

#### Update User
```http
PUT /api/v1/admin/users/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "John Doe Updated",
  "email": "john.updated@example.com",
  "phone": "+1234567891",
  "role": "labour",
  "is_active": false
}
```

**Request Body:**
- `name` (optional): User's full name
- `email` (optional): User's email address (unique)
- `phone` (optional): User's phone number
- `password` (optional): New password (min 8 characters)
- `password_confirmation` (optional): Password confirmation
- `role` (optional): User role (super_admin, company, labour)
- `is_active` (optional): User active status

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe Updated",
    "email": "john.updated@example.com",
    "phone": "+1234567891",
    "role": "labour",
    "is_active": false,
    "email_verified": false,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:05:00.000000Z",
    "roles": [],
    "status": "inactive",
    "profile_complete": false
  }
}
```

#### Delete User
```http
DELETE /api/v1/admin/users/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "message": "User deleted successfully"
}
```

### Companies Management

#### List All Companies
```http
GET /api/v1/admin/companies?page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Query Parameters:**
- `page` (optional): Page number for pagination (default: 1)
- `per_page` (optional): Records per page (default: 15, max: 100)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "name": "ABC Construction Ltd",
      "email": "admin@abcconstruction.com",
      "phone": "9876543210",
      "industry": "Construction",
      "address": "123 Main Street, Mumbai, Maharashtra",
      "city": "Mumbai",
      "state": "Maharashtra",
      "pincode": "400001",
      "gst_number": "22AAAAA0000A1Z5",
      "pan_number": "AAAAA0000A",
      "is_active": true,
      "created_at": "2026-01-01T00:00:00.000000Z",
      "updated_at": "2026-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 10,
    "last_page": 1
  }
}
```

#### Create Company
```http
POST /api/v1/admin/companies
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "user_id": 2,
  "name": "ABC Construction Ltd",
  "email": "admin@abcconstruction.com",
  "phone": "9876543210",
  "industry": "Construction",
  "address": "123 Main Street, Mumbai, Maharashtra",
  "city": "Mumbai",
  "state": "Maharashtra",
  "pincode": "400001",
  "gst_number": "22AAAAA0000A1Z5",
  "pan_number": "AAAAA0000A",
  "is_active": true
}
```

**Request Body:**
- `user_id` (required): Associated user ID
- `name` (required): Company name
- `email` (required): Company email (unique)
- `phone` (optional): Company phone number
- `industry` (optional): Industry type
- `address` (optional): Company address
- `city` (optional): City
- `state` (optional): State
- `pincode` (optional): PIN code
- `gst_number` (optional): GST number (unique)
- `pan_number` (optional): PAN number (unique)
- `is_active` (optional): Company active status (default: true)

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 2,
    "name": "ABC Construction Ltd",
    "email": "admin@abcconstruction.com",
    "phone": "9876543210",
    "industry": "Construction",
    "address": "123 Main Street, Mumbai, Maharashtra",
    "city": "Mumbai",
    "state": "Maharashtra",
    "pincode": "400001",
    "gst_number": "22AAAAA0000A1Z5",
    "pan_number": "AAAAA0000A",
    "is_active": true,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z"
  }
}
```

#### Get Company Details
```http
GET /api/v1/admin/companies/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 2,
    "name": "ABC Construction Ltd",
    "email": "admin@abcconstruction.com",
    "phone": "9876543210",
    "industry": "Construction",
    "address": "123 Main Street, Mumbai, Maharashtra",
    "city": "Mumbai",
    "state": "Maharashtra",
    "pincode": "400001",
    "gst_number": "22AAAAA0000A1Z5",
    "pan_number": "AAAAA0000A",
    "is_active": true,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z"
  }
}
```

#### Update Company
```http
PUT /api/v1/admin/companies/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "ABC Construction Ltd Updated",
  "email": "admin.updated@abcconstruction.com",
  "phone": "9876543211",
  "industry": "Real Estate"
}
```

**Request Body:**
- `user_id` (optional): Associated user ID
- `name` (optional): Company name
- `email` (optional): Company email (unique)
- `phone` (optional): Company phone number
- `industry` (optional): Industry type
- `address` (optional): Company address
- `city` (optional): City
- `state` (optional): State
- `pincode` (optional): PIN code
- `gst_number` (optional): GST number (unique)
- `pan_number` (optional): PAN number (unique)
- `is_active` (optional): Company active status

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 2,
    "name": "ABC Construction Ltd Updated",
    "email": "admin.updated@abcconstruction.com",
    "phone": "9876543211",
    "industry": "Real Estate",
    "address": "123 Main Street, Mumbai, Maharashtra",
    "city": "Mumbai",
    "state": "Maharashtra",
    "pincode": "400001",
    "gst_number": "22AAAAA0000A1Z5",
    "pan_number": "AAAAA0000A",
    "is_active": true,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:05:00.000000Z"
  }
}
```

#### Delete Company
```http
DELETE /api/v1/admin/companies/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "message": "Company deleted successfully"
}
```

### Roles Management

#### List All Roles
```http
GET /api/v1/admin/roles?page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Query Parameters:**
- `page` (optional): Page number for pagination (default: 1)
- `per_page` (optional): Records per page (default: 15, max: 100)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "super_admin",
      "display_name": "Super Administrator",
      "description": "Full system access",
      "created_at": "2026-01-01T00:00:00.000000Z",
      "updated_at": "2026-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 3,
    "last_page": 1
  }
}
```

#### Create Role
```http
POST /api/v1/admin/roles
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "manager",
  "display_name": "Manager",
  "description": "Company management access"
}
```

**Request Body:**
- `name` (required): Role name (unique)
- `display_name` (required): Display name for the role
- `description` (optional): Role description

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 4,
    "name": "manager",
    "display_name": "Manager",
    "description": "Company management access",
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z"
  }
}
```

#### Get Role Details
```http
GET /api/v1/admin/roles/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 4,
    "name": "manager",
    "display_name": "Manager",
    "description": "Company management access",
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z"
  }
}
```

#### Update Role
```http
PUT /api/v1/admin/roles/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "display_name": "Senior Manager",
  "description": "Senior company management access"
}
```

**Request Body:**
- `name` (optional): Role name (unique)
- `display_name` (optional): Display name for the role
- `description` (optional): Role description

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 4,
    "name": "manager",
    "display_name": "Senior Manager",
    "description": "Senior company management access",
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:05:00.000000Z"
  }
}
```

#### Delete Role
```http
DELETE /api/v1/admin/roles/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "message": "Role deleted successfully"
}
```

### System Management

#### List System Settings
```http
GET /api/v1/admin/settings?page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Query Parameters:**
- `page` (optional): Page number for pagination (default: 1)
- `per_page` (optional): Records per page (default: 15, max: 100)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "key": "app_name",
      "value": "Labour Management System",
      "type": "string",
      "description": "Application name displayed in UI",
      "is_public": true,
      "created_at": "2026-01-01T00:00:00.000000Z",
      "updated_at": "2026-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 50,
    "last_page": 4
  }
}
```

#### Update Setting
```http
PUT /api/v1/admin/settings/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "value": "Updated Application Name"
}
```

**Request Body:**
- `value` (required): New value for the setting

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "key": "app_name",
    "value": "Updated Application Name",
    "type": "string",
    "description": "Application name displayed in UI",
    "is_public": true,
    "updated_at": "2026-01-08T12:00:00.000000Z"
  }
}
```

#### List Subscription Plans
```http
GET /api/v1/admin/subscription-plans?page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Query Parameters:**
- `page` (optional): Page number for pagination (default: 1)
- `per_page` (optional): Records per page (default: 15, max: 100)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Starter Plan",
      "description": "Basic plan for small companies",
      "max_labours": 25,
      "monthly_price": 999.00,
      "yearly_price": 9999.00,
      "features": ["basic_labour_management", "attendance_tracking"],
      "is_active": true,
      "created_at": "2026-01-01T00:00:00.000000Z",
      "updated_at": "2026-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 3,
    "last_page": 1
  }
}
```

#### Create Subscription Plan
```http
POST /api/v1/admin/subscription-plans
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "Enterprise Plan",
  "description": "Advanced plan for large companies",
  "max_labours": 500,
  "monthly_price": 9999.00,
  "yearly_price": 99999.00,
  "features": ["all_features", "priority_support"],
  "is_active": true
}
```

**Request Body:**
- `name` (required): Plan name
- `description` (optional): Plan description
- `max_labours` (required): Maximum number of labours allowed
- `monthly_price` (required): Monthly price
- `yearly_price` (optional): Yearly price
- `features` (required): Array of feature names
- `is_active` (optional): Plan active status (default: true)

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 4,
    "name": "Enterprise Plan",
    "description": "Advanced plan for large companies",
    "max_labours": 500,
    "monthly_price": 9999.00,
    "yearly_price": 99999.00,
    "features": ["all_features", "priority_support"],
    "is_active": true,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z"
  }
}
```

#### Update Subscription Plan
```http
PUT /api/v1/admin/subscription-plans/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "Enterprise Plan Pro",
  "monthly_price": 11999.00
}
```

**Request Body:**
- `name` (optional): Plan name
- `description` (optional): Plan description
- `max_labours` (optional): Maximum number of labours allowed
- `monthly_price` (optional): Monthly price
- `yearly_price` (optional): Yearly price
- `features` (optional): Array of feature names
- `is_active` (optional): Plan active status

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 4,
    "name": "Enterprise Plan Pro",
    "description": "Advanced plan for large companies",
    "max_labours": 500,
    "monthly_price": 11999.00,
    "yearly_price": 99999.00,
    "features": ["all_features", "priority_support"],
    "is_active": true,
    "updated_at": "2026-01-08T12:05:00.000000Z"
  }
}
```

#### Delete Subscription Plan
```http
DELETE /api/v1/admin/subscription-plans/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "message": "Subscription plan deleted successfully"
}
```

#### View Audit Logs
```http
GET /api/v1/admin/audit-logs?page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Query Parameters:**
- `user_id` (optional): Filter by user ID
- `action` (optional): Filter by action type
- `date_from`, `date_to`: Date range filter
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "action": "user_login",
      "description": "User logged in",
      "ip_address": "192.168.1.1",
      "user_agent": "Mozilla/5.0...",
      "old_values": null,
      "new_values": null,
      "created_at": "2026-01-08T10:30:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 100,
    "last_page": 7
  }
}
```

#### List Payment Credentials
```http
GET /api/v1/admin/payment-credentials?page=1&per_page=15
Authorization: Bearer {admin_token}
```

**Query Parameters:**
- `gateway_name` (optional): Filter by payment gateway
- `is_active` (optional): Filter by active status
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "gateway_name": "Razorpay",
      "api_key": "rzp_test_************",
      "api_secret": "************",
      "webhook_secret": "************",
      "is_active": true,
      "created_at": "2026-01-01T00:00:00.000000Z",
      "updated_at": "2026-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 2,
    "last_page": 1
  }
}
```

#### Add Payment Credential
```http
POST /api/v1/admin/payment-credentials
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "gateway_name": "stripe",
  "gateway_type": "payment_gateway",
  "credentials": {
    "api_key": "sk_test_************",
    "api_secret": "sk_test_************",
    "webhook_secret": "whsec_************"
  },
  "config": {
    "webhook_url": "https://yourapp.com/webhooks/payment",
    "supported_currencies": ["INR", "USD"]
  },
  "is_active": true,
  "is_test_mode": true
}
```

**Request Body:**
- `gateway_name` (required): Payment gateway name (e.g., "razorpay", "stripe", "paypal")
- `gateway_type` (required): Gateway type (e.g., "payment_gateway")
- `credentials` (optional): Array of encrypted credential data (API keys, secrets, etc.)
- `config` (optional): Array of gateway configuration settings
- `is_active` (optional): Credential active status (default: true)
- `is_test_mode` (optional): Test mode status (default: false)

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 3,
    "company_id": null,
    "gateway_name": "stripe",
    "gateway_type": "payment_gateway",
    "is_active": true,
    "is_test_mode": true,
    "last_used_at": null,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z",
    "company": null,
    "gateway_display_name": "Stripe",
    "status": "Test Mode",
    "environment": "Test/Sandbox",
    "is_production_ready": false,
    "last_used_display": "Never used"
  }
}
```

#### Update Payment Credential
```http
PUT /api/v1/admin/payment-credentials/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "gateway_name": "Stripe Updated",
  "is_active": false
}
```

**Request Body:**
- `gateway_name` (optional): Payment gateway name
- `api_key` (optional): API key
- `api_secret` (optional): API secret
- `webhook_secret` (optional): Webhook secret
- `is_active` (optional): Credential active status

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 3,
    "gateway_name": "Stripe Updated",
    "api_key": "sk_test_************",
    "api_secret": "************",
    "webhook_secret": "************",
    "is_active": false,
    "updated_at": "2026-01-08T12:05:00.000000Z"
  }
}
```

#### Delete Payment Credential
```http
DELETE /api/v1/admin/payment-credentials/{id}
Authorization: Bearer {admin_token}
```

**Response:**
```json
{
  "success": true,
  "message": "Payment credential deleted successfully"
}
```

---

## 🏢 Company Admin Endpoints (`/api/v1/company/`)

### 🔒 Subscription Requirements
**All company endpoints require an active subscription.** Companies without subscriptions will receive:
```json
{
  "success": false,
  "message": "No active subscription found. Please subscribe to a plan to access this feature.",
  "error": "NO_SUBSCRIPTION",
  "data": {
    "subscription_required": true,
    "redirect_to": "/subscription/plans"
  }
}
```

**Specific features require additional plan features:**
- GST Filing requires `gst_filing` feature
- PF/ESI Filing requires `pf_esi_filing` feature

Companies without required features will receive:
```json
{
  "success": false,
  "message": "The 'gst_filing' feature is not available in your current subscription plan.",
  "error": "FEATURE_NOT_AVAILABLE",
  "data": {
    "required_feature": "gst_filing",
    "upgrade_required": true,
    "current_plan": "Starter Plan",
    "redirect_to": "/subscription/upgrade"
  }
}
```

### Profile Management

#### Get Company Profile
```http
GET /api/v1/company/profile
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "ABC Construction Ltd",
    "email": "admin@abcconstruction.com",
    "phone": "9876543210",
    "address": "123 Main Street, Mumbai, Maharashtra",
    "industry": "Construction",
    "gst_number": "22AAAAA0000A1Z5",
    "pan_number": "AAAAA0000A",
    "status": "active",
    "created_at": "2026-01-01T00:00:00.000000Z"
  }
}
```

#### Update Company Profile
```http
PUT /api/v1/company/profile
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "ABC Construction Ltd",
  "email": "admin@abcconstruction.com",
  "phone": "9876543210",
  "address": "123 Main Street, Mumbai, Maharashtra",
  "industry": "Construction"
}
```

### Labour Management

#### List Company Labours
```http
GET /api/v1/company/labours?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `page` (optional): Page number for pagination (default: 1)
- `per_page` (optional): Records per page (default: 15, max: 100)
- `search` (optional): Search by name, email, or employee_id
- `status` (optional): Filter by status (active, inactive)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "employee_id": "EMP001",
      "full_name": "John Doe",
      "email": "john@example.com",
      "phone": "9876543210",
      "designation": "Mason",
      "department": "Construction",
      "status": "active",
      "current_employer_id": 1,
      "created_at": "2026-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 25,
    "last_page": 2
  }
}
```

#### Add Labour to Company
```http
POST /api/v1/company/labours
Authorization: Bearer {token}
Content-Type: application/json

{
  "user_id": 3,
  "full_name": "John Doe",
  "aadhar_number": "123456789012",
  "pan_number": "AAAAA0000A",
  "phone": "9876543210",
  "address": "123 Street, City, State",
  "city": "Mumbai",
  "date_of_birth": "1990-01-01",
  "gender": "male",
  "bank_name": "State Bank of India",
  "account_number": "123456789012",
  "ifsc_code": "SBIN0001234",
  "joining_date": "2026-01-15",
  "salary": 15000.00,
  "is_active": true
}
```

**Request Body:**
- `user_id` (required): Associated user ID
- `full_name` (required): Labour's full name
- `aadhar_number` (required): 12-digit Aadhaar number (unique)
- `pan_number` (required): 10-character PAN number (unique)
- `phone` (optional): Phone number
- `address` (optional): Address
- `city` (optional): City
- `date_of_birth` (optional): Date of birth (YYYY-MM-DD, before today)
- `gender` (optional): Gender (male, female, other)
- `bank_name` (optional): Bank name
- `account_number` (optional): Bank account number
- `ifsc_code` (optional): IFSC code
- `joining_date` (optional): Joining date (YYYY-MM-DD)
- `salary` (optional): Basic salary (numeric, minimum 0)
- `is_active` (optional): Active status (default: true)

#### Get Labour Details
```http
GET /api/v1/company/labours/{id}
Authorization: Bearer {token}
```

#### Get Comprehensive Labour Profile
```http
GET /api/v1/company/labours/{id}/profile
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "basic_info": {
      "id": 1,
      "employee_id": "EMP001",
      "full_name": "John Doe",
      "email": "john@example.com",
      "phone": "9876543210",
      "date_of_birth": "1990-01-01",
      "gender": "male",
      "address": "123 Street, City, State",
      "designation": "Mason",
      "department": "Construction",
      "basic_salary": 15000.00,
      "bank_account_number": "****789012",
      "bank_name": "State Bank of India",
      "ifsc_code": "SBIN0001234",
      "aadhar_number": "****789012",
      "pan_number": "AAAAA0000A",
      "status": "active",
      "created_at": "2026-01-01T00:00:00.000000Z"
    },
    "documents": [
      {
        "id": 1,
        "document_type": "aadhar_card",
        "document_number": "123456789012",
        "issue_date": "2020-01-01",
        "expiry_date": "2040-01-01",
        "file_path": "/storage/documents/aadhar_123.pdf",
        "status": "active",
        "created_at": "2026-01-01T00:00:00.000000Z"
      }
    ],
    "attendances": {
      "summary": {
        "total_records": 22,
        "present_days": 20,
        "absent_days": 1,
        "half_days": 1,
        "total_working_hours": 176.5,
        "total_overtime_hours": 15.5
      },
      "records": [
        {
          "id": 1,
          "attendance_date": "2026-01-15",
          "check_in_time": "09:00:00",
          "check_out_time": "18:00:00",
          "working_hours": 8.5,
          "overtime_hours": 2.0,
          "status": "present",
          "notes": "Regular working day",
          "marked_by": 2,
          "created_at": "2026-01-15T18:00:00.000000Z"
        }
      ]
    },
    "salaries": {
      "summary": {
        "total_records": 12,
        "last_salary": {
          "month": "2026-01-01",
          "net_salary": 15300.00,
          "status": "paid"
        },
        "total_earned": 183600.00
      },
      "records": [
        {
          "id": 1,
          "salary_month": "2026-01-01",
          "basic_salary": 15000.00,
          "overtime_amount": 2250.00,
          "gross_salary": 17250.00,
          "total_deductions": 1950.00,
          "net_salary": 15300.00,
          "transaction_id": "TXN_1735689600_123456",
          "status": "paid",
          "paid_at": "2026-01-15T10:00:00.000000Z",
          "created_at": "2026-01-15T10:00:00.000000Z"
        }
      ]
    },
    "advances": {
      "summary": {
        "total_records": 2,
        "total_advance_amount": 10000.00,
        "pending_amount": 3333.33,
        "approved_count": 2,
        "paid_count": 1
      },
      "records": [
        {
          "id": 1,
          "advance_amount": 5000.00,
          "reason": "Medical emergency",
          "requested_date": "2026-01-10",
          "repayment_months": 3,
          "monthly_deduction": 1666.67,
          "status": "approved",
          "paid": true,
          "approved_by": 2,
          "approved_at": "2026-01-10T09:00:00.000000Z",
          "created_at": "2026-01-10T08:00:00.000000Z"
        }
      ]
    },
    "advance_balances": {
      "summary": {
        "total_records": 12,
        "current_outstanding": 3000.00,
        "total_advance_taken": 15000.00,
        "total_advance_repaid": 12000.00
      },
      "records": [
        {
          "id": 1,
          "balance_month": "2026-01-01",
          "opening_balance": 0.00,
          "advance_taken": 10000.00,
          "advance_repaid": 7000.00,
          "closing_balance": 3000.00,
          "advance_details": [
            {
              "advance_id": 1,
              "amount": 5000.00,
              "date": "2026-01-05"
            },
            {
              "advance_id": 2,
              "amount": 5000.00,
              "date": "2026-01-10"
            }
          ],
          "repayment_details": [
            {
              "salary_id": 1,
              "amount": 7000.00,
              "month": "2026-01"
            }
          ],
          "created_at": "2026-01-31T23:59:59.000000Z"
        }
      ]
    },
    "overtimes": {
      "summary": {
        "total_records": 5,
        "total_overtime_hours": 15.0,
        "total_overtime_amount": 2250.00,
        "approved_count": 4,
        "pending_count": 1
      },
      "records": [
        {
          "id": 1,
          "overtime_date": "2026-01-15",
          "overtime_hours": 3.0,
          "hourly_rate": 150.00,
          "overtime_amount": 450.00,
          "description": "Project deadline work",
          "status": "approved",
          "approved_by": 2,
          "created_at": "2026-01-15T18:00:00.000000Z"
        }
      ]
    },
    "leave_requests": {
      "summary": {
        "total_requests": 3,
        "approved_count": 2,
        "pending_count": 1,
        "rejected_count": 0,
        "total_leave_days": 5
      },
      "records": [
        {
          "id": 1,
          "leave_type": "sick_leave",
          "start_date": "2026-01-20",
          "end_date": "2026-01-22",
          "total_days": 3,
          "reason": "Medical treatment",
          "contact_number": "9876543210",
          "emergency_contact": "Jane Doe - 9876543211",
          "status": "approved",
          "approved_by": 2,
                    "created_at": "2026-01-18T10:00:00.000000Z"
        }
      ]
    },
    "current_month_projections": {
      "current_month": "2026-01",
      "days_worked": 15.5,
      "daily_wage_rate": 500.00,
      "basic_salary_earned": 7750.00,
      "overtime_hours": 8.5,
      "overtime_rate": 93.75,
      "overtime_earnings": 796.88,
      "gross_earnings": 8546.88,
      "pf_deduction": 930.00,
      "esi_deduction": 64.10,
      "advance_deductions": 3000.00,
      "total_deductions": 3994.10,
      "net_pending_salary": 4552.78,
      "calculation_date": "2026-01-08T14:21:00.000000Z"
    }
  }
}
```

#### Get Advance Balance History
```http
GET /api/v1/company/labours/{id}/advance-balances?page=1&per_page=12
Authorization: Bearer {token}
```

**Query Parameters:**
- `page` (optional): Page number for pagination (default: 1)
- `per_page` (optional): Records per page (default: 12, max: 50)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "balance_month": "2026-01-01",
      "opening_balance": 0.00,
      "advance_taken": 10000.00,
      "advance_repaid": 7000.00,
      "closing_balance": 3000.00,
      "advance_details": [
        {
          "advance_id": 1,
          "amount": 5000.00,
          "date": "2026-01-05"
        }
      ],
      "repayment_details": [
        {
          "salary_id": 1,
          "amount": 7000.00,
          "month": "2026-01"
        }
      ],
      "created_at": "2026-01-31T23:59:59.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 12,
    "total": 12,
    "last_page": 1
  },
  "summary": {
    "current_outstanding": 3000.00,
    "total_advance_taken": 15000.00,
    "total_advance_repaid": 12000.00
  }
}
```

#### Update Labour
```http
PUT /api/v1/company/labours/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "full_name": "John Doe Updated",
  "phone": "9876543211",
  "designation": "Senior Mason"
}
```

#### Get Labour Attendance
```http
GET /api/v1/company/labours/{labourId}/attendance?month=2026-01
Authorization: Bearer {token}
```

**Query Parameters:**
- `month` (optional): Filter by month (YYYY-MM format)
- `page` (optional): Page number
- `per_page` (optional): Records per page

### Attendance Management

#### List Attendance Records
```http
GET /api/v1/company/attendance?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `labour_id` (optional): Filter by specific labour
- `month` (optional): Filter by month (YYYY-MM)
- `status` (optional): Filter by status (present, absent, half_day)
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "company_id": 1,
      "labour_id": 1,
      "attendance_date": "2026-01-15",
      "check_in_time": "09:00:00",
      "check_out_time": "18:00:00",
      "working_hours": 8.5,
      "overtime_hours": 2.0,
      "status": "present",
      "notes": "Regular working day",
      "marked_by": 2,
      "marked_by_type": "company",
      "labour": {
        "id": 1,
        "employee_id": "EMP001",
        "full_name": "John Doe"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 25,
    "last_page": 2
  }
}
```

#### Mark Individual Attendance
```http
POST /api/v1/company/labours/{labourId}/mark-attendance
Authorization: Bearer {token}
Content-Type: application/json

{
  "attendance_date": "2026-01-15",
  "status": "present",
  "check_in_time": "09:00:00",
  "check_out_time": "18:00:00",
  "working_hours": 8.5,
  "overtime_hours": 2.0,
  "notes": "Regular working day"
}
```

**Request Body:**
- `attendance_date` (required): Date of attendance (YYYY-MM-DD)
- `status` (required): Attendance status (present, absent, half_day)
- `check_in_time` (optional): Check-in time (HH:MM:SS)
- `check_out_time` (optional): Check-out time (HH:MM:SS)
- `working_hours` (optional): Total working hours (0-24)
- `overtime_hours` (optional): Overtime hours (0-24)
- `notes` (optional): Additional notes

#### Bulk Mark Attendance
```http
POST /api/v1/company/attendance/bulk-mark
Authorization: Bearer {token}
Content-Type: application/json

{
  "attendance_date": "2026-01-15",
  "attendances": [
    {
      "labour_id": 1,
      "status": "present",
      "check_in_time": "09:00:00",
      "check_out_time": "18:00:00",
      "working_hours": 8.5,
      "overtime_hours": 2.0,
      "notes": "Regular working day"
    },
    {
      "labour_id": 2,
      "status": "present",
      "check_in_time": "09:00:00",
      "check_out_time": "17:30:00",
      "working_hours": 8.0,
      "overtime_hours": 0.5,
      "notes": "Half day overtime"
    },
    {
      "labour_id": 3,
      "status": "absent",
      "notes": "Medical leave"
    }
  ]
}
```

**Request Body:**
- `attendance_date` (required): Date for bulk attendance (YYYY-MM-DD)
- `attendances` (required): Array of attendance records
  - `labour_id` (required): Labour ID
  - `status` (required): Attendance status
  - `check_in_time`, `check_out_time`, `working_hours`, `overtime_hours`, `notes` (optional)

**Response:**
```json
{
  "message": "Bulk attendance processed successfully",
  "data": {
    "total_processed": 3,
    "success_count": 3,
    "error_count": 0,
    "results": [
      {
        "labour_id": 1,
        "action": "created",
        "attendance_id": 123,
        "status": "success"
      },
      {
        "labour_id": 2,
        "action": "created",
        "attendance_id": 124,
        "status": "success"
      },
      {
        "labour_id": 3,
        "action": "created",
        "attendance_id": 125,
        "status": "success"
      }
    ]
  }
}
```

#### Get Attendance Summary
```http
GET /api/v1/company/attendance/summary?date=2026-01-15
Authorization: Bearer {token}
```

**Query Parameters:**
- `date` (required): Date for attendance summary (YYYY-MM-DD)

**Response:**
```json
{
  "success": true,
  "data": {
    "date": "2026-01-15",
    "total_labours": 25,
    "present_count": 22,
    "absent_count": 2,
    "half_day_count": 1,
    "total_working_hours": 176.5,
    "total_overtime_hours": 15.5,
    "marked_attendance": 25
  }
}
```

#### Mark Single Attendance (Legacy)
```http
POST /api/v1/company/attendance
Authorization: Bearer {token}
Content-Type: application/json

{
  "labour_id": 1,
  "attendance_date": "2026-01-15",
  "check_in_time": "09:00:00",
  "check_out_time": "18:00:00",
  "working_hours": 8.5,
  "status": "present",
  "notes": "Regular working day"
}
```

### Salary Management

#### List Salary Records
```http
GET /api/v1/company/salaries?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `labour_id` (optional): Filter by labour
- `month` (optional): Filter by salary month (YYYY-MM)
- `status` (optional): Filter by status (pending, approved, paid)
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "company_id": 1,
      "labour_id": 1,
      "salary_month": "2026-01-01",
      "basic_salary": 15000.00,
      "overtime_amount": 2250.00,
      "gross_salary": 17250.00,
      "total_deductions": 1950.00,
      "net_salary": 15300.00,
      "transaction_id": "TXN_1735689600_123456",
      "status": "paid",
      "paid_at": "2026-01-15T10:00:00.000000Z",
      "labour": {
        "id": 1,
        "employee_id": "EMP001",
        "full_name": "John Doe"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 25,
    "last_page": 2
  }
}
```

#### Process Bulk Salaries
```http
POST /api/v1/company/salaries/bulk-process
Authorization: Bearer {token}
Content-Type: application/json

{
  "year_month": "2026-01"
}
```

**Request Body:**
- `year_month` (required): Month for salary processing (YYYY-MM format)

**Response:**
```json
{
  "message": "Bulk salary processing completed",
  "data": {
    "total_processed": 25,
    "success_count": 23,
    "error_count": 2,
    "results": [
      {
        "labour_id": 1,
        "labour_name": "John Doe",
        "salary_id": 123,
        "net_salary": 15300.00,
        "status": "success"
      }
    ]
  }
}
```

#### Process Individual Salary
```http
POST /api/v1/company/labours/{labourId}/process-salary
Authorization: Bearer {token}
Content-Type: application/json

{
  "year_month": "2026-01"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Resource created successfully",
  "data": {
    "id": 123,
    "company_id": 1,
    "labour_id": 1,
    "salary_month": "2026-01-01",
    "basic_salary": 15000.00,
    "net_salary": 15300.00,
    "transaction_id": null,
    "status": "pending"
  }
}
```

#### Download Individual Salary Slip
```http
GET /api/v1/company/salaries/{id}/download-slip
Authorization: Bearer {token}
```

**Response:** Downloads PDF file directly

#### Download Master Salary Slip
```http
GET /api/v1/company/salaries/download-master-slip?year_month=2026-01
Authorization: Bearer {token}
```

**Query Parameters:**
- `year_month` (required): Month for which to generate master salary slip (YYYY-MM format)

**Response:** Downloads PDF file containing salary records for all labours in the company for the specified month

### Job Management

#### List Job Posts
```http
GET /api/v1/company/job-posts?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `status` (optional): Filter by status (active, inactive, expired)
- `page`, `per_page`: Pagination

#### Create Job Post
```http
POST /api/v1/company/job-posts
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Mason Required",
  "description": "Experienced mason needed for construction project",
  "requirements": "2+ years experience, own tools preferred",
  "location": "Mumbai, Maharashtra",
  "salary_min": 15000,
  "salary_max": 25000,
  "job_type": "full_time",
  "experience_level": "intermediate",
  "application_deadline": "2026-02-15",
  "is_active": true
}
```

#### List Job Applications
```http
GET /api/v1/company/job-applications?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `status` (optional): Filter by status (pending, accepted, rejected)
- `job_post_id` (optional): Filter by specific job post
- `page`, `per_page`: Pagination

#### Get Job Application Statistics
```http
GET /api/v1/company/job-applications/statistics
Authorization: Bearer {token}
```

**Response:**
```json
{
  "total_applications": 10,
  "pending": 5,
  "shortlisted": 2,
  "interview_scheduled": 1,
  "approved": 1,
  "offer_extended": 1,
  "rejected": 0,
  "withdrawn": 0
}
```

#### Get Pending Applications
```http
GET /api/v1/company/job-applications/pending
Authorization: Bearer {token}
```

#### Shortlist Job Application
```http
POST /api/v1/company/job-applications/{id}/shortlist
Authorization: Bearer {token}
```

**Response:**
```json
{
  "message": "Application shortlisted successfully",
  "data": { ... }
}
```

#### Schedule Interview
```http
POST /api/v1/company/job-applications/{id}/schedule-interview
Authorization: Bearer {token}
Content-Type: application/json

{
  "interview_date": "2026-02-20",
  "interview_time": "10:00 AM",
  "interview_location": "Company Office",
  "notes": "Bring all documents"
}
```

#### Approve Job Application
```http
POST /api/v1/company/job-applications/{id}/approve
Authorization: Bearer {token}
Content-Type: application/json

{
  "notes": "Selected for hire"
}
```

#### Reject Job Application
```http
POST /api/v1/company/job-applications/{id}/reject
Authorization: Bearer {token}
Content-Type: application/json

{
  "reason": "Not meeting requirements"
}
```

#### Extend Job Offer
```http
POST /api/v1/company/job-applications/{id}/extend-offer
Authorization: Bearer {token}
Content-Type: application/json

{
  "salary": 25000,
  "start_date": "2026-03-01",
  "notes": "Offer letter will be sent via email"
}
```

### Documents & Compliance

#### List Company Documents
```http
GET /api/v1/company/documents?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `document_type` (optional): Filter by type (gst_certificate, pan_card, etc.)
- `status` (optional): Filter by status (active, expired)
- `page`, `per_page`: Pagination

#### Upload Document
```http
POST /api/v1/company/documents
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "document_type": "gst_certificate",
  "document_number": "22AAAAA0000A1Z5",
  "issue_date": "2020-01-01",
  "expiry_date": "2030-01-01",
  "file": "file_object"
}
```

#### GST Filings

##### List GST Filings
```http
GET /api/v1/company/gst-filings?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `gst_return_type` (optional): Filter by return type (GSTR-1, GSTR-3B, GSTR-9)
- `filing_status` (optional): Filter by status (draft, ready_for_filing, filed, verified)
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "gst_number": "22AAAAA0000A1Z5",
      "gst_return_type": "GSTR-3B",
      "period_start": "2026-01-01",
      "period_end": "2026-01-31",
      "total_tax_amount": 0.00,
      "total_payable_amount": 0.00,
      "filing_status": "ready_for_filing",
      "excel_file_path": "gst-filings/gst_GSTR-3B_22AAAAA0000A1Z5_202601.csv",
      "company": {
        "id": 1,
        "name": "ABC Construction Ltd"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1,
    "last_page": 1
  }
}
```

##### Generate GST Filing
```http
POST /api/v1/company/gst-filings/generate-filing
Authorization: Bearer {token}
Content-Type: application/json

{
  "gst_return_type": "GSTR-3B",
  "year_month": "2026-01"
}
```

**Response:**
```json
{
  "success": true,
  "message": "GST filing generated successfully",
  "data": {
    "id": 1,
    "gst_number": "22AAAAA0000A1Z5",
    "gst_return_type": "GSTR-3B",
    "period_start": "2026-01-01",
    "period_end": "2026-01-31",
    "total_tax_amount": 0.00,
    "filing_status": "ready_for_filing",
    "excel_file_path": "gst-filings/gst_GSTR-3B_22AAAAA0000A1Z5_202601.csv"
  }
}
```

##### Create Manual GST Filing
```http
POST /api/v1/company/gst-filings
Authorization: Bearer {token}
Content-Type: application/json

{
  "gst_return_type": "GSTR-3B",
  "period_start": "2026-01-01",
  "period_end": "2026-01-31"
}
```

##### Download GST CSV File
```http
GET /api/v1/company/gst-filings/{id}/download-csv
Authorization: Bearer {token}
```

**Response:** Returns download URL for GST portal CSV file

##### Mark GST Filing as Filed
```http
POST /api/v1/company/gst-filings/{id}/mark-filed
Authorization: Bearer {token}
Content-Type: application/json

{
  "challan_number": "CHAL123456",
  "challan_cin": "CIN123456789",
  "challan_date": "2026-01-20",
  "bank_reference_number": "BRN789012",
  "payment_mode": "online",
  "filing_reference": "GST_REF_202601"
}
```

##### Get GST Filing Statistics
```http
GET /api/v1/company/gst-filings-stats
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "total_filings": 3,
    "filed_filings": 1,
    "pending_filings": 2,
    "overdue_filings": 0,
    "current_year_filings": 3,
    "total_tax_paid": 0.00,
    "gstr1_filings": 0,
    "gstr3b_filings": 3,
    "gstr9_filings": 0
  }
}
```

#### PF/ESI Filings

##### List PF/ESI Filings
```http
GET /api/v1/company/pf-esi-filings?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `compliance_type` (optional): Filter by type (pf, esi)
- `filing_status` (optional): Filter by status (draft, ready_for_filing, filed, verified)
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "compliance_type": "pf",
      "establishment_code": "MH123456789",
      "period_start": "2026-01-01",
      "period_end": "2026-01-31",
      "total_employees": 25,
      "total_contribution": 45000.00,
      "filing_status": "ready_for_filing",
      "excel_file_path": "pf-esi-filings/pf_esi_pf_MH123456789_202601.csv",
      "company": {
        "id": 1,
        "name": "ABC Construction Ltd"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1,
    "last_page": 1
  }
}
```

##### Generate PF/ESI Filing
```http
POST /api/v1/company/pf-esi-filings/generate-filing
Authorization: Bearer {token}
Content-Type: application/json

{
  "compliance_type": "pf",
  "year_month": "2026-01"
}
```

**Response:**
```json
{
  "success": true,
  "message": "PF/ESI filing generated successfully",
  "data": {
    "id": 1,
    "compliance_type": "pf",
    "establishment_code": "MH123456789",
    "period_start": "2026-01-01",
    "period_end": "2026-01-31",
    "total_employees": 25,
    "total_contribution": 45000.00,
    "filing_status": "ready_for_filing",
    "excel_file_path": "pf-esi-filings/pf_esi_pf_MH123456789_202601.csv"
  }
}
```

##### Create Manual PF/ESI Filing
```http
POST /api/v1/company/pf-esi-filings
Authorization: Bearer {token}
Content-Type: application/json

{
  "compliance_type": "pf",
  "period_start": "2026-01-01",
  "period_end": "2026-01-31"
}
```

##### Download PF/ESI CSV File
```http
GET /api/v1/company/pf-esi-filings/{id}/download-csv
Authorization: Bearer {token}
```

**Response:** Returns download URL for PF/ESI portal CSV file

##### Mark PF/ESI Filing as Filed
```http
POST /api/v1/company/pf-esi-filings/{id}/mark-filed
Authorization: Bearer {token}
Content-Type: application/json

{
  "challan_number": "CHAL123456",
  "challan_cin": "CIN123456789",
  "challan_date": "2026-01-20",
  "bank_reference_number": "BRN789012",
  "payment_mode": "online",
  "filing_reference": "PF_REF_202601"
}
```

##### Get PF/ESI Filing Statistics
```http
GET /api/v1/company/pf-esi-filings-stats
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "total_filings": 4,
    "filed_filings": 2,
    "pending_filings": 2,
    "overdue_filings": 0,
    "pf_filings": 2,
    "esi_filings": 2,
    "total_contributions": 90000.00,
    "current_year_filings": 4
  }
}
```

##### Check Minimum Wage Compliance
```http
POST /api/v1/company/pf-esi-filings/check-minimum-wage
Authorization: Bearer {token}
Content-Type: application/json

{
  "year_month": "2026-01"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "total_labours": 25,
    "compliant_labours": 20,
    "non_compliant_labours": 5,
    "details": [
      {
        "labour_id": 1,
        "name": "John Doe",
        "skill_level": "skilled",
        "daily_wage_rate": 500.00,
        "minimum_wage_required": 400.00,
        "is_compliant": true,
        "variance": 100.00
      }
    ]
  }
}
```

### Advances & Overtime

#### List Labour Advances
```http
GET /api/v1/company/labour-advances?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `labour_id` (optional): Filter by specific labour
- `status` (optional): Filter by status (pending, approved, paid, rejected)
- `month` (optional): Filter by month
- `page`, `per_page`: Pagination

#### Create Advance
```http
POST /api/v1/company/labour-advances
Authorization: Bearer {token}
Content-Type: application/json

{
  "labour_id": 1,
  "advance_amount": 5000.00,
  "total_installments": 3,
  "advance_date": "2026-01-15",
  "purpose": "Medical emergency"
}
```

**Request Body:**
- `labour_id` (required): Labour ID (must belong to user's company)
- `advance_amount` (required): Advance amount (numeric, minimum 0)
- `total_installments` (optional): Number of installments (integer, 1-24, default: 1)
- `advance_date` (required): Date of advance (YYYY-MM-DD)
- `purpose` (optional): Purpose/description of advance

#### List Labour Overtime
```http
GET /api/v1/company/labour-overtime?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `labour_id` (optional): Filter by specific labour
- `status` (optional): Filter by status (pending, approved, paid)
- `month` (optional): Filter by month
- `page`, `per_page`: Pagination

#### Record Overtime
```http
POST /api/v1/company/labour-overtime
Authorization: Bearer {token}
Content-Type: application/json

{
  "labour_id": 1,
  "overtime_date": "2026-01-15",
  "overtime_hours": 3.5,
  "hourly_rate": 150.00,
  "overtime_amount": 525.00,
  "description": "Project deadline work",
  "status": "pending"
}
```

### Leave Management

#### List Leave Requests
```http
GET /api/v1/company/leave-requests?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `labour_id` (optional): Filter by specific labour
- `status` (optional): Filter by status (pending, approved, rejected)
- `leave_type` (optional): Filter by type (sick_leave, casual_leave, etc.)
- `page`, `per_page`: Pagination

#### Approve/Reject Leave Request
```http
PUT /api/v1/company/leave-requests/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "status": "approved",
  "approved_by": 2,
  "approval_notes": "Approved for medical reasons"
}
```

### Payments

#### List Payments
```http
GET /api/v1/company/payments?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `labour_id` (optional): Filter by specific labour
- `status` (optional): Filter by status (pending, processing, completed, failed)
- `payment_type` (optional): Filter by type (salary, advance, bonus)
- `date_from`, `date_to`: Date range filter
- `page`, `per_page`: Pagination

#### Create Payment
```http
POST /api/v1/company/payments
Authorization: Bearer {token}
Content-Type: application/json

{
  "labour_id": 1,
  "amount": 15300.00,
  "currency": "INR",
  "payment_type": "salary",
  "gateway_name": "Bank Transfer",
  "transaction_id": "TXN_1735689600_123456",
  "reference_number": "SAL202601001",
  "description": "January 2026 Salary Payment",
  "status": "completed",
  "paid_at": "2026-01-15T14:30:00Z"
}
```

### Company Invoices

#### List Company Invoices
```http
GET /api/v1/company/invoices?page=1&per_page=15&status=draft&invoice_type=custom
Authorization: Bearer {token}
```

**Query Parameters:**
- `status` (optional): Filter by status (draft, sent, paid, overdue, cancelled)
- `invoice_type` (optional): Filter by type (salary, custom)
- `billing_period` (optional): Filter by billing period (YYYY-MM)
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "invoice_number": "INV1202601DZAI",
      "invoice_type": "custom",
      "invoice_date": "2026-01-08",
      "due_date": "2026-02-07",
      "client_name": "ABC Construction Ltd",
      "client_address": "123 Main Street, Mumbai, Maharashtra",
      "total_amount": 88500.00,
      "currency": "INR",
      "status": "draft",
      "company": {
        "id": 1,
        "name": "ABC Construction Ltd",
        "gst_number": "22AAAAA0000A1Z5"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1,
    "last_page": 1
  }
}
```

#### Create Custom Invoice
```http
POST /api/v1/company/invoices
Authorization: Bearer {token}
Content-Type: application/json

{
  "invoice_type": "custom",
  "invoice_date": "2026-01-08",
  "client_name": "ABC Construction Ltd",
  "client_address": "123 Main Street, Mumbai, Maharashtra",
  "client_email": "billing@abcconstruction.com",
  "client_phone": "9876543210",
  "client_gst": "22AAAAA0000A1Z5",
  "description": "Professional services for construction project",
  "items": [
    {
      "description": "Construction Management Services",
      "quantity": 1,
      "rate": 50000.00,
      "tax_rate": 18
    },
    {
      "description": "Material Procurement",
      "quantity": 1,
      "rate": 25000.00,
      "tax_rate": 18
    }
  ],
  "due_date": "2026-02-07",
  "notes": "Payment due within 30 days"
}
```

#### Create Salary Invoice (Automatic)
```http
POST /api/v1/company/invoices/create-salary-invoice
Authorization: Bearer {token}
Content-Type: application/json

{
  "year_month": "2026-01"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Salary invoice created successfully",
  "data": {
    "id": 2,
    "invoice_number": "INV1202601XXXX",
    "invoice_type": "salary",
    "billing_period": "2026-01",
    "total_amount": 153000.00,
    "status": "draft"
  }
}
```

#### Get Invoice Details
```http
GET /api/v1/company/invoices/{id}
Authorization: Bearer {token}
```

#### Update Invoice
```http
PUT /api/v1/company/invoices/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "client_name": "Updated Client Name",
  "due_date": "2026-02-15",
  "notes": "Updated payment terms"
}
```

#### Download Invoice PDF
```http
GET /api/v1/company/invoices/{id}/download-pdf
Authorization: Bearer {token}
```

**Response:** Returns download URL for PDF file

#### Mark Invoice as Sent
```http
POST /api/v1/company/invoices/{id}/mark-sent
Authorization: Bearer {token}
```

#### Mark Invoice as Paid
```http
POST /api/v1/company/invoices/{id}/mark-paid
Authorization: Bearer {token}
```

#### Get Invoice Statistics
```http
GET /api/v1/company/invoices-stats
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "total_invoices": 5,
    "total_amount": 425000.00,
    "paid_amount": 153000.00,
    "pending_amount": 272000.00,
    "overdue_count": 1,
    "salary_invoices": 2,
    "custom_invoices": 3
  }
}
```

### Subscriptions

#### View Company Subscriptions
```http
GET /api/v1/company/subscriptions
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "company_id": 1,
      "subscription_plan_id": 2,
      "start_date": "2026-01-01",
      "end_date": "2027-01-01",
      "status": "active",
      "is_trial": false,
      "plan": {
        "id": 2,
        "name": "Professional Plan",
        "max_labours": 100,
        "monthly_price": 2999.00
      }
    }
  ]
}
```

---

## 👷 Labour Endpoints (`/api/v1/labour/`)

### Profile Management

#### Get Labour Profile
```http
GET /api/v1/labour/profile
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "employee_id": "EMP001",
    "full_name": "John Doe",
    "email": "john@example.com",
    "phone": "9876543210",
    "date_of_birth": "1990-01-01",
    "gender": "male",
    "address": "123 Street, City, State",
    "designation": "Mason",
    "department": "Construction",
    "basic_salary": 15000.00,
    "bank_account_number": "****789012",
    "bank_name": "State Bank of India",
    "ifsc_code": "SBIN0001234",
    "aadhar_number": "****789012",
    "pan_number": "AAAAA0000A",
    "status": "active",
    "current_employer_id": 1,
    "created_at": "2026-01-01T00:00:00.000000Z"
  }
}
```

#### Update Labour Profile
```http
PUT /api/v1/labour/profile
Authorization: Bearer {token}
Content-Type: application/json

{
  "phone": "9876543211",
  "address": "Updated Address",
  "bank_account_number": "123456789013"
}
```

### Job Applications

#### List My Job Applications
```http
GET /api/v1/labour/job-applications?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `status` (optional): Filter by status (pending, accepted, rejected)
- `page`, `per_page`: Pagination

#### Apply for Job
```http
POST /api/v1/labour/job-applications
Authorization: Bearer {token}
Content-Type: application/json

{
  "job_post_id": 1,
  "expected_salary": 18000.00,
  "experience_years": 3,
  "cover_letter": "I am interested in this position...",
  "availability_date": "2026-02-01"
}
```

#### Get Application Details
```http
GET /api/v1/labour/job-applications/{id}
Authorization: Bearer {token}
```

### Personal Records

#### View My Attendance
```http
GET /api/v1/labour/attendance?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `month` (optional): Filter by month (YYYY-MM)
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "attendance_date": "2026-01-15",
      "check_in_time": "09:00:00",
      "check_out_time": "18:00:00",
      "working_hours": 8.5,
      "status": "present",
      "notes": "Regular working day",
      "company_id": 1,
      "created_at": "2026-01-15T18:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 22,
    "last_page": 2
  }
}
```

#### View My Salary Records
```http
GET /api/v1/labour/salaries?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `month` (optional): Filter by salary month (YYYY-MM)
- `status` (optional): Filter by status (pending, approved, paid)
- `page`, `per_page`: Pagination

### Documents

#### List My Documents
```http
GET /api/v1/labour/documents?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `document_type` (optional): Filter by type
- `status` (optional): Filter by status (active, expired)
- `page`, `per_page`: Pagination

#### Upload Document
```http
POST /api/v1/labour/documents
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "document_type": "aadhar_card",
  "document_number": "123456789012",
  "issue_date": "2020-01-01",
  "expiry_date": "2040-01-01",
  "file": "file_object"
}
```

### Leave Management

#### List My Leave Requests
```http
GET /api/v1/labour/leave-requests?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `status` (optional): Filter by status (pending, approved, rejected)
- `leave_type` (optional): Filter by type (sick_leave, casual_leave, etc.)
- `page`, `per_page`: Pagination

#### Submit Leave Request
```http
POST /api/v1/labour/leave-requests
Authorization: Bearer {token}
Content-Type: application/json

{
  "leave_type": "sick_leave",
  "start_date": "2026-01-20",
  "end_date": "2026-01-22",
  "total_days": 3,
  "reason": "Medical treatment required",
  "contact_number": "9876543210",
  "emergency_contact": "Jane Doe - 9876543211"
}
```

#### Update Leave Request
```http
PUT /api/v1/labour/leave-requests/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "reason": "Updated reason for leave",
  "contact_number": "9876543211"
}
```

### Notifications

#### List My Notifications
```http
GET /api/v1/labour/notifications?page=1&per_page=15
Authorization: Bearer {token}
```

**Query Parameters:**
- `is_read` (optional): Filter by read status (0 for unread, 1 for read)
- `type` (optional): Filter by notification type
- `page`, `per_page`: Pagination

#### Get Notification Details
```http
GET /api/v1/labour/notifications/{id}
Authorization: Bearer {token}
```

#### Mark Notification as Read
```http
PUT /api/v1/labour/notifications/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "is_read": true
}
```

---

## 🌐 General Endpoints (`/api/v1/general/`)

### Job Market

#### Browse Available Jobs
```http
GET /api/v1/general/job-posts?page=1&per_page=15
```

**Query Parameters:**
- `search` (optional): Search in title, description, or requirements
- `location` (optional): Filter by location
- `salary_min` (optional): Minimum salary filter
- `salary_max` (optional): Maximum salary filter
- `job_type` (optional): Filter by job type (full_time, part_time, contract)
- `experience_level` (optional): Filter by experience level
- `page`, `per_page`: Pagination

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "title": "Mason Required",
      "description": "Experienced mason needed for construction project",
      "location": "Mumbai, Maharashtra",
      "salary_min": 15000,
      "salary_max": 25000,
      "job_type": "full_time",
      "experience_level": "intermediate",
      "company": {
        "id": 1,
        "name": "ABC Construction Ltd",
        "industry": "Construction"
      },
      "application_deadline": "2026-02-15",
      "is_active": true,
      "created_at": "2026-01-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 10,
    "last_page": 1
  }
}
```

#### Get Job Details
```http
GET /api/v1/general/job-posts/{id}
```

### System Notifications

#### List System Announcements
```http
GET /api/v1/general/notifications?page=1&per_page=15
```

**Query Parameters:**
- `type` (optional): Filter by notification type
- `is_active` (optional): Filter by active status
- `page`, `per_page`: Pagination

#### Get Announcement Details
```http
GET /api/v1/general/notifications/{id}
```

---

## 📊 Response Formats

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... },
  "meta": { ... }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "field": ["Error message"]
  },
  "error_code": "ValidationError"
}
```

### Paginated Response
```json
{
  "success": true,
  "data": [...],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 100,
    "last_page": 7
  }
}
```

---

## 🔐 Status Codes

- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Internal Server Error

---

## 🧪 API Request/Response Examples

### 1. Health Check
```bash
curl http://localhost:8000/api/health
```
**Response:**
```json
{"status": "OK", "timestamp": "2026-01-02T12:31:02.000000Z"}
```

### 2. Authentication Flow
```bash
# Login as Company Admin
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"company@example.com","password":"password123"}'
```
**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": 2,
    "name": "Company Admin",
    "email": "company@example.com",
    "roles": [{"name": "company"}]
  },
  "token": "2|abc123def456...",
  "token_type": "Bearer"
}
```

### 3. Mark Attendance (Company)
```bash
curl -X POST http://localhost:8000/api/v1/company/attendance \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "labour_id": 1,
    "attendance_date": "2026-01-02",
    "check_in_time": "09:00:00",
    "check_out_time": "18:00:00",
    "working_hours": 8.5,
    "status": "present",
    "notes": "Regular working day"
  }'
```
**Response:**
```json
{
  "success": true,
  "message": "Attendance created successfully",
  "data": {
    "id": 1,
    "labour_id": 1,
    "attendance_date": "2026-01-02",
    "check_in_time": "09:00:00",
    "check_out_time": "18:00:00",
    "working_hours": 8.5,
    "status": "present",
    "company_id": 1,
    "created_at": "2026-01-02T12:31:02.000000Z"
  }
}
```

### 4. List Company Labours
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "http://localhost:8000/api/v1/company/labours?page=1&per_page=10"
```
**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "9876543210",
      "current_employer_id": 1,
      "status": "active"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 10,
    "total": 25,
    "last_page": 3
  }
}
```

### 5. Submit Leave Request (Labour)
```bash
curl -X POST http://localhost:8000/api/v1/labour/leave-requests \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "company_id": 1,
    "labour_id": 1,
    "leave_type": "sick_leave",
    "start_date": "2026-01-05",
    "end_date": "2026-01-07",
    "total_days": 3,
    "reason": "Medical emergency",
    "contact_number": "9876543210",
    "emergency_contact": "Jane Doe - 9876543211"
  }'
```

### 6. View Personal Attendance (Labour)
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "http://localhost:8000/api/v1/labour/attendance?page=1&per_page=15"
```

### 7. Record Overtime
```bash
curl -X POST http://localhost:8000/api/v1/company/labour-overtime \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "company_id": 1,
    "labour_id": 1,
    "overtime_date": "2026-01-02",
    "overtime_hours": 2,
    "hourly_rate": 150,
    "overtime_amount": 300,
    "description": "Project deadline work"
  }'
```
**Success Response:**
```json
{
  "success": true,
  "message": "Resource created successfully",
  "data": {
    "id": 1,
    "company_id": 1,
    "labour_id": 1,
    "overtime_date": "2026-01-02",
    "overtime_hours": 2,
    "hourly_rate": 150,
    "overtime_amount": 300,
    "status": "pending",
    "created_at": "2026-01-02T10:30:00.000000Z"
  }
}
```

### 8. Process Bulk Salaries (Company)
```bash
curl -X POST http://localhost:8000/api/v1/company/salaries/bulk-process \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "year_month": "2026-01"
  }'
```
**Response:**
```json
{
  "message": "Bulk salary processing completed",
  "data": {
    "total_processed": 25,
    "success_count": 23,
    "error_count": 2,
    "results": [
      {
        "labour_id": 1,
        "labour_name": "John Doe",
        "salary_id": 123,
        "net_salary": 15000.00,
        "status": "success"
      },
      {
        "labour_id": 2,
        "labour_name": "Jane Smith",
        "salary_id": 124,
        "net_salary": 16500.00,
        "status": "success"
      }
    ]
  }
}
```

### 9. Process Individual Salary (Company)
```bash
curl -X POST http://localhost:8000/api/v1/company/labours/1/process-salary \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "year_month": "2026-01"
  }'
```
**Response:**
```json
{
  "success": true,
  "message": "Resource created successfully",
  "data": {
    "id": 123,
    "company_id": 1,
    "labour_id": 1,
    "salary_month": "2026-01-01",
    "total_working_days": 31,
    "present_days": 28,
    "absent_days": 3,
    "working_hours": 224.0,
    "overtime_hours": 12.0,
    "basic_salary": 14000.00,
    "overtime_amount": 1800.00,
    "conveyance_allowance": 0,
    "hra": 0,
    "gross_salary": 15800.00,
    "pf_employee_contribution": 1680.00,
    "esi_employee_contribution": 126.60,
    "total_deductions": 1806.60,
    "net_salary": 13993.40,
    "status": "paid",
    "approved_by": 2,
    "created_at": "2026-01-02T10:30:00.000000Z"
  }
}
```

### 10. Download Salary Slip PDF
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  -o salary_slip.pdf \
  "http://localhost:8000/api/v1/company/salaries/123/download-slip"
```
**Response:** Downloads PDF file directly

### 11. Download Master Salary Slip PDF
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  -o master_salary_slip.pdf \
  "http://localhost:8000/api/v1/company/salaries/download-master-slip?year_month=2026-01"
```
**Response:** Downloads PDF file containing salary records for all labours in the company for the specified month

### 12. Error Response Example
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  },
  "error_code": "ValidationError"
}
```

---

## 📝 Notes

- All dates should be in `YYYY-MM-DD` format
- All times should be in `HH:MM:SS` format
- File uploads require `multipart/form-data`
- Pagination uses `?page=1&per_page=15` parameters
- All monetary values are in INR (₹)
- Authentication tokens expire after 120 minutes (configurable)

---

## 🆘 Support

For API issues:
1. Check the `/api/health` endpoint
2. Verify authentication token
3. Confirm user role permissions
4. Check request format and required fields

**API Base URL:** `http://localhost:8000/api`  
**Version:** v1  
**Authentication:** Bearer Token (Laravel Sanctum)
