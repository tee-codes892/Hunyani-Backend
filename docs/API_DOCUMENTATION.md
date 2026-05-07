# Laravel REST API — Complete reference (v1)

**Base URL:** `{APP_URL}/api/v1`  
Example: `http://127.0.0.1:8000/api/v1`

All JSON bodies use `Content-Type: application/json` unless noted (file uploads use `multipart/form-data`).

**Identifiers:** `id` fields are UUID strings (RFC 4122) unless noted.

**Timestamps:** ISO 8601 strings (e.g. `2026-04-10T12:00:00+00:00`) unless noted as `Y-m-d` dates.

---

## Global conventions

### Sanctum authentication

- **Header:** `Authorization: Bearer {plainTextToken}`
- Token is returned by `POST /auth/register` and `POST /auth/login`.
- **Logout:** `POST /auth/logout` revokes the current token.

### HR-only routes

Routes under the `hr` middleware require the authenticated user’s linked `employees.role` to be `hr`. Otherwise the API returns **403** with `code: "FORBIDDEN"`.

### Pagination vs full list

Many `GET` endpoints use `App\Support\ApiListResponse`:

| Request | Response shape |
|--------|------------------|
| No `page` query parameter | **JSON array** of resource objects at the top level |
| `page` present (e.g. `?page=1`) | `{ "data": [...], "meta": { ... } }` |

**Pagination query parameters (when `page` is used):**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `page` | number | Yes (to enable pagination) | Page index (Laravel default: starts at 1) |
| `per_page` | number | No | Page size. Default from `config/api.php` / env `API_DEFAULT_PER_PAGE` (default **15**). Capped by `API_MAX_PER_PAGE` (default **100**). |

**`meta` object fields:**

| Field | Type | Meaning |
|-------|------|---------|
| `current_page` | number | Current page |
| `per_page` | number | Items per page |
| `total` | number | Total matching rows |
| `last_page` | number | Last page number |

### Standard validation error (422)

Laravel validation failures:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": [
      "The field name field is required."
    ]
  }
}
```

### Standard unauthorized (401)

Missing/invalid token (Sanctum):

```json
{
  "message": "Unauthenticated."
}
```

### Standard forbidden (403)

Application-level (custom):

```json
{
  "message": "Forbidden",
  "code": "FORBIDDEN"
}
```

### Standard not found (404)

```json
{
  "message": "No query results for model [Model] {id}"
}
```

(Text may vary slightly; status code is **404**.)

---

## Resource schemas (exact JSON field names)

### Employee object (`EmployeeResource`)

Returned by employee endpoints and nested under auth responses.

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | Employee row primary key (often same as `user_id` when linked) |
| `user_id` | string (UUID) \| null | Linked `users.id` if any |
| `first_name` | string | |
| `last_name` | string | |
| `email` | string | Work email (lowercased on create/update) |
| `phone` | string | |
| `date_of_birth` | string (Y-m-d) \| null | |
| `gender` | string \| null | |
| `marital_status` | string \| null | |
| `nationality` | string \| null | |
| `id_number` | string \| null | National ID / passport |
| `employee_id` | string | Human-readable employee code (unique) |
| `department` | string | |
| `position` | string | Job title |
| `start_date` | string (Y-m-d) \| null | |
| `employment_status` | string \| null | e.g. Active |
| `employment_type` | string \| null | e.g. Full-time, **contract** |
| `reporting_manager` | string \| null | |
| `work_location` | string \| null | |
| `gross_salary` | string \| null | Stored as string in DB |
| `grade` | string \| null | |
| `home_address` | string \| null | |
| `address` | string \| null | |
| `town` | string \| null | |
| `city` | string \| null | |
| `country` | string \| null | |
| `emergency_contact` | string \| null | |
| `emergency_relationship` | string \| null | |
| `emergency_phone` | string \| null | |
| `education_qualifications` | array \| null | Array of objects (see below) |
| `highest_education` | string \| null | Legacy flat fields |
| `institution` | string \| null | |
| `graduation_year` | string \| null | |
| `bank_name` | string \| null | |
| `account_number` | string \| null | |
| `bank_branch` | string \| null | |
| `skills` | string \| null | |
| `notes` | string \| null | |
| `role` | string | `hr` or `employee` |
| `has_account` | boolean | |
| `account_created_at` | string (ISO 8601) \| null | |
| `has_changed_password` | boolean | |
| `needs_password_reset` | boolean | |
| `account_exists` | boolean | |
| `last_login_at` | string (ISO 8601) \| null | |
| `password_set` | boolean | |
| `password_set_at` | string (ISO 8601) \| null | |
| `password_changed_at` | string (ISO 8601) \| null | |
| `leave_balance` | number | Decimal days (2 dp) |
| `last_leave_update` | string (ISO 8601) \| null | |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

**`education_qualifications[]` item shape:**

| Field | Type |
|-------|------|
| `education` | string \| null |
| `institution` | string \| null |
| `graduation_year` | string \| null |

---

### Leave request object (`LeaveRequestResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `employee_id` | string | **User id** for self-service (matches authenticated user) / links to employee when same UUID |
| `employee_name` | string | Display name at submission |
| `employee_email` | string \| null | |
| `department` | string \| null | |
| `position` | string \| null | |
| `leave_type` | string | Free text, e.g. Annual, Sick leave |
| `start_date` | string (Y-m-d) | |
| `end_date` | string (Y-m-d) | |
| `number_of_days` | number | Decimal, max 2 decimal places |
| `reason` | string \| null | |
| `contact_during_leave` | string \| null | |
| `covering_person` | string \| null | |
| `has_supporting_document` | boolean | |
| `supporting_document_url` | string \| null | |
| `status` | string | `Pending`, `Approved`, `Rejected` |
| `apply_date` | string (ISO 8601) \| null | |
| `rejection_reason` | string \| null | |
| `approved_by` | string \| null | HR user email when processed |
| `approved_at` | string (ISO 8601) \| null | |
| `leave_balance_deducted` | number \| null | Set when approved |
| `previous_leave_balance` | number \| null | |
| `new_leave_balance` | number \| null | |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

