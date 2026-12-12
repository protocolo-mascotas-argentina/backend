# MaxMind GeoLite2 Database Setup Guide

This guide will help you set up the MaxMind GeoLite2 Country database for geographic access restrictions in Misión Mascota.

## Overview

The GeoIP feature allows restricting access to the application based on visitor location. Currently configured to allow access from:
- **AR** (Argentina) - Primary market
- **UY** (Uruguay) - Nearby region
- **US** (United States) - Servers and search engines

## Prerequisites

- Laravel Sail environment running
- Internet access to download the database
- MaxMind account (free)

## Step 1: Create MaxMind Account

1. Go to: https://www.maxmind.com/en/geolite2/signup
2. Fill out the registration form
3. Confirm your email address
4. Log in to your account

## Step 2: Generate License Key

1. Navigate to **Account** → **Manage License Keys**
2. Click **Generate New License Key**
3. Provide a description (e.g., "Misión Mascota Production")
4. Select **No** for "Will this key be used for GeoIP Update?" (unless you want automatic updates)
5. Click **Confirm**
6. **IMPORTANT**: Save the license key immediately - it will only be shown once!

## Step 3: Download Database

### Option A: Manual Download (Recommended for first setup)

1. Navigate to **Download Files** in your MaxMind account
2. Find **GeoLite2 Country**
3. Select **MaxMind DB binary** format
4. Click **Download .tar.gz**
5. Extract the archive on your local machine
6. Locate the file: `GeoLite2-Country.mmdb`

### Option B: Using geoipupdate (For automatic updates)

If you want automatic monthly updates, install and configure `geoipupdate`:

```bash
# This is optional - only if you want automated updates
# Documentation: https://github.com/maxmind/geoipupdate
```

## Step 4: Install Database in Application

### Using Laravel Sail (Development/Production)

```bash
# 1. Create the geoip directory if it doesn't exist
./vendor/bin/sail artisan storage:link
mkdir -p storage/app/geoip

# 2. Copy the database file to the storage directory
# Replace /path/to/download with your actual download path
cp /path/to/download/GeoLite2-Country.mmdb storage/app/geoip/

# 3. Verify file permissions
chmod 644 storage/app/geoip/GeoLite2-Country.mmdb

# 4. Verify ownership (should be www-data or sail user)
ls -la storage/app/geoip/
```

### Direct File Copy (Alternative)

If you prefer, you can directly place the file:

```bash
# From your host machine
cp ~/Downloads/GeoLite2-Country.mmdb ./storage/app/geoip/
```

## Step 5: Configure Environment

Edit your `.env` file and add/update these variables:

```bash
# GeoIP Country Restrictions
GEOIP_ENABLED=true
GEOIP_ALLOWED_COUNTRIES=AR,UY,US
GEOIP_DATABASE_PATH=  # Leave empty to use default path
GEOIP_CACHE_ENABLED=true
GEOIP_CACHE_DURATION=86400
GEOIP_FAIL_OPEN=true
GEOIP_BYPASS_IPS=127.0.0.1,::1
GEOIP_TESTING_MODE=false
```

### Configuration Options Explained

- **GEOIP_ENABLED**: Set to `true` to activate the feature
- **GEOIP_ALLOWED_COUNTRIES**: Comma-separated list of ISO country codes
- **GEOIP_DATABASE_PATH**: Leave empty to use default (`storage/app/geoip/GeoLite2-Country.mmdb`)
- **GEOIP_CACHE_ENABLED**: Cache lookups for better performance
- **GEOIP_CACHE_DURATION**: How long to cache in seconds (86400 = 24 hours)
- **GEOIP_FAIL_OPEN**: Allow access if database fails (recommended `true`)
- **GEOIP_BYPASS_IPS**: IPs that bypass restrictions (localhost, admin IPs)
- **GEOIP_TESTING_MODE**: Set to `true` to disable blocking for testing

## Step 6: Verify Installation

Run the verification command:

```bash
./vendor/bin/sail artisan geoip:verify
```

