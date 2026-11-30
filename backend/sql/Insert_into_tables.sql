-- NEMT Auto

INSERT INTO ORDERS
    (TrackingID, Status, TotalPrice, TotalWeight, Name, CCNumber, City, Street, Contact, OrderDate)
VALUES
    (0001,'Shipped',1,12,'John Smith','0000000000000000','Normalville','Average St.','test1.user@example.com','2026-11-29'),
    (5872,'Processed',749.99,120,'Jon Lehuta','0123456789012345','Grayslake','Microsoft Blvd.','test2.user@example.com','2026-11-23'),
    (9999,'Processed',201749.99,1200,'Jean Smiths','9999999999999999','Richston','Money Rd.','test3.user@example.com','2026-10-29');

INSERT INTO EMPLOYEE
    (EmpID, IsAdmin, FirstName, LastName, Username, Password, Email)
VALUES
    (1,FALSE,'Nico','Flowers','Prospill','$2y$12$7kT/HMIpDrIBfVAl0F9uaewcYRd0nhfodwpnKAWcq2p0mMijiUPBG','unomail@gmail.com'),
    (2,TRUE,'Timmy','Batson','Admin','$2y$12$f8tnPXPTK4vsF7XC8KmkYub.IBEeJmE1X8kLivb55QepfNaQyBMd.','dosmail@gmail.com'), 
    (3,FALSE,'Mewgumi','Gohome','Gamerapple','$2y$12$e0g4M7zeiqOjd3/v1kb6xu01bOy2gu8KYMvi8Xt1VcSiMgs/pw/G6','tresmail@gmail.com'),
    (4,FALSE,'Ewin','Richstrom','Hammersometimes','$2y$12$HW1o0Jerq.H6syjM1FLnxeCL70XEYeVLvuRE96i/USznEB865Qbay','fourmail@gmail.com');

INSERT INTO INVENTORY
    (Num, InvQty)
VALUES
    (1,16),
    (2,4),
    (3,8),
    (4,100),
    (5,35),
    (6,12),
    (7,6),
    (8,3),
    (9,10),
    (10,25),

INSERT INTO INVENTORY (Num, InvQty)
SELECT parts.number, 10
FROM parts
WHERE NOT EXISTS (SELECT 1 FROM INVENTORY WHERE INVENTORY.Num = parts.number);

INSERT INTO REQUESTS
    (TrackingID, Num, OrderQty)
VALUES
    (0001,1,1),
    (5872,2,1),
    (9999,3,2),
    (9999,4,1),
    (9999,5,1);

INSERT INTO BRACKETS
    (MinWeight, MaxWeight, Charge)
VALUES
    (0,4.99,1.00),
    (5,9.99,5.00),
    (10,49.99,30.00),
    (50,100.00,500.00);
   
    
