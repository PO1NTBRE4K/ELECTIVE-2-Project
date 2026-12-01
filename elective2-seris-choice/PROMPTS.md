## Prompt 2
- Date/time: (today's date and time you sent it)
- Who: Partner B
- Tool: Claude (claude.ai)
- Page/file: database.sql
- Prompt:
  > Context: Elective 2 school project. MySQL/MariaDB only.
Create database.sql only. Database name: seris_db.
Tables and columns exactly as in Section 2.2 of the attached plan: employees, users, payroll, sales.
Rules: employee_number VARCHAR(20) primary key; username UNIQUE; money columns DECIMAL(10,2); foreign keys users and payroll to employees.
Include CREATE DATABASE IF NOT EXISTS, USE seris_db, and a seed: one employee and one Admin user with Active status.
Use a bcrypt hash for the seed password (give me the plain password separately).
Add nothing else.
- What it produced: 4 CREATE TABLE statements + seed employee and admin
- What we changed and why: (write any edits, or "none")
- Commit: -