Expected output:
```
🔍 Verifying GeoIP Configuration...

Feature Enabled: Enabled
📁 Database Path: /var/www/html/storage/app/geoip/GeoLite2-Country.mmdb
✓ GeoIP database found
✓ Database is readable
  - Build Date: 2024-12-10
  - Type: GeoLite2-Country
  - Binary Format: 2.0

🧪 Testing lookup with known IP (8.8.8.8)...
✓ Test lookup successful: US (United States)

⚙️  Configuration Summary:
  - Allowed Countries: AR, UY, US
  - Cache Enabled: Yes
  - Cache Duration: 86400 seconds
  - Fail Open: Yes
  - Testing Mode: Disabled
  - Bypass IPs: 127.0.0.1, ::1

✅ GeoIP verification complete! Everything looks good.
```

## Step 7: Testing

### Test with Testing Mode

Before enabling in production, test with testing mode:

```bash
# Enable testing mode
GEOIP_TESTING_MODE=true
```

This allows you to verify logs and behavior without blocking real traffic.

### Test Blocked Access

To simulate blocked access:

1. Temporarily add your IP to the allowed list
2. Clear cache: `./vendor/bin/sail artisan cache:clear`
3. Access the site in incognito mode
4. Check the logs: `./vendor/bin/sail artisan log:read 50`

### Test Authenticated Bypass

1. Create a test user account
2. Log in
3. Change `GEOIP_ALLOWED_COUNTRIES` to exclude your country
4. Verify you can still access (authenticated users bypass the check)

## Database Updates

MaxMind releases database updates on the **first Tuesday of each month**.

### Manual Update Process

```bash
# 1. Download the new database from MaxMind
# 2. Backup the current database
cp storage/app/geoip/GeoLite2-Country.mmdb \
   storage/app/geoip/GeoLite2-Country.mmdb.backup

# 3. Replace with new file
cp /path/to/new/GeoLite2-Country.mmdb \
   storage/app/geoip/GeoLite2-Country.mmdb

# 4. Clear cache
./vendor/bin/sail artisan cache:clear

# 5. Verify new database
./vendor/bin/sail artisan geoip:verify
```

### Set a Calendar Reminder

Add a monthly reminder to update the database on the first Tuesday of each month.

### Automatic Updates (Recommended)

The application includes an automatic update feature that downloads and installs new database versions.

#### Step 1: Configure MaxMind API Credentials

1. Log in to your MaxMind account: https://www.maxmind.com/en/account/login
2. Navigate to **Account** → **Manage License Keys**
3. Find your **Account ID** (displayed at the top of the page)
4. Generate a new **License Key** if you don't have one:
   - Click **Generate New License Key**
   - Description: "Misión Mascota Auto-Update"
   - Will this be used for GeoIP Update? **Yes**
   - Click **Confirm**
   - **Save the license key immediately** (shown only once!)

5. Add credentials to `.env`:
```bash
MAXMIND_ACCOUNT_ID=123456
MAXMIND_LICENSE_KEY=your_license_key_here
GEOIP_UPDATE_ENABLED=true
```

#### Step 2: Verify Automatic Update Works

Test the update command manually:

```bash
./vendor/bin/sail artisan geoip:update
```

Expected output:
```
🔄 Starting GeoIP database update...

📦 Creating backup of current database...
✓ Backup created: GeoLite2-Country.mmdb.backup.2024-12-19_15-30-00

⬇️  Downloading database from MaxMind...
✓ Downloaded 6.25 MB

📂 Extracting database...
✓ Database extracted

🔍 Verifying database...
  - Type: GeoLite2-Country
  - Build: 2024-12-10
✓ Database verified
✓ Database installed

🗑️  Clearing GeoIP cache...
✓ Cache cleared

✅ GeoIP database updated successfully!
```

#### Step 3: Force Update (Optional)

By default, the update only runs if the database is older than 7 days. To force an update:

```bash
./vendor/bin/sail artisan geoip:update --force
```

#### Step 4: Scheduled Updates

The application automatically schedules database updates:
- **Schedule**: Every Wednesday at 03:00 AM
- **Reason**: MaxMind releases updates on the first Tuesday of each month
- **Safety**: Includes backup, verification, and automatic rollback on failure

Verify the schedule is active:

```bash
./vendor/bin/sail artisan schedule:list
```

You should see:
```
geoip:update .... Wednesdays at 03:00 ....... Next Due: 1 day from now
```

#### Update Process Details

The automatic update:
1. ✅ Checks if update is needed (file older than 7 days)
2. ✅ Creates backup of current database (keeps last 3 backups)
3. ✅ Downloads latest database from MaxMind
4. ✅ Extracts and verifies the database
5. ✅ Tests database with known IP (8.8.8.8 → US)
6. ✅ Installs new database
7. ✅ Clears GeoIP cache
8. ✅ Automatically rolls back on any error

