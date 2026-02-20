<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autorización de Acceso</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f4f9; margin: 0; }
        .card { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 400px; width: 100%; text-align: center; }
        h1 { font-size: 1.5rem; margin-bottom: 1rem; color: #333; }
        p { color: #666; margin-bottom: 2rem; }
        .btn { display: inline-block; padding: 0.75rem 1.5rem; border-radius: 4px; border: none; cursor: pointer; font-size: 1rem; font-weight: bold; text-decoration: none; transition: opacity 0.2s; }
        .btn-primary { background: #4f46e5; color: white; margin-right: 0.5rem; }
        .btn-secondary { background: #e5e7eb; color: #374151; }
        .btn:hover { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Autorizar a {{ $client->name }}</h1>
        <p>Esta aplicación solicita acceso a tu perfil (<strong>{{ $user->email }}</strong>) con los siguientes permisos: 
            <br><em>{{ implode(', ', collect($scopes)->pluck('id')->all()) }}</em>
        </p>

        <!-- Formulario de Aprobación -->
        <form method="POST" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            
            <button type="submit" class="btn btn-primary">Aprobar</button>
        </form>

        <!-- Formulario de Denegación -->
        <form method="POST" action="{{ route('passport.authorizations.deny') }}" style="margin-top: 1rem;">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            
            <button type="submit" class="btn btn-secondary">Denegar</button>
        </form>
    </div>
</body>
</html>
