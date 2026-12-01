-- NEMT Auto

INSERT INTO ORDERS
    (TrackingID, Status, TotalPrice, TotalWeight, Name, CCNumber, City, Street, Contact, OrderDate)
VALUES
    (0001,'Shipped',179.76,0.55,'John Smith','0000','Normalville','Average St.','test1.user@example.com','2026-11-29'),
    (5872,'Processed',24.37,2.50,'Jon Lehuta','2345','Grayslake','Microsoft Blvd.','test2.user@example.com','2026-11-23'),
    (9999,'Processed',546.56,9.50,'Jean Smiths','9999','Richston','Money Rd.','test3.user@example.com','2026-10-29');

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
    (11,10), (12,10), (13,10), (14,10), (15,10), (16,10), (17,10), (18,10),
    (19,10), (20,10), (21,10), (22,10), (23,10), (24,10), (25,10), (26,10),
    (27,10), (28,10), (30,10), (31,10), (33,10), (40,10), (41,10), (42,10),
    (43,10), (44,10), (45,10), (46,10), (47,10), (48,10), (49,10), (50,10),
    (51,10), (52,10), (53,10), (54,10), (55,10), (56,10), (57,10), (58,10),
    (59,10), (60,10), (61,10), (62,10), (63,10), (64,10), (65,10), (66,10),
    (67,10), (68,10), (69,10), (70,10), (71,10), (72,10), (73,10), (74,10),
    (75,10), (76,10), (77,10), (78,10), (79,10), (80,10), (81,10), (82,10),
    (83,10), (84,10), (85,10), (86,10), (87,10), (88,10), (89,10), (90,10),
    (91,10), (92,10), (93,10), (94,10), (95,10), (96,10), (97,10), (98,10),
    (99,10), (100,10), (101,10), (102,10), (103,10), (104,10), (105,10), (106,10),
    (107,10), (108,10), (109,10), (110,10), (111,10), (112,10), (113,10), (114,10),
    (115,10), (116,10), (117,10), (118,10), (119,10), (120,10), (121,10), (122,10),
    (123,10), (124,10), (125,10), (126,10), (127,10), (128,10), (129,10), (130,10),
    (131,10), (132,10), (133,10), (134,10), (135,10), (136,10), (137,10), (138,10),
    (139,10), (140,10), (141,10), (142,10), (143,10), (144,10), (145,10), (146,10),
    (147,10), (148,10), (149,10);

INSERT INTO REQUESTS
    (TrackingID, Num, OrderQty, PartDescription, UnitPrice)
VALUES
    (0001,1,1,'windshield w/ polymer',178.76),
    (5872,2,1,'wiper blade pair',23.37),
    (9999,3,2,'solenoid',36.58),
    (9999,4,1,'tiresome mettle',157.46),
    (9999,5,1,'bucket seat pair',315.94);

INSERT INTO BRACKETS
    (MinWeight, MaxWeight, Charge)
VALUES
    (0,4.99,1.00),
    (5,9.99,5.00),
    (10,49.99,30.00),
    (50,100.00,500.00);
   
    