#### Monitoring Updates

Check update logs:

```bash
# View application logs
./vendor/bin/sail artisan log:read 50 | grep -i geoip

# Check last successful update
ls -lah storage/app/geoip/
```

#### Disable Automatic Updates

If you prefer manual updates:

```bash
# In .env
GEOIP_UPDATE_ENABLED=false
```

Or remove from the schedule in `app/Console/Kernel.php`.

## Troubleshooting

### Database Not Found

```
✗ GeoIP database file not found!
```

**Solution**: Verify the file exists and path is correct:
```bash
ls -la storage/app/geoip/
```

### Permission Denied

```
Failed to read database: Permission denied
```

**Solution**: Fix file permissions:
```bash
chmod 644 storage/app/geoip/GeoLite2-Country.mmdb
chown www-data:www-data storage/app/geoip/GeoLite2-Country.mmdb
```

### Test Lookup Failed

```
✗ Test lookup failed
```

**Solution**:
1. Check if database is corrupted - re-download
2. Verify you have the Country database, not City
3. Check application logs for detailed error

### Legitimate Users Being Blocked

**Solution**:
1. Check if they're using VPN
2. Verify their country code is in `GEOIP_ALLOWED_COUNTRIES`
3. Temporarily disable: `GEOIP_ENABLED=false`
4. Add their IP to bypass list if permanent

### Emergency Disable

If blocking legitimate traffic:

```bash
# Quick disable via tinker
./vendor/bin/sail artisan tinker
>>> config(['geoip.enabled' => false]);

# Or update .env
GEOIP_ENABLED=false

# Then clear cache
./vendor/bin/sail artisan config:cache
```

### Automatic Update Failed

If `geoip:update` fails:

**Check credentials:**
```bash
# Verify credentials are set
php artisan tinker
>>> config('geoip.maxmind_account_id')
>>> config('geoip.maxmind_license_key')
```

**Check connectivity:**
```bash
# Test MaxMind API access
curl -u "ACCOUNT_ID:LICENSE_KEY" \
  "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-Country&license_key=LICENSE_KEY&suffix=tar.gz" \
  --head
```

**Check logs:**
```bash
# View detailed error
./vendor/bin/sail artisan log:read 100 | grep -A 10 "GeoIP database update failed"
```

**Manual rollback:**
```bash
# If update left database in bad state
cd storage/app/geoip
ls -lah GeoLite2-Country.mmdb.backup.*
# Copy most recent backup
cp GeoLite2-Country.mmdb.backup.YYYY-MM-DD_HH-MM-SS GeoLite2-Country.mmdb
```

## Production Deployment Checklist

### Initial Setup
- [ ] Database file uploaded to server (or use auto-update)
- [ ] Permissions set correctly (644)
- [ ] Environment variables configured (GEOIP_ENABLED, GEOIP_ALLOWED_COUNTRIES)
- [ ] `geoip:verify` command passes
- [ ] Testing mode enabled initially (GEOIP_TESTING_MODE=true)
- [ ] Logs monitored for 24 hours
- [ ] Testing mode disabled after verification

### Automatic Updates (Recommended)
- [ ] MaxMind account created
- [ ] MaxMind Account ID and License Key configured in .env
- [ ] `geoip:update` command tested successfully
- [ ] Laravel scheduler running (`cron` configured)
- [ ] Verify scheduled update appears in `schedule:list`
- [ ] Monitor logs after first scheduled update

### Manual Updates (Alternative)
- [ ] Monthly update reminder set (first Tuesday of each month)

## Adding/Removing Countries

To modify allowed countries:

```bash
# Edit .env
GEOIP_ALLOWED_COUNTRIES=AR,UY,US,CL,BR,PY

# Clear config cache
./vendor/bin/sail artisan config:cache

# Verify changes
./vendor/bin/sail artisan geoip:verify
```

## Support

For issues or questions:
- Check application logs: `./vendor/bin/sail artisan log:read 50`
- MaxMind documentation: https://dev.maxmind.com/geoip/docs
- Application repository issues

## License Information

GeoLite2 is provided under the [Creative Commons Attribution-ShareAlike 4.0 International License](https://creativecommons.org/licenses/by-sa/4.0/).

This product includes GeoLite2 data created by MaxMind, available from https://www.maxmind.com.
