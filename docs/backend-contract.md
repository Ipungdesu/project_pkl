# Backend Contract

## Operator portal

The operator portal is server-rendered with Blade. Every route under `/operator`
requires an authenticated user with the `operator` role. Other authenticated
roles receive `403`; guests are redirected to login.

### Routes

| Method | Path | Name | Contract |
| --- | --- | --- | --- |
| GET | `/operator/dashboard` | `operator.dashboard` | Overview metrics from users, activity logs, applications, job openings, and the latest ETL run. |
| GET | `/operator/users` | `operator.users.index` | User directory; accepts `search`, `role`, and `status` filters and paginates 10 rows. |
| POST | `/operator/users/admins` | `operator.users.admins.store` | Creates an admin account. The server forces role `admin` and flashes the generated temporary password once. |
| GET | `/operator/users/{user}/edit` | `operator.users.edit` | Edit form for admin accounts only. |
| PUT | `/operator/users/{user}` | `operator.users.update` | Updates an admin's name and email. |
| PATCH | `/operator/users/{user}/suspend` | `operator.users.suspend` | Suspends an eligible non-operator account. |
| PATCH | `/operator/users/{user}/activate` | `operator.users.activate` | Reactivates an eligible non-operator account. |
| POST | `/operator/users/{user}/reset-password` | `operator.users.reset-password` | Issues a new temporary password for an admin and flashes it once. |
| GET | `/operator/audit` | `operator.audit.index` | Filtered activity log; accepts `time`, `category`, and `search`, paginates 15 rows. |
| GET | `/operator/audit/export` | `operator.audit.export` | Streams CSV with the same filters, capped at 10,000 rows. |

### User directory

`search` matches user name and email. `role` accepts `operator`, `admin`,
`magang`, or `karyawan`. `status` accepts `active`, `suspended`, or `locked`;
`locked` means an active account whose `locked_until` is in the future.

The directory includes the most recent `auth/login_success` timestamp and IP
address. Operators cannot edit operator accounts or suspend/reactivate their own
account. Email addresses must remain unique. There is no permanent-delete
operation.

Admin creation and password reset generate a server-side temporary password.
The password is hashed in the user record and returned only through a one-time
flash message; activity-log metadata never contains the password. Database
sessions for the affected account are deleted when the configured session
driver is `database`. Other session drivers are not generically revocable by
this operation.

### Activity log and CSV

The audit page accepts:

- `time`: `all`, `1h`, `today`, or `7d` (defaults to `all`).
- `category`: `auth`, `security`, `application`, `document`, or `admin`.
- `search`: action, actor name/email, or IP substring.

Displayed timestamps and time filters use Asia/Jakarta. Actor details are
resolved from `users`; deleted or absent actors are shown as `Sistem/Anonim`.
Only whitelisted metadata keys are presented, and Blade output is escaped.
CSV export applies the same filters and escapes cells beginning with `=`, `+`,
`-`, or `@` to prevent spreadsheet formula injection. Each export is recorded
as an `admin/audit_exported` activity log.

### Activity log actions

Account administration records `admin_created`, `admin_updated`,
`user_suspended`, `user_activated`, and `password_reset_issued` in
`activity_logs`. Audit exports record `audit_exported`. Passwords and OTP
secrets must never be placed in activity-log metadata.

## Shared file storage and media URLs

Uploaded files are routed through `App\Support\FileStorage` to configurable
public and private disks (`APP_PUBLIC_DISK` / `APP_PRIVATE_DISK`).

### Public media accessors

Blade views must read public asset URLs through model `*_url` accessors instead
of calling `Storage::disk('public')->url(...)` or hardcoding `/storage/...`
paths:

- `JobOpening`: `$jobOpening->image_url` (or `$job['imageUrl']` from `KarirJobPresenter`)
- `CarouselSlide`: `$carouselSlide->image_url`
- `GalleryItem`: `$galleryItem->image_url`
- `Profile`: `$profile->photo_url`
- `DocumentTemplate`: `$documentTemplate->background_url`, `$documentTemplate->signature_url`

Every `*_url` accessor returns `null` when the underlying path is empty and
does **not** perform a remote `exists()` check on S3 per render. Views must
handle `null` gracefully and provide a fallback image or placeholder state
(and handle broken-image fallback when an older path is missing).

### Private files

Private documents (`ApplicationDocument`, `IssuedDocument`) do not expose any
public URL accessor. They must only be served through authenticated application
routes that enforce authorization policies (for example
`route('application-documents.download', $document)`), streaming directly from
`FileStorage::privateDisk()`.