### Employee contract object (`EmployeeContractResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | Contract id |
| `employee_id` | string (UUID) | Owner employee |
| `contract_number` | string | Unique reference |
| `from_date` | string (Y-m-d) | |
| `to_date` | string (Y-m-d) | |
| `status` | string | e.g. `active`, `draft`, `expired`, `terminated`, `superseded` |
| `probation_end_date` | string (Y-m-d) \| null | |
| `notice_period_days` | number \| null | |
| `weekly_hours` | number \| null | |
| `contract_notes` | string \| null | |
| `signed_at` | string (ISO 8601) \| null | |
| `terminated_at` | string (ISO 8601) \| null | |
| `renewed_from_id` | string (UUID) \| null | Prior contract if renewal |
| `employee_snapshot` | object | Frozen HR/contract snapshot (see Notes on contracts) |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

### Notice object (`NoticeResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `title` | string | |
| `content` | string | Body |
| `date` | string (Y-m-d) \| null | Display date |
| `author` | string \| null | |
| `author_id` | string \| null | Usually user UUID |
| `audience` | object | Targeting (see below) |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

**`audience` object:**

| Field | Type | Required (on create) | Meaning |
|-------|------|----------------------|---------|
| `type` | string | Yes | `all`, `department`, or `employee` |
| `targets` | array of strings | Optional | Department names or employee UUIDs per `type` |

---

### Event object (`EventResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `title` | string | |
| `date` | string | `YYYY-MM-DD` |
| `location` | string \| null | |
| `description` | string \| null | |
| `organizer` | string \| null | |
| `created_by` | string (UUID) \| null | User who created |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

### Holiday object (`HolidayResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `name` | string | |
| `date` | string | `YYYY-MM-DD` |
| `description` | string \| null | |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

### Document object (`DocumentResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `name` | string | Display name |
| `category` | string | |
| `upload_date` | string | `Y-m-d` |
| `size` | string | Human-readable size |
| `file_url` | string | Public URL |
| `storage_path` | string | Path on `public` disk |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

### Message object (`MessageResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `text` | string | |
| `sender` | string (UUID) | User id |
| `receiver` | string (UUID) | User id |
| `chat_id` | string | `{uuid}_{uuid}` sorted lexicographically |
| `timestamp` | string (ISO 8601) \| null | Message time (`sent_at`) |
| `is_read` | boolean | |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

### Quiz object (`QuizResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `title` | string | |
| `description` | string \| null | |
| `time_limit` | number | Minutes, 1–1440 |
| `questions` | array | Normalized question objects (see below) |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

**Normalized question object (stored/returned):**

| Field | Type | Meaning |
|-------|------|---------|
| `question_text` | string | |
| `options` | array of 4 strings | Padded to length 4 |
| `correct_answer` | number | **0–3**, index into `options` |

---

### Quiz result object (`QuizResultResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `quiz_id` | string (UUID) | |
| `quiz_title` | string | Denormalized |
| `user_id` | string (UUID) | Must match caller on create |
| `user_email` | string | |
| `score` | number | 0–100 |
| `answers` | object/array | Opaque map of answers |
| `completed_at` | string (ISO 8601) \| null | |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

### Leave allocation object (`LeaveAllocationResource`)

| Field | Type | Meaning |
|-------|------|---------|
| `id` | string (UUID) | |
| `composite_key` | string \| null | Deduplication helper |
| `employee_id` | string (UUID) | |
| `days` | number | Decimal days (2 dp), accumulated for month/year/type |
| `month` | number | 1–12 |
| `year` | number | e.g. 2026 |
| `reason` | string \| null | |
| `assigned_on` | string (ISO 8601) \| null | |
| `type` | string | `bulk` or `individual` |
| `created_at` | string (ISO 8601) \| null | |
| `updated_at` | string (ISO 8601) \| null | |

---

# Endpoints (alphabetical by tag)

---

## Analytics

### GET `/analytics/summary`

#### 1. Endpoint overview

- **Name:** Analytics summary
- **Purpose:** HR dashboard aggregates: employee counts, leave request stats (including **approved/pending days** by category), document counts.

#### 2. HTTP details

- **Method:** `GET`
- **Full URL:** `{APP_URL}/api/v1/analytics/summary`
- **Authentication:** Yes (Bearer). **HR only.**

#### 3. Request details

- **Headers:** `Authorization: Bearer {token}`, `Accept: application/json`
- **Query parameters:** None
- **Path parameters:** None
- **Body:** None

#### 4. Request body fields

None.

#### 5. Response example (200)

```json
{
  "employees": {
    "total": 42,
    "by_department": {
      "HR": 2,
      "Ops": 40
    },
    "by_employment_type": {
      "Full-time": 30,
      "contract": 12
    }
  },
  "leave_requests": {
    "total": 100,
    "by_status": {
      "Pending": 5,
      "Approved": 80,
      "Rejected": 15
    },
    "by_type": {
      "Annual": 50,
      "Sick leave": 30
    },
    "approved_days": {
      "annual": 120.5,
      "sick": 45,
      "compassionate": 10,
      "other": 3.25,
      "total": 178.75
    },
    "pending_days": {
      "annual": 4,
      "sick": 0,
      "compassionate": 2,
      "other": 0,
      "total": 6
    }
  },
  "documents": {
    "total": 12,
    "by_category": {
      "HR": 10,
      "Policy": 2
    }
  }
}
```

Empty `by_*` objects serialize as `{}` (empty JSON object), not `[]`.

#### 6. Response fields

