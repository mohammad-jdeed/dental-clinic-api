# Detailed System Analysis — Dental Clinic RESTful API

## 1. Client and problem summary

The client manages a dental clinic with several specialties and doctors. Each doctor may work in one or more specialties, has a recurring weekly schedule, and uses a fixed consultation duration. Patients need to discover doctors, view available appointment times, book and cancel appointments, and review their own appointment history and completed treatment details.

The previous system relied on hiding buttons in the mobile application. This is not a security control: a user can send a request manually, access another patient's information, modify a medical record without permission, or create conflicting bookings. The new API must enforce every important rule on the server, use permissions and ownership policies, protect concurrent booking operations with database transactions and row locks, and return a consistent JSON response format.

## 2. Scope and system actors

| Actor | Main responsibilities |
|---|---|
| General manager | Manage clinic setup, doctors, specialties, roles, permissions, staff access, and patient restrictions. |
| Receptionist | Register patients, book appointments for any patient, cancel appointments at any time, check patients in, and mark no-shows. Cannot read or edit medical details. |
| Doctor | View only their own appointment schedule and manage medical records for appointments assigned to them. |
| Patient | Register, authenticate, discover availability, book and cancel their own appointments, and view their own appointment history and completed treatment details. |

The application is API-only. It does not contain Blade pages or a Filament dashboard. All business operations are exposed through RESTful endpoints.

## 3. Functional requirements

1. A patient can register using name, email, phone number, and password.
2. Login returns a JWT access token. Authenticated users can view their profile, roles, and permissions, logout, and refresh a token.
3. Seed all system permissions and the four base roles: `general_manager`, `receptionist`, `doctor`, and `patient`.
4. Manage roles and permissions dynamically: search/list roles and permissions, create/update/delete roles, synchronize role permissions, grant/revoke individual permissions, and assign roles to users.
5. Protect the main `general_manager` role from being renamed, updated, or deleted.
6. Manage specialties, doctor profiles, doctor-specialty relationships, consultation duration, and weekly working schedules.
7. List specialties and doctors, with doctor filtering by specialty.
8. Generate available appointment slots for a selected doctor and date from the doctor's weekday schedule and consultation duration, excluding occupied intervals.
9. Patients can book for themselves. Receptionists and managers can book for any patient, including a new patient registered by reception.
10. Patients can view only their own upcoming and previous appointments, with optional status filtering.
11. A patient can cancel their own appointment only when at least six hours remain before its start. Receptionists and managers can cancel at any time.
12. Reception staff can record check-in and no-show actions.
13. A patient with at least two no-shows in the previous sixty days is restricted from self-booking for fourteen days. Reception and management can still book for that patient.
14. A doctor can view only their own daily schedule.
15. Diagnosis, prescription, procedures, and doctor notes are stored in a separate medical-record entity. Only the doctor assigned to the appointment can create or update that record.
16. Receptionists cannot read or modify medical record content. Patients can read their own medical details only after the appointment is completed.
17. All successful and failed API responses use one JSON structure.

## 4. Role and permission matrix

Legend: **Allowed** = allowed; **Denied** = denied; **Conditional** = allowed only under the stated condition.

