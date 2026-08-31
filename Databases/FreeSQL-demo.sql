/* ============================================================
   AGRI SCOUT - FARM MANAGEMENT SYSTEM
   Oracle Database Schema + PL/SQL Script
   Tables: Farmers, Farms, Field_Officers, Field_Officer_Visits,
           Customers, Customer_Orders
   ============================================================ */

/* ============================================================
   1. DROP EXISTING OBJECTS (safe re-run, ignore errors first time)
   ============================================================ */
-- Uncomment below if re-running the script
-- DROP TABLE Customer_Orders CASCADE CONSTRAINTS;
-- DROP TABLE Field_Officer_Visits CASCADE CONSTRAINTS;
-- DROP TABLE Farms CASCADE CONSTRAINTS;
-- DROP TABLE Farmers CASCADE CONSTRAINTS;
-- DROP TABLE Field_Officers CASCADE CONSTRAINTS;
-- DROP TABLE Customers CASCADE CONSTRAINTS;

/* ============================================================
   2. SEQUENCES (for auto-generating primary keys)
   ============================================================ */
CREATE SEQUENCE farmer_seq   START WITH 1 INCREMENT BY 1;
CREATE SEQUENCE farm_seq     START WITH 1 INCREMENT BY 1;
CREATE SEQUENCE officer_seq  START WITH 1 INCREMENT BY 1;
CREATE SEQUENCE visit_seq    START WITH 1 INCREMENT BY 1;
CREATE SEQUENCE customer_seq START WITH 1 INCREMENT BY 1;
CREATE SEQUENCE order_seq    START WITH 1 INCREMENT BY 1;

/* ============================================================
   3. TABLES
   ============================================================ */

-- FARMERS
CREATE TABLE Farmers (
    farmer_id   NUMBER PRIMARY KEY,
    name        VARCHAR2(100) NOT NULL,
    nic         VARCHAR2(20)  NOT NULL UNIQUE,
    phone       VARCHAR2(15)  NOT NULL,
    address     VARCHAR2(200),
    created_at  DATE DEFAULT SYSDATE
);

-- FIELD OFFICERS
CREATE TABLE Field_Officers (
    officer_id  NUMBER PRIMARY KEY,
    name        VARCHAR2(100) NOT NULL,
    region      VARCHAR2(100) NOT NULL,
    phone       VARCHAR2(15)  NOT NULL,
    created_at  DATE DEFAULT SYSDATE
);

-- FARMS
CREATE TABLE Farms (
    farm_id     NUMBER PRIMARY KEY,
    farmer_id   NUMBER NOT NULL,
    location    VARCHAR2(150) NOT NULL,
    farm_size   NUMBER(8,2) CHECK (farm_size > 0),   -- size in acres
    created_at  DATE DEFAULT SYSDATE,
    CONSTRAINT fk_farm_farmer FOREIGN KEY (farmer_id)
        REFERENCES Farmers(farmer_id) ON DELETE CASCADE
);

-- FIELD OFFICER VISITS
CREATE TABLE Field_Officer_Visits (
    visit_id    NUMBER PRIMARY KEY,
    officer_id  NUMBER NOT NULL,
    farm_id     NUMBER NOT NULL,
    visit_date  DATE DEFAULT SYSDATE,
    CONSTRAINT fk_visit_officer FOREIGN KEY (officer_id)
        REFERENCES Field_Officers(officer_id) ON DELETE CASCADE,
    CONSTRAINT fk_visit_farm FOREIGN KEY (farm_id)
        REFERENCES Farms(farm_id) ON DELETE CASCADE
);

-- CUSTOMERS
CREATE TABLE Customers (
    customer_id NUMBER PRIMARY KEY,
    name        VARCHAR2(100) NOT NULL,
    contact     VARCHAR2(15)  NOT NULL,
    address     VARCHAR2(200),
    created_at  DATE DEFAULT SYSDATE
);

