# Authenticated Product API Documentation

This document describes the authenticated Product CRUD API endpoints using Laravel Sanctum for authentication.

## Base URL
```
http://your-domain.com/api
```

## Authentication
All Product API endpoints now require authentication using Laravel Sanctum. You need to:
1. Register a new user or login with existing credentials
2. Include the Bearer token in the Authorization header for all requests

## Authentication Endpoints

### 1. Register User
Create a new user account.

**Endpoint:** `POST /api/auth/register`

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Validation Rules:**
- `name`: required, string, max 255 characters
- `email`: required, valid email, max 255 characters, unique
- `password`: required, string, minimum 8 characters, must be confirmed

**Response:**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "created_at": "2024-01-15T10:30:00.000000Z"
    },
    "token": "1|abcdef123456789...",
    "token_type": "Bearer"
  }
}
```

### 2. Login User
Authenticate user and get access token.

**Endpoint:** `POST /api/auth/login`

**Request Body:**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "created_at": "2024-01-15T10:30:00.000000Z"
    },
    "token": "1|abcdef123456789...",
    "token_type": "Bearer"
  }
}
```

### 3. Get User Profile
Get authenticated user's profile information.

**Endpoint:** `GET /api/auth/profile`

**Headers:**
```
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2024-01-15T10:30:00.000000Z",
    "updated_at": "2024-01-15T10:30:00.000000Z"
  }
}
```

### 4. Update User Profile
Update authenticated user's profile.

**Endpoint:** `PUT /api/auth/profile`

**Headers:**
```
Authorization: Bearer {token}
```

**Request Body:**
```json
{
  "name": "John Smith",
  "email": "johnsmith@example.com",
  "current_password": "password123",
  "password": "newpassword123",
  "password_confirmation": "newpassword123"
}
```

**Validation Rules:**
- `name`: optional, string, max 255 characters
- `email`: optional, valid email, max 255 characters, unique (except current user)
- `current_password`: required when changing password
- `password`: optional, string, minimum 8 characters, must be confirmed

### 5. Logout
Revoke current access token.

**Endpoint:** `POST /api/auth/logout`

**Headers:**
```
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "message": "Logout successful"
}
```

### 6. Logout All Devices
Revoke all access tokens for the user.

**Endpoint:** `POST /api/auth/logout-all`

**Headers:**
```
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "message": "Logged out from all devices"
}
```

## Protected Product Endpoints

All Product API endpoints now require authentication. Include the Bearer token in the Authorization header:

```
Authorization: Bearer {your-token-here}
```

### 1. List Products
**Endpoint:** `GET /api/products`

**Headers:**
```
Authorization: Bearer {token}
```

**Query Parameters:** (same as before)
- `search` (optional): Search products by name (1-255 characters)
- `status` (optional): Filter by status (0, 1, or 2)
- `sort_by` (optional): Sort field - id, name, price, stock, status, created_at, updated_at
- `sort_order` (optional): Sort direction - asc or desc
- `per_page` (optional): Items per page, 1-100

### 2. Create Product
**Endpoint:** `POST /api/products`

**Headers:**
```
Authorization: Bearer {token}
```

**Request Body:** (same validation rules as before)
```json
{
  "name": "New Product",
  "price": 99.99,
  "stock": 100,
  "status": 1
}
```

### 3. Get Single Product
**Endpoint:** `GET /api/products/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

### 4. Update Product
**Endpoint:** `PUT /api/products/{id}` or `PATCH /api/products/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

### 5. Delete Product
**Endpoint:** `DELETE /api/products/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

### 6. Get Product Status Options
**Endpoint:** `GET /api/products/status-options`

**Headers:**
```
Authorization: Bearer {token}
```

## Error Responses

### Authentication Errors (401)
```json
{
  "message": "Unauthenticated."
}
```

### Validation Errors (422)
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

### Invalid Credentials (401)
```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

## Usage Examples

### JavaScript/Fetch
```javascript
// Login
const loginResponse = await fetch('/api/auth/login', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  },
  body: JSON.stringify({
    email: 'user@example.com',
    password: 'password123'
  })
});

const loginData = await loginResponse.json();
const token = loginData.data.token;

// Use token for authenticated requests
const productsResponse = await fetch('/api/products', {
  headers: {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json'
  }
});
```

### cURL
```bash
# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"user@example.com","password":"password123"}'

# Use token for authenticated requests
curl -X GET http://localhost:8000/api/products \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json"
```

## Testing

Use the provided test script:
```bash
php artisan serve
php test_authenticated_api.php
```

## Security Notes

1. **Token Storage**: Store tokens securely (not in localStorage for production)
2. **HTTPS**: Always use HTTPS in production
3. **Token Expiration**: Tokens don't expire by default, implement expiration if needed
4. **Rate Limiting**: Consider implementing rate limiting for authentication endpoints
5. **Password Requirements**: Enforce strong password policies in production

## Migration from Unauthenticated API

If you were using the API without authentication before:

1. **Register/Login**: First, create an account or login
2. **Store Token**: Save the token from the response
3. **Add Headers**: Include `Authorization: Bearer {token}` in all requests
4. **Handle 401**: Implement proper error handling for authentication failures
