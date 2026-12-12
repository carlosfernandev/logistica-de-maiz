1. Flujo de Autenticación y Selección en React

1. Login (POST /api/login): React envía email y password. Laravel valida con Sanctum y devuelve el token (o cookie SPA) junto con la lista de tenants a los que pertenece el usuario:json
   {
   "user": { "id": 1, "name": "Carlos", "email": "carlos@gmail.com" },
   "tenants": [
   { "id": 10, "name": "Empresa Alpha", "role": "admin" },
   { "id": 24, "name": "Consultora Beta", "role": "member" }
   ]
   }
   Usa el código con precaución.
1. Estado en React:
   • Si tenants.length === 1: React guarda automáticamente tenants[0].id en localStorage y en tu estado global (Context / Zustand / Redux) y redirige al Dashboard.
   • Si tenants.length > 1: React muestra un selector de empresa antes de entrar al Dashboard.
1. Interceptor en Axios / Fetch: Todas las peticiones posteriores hacia /api/* envían automáticamente la cabecera:javascript
   // api/axios.js
   api.interceptors.request.use((config) => {
   const tenantId = localStorage.getItem('active_tenant_id');
   if (tenantId) {
   config.headers['X-Tenant-ID'] = tenantId;
   }
   return config;
   });
   Usa el código con precaución.

1. Middleware de API en Laravel (SetTenantFromHeader)

Este middleware intercepta cada llamada a la API protegida por auth:sanctum, verifica que el usuario tenga permiso sobre el X-Tenant-ID enviado y establece el contexto global.
php
// app/Http/Middleware/SetTenantFromHeader.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantFromHeader
{
public function handle(Request $request, Closure $next): Response
{
$user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // 1. Leer cabecera X-Tenant-ID (o usar el único tenant si solo tiene uno)
        $tenantId = $request->header('X-Tenant-ID');

        if (! $tenantId) {
            // Fallback útil mientras tienes 1 solo tenant o para peticiones iniciales
            $tenant = $user->tenants()->first();

            if (! $tenant) {
                return response()->json(['message' => 'El usuario no pertenece a ningún tenant.'], 403);
            }
        } else {
            // 2. Validar pertenencia en la tabla pivote tenant_user
            $tenant = $user->tenants()->where('tenants.id', $tenantId)->first();

            if (! $tenant) {
                return response()->json(['message' => 'Acceso denegado a este tenant.'], 403);
            }
        }

        // 3. Registrar el tenant activo y el rol del usuario en este tenant
        app()->instance('currentTenant', $tenant);
        app()->instance('currentTenantRole', $tenant->pivot->role);

        return $next($request);
    }

}
Usa el código con precaución.

Registro de Rutas en routes/api.php

Separa las rutas que no requieren un tenant seleccionado (como login, perfil global o listar mis empresas) de las rutas del negocio que sí requieren el contexto del tenant:
php
// Rutas públicas
Route::post('/login', [AuthController::class, 'login']);

// Rutas autenticadas SIN contexto de tenant aún
Route::middleware('auth:sanctum')->group(function () {
Route::get('/me', [AuthController::class, 'me']); // Devuelve user + tenants
Route::post('/tenants', [TenantController::class, 'store']); // Crear nueva empresa
Route::post('/logout', [AuthController::class, 'logout']);
});

// Rutas del negocio CON contexto de tenant obligatorio
Route::middleware(['auth:sanctum', SetTenantFromHeader::class])->group(function () {
Route::apiResource('customers', CustomerController::class);
Route::apiResource('invoices', InvoiceController::class);
// Todos estos modelos usan el Trait BelongsToTenant automáticamente
});
Usa el código con precaución.

3. Preparando el terreno para crecer (De 1 Admin a Múltiples Usuarios)

Aunque hoy tengas 1 solo admin por tenant, estructurar la tabla pivote tenant_user con una columna role desde el día uno te ahorra refactorizaciones dolorosas:

1. Hoy: Cuando un usuario se registra y crea su empresa, haces:php
   $tenant = Tenant::create(['name' => $request->company_name]);
   $user->tenants()->attach($tenant->id, ['role' => 'admin']);
   Usa el código con precaución.
2. Autorización limpia con Gates o Policies:
   En lugar de preguntar $user->is_admin (que sería global y rompería el multi-tenancy), evalúas el rol en el contexto del tenant actual registrado en el middleware:php
   // En AppServiceProvider::boot()
   Gate::define('manage-tenant', function (User $user) {
   return app()->bound('currentTenantRole')
   && app('currentTenantRole') === 'admin';
   });
   Usa el código con precaución.
   En tus controladores o FormRequests solo llamas $this->authorize('manage-tenant'). Si mañana ese mismo usuario es invitado como member a otra empresa, en esa segunda empresa el Gate devolverá false automáticamente.
3. Invalidación de caché en React al cambiar de tenant:
   Si usas TanStack Query (React Query) o SWR, incluye el tenantId en tus queryKeys (por ejemplo: ['invoices', tenantId]). Así, cuando el usuario cambie de empresa en el selector de React, la interfaz refrescará los datos al instante sin mostrar datos cacheados de la empresa anterior.
