-- KhoonKiAwaz sample data. Run after schema.sql:  mysql -u root -p khoonkiawaz < database/seed.sql
-- Every demo account uses the password:  Donate@123
-- Dates are relative to the moment you import, so the demo always has live requests and upcoming drives.

USE khoonkiawaz;
SET @pw = '$2y$10$5jldkv2jmaaJHX138yOskudcpILRwHn2qY8JZkiz0cijtap0sPCEm';

INSERT INTO users (id, name, email, password_hash, role, is_donor, status, email_verified_at, created_at) VALUES
 (1,  'Admin User', 'admin@nust.edu.pk',            @pw, 'admin',  0, 'active',    NOW(), NOW() - INTERVAL 60 DAY),
 (2,  'Ayesha Khan',          'ayesha.khan@seecs.edu.pk',     @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 50 DAY),
 (3,  'Zara Ahmed',           'zara.ahmed@seecs.edu.pk',      @pw, 'member', 0, 'active',    NOW(), NOW() - INTERVAL 40 DAY),
 (4,  'Bilal Rehman',         'bilal.rehman@seecs.edu.pk',    @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 120 DAY),
 (5,  'Hira Saeed',           'hira.saeed@seecs.edu.pk',      @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 30 DAY),
 (6,  'Usman Tariq',          'usman.tariq@nust.edu.pk',      @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 45 DAY),
 (7,  'Maryam Farooq',        'maryam.farooq@seecs.edu.pk',   @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 70 DAY),
 (8,  'Hamza Ali',            'hamza.ali@seecs.edu.pk',       @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 25 DAY),
 (9,  'Sana Javed',           'sana.javed@seecs.edu.pk',      @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 20 DAY),
 (10, 'Faizan Malik',         'faizan.malik@nust.edu.pk',     @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 100 DAY),
 (11, 'Noor Zafar',           'noor.zafar@seecs.edu.pk',      @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 35 DAY),
 (12, 'Zain Haider',          'zain.haider@seecs.edu.pk',     @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 15 DAY),
 (13, 'Iqra Batool',          'iqra.batool@seecs.edu.pk',     @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 10 DAY),
 (14, 'Talha Naveed',         'talha.naveed@seecs.edu.pk',    @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 12 DAY),
 (15, 'Omar Latif',           'omar.latif@seecs.edu.pk',      @pw, 'member', 1, 'active',    NOW(), NOW() - INTERVAL 80 DAY),
 (16, 'Test User',            'test.user@nust.edu.pk',        @pw, 'member', 0, 'suspended', NOW(), NOW() - INTERVAL 9 DAY),
 (17, 'Sara Qureshi',         'sara.qureshi@seecs.edu.pk',    @pw, 'member', 0, 'active',    NOW(), NOW() - INTERVAL 8 DAY),
 (18, 'Ali Raza',             'ali.raza@nust.edu.pk',         @pw, 'member', 0, 'active',    NOW(), NOW() - INTERVAL 7 DAY);

-- Donor profiles. Omar donated 1 month ago, so he is hidden until eligible (FR-6).
-- Noor is unavailable (FR-5). Faizan is due a 90-day reminder; Bilal ignored his reminder 15 days ago (FR-7).
INSERT INTO donor_profiles (user_id, blood_group, gender, age, area, phone, last_donation_date, donation_count, is_available, confirmed_at, reminder_sent_at) VALUES
 (2,  'O-',  'Female', 21, 'H-12 (NUST)',    '0300 1112233', CURDATE() - INTERVAL 5 MONTH, 4, 1, NOW() - INTERVAL 10 DAY,  NULL),
 (4,  'A+',  'Male',   22, 'G-13',           '0301 2223344', CURDATE() - INTERVAL 4 MONTH, 2, 1, NOW() - INTERVAL 110 DAY, NOW() - INTERVAL 15 DAY),
 (5,  'B+',  'Female', 20, 'I-8',            '0302 3334455', NULL,                         1, 1, NOW() - INTERVAL 20 DAY,  NULL),
 (6,  'O+',  'Male',   34, 'H-12 (NUST)',    '0303 4445566', CURDATE() - INTERVAL 6 MONTH, 3, 1, NOW() - INTERVAL 5 DAY,   NULL),
 (7,  'A-',  'Female', 23, 'F-10',           '0304 5556677', CURDATE() - INTERVAL 8 MONTH, 5, 1, NOW() - INTERVAL 30 DAY,  NULL),
 (8,  'AB+', 'Male',   24, 'Bahria Town',    '0305 6667788', CURDATE() - INTERVAL 7 MONTH, 2, 1, NOW() - INTERVAL 12 DAY,  NULL),
 (9,  'B-',  'Female', 19, 'H-12 (NUST)',    '0306 7778899', NULL,                         1, 1, NOW() - INTERVAL 3 DAY,   NULL),
 (10, 'O+',  'Male',   41, 'G-13',           '0307 8889900', CURDATE() - INTERVAL 9 MONTH, 6, 1, NOW() - INTERVAL 95 DAY,  NULL),
 (11, 'A+',  'Female', 22, 'H-12 (NUST)',    '0308 9990011', CURDATE() - INTERVAL 6 MONTH, 2, 0, NOW() - INTERVAL 40 DAY,  NULL),
 (12, 'O-',  'Male',   21, 'I-8',            '0309 1231234', CURDATE() - INTERVAL 5 MONTH, 3, 1, NOW() - INTERVAL 7 DAY,   NULL),
 (13, 'B+',  'Female', 20, 'Satellite Town', '0310 2342345', NULL,                         1, 1, NOW() - INTERVAL 9 DAY,   NULL),
 (14, 'A+',  'Male',   23, 'H-12 (NUST)',    '0311 3453456', CURDATE() - INTERVAL 4 MONTH, 2, 1, NOW() - INTERVAL 11 DAY,  NULL),
 (15, 'O-',  'Male',   26, 'H-12 (NUST)',    '0312 4564567', CURDATE() - INTERVAL 1 MONTH, 2, 1, NOW() - INTERVAL 2 DAY,   NULL);

