# Authentication & Authorization Guide

This document outlines how authentication, roles, and login mechanisms are structured in the Travel Application, incorporating **Sanctum (API)**, **Socialite (Google/Facebook)**, and **Spatie (Role-Based Access Control)**.

## 1. System Roles
Using `spatie/laravel-permission`, the application handles the following roles:
- `Admin`: Full access to the dashboard and system settings.
- `Super Admin`: Separate portal account with system-wide access and exclusive control over Super Admin assignments.
- `Service Provider`: Can manage their own agencies/hotels/packages.
- `Customer`: Can browse and book services.
- `Technician`: Has access to specific jobs via the Technician App.

*Roles should be assigned during registration or by an authorized administrator. The Super Admin role is assigned only through the dedicated provisioning workflow.*

## 2. API Authentication (Laravel Sanctum)

For mobile and frontend frameworks (React/Vue/Next.js) communicating with this Laravel backend, token-based authentication is used.

### Login Flow (API)
**Endpoint:** `POST /api/login`

**Payload:**
```json
{
    "email": "user@example.com",
    "password": "password123",
    "device_name": "iphone-13" 
}
```

**Response:** Returns a Bearer Token along with a `UserResource` containing eager-loaded roles.
```json
{
    "token": "1|abc123token...",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "user@example.com",
        "role": "Customer"
    }
}
```
*Frontend must attach this token to `Authorization: Bearer {token}` headers for protected routes.*

## 3. Social Authentication (Laravel Socialite)

Integration provides easy onboarding for Customers.

### Social Login Flow
1. **Redirect to Provider:** `GET /auth/{provider}/redirect` (e.g., `provider = google`)
2. **Provider Callback:** `GET /auth/{provider}/callback`
    - Application automatically finds or creates the user in `SocialiteController`.
    - Automatically assigns the `Customer` role.
    - Generates a Sanctum Token (if API logic is requested) or logs the user in via Session.

## 4. Middleware & Route Protection

Routes are protected by roles/permissions.
```php
// API routes protected by Sanctum
Route::middleware('auth:sanctum')->group(function () {
    
    // Role-specific routes
    Route::middleware(['role:Admin'])->group(function () {
        // Admin only endpoints
    });

    Route::middleware(['role:Technician'])->group(function () {
        // Technician endpoints
    });
});
```

## 5. Admin Staff Access

The admin portal supports least-privilege staff roles in addition to the full Admin role:

- **Admin:** full access to the admin modules, but cannot access the Super Admin portal or assign the Super Admin role.
- **Operations:** dashboard, agencies, bookings, packages, hotels, transport, coupons, and notifications.
- **Finance:** dashboard, payments, reports, and notifications.
- **Content Editor:** dashboard, homepage content, page heroes, experiences, stories, and notifications.

Admin module access is checked on the server for every route; the sidebar also hides modules the signed-in staff member cannot access. Existing accounts marked as Admin retain full access. Agency portal accounts remain separate.

Admin create, update, and delete actions are recorded in the Admin-only Activity Log. The log excludes passwords, remember tokens, gateway payloads, and agency verification documents.

For an existing installation, initialize the roles and permissions without resetting demo accounts or passwords:

```bash
php artisan db:seed --class=AdminAccessSeeder
```

New staff accounts must be assigned a staff role and a password of at least 12 characters. Avoid running the full demo `DatabaseSeeder` against production data.

## 6. Super Admin Portal

The separate Super Admin portal is available at `/super-admin/login`. It provides a live platform dashboard and access to the existing admin modules. Only active accounts with the `super_admin` role can sign in; standard Admin accounts cannot open the Super Admin dashboard or assign that role.

Create the first Super Admin explicitly:

1. Set `SUPER_ADMIN_NAME`, `SUPER_ADMIN_EMAIL`, and a unique `SUPER_ADMIN_PASSWORD` of at least 16 characters in the deployment environment. Do not commit credentials.
2. Confirm the application is pointed at the intended database and that a current backup exists.
3. Run `php artisan db:seed --class=SuperAdminSeeder`.

This dedicated seeder creates or updates only the configured Super Admin account and initializes the admin permissions. It is not included in the demo `DatabaseSeeder`, and it never uses a built-in password.

## 7. Agency Portal

Agency accounts have a separate login at `/agency/login`, registration at `/agency/register`, and dashboard at `/agency/dashboard`. The agency dashboard shows that agency's own packages, bookings, upcoming trips, and successful BDT payments; customer and booking data is scoped to the signed-in agency.

## 8. Security Practices Implemented
- **Form Requests:** `StoreUserRequest` and `LoginRequest` validate all incoming parameters to prevent tampering.
- **Rate Limiting:** Protects `/login` endpoints to prevent brute-force attacks (`RateLimiter`).
- **Resource Transformation:** The `UserResource` strips sensitive parameters (like passwords) before sending the model over the API.