- **`employees.total`:** number — count of employee rows.
- **`employees.by_department`:** object — keys = department name, values = count.
- **`employees.by_employment_type`:** object — keys = `employment_type`, values = count.
- **`leave_requests.total`:** number — all leave requests.
- **`leave_requests.by_status`:** object — keys = status, values = count.
- **`leave_requests.by_type`:** object — keys = raw `leave_type` string, values = count.
- **`leave_requests.approved_days`:** object — **only** `Approved` requests; days summed into buckets:
  - **`annual`:** `leave_type` contains `annual`, `vacation`, or `recreation` (case-insensitive), and not classified as sick/compassionate first.
  - **`sick`:** contains `sick`.
  - **`compassionate`:** contains `compass` (matches “compassionate”).
  - **`other`:** everything else.
  - **`total`:** sum of the four buckets.
- **`leave_requests.pending_days`:** same bucket logic for **`Pending`** rows only.
- **`documents`:** totals and counts by `category`.

#### 7. Error responses

| Code | When | Example |
|------|------|---------|
| 401 | No/invalid token | `{"message":"Unauthenticated."}` |
| 403 | Not HR | `{"message":"Forbidden","code":"FORBIDDEN"}` |

#### 8. Notes

- Category bucketing is **heuristic** on free-text `leave_type`.

---

### GET `/analytics/leave-by-employee`

#### 1. Endpoint overview

- **Name:** Leave analytics by employee
- **Purpose:** Drill-down for one employee: balances, approved/pending/rejected days by category, per-status counts, recent leave rows.

#### 2. HTTP details

- **Method:** `GET`
- **Full URL:** `{APP_URL}/api/v1/analytics/leave-by-employee`
- **Authentication:** Yes (Bearer). **HR only.**

#### 3. Request details

- **Headers:** `Authorization: Bearer {token}`, `Accept: application/json`
- **Query parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `employee_id` | string (UUID) | Yes | Must exist in `employees.id`. **Matches `leave_requests.employee_id`.** |

- **Path parameters:** None  
- **Body:** None

#### 4. Request body fields

None.

#### 5. Response example (200)

```json
{
  "employee": {
    "id": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
    "employee_code": "E-100",
    "name": "Emp User",
    "email": "emp@example.com",
    "department": "Ops",
    "position": "Staff",
    "employment_type": "Full-time",
    "leave_balance": 7.5
  },
  "approved_days": {
    "annual": 4,
    "sick": 1.5,
    "compassionate": 0,
    "other": 0,
    "total": 5.5
  },
  "rejected_days": {
    "annual": 0,
    "sick": 0,
    "compassionate": 0,
    "other": 0,
    "total": 0
  },
  "pending_days": {
    "annual": 0,
    "sick": 0,
    "compassionate": 2,
    "other": 0,
    "total": 2
  },
  "by_status": {
    "Approved": {
      "count": 2,
      "total_days": 5.5
    },
    "Pending": {
      "count": 1,
      "total_days": 2
    }
  },
  "recent_requests": []
}
```

(`recent_requests` is an array of **Leave request objects**; up to **50** items, newest first.)

#### 6. Response fields

- **`employee`:** subset of HR-facing profile + current `leave_balance`.
- **`approved_days` / `rejected_days` / `pending_days`:** same bucket keys as summary.
- **`by_status`:** dynamic keys = status strings; values = `{ "count", "total_days" }`.
- **`recent_requests`:** array of `LeaveRequestResource` shapes.

#### 7. Error responses

| Code | When | Example |
|------|------|---------|
| 401 | Unauthenticated | Standard |
| 403 | Not HR | `FORBIDDEN` |
| 422 | Bad/missing `employee_id` | Laravel validation |
| 404 | Invalid UUID not found | Model not found |

#### 8. Notes

- Ensure the app stores `leave_requests.employee_id` as the **same UUID** as `employees.id` for employees with linked accounts (typical for self-submitted leave).

---

## Auth

### POST `/auth/register`

#### 1. Endpoint overview

- **Name:** Register HR user
- **Purpose:** Creates `users` + `employees` (role `hr`, same UUID), returns Sanctum token.

#### 2. HTTP details

- **Method:** `POST`
- **Full URL:** `{APP_URL}/api/v1/auth/register`
- **Authentication:** No

#### 3. Request details

- **Headers:** `Content-Type: application/json`, `Accept: application/json`
- **Body:** JSON object

#### 4. Request body fields

| Field | Type | Required | Description | Example |
|-------|------|----------|-------------|---------|
| `email` | string | Yes | Unique in `users`; lowercased | `hr@company.com` |
| `password` | string | Yes | Min 6; must match `password_confirmation` | `secret123` |
| `password_confirmation` | string | Yes | Same as `password` | `secret123` |
| `first_name` | string | Yes | Max 255 | `Jane` |
| `last_name` | string | Yes | Max 255 | `Doe` |
| `phone` | string | Yes | Max 50 | `+263771234567` |
| `department` | string | Yes | Max 255 | `HR` |
| `position` | string | Yes | Max 255 | `HR Manager` |
| `employee_id` | string | Yes | Unique in `employees` | `HR-001` |
| `date_of_birth` | string | No | Date | `1990-05-01` |
| `gender` | string | No | Max 50 | `female` |
| `address` | string | No | Max 500 | `12 Main St` |
| `emergency_contact` | string | No | Max 255 | `John Doe` |
| `emergency_phone` | string | No | Max 50 | `+263...` |

#### 5. Response example (201)