-- CUSTOMER ORDERS
CREATE TABLE Customer_Orders (
    order_id    NUMBER PRIMARY KEY,
    customer_id NUMBER NOT NULL,
    farm_id     NUMBER NOT NULL,
    crop_name   VARCHAR2(100) NOT NULL,
    quantity    NUMBER(10,2) CHECK (quantity > 0),
    order_date  DATE DEFAULT SYSDATE,
    status      VARCHAR2(20) DEFAULT 'PENDING'
        CHECK (status IN ('PENDING','CONFIRMED','DELIVERED','CANCELLED')),
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id)
        REFERENCES Customers(customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_order_farm FOREIGN KEY (farm_id)
        REFERENCES Farms(farm_id) ON DELETE CASCADE
);

/* ============================================================
   4. INDEXES (on FK columns and frequently searched fields)
   ============================================================ */
CREATE INDEX idx_farm_farmer      ON Farms(farmer_id);
CREATE INDEX idx_visit_officer    ON Field_Officer_Visits(officer_id);
CREATE INDEX idx_visit_farm       ON Field_Officer_Visits(farm_id);
CREATE INDEX idx_order_customer   ON Customer_Orders(customer_id);
CREATE INDEX idx_order_farm       ON Customer_Orders(farm_id);
CREATE INDEX idx_farmer_name      ON Farmers(name);
CREATE INDEX idx_farm_location    ON Farms(location);

/* ============================================================
   5. TRIGGERS
   ============================================================ */

-- 5.1 Auto-generate PK using sequence before insert (Farmers)
CREATE OR REPLACE TRIGGER trg_farmer_pk
BEFORE INSERT ON Farmers
FOR EACH ROW
WHEN (NEW.farmer_id IS NULL)
BEGIN
    :NEW.farmer_id := farmer_seq.NEXTVAL;
END;
/

CREATE OR REPLACE TRIGGER trg_farm_pk
BEFORE INSERT ON Farms
FOR EACH ROW
WHEN (NEW.farm_id IS NULL)
BEGIN
    :NEW.farm_id := farm_seq.NEXTVAL;
END;
/

CREATE OR REPLACE TRIGGER trg_officer_pk
BEFORE INSERT ON Field_Officers
FOR EACH ROW
WHEN (NEW.officer_id IS NULL)
BEGIN
    :NEW.officer_id := officer_seq.NEXTVAL;
END;
/

CREATE OR REPLACE TRIGGER trg_visit_pk
BEFORE INSERT ON Field_Officer_Visits
FOR EACH ROW
WHEN (NEW.visit_id IS NULL)
BEGIN
    :NEW.visit_id := visit_seq.NEXTVAL;
END;
/

CREATE OR REPLACE TRIGGER trg_customer_pk
BEFORE INSERT ON Customers
FOR EACH ROW
WHEN (NEW.customer_id IS NULL)
BEGIN
    :NEW.customer_id := customer_seq.NEXTVAL;
END;
/

CREATE OR REPLACE TRIGGER trg_order_pk
BEFORE INSERT ON Customer_Orders
FOR EACH ROW
WHEN (NEW.order_id IS NULL)
BEGIN
    :NEW.order_id := order_seq.NEXTVAL;
END;
/

-- 5.2 Business rule trigger: prevent order quantity going negative on update
CREATE OR REPLACE TRIGGER trg_order_qty_check
BEFORE UPDATE ON Customer_Orders
FOR EACH ROW
BEGIN
    IF :NEW.quantity <= 0 THEN
        RAISE_APPLICATION_ERROR(-20001, 'Order quantity must be greater than zero');
    END IF;
END;
/

/* ============================================================
   6. PACKAGE: FARMER MANAGEMENT (CRUD)
   ============================================================ */
