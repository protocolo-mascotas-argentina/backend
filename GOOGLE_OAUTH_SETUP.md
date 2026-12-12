# Google OAuth Setup & Testing Guide

## Debugging Features Added

The implementation now includes comprehensive debugging to help you test locally:

### 1. Debug Configuration Endpoint
Visit: `http://localhost/auth/google/debug`

This endpoint shows:
- ✓ Whether Client ID and Secret are configured
- ✓ The redirect URI being used
- ✓ App environment and URL
- ✓ Socialite installation status

**Note:** Only available in `local` and `development` environments.

### 2. Detailed Logging
All OAuth operations are logged to `storage/logs/laravel.log`:
- When you click "Sign in with Google" (redirect)
- When Google returns to your callback
- User data received from Google
- Whether a new user was created or existing user logged in
- Any errors that occur

## Setup Instructions

### Step 1: Create Google OAuth Application

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the **Google+ API** (required for Socialite)
4. Go to **Credentials** → **Create Credentials** → **OAuth 2.0 Client IDs**
5. Configure OAuth consent screen (if not done already):
   - User Type: External (for testing)
   - App name: Mision Mascota
   - User support email: your email
   - Developer contact: your email
6. Create OAuth Client ID:
   - Application type: **Web application**
   - Name: Mision Mascota Local
   - Authorized redirect URIs:
     ```
     http://localhost/auth/google/callback
     ```
7. Copy the **Client ID** and **Client Secret**

### Step 2: Configure Environment Variables

Add to your `.env` file:

```env
GOOGLE_CLIENT_ID=your-client-id-here.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-client-secret-here
GOOGLE_REDIRECT_URI=/auth/google/callback
```

### Step 3: Restart Sail

```bash
./vendor/bin/sail artisan config:clear
./vendor/bin/sail restart
```

## Testing Locally

### 1. Check Configuration
Visit: `http://localhost/auth/google/debug`

You should see:
```json
{
    "app_env": "local",
    "app_url": "http://localhost",
    "google_client_id": "123456789012-abcdef...",
    "google_client_secret": "✓ Configurado (35 caracteres)",
    "google_redirect_uri": "/auth/google/callback",
    "full_redirect_url": "http://localhost/auth/google/callback",
    "socialite_installed": "✓"
}
```

### 2. Test OAuth Flow

1. Go to `http://localhost/login`
2. Click **"Continuar con Google"**
3. You should be redirected to Google's sign-in page
4. Sign in with your Google account
5. You should be redirected back and logged in

### 3. Check Logs

Monitor the logs in real-time:
```bash
./vendor/bin/sail logs -f
```

Or view the log file:
```bash
tail -f storage/logs/laravel.log
```

Look for entries like:
```
[timestamp] local.INFO: Google OAuth: Iniciando redirección a Google
[timestamp] local.INFO: Google OAuth: Recibiendo callback de Google
[timestamp] local.INFO: Google OAuth: Usuario obtenido de Google
[timestamp] local.INFO: Google OAuth: Creando nuevo usuario
[timestamp] local.INFO: Google OAuth: Usuario autenticado exitosamente
```

## Common Issues & Solutions

### Issue: "redirect_uri_mismatch" Error
**Solution:** Make sure the redirect URI in Google Console exactly matches:
```
http://localhost/auth/google/callback
```

### Issue: "Client ID not configured"
**Solution:**
- Check that `GOOGLE_CLIENT_ID` is set in `.env`
- Run `./vendor/bin/sail artisan config:clear`
- Visit `/auth/google/debug` to verify

### Issue: "Error 400: invalid_request"
**Solution:** Enable the Google+ API in your Google Cloud Console project

### Issue: User created but not showing in database
**Solution:** Check logs for errors. Make sure the migration ran:
```bash
./vendor/bin/sail artisan migrate:status
```

## Database Inspection

Check created users:
```bash
./vendor/bin/sail artisan tinker
>>> User::whereNotNull('google_id')->get(['id', 'name', 'email', 'google_id', 'avatar']);
```

## Testing Different Scenarios

### Test 1: New User
- Use a Google account that doesn't exist in the database
- Should create a new user with auto-verified email

### Test 2: Existing User (Email Match)
- Create a user manually with the same email as your Google account
- Should link the Google account to existing user

### Test 3: Existing User (Google ID Match)
- User already has `google_id` set
- Should log in directly

## Production Setup

When deploying to production:

1. Create new OAuth credentials in Google Console
2. Add production redirect URI:
   ```
   https://your-domain.example/auth/google/callback
   ```
3. Update `.env` on production server
4. The debug endpoint (`/auth/google/debug`) will NOT be accessible in production

## Removing Debug Features

When ready for production, you can:
1. Remove the debug route from `routes/auth.php`
2. Remove the `debugConfig()` method from the controller
3. Optionally reduce logging verbosity (but keep error logging)
