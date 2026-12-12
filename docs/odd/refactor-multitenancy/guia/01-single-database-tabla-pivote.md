Como el esquema físico está compartido, mantener una identidad única por usuario evita duplicar registros de perfil, simplifica la autenticación nativa de Laravel y te permite cambiar entre empresas sin cerrar sesión.
Aquí tienes la arquitectura completa paso a paso para implementarlo en Laravel:

1. Esquema de Base de Datos

Mantén la tabla users intacta (con su email único) y añade una columna opcional current_tenant_id para recordar la última empresa en la que trabajó el usuario.
php
// 1. Tabla tenants
Schema::create('tenants', function (Blueprint $table) {
$table->id();
$table->string('name');
$table->string('slug')->unique(); // Útil si luego usas rutas tipo /app/{tenant:slug}/dashboard
$table->timestamps();
});

// 2. Tabla pivote tenant_user
Schema::create('tenant_user', function (Blueprint $table) {
$table->id();
$table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
$table->string('role')->default('member'); // admin, editor, member
$table->timestamps();

    $table->unique(['tenant_id', 'user_id']);

});

// 3. Columna en users para persistir el tenant activo
Schema::table('users', function (Blueprint $table) {
$table->foreignId('current_tenant_id')
->nullable()
->after('id')
->constrained('tenants')
->nullOnDelete();
});
Usa el código con precaución.

2. Relaciones en los Modelos (User y Tenant)

Configura las relaciones belongsToMany y un helper para cambiar de tenant de forma segura:
php
// app/Models/User.php
class User extends Authenticatable
{
public function tenants(): BelongsToMany
{
return $this->belongsToMany(Tenant::class)
->withPivot('role')
->withTimestamps();
}

    public function currentTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'current_tenant_id');
    }

    public function switchTenant(Tenant $tenant): void
    {
        // Seguridad crítica: verificar que el usuario realmente pertenece al tenant
        if (! $this->tenants()->where('tenants.id', $tenant->id)->exists()) {
            abort(403, 'No tienes acceso a esta organización.');
        }

        $this->update(['current_tenant_id' => $tenant->id]);
        app()->instance('currentTenant', $tenant);
    }

}
Usa el código con precaución.

3. Middleware de Resolución de Contexto

Este middleware se ejecuta en cada petición autenticada, valida el current_tenant_id del usuario y lo inyecta en el contenedor de Laravel (app('currentTenant')).
php
// app/Http/Middleware/SetTenantContext.php
class SetTenantContext
{
public function handle(Request $request, Closure $next): Response
{
$user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Si no tiene tenant activo, asignamos el primero disponible o redirigimos a crear/seleccionar uno
        if (! $user->current_tenant_id) {
            $firstTenant = $user->tenants()->first();

            if (! $firstTenant) {
                return redirect()->route('tenants.create'); // Onboarding
            }

            $user->switchTenant($firstTenant);
        }

        // Validamos que aún tenga acceso (por si fue removido de la empresa mientras tenía sesión abierta)
        $tenant = $user->tenants()->find($user->current_tenant_id);

        if (! $tenant) {
            $user->update(['current_tenant_id' => null]);
            return redirect()->route('tenants.select');
        }

        // Registramos el tenant activo globalmente para esta petición
        app()->instance('currentTenant', $tenant);

        return $next($request);
    }

}
Usa el código con precaución.
Registra este middleware en tu grupo web (después de auth) o en tus rutas protegidas.

4. Aislamiento Automático de Datos (Trait BelongsToTenant)

En una sola base de datos, el mayor riesgo es olvidar un ->where('tenant_id', ...) y filtrar datos de otro cliente. Este Trait automatiza el filtrado de lectura y la asignación en escritura:
php
// app/Traits/BelongsToTenant.php
trait BelongsToTenant
{
protected static function bootBelongsToTenant(): void
{
// Filtra automáticamente todas las consultas SELECT, UPDATE y DELETE
static::addGlobalScope('tenant', function (Builder $builder) {
if (app()->bound('currentTenant')) {
$builder->where(
$builder->getModel()->getTable() . '.tenant_id',
app('currentTenant')->id
);
}
});

        // Asigna automáticamente el tenant_id al hacer Model::create()
        static::creating(function (Model $model) {
            if (app()->bound('currentTenant') && empty($model->tenant_id)) {
                $model->tenant_id = app('currentTenant')->id;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

}
Usa el código con precaución.
Aplícalo en todos tus modelos de negocio (Invoice, Project, Customer, etc.):
php
class Invoice extends Model
{
use BelongsToTenant;
}
Usa el código con precaución.

5. Flujo de Invitación de Usuarios (El caso de uso clave)

Cuando un administrador invita a alguien por correo:

1. Si el email YA existe en users: No creas un usuario nuevo ni pides contraseña. Simplemente lo vinculas en la tabla pivote ($tenant->users()->syncWithoutDetaching([$user->id => ['role' => 'member']])) y le envías un correo notificándole que ya tiene acceso al nuevo espacio de trabajo.
2. Si el email NO existe en users: Guardas la invitación en una tabla tenant_invitations con un token único. Al hacer clic en el enlace, completa su registro (nombre y contraseña), creas el registro en users y lo asocias al tenant.

Puntos críticos a vigilar en Single-Database

• Validaciones unique en formularios: Si dos empresas pueden tener un cliente con el mismo código o SKU de producto, la regla Rule::unique('products', 'sku') fallará globalmente. Debes acotarla siempre al tenant actual:php
Rule::unique('products', 'sku')->where('tenant_id', app('currentTenant')->id)
Usa el código con precaución.
• Colas (Jobs): Los Jobs en segundo plano no pasan por el middleware HTTP. Si despachas un Job, pasa el $tenantId en el constructor del Job o usa app()->instance('currentTenant', $this->tenant) dentro del método handle().