CREATE OR REPLACE PACKAGE farmer_pkg AS
    PROCEDURE add_farmer(
        p_name IN Farmers.name%TYPE,
        p_nic  IN Farmers.nic%TYPE,
        p_phone IN Farmers.phone%TYPE,
        p_address IN Farmers.address%TYPE,
        p_farmer_id OUT NUMBER
    );

    PROCEDURE update_farmer(
        p_farmer_id IN Farmers.farmer_id%TYPE,
        p_name IN Farmers.name%TYPE,
        p_phone IN Farmers.phone%TYPE,
        p_address IN Farmers.address%TYPE
    );

    PROCEDURE delete_farmer(p_farmer_id IN Farmers.farmer_id%TYPE);

    FUNCTION get_farmer_count RETURN NUMBER;

    PROCEDURE list_farmers(p_cursor OUT SYS_REFCURSOR);
END farmer_pkg;
/

CREATE OR REPLACE PACKAGE BODY farmer_pkg AS

    PROCEDURE add_farmer(
        p_name IN Farmers.name%TYPE,
        p_nic  IN Farmers.nic%TYPE,
        p_phone IN Farmers.phone%TYPE,
        p_address IN Farmers.address%TYPE,
        p_farmer_id OUT NUMBER
    ) IS
    BEGIN
        INSERT INTO Farmers(name, nic, phone, address)
        VALUES (p_name, p_nic, p_phone, p_address)
        RETURNING farmer_id INTO p_farmer_id;
        COMMIT;
    EXCEPTION
        WHEN DUP_VAL_ON_INDEX THEN
            RAISE_APPLICATION_ERROR(-20002, 'A farmer with this NIC already exists');
    END add_farmer;

    PROCEDURE update_farmer(
        p_farmer_id IN Farmers.farmer_id%TYPE,
        p_name IN Farmers.name%TYPE,
        p_phone IN Farmers.phone%TYPE,
        p_address IN Farmers.address%TYPE
    ) IS
    BEGIN
        UPDATE Farmers
        SET name = p_name, phone = p_phone, address = p_address
        WHERE farmer_id = p_farmer_id;

        IF SQL%ROWCOUNT = 0 THEN
            RAISE_APPLICATION_ERROR(-20003, 'Farmer not found');
        END IF;
        COMMIT;
    END update_farmer;

    PROCEDURE delete_farmer(p_farmer_id IN Farmers.farmer_id%TYPE) IS
    BEGIN
        DELETE FROM Farmers WHERE farmer_id = p_farmer_id;
        IF SQL%ROWCOUNT = 0 THEN
            RAISE_APPLICATION_ERROR(-20004, 'Farmer not found');
        END IF;
        COMMIT;
    END delete_farmer;

    FUNCTION get_farmer_count RETURN NUMBER IS
        v_count NUMBER;
    BEGIN
        SELECT COUNT(*) INTO v_count FROM Farmers;
        RETURN v_count;
    END get_farmer_count;

    PROCEDURE list_farmers(p_cursor OUT SYS_REFCURSOR) IS
    BEGIN
        OPEN p_cursor FOR
            SELECT farmer_id, name, nic, phone, address, created_at
            FROM Farmers
            ORDER BY farmer_id;
    END list_farmers;

END farmer_pkg;
/

/* ============================================================
   7. PACKAGE: FARM MANAGEMENT (CRUD)
   ============================================================ */
CREATE OR REPLACE PACKAGE farm_pkg AS
    PROCEDURE add_farm(
        p_farmer_id IN Farms.farmer_id%TYPE,
        p_location IN Farms.location%TYPE,
        p_size IN Farms.farm_size%TYPE,
        p_farm_id OUT NUMBER
    );

    PROCEDURE update_farm(
        p_farm_id IN Farms.farm_id%TYPE,
        p_location IN Farms.location%TYPE,
        p_size IN Farms.farm_size%TYPE
    );

    PROCEDURE delete_farm(p_farm_id IN Farms.farm_id%TYPE);

    PROCEDURE get_farms_by_farmer(
        p_farmer_id IN Farms.farmer_id%TYPE,
        p_cursor OUT SYS_REFCURSOR
    );
END farm_pkg;
/