-- Requests: 5 live, 3 waiting for approval, 1 fulfilled, 1 expired.
INSERT INTO requests (id, requester_id, patient_blood_group, units, hospital, area, contact_phone, deadline, status, notified_count, approved_by, approved_at, fulfilled_at, created_at) VALUES
 (1,  3,  'O-',  2, 'PIMS, Islamabad',          NULL,            '0321 5550101', NOW() + INTERVAL 6 HOUR,  'approved',  2, 1, NOW() - INTERVAL 3 HOUR, NULL, NOW() - INTERVAL 4 HOUR),
 (2,  17, 'B+',  1, 'Shifa International',      'I-8',           '0322 5550202', NOW() + INTERVAL 20 HOUR, 'approved',  2, 1, NOW() - INTERVAL 5 HOUR, NULL, NOW() - INTERVAL 6 HOUR),
 (3,  3,  'A+',  3, 'Polyclinic Hospital',      'H-12 (NUST)',   '0321 5550101', NOW() + INTERVAL 9 HOUR,  'approved',  2, 1, NOW() - INTERVAL 2 HOUR, NULL, NOW() - INTERVAL 3 HOUR),
 (4,  18, 'AB-', 1, 'Maroof International',     NULL,            '0323 5550303', NOW() + INTERVAL 3 DAY,   'approved',  3, 1, NOW() - INTERVAL 1 DAY,  NULL, NOW() - INTERVAL 1 DAY),
 (5,  17, 'O+',  2, 'Kulsum International',     'G-13',          '0322 5550202', NOW() + INTERVAL 4 DAY,   'approved',  1, 1, NOW() - INTERVAL 1 DAY,  NULL, NOW() - INTERVAL 1 DAY),
 (6,  17, 'B-',  2, 'PIMS, Islamabad',          NULL,            '0322 5550202', NOW() + INTERVAL 1 DAY,   'pending',   0, NULL, NULL, NULL, NOW() - INTERVAL 1 HOUR),
 (7,  18, 'A-',  1, 'Shifa International',      'F-10',          '0323 5550303', NOW() + INTERVAL 10 HOUR, 'pending',   0, NULL, NULL, NULL, NOW() - INTERVAL 2 HOUR),
 (8,  3,  'O+',  2, 'Holy Family Hospital',     'Satellite Town','0321 5550101', NOW() + INTERVAL 2 DAY,   'pending',   0, NULL, NULL, NULL, NOW() - INTERVAL 30 MINUTE),
 (9,  3,  'O+',  1, 'CMH Rawalpindi',           NULL,            '0321 5550101', NOW() - INTERVAL 8 DAY,   'fulfilled', 3, 1, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 10 DAY),
 (10, 18, 'A-',  1, 'Ali Medical Centre',       'F-10',          '0323 5550303', NOW() - INTERVAL 2 DAY,   'approved',  1, 1, NOW() - INTERVAL 4 DAY,  NULL, NOW() - INTERVAL 4 DAY);

-- Contact requests (FR-14): two waiting for Ayesha, and Zara's sent requests in every state.
INSERT INTO contact_requests (requester_id, donor_id, request_id, status, created_at, responded_at) VALUES
 (3,  2,  1,    'pending',  NOW() - INTERVAL 2 HOUR,  NULL),
 (15, 2,  NULL, 'pending',  NOW() - INTERVAL 1 HOUR,  NULL),
 (3,  6,  9,    'accepted', NOW() - INTERVAL 9 DAY,   NOW() - INTERVAL 9 DAY),
 (3,  14, 3,    'declined', NOW() - INTERVAL 1 HOUR,  NOW() - INTERVAL 30 MINUTE),
 (3,  12, 1,    'pending',  NOW() - INTERVAL 90 MINUTE, NULL);

-- Zain offered to donate for request 1 from the feed.
INSERT INTO donation_offers (request_id, donor_id, created_at) VALUES (1, 12, NOW() - INTERVAL 1 HOUR);

-- Open reports (FR-16).
INSERT INTO reports (request_id, reporter_id, reason, details, created_at) VALUES
 (2, 5, 'Wrong details',    'Phone number looks invalid', NOW() - INTERVAL 2 HOUR),
 (2, 6, 'Wrong details',    'Could not reach this number', NOW() - INTERVAL 1 HOUR),
 (4, 4, 'Already fulfilled','Request still shown after it was fulfilled', NOW() - INTERVAL 3 HOUR);

-- Upcoming campus blood drives.
INSERT INTO events (id, title, venue, event_date, start_time, end_time, organiser, created_by) VALUES
 (1, 'SEECS Winter Blood Drive', 'SEECS Auditorium',    CURDATE() + INTERVAL 10 DAY, '09:00', '15:00', 'University Health Society', 1),
 (2, 'Student Centre Drive',     'Student Centre Lawn', CURDATE() + INTERVAL 22 DAY, '10:00', '16:00', 'Red Crescent partner', 1),
 (3, 'NBS Alumni Drive',         'NBS Atrium',          CURDATE() + INTERVAL 35 DAY, '09:30', '14:30', 'Health Society and Alumni', 1);

INSERT INTO event_attendees (event_id, user_id) VALUES (1, 2), (1, 6), (1, 12), (2, 9);