```json
{
  "token": "1|abcdefghijklmnopqrstuvwxyz1234567890",
  "token_type": "Bearer",
  "user": {
    "id": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
    "uid": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
    "email": "hr@company.com",
    "display_name": "Jane Doe"
  },
  "employee": {
    "id": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
    "user_id": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
    "first_name": "Jane",
    "last_name": "Doe",
    "email": "hr@company.com",
    "phone": "+263771234567",
    "date_of_birth": "1990-05-01",
    "gender": "female",
    "marital_status": null,
    "nationality": null,
    "id_number": null,
    "employee_id": "HR-001",
    "department": "HR",
    "position": "HR Manager",
    "start_date": null,
    "employment_status": null,
    "employment_type": null,
    "reporting_manager": null,
    "work_location": null,
    "gross_salary": null,
    "grade": null,
    "home_address": null,
    "address": "12 Main St",
    "town": null,
    "city": null,
    "country": null,
    "emergency_contact": "John Doe",
    "emergency_relationship": null,
    "emergency_phone": "+263...",
    "education_qualifications": null,
    "highest_education": null,
    "institution": null,
    "graduation_year": null,
    "bank_name": null,
    "account_number": null,
    "bank_branch": null,
    "skills": null,
    "notes": null,
    "role": "hr",
    "has_account": true,
    "account_created_at": "2026-04-10T10:00:00+00:00",
    "has_changed_password": true,
    "needs_password_reset": false,
    "account_exists": true,
    "last_login_at": null,
    "password_set": true,
    "password_set_at": "2026-04-10T10:00:00+00:00",
    "password_changed_at": "2026-04-10T10:00:00+00:00",
    "leave_balance": 0,
    "last_leave_update": null,
    "created_at": "2026-04-10T10:00:00+00:00",
    "updated_at": "2026-04-10T10:00:00+00:00"
  }
}
```

#### 6. Response fields

- **`token`:** string — Sanctum plain-text token (store securely).
- **`token_type`:** always `Bearer`.
- **`user`:** compact auth profile; **`uid`** duplicates **`id`** for legacy clients.
- **`employee`:** full **Employee object** (see schema). May be `null` if no linked row (should not happen for this endpoint).

#### 7. Error responses

- **422** — validation (duplicate email, weak password, missing fields).

#### 8. Notes

- Triggers welcome email (queued) to the new user.

---

### POST `/auth/login`

#### 1. Endpoint overview

- **Name:** Login
- **Purpose:** Validates credentials; returns token; updates `last_login_at` on linked employee.

#### 2. HTTP details

- **POST** `{APP_URL}/api/v1/auth/login` — **Auth:** No

#### 3–4. Request body fields

| Field | Type | Required | Example |
|-------|------|----------|---------|
| `email` | string | Yes | `user@example.com` |
| `password` | string | Yes | `secret123` |

#### 5. Response example (200)

Same envelope as **register** (`token`, `token_type`, `user`, `employee`).

#### 6. Response fields

Same as register.

#### 7. Error responses

**401** — invalid credentials:

```json
{
  "message": "Invalid email or password.",
  "code": "INVALID_CREDENTIALS"
}
```

**429** — rate limited (10 attempts per IP per minute):

```json
{
  "message": "Too many login attempts. Please try again later.",
  "code": "TOO_MANY_REQUESTS",
  "retry_after": 45
}
```

#### 8. Notes

- Email matching is case-insensitive.

---

### POST `/auth/logout`

#### 1. Overview

- **Name:** Logout  
- **Purpose:** Revokes current access token.

#### 2. HTTP

- **POST** `{APP_URL}/api/v1/auth/logout` — **Auth:** Yes

#### 3. Request

- **Headers:** `Authorization: Bearer {token}`

#### 4. Body

None.

#### 5. Response (200)

```json
{
  "message": "Logged out successfully."
}
```

#### 7. Errors

- **401** if not authenticated.

---

### GET `/auth/user`

#### 1. Overview

- **Name:** Current user  
- **Purpose:** Returns authenticated user + linked employee profile.

#### 2. HTTP

- **GET** `{APP_URL}/api/v1/auth/user` — **Auth:** Yes

#### 5. Response (200)

```json
{
  "user": {
    "id": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
    "uid": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
    "email": "emp@example.com",
    "display_name": "Emp User"
  },
  "employee": { }
}
```

(`employee` is full **Employee object** or `null`.)

#### 7. Errors

- **401** unauthenticated.

---

### GET `/auth/sign-in-methods`

#### 1. Overview

- **Name:** Sign-in methods lookup  
- **Purpose:** Check if an email has password login (user exists).

#### 2. HTTP

- **GET** `{APP_URL}/api/v1/auth/sign-in-methods` — **Auth:** No

#### 3. Query parameters

| Parameter | Type | Required | Example |
|-----------|------|----------|---------|
| `email` | string | Yes | `someone@example.com` |

#### 5. Response (200)

```json
{
  "email": "someone@example.com",
  "has_password_provider": true
}
```

#### 6. Fields

- **`email`:** normalized lowercase trim.  
- **`has_password_provider`:** boolean — `true` if a `users` row exists.

#### 7. Errors

- **422** if `email` missing/invalid.

---

### POST `/auth/forgot-password`

#### 1. Overview

- Sends password reset link email if user exists (always returns generic message).

#### 2. HTTP

- **POST** `{APP_URL}/api/v1/auth/forgot-password` — **Auth:** No

#### 4. Body fields

| Field | Type | Required | Example |
|-------|------|----------|---------|
| `email` | string | Yes | `user@example.com` |

#### 5. Response (200)

```json
{
  "message": "If an account exists for that email, password reset instructions have been sent."
}
```

#### 7. Errors

- **422** validation.

#### 8. Notes

- Reset URL in email is configured via `FRONTEND_PASSWORD_RESET_URL` / app URL (see Laravel `ResetPassword` customization in `AppServiceProvider`).

---

### POST `/auth/reset-password`

#### 1. Overview

- Completes password reset with token from email.

#### 2. HTTP

- **POST** `{APP_URL}/api/v1/auth/reset-password` — **Auth:** No

#### 4. Body fields

| Field | Type | Required | Example |
|-------|------|----------|---------|
| `token` | string | Yes | From email link |
| `email` | string | Yes | Account email |
| `password` | string | Yes | Min 6; must match confirmation |
| `password_confirmation` | string | Yes | |

#### 5. Response (200)

```json
{
  "message": "Your password has been reset."
}
```