CREATE OR REPLACE PACKAGE BODY farm_pkg AS

    PROCEDURE add_farm(
        p_farmer_id IN Farms.farmer_id%TYPE,
        p_location IN Farms.location%TYPE,
        p_size IN Farms.farm_size%TYPE,
        p_farm_id OUT NUMBER
    ) IS
        v_exists NUMBER;
    BEGIN
        SELECT COUNT(*) INTO v_exists FROM Farmers WHERE farmer_id = p_farmer_id;
        IF v_exists = 0 THEN
            RAISE_APPLICATION_ERROR(-20005, 'Farmer does not exist');
        END IF;

        INSERT INTO Farms(farmer_id, location, farm_size)
        VALUES (p_farmer_id, p_location, p_size)
        RETURNING farm_id INTO p_farm_id;
        COMMIT;
    END add_farm;

    PROCEDURE update_farm(
        p_farm_id IN Farms.farm_id%TYPE,
        p_location IN Farms.location%TYPE,
        p_size IN Farms.farm_size%TYPE
    ) IS
    BEGIN
        UPDATE Farms
        SET location = p_location, farm_size = p_size
        WHERE farm_id = p_farm_id;

        IF SQL%ROWCOUNT = 0 THEN
            RAISE_APPLICATION_ERROR(-20006, 'Farm not found');
        END IF;
        COMMIT;
    END update_farm;

    PROCEDURE delete_farm(p_farm_id IN Farms.farm_id%TYPE) IS
    BEGIN
        DELETE FROM Farms WHERE farm_id = p_farm_id;
        IF SQL%ROWCOUNT = 0 THEN
            RAISE_APPLICATION_ERROR(-20007, 'Farm not found');
        END IF;
        COMMIT;
    END delete_farm;

    PROCEDURE get_farms_by_farmer(
        p_farmer_id IN Farms.farmer_id%TYPE,
        p_cursor OUT SYS_REFCURSOR
    ) IS
    BEGIN
        OPEN p_cursor FOR
            SELECT farm_id, farmer_id, location, farm_size, created_at
            FROM Farms
            WHERE farmer_id = p_farmer_id
            ORDER BY farm_id;
    END get_farms_by_farmer;

END farm_pkg;
/
/* ============================================================
   8. PACKAGE: FIELD OFFICER & VISITS MANAGEMENT
   ============================================================ */
CREATE OR REPLACE PACKAGE officer_pkg AS
    PROCEDURE add_officer(
        p_name IN Field_Officers.name%TYPE,
        p_region IN Field_Officers.region%TYPE,
        p_phone IN Field_Officers.phone%TYPE,
        p_officer_id OUT NUMBER
    );

    PROCEDURE add_visit(
        p_officer_id IN Field_Officer_Visits.officer_id%TYPE,
        p_farm_id IN Field_Officer_Visits.farm_id%TYPE,
        p_visit_date IN Field_Officer_Visits.visit_date%TYPE,
        p_visit_id OUT NUMBER
    );

    -- Cursor-based procedure: list all visits for an officer within a date range
    PROCEDURE get_visits_by_officer(
        p_officer_id IN Field_Officer_Visits.officer_id%TYPE,
        p_from_date IN DATE,
        p_to_date IN DATE
    );
END officer_pkg;
/

