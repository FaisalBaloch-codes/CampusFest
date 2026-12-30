# Database documentation
InnoDB, primary key `id`.
```mermaid
erDiagram
  users ||--o{ audit_logs : user_id
  registrations ||--o{ convocation_applications : registration_id
  users ||--o{ registrations : user_id
  events ||--o{ registrations : event_id
  registrations ||--o{ attendance : registration_id
  dinner_bookings ||--o{ dinner_guests : booking_id
  events ||--o{ seat_allocations : event_id
  registrations ||--o{ seat_allocations : registration_id
  convocation_applications ||--o{ convocation_seats : application_id
  sports ||--o{ teams : sport_id
  registrations ||--o{ teams : registration_id
  teams ||--o{ team_members : team_id
  judges ||--o{ judging_scores : judge_id
  project_submissions ||--o{ judging_scores : project_id
  cultural_performances ||--o{ cultural_participants : performance_id
  tech_competitions ||--o{ project_submissions : competition_id
  users ||--o{ project_submissions : user_id
  registrations ||--o{ project_submissions : registration_id
  registrations ||--o{ cultural_performances : registration_id
  venues ||--o{ schedules : venue_id
  events ||--o{ schedules : event_id
  events ||--o{ funfair_stalls : event_id
  categories ||--o{ events : category_id
  events ||--o{ ticket_types : event_id
  matches ||--o{ match_results : match_id
  cultural_performances ||--o{ performance_slots : performance_id
  convocation_applications ||--o{ convocation_guests : application_id
  judges ||--o{ performance_scores : judge_id
  cultural_performances ||--o{ performance_scores : performance_id
  ticket_types ||--o{ ticket_bookings : ticket_type_id
  users ||--o{ ticket_bookings : user_id
  registrations ||--o{ ticket_bookings : registration_id
  registrations ||--o{ dinner_bookings : registration_id
  users ||--o{ notifications : user_id
  sports ||--o{ matches : sport_id
  teams ||--o{ matches : team_a_id
  teams ||--o{ matches : team_b_id
  funfair_stalls ||--o{ stall_bookings : stall_id
  users ||--o{ stall_bookings : user_id
  convocation_applications ||--o{ certificate_records : application_id
  events ||--o{ announcements : event_id
  events ||--o{ tech_competitions : event_id
  dinner_bookings ||--o{ dinner_seats : booking_id
  events ||--o{ dinner_seats : event_id
```
- **announcements**: id, title, body, published, event_id, created_at
- **attendance**: id, present, registration_id, created_at
- **audit_logs**: id, action, user_id, created_at
- **categories**: id, name, fields
- **certificate_records**: id, collected_on, application_id, created_at
- **convocation_applications**: id, degree, department, graduation_year, document, status, registration_id, created_at
- **convocation_guests**: id, name, application_id, created_at
- **convocation_seats**: id, seat, application_id, created_at
- **cultural_participants**: id, name, performance_id, created_at
- **cultural_performances**: id, title, type, status, registration_id, created_at, image
- **dinner_bookings**: id, meal, registration_id, created_at
- **dinner_guests**: id, name, booking_id, created_at
- **dinner_seats**: id, table_no, seat_no, booking_id, event_id, created_at
- **events**: id, category_id, title, description, venue, event_date, deadline, capacity, poster, start_time, organizer, instructions, status
- **event_gallery**: id, title, image
- **funfair_stalls**: id, name, type, location, event_id, created_at
- **judges**: id, name, email, created_at
- **judging_scores**: id, score, judge_id, project_id, created_at
- **login_attempts**: id, email, ip, at
- **matches**: id, starts_at, sport_id, team_a_id, team_b_id, created_at
- **match_results**: id, score_a, score_b, match_id, created_at
- **notifications**: id, message, is_read, user_id, created_at
- **performance_scores**: id, judge_id, performance_id, score
- **performance_slots**: id, stage, starts_at, performance_id, created_at, duration_minutes
- **project_submissions**: id, title, description, image, status, competition_id, user_id, created_at, registration_id, document, members
- **registrations**: id, user_id, event_id, details, seats, status
- **schedules**: id, title, starts_at, venue_id, event_id, created_at
- **seat_allocations**: id, event_id, seat_no, registration_id
- **sports**: id, name, team_size, created_at
- **stall_bookings**: id, applicant, status, stall_id, created_at, user_id
- **teams**: id, name, sport_id, created_at, registration_id
- **team_members**: id, name, team_id, created_at
- **tech_competitions**: id, title, max_team, event_id, created_at, criteria
- **ticket_bookings**: id, quantity, ticket_type_id, user_id, created_at, registration_id
- **ticket_types**: id, name, price, quantity, event_id, created_at
- **users**: id, name, reg_no, email, phone, department, semester, password, role, photo, active
- **venues**: id, name, capacity, created_at
