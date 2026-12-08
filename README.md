# Dinklage: Pickleball Court Monitoring & Reservation System
**IT311: Information Assurance and Security (Performance Innovative Task)**  
**Team:** AmaSing Software Developer Group

## Current Status (Week 2 Progress)
We built the security foundation first using a pure **PHP + MySQL (Laragon)** stack before integrating the full court booking UI:
- [x] **Feature 1 - Secure Login:** Salted password hashing using `password_hash(..., PASSWORD_DEFAULT)` (`bcrypt`) and `password_verify()`.
- [x] **Feature 2 - Password Rules & Lockout:** Enforces 12+ characters, uppercase, lowercase, number, and symbol rules; locks accounts for 15 minutes after 3 failed login attempts.
- [x] **Feature 3 - Role-Based Access Control (RBAC):** Separates `Admin`, `Staff`, and `Player` access levels via PHP sessions (`$_SESSION['role']`).
- [x] **Feature 4 - Audit Log:** Logs all logins, registrations, lockouts, and actions with timestamps and `SUCCESS`/`FAILED` badges (Admin-only view).
- [x] **Court Reservation Module:** Has a functioning reservation and monitoring system. 

---

##  How to Set Up Locally (Laragon)
1. Clone or extract this repository into `C:\laragon\www\dinklage`.
2. Open **Laragon** and click **Start All** (Apache & MySQL).
3. Open **HeidiSQL** (click **Database** in Laragon), open the Tables.sql, and run the query inside:


## Current Database ERD (12/5/2026)
![Project Screenshot](images/database.png)

## Current Web UI (12/5/2026)
![Project Screenshot](images/index.jpeg)
![Project Screenshot](images/login.jpeg)
![Project Screenshot](images/register.jpeg)
![Project Screenshot](images/audit.jpeg)