CREATE OR REPLACE PACKAGE BODY officer_pkg AS

    PROCEDURE add_officer(
        p_name IN Field_Officers.name%TYPE,
        p_region IN Field_Officers.region%TYPE,
        p_phone IN Field_Officers.phone%TYPE,
        p_officer_id OUT NUMBER
    ) IS
    BEGIN
        INSERT INTO Field_Officers(name, region, phone)
        VALUES (p_name, p_region, p_phone)
        RETURNING officer_id INTO p_officer_id;
        COMMIT;
    END add_officer;

    PROCEDURE add_visit(
        p_officer_id IN Field_Officer_Visits.officer_id%TYPE,
        p_farm_id IN Field_Officer_Visits.farm_id%TYPE,
        p_visit_date IN Field_Officer_Visits.visit_date%TYPE,
        p_visit_id OUT NUMBER
    ) IS
    BEGIN
        INSERT INTO Field_Officer_Visits(officer_id, farm_id, visit_date)
        VALUES (p_officer_id, p_farm_id, NVL(p_visit_date, SYSDATE))
        RETURNING visit_id INTO p_visit_id;
        COMMIT;
    END add_visit;

    -- Example use of an explicit CURSOR (rather than SYS_REFCURSOR)
    PROCEDURE get_visits_by_officer(
        p_officer_id IN Field_Officer_Visits.officer_id%TYPE,
        p_from_date IN DATE,
        p_to_date IN DATE
    ) IS
        CURSOR visit_cur IS
            SELECT v.visit_id, v.visit_date, f.location, fr.name AS farmer_name
            FROM Field_Officer_Visits v
            JOIN Farms f ON v.farm_id = f.farm_id
            JOIN Farmers fr ON f.farmer_id = fr.farmer_id
            WHERE v.officer_id = p_officer_id
              AND v.visit_date BETWEEN p_from_date AND p_to_date
            ORDER BY v.visit_date;

        v_visit_id     Field_Officer_Visits.visit_id%TYPE;
        v_visit_date   Field_Officer_Visits.visit_date%TYPE;
        v_location     Farms.location%TYPE;
        v_farmer_name  Farmers.name%TYPE;
    BEGIN
        OPEN visit_cur;
        LOOP
            FETCH visit_cur INTO v_visit_id, v_visit_date, v_location, v_farmer_name;
            EXIT WHEN visit_cur%NOTFOUND;
            DBMS_OUTPUT.PUT_LINE('Visit #' || v_visit_id ||
                                  ' | Date: ' || TO_CHAR(v_visit_date, 'YYYY-MM-DD') ||
                                  ' | Farm: ' || v_location ||
                                  ' | Farmer: ' || v_farmer_name);
        END LOOP;
        CLOSE visit_cur;
    END get_visits_by_officer;

END officer_pkg;
/

/* ============================================================
   9. PACKAGE: CUSTOMER & ORDER MANAGEMENT
   ============================================================ */
CREATE OR REPLACE PACKAGE order_pkg AS
    PROCEDURE add_customer(
        p_name IN Customers.name%TYPE,
        p_contact IN Customers.contact%TYPE,
        p_address IN Customers.address%TYPE,
        p_customer_id OUT NUMBER
    );

    PROCEDURE place_order(
        p_customer_id IN Customer_Orders.customer_id%TYPE,
        p_farm_id IN Customer_Orders.farm_id%TYPE,
        p_crop_name IN Customer_Orders.crop_name%TYPE,
        p_quantity IN Customer_Orders.quantity%TYPE,
        p_order_id OUT NUMBER
    );

    PROCEDURE update_order_status(
        p_order_id IN Customer_Orders.order_id%TYPE,
        p_status IN Customer_Orders.status%TYPE
    );

    FUNCTION get_total_orders_for_farmer(
        p_farmer_id IN Farmers.farmer_id%TYPE
    ) RETURN NUMBER;

    PROCEDURE list_orders_by_status(
        p_status IN Customer_Orders.status%TYPE,
        p_cursor OUT SYS_REFCURSOR
    );
END order_pkg;
/