| Operation | Manager | Receptionist | Doctor | Patient |
|---|---|---|---|---|
| Register a patient account | Denied through public registration | Denied through public registration; may register through staff endpoint | Denied | Allowed for self |
| Login, logout, and own profile | Allowed | Allowed | Allowed | Allowed |
| List specialties and doctors | Allowed | Allowed | Allowed | Allowed |
| Create/update/delete specialties | Allowed | Denied | Denied | Denied |
| Create/update/delete doctor profiles and schedules | Allowed | Denied | Denied | Denied |
| View available times | Allowed | Allowed | Allowed | Allowed |
| Book an appointment | Allowed for any patient | Allowed for any patient | Denied by default | Allowed for self only |
| View own patient appointments | Conditional: only if using a patient account | Denied | Denied | Allowed |
| View clinic-wide appointment data | Allowed | Allowed for operational purposes | Denied | Denied |
| View a doctor schedule | Conditional: only their own doctor profile, if one exists | Denied | Allowed for own doctor profile only | Denied |
| Cancel an appointment | Allowed at any time | Allowed at any time | Denied | Conditional: own appointment, at least six hours before start |
| Check in a patient | Allowed | Allowed | Denied | Denied |
| Mark a no-show | Allowed | Allowed | Denied | Denied |
| Read a medical record | Allowed in this training model | Denied | Conditional: assigned doctor | Conditional: own appointment after completion |
| Create/update a medical record | Denied by default | Denied | Conditional: assigned doctor only | Denied |
| List roles and permissions | Allowed | Denied | Denied | Denied |
| Create/update/delete roles | Allowed, except protected manager role | Denied | Denied | Denied |
| Grant/revoke role permissions | Allowed | Denied | Denied | Denied |
| Assign roles to users | Allowed | Denied | Denied | Denied |
| Release a patient restriction | Allowed | Denied | Denied | Denied |

The matrix describes the intended business access. The API also checks the relevant permission on each route and verifies record ownership through a Policy. A role name alone is not the route security rule.

## 5. Entities, fields, and relationships

### 5.1 User

Stores the shared login identity and contact information for patients and staff.

- `id`
- `name`
- `email` (unique)
- `phone` (unique)
- `password`
- `is_active`
- `is_restricted`
- `restricted_until`
- timestamps

A user can have one or more roles through Spatie's polymorphic role tables. Patient accounts use the `patient` role. A doctor user has one doctor profile.

### 5.2 Specialty

- `id`, `name`, `description`, `is_active`, timestamps.
- A specialty can be assigned to many doctors.
- A doctor can have many specialties.
- This many-to-many relationship is stored in `doctor_specialty`.

### 5.3 Doctor

- `id`, `user_id`, `consultation_minutes`, `bio`, `is_active`, timestamps.
- Each doctor profile belongs to one user.
- A doctor has many weekly schedule rows and appointments.
- A doctor belongs to many specialties.

### 5.4 DoctorSchedule

- `id`, `doctor_id`, `day_of_week`, `start_time`, `end_time`, `is_active`, timestamps.
- Each row describes one working interval on one weekday.
- Weekday values follow Carbon/PHP: Sunday = 0 through Saturday = 6.
- It is a separate table because a doctor may work on several weekdays and may have more than one interval in a day. It should not be stored as a comma-separated string or hard-coded in application logic.

### 5.5 Appointment

- `id`, `patient_id`, `doctor_id`, `specialty_id`
- `starts_at`, `ends_at`, `status`
- `created_by`, `checked_in_at`, `cancelled_at`, `notes`, timestamps.
- Each appointment belongs to one patient, one doctor, and one selected specialty.
- It belongs to the user who created it through `created_by` (patient self-booking or staff booking).
- The appointment is the operational event and its status changes during its lifecycle.

### 5.6 MedicalRecord

- `id`, `appointment_id`, `diagnosis`, `prescription`, `procedures`, `doctor_notes`, `created_by_doctor_id`, timestamps.
- One appointment has zero or one medical record; one medical record belongs to exactly one appointment.
- The record is separate from Appointment because medical content has stricter access rules and a different lifecycle. It should not be returned whenever basic appointment information is requested.
- A unique constraint on `appointment_id` enforces at most one record per appointment.

### 5.7 Spatie permission entities