(Exact `message` depends on Laravel locale string for `PASSWORD_RESET`.)

#### 7. Error (422)

```json
{
  "message": "This password reset token is invalid.",
  "code": "INVALID_RESET_TOKEN",
  "errors": {
    "email": ["This password reset token is invalid."]
  }
}
```

#### 8. Notes

- Updates employee password flags; sends **password changed** email.

---

### POST `/auth/change-password`

#### 1. Overview

- Changes password for authenticated user.

#### 2. HTTP

- **POST** `{APP_URL}/api/v1/auth/change-password` — **Auth:** Yes

#### 4. Body fields

| Field | Type | Required | Example |
|-------|------|----------|---------|
| `current_password` | string | Yes | Old password |
| `new_password` | string | Yes | Min 6 |
| `new_password_confirmation` | string | Yes | Must match `new_password` |

#### 5. Response (200)

```json
{
  "message": "Password updated successfully."
}
```

#### 7. Errors

- **422** — wrong `current_password` (validation message on `current_password`), or validation errors.

---

## Chat

### GET `/chats/inbox`

- **Purpose:** Latest message per conversation where current user is **receiver**.  
- **Auth:** Yes, **HR only.**  
- **Response (200):** JSON array of **Message** objects.

#### Errors

- **401**, **403** if not HR.

---

### GET `/chats/{chatId}/messages`

#### 1. Overview

- Lists messages in a chat; optional incremental poll via `since`.

#### 2. HTTP

- **GET** `{APP_URL}/api/v1/chats/{chatId}/messages` — **Auth:** Yes

#### 3. Path parameters

| Param | Description |
|-------|-------------|
| `chatId` | Format `{uuid}_{uuid}` — two participant user UUIDs, **sorted** ascending (string sort). |

#### Query parameters

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| `since` | string (ISO 8601) | No | Return only messages with `sent_at` **strictly after** this instant |

#### 5. Response (200)

JSON array of **Message** objects (ascending time).

#### 7. Errors

- **403** — user not a participant (`FORBIDDEN`).  
- **422** — invalid `since`:

```json
{
  "message": "Invalid since timestamp.",
  "code": "VALIDATION_ERROR",
  "errors": {
    "since": ["Must be a valid ISO 8601 date string."]
  }
}
```

#### 8. Notes

- **Participant** = one of the two UUIDs embedded in `chatId`.

---

### POST `/chats/{chatId}/messages`

#### 1. Overview

- Sends a message; `chatId` must equal `ChatId.fromUserIds(sender, receiver)`.

#### 2. HTTP

- **POST** — **Auth:** Yes

#### 4. Body fields

| Field | Type | Required | Example |
|-------|------|----------|---------|
| `text` | string | Yes | Max 10000 |
| `receiver` | string (UUID) | Yes | Other user’s id |

#### 5. Response (201)

Single **Message** object.

#### 7. Errors

- **422** if `chat_id` does not match sender+receiver:

```json
{
  "message": "chat_id does not match sender and receiver.",
  "code": "INVALID_CHAT_ID"
}
```

- **403** if not participant (on read paths; send validates chat id).

---

### PATCH `/messages/{id}`

#### 1. Overview

- Update message flags (e.g. read). User must be participant of the message’s `chat_id`.

#### 2. HTTP

- **PATCH** `{APP_URL}/api/v1/messages/{id}` — **Auth:** Yes

#### 4. Body fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `is_read` | boolean | No* | If omitted, no change |

#### 5. Response (200)

Full **Message** object (updated).

#### 7. Errors

- **403** not participant; **404** unknown message id.

---

## Documents

### GET `/documents`

- **Purpose:** List documents, optional category filter; supports pagination mode.  
- **Auth:** Yes (any authenticated user per routes; not HR-gated).

#### Query parameters

| Param | Type | Description |
|-------|------|-------------|
| `category` | string | Omit or `"All"` (case-insensitive) for all; else exact category match |
| `page`, `per_page` | number | Pagination |

#### Response

- Array of **Document** objects **or** `{ data, meta }`.

---

### POST `/documents`

- **Purpose:** Upload file metadata to public storage.  
- **Auth:** Yes, **HR only.**  
- **Content-Type:** `multipart/form-data`

#### Multipart fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `file` | file | Yes | Max size: `DOCUMENT_MAX_KB` env / `config('api.document_max_kb')` KB (default 10240) |
| `category` | string | Yes | Max 100 |
| `name` | string | No | Max 255; defaults to original filename |

#### Response (201)

**Document** object (includes `file_url`, `storage_path`).

#### Errors

- **422** file validation.

---

### DELETE `/documents/{id}`

- **Auth:** HR only.  
- **Response (200):** `{"message":"Document deleted."}`  
- Deletes file from disk if present.

---

## Employee contracts

### GET `/employees/{id}/contracts`

- **Purpose:** List contracts for employee `{id}` (employee UUID).  
- **Auth:** Yes — **HR** or the **employee themself** (same profile / `user_id`).

#### Response (200)

```json
{
  "employee_id": "a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11",
  "employee_code": "C-001",
  "name": "Con Tract",
  "contracts": []
}
```

`contracts`: array of **Employee contract** objects.

#### 8. Notes — `employee_snapshot`

Snapshot includes:

- `captured_at` (ISO string)  
- `contract_terms` — number, dates, probation, notice, weekly_hours, notes  
- `employee` — name, codes, contact, job, salary, bank, emergency, etc. (see `EmployeeContract::buildSnapshot` in codebase)

---

### GET `/employee-contracts/{id}`

- **Purpose:** Single contract by contract UUID.  
- **Auth:** Same as list (HR or owning employee).  
- **Response (200):** one **Employee contract** object.

---

### POST `/employees/{id}/contracts`

- **Purpose:** Add renewal/additional contract.  
- **Auth:** Yes, **HR only.**

#### Path

- `id` — employee UUID.