CREATE OR REPLACE PACKAGE BODY order_pkg AS

    PROCEDURE add_customer(
        p_name IN Customers.name%TYPE,
        p_contact IN Customers.contact%TYPE,
        p_address IN Customers.address%TYPE,
        p_customer_id OUT NUMBER
    ) IS
    BEGIN
        INSERT INTO Customers(name, contact, address)
        VALUES (p_name, p_contact, p_address)
        RETURNING customer_id INTO p_customer_id;
        COMMIT;
    END add_customer;

    PROCEDURE place_order(
        p_customer_id IN Customer_Orders.customer_id%TYPE,
        p_farm_id IN Customer_Orders.farm_id%TYPE,
        p_crop_name IN Customer_Orders.crop_name%TYPE,
        p_quantity IN Customer_Orders.quantity%TYPE,
        p_order_id OUT NUMBER
    ) IS
    BEGIN
        INSERT INTO Customer_Orders(customer_id, farm_id, crop_name, quantity, status)
        VALUES (p_customer_id, p_farm_id, p_crop_name, p_quantity, 'PENDING')
        RETURNING order_id INTO p_order_id;
        COMMIT;
    END place_order;

    PROCEDURE update_order_status(
        p_order_id IN Customer_Orders.order_id%TYPE,
        p_status IN Customer_Orders.status%TYPE
    ) IS
    BEGIN
        UPDATE Customer_Orders
        SET status = p_status
        WHERE order_id = p_order_id;

        IF SQL%ROWCOUNT = 0 THEN
            RAISE_APPLICATION_ERROR(-20008, 'Order not found');
        END IF;
        COMMIT;
    END update_order_status;

    -- Function: total quantity ordered across all of a farmer's farms
    FUNCTION get_total_orders_for_farmer(
        p_farmer_id IN Farmers.farmer_id%TYPE
    ) RETURN NUMBER IS
        v_total NUMBER;
    BEGIN
        SELECT NVL(SUM(o.quantity), 0) INTO v_total
        FROM Customer_Orders o
        JOIN Farms f ON o.farm_id = f.farm_id
        WHERE f.farmer_id = p_farmer_id;

        RETURN v_total;
    END get_total_orders_for_farmer;

    PROCEDURE list_orders_by_status(
        p_status IN Customer_Orders.status%TYPE,
        p_cursor OUT SYS_REFCURSOR
    ) IS
    BEGIN
        OPEN p_cursor FOR
            SELECT o.order_id, c.name AS customer_name, f.location,
                   o.crop_name, o.quantity, o.order_date, o.status
            FROM Customer_Orders o
            JOIN Customers c ON o.customer_id = c.customer_id
            JOIN Farms f ON o.farm_id = f.farm_id
            WHERE o.status = p_status
            ORDER BY o.order_date DESC;
    END list_orders_by_status;

END order_pkg;
/

/* ============================================================
   10. SAMPLE / TEST DATA
   ============================================================ */
DECLARE
    v_farmer_id  NUMBER;
    v_farm_id    NUMBER;
    v_officer_id NUMBER;
    v_visit_id   NUMBER;
    v_customer_id NUMBER;
    v_order_id   NUMBER;
BEGIN
    -- Farmers
    farmer_pkg.add_farmer('Sunil Perera', '199012345V', '0771234567', 'Kandy', v_farmer_id);
    farmer_pkg.add_farmer('Kamala Silva', '198523456V', '0777654321', 'Matale', v_farmer_id);

    -- Field Officers
    officer_pkg.add_officer('Nimal Fernando', 'Central Province', '0712345678', v_officer_id);

    -- Farms (link to first farmer)
    farm_pkg.add_farm(1, 'Peradeniya, Kandy', 2.5, v_farm_id);
    farm_pkg.add_farm(2, 'Matale Town', 4.0, v_farm_id);

    -- Visits
    officer_pkg.add_visit(1, 1, SYSDATE - 5, v_visit_id);
    officer_pkg.add_visit(1, 2, SYSDATE - 2, v_visit_id);

    -- Customers
    order_pkg.add_customer('Green Grocers Ltd', '0112345678', 'Colombo', v_customer_id);

    -- Orders
    order_pkg.place_order(1, 1, 'Tomato', 150, v_order_id);
    order_pkg.place_order(1, 2, 'Carrot', 80, v_order_id);

    COMMIT;
END;
/

/* ============================================================
   11. QUICK TEST QUERIES (run individually to verify)
   ============================================================ */



-- Test function
-- SELECT order_pkg.get_total_orders_for_farmer(1) FROM dual;

-- Test cursor procedure (enable DBMS_OUTPUT first: SET SERVEROUTPUT ON)
-- EXEC officer_pkg.get_visits_by_officer(1, SYSDATE-30, SYSDATE);

SELECT object_name, status
FROM user_objects
WHERE object_name = 'FARM_PKG';