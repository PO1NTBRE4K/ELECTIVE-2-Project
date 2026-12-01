CREATE DATABASE IF NOT EXISTS seris_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE seris_db;

CREATE TABLE IF NOT EXISTS employees (
    employee_number      VARCHAR(20)  NOT NULL,
    first_name           VARCHAR(50)  NOT NULL,
    middle_name          VARCHAR(50)  NULL,
    last_name            VARCHAR(50)  NOT NULL,
    suffix               VARCHAR(10)  NULL,
    birth_date           DATE         NULL,
    gender               VARCHAR(20)  NULL,
    nationality          VARCHAR(50)  NULL,
    civil_status         VARCHAR(20)  NULL,
    department           VARCHAR(100) NULL,
    designation          VARCHAR(100) NULL,
    qualified_dependents VARCHAR(20)  NULL,
    employee_status      VARCHAR(30)  NULL,
    paydate              DATE         NULL,
    contact_no           VARCHAR(30)  NULL,
    email                VARCHAR(100) NULL,
    social_media_type    VARCHAR(50)  NULL,
    social_media_account VARCHAR(100) NULL,
    address_line1        VARCHAR(150) NULL,
    address_line2        VARCHAR(150) NULL,
    city                 VARCHAR(100) NULL,
    province             VARCHAR(100) NULL,
    country              VARCHAR(100) NULL,
    zip_code             VARCHAR(20)  NULL,
    picture_path         VARCHAR(255) NULL,
    PRIMARY KEY (employee_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id              INT          NOT NULL AUTO_INCREMENT,
    employee_number VARCHAR(20)  NOT NULL,
    username        VARCHAR(50)  NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    user_type       ENUM('Admin','User')       NOT NULL DEFAULT 'User',
    user_status     ENUM('Active','Inactive')  NOT NULL DEFAULT 'Active',
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    CONSTRAINT fk_users_employee FOREIGN KEY (employee_number)
        REFERENCES employees (employee_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll (
    id                INT           NOT NULL AUTO_INCREMENT,
    employee_number   VARCHAR(20)   NOT NULL,
    paydate           DATE          NULL,
    basic_rate        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    basic_hours       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    basic_income      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    hon_rate          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    hon_hours         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    hon_income        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    other_rate        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    other_hours       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    other_income      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    gross_income      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    sss               DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    philhealth        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    pagibig           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    income_tax        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    sss_loan          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    pagibig_loan      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    savings_deposit   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    savings_loan      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    salary_loan       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    other_loans       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_deductions  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    net_income        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    CONSTRAINT fk_payroll_employee FOREIGN KEY (employee_number)
        REFERENCES employees (employee_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
    sale_id           INT           NOT NULL AUTO_INCREMENT,
    product_name      VARCHAR(150)  NOT NULL,
    quantity          INT           NOT NULL,
    product_price     DECIMAL(10,2) NOT NULL,
    discount_amount   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discounted_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_option   VARCHAR(30)   NOT NULL,
    cash_given        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    change_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    sale_date         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (sale_id)
) ENGINE=InnoDB;

-- Seed: one employee and one Admin user (Active)
INSERT INTO employees
    (employee_number, first_name, middle_name, last_name, civil_status,
     department, designation, qualified_dependents, employee_status, paydate)
VALUES
    ('EMP-0001', 'System', 'A', 'Administrator', 'Single',
     'Administration', 'System Administrator', 'Z', 'Regular', '2026-12-15');

INSERT INTO users
    (employee_number, username, password_hash, user_type, user_status)
VALUES
    ('EMP-0001', 'admin',
     '$2y$10$KS2UN.mmKrj2t7I39.A5W.hAKim9Bs0xJ2QpZBWBbelGALfHI8eDC',
     'Admin', 'Active');
