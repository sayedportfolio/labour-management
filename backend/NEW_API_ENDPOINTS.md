# New API Endpoints (February 2026)

This document lists all newly added API endpoints in the Labour Management System.

---

## Leave Management (Enhanced)

### Approve Leave Request
```http
POST /api/v1/company/leave-requests/{id}/approve
Authorization: Bearer {token}
Content-Type: application/json

{
  "notes": "Approved for vacation"
}
```

### Reject Leave Request
```http
POST /api/v1/company/leave-requests/{id}/reject
Authorization: Bearer {token}
Content-Type: application/json

{
  "reason": "Insufficient staff"
}
```

### Get Leave Balance
```http
GET /api/v1/company/leave-requests/{labourId}/balance
Authorization: Bearer {token}
```

### Get Leave Statistics
```http
GET /api/v1/company/leave-requests/statistics
Authorization: Bearer {token}
```

### Get Pending Leave Requests
```http
GET /api/v1/company/leave-requests/pending
Authorization: Bearer {token}
```

---

## Advance Management (Enhanced)

### Approve Advance
```http
POST /api/v1/company/labour-advances/{id}/approve
Authorization: Bearer {token}
Content-Type: application/json

{
  "notes": "Approved for emergency"
}
```

### Reject Advance
```http
POST /api/v1/company/labour-advances/{id}/reject
Authorization: Bearer {token}
Content-Type: application/json

{
  "reason": "Already has pending advance"
}
```

### Get Pending Advances
```http
GET /api/v1/company/labour-advances/pending
Authorization: Bearer {token}
```

### Get Advance Statistics
```http
GET /api/v1/company/labour-advances/statistics
Authorization: Bearer {token}
```

---

## Job Application Management (Enhanced)

### Shortlist Application
```http
POST /api/v1/company/job-applications/{id}/shortlist
Authorization: Bearer {token}
```

### Schedule Interview
```http
POST /api/v1/company/job-applications/{id}/schedule-interview
Authorization: Bearer {token}
Content-Type: application/json

{
  "interview_date": "2026-02-20",
  "interview_time": "10:00 AM",
  "interview_location": "Company Office"
}
```

### Approve Application
```http
POST /api/v1/company/job-applications/{id}/approve
Authorization: Bearer {token}
Content-Type: application/json

{
  "notes": "Selected for hire"
}
```

### Reject Application
```http
POST /api/v1/company/job-applications/{id}/reject
Authorization: Bearer {token}
Content-Type: application/json

{
  "reason": "Not meeting requirements"
}
```

### Extend Job Offer
```http
POST /api/v1/company/job-applications/{id}/extend-offer
Authorization: Bearer {token}
Content-Type: application/json

{
  "salary": 25000,
  "start_date": "2026-03-01"
}
```

### Get Application Statistics
```http
GET /api/v1/company/job-applications/statistics
Authorization: Bearer {token}
```

---

## Payment Management (New)

### Process Subscription Payment
```http
POST /api/v1/company/payments/process-subscription
Authorization: Bearer {token}
Content-Type: application/json

{
  "amount": 2999.00,
  "plan_id": 2
}
```

### Process Salary Payment
```http
POST /api/v1/company/payments/process-salary
Authorization: Bearer {token}
Content-Type: application/json

{
  "labour_id": 1,
  "amount": 15000.00,
  "salary_month": "2026-01"
}
```

### Process Bulk Salary Payments
```http
POST /api/v1/company/payments/bulk-salary
Authorization: Bearer {token}
Content-Type: application/json

{
  "payments": [
    { "labour_id": 1, "amount": 15000.00 },
    { "labour_id": 2, "amount": 12000.00 }
  ],
  "salary_month": "2026-01"
}
```

### Handle Payment Webhook
```http
POST /api/v1/payments/webhook
Content-Type: application/json

{
  "gateway": "razorpay",
  "event": "payment.success",
  "transaction_id": "pay_abc123",
  "amount": 15000.00
}
```

### Process Refund
```http
POST /api/v1/payments/{id}/refund
Authorization: Bearer {token}
Content-Type: application/json

{
  "amount": 5000.00,
  "reason": "Customer request"
}
```

### Get Payment Statistics
```http
GET /api/v1/company/payments/statistics
Authorization: Bearer {token}
```

---

## Notification Management (Enhanced)

### Get Unread Count
```http
GET /api/v1/notifications/unread-count
Authorization: Bearer {token}
```

### Mark as Read
```http
POST /api/v1/notifications/{id}/mark-read
Authorization: Bearer {token}
```

### Mark All as Read
```http
POST /api/v1/notifications/mark-all-read
Authorization: Bearer {token}
```
