-- =====================================================
-- Car Rental System - DDL (MySQL / MariaDB, XAMPP)
-- phpMyAdmin: Import tab -> ddl.sql, then dml.sql
-- =====================================================
DROP DATABASE IF EXISTS car_rental;
CREATE DATABASE car_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE car_rental;

-- Rental branches (customers can reserve from any office)
CREATE TABLE Office (
    office_id  INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    city       VARCHAR(60)  NOT NULL,
    country    VARCHAR(60)  NOT NULL,
    address    VARCHAR(150) NOT NULL,
    phone      VARCHAR(30)  NOT NULL
) ENGINE=InnoDB;

-- Customers and staff share this table; "role" tells them apart
CREATE TABLE Customer (
    customer_id    INT AUTO_INCREMENT PRIMARY KEY,
    first_name     VARCHAR(50)  NOT NULL,
    last_name      VARCHAR(50)  NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    phone          VARCHAR(30)  NOT NULL,
    country        VARCHAR(60)  NOT NULL,
    address        VARCHAR(150),
    license_no     VARCHAR(40)  NOT NULL UNIQUE,
    role           ENUM('customer','staff') NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB;

CREATE TABLE Car (
    plate_id      VARCHAR(20) PRIMARY KEY,
    brand         VARCHAR(40) NOT NULL,
    model         VARCHAR(40) NOT NULL,
    year          SMALLINT    NOT NULL,
    color         VARCHAR(30) NOT NULL,
    body_type     VARCHAR(30) NOT NULL,                      -- Sedan, SUV, Hatchback, Van, Coupe
    transmission  ENUM('Automatic','Manual') NOT NULL,
    fuel_type     ENUM('Petrol','Diesel','Hybrid','Electric') NOT NULL,
    seats         TINYINT     NOT NULL,
    daily_rate    DECIMAL(8,2) NOT NULL,
    status        ENUM('active','out_of_service','rented') NOT NULL DEFAULT 'active',
    office_id     INT NOT NULL,                              -- office where the car is kept
    FOREIGN KEY (office_id) REFERENCES Office(office_id)
) ENGINE=InnoDB;

-- Periods when a car was out of service (needed for the "car status on a day" report)
CREATE TABLE CarStatusHistory (
    history_id  INT AUTO_INCREMENT PRIMARY KEY,
    plate_id    VARCHAR(20) NOT NULL,
    status      ENUM('active','out_of_service','rented') NOT NULL,
    from_date   DATE NOT NULL,
    to_date     DATE NULL,                                   -- NULL = still in this status
    FOREIGN KEY (plate_id) REFERENCES Car(plate_id)
) ENGINE=InnoDB;

CREATE TABLE Reservation (
    reservation_id  INT AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT NOT NULL,
    plate_id        VARCHAR(20) NOT NULL,
    office_id       INT NOT NULL,                            -- office where the car is picked up and returned
    reserved_on     DATE NOT NULL,
    pickup_date     DATE NOT NULL,                           -- planned
    return_date     DATE NOT NULL,                           -- planned
    actual_pickup   DATE NULL,                               -- filled when the car is picked up
    actual_return   DATE NULL,                               -- filled when the car is returned
    status          ENUM('reserved','picked_up','returned') NOT NULL DEFAULT 'reserved',
    total_amount    DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (customer_id) REFERENCES Customer(customer_id),
    FOREIGN KEY (plate_id)    REFERENCES Car(plate_id),
    FOREIGN KEY (office_id)   REFERENCES Office(office_id),
    CHECK (return_date >= pickup_date)
) ENGINE=InnoDB;

CREATE TABLE Payment (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id  INT NOT NULL,
    payment_date    DATE NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    method          ENUM('Cash','Credit Card','Debit Card','Online') NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES Reservation(reservation_id)
) ENGINE=InnoDB;
