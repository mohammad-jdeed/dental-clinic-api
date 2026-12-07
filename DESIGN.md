# Design Notes

## Findings discovered during implementation

1. A medical record should not be embedded in the appointment response by default. It has a stricter access policy and is stored in a separate table with a one-to-one relationship.
2. Appointment availability is an interval-overlap problem, not only an exact start-time comparison. The service therefore checks whether candidate start is before an existing end and candidate end is after an existing start.
3. Locking only the appointment table is not enough when no row exists yet for a free slot. The booking transaction locks the doctor row first, then rechecks conflicts. This serializes booking attempts for the same doctor.
4. The clinic's schedule is recurring weekly data, so each weekday and working interval is represented as a row rather than a hard-coded list in PHP.
5. The task describes both `pending` and `confirmed`, but does not define a confirmation workflow. The implementation creates a successful booking as `confirmed`; `pending` is retained for a future approval flow.
6. The task says a receptionist can create a new patient during booking, but does not define a patient-creation API contract. The current booking endpoint uses an existing patient ID for staff booking. A separate staff patient-creation endpoint should be added after the client confirms required identity fields.

## Design decisions

### Decision 1: Keep MedicalRecord separate from Appointment

Medical notes, prescriptions, and procedures are more sensitive than appointment time and status. A separate model and table make the ownership policy clearer and reduce the chance of accidentally exposing clinical data in appointment listings.

### Decision 2: Use permission middleware and Policies together

Permissions answer: "May this kind of user call this operation?" Policies answer: "May this user access this particular appointment?" For example, `medical-records.manage` allows the doctor operation in general, while `AppointmentPolicy` ensures that the doctor is assigned to this appointment.

## Where booking and availability rules live

- Request classes validate request shape and basic formats.
- `AppointmentService` calculates available slots and enforces schedule, restriction, overlap, and future-date rules.
- The controller handles HTTP input/output and authorization entry points.
- The database transaction locks the doctor row and rechecks overlaps before inserting the appointment.

This keeps controllers readable and ensures the same rules are applied even if another endpoint later reuses the service.

## Known implementation decisions to revisit

- Extend schedules to multiple intervals on the same weekday if the clinic confirms split shifts.
- Add a staff-only patient registration endpoint.
- Add a manager endpoint to release restrictions.
- Add an audit log for medical-record access and administrative changes.
- Review JWT guard compatibility after installing the exact package versions supported by the selected Laravel release.