#### Body fields

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `contract_number` | string | Yes | Unique |
| `from_date` | string (date) | Yes | |
| `to_date` | string (date) | Yes | >= `from_date` |
| `status` | string | No | `draft`,`active`,`expired`,`terminated`,`superseded` |
| `probation_end_date` | string | No | date |
| `notice_period_days` | number | No | 0–365 |
| `weekly_hours` | number | No | 0–168 |
| `contract_notes` | string | No | |
| `signed_at` | string | No | date |
| `renewed_from_id` | string (UUID) | No | Existing contract id |

#### Response (201)

**Employee contract** object.

#### Errors

- **403** `{"message":"Only HR can create contracts.","code":"FORBIDDEN"}`

---

## Employees

### GET `/employees`

- **Purpose:** List all employees.  
- **Auth:** Yes, **HR only.**  
- **Query:** `sort` = `created_at` \| `updated_at` \| `last_name` (invalid values fall back to `created_at`); `direction` = `asc` \| `desc` (default `desc`).  
- **Pagination:** `page`, `per_page`.  
- **Response:** array of **Employee** or `{ data, meta }`.

---

### POST `/employees`

- **Purpose:** Create staff employee (`role` forced to `employee`). Sends welcome email if email present.  
- **Auth:** HR only.

#### Body — create rules (all required unless “optional”)

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `first_name` | string | Yes | |
| `last_name` | string | Yes | |
| `email` | string | Yes | Unique employees.email |
| `phone` | string | Yes | |
| `employee_id` | string | Yes | Unique |
| `department` | string | Yes | |
| `position` | string | Yes | |
| `start_date` | string | Yes | date |
| `employment_status` | string | Yes | |
| `employment_type` | string | Yes | e.g. Full-time |
| `home_address` | string | Yes | |
| `town` | string | Yes | |
| `city` | string | Yes | |
| `country` | string | Yes | |
| `emergency_contact` | string | Yes | |
| `emergency_phone` | string | Yes | |
| `date_of_birth` | string | No | |
| `gender` | string | No | |
| `marital_status` | string | No | |
| `nationality` | string | No | |
| `id_number` | string | No | |
| `reporting_manager` | string | No | |
| `work_location` | string | No | |
| `gross_salary` | string | No | |
| `grade` | string | No | |
| `emergency_relationship` | string | No | |
| `education_qualifications` | array | No | items with optional `education`, `institution`, `graduation_year` |
| `bank_name` | string | No | |
| `account_number` | string | No | |
| `bank_branch` | string | No | |
| `skills` | string | No | |
| `notes` | string | No | |
| `highest_education` | string | No | Merged into `education_qualifications` |
| `institution` | string | No | Same |
| `graduation_year` | string | No | Same |
| `user_id` | string (UUID) | No | Must exist in users |
| `has_account` | boolean | No | |
| `account_created_at` | string | No | date |
| `has_changed_password` | boolean | No | |
| `needs_password_reset` | boolean | No | |
| `account_exists` | boolean | No | |
| `last_login_at` | string | No | |
| `password_set` | boolean | No | |
| `password_set_at` | string | No | |
| `password_changed_at` | string | No | |
| `leave_balance` | number | No | >= 0, max 2 decimal places regex |
| `last_leave_update` | string | No | |
| `address` | string | No | |

#### Response (201)

**Employee** object.

---

### POST `/employees/contract`

- **Purpose:** Create **contract** employee + first contract. Forces `employment_type` to `contract`.  
- **Auth:** HR only.

#### Body

- **All fields from `POST /employees` (create)** **plus**:

| Field | Type | Required | Example |
|-------|------|----------|---------|
| `contract_number` | string | Yes | Unique |
| `from_date` | string | Yes | |
| `to_date` | string | Yes | |
| `status` | string | No | contract status |
| `probation_end_date` | string | No | |
| `notice_period_days` | number | No | |
| `weekly_hours` | number | No | |
| `contract_notes` | string | No | |
| `signed_at` | string | No | |

#### Response (201)

```json
{
  "employee": { },
  "contract": {
    "id": "…",
    "contract_number": "CNT-2026-001",
    "from_date": "2026-01-01",
    "to_date": "2026-12-31",
    "status": "active",
    "employee_snapshot": { }
  }
}
```

---

### GET `/employees/hr-staff`

- **Auth:** Yes (any authenticated).  
- **Response (200):** array of `{ id, first_name, last_name, email, department, position, role }`.

---

### GET `/employees/by-email/{email}`

- **Auth:** Yes — HR **or** self.  
- **Path:** URL-encoded email (lowercased server-side).  
- **Response (200):** **Employee** object.

---

### GET `/employees/by-code/{employeeId}`

- **Auth:** Yes — HR **or** self.  
- **Path:** `employee_id` code (e.g. `E-100`).  
- **Response (200):** **Employee** object.

---

### GET `/employees/{id}`

- **Auth:** HR or self.  
- **Response (200):** **Employee** object.

---

### PATCH `/employees/{id}`

- **Auth:** HR or self.  
- **Body:** same fields as create but mostly `sometimes` / optional; **`role` cannot be set** (stripped).  
- **Response (200):** **Employee** object.

---

### DELETE `/employees/{id}`

- **Auth:** HR only.  
- **Response (200):** `{"message":"Employee deleted."}`

---

## Events

### GET `/events`

- **Auth:** No (public on routes file).

#### Query parameters

| Param | Values | Description |
|-------|--------|-------------|
| `filter` | `upcoming`, `past`, `all` | Default `all`; invalid → `all` |
| `limit` | number | If **no** `page`: cap list length 1–100 |
| `page`, `per_page` | | If `page` set, uses pagination wrapper |

#### Response

- Array of **Event** objects or `{ data, meta }`.

#### Notes

- `upcoming`: `date >= today`, ascending date.  
- `past`: `date < today`, descending.

---

### POST `/events`

- **Auth:** Yes. **Body:**

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `title` | string | Yes | max 500 |
| `date` | string | Yes | `YYYY-MM-DD` |
| `location` | string | No | max 500 |
| `description` | string | No | |
| `organizer` | string | No | max 255 |

- **Response (201):** **Event** with `created_by` = current user id.

---

### PATCH `/events/{id}`

- **Auth:** Yes. Partial update; same fields with `sometimes`.  
- **Response (200):** **Event**.

---

### DELETE `/events/{id}`

- **Auth:** Yes. **Response (200):** `{"message":"Event deleted."}`

---

## Holidays (HR)

### GET `/holidays`

- **Auth:** HR. Ordered by `date` asc. Supports list/pagination modes.

### POST `/holidays`

**Body:**

| Field | Type | Required |
|-------|------|----------|
| `name` | string | Yes |
| `date` | string | Yes `YYYY-MM-DD` |
| `description` | string | No |

**Response (201):** **Holiday**

### PATCH `/holidays/{id}`

Partial; **Response (200):** **Holiday**

### DELETE `/holidays/{id}`

**Response (200):** `{"message":"Holiday deleted."}`

---

## Leave allocations (HR)

### GET `/leave-allocations`

- **Auth:** HR. Sort: `assigned_on` desc. List/pagination modes. Items: **Leave allocation** objects.

### POST `/leave-allocations/bulk`

Adds same **days** to **every** employee’s balance for a calendar month.

**Body:**

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `days` | number | Yes | > 0, max 2 decimal places |
| `month` | number | Yes | 1–12 |
| `year` | number | Yes | 2000–2100 |

**Response (200):** `{"message":"Bulk leave allocation applied."}`

### POST `/leave-allocations/individual`

**Body:**

| Field | Type | Required |
|-------|------|----------|
| `employee_id` | UUID | Yes — must exist |
| `days` | number | Yes |
| `month` | number | Yes |
| `year` | number | Yes |
| `reason` | string | No |

**Response (200):** `{"message":"Individual leave allocation applied."}`

---

## Leave requests

### GET `/leave-requests`

- **Auth:** Yes.  
- **HR:** all requests. **Non-HR:** only `employee_id` = current user id.  
- **Query:** `sort` only `created_at` (default); `direction` asc/desc.  
- **Response:** array or paginated **Leave request** objects.

---

### GET `/leave-requests/mine`

- **Auth:** Yes. Always scoped to current user id. List/pagination modes.

---

### POST `/leave-requests`

- **Auth:** Yes.

#### Body fields

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `employee_id` | string | Yes | **Must equal** authenticated user’s UUID |
| `employee_name` | string | Yes | |
| `employee_email` | string | No | |
| `department` | string | No | |
| `position` | string | No | |
| `leave_type` | string | Yes | |
| `start_date` | string | Yes | date |
| `end_date` | string | Yes | >= start |
| `number_of_days` | number | Yes | min 0.01, max 2 dp |
| `reason` | string | No | |
| `contact_during_leave` | string | No | |
| `covering_person` | string | No | |
| `has_supporting_document` | boolean | No | |
| `supporting_document_url` | string | No | max 2048 |
| `status` | string | No | default `Pending` |
| `apply_date` | string | No | date; default now |

#### Response (201)

**Leave request** object.

#### Errors

- **403** if `employee_id` ≠ auth user:

```json
{
  "message": "employee_id must match the authenticated user.",
  "code": "FORBIDDEN"
}
```

#### Notes

- Notifies HR/HoD by email (queued).

---

### GET `/leave-requests/{id}`

- **Auth:** Yes. HR or owner (`leave.employee_id` === user id).  
- **403** otherwise.

---

### PATCH `/leave-requests/{id}`

- **Auth:** **HR only.**

#### Body

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `status` | string | Yes | `Approved`, `Rejected`, `Pending` |
| `rejection_reason` | string | No | **Required** when `Rejected` |

#### Errors

- **422** custom when reject without reason:

```json
{
  "message": "rejection_reason is required when rejecting.",
  "errors": {
    "rejection_reason": ["Required for rejected status."]
  },
  "code": "VALIDATION_ERROR"
}
```

#### Response (200)

**Leave request** object (updated).  
**Notes:** Approval deducts `number_of_days` from employee `leave_balance` (2 dp). Emails applicant on status **change** to Approved/Rejected.

---

## Notices

### GET `/notices/public`

- **Auth:** No.

#### Query

| Param | Type | Default | Max |
|-------|------|---------|-----|
| `limit` | number | 3 | 50 |

#### Response (200)

Array of **Notice** where `audience.type` = `all`, newest first.

---

### GET `/notices/for-me`

- **Auth:** Yes. If user has no employee profile, **200** with `[]` (non-paginated) or empty paginated shape when `page` used.

#### Logic

Includes notices where:

- `audience.type` = `all`, or  
- `department` audience with JSON `targets` containing user’s department, or  
- `employee` audience with `targets` containing employee **profile** UUID.

Supports pagination when `page` present.

---

### GET `/notices/{id}`

- **Auth:** Yes. **Response (200):** **Notice** (no audience check on show).

---

### GET `/notices` (HR)

- **Auth:** HR. `sort` = `created_at` only; `direction` asc/desc. List/pagination.

---

### POST `/notices` (HR)

**Body:** `title`, `content`, `audience` (with `audience.type` required, `audience.targets` optional array of strings), optional `date`, `author`, `author_id` — if author blank, filled from current user.

**Response (201):** **Notice**

---

### PATCH `/notices/{id}` (HR)

Partial update. **Response (200):** **Notice**

---

### DELETE `/notices/{id}` (HR)

**Response (200):** `{"message":"Notice deleted."}`

---

## Quizzes

### GET `/quizzes`

- **Auth:** Yes. `sort` = `title` only; `direction` default `asc`. List/pagination. Items: **Quiz**.

### GET `/quizzes/{id}`

- **Auth:** Yes. **Response (200):** **Quiz**

