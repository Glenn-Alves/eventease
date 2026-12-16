# EventEase Account Guide

EventEase has three types of accounts: **Participant**, **Organizer**, and **Admin**. This guide shows how to create each one and how to fix common account problems.

| Account type | Who it is for | How it is created |
|---|---|---|
| Participant | People who register for events | Register page |
| Organizer | People who create and run events | Register page, then an admin must approve it |
| Admin | The people who run the platform | Command on the server, or the Admins page (owner only) |

---

## 1. Participant account

1. Open the register page (`/register`).
2. Choose the account type **Participant**.
3. Fill in the name, email, and password, tick the Terms and Privacy Policy box, and click **Register**.
4. The **Participant Dashboard** opens.

## 2. Organizer account

1. Open the register page (`/register`).
2. Choose the account type **Event Organizer**, tick the Terms and Privacy Policy box, and click **Register**.
3. The **waiting for approval** page opens. The organizer cannot create events yet.
4. An admin opens **Requests** and clicks **Approve** (or **Decline**, with a reason).
5. The organizer clicks **Check status again**. After approval, the **Organizer Dashboard** opens.

## 3. Admin account

Nobody can register as an admin on the website. The register page only offers Participant and Organizer.

### 3.1 The first admin (the owner)

Run these commands in the project folder, on the computer where the project runs:

```bash
php artisan migrate
php artisan admin:create
```

The command asks for a name, an email, and a password (at least 8 characters). The password does not show while you type. Then log in on the normal login page (`/login`). The **Admin dashboard** opens.

The first admin is the **owner**. Only the owner can create other admins.

Every computer has its own database. If your groupmates run the project on their own computers, each one must run `php artisan admin:create` once. Admin accounts are not stored in Git.

### 3.2 More admins (owner only)

1. Log in as the owner.
2. Open **Admins** in the top menu.
3. Under **Create an admin account**, fill in the name, email, password, and password confirmation.
4. Click **Create admin account**.

A new admin can manage events and accounts, but does not see the **Admins** page. To take away admin access, click **Remove admin access** next to the person. The account becomes a normal participant account. The owner cannot be removed.

---

## 4. Forgot a password

Use **Forgot your password?** on the login page. This needs email to be set up. On a local computer it usually is not, so use this instead. In the project folder:

```bash
php artisan tinker
```

Then type (change the email and the password):

```php
$user = App\Models\User::where('email', 'person@example.com')->first();
$user->password = Hash::make('NewPassword123!');
$user->save();
```

Type `exit` to leave tinker.

## 5. Safety rules

- Use a strong password for admin accounts, and do not reuse your email password.
- Never write real passwords in files that go to GitHub.
- Create only as many admins as you need. An admin can delete events and accounts.

## 6. Common problems

| Problem | What to check |
|---|---|
| An organizer only sees the waiting page | An admin has not approved the account yet. Open **Requests** as admin |
| An admin lands on the participant dashboard | The account type is not Admin. Check it with tinker: `App\Models\User::where('email', 'person@example.com')->value('role')` |
| The **Admins** page shows an error | Only the owner (the first admin) can open it |
| An error says a column such as `account_status` is missing | Run `php artisan migrate` |
| "These credentials do not match our records" | Check the email and the password. Or reset the password with tinker (section 4) |