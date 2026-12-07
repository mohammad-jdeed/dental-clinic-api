# Run Instructions

## 1. Local setup

1. Install PHP 8.3, Composer, and MySQL.
2. Extract the project.
3. Run `composer install`.
4. Create an empty database named `dental_clinic`.
5. Copy `.env.example` to `.env`.
6. Set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
7. Run `php artisan key:generate`.
8. Publish JWT configuration with `php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"`.
9. Run `php artisan jwt:secret`.
10. Run `php artisan migrate --seed`.
11. Run `php artisan serve`.

## 2. Demo users

All passwords: `Password123!`

| Email | Role | Notes |
|---|---|---|
| manager@clinic.test | general_manager | Full seeded permissions |
| reception@clinic.test | receptionist | Appointment desk actions |
| doctor1@clinic.test | doctor | Orthodontics and Endodontics; 30-minute visits |
| doctor2@clinic.test | doctor | Oral Surgery and Implants; 45-minute visits |
| patient1@clinic.test | patient | Normal patient |
| patient2@clinic.test | patient | Normal patient |
| patient3@clinic.test | patient | Restricted for 14 days |

## 3. Basic verification checklist

- [ ] `php artisan migrate:fresh --seed` completes without errors.
- [ ] Manager login returns a JWT.
- [ ] Receptionist cannot access role-management endpoints.
- [ ] Patient login and own appointment listing work.
- [ ] Patient cannot submit another patient's ID to create a booking.
- [ ] Doctor 1 cannot view Doctor 2's schedule.
- [ ] Receptionist cannot access medical-record endpoints.
- [ ] A doctor cannot edit a record for an appointment assigned to another doctor.
- [ ] An appointment outside the weekly schedule is rejected.
- [ ] An overlapping appointment is rejected.
- [ ] A cancelled appointment no longer blocks that time slot.
- [ ] Patient cancellation inside six hours is rejected.
- [ ] Receptionist can cancel inside six hours.
- [ ] Two no-shows within 60 days set a 14-day restriction.

## 4. Before submission

Run:

```bash
php artisan route:list --path=api
php artisan test
```

Review the output, fix any package-version or environment issue, and commit the final working state to the `main` branch.