### POST `/quizzes` (HR)

**Body:**

| Field | Type | Required |
|-------|------|----------|
| `title` | string | Yes |
| `description` | string | No |
| `time_limit` | number | Yes 1–1440 minutes |
| `questions` | array | Yes min 1 |

**Each question** may use **either** camelCase or snake_case keys:

- `questionText` or `question_text` (string)  
- `options` (array) — padded/truncated to **4** strings  
- `correctAnswer` or `correct_answer` (int) — **0–3** index

**Response (201):** **Quiz** with normalized `questions`.

#### 422 examples

- Each question must be object.  
- `correct_answer` must be 0–3.

### PATCH `/quizzes/{id}` (HR)

Partial; same rules. **Response (200):** **Quiz**

### DELETE `/quizzes/{id}` (HR)

**Response (200):** `{"message":"Quiz deleted."}`

---

## Quiz results

### GET `/quiz-results` (HR)

#### Query

| Param | Type | Description |
|-------|------|-------------|
| `quiz_id` | UUID | Optional filter; must exist in `quizzes` |

List/pagination. Items: **Quiz result**.

---

### GET `/quiz-results/mine`

- **Auth:** Yes. Results for `user_id` = current user, `completed_at` desc. List/pagination.

---

### POST `/quiz-results`

#### Body

| Field | Type | Required |
|-------|------|----------|
| `quiz_id` | UUID | Yes |
| `quiz_title` | string | Yes |
| `user_id` | UUID | Yes — **must match** auth user |
| `user_email` | string | Yes |
| `score` | number | Yes 0–100 |
| `answers` | object/array | Yes |
| `completed_at` | string | No — default now |

#### Response (201)

**Quiz result** object.

#### Errors

- **403** if `user_id` mismatch:

```json
{
  "message": "user_id must match the authenticated user.",
  "code": "FORBIDDEN"
}
```

---

## System

### GET `/health`

- **Auth:** No  
- **Response (200):**

```json
{
  "status": "ok",
  "database": true,
  "time": "2026-04-10T12:00:00+00:00"
}
```

- **`database`:** boolean — PDO connection succeeded.

---

# Quick reference table

| Method | Path | Auth | HR only |
|--------|------|------|---------|
| GET | `/health` | No | No |
| GET | `/notices/public` | No | No |
| GET | `/events` | No | No |
| POST | `/auth/register` | No | No |
| POST | `/auth/login` | No | No |
| GET | `/auth/sign-in-methods` | No | No |
| POST | `/auth/forgot-password` | No | No |
| POST | `/auth/reset-password` | No | No |
| POST | `/auth/logout` | Yes | No |
| GET | `/auth/user` | Yes | No |
| POST | `/auth/change-password` | Yes | No |
| GET | `/employees/hr-staff` | Yes | No |
| GET | `/employees/by-email/{email}` | Yes | No* |
| GET | `/employees/by-code/{employeeId}` | Yes | No* |
| GET | `/employees/{id}/contracts` | Yes | No* |
| GET | `/employee-contracts/{id}` | Yes | No* |
| GET | `/employees/{id}` | Yes | No* |
| PATCH | `/employees/{id}` | Yes | No* |
| GET | `/notices/for-me` | Yes | No |
| GET | `/notices/{id}` | Yes | No |
| POST | `/events` | Yes | No |
| PATCH | `/events/{id}` | Yes | No |
| DELETE | `/events/{id}` | Yes | No |
| GET | `/documents` | Yes | No |
| GET | `/leave-requests` | Yes | No |
| GET | `/leave-requests/mine` | Yes | No |
| POST | `/leave-requests` | Yes | No |
| GET | `/leave-requests/{id}` | Yes | No |
| GET | `/quizzes` | Yes | No |
| GET | `/quizzes/{id}` | Yes | No |
| GET | `/quiz-results/mine` | Yes | No |
| POST | `/quiz-results` | Yes | No |
| GET | `/chats/{chatId}/messages` | Yes | No |
| POST | `/chats/{chatId}/messages` | Yes | No |
| PATCH | `/messages/{id}` | Yes | No |
| GET | `/employees` | Yes | **Yes** |
| POST | `/employees` | Yes | **Yes** |
| POST | `/employees/contract` | Yes | **Yes** |
| POST | `/employees/{id}/contracts` | Yes | **Yes** |
| DELETE | `/employees/{id}` | Yes | **Yes** |
| GET | `/notices` | Yes | **Yes** |
| POST | `/notices` | Yes | **Yes** |
| PATCH | `/notices/{id}` | Yes | **Yes** |
| DELETE | `/notices/{id}` | Yes | **Yes** |
| GET | `/holidays` | Yes | **Yes** |
| POST | `/holidays` | Yes | **Yes** |
| PATCH | `/holidays/{id}` | Yes | **Yes** |
| DELETE | `/holidays/{id}` | Yes | **Yes** |
| POST | `/documents` | Yes | **Yes** |
| DELETE | `/documents/{id}` | Yes | **Yes** |
| GET | `/leave-allocations` | Yes | **Yes** |
| POST | `/leave-allocations/bulk` | Yes | **Yes** |
| POST | `/leave-allocations/individual` | Yes | **Yes** |
| PATCH | `/leave-requests/{id}` | Yes | **Yes** |
| GET | `/chats/inbox` | Yes | **Yes** |
| POST | `/quizzes` | Yes | **Yes** |
| PATCH | `/quizzes/{id}` | Yes | **Yes** |
| DELETE | `/quizzes/{id}` | Yes | **Yes** |
| GET | `/quiz-results` | Yes | **Yes** |
| GET | `/analytics/summary` | Yes | **Yes** |
| GET | `/analytics/leave-by-employee` | Yes | **Yes** |

\*HR-only column No with asterisk: HR **or** owning employee where documented.

---

*Generated from the Laravel route and controller source in this repository. If the code changes, regenerate or diff against this file.*
