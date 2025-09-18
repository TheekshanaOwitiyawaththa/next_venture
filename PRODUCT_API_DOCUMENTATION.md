# Product API Documentation

This document describes the Product CRUD API endpoints for the Next Venture application.

## Base URL
```
http://your-domain.com/api
```

## Authentication
Currently, the API endpoints are not protected by authentication. In a production environment, you should implement proper authentication middleware.

## Endpoints

### 1. Get Product Status Options
Get available product status options with their labels and styling information.

**Endpoint:** `GET /api/products/status-options`

**Response:**
```json
{
  "success": true,
  "data": {
    "0": {
      "label": "Pending",
      "color": "#fbbf24",
      "class": "bg-yellow-100 text-yellow-800 border-yellow-300"
    },
    "1": {
      "label": "Active",
      "color": "#10b981",
      "class": "bg-green-100 text-green-800 border-green-300"
    },
    "2": {
      "label": "Inactive",
      "color": "#ef4444",
      "class": "bg-red-100 text-red-800 border-red-300"
    }
  }
}
```

### 2. List Products
Get a paginated list of products with optional filtering and searching.

**Endpoint:** `GET /api/products`

**Query Parameters:**
- `search` (optional): Search products by name (1-255 characters)
- `status` (optional): Filter by status (0, 1, or 2)
- `sort_by` (optional): Sort field - id, name, price, stock, status, created_at, updated_at (default: created_at)
- `sort_order` (optional): Sort direction - asc or desc (default: desc)
- `per_page` (optional): Items per page, 1-100 (default: 15)

**Example:** `GET /api/products?search=laptop&status=1&sort_by=name&sort_order=asc&per_page=10`

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Laptop Pro",
      "price": "1299.99",
      "stock": 50,
      "status": 1,
      "status_label": "Active",
      "status_color": "#10b981",
      "status_class": "bg-green-100 text-green-800 border-green-300",
      "created_at": "2024-01-15T10:30:00.000000Z",
      "updated_at": "2024-01-15T10:30:00.000000Z",
      "order_items_count": 5
    }
  ],
  "pagination": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 45,
    "from": 1,
    "to": 15
  }
}
```

### 3. Create Product
Create a new product.

**Endpoint:** `POST /api/products`

**Request Body:**
```json
{
  "name": "New Product",
  "price": 99.99,
  "stock": 100,
  "status": 1
}
```

**Validation Rules:**
- `name`: required, string, 2-255 characters, alphanumeric with spaces and common punctuation only
- `price`: required, numeric, $0.01 - $999,999.99, proper decimal format
- `stock`: required, integer, 0 - 999,999 units
- `status`: required, integer, must be 0 (Pending), 1 (Active), or 2 (Inactive)

**Custom Validation Rules:**
- High-value products (>$1000) must have at least 10 units in stock

**Response:**
```json
{
  "success": true,
  "message": "Product created successfully",
  "data": {
    "id": 1,
    "name": "New Product",
    "price": "99.99",
    "stock": 100,
    "status": 1,
    "status_label": "Active",
    "status_color": "#10b981",
    "status_class": "bg-green-100 text-green-800 border-green-300",
    "created_at": "2024-01-15T10:30:00.000000Z",
    "updated_at": "2024-01-15T10:30:00.000000Z"
  }
}
```

**Error Response (422):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "name": ["The name field is required."],
    "price": ["The price must be at least 0."]
  }
}
```

### 4. Get Single Product
Get a specific product by ID.

**Endpoint:** `GET /api/products/{id}`

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Laptop Pro",
    "price": "1299.99",
    "stock": 50,
    "status": 1,
    "status_label": "Active",
    "status_color": "#10b981",
    "status_class": "bg-green-100 text-green-800 border-green-300",
    "created_at": "2024-01-15T10:30:00.000000Z",
    "updated_at": "2024-01-15T10:30:00.000000Z",
    "order_items_count": 5
  }
}
```

### 5. Update Product
Update an existing product. Supports both PUT and PATCH methods.

**Endpoint:** `PUT /api/products/{id}` or `PATCH /api/products/{id}`

**Request Body:**
```json
{
  "name": "Updated Product Name",
  "price": 149.99,
  "stock": 75,
  "status": 1
}
```

**Validation Rules:** (all fields are optional for updates)
- `name`: string, 2-255 characters, alphanumeric with spaces and common punctuation only
- `price`: numeric, $0.01 - $999,999.99, proper decimal format
- `stock`: integer, 0 - 999,999 units
- `status`: integer, must be 0 (Pending), 1 (Active), or 2 (Inactive)

**Custom Validation Rules for Updates:**
- High-value products (>$1000) must have at least 10 units in stock
- Cannot set stock to 0 for active products with pending orders
- Cannot deactivate products with pending orders

**Response:**
```json
{
  "success": true,
  "message": "Product updated successfully",
  "data": {
    "id": 1,
    "name": "Updated Product Name",
    "price": "149.99",
    "stock": 75,
    "status": 1,
    "status_label": "Active",
    "status_color": "#10b981",
    "status_class": "bg-green-100 text-green-800 border-green-300",
    "created_at": "2024-01-15T10:30:00.000000Z",
    "updated_at": "2024-01-15T11:45:00.000000Z"
  }
}
```

### 6. Delete Product
Delete a product. Products with existing order items cannot be deleted.

**Endpoint:** `DELETE /api/products/{id}`

**Response:**
```json
{
  "success": true,
  "message": "Product deleted successfully"
}
```

**Error Response (422):**
```json
{
  "success": false,
  "message": "Cannot delete product that has been ordered. Consider setting status to inactive instead."
}
```

## Status Values
- `0`: Pending
- `1`: Active
- `2`: Inactive

## Error Handling
All endpoints return consistent error responses with the following structure:

```json
{
  "success": false,
  "message": "Error description",
  "errors": {
    "field_name": ["Error message"]
  }
}
```

## Testing
Use the provided `test_product_api.php` script to test all endpoints:

```bash
php test_product_api.php
```

Make sure your Laravel development server is running:
```bash
php artisan serve
```

## Notes
- All timestamps are returned in ISO 8601 format
- Prices are returned as strings with 2 decimal places
- The API uses Laravel's built-in validation and resource transformation
- Pagination follows Laravel's standard pagination format
- Products with existing order items cannot be deleted for data integrity
