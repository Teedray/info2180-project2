# Dolphin CRM

INFO2180 Project 2

## Local setup with XAMPP

Clone the shared `main` branch and open the project directory.

```powershell
git clone --branch main https://github.com/Teedray/info2180-project2.git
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

## Demo logins

| Role | Email | Password |
| --- | --- | --- |
| Seeded Admin | `admin@project2.com` | `password123` |
| Demo Member | `main.member@example.test` | `MainMember9` |

Importing `schema.sql` creates the Admin account. On a fresh setup, sign in as Admin and go to **Users → Add User** to create the demo Member. Enter `Main` as the first name and `Member` as the last name, use the email and password above, and select the **Member** role.

Sign in, add a contact assigned to yourself, and verify that it appears under **All Contacts**, its type filter, and **Assigned to me**.

## Contact details

- The contact name and **View** link both open `index.php?view=contact&id=<contact ID>`.
- Use the details page to assign the contact to yourself, switch between Sales Lead and Support, or add a note.
- Use `app/database.php` for PDO and `$_SESSION['user_id']` for the signed-in user.
- Links marked `data-view` and forms marked `data-ajax` use the shared handler in `public/login.js`. POST forms include an `action`, a `csrf_token`, and a `.form-feedback` element. Successful actions can return a JSON `message` and `location` to refresh the relevant view.