Spatie creates `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, and `role_has_permissions`. These tables allow roles to be created and permissions to be changed without hard-coding every role in application logic.

## 6. Entity relationship diagram

```mermaid
erDiagram
    USERS ||--o| DOCTORS : "doctor profile"
    USERS ||--o{ APPOINTMENTS : "patient"
    USERS ||--o{ APPOINTMENTS : "created by"
    DOCTORS ||--o{ APPOINTMENTS : handles
    SPECIALTIES ||--o{ APPOINTMENTS : selected_for
    DOCTORS ||--o{ DOCTOR_SCHEDULES : works
    DOCTORS ||--o{ DOCTOR_SPECIALTY : has
    SPECIALTIES ||--o{ DOCTOR_SPECIALTY : includes
    APPOINTMENTS ||--o| MEDICAL_RECORDS : has
    DOCTORS ||--o{ MEDICAL_RECORDS : writes
```

## 7. Appointment statuses and allowed transitions

| Current status | Next status | Who may perform it | Condition |
|---|---|---|---|
| Pending | Confirmed | System / manager / reception | Booking passes all checks |
| Pending | Cancelled | Patient / reception / manager | Patient must satisfy the six-hour rule |
| Confirmed | Checked in | Reception / manager | Patient arrives at the clinic |
| Confirmed | Cancelled | Patient / reception / manager | Patient must satisfy the six-hour rule |
| Confirmed | No-show | Reception / manager | Appointment has started and the patient did not attend |
| Checked in | Completed | Assigned doctor | Doctor saves the medical record after the visit |
| Checked in | Cancelled | Manager / reception | Exceptional administrative correction; production systems should record the reason |

Terminal states are `completed`, `cancelled`, and `no_show`. A cancelled or no-show appointment does not occupy its time slot. A completed appointment cannot be cancelled.

The current implementation confirms a booking immediately after all booking checks pass. The `pending` state is retained for a future approval workflow because the client did not define a separate manual confirmation process.

## 8. Non-negotiable business rules

| Rule | When it is checked | Failure response |
|---|---|---|
| Appointment must be in the future | Request validation and booking service | 422 — appointment must be in the future |
| Doctor must be active | Booking transaction | 422 — doctor is not available |
| Selected specialty must belong to selected doctor | Booking transaction | 422 — doctor does not have this specialty |
| Appointment start and end must fit a working interval | Booking transaction | 422 — outside doctor schedule |
| Appointment start must align with the doctor's consultation interval | Booking transaction | 422 — invalid appointment interval |
| A doctor cannot have overlapping active appointments | Inside locked transaction | 422 — time already booked |
| A patient cannot have overlapping active appointments | Inside locked transaction | 422 — patient already has an appointment |
| Patient self-booking must use authenticated patient ID | Booking service | 403/422 if another patient is submitted |
| Restricted patient cannot self-book during restriction | Booking service | 422 — temporarily restricted |
| Reception/manager can book for a restricted patient | Booking service | Allowed |
| Patient cancellation requires at least six hours | Cancellation endpoint | 422 — contact reception |
| Reception/manager can cancel at any time | Cancellation endpoint | Allowed unless appointment is terminal |
| Only assigned doctor edits medical record | Policy and service | 403 — forbidden |
| Reception cannot read medical details | Permission middleware and controller | 403 — forbidden |
| Patient sees only own appointments and records | Query ownership and Policy | 403/404 — not available |
| Doctor sees only own schedule | Doctor-profile-scoped query | 403 — forbidden |
| Concurrent requests cannot reserve the same doctor slot | Database transaction, doctor row lock, and overlap recheck | Second request receives a conflict validation response |
| Two no-shows in a rolling 60-day window restrict the patient for 14 days | No-show transaction | Restriction is applied automatically |
| Every API response uses the same structure | API exception renderer and response helper | Consistent JSON envelope |

Standard response envelope:

```json
{
  "success": true,
  "message": "Appointment booked successfully.",
  "data": {},
  "errors": null
}
```

Validation errors use HTTP 422 and place field messages in `errors`. Authentication uses 401, authorization uses 403, missing resources use 404, and state conflicts use 409 where appropriate.

## 9. Availability calculation

1. Receive the doctor ID and a date.
2. Determine the weekday of the selected date.
3. Load all active schedule intervals for that doctor and weekday.
4. Start at the beginning of each interval.
5. Add the doctor's consultation duration to create one candidate slot.
6. Check whether the candidate overlaps an active appointment.
7. If the slot is free and in the future, include it in the response.
8. Move forward by the consultation duration and repeat until the interval ends.

Intervals are treated as half-open time ranges: `[start, end)`. A 10:00–10:30 appointment therefore does not conflict with a 10:30–11:00 appointment.

## 10. Cancellation and no-show behavior

- A patient can cancel their own appointment only if at least six hours remain before its start.
- Reception and management can cancel at any time, provided the appointment is not already completed, cancelled, or marked no-show.
- Cancelled appointments are excluded from occupied-time calculations immediately, so their slots become available again.
- Reception or management marks a missed confirmed appointment as `no_show` after its start time.
- The system counts the patient's no-show appointments whose scheduled start is within the previous sixty days. On the second qualifying no-show, the account is restricted until fourteen days after the triggering no-show.
- Reception and management can still book for a restricted patient. The restriction blocks only self-booking.

## 11. Security model

Security is layered:

1. JWT middleware verifies the caller's identity.
2. Spatie permission middleware checks the individual ability required by the endpoint.
3. Policies verify ownership and relationship rules, such as whether the doctor is assigned to the appointment.
4. Queries are scoped to the current user wherever required.
5. API Resources return only the fields appropriate for the caller.
6. The service layer repeats critical business validation. The application does not rely on mobile-app buttons or request payloads for security.

## 12. API response and HTTP status conventions

- `200`: successful read, update, or action.
- `201`: resource created.
- `401`: missing/invalid JWT or invalid login.
- `403`: authenticated user lacks permission or ownership.
- `404`: requested resource does not exist.
- `409`: resource state conflict, such as changing a schedule while future appointments exist.
- `422`: invalid input or business-rule violation.
- `500`: unexpected server error with a generic public message.

Every API response uses `success`, `message`, `data`, and `errors`.

## 13. Questions to confirm with the client and implementation assumptions

| Question to client | Why clarification is needed | Assumption used in this implementation |
|---|---|---|
| Can one doctor have more than one working interval on the same weekday? | A doctor may work morning and evening shifts. | The schedule table supports multiple intervals per weekday. |
| Can a patient have two appointments at different times on the same day? | “Two appointments at the same time” may mean overlap only or one appointment per day. | Only overlapping intervals are blocked. |
| Does the six-hour cancellation limit mean strictly more than six hours or six hours and above? | Boundary behavior matters at exactly six hours. | Exactly six hours is allowed; less than six hours is blocked. |
| Are no-shows counted by appointment date or by the time staff marks the status? | A late status update can change the rolling-window result. | Count appointments whose scheduled start is within the previous sixty days. |
| Can staff create a patient without an app login? | Reception can register a new visitor while booking. | Reception creates a patient user account. The training endpoint generates an initial random password; a real deployment should add a secure invitation or password setup flow. |
| Can a doctor edit a record after completing it? | Medical records may require correction history. | The assigned doctor may update the record; production systems should add immutable audit history. |
| What happens to already booked appointments if a doctor schedule changes? | Existing bookings may fall outside the new schedule. | A schedule change is rejected while future active appointments exist. Staff must reschedule them first. |
| Can a manager read all medical records? | The client says the manager controls everything but explicitly limits reception. | Manager access is allowed in this training model; a real clinic may require a separate clinical-access permission and audit log. |

## 14. Scope limitations and production considerations

- This is a training REST API, not a production-ready medical records platform.
- Add audit logs for every medical-record read/update, role change, schedule change, cancellation, and restriction override before production.
- Add a secure patient invitation/password setup flow before using staff-created accounts outside a local demo.
- Add automated integration tests for concurrent booking, permission boundaries, and exact six-hour cancellation.
- For high concurrency, keep the doctor row lock as the serialization point and retain the overlap check inside the same transaction. A database-specific exclusion constraint can add another protection where supported.
- Store and display dates in a clearly agreed clinic timezone. The current project uses UTC as the application timezone and expects a consistent database/API timezone configuration.
