<!-- 13049653-46d5-4add-ae48-a46e33f8b664 11bf6ebd-fe50-48a2-b9ca-7ddc61cd1cd3 -->
# Monolith Laravel + AdminLTE (Local) with Spatie RBAC

## Scope

- Convert to traditional web-guard sessions (form login) while keeping existing APIs.
- Use AdminLTE UI via local assets in `public/adminlte` (no CDN).
- Implement Dashboard + RBAC management (Users, Roles, Permissions) first.

## Architecture & Auth

- Web monolith with Blade views: `resources/views`.
- Keep Sanctum for API tokens if needed by existing modules; web UI uses session/cookie.
- Use session-based web guard with custom `LoginController` and simple Blade views (no Breeze).
- Middleware strategy (Laravel 11+/12): reference middleware classes directly in routes; register aliases in `bootstrap/app.php` only if needed.

## Assets (No CDN)

- Reference AdminLTE assets from `public/adminlte`.
- Create base layout `resources/views/layouts/adminlte.blade.php` with sections, sidebar, topbar, footer.
- Include `resources/js/app.js`, `resources/css/app.css` via Vite plus AdminLTE CSS/JS directly from `public` paths.

Small example (Blade head links):

```html
<link rel="stylesheet" href="/adminlte/plugins/fontawesome-free/css/all.min.css">
<link rel="stylesheet" href="/adminlte/dist/css/adminlte.min.css">
<link rel="stylesheet" href="/adminlte/fontgoogle.css">
```

Footer scripts:

```html
<script src="/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="/adminlte/dist/js/adminlte.min.js"></script>
```

## Navigation & Layout

- Partials: `resources/views/layouts/partials/{navbar,sidebar,footer}.blade.php`.
- Standard AdminLTE sidebar with RBAC-gated menu items using `@can`, `@role` (Spatie).
- Breadcrumb component per page.

## RBAC (Spatie Permission)

- Ensure `config/permission.php` is configured; publish if not.
- Add `HasRoles` to `App\Models\User` and guards for `web`.
- Seed baseline roles: Owner/Admin/Manager/Cashier (+ others from current domain) and permissions for user/role/permission management.
- Route middlewares: `role:Admin|Owner`, `permission:view users`, etc.

## Auth & Routes

- Auth routes: `/login`, `/logout`, `/password/*` (Breeze Blade routes).
- Group protected routes with `auth` and granular RBAC:
```php
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::middleware('permission:view users')->group(function () {
        Route::resource('users', UserWebController::class);
    });
    Route::middleware('permission:manage roles')->group(function () {
        Route::resource('roles', RoleWebController::class);
    });
    Route::middleware('permission:view permissions')->group(function () {
        Route::get('permissions', [PermissionWebController::class, 'index'])->name('permissions.index');
    });
});
```


## Controllers (Web layer)

- Create web controllers (separate from `App\Http\Controllers\Api\...`):
  - `DashboardController` (single-action `__invoke`).
  - `UserWebController`, `RoleWebController`, `PermissionWebController` mapping to Blade views.
- Use existing repositories/logic where possible; otherwise call Eloquent models directly with policies.

## Views (Initial Pages)

- Dashboard: KPIs and quick links using AdminLTE cards.
- Users: index/search/paginate, create/edit forms, show, soft-delete if needed.
- Roles: index + modal edit permissions (checkbox grid grouped by categories).
- Permissions: read-only list.

## Policies & Middleware

- Add policies for `User`, `Role`, `Permission` as needed.
- Use Spatie middlewares per-route; avoid global binding except auth.

## Database & Seeding

- Verify existing `RolePermissionSeeder.php` for web guard compatibility; extend to include UI permissions: `view users`, `create users`, `edit users`, `delete users`, `view roles`, `manage roles`, `view permissions`.
- Ensure `DatabaseSeeder` assigns an Owner/Admin user with all permissions.

## Integration with Existing APIs

- Keep `/api/*` as is; web UI may call server-rendered controllers.
- Where required (e.g., large lists), progressively enhance with small JS snippets; prefer server-rendered first.

## Testing & Docs

- Add feature tests for auth, RBAC gates, and Users/Roles pages.
- Update documentation per your standards:
  - `docs/architecture.md`: new monolith web layer, layout structure.
  - `docs/decisions.md`: session auth over SPA, AdminLTE local assets.
  - `docs/todo.md`: progress; move finished to Recently Completed.
  - `MEMORY.md`: notable fixes/decisions.
- After each milestone, verify UI flows with browser at `http://localhost:8000` (assume server running).

## Rollout Phases

1) Baseline auth + layout + assets wiring

2) Dashboard page

3) RBAC seeding + middleware

4) Users CRUD

5) Roles + Permissions management UI

6) Hardening: tests, policies, audits, docs

## Success Criteria

- No CDN requests; all AdminLTE assets served from `/adminlte`.
- Session-based auth works; dashboard reachable only when logged in.
- RBAC gates enforce visibility and access for Users/Roles/Permissions.
- Clean AdminLTE layout reused across pages.

### To-dos

- [ ] Install Breeze Blade and enable session-based web login/logout routes
- [ ] Create AdminLTE base layout and partials using local assets
- [ ] Reference /adminlte assets and verify no CDN usage in layout
- [ ] Enable Spatie HasRoles on User, guards set for web
- [ ] Seed roles and permissions for UI management
- [ ] Define web routes with auth and permission middlewares
- [ ] Build AdminLTE dashboard page with cards and stats
- [ ] Implement Users web CRUD with search/pagination
- [ ] Implement Roles management and permission assignment UI
- [ ] Implement Permissions read-only list page
- [ ] Add policies and feature tests for RBAC & web pages
- [ ] Update architecture, decisions, todo, memory per standards