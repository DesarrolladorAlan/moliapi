<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;
use L5Swagger\L5SwaggerServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->register(L5SwaggerServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::useClientModel(\App\Models\OAuthClient::class);
        Passport::enablePasswordGrant();

        Passport::tokensExpireIn(now()->addDays(15));
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::personalAccessTokensExpireIn(now()->addMonths(6));

        Passport::tokensCan([
            'profile' => 'Acceso a información básica del perfil',
            'admin' => 'Acceso a funciones administrativas',
            'service' => 'Acceso para comunicación servicio-a-servicio',
        ]);

        // OAuth2 Authorization View (Closure-based for reliability)
        Passport::authorizationView(function (array $params) {
            $client = $params['client'];
            $user = $params['user'];
            $scopes = $params['scopes'];
            $request = $params['request'];
            $authToken = $params['authToken'];

            $scopeList = implode(', ', collect($scopes)->pluck('id')->all());
            $approveUrl = route('passport.authorizations.approve');
            $denyUrl = route('passport.authorizations.deny');
            $csrfToken = csrf_token();
            $state = $request->state ?? '';

            return response(<<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autorizar Acceso</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { background: white; padding: 2.5rem; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); max-width: 420px; width: 100%; text-align: center; }
        h1 { font-size: 1.4rem; margin-bottom: 0.5rem; color: #1a1a2e; }
        .info { color: #666; margin-bottom: 1.5rem; font-size: 0.95rem; line-height: 1.5; }
        .scopes { background: #f8f9fa; border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; text-align: left; }
        .scopes strong { color: #333; }
        .btn { display: inline-block; padding: 0.8rem 2rem; border-radius: 8px; border: none; cursor: pointer; font-size: 1rem; font-weight: 700; transition: opacity 0.2s; margin: 0.3rem; }
        .btn-approve { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-deny { background: #e5e7eb; color: #374151; }
        .btn:hover { opacity: 0.85; }
        .actions { display: flex; gap: 0.5rem; justify-content: center; }
    </style>
</head>
<body>
    <div class="card">
        <h1>🔐 Autorizar a {$client->name}</h1>
        <p class="info">La aplicación solicita acceso a tu cuenta <strong>{$user->email}</strong></p>
        
        <div class="scopes">
            <strong>Permisos solicitados:</strong><br>{$scopeList}
        </div>

        <div class="actions">
            <form method="POST" action="{$approveUrl}">
                <input type="hidden" name="_token" value="{$csrfToken}">
                <input type="hidden" name="state" value="{$state}">
                <input type="hidden" name="client_id" value="{$client->id}">
                <input type="hidden" name="auth_token" value="{$authToken}">
                <button type="submit" class="btn btn-approve">✅ Aprobar</button>
            </form>

            <form method="POST" action="{$denyUrl}">
                <input type="hidden" name="_token" value="{$csrfToken}">
                <input type="hidden" name="_method" value="DELETE">
                <input type="hidden" name="state" value="{$state}">
                <input type="hidden" name="client_id" value="{$client->id}">
                <input type="hidden" name="auth_token" value="{$authToken}">
                <button type="submit" class="btn btn-deny">❌ Denegar</button>
            </form>
        </div>
    </div>
</body>
</html>
HTML);
        });

        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url') . "/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });
    }
}
