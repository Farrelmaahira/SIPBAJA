# API Response Format Reference

Envelope: `message`, `data`, `status`. List endpoints add `meta` and `links`.

## Global Rules

- HTTP status header must match `status` in body. Never 200 with error body.
- `message` = human-readable, safe to show user.
- `data` key always present. Success = payload. Error = `null` or `{ "errors": {...} }`.
- `meta` and `links` only on list endpoints.
- Never leak stack trace, SQL, file path. Log server side only.
- Frontend check HTTP status, not `message` text.
- Same field names and types always. Pick snake_case or camelCase, stay consistent.
- Dates ISO 8601. Money as integer minor unit or string.
- Version in path: `/v1/...`.

## 1. Success

### 200 OK, single resource
```json
{
  "message": "Candidate retrieved",
  "data": { "id": 1, "name": "Budi" },
  "status": 200
}
```

### 201 Created
```json
{
  "message": "Candidate created",
  "data": { "id": 3, "name": "Andi" },
  "status": 201
}
```

### 200 OK, update
```json
{
  "message": "Candidate updated",
  "data": { "id": 3, "name": "Andi Pratama" },
  "status": 200
}
```

### 200 OK, delete (envelope kept)
```json
{
  "message": "Candidate deleted",
  "data": null,
  "status": 200
}
```
Note: 204 has no body. Use 200 + envelope if you want consistency.

## 2. List with Pagination

### 200 OK, offset pagination
Query: `?page=2&per_page=10` (max `per_page` = 100)
```json
{
  "message": "Candidates retrieved",
  "data": [
    { "id": 1, "name": "Budi" },
    { "id": 2, "name": "Sari" }
  ],
  "meta": {
    "current_page": 2,
    "per_page": 10,
    "total": 42,
    "last_page": 5,
    "from": 11,
    "to": 20
  },
  "links": {
    "first": "https://api.example.com/v1/candidates?page=1",
    "prev": "https://api.example.com/v1/candidates?page=1",
    "next": "https://api.example.com/v1/candidates?page=3",
    "last": "https://api.example.com/v1/candidates?page=5"
  },
  "status": 200
}
```
- First page: `links.prev` = `null`.
- Last page: `links.next` = `null`.

### 200 OK, empty list
```json
{
  "message": "Candidates retrieved",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 10,
    "total": 0,
    "last_page": 1,
    "from": null,
    "to": null
  },
  "links": {
    "first": "https://api.example.com/v1/candidates?page=1",
    "prev": null,
    "next": null,
    "last": "https://api.example.com/v1/candidates?page=1"
  },
  "status": 200
}
```
Empty = 200, not 404.

### 200 OK, cursor pagination (big or fast-changing data)
Query: `?cursor=abc&limit=10`
```json
{
  "message": "Candidates retrieved",
  "data": [
    { "id": 11, "name": "Dewi" }
  ],
  "meta": {
    "next_cursor": "eyJpZCI6MTF9",
    "has_more": true
  },
  "status": 200
}
```

### Simpler option
Drop `links`, keep `meta` only. Frontend builds URLs from `page`.

## 3. Errors

### 400 Bad Request
```json
{
  "message": "Bad request",
  "data": null,
  "status": 400
}
```

### 401 Unauthenticated
```json
{
  "message": "Unauthenticated",
  "data": null,
  "status": 401
}
```

### 403 Forbidden
```json
{
  "message": "You do not have permission to perform this action",
  "data": null,
  "status": 403
}
```

### 404 Not Found
```json
{
  "message": "Candidate not found",
  "data": null,
  "status": 404
}
```

### 409 Conflict
```json
{
  "message": "Email already registered",
  "data": null,
  "status": 409
}
```

### 422 Validation Failed
```json
{
  "message": "Validation failed",
  "data": {
    "errors": {
      "email": ["Must be valid email"],
      "name": ["Name is required"]
    }
  },
  "status": 422
}
```

### 429 Too Many Requests
```json
{
  "message": "Too many requests",
  "data": null,
  "status": 429
}
```
Add `Retry-After` header.

### 500 Internal Server Error
```json
{
  "message": "Internal server error",
  "data": null,
  "status": 500
}
```

## 4. HTTP Status Map

| Status | Use |
|---|---|
| 200 | GET, PUT, PATCH, DELETE ok |
| 201 | POST created |
| 204 | No body (not used with this envelope) |
| 400 | Bad request |
| 401 | Not authenticated |
| 403 | No permission |
| 404 | Not found |
| 409 | Conflict |
| 422 | Validation fail |
| 429 | Rate limited |
| 500 | Server error |
