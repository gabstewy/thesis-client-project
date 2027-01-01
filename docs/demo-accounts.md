# Demo accounts (development only)

Two seeders create accounts. Each refuses to run outside the `local` and `testing` environments. Never use these on a real server.

Password for every account: `demo-password-1`

Grade texts need a registered number: sign in as a student or parent and open Settings → Mobile number. The code appears in `storage/logs/laravel.log`.

## Full demo data: `php artisan db:seed`

| Role | Username | Notes |
|---|---|---|
| Teacher | teacher1 | Teaches "Core demo subject" and "Work Immersion demo" to STEM 11A |
| Teacher | teacher2 | Teaches "Core demo subject 2" to STEM 11A (use it to check teacher1 cannot open it) |
| Guardian | demoparent1 | Linked to students demo-2026-001 and demo-2026-002 |
| Guardian | demoparent2 | Linked to student demo-2026-003 |
| Students | demo-2026-001 to demo-2026-008 | All enrolled in STEM 11A |

Admin: use your own admin account.

## One of each: `php artisan migrate:fresh --seeder=MinimalSeeder`

This erases the database first.

| Role | Username | Notes |
|---|---|---|
| Admin | admin | |
| Teacher | teacher1 | Teaches General Mathematics to STEM 11A and is its adviser |
| Student | stu-001 | Ana Cruz |
| Guardian | parent1 | Linked to Ana Cruz |