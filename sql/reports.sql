-- The four required reports as plain SQL (the website runs the same queries).
-- Set the values first, for example:
--   SET @from_date = '2026-11-01', @to_date = '2026-12-31', @day = '2026-12-18', @customer_id = 2;
USE car_rental;

-- Report 1: All reservations within a specified period, with all car and customer information
SELECT r.reservation_id, r.status, r.pickup_date, r.return_date, r.total_amount,
       c.plate_id, c.brand, c.model, c.year, c.color, c.body_type, c.transmission, c.fuel_type, c.seats, c.daily_rate,
       cu.customer_id, CONCAT(cu.first_name, ' ', cu.last_name) AS customer_name, cu.email, cu.phone, cu.country, cu.license_no,
       o.name AS office
FROM Reservation r
JOIN Car c       ON c.plate_id = r.plate_id
JOIN Customer cu ON cu.customer_id = r.customer_id
JOIN Office o    ON o.office_id = r.office_id
WHERE r.pickup_date <= @to_date AND r.return_date >= @from_date
ORDER BY r.pickup_date, r.reservation_id;

-- Report 2: Status of all cars on a specific day
SELECT c.plate_id, c.brand, c.model, c.year,
  CASE
    WHEN EXISTS (SELECT 1 FROM Reservation r WHERE r.plate_id = c.plate_id AND r.status IN ('picked_up', 'returned')
                 AND @day BETWEEN r.actual_pickup AND COALESCE(r.actual_return, r.return_date)) THEN 'rented'
    WHEN EXISTS (SELECT 1 FROM CarStatusHistory h WHERE h.plate_id = c.plate_id AND h.status = 'out_of_service'
                 AND @day >= h.from_date AND (h.to_date IS NULL OR @day <= h.to_date)) THEN 'out_of_service'
    WHEN EXISTS (SELECT 1 FROM Reservation r WHERE r.plate_id = c.plate_id AND r.status = 'reserved'
                 AND @day BETWEEN r.pickup_date AND r.return_date) THEN 'reserved'
    ELSE 'active'
  END AS status_on_day
FROM Car c
ORDER BY c.plate_id;

-- Report 3: All reservations of a specific customer, with customer info, car model and plate id
SELECT cu.customer_id, CONCAT(cu.first_name, ' ', cu.last_name) AS customer_name, cu.email, cu.phone, cu.country, cu.license_no,
       r.reservation_id, c.model, c.plate_id, r.pickup_date, r.return_date, r.status, r.total_amount
FROM Customer cu
JOIN Reservation r ON r.customer_id = cu.customer_id
JOIN Car c         ON c.plate_id = r.plate_id
WHERE cu.customer_id = @customer_id
ORDER BY r.pickup_date;

-- Report 4: Daily payments within a specific period
SELECT payment_date, COUNT(*) AS payments_count, SUM(amount) AS total_paid
FROM Payment
WHERE payment_date BETWEEN @from_date AND @to_date
GROUP BY payment_date
ORDER BY payment_date;
