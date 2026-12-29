# Step 2: Windows Development Environment Audit & Setup Report

> **Scope Rule:** No application code (`frontend/` or `backend/`) has been created yet. This report documents the exact state of your Windows machine observed during Step 2, identifies missing or misconfigured dependencies, and provides beginner-friendly setup, verification, `PATH`, and troubleshooting instructions.

---

## 1. Current Environment Audit Summary

| Required Tool | Status | Observed Output / Path | Action Required |
| :--- | :--- | :--- | :--- |
| **Node.js LTS** | **Installed** | `v26.15.1` (`C:\Program Files\nodejs\`) — matches `OpenJS.NodeJS.LTS` | None (already installed and in `PATH`) |
| **npm** | **Installed (Blocked in PowerShell)** | `npm.cmd -v` -> `11.21.3`; `npm -v` fails due to PowerShell `ExecutionPolicy` (`Undefined` / Restricted) | Allow `RemoteSigned` scripts for `CurrentUser` (or use `npm.cmd`) |
| **PHP** | **Installed (Needs 3 extensions enabled)** | `PHP 8.2.12 (cli)` (`C:\xampp\php`); `php.ini` at `C:\xampp\php\php.ini` | Enable `zip`, `gd`, and `intl` in `php.ini` (DLLs already exist in `C:\xampp\php\ext\`) |
| **Composer** | **Missing** | Not found in `PATH` or `C:\ProgramData\ComposerSetup\bin\` | Install via official `Composer-Setup.exe` |
| **MySQL 8** | **Missing (MariaDB 10.4.32 found instead)** | `C:\xampp\mysql\bin\mysql.exe` -> `10.4.32-MariaDB`; `C:\Program Files\MySQL` does not exist | Install `Oracle.MySQL` (8.4 LTS), put MySQL 8 ahead of XAMPP MariaDB in `PATH`, and avoid port `3306` conflict |
| **Git** | **Missing** | Not found in `PATH` or `C:\Program Files\Git\cmd\` | Install `Git.Git` via `winget` |
| **Visual Studio Code** | **Missing** | Not found in `PATH`, `Program Files`, or `AppData\Local\Programs` | Install `Microsoft.VisualStudioCode` via `winget` (optional if using Antigravity IDE) |

---

## 2. Exact Verification Commands (With Beginner Explanations)

Run these commands one by one in **Windows PowerShell** after completing the installation steps below.

### 2.1 Verify Node.js
```powershell
node -v
```
- **What it does:** Runs the Node.js runtime and prints its version number (`-v` is short for `--version`).
- **Expected output:**
  ```text
  v26.15.1
  ```

### 2.2 Verify npm
```powershell
npm -v
```
- **What it does:** Runs the Node Package Manager (`npm`) that installs Next.js, TypeScript, Tailwind CSS, and Playwright packages.
- **Expected output:**
  ```text
  11.21.3
  ```
- **Note:** Until PowerShell Execution Policy is updated (Section 4.1), PowerShell blocks `npm.ps1`. You can temporarily run `npm.cmd -v`, which calls the Windows batch wrapper directly.

### 2.3 Verify PHP & Required Extensions
```powershell
php -v
php -m
```
- **What it does:**
  - `php -v` prints the PHP interpreter version (Laravel 11/12 requires PHP 8.2+).
  - `php -m` lists every compiled/enabled PHP module (`-m` = modules).
- **Expected output:**
  ```text
  PHP 8.2.12 (cli) (built: Oct 24 2023 21:15:15) (ZTS Visual C++ 2019 x64)
  ```
  And `php -m` should include: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, and `zip`.

### 2.4 Verify Composer
```powershell
composer -V
```
- **What it does:** Runs PHP's dependency manager (`-V` prints the Composer version).
- **Expected output (example):**
  ```text
  Composer version 2.x.x ...
  ```

### 2.5 Verify MySQL 8
```powershell
where.exe mysql
mysql --version
```
- **What it does:**
  - `where.exe mysql` shows **which** `mysql.exe` Windows runs first (crucial because XAMPP's MariaDB is currently on your `PATH`).
  - `mysql --version` prints the client/server version.
- **Expected output (once MySQL 8 is installed and ordered first in `PATH`):**
  ```text
  C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe
  mysql  Ver 8.4.x for Win64 on x86_64 (MySQL Community Server - GPL)
  ```

### 2.6 Verify Git
```powershell
git --version
```
- **What it does:** Confirms Git is available in your terminal for version control, commits, and Laravel/Composer workflows.
- **Expected output (example):**
  ```text
  git version 2.56.1.windows.1
  ```

### 2.7 Verify Visual Studio Code
```powershell
code --version
```
- **What it does:** Checks that VS Code and its `code` command-line launcher are installed and added to `PATH`.
- **Expected output (example):**
  ```text
  1.151.1
  <commit-hash>
  x64
  ```

---

## 3. Step-by-Step Installation Instructions for Missing Dependencies

### 3.1 Fix PowerShell Script Policy for `npm` (No Install Needed)
Run in PowerShell:
```powershell
Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned
```
- **Beginner explanation:** Windows disables running `.ps1` script files (like `npm.ps1`) by default. Setting `RemoteSigned` for `CurrentUser` only (not system-wide) allows local tools like `npm` and `npx` to run while still requiring signatures for downloaded scripts. Press `Y` and `Enter` when prompted.

### 3.2 Enable Missing PHP Extensions (`zip`, `gd`, `intl`)
All three `.dll` files already exist in `C:\xampp\php\ext\`. To enable them:
1. Open `C:\xampp\php\php.ini` in Notepad or VS Code.
2. Search for and remove the leading semicolon (`;`) on these three lines:
   ```ini
   extension=gd
   extension=intl
   extension=zip
   ```
   *(In `php.ini`, a `;` at the start of a line comments it out / disables it.)*
3. Save the file and re-run `php -m` to confirm `gd`, `intl`, and `zip` appear.

### 3.3 Install Git (`Git.Git`)
Run in PowerShell:
```powershell
winget install --source winget --accept-source-agreements --accept-package-agreements --id Git.Git -e
```
- **Beginner explanation:** `winget` is Windows' built-in package manager. `--source winget` uses the official community repository, `--id Git.Git -e` selects the exact (`-e`) Git package, and the accept flags skip interactive license prompts.
- After installing, configure your identity once:
  ```powershell
  git config --global user.name "Your Name"
  git config --global user.email "you@example.com"
  ```

### 3.4 Install Visual Studio Code (`Microsoft.VisualStudioCode`)
Run in PowerShell:
```powershell
winget install --source winget --accept-source-agreements --accept-package-agreements --id Microsoft.VisualStudioCode -e
```
- **Recommended VS Code Extensions for This Stack:**
  - `bmewburn.vscode-intelephense-client` (PHP / Laravel IntelliSense)
  - `bradlc.vscode-tailwindcss` (Tailwind CSS autocomplete)
  - `dbaeumer.vscode-eslint` & `esbenp.prettier-vscode` (TypeScript / Next.js linting & formatting)
  - `ms-playwright.playwright` (Playwright test runner)

### 3.5 Install Composer (PHP Dependency Manager)
Composer is not packaged in the `winget` repository, so install it using the official Windows installer:
1. Download `Composer-Setup.exe` from `https://getcomposer.org/download/`.
2. Run `Composer-Setup.exe`.
3. When asked for the PHP executable path, confirm it points to:
   ```text
   C:\xampp\php\php.exe
   ```
4. Leave **"Add this PHP to your PATH"** checked if prompted; the installer automatically adds `C:\ProgramData\ComposerSetup\bin` to `PATH`.
5. **Close and reopen PowerShell**, then run `composer -V`.

### 3.6 Install MySQL 8 (`Oracle.MySQL`)
Run in PowerShell:
```powershell
winget install --source winget --accept-source-agreements --accept-package-agreements --id Oracle.MySQL -e
```
- **What happens during setup:**
  1. The installer installs MySQL Server 8.4 LTS under `C:\Program Files\MySQL\MySQL Server 8.4\`.
  2. During the MySQL Configurator wizard:
     - **Port Conflict Prevention:** If you keep XAMPP's MariaDB service stopped, MySQL 8 can use the standard port **`3306`**. If you ever run XAMPP MariaDB simultaneously, configure MySQL 8 on port `3307` (or stop XAMPP MySQL permanently so MySQL 8 owns `3306`).
     - Set a strong **root password** (for local dev only — never commit it; later it goes into `.env` which is `.gitignore`d).
     - Enable **"Configure MySQL Server as a Windows Service"** so it starts automatically.
  3. Add `C:\Program Files\MySQL\MySQL Server 8.4\bin` to your **System `PATH` above `C:\xampp\mysql\bin`** (see Section 4).

---

## 4. How to Configure Windows `PATH` Variables

The `PATH` environment variable tells Windows which folders to search when you type commands like `php`, `git`, `composer`, `node`, or `mysql`.

### Step-by-Step GUI Guide (Windows 10 / 11)
1. Press the **Windows Key**, type `Environment Variables`, and select **Edit the system environment variables**.
2. Click the **Environment Variables...** button near the bottom right.
3. Under **System variables** (or **User variables** for single-user installs), select **`Path`** and click **Edit...**.
4. Verify these entries exist (add any that are missing using **New**):
   - `C:\Program Files\nodejs\` *(already present)*
   - `C:\xampp\php` *(already present)*
   - `C:\Program Files\MySQL\MySQL Server 8.4\bin` *(move this **ABOVE** `C:\xampp\mysql\bin` using **Move Up** so `mysql` invokes MySQL 8 instead of XAMPP MariaDB)*
   - `C:\ProgramData\ComposerSetup\bin` *(added by Composer-Setup)*
   - `C:\Program Files\Git\cmd` *(added by Git installer)*
   - `C:\Users\FH Computers\AppData\Local\Programs\Microsoft VS Code\bin` *(added by VS Code installer)*
5. Click **OK** on all three dialogs.
6. **Important:** Close and reopen all PowerShell / terminal windows and VS Code. Terminals only read `PATH` when they start!

---

## 5. Troubleshooting Common Windows Setup Issues

| Symptom | Cause | Solution |
| :--- | :--- | :--- |
| `npm.ps1 cannot be loaded because running scripts is disabled` | PowerShell `ExecutionPolicy` is `Restricted`/`Undefined`. | Run `Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned`, or run `npm.cmd` temporarily. |
| `mysql --version` still prints `10.4.32-MariaDB` after installing MySQL 8 | `C:\xampp\mysql\bin` appears **before** `MySQL Server 8.4\bin` in `PATH`. | Open Environment Variables -> `Path`, move `C:\Program Files\MySQL\MySQL Server 8.4\bin` **above** `C:\xampp\mysql\bin`, and restart PowerShell. |
| MySQL 8 service fails to start / port `3306` already in use | XAMPP's MySQL/MariaDB service is running on port `3306`. | Open XAMPP Control Panel -> click **Stop** on MySQL (and uncheck its autostart service), then start the `MySQL84` Windows service in `services.msc`. |
| `'composer' is not recognized` right after running `Composer-Setup.exe` | Terminal was already open before `PATH` changed. | Close and reopen PowerShell. Verify `C:\ProgramData\ComposerSetup\bin` is in `$env:PATH -split ";"`. |
| `composer create-project` complains about missing `ext-zip` or slow downloads | `extension=zip` is commented out in `C:\xampp\php\php.ini`. | Uncomment `extension=zip`, `extension=gd`, and `extension=intl` in `C:\xampp\php\php.ini` and verify with `php -m`. |
| `winget` hangs asking about `msstore` terms | `msstore` source prompts interactively on first run. | Always pass `--source winget --accept-source-agreements` to `winget` commands. |
