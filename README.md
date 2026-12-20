# Dolphin CRM

INFO2180 Project 2

## Local setup with XAMPP

Clone the Member 1 handoff branch and open the project directory.

```powershell
git clone --branch auth-users https://github.com/Teedray/info2180-project2.git
Set-Location info2180-project2
```

Start MySQL in XAMPP and import `schema.sql` from the project directory. This creates `dolphin_crm` and seeds the coursework administrator.

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' --host=127.0.0.1 --port=3306 --user=root --execute='source schema.sql'
```

Start the local PHP server and open [Dolphin CRM](http://127.0.0.1:8000/). Set `DOLPHIN_DB_PORT` to your MariaDB or MySQL port. Standard XAMPP uses `3306`.

```powershell
$env:DOLPHIN_DB_PORT = '3306'
$sessionDir = Join-Path $env:TEMP 'dolphin-crm-sessions'
New-Item -ItemType Directory -Path $sessionDir -Force | Out-Null
& 'C:\xampp\php\php.exe' -d "session.save_path=$sessionDir" -S 127.0.0.1:8000 -t public
```

Use the administrator credentials from the project brief. For the handoff check, sign in, add a contact assigned to yourself, and verify that it appears under **All Contacts**, its type filter, and **Assigned to me**.

## Contact Details handoff

- Start `contacts-notes` from the agreed `auth-users` handoff commit.
- The contact name and **View** link both point to `index.php?view=contact&id=<contact ID>`. Replace the Contact Details placeholder in `public/index.php` with the details view.
- Use `app/database.php` for PDO and `$_SESSION['user_id']` for the signed-in user.
- Links marked `data-view` and forms marked `data-ajax` use the shared handler in `public/login.js`. POST forms include an `action`, a `csrf_token`, and a `.form-feedback` element. Successful actions can return a JSON `message` and `location` to refresh the relevant view.
