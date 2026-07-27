
-- =============================================
-- 1. USERS (8 users)
-- =============================================
INSERT INTO users (id, name, email, password_hash, role, status, created_at) VALUES
(1, 'Jean-Pierre Habimana',  'admin@pentti.rw',      '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'admin',       1, '2024-06-01 08:00:00'),
(2, 'Ange Uwimana',          'a.uwimana@pentti.rw',        '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'finance',     1, '2024-06-01 08:00:00'),
(3, 'Eric Nshimiyimana',     'e.nshimiyimana@pentti.rw',   '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'operations',  1, '2024-06-15 09:00:00'),
(4, 'Grace Mukamana',        'g.mukamana@pentti.rw',       '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'legal',       1, '2024-07-01 08:30:00'),
(5, 'Patrick Bizimungu',     'p.bizimungu@pentti.rw',      '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'procurement', 1, '2024-07-01 08:30:00'),
(6, 'Claudine Umutoniwase',  'c.umutoniwase@pentti.rw',    '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'design',      1, '2024-07-15 09:00:00'),
(7, 'Samuel Ndayishimiye',   's.ndayishimiye@pentti.rw',   '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'media',       1, '2024-08-01 08:00:00'),
(8, 'Alice Kayitesi',        'a.kayitesi@pentti.rw',       '$2y$12$4ugVv20djQC3A3Q7UrUqKOZjj8H31whJeVKqqibTFl.i3r8DhZH7e', 'operations',  1, '2024-08-15 09:00:00');

-- =============================================
-- 2. CLIENTS (10 clients)
-- =============================================
INSERT INTO clients (id, name, contact_person, phone, email, address, tin_number, created_at) VALUES
(1,  'Kigali Heights Ltd',         'Emmanuel Nsengimana', '+250 788 301 200', 'info@kigaliheights.rw',     'KG 7 Ave, Kimihurura',                  '100234567', '2024-06-10 10:00:00'),
(2,  'Rwanda Development Board',   'Diane Karenzi',       '+250 788 185 000', 'info@rdb.rw',               'KN 5 Rd, Nyarugenge',                   '100000123', '2024-06-10 10:00:00'),
(3,  'BK Arena Events',            'Claude Mugisha',      '+250 788 400 300', 'events@bkarena.rw',         'KG 200 St, Gasabo',                     '101456789', '2024-06-15 10:00:00'),
(4,  'MTN Rwanda',                 'Sandra Iradukunda',   '+250 788 100 100', 'corporate@mtn.co.rw',       'KK 15 Rd, Kicukiro',                    '100112233', '2024-07-01 09:00:00'),
(5,  'Equity Bank Rwanda',         'Jean-Claude Habineza','+250 788 162 000', 'procurement@equityrw.com',  'KN 67 St, Avenue de la Paix',           '100556677', '2024-07-10 10:00:00'),
(6,  'Vision 2050 Media House',    'Pacifique Niyigena', '+250 788 554 321', 'hello@vision2050.rw',       'KG 9 Ave, Kacyiru',                     '102789012', '2024-07-15 10:00:00'),
(7,  'Rwanda Air',                 'Aline Umutoni',       '+250 788 177 000', 'marketing@rwandair.com',    'KK 737 St, Kicukiro',                   '100345678', '2024-08-01 09:00:00'),
(8,  'Inyange Industries',         'Felix Hakizimana',    '+250 788 300 500', 'orders@inyange.rw',         'KK 18 Ave, Masaka, Kicukiro',           '100890123', '2024-08-01 10:00:00'),
(9,  'BPR Bank Rwanda',            'Josiane Mukeshimana', '+250 788 143 000', 'corporate@bpr.rw',          'KN 4 Ave, Nyarugenge',                  '100667788', '2024-08-15 09:00:00'),
(10, 'Green Hills Academy',        'Robert Mugabo',       '+250 788 460 700', 'admin@greenhills.ac.rw',    'KG 28 Ave, Nyarutarama',                '103123456', '2024-09-01 10:00:00');

-- =============================================
-- 3. SUPPLIERS (8 suppliers)
-- =============================================
INSERT INTO suppliers (id, name, contact_person, phone, email, address, tin_number, payment_terms, bank_name, bank_account, created_at) VALUES
(1, 'PaperWorks Rwanda Ltd',         'Jean-Baptiste Niyonzima',  '+250 788 210 100', 'sales@paperworks.rw',        'KK 31 Ave, Gikondo',         '104100200', 'Net 30',         'Bank of Kigali',     '00010-07654321-01',  '2024-06-10 08:00:00'),
(2, 'Kigali Ink & Toner Supply',     'Agnes Nibagwire',          '+250 788 220 200', 'orders@kigaliink.rw',        'KN 3 Rd, Nyarugenge',         '104200300', 'Net 15',         'Equity Bank',        '00020-09876543-01',  '2024-06-10 08:00:00'),
(3, 'African Print Solutions',        'Olivier Habiyaremye',     '+250 788 230 300', 'info@africanprint.rw',       'KG 15 Ave, Remera',           '104300400', 'Net 30',         'I&M Bank',           '00030-05432109-01',  '2024-07-01 09:00:00'),
(4, 'Rwanda Office Supplies',         'Marie-Claire Ingabire',   '+250 788 240 400', 'sales@rwandasupplies.rw',    'KN 82 St, Muhima',            '104400500', 'Net 45',         'Cogebanque',         '00040-03210987-01',  '2024-07-01 09:00:00'),
(5, 'Techno Print Uganda (Kigali)',   'David Ochieng',           '+250 788 250 500', 'kigali@technoprint.ug',      'KK 5 Ave, Kicukiro',          '104500600', 'COD',            'Bank of Kigali',     '00050-01098765-01',  '2024-07-15 08:00:00'),
(6, 'Gasabo Stationery Center',       'Theogene Munyankindi',    '+250 788 260 600', 'info@gasabostationery.rw',   'KG 44 Ave, Kimironko',        '104600700', 'Net 15',         'BPR Bank',           '00060-08765432-01',  '2024-08-01 08:00:00'),
(7, 'ColorMax Printing Inputs',       'Chantal Uwamahoro',       '+250 788 270 700', 'orders@colormax.rw',         'KG 19 Ave, Kibagabaga',       '104700800', 'Net 30',         'I&M Bank',           '00070-06543210-01',  '2024-08-01 09:00:00'),
(8, 'East Africa Media Supplies',     'Patrick Mugabo',          '+250 788 280 800', 'sales@eamediasupply.com',    'KK 21 Rd, Kicukiro',          '104800900', 'Net 30',         'Equity Bank',        '00080-04321098-01',  '2024-08-15 08:00:00');

-- =============================================
-- 4. SERVICES (15 services)
-- =============================================
INSERT INTO services (id, name, category, unit, default_price, description) VALUES
(1,  'Logo Design',                  'design',     'piece',    250000.00, 'Custom logo design with 3 concepts and 2 revision rounds'),
(2,  'Brand Identity Package',       'design',     'package',  800000.00, 'Full brand identity: logo, colour palette, typography, brand guidelines'),
(3,  'Flyer Design',                 'design',     'piece',     50000.00, 'Single-page A5/A4 flyer design'),
(4,  'Business Card Design',         'design',     'piece',     35000.00, 'Double-sided business card design'),
(5,  'Business Card Printing',       'print',      'pack/500', 120000.00, 'Premium 350gsm matt-laminated business cards (500 units)'),
(6,  'Flyer Printing (A5)',          'print',      'per 1000', 150000.00, 'Full-colour double-sided A5 flyers, 170gsm gloss'),
(7,  'Banner Printing (Vinyl)',      'print',      'sqm',       25000.00, 'High-resolution outdoor vinyl banner, 720dpi'),
(8,  'Poster Printing (A1)',         'print',      'piece',     15000.00, 'A1 poster, full-colour, 200gsm silk'),
(9,  'Brochure Printing (A4 Tri-fold)', 'print',   'per 500',  350000.00, 'Tri-fold A4 brochure, 170gsm gloss, full colour'),
(10, 'Canvas Printing',              'print',      'sqm',       45000.00, 'Gallery-quality canvas print, stretched on frame'),
(11, 'T-Shirt Branding',            'print',      'piece',     12000.00, 'Full colour heat-transfer on cotton t-shirt'),
(12, 'Social Media Content Pack',    'media',      'month',    400000.00, '20 designed posts + 4 stories per month'),
(13, 'Video Production (Short)',     'media',      'piece',    600000.00, 'Up to 60-second promotional video, scripted and edited'),
(14, 'Event Backdrop Printing',      'print',      'sqm',       35000.00, 'Fabric or vinyl event backdrop, full-colour'),
(15, 'Delivery Service (Kigali)',    'logistics',  'trip',      10000.00, 'Within Kigali city delivery of printed materials');

-- =============================================
-- 5. MATERIALS (12 materials)
-- =============================================
INSERT INTO materials (id, name, unit, category, reorder_level, current_stock, unit_cost, created_at) VALUES
(1,  'A4 Paper',                    'ream',       'paper',       20,  85,   4500.00,  '2024-06-15 08:00:00'),
(2,  'A3 Paper',                    'ream',       'paper',       10,  32,   8500.00,  '2024-06-15 08:00:00'),
(3,  'Printing Ink - Cyan',         'cartridge',  'ink',          5,  12,  45000.00,  '2024-06-15 08:00:00'),
(4,  'Printing Ink - Magenta',      'cartridge',  'ink',          5,  10,  45000.00,  '2024-06-15 08:00:00'),
(5,  'Printing Ink - Yellow',       'cartridge',  'ink',          5,  11,  45000.00,  '2024-06-15 08:00:00'),
(6,  'Printing Ink - Black',        'cartridge',  'ink',          5,  14,  42000.00,  '2024-06-15 08:00:00'),
(7,  'Vinyl Banner Roll',           'meter',      'banner',      15,  48,  12000.00,  '2024-07-01 08:00:00'),
(8,  'Lamination Film',             'roll',       'finishing',     3,   7,  35000.00,  '2024-07-01 08:00:00'),
(9,  'Business Card Stock',         'pack of 500','cardstock',    8,  25,  18000.00,  '2024-07-01 08:00:00'),
(10, 'Toner Cartridge HP',          'cartridge',  'toner',        3,   6,  65000.00,  '2024-07-15 08:00:00'),
(11, 'Canvas Roll',                 'meter',      'canvas',      10,  22,  28000.00,  '2024-08-01 08:00:00'),
(12, 'Binding Covers',              'pack',       'finishing',     5,  18,   8500.00,  '2024-08-01 08:00:00');

-- =============================================
-- 6. QUOTATIONS (20 quotations)
-- =============================================
INSERT INTO quotations (id, ref_number, client_id, created_by, date, valid_until, subtotal, tax_rate, tax_amount, total, status, notes, created_at) VALUES
(1,  'PNT-QT-2025-001', 1,  6, '2025-10-05', '2025-11-04', 1550000.00, 18.00, 279000.00, 1829000.00, 'converted',  'Brand refresh for Kigali Heights lobby signage',           '2025-10-05 09:00:00'),
(2,  'PNT-QT-2025-002', 2,  6, '2025-10-10', '2025-11-09', 2400000.00, 18.00, 432000.00, 2832000.00, 'converted',  'RDB investment summit event materials',                    '2025-10-10 10:00:00'),
(3,  'PNT-QT-2025-003', 4,  6, '2025-10-15', '2025-11-14',  960000.00, 18.00, 172800.00, 1132800.00, 'converted',  'MTN branded merchandise for campus activations',           '2025-10-15 11:00:00'),
(4,  'PNT-QT-2025-004', 3,  7, '2025-10-20', '2025-11-19',  750000.00, 18.00, 135000.00,  885000.00, 'approved',   'BK Arena concert promotional materials',                   '2025-10-20 09:00:00'),
(5,  'PNT-QT-2025-005', 5,  6, '2025-11-01', '2025-12-01',  480000.00, 18.00,  86400.00,  566400.00, 'converted',  'Equity Bank branch opening banners and flyers',            '2025-11-01 10:00:00'),
(6,  'PNT-QT-2025-006', 6,  7, '2025-11-05', '2025-12-05', 1200000.00, 18.00, 216000.00, 1416000.00, 'converted',  'Vision 2050 monthly social media content',                 '2025-11-05 10:00:00'),
(7,  'PNT-QT-2025-007', 7,  6, '2025-11-12', '2025-12-12', 3200000.00, 18.00, 576000.00, 3776000.00, 'converted',  'Rwanda Air new route launch campaign materials',           '2025-11-12 09:00:00'),
(8,  'PNT-QT-2025-008', 8,  6, '2025-11-20', '2025-12-20',  680000.00, 18.00, 122400.00,  802400.00, 'converted',  'Inyange Industries product label redesign',                '2025-11-20 10:00:00'),
(9,  'PNT-QT-2025-009', 9,  7, '2025-12-01', '2025-12-31',  520000.00, 18.00,  93600.00,  613600.00, 'rejected',   'BPR annual report design — client went with another firm', '2025-12-01 09:00:00'),
(10, 'PNT-QT-2025-010', 10, 6, '2025-12-05', '2026-01-04',  350000.00, 18.00,  63000.00,  413000.00, 'converted',  'Green Hills Academy graduation ceremony materials',        '2025-12-05 10:00:00'),
(11, 'PNT-QT-2025-011', 1,  6, '2025-12-15', '2026-01-14', 2100000.00, 18.00, 378000.00, 2478000.00, 'converted',  'Kigali Heights full building signage system',              '2025-12-15 09:00:00'),
(12, 'PNT-QT-2026-012', 4,  7, '2026-01-10', '2026-02-09', 1800000.00, 18.00, 324000.00, 2124000.00, 'converted',  'MTN Kwita Izina sponsorship backdrop and banners',         '2026-01-10 10:00:00'),
(13, 'PNT-QT-2026-013', 2,  6, '2026-01-20', '2026-02-19',  640000.00, 18.00, 115200.00,  755200.00, 'approved',   'RDB tourism brochure redesign',                            '2026-01-20 09:00:00'),
(14, 'PNT-QT-2026-014', 5,  6, '2026-02-01', '2026-03-03',  920000.00, 18.00, 165600.00, 1085600.00, 'converted',  'Equity Bank financial literacy campaign print',            '2026-02-01 10:00:00'),
(15, 'PNT-QT-2026-015', 3,  7, '2026-02-10', '2026-03-12',  450000.00, 18.00,  81000.00,  531000.00, 'sent',       'BK Arena basketball tournament posters and tickets',       '2026-02-10 09:00:00'),
(16, 'PNT-QT-2026-016', 6,  6, '2026-02-20', '2026-03-22', 1600000.00, 18.00, 288000.00, 1888000.00, 'approved',   'Vision 2050 documentary series promo materials',           '2026-02-20 10:00:00'),
(17, 'PNT-QT-2026-017', 8,  7, '2026-03-01', '2026-03-31',  380000.00, 18.00,  68400.00,  448400.00, 'sent',       'Inyange new juice line packaging design',                  '2026-03-01 09:00:00'),
(18, 'PNT-QT-2026-018', 9,  6, '2026-03-10', '2026-04-09',  750000.00, 18.00, 135000.00,  885000.00, 'draft',      'BPR Bank CSR calendar 2027',                               '2026-03-10 10:00:00'),
(19, 'PNT-QT-2026-019', 7,  6, '2026-03-15', '2026-04-14', 2800000.00, 18.00, 504000.00, 3304000.00, 'sent',       'Rwanda Air seasonal campaign — Q2 destinations',           '2026-03-15 09:00:00'),
(20, 'PNT-QT-2026-020', 10, 7, '2026-03-20', '2026-04-19',  280000.00, 18.00,  50400.00,  330400.00, 'draft',      'Green Hills Academy sports day event materials',           '2026-03-20 11:00:00');

-- ----- Quotation Items -----
-- QT-001: Kigali Heights signage
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(1, 'Logo Design',                    1,   'piece',  250000.00,  250000.00),
(1, 'Banner Printing (Vinyl)',        30,  'sqm',     25000.00,  750000.00),
(1, 'Event Backdrop Printing',        10,  'sqm',     35000.00,  350000.00),
(1, 'Delivery Service (Kigali)',       2,  'trip',    10000.00,   20000.00),
(1, 'Installation Labour',             1,  'piece', 180000.00,  180000.00);

-- QT-002: RDB summit
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(2, 'Event Backdrop Printing',        20,  'sqm',     35000.00,  700000.00),
(2, 'Flyer Printing (A5)',             2,  'per 1000',150000.00,  300000.00),
(2, 'Brochure Printing (A4 Tri-fold)', 1, 'per 500', 350000.00,  350000.00),
(2, 'Banner Printing (Vinyl)',         24, 'sqm',     25000.00,  600000.00),
(2, 'Poster Printing (A1)',            30, 'piece',   15000.00,  450000.00);

-- QT-003: MTN merchandise
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(3, 'T-Shirt Branding',              50,  'piece',    12000.00,  600000.00),
(3, 'Flyer Design',                    2,  'piece',    50000.00,  100000.00),
(3, 'Flyer Printing (A5)',             1,  'per 1000',150000.00,  150000.00),
(3, 'Delivery Service (Kigali)',       1,  'trip',     10000.00,   10000.00),
(3, 'Banner Printing (Vinyl)',         4,  'sqm',     25000.00,  100000.00);

-- QT-004: BK Arena concert
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(4, 'Poster Printing (A1)',           20,  'piece',   15000.00,  300000.00),
(4, 'Banner Printing (Vinyl)',        12,  'sqm',     25000.00,  300000.00),
(4, 'Flyer Design',                    1,  'piece',   50000.00,   50000.00),
(4, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,  100000.00);

-- QT-005: Equity Bank
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(5, 'Banner Printing (Vinyl)',         8,  'sqm',     25000.00,  200000.00),
(5, 'Flyer Printing (A5)',             1,  'per 1000',150000.00,  150000.00),
(5, 'Business Card Printing',          1,  'pack/500',120000.00,  120000.00),
(5, 'Delivery Service (Kigali)',       1,  'trip',     10000.00,   10000.00);

-- QT-006: Vision 2050 social media
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(6, 'Social Media Content Pack',       3,  'month',  400000.00, 1200000.00);

-- QT-007: Rwanda Air
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(7, 'Brand Identity Package',          1,  'package',800000.00,  800000.00),
(7, 'Video Production (Short)',         2,  'piece',  600000.00, 1200000.00),
(7, 'Banner Printing (Vinyl)',         32,  'sqm',    25000.00,  800000.00),
(7, 'Social Media Content Pack',        1,  'month', 400000.00,  400000.00);

-- QT-008: Inyange
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(8, 'Logo Design',                     1,  'piece',  250000.00,  250000.00),
(8, 'Flyer Design',                    3,  'piece',   50000.00,  150000.00),
(8, 'Business Card Design',            4,  'piece',   35000.00,  140000.00),
(8, 'Business Card Printing',          1,  'pack/500',120000.00,  120000.00),
(8, 'Delivery Service (Kigali)',       2,  'trip',     10000.00,   20000.00);

-- QT-009: BPR (rejected)
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(9, 'Brochure Printing (A4 Tri-fold)', 1,  'per 500', 350000.00, 350000.00),
(9, 'Flyer Design',                     2,  'piece',   50000.00, 100000.00),
(9, 'Poster Printing (A1)',             4,  'piece',   15000.00,  60000.00),
(9, 'Delivery Service (Kigali)',        1,  'trip',    10000.00,  10000.00);

-- QT-010: Green Hills
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(10, 'Banner Printing (Vinyl)',         6,  'sqm',     25000.00,  150000.00),
(10, 'Poster Printing (A1)',           10,  'piece',   15000.00,  150000.00),
(10, 'Flyer Printing (A5)',             0.5,'per 1000',150000.00,   75000.00),
(10, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00);

-- QT-011: Kigali Heights signage system
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(11, 'Brand Identity Package',         1,  'package', 800000.00,  800000.00),
(11, 'Banner Printing (Vinyl)',        40,  'sqm',     25000.00, 1000000.00),
(11, 'Delivery Service (Kigali)',       3,  'trip',    10000.00,   30000.00),
(11, 'Installation Labour',             1,  'piece',  270000.00,  270000.00);

-- QT-012: MTN Kwita Izina
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(12, 'Event Backdrop Printing',        30,  'sqm',     35000.00, 1050000.00),
(12, 'Banner Printing (Vinyl)',        20,  'sqm',     25000.00,  500000.00),
(12, 'Poster Printing (A1)',           10,  'piece',   15000.00,  150000.00),
(12, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00),
(12, 'Installation Labour',             1,  'piece',   90000.00,   90000.00);

-- QT-013: RDB brochure
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(13, 'Flyer Design',                    4,  'piece',   50000.00,  200000.00),
(13, 'Brochure Printing (A4 Tri-fold)', 1,  'per 500', 350000.00, 350000.00),
(13, 'Delivery Service (Kigali)',        1, 'trip',    10000.00,   10000.00),
(13, 'Photography (half day)',           1, 'piece',   80000.00,   80000.00);

-- QT-014: Equity Bank literacy campaign
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(14, 'Flyer Design',                    3,  'piece',   50000.00,  150000.00),
(14, 'Flyer Printing (A5)',             3,  'per 1000',150000.00,  450000.00),
(14, 'Poster Printing (A1)',           15,  'piece',   15000.00,  225000.00),
(14, 'Banner Printing (Vinyl)',         2,  'sqm',     25000.00,   50000.00),
(14, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00),
(14, 'Business Card Printing',          1,  'pack/500',120000.00,   35000.00);

-- QT-015: BK Arena basketball
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(15, 'Poster Printing (A1)',           20,  'piece',   15000.00,  300000.00),
(15, 'Flyer Design',                    1,  'piece',   50000.00,   50000.00),
(15, 'Flyer Printing (A5)',             0.5,'per 1000',150000.00,   75000.00),
(15, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00);

-- QT-016: Vision 2050 documentary
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(16, 'Video Production (Short)',        2,  'piece',  600000.00, 1200000.00),
(16, 'Social Media Content Pack',       1,  'month',  400000.00,  400000.00);

-- QT-017: Inyange packaging
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(17, 'Flyer Design',                    4,  'piece',   50000.00,  200000.00),
(17, 'Logo Design',                     1,  'piece',  250000.00,  250000.00),
(17, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00);

-- QT-018: BPR calendar (draft)
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(18, 'Flyer Design',                    6,  'piece',   50000.00,  300000.00),
(18, 'Brochure Printing (A4 Tri-fold)', 1,  'per 500', 350000.00, 350000.00),
(18, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00),
(18, 'Photography (half day)',           1, 'piece',   90000.00,   90000.00);

-- QT-019: Rwanda Air Q2
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(19, 'Video Production (Short)',        3,  'piece',  600000.00, 1800000.00),
(19, 'Social Media Content Pack',       2,  'month',  400000.00,  800000.00),
(19, 'Poster Printing (A1)',           10,  'piece',   15000.00,  150000.00),
(19, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00),
(19, 'Banner Printing (Vinyl)',         2,  'sqm',     25000.00,   40000.00);

-- QT-020: Green Hills sports day (draft)
INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES
(20, 'Banner Printing (Vinyl)',         4,  'sqm',     25000.00,  100000.00),
(20, 'T-Shirt Branding',              15,  'piece',    12000.00,  180000.00);

-- =============================================
-- 7. INVOICES (15 invoices)
-- =============================================
INSERT INTO invoices (id, ref_number, quotation_id, client_id, created_by, date, due_date, subtotal, tax_rate, tax_amount, discount, total, status, notes, created_at) VALUES
(1,  'PNT-INV-2025-001', 1,    1,  2, '2025-10-12', '2025-11-11', 1550000.00, 18.00, 279000.00,      0.00, 1829000.00, 'paid',           'Kigali Heights lobby signage — full payment received',        '2025-10-12 09:00:00'),
(2,  'PNT-INV-2025-002', 2,    2,  2, '2025-10-18', '2025-11-17', 2400000.00, 18.00, 432000.00,      0.00, 2832000.00, 'paid',           'RDB investment summit materials',                             '2025-10-18 10:00:00'),
(3,  'PNT-INV-2025-003', 3,    4,  2, '2025-10-25', '2025-11-24',  960000.00, 18.00, 172800.00,      0.00, 1132800.00, 'paid',           'MTN campus activation merchandise',                           '2025-10-25 09:00:00'),
(4,  'PNT-INV-2025-004', 5,    5,  2, '2025-11-08', '2025-12-08',  480000.00, 18.00,  86400.00,      0.00,  566400.00, 'paid',           'Equity Bank branch opening materials',                        '2025-11-08 10:00:00'),
(5,  'PNT-INV-2025-005', 6,    6,  2, '2025-11-10', '2025-12-10', 1200000.00, 18.00, 216000.00,      0.00, 1416000.00, 'paid',           'Vision 2050 social media content — 3 months',                 '2025-11-10 10:00:00'),
(6,  'PNT-INV-2025-006', 7,    7,  2, '2025-11-20', '2025-12-20', 3200000.00, 18.00, 576000.00, 100000.00, 3676000.00, 'partially_paid', 'Rwanda Air launch campaign — 50% advance received',           '2025-11-20 09:00:00'),
(7,  'PNT-INV-2025-007', 8,    8,  2, '2025-11-28', '2025-12-28',  680000.00, 18.00, 122400.00,      0.00,  802400.00, 'paid',           'Inyange label redesign',                                      '2025-11-28 10:00:00'),
(8,  'PNT-INV-2025-008', 10,  10,  2, '2025-12-10', '2026-01-09',  350000.00, 18.00,  63000.00,      0.00,  413000.00, 'paid',           'Green Hills graduation ceremony materials',                   '2025-12-10 09:00:00'),
(9,  'PNT-INV-2025-009', 11,   1,  2, '2025-12-20', '2026-01-19', 2100000.00, 18.00, 378000.00,      0.00, 2478000.00, 'paid',           'Kigali Heights full signage system',                          '2025-12-20 10:00:00'),
(10, 'PNT-INV-2026-010', 12,   4,  2, '2026-01-15', '2026-02-14', 1800000.00, 18.00, 324000.00,      0.00, 2124000.00, 'paid',           'MTN Kwita Izina event materials',                             '2026-01-15 09:00:00'),
(11, 'PNT-INV-2026-011', 14,   5,  2, '2026-02-05', '2026-03-07',  920000.00, 18.00, 165600.00,      0.00, 1085600.00, 'sent',           'Equity Bank financial literacy prints — awaiting payment',    '2026-02-05 10:00:00'),
(12, 'PNT-INV-2026-012', NULL,  3,  2, '2026-02-15', '2026-03-17',  450000.00, 18.00,  81000.00,      0.00,  531000.00, 'partially_paid', 'BK Arena event miscellaneous printing — partial paid',        '2026-02-15 09:00:00'),
(13, 'PNT-INV-2026-013', NULL,  6,  2, '2026-03-01', '2026-03-31', 1600000.00, 18.00, 288000.00,      0.00, 1888000.00, 'sent',           'Vision 2050 documentary promo — pending approval',            '2026-03-01 10:00:00'),
(14, 'PNT-INV-2026-014', NULL,  9,  2, '2026-03-10', '2026-04-09',  350000.00, 18.00,  63000.00,      0.00,  413000.00, 'draft',          'BPR Bank custom stationery order',                            '2026-03-10 09:00:00'),
(15, 'PNT-INV-2026-015', NULL,  7,  2, '2026-03-20', '2026-04-19',  580000.00, 18.00, 104400.00,      0.00,  684400.00, 'draft',          'Rwanda Air cabin crew business cards and badges',             '2026-03-20 10:00:00');

-- ----- Invoice Items -----
INSERT INTO invoice_items (invoice_id, description, qty, unit, unit_price, total) VALUES
-- INV-001
(1, 'Logo Design',                    1,   'piece',  250000.00,  250000.00),
(1, 'Banner Printing (Vinyl)',        30,  'sqm',     25000.00,  750000.00),
(1, 'Event Backdrop Printing',        10,  'sqm',     35000.00,  350000.00),
(1, 'Delivery Service (Kigali)',       2,  'trip',    10000.00,   20000.00),
(1, 'Installation Labour',             1,  'piece', 180000.00,  180000.00),
-- INV-002
(2, 'Event Backdrop Printing',        20,  'sqm',     35000.00,  700000.00),
(2, 'Flyer Printing (A5)',             2,  'per 1000',150000.00,  300000.00),
(2, 'Brochure Printing (A4 Tri-fold)', 1, 'per 500', 350000.00,  350000.00),
(2, 'Banner Printing (Vinyl)',         24, 'sqm',     25000.00,  600000.00),
(2, 'Poster Printing (A1)',            30, 'piece',   15000.00,  450000.00),
-- INV-003
(3, 'T-Shirt Branding',              50,  'piece',    12000.00,  600000.00),
(3, 'Flyer Design',                    2,  'piece',    50000.00,  100000.00),
(3, 'Flyer Printing (A5)',             1,  'per 1000',150000.00,  150000.00),
(3, 'Delivery Service (Kigali)',       1,  'trip',     10000.00,   10000.00),
(3, 'Banner Printing (Vinyl)',         4,  'sqm',     25000.00,  100000.00),
-- INV-004
(4, 'Banner Printing (Vinyl)',         8,  'sqm',     25000.00,  200000.00),
(4, 'Flyer Printing (A5)',             1,  'per 1000',150000.00,  150000.00),
(4, 'Business Card Printing',          1,  'pack/500',120000.00,  120000.00),
(4, 'Delivery Service (Kigali)',       1,  'trip',     10000.00,   10000.00),
-- INV-005
(5, 'Social Media Content Pack',       3,  'month',  400000.00, 1200000.00),
-- INV-006
(6, 'Brand Identity Package',          1,  'package',800000.00,  800000.00),
(6, 'Video Production (Short)',         2,  'piece',  600000.00, 1200000.00),
(6, 'Banner Printing (Vinyl)',         32,  'sqm',    25000.00,  800000.00),
(6, 'Social Media Content Pack',        1,  'month', 400000.00,  400000.00),
-- INV-007
(7, 'Logo Design',                     1,  'piece',  250000.00,  250000.00),
(7, 'Flyer Design',                    3,  'piece',   50000.00,  150000.00),
(7, 'Business Card Design',            4,  'piece',   35000.00,  140000.00),
(7, 'Business Card Printing',          1,  'pack/500',120000.00,  120000.00),
(7, 'Delivery Service (Kigali)',       2,  'trip',     10000.00,   20000.00),
-- INV-008
(8, 'Banner Printing (Vinyl)',         6,  'sqm',     25000.00,  150000.00),
(8, 'Poster Printing (A1)',           10,  'piece',   15000.00,  150000.00),
(8, 'Flyer Printing (A5)',             0.5,'per 1000',150000.00,   75000.00),
(8, 'Delivery Service (Kigali)',       1,  'trip',    10000.00,   10000.00),
-- INV-009
(9, 'Brand Identity Package',         1,  'package', 800000.00,  800000.00),
(9, 'Banner Printing (Vinyl)',        40,  'sqm',     25000.00, 1000000.00),
(9, 'Delivery Service (Kigali)',       3,  'trip',    10000.00,   30000.00),
(9, 'Installation Labour',             1,  'piece',  270000.00,  270000.00),
-- INV-010
(10, 'Event Backdrop Printing',       30,  'sqm',     35000.00, 1050000.00),
(10, 'Banner Printing (Vinyl)',       20,  'sqm',     25000.00,  500000.00),
(10, 'Poster Printing (A1)',          10,  'piece',   15000.00,  150000.00),
(10, 'Delivery Service (Kigali)',      1,  'trip',    10000.00,   10000.00),
(10, 'Installation Labour',            1,  'piece',   90000.00,   90000.00),
-- INV-011
(11, 'Flyer Design',                   3,  'piece',   50000.00,  150000.00),
(11, 'Flyer Printing (A5)',            3,  'per 1000',150000.00,  450000.00),
(11, 'Poster Printing (A1)',          15,  'piece',   15000.00,  225000.00),
(11, 'Banner Printing (Vinyl)',        2,  'sqm',     25000.00,   50000.00),
(11, 'Delivery Service (Kigali)',      1,  'trip',    10000.00,   10000.00),
(11, 'Business Card Printing',         1,  'pack/500',120000.00,   35000.00),
-- INV-012
(12, 'Poster Printing (A1)',          20,  'piece',   15000.00,  300000.00),
(12, 'Flyer Design',                    1, 'piece',   50000.00,   50000.00),
(12, 'Flyer Printing (A5)',            0.5,'per 1000',150000.00,   75000.00),
(12, 'Delivery Service (Kigali)',       1, 'trip',    10000.00,   10000.00),
-- INV-013
(13, 'Video Production (Short)',       2,  'piece',  600000.00, 1200000.00),
(13, 'Social Media Content Pack',      1,  'month',  400000.00,  400000.00),
-- INV-014
(14, 'Brochure Printing (A4 Tri-fold)',1,  'per 500', 350000.00, 350000.00),
-- INV-015
(15, 'Business Card Printing',         2,  'pack/500',120000.00,  240000.00),
(15, 'T-Shirt Branding',             20,  'piece',    12000.00,  240000.00),
(15, 'Delivery Service (Kigali)',      1,  'trip',    10000.00,   10000.00),
(15, 'Banner Printing (Vinyl)',        2,  'sqm',     25000.00,   50000.00),
(15, 'Poster Printing (A1)',           2,  'piece',   15000.00,   30000.00),
(15, 'Flyer Design',                   1,  'piece',   50000.00,   10000.00);

-- =============================================
-- 8. RECEIPTS (10 receipts)
-- =============================================
INSERT INTO receipts (id, ref_number, invoice_id, client_id, created_by, date, amount, payment_method, reference_number, notes, created_at) VALUES
(1,  'PNT-RCT-2025-001', 1,  1, 2, '2025-10-28', 1829000.00, 'bank_transfer', 'BK-TRF-20251028-0041',   'Full payment — Kigali Heights signage',                  '2025-10-28 14:00:00'),
(2,  'PNT-RCT-2025-002', 2,  2, 2, '2025-11-05', 2832000.00, 'bank_transfer', 'BK-TRF-20251105-0078',   'RDB summit materials — full settlement',                 '2025-11-05 11:00:00'),
(3,  'PNT-RCT-2025-003', 3,  4, 2, '2025-11-15', 1132800.00, 'mtn_momo',      'MOMO-8832901',           'MTN campus merch — paid via MoMo',                       '2025-11-15 15:00:00'),
(4,  'PNT-RCT-2025-004', 4,  5, 2, '2025-12-01',  566400.00, 'bank_transfer', 'EQ-TRF-20251201-0123',   'Equity Bank branch opening — full',                      '2025-12-01 10:00:00'),
(5,  'PNT-RCT-2025-005', 5,  6, 2, '2025-12-05', 1416000.00, 'bank_transfer', 'BK-TRF-20251205-0156',   'Vision 2050 social media — 3 months upfront',            '2025-12-05 14:00:00'),
(6,  'PNT-RCT-2025-006', 6,  7, 2, '2025-12-10', 1838000.00, 'bank_transfer', 'IM-TRF-20251210-0089',   'Rwanda Air — 50% advance on campaign',                   '2025-12-10 11:00:00'),
(7,  'PNT-RCT-2025-007', 7,  8, 2, '2025-12-22',  802400.00, 'cheque',        'CHQ-INY-004521',         'Inyange label redesign — cheque clearance',              '2025-12-22 10:00:00'),
(8,  'PNT-RCT-2026-008', 8, 10, 2, '2026-01-05',  413000.00, 'cash',          NULL,                     'Green Hills graduation — cash payment at delivery',      '2026-01-05 09:00:00'),
(9,  'PNT-RCT-2026-009', 9,  1, 2, '2026-01-15', 2478000.00, 'bank_transfer', 'BK-TRF-20260115-0201',   'Kigali Heights signage system — final',                  '2026-01-15 14:00:00'),
(10, 'PNT-RCT-2026-010', 10, 4, 2, '2026-02-10', 2124000.00, 'bank_transfer', 'BK-TRF-20260210-0245',   'MTN Kwita Izina materials — settled',                    '2026-02-10 10:00:00');

-- =============================================
-- 9. DELIVERY NOTES (for some invoices)
-- =============================================
INSERT INTO delivery_notes (id, ref_number, invoice_id, client_id, created_by, date, delivered_by, received_by, status, notes, created_at) VALUES
(1, 'PNT-DN-2025-001', 1,  1,  3, '2025-10-20', 'Eric Nshimiyimana',   'Emmanuel Nsengimana', 'delivered', 'Lobby signage materials delivered and verified on-site',    '2025-10-20 14:00:00'),
(2, 'PNT-DN-2025-002', 2,  2,  8, '2025-10-16', 'Alice Kayitesi',      'Diane Karenzi',       'delivered', 'Summit materials delivered to RDB conference hall',         '2025-10-16 10:00:00'),
(3, 'PNT-DN-2025-003', 3,  4,  3, '2025-10-30', 'Eric Nshimiyimana',   'Sandra Iradukunda',   'delivered', 'T-shirts and flyers delivered to MTN head office',         '2025-10-30 11:00:00'),
(4, 'PNT-DN-2025-004', 5,  6,  8, '2025-11-12', 'Alice Kayitesi',      'Pacifique Niyigena',  'delivered', 'Flash drive with social media content files',              '2025-11-12 15:00:00'),
(5, 'PNT-DN-2025-005', 7,  8,  3, '2025-12-05', 'Eric Nshimiyimana',   'Felix Hakizimana',    'delivered', 'Label design files and printed samples',                   '2025-12-05 10:00:00'),
(6, 'PNT-DN-2025-006', 8, 10,  8, '2025-12-18', 'Alice Kayitesi',      'Robert Mugabo',       'delivered', 'Graduation banners and posters delivered to school',       '2025-12-18 09:00:00'),
(7, 'PNT-DN-2025-007', 9,  1,  3, '2025-12-28', 'Eric Nshimiyimana',   'Emmanuel Nsengimana', 'delivered', 'Signage system — phase 1 delivery and installation',       '2025-12-28 14:00:00'),
(8, 'PNT-DN-2026-008', 10, 4,  8, '2026-01-20', 'Alice Kayitesi',      'Sandra Iradukunda',   'delivered', 'Kwita Izina backdrop and banners — venue delivery',        '2026-01-20 10:00:00');

-- Delivery note items
INSERT INTO delivery_note_items (delivery_note_id, description, qty, unit, notes) VALUES
(1, 'Vinyl banners — lobby entrance',          30, 'sqm',    'Installed on-site'),
(1, 'Event backdrop — reception',              10, 'sqm',    'Installed on-site'),
(2, 'Event backdrops',                         20, 'sqm',    NULL),
(2, 'A5 Flyers',                             2000, 'piece',  '2 boxes of 1000'),
(2, 'A4 Tri-fold brochures',                  500, 'piece',  '1 box'),
(2, 'Vinyl banners',                           24, 'sqm',    NULL),
(2, 'A1 Posters',                              30, 'piece',  'In poster tubes'),
(3, 'Branded T-Shirts',                        50, 'piece',  '10 x S, 15 x M, 15 x L, 10 x XL'),
(3, 'A5 Flyers',                             1000, 'piece',  NULL),
(3, 'Vinyl banners',                            4, 'sqm',    NULL),
(4, 'Social media content files',               1, 'USB',    '3 months of content on flash drive'),
(5, 'Label design files + print samples',       1, 'package',NULL),
(6, 'Vinyl banners',                            6, 'sqm',    NULL),
(6, 'A1 Posters',                              10, 'piece',  NULL),
(6, 'A5 Flyers',                              500, 'piece',  NULL),
(7, 'Building signage — vinyl panels',         40, 'sqm',    'Phase 1 installation'),
(8, 'Event backdrops',                         30, 'sqm',    'Venue: Kigali Convention Centre'),
(8, 'Vinyl banners',                           20, 'sqm',    NULL),
(8, 'A1 Posters',                              10, 'piece',  NULL);

-- =============================================
-- 10. PURCHASE ORDERS (8)
-- =============================================
INSERT INTO purchase_orders (id, ref_number, supplier_id, created_by, date, expected_date, subtotal, tax_amount, total, status, notes, created_at) VALUES
(1, 'PNT-PO-2025-001', 1, 5, '2025-10-01', '2025-10-07',  450000.00,  81000.00,  531000.00, 'received',  'A4 and A3 paper restock for Q4',                     '2025-10-01 08:00:00'),
(2, 'PNT-PO-2025-002', 2, 5, '2025-10-15', '2025-10-22',  540000.00,  97200.00,  637200.00, 'received',  'Ink cartridge replenishment — all colours',           '2025-10-15 09:00:00'),
(3, 'PNT-PO-2025-003', 7, 5, '2025-11-01', '2025-11-08',  360000.00,  64800.00,  424800.00, 'received',  'Vinyl roll and lamination film for large format jobs', '2025-11-01 08:00:00'),
(4, 'PNT-PO-2025-004', 4, 5, '2025-12-01', '2025-12-10',  270000.00,  48600.00,  318600.00, 'received',  'Business card stock and binding covers',              '2025-12-01 09:00:00'),
(5, 'PNT-PO-2026-005', 1, 5, '2026-01-10', '2026-01-17',  360000.00,  64800.00,  424800.00, 'received',  'Paper stock replenishment — January',                 '2026-01-10 08:00:00'),
(6, 'PNT-PO-2026-006', 3, 5, '2026-02-01', '2026-02-08',  280000.00,  50400.00,  330400.00, 'received',  'Canvas rolls for gallery print jobs',                 '2026-02-01 09:00:00'),
(7, 'PNT-PO-2026-007', 2, 5, '2026-03-05', '2026-03-12',  455000.00,  81900.00,  536900.00, 'partial',   'Ink and toner — partial delivery pending black toner','2026-03-05 08:00:00'),
(8, 'PNT-PO-2026-008', 5, 5, '2026-03-20', '2026-03-30',  600000.00, 108000.00,  708000.00, 'sent',      'Large format supplies for Rwanda Air campaign',       '2026-03-20 09:00:00');

-- PO Items
INSERT INTO po_items (po_id, material_id, description, qty, unit, unit_price, total) VALUES
-- PO-001
(1, 1,  'A4 Paper (80gsm)',              50, 'ream',       4500.00, 225000.00),
(1, 2,  'A3 Paper (80gsm)',              20, 'ream',       8500.00, 170000.00),
(1, 12, 'Binding Covers (assorted)',      6, 'pack',       8500.00,  51000.00),
(1, NULL,'Packaging & handling',           1, 'lot',        4000.00,   4000.00),
-- PO-002
(2, 3,  'Printing Ink - Cyan',            4, 'cartridge', 45000.00, 180000.00),
(2, 4,  'Printing Ink - Magenta',         4, 'cartridge', 45000.00, 180000.00),
(2, 5,  'Printing Ink - Yellow',          4, 'cartridge', 45000.00, 180000.00),
-- PO-003
(3, 7,  'Vinyl Banner Roll',             20, 'meter',     12000.00, 240000.00),
(3, 8,  'Lamination Film',                2, 'roll',      35000.00,  70000.00),
(3, NULL,'Transport fee',                  1, 'lot',       50000.00,  50000.00),
-- PO-004
(4, 9,  'Business Card Stock (350gsm)',  10, 'pack of 500',18000.00,180000.00),
(4, 12, 'Binding Covers (clear front)',   10,'pack',       8500.00,  85000.00),
(4, NULL,'Delivery fee',                   1, 'lot',       5000.00,   5000.00),
-- PO-005
(5, 1,  'A4 Paper (80gsm)',              60, 'ream',       4500.00, 270000.00),
(5, 2,  'A3 Paper (80gsm)',              10, 'ream',       8500.00,  85000.00),
(5, NULL,'Packaging & handling',           1, 'lot',        5000.00,   5000.00),
-- PO-006
(6, 11, 'Canvas Roll (premium)',         10, 'meter',     28000.00, 280000.00),
-- PO-007
(7, 3,  'Printing Ink - Cyan',            3, 'cartridge', 45000.00, 135000.00),
(7, 4,  'Printing Ink - Magenta',         3, 'cartridge', 45000.00, 135000.00),
(7, 6,  'Printing Ink - Black',           2, 'cartridge', 42000.00,  84000.00),
(7, 10, 'Toner Cartridge HP (CF258A)',    2, 'cartridge', 65000.00, 130000.00),
-- PO-008
(8, 7,  'Vinyl Banner Roll',             30, 'meter',     12000.00, 360000.00),
(8, 8,  'Lamination Film (wide)',          4, 'roll',      35000.00, 140000.00),
(8, 11, 'Canvas Roll (standard)',          5, 'meter',     28000.00, 140000.00);

-- =============================================
-- 11. CONTRACTS (5 — 2 expiring within 30 days of 2026-03-29)
-- =============================================
INSERT INTO contracts (id, ref_number, title, party_name, party_type, start_date, end_date, value, status, file_path, notes, created_at) VALUES
(1, 'PNT-CTR-2025-001', 'Annual Office Supplies Agreement',          'Rwanda Office Supplies',        'supplier',  '2025-07-01', '2026-06-30', 3600000.00, 'active',        '/contracts/2025/supplier_office_supplies.pdf',  'Annual bulk pricing agreement — 15% discount on catalogue',                   '2025-06-25 09:00:00'),
(2, 'PNT-CTR-2025-002', 'Social Media Retainer — Vision 2050',       'Vision 2050 Media House',       'client',    '2025-11-01', '2026-04-30', 2400000.00, 'active',        '/contracts/2025/client_vision2050_retainer.pdf', '6-month social media content retainer, monthly deliverables',                '2025-10-28 10:00:00'),
(3, 'PNT-CTR-2025-003', 'Printing Services — MTN Rwanda',            'MTN Rwanda',                    'client',    '2025-09-01', '2026-04-15', 5000000.00, 'expiring_soon', '/contracts/2025/client_mtn_printing.pdf',        'Preferred printing vendor — contract expiring, renewal discussion pending',   '2025-08-20 09:00:00'),
(4, 'PNT-CTR-2025-004', 'Ink & Toner Supply Agreement',              'Kigali Ink & Toner Supply',     'supplier',  '2025-10-01', '2026-04-01', 2160000.00, 'expiring_soon', '/contracts/2025/supplier_kigali_ink.pdf',        'Quarterly supply — expires 2026-04-01, need to renegotiate pricing',         '2025-09-25 08:00:00'),
(5, 'PNT-CTR-2026-005', 'Rwanda Air Brand Campaign',                 'Rwanda Air',                    'client',    '2026-01-01', '2026-12-31', 8500000.00, 'active',        '/contracts/2026/client_rwandair_campaign.pdf',   'Year-long branding and print services for route launches',                   '2025-12-20 14:00:00');

-- =============================================
-- 12. STOCK MOVEMENTS (30)
-- =============================================
INSERT INTO stock_movements (id, material_id, type, qty, reference_type, reference_id, notes, created_by, created_at) VALUES
-- October 2025: PO-001 received
(1,  1,  'in',  50, 'purchase_order', 1,    'PO-001: A4 paper restock',                  5, '2025-10-07 09:00:00'),
(2,  2,  'in',  20, 'purchase_order', 1,    'PO-001: A3 paper restock',                  5, '2025-10-07 09:00:00'),
(3,  12, 'in',   6, 'purchase_order', 1,    'PO-001: Binding covers',                    5, '2025-10-07 09:00:00'),
-- October: PO-002 received
(4,  3,  'in',   4, 'purchase_order', 2,    'PO-002: Cyan ink',                          5, '2025-10-22 10:00:00'),
(5,  4,  'in',   4, 'purchase_order', 2,    'PO-002: Magenta ink',                       5, '2025-10-22 10:00:00'),
(6,  5,  'in',   4, 'purchase_order', 2,    'PO-002: Yellow ink',                        5, '2025-10-22 10:00:00'),
-- October: jobs consumed
(7,  1,  'out', 15, 'invoice',        1,    'INV-001: Kigali Heights signage job',       3, '2025-10-18 11:00:00'),
(8,  7,  'out', 30, 'invoice',        1,    'INV-001: Vinyl for lobby banners',          3, '2025-10-18 11:00:00'),
-- November: PO-003 received
(9,  7,  'in',  20, 'purchase_order', 3,    'PO-003: Vinyl roll restock',                5, '2025-11-08 09:00:00'),
(10, 8,  'in',   2, 'purchase_order', 3,    'PO-003: Lamination film',                   5, '2025-11-08 09:00:00'),
-- November: jobs consumed
(11, 1,  'out', 10, 'invoice',        2,    'INV-002: RDB summit printing',              3, '2025-11-10 10:00:00'),
(12, 3,  'out',  2, 'invoice',        2,    'INV-002: Cyan ink usage',                   3, '2025-11-10 10:00:00'),
(13, 4,  'out',  2, 'invoice',        2,    'INV-002: Magenta ink usage',                3, '2025-11-10 10:00:00'),
(14, 5,  'out',  2, 'invoice',        2,    'INV-002: Yellow ink usage',                 3, '2025-11-10 10:00:00'),
(15, 6,  'out',  2, 'invoice',        3,    'INV-003: Black ink — MTN shirts',           3, '2025-11-15 09:00:00'),
-- December: PO-004 received
(16, 9,  'in',  10, 'purchase_order', 4,    'PO-004: Business card stock',               5, '2025-12-10 09:00:00'),
(17, 12, 'in',  10, 'purchase_order', 4,    'PO-004: Binding covers',                    5, '2025-12-10 09:00:00'),
-- December: usage
(18, 9,  'out',  2, 'invoice',        7,    'INV-007: Inyange business cards',           8, '2025-12-02 10:00:00'),
(19, 7,  'out', 40, 'invoice',        9,    'INV-009: Kigali Heights full signage',      3, '2025-12-26 10:00:00'),
(20, 1,  'out', 20, 'invoice',        9,    'INV-009: Paper for proofs & docs',          3, '2025-12-26 11:00:00'),
-- January 2026: PO-005 received
(21, 1,  'in',  60, 'purchase_order', 5,    'PO-005: A4 paper — January restock',        5, '2026-01-17 09:00:00'),
(22, 2,  'in',  10, 'purchase_order', 5,    'PO-005: A3 paper — January restock',        5, '2026-01-17 09:00:00'),
-- January: usage
(23, 7,  'out', 20, 'invoice',       10,    'INV-010: MTN Kwita Izina banners',          8, '2026-01-22 10:00:00'),
-- February: PO-006 received
(24, 11, 'in',  10, 'purchase_order', 6,    'PO-006: Canvas rolls',                      5, '2026-02-08 09:00:00'),
-- February: usage
(25, 1,  'out', 30, 'invoice',       11,    'INV-011: Equity Bank flyer printing',       3, '2026-02-10 10:00:00'),
(26, 3,  'out',  1, 'invoice',       12,    'INV-012: BK Arena job — cyan',              3, '2026-02-18 09:00:00'),
-- March 2026: PO-007 partial
(27, 3,  'in',   3, 'purchase_order', 7,    'PO-007: Cyan ink — partial delivery',       5, '2026-03-12 09:00:00'),
(28, 4,  'in',   3, 'purchase_order', 7,    'PO-007: Magenta ink — partial delivery',    5, '2026-03-12 09:00:00'),
-- March: adjustment
(29, 6,  'adjustment', -1, NULL,      NULL, 'Stock count adjustment — 1 black cartridge defective', 5, '2026-03-15 14:00:00'),
-- March: usage
(30, 1,  'out', 10, 'invoice',       14,    'INV-014: BPR stationery print run',        8, '2026-03-18 10:00:00');

-- =============================================
-- 13. MONTHLY EXPENSES (Oct 2025 — Mar 2026)
-- =============================================
INSERT INTO monthly_expenses (expense_type, description, amount, period_month, period_year, paid, paid_date, notes, created_at) VALUES
-- October 2025
('rent',         'Office rent — KG 11 Ave, Gasabo',                    850000.00, 10, 2025, 1, '2025-10-01', 'Paid via BK standing order',          '2025-10-01 08:00:00'),
('salaries',     'Staff salaries — 8 employees',                      4800000.00, 10, 2025, 1, '2025-10-28', NULL,                                  '2025-10-28 09:00:00'),
('lunch',        'Staff lunch allowance (22 days x 8 staff x 3000)',   528000.00, 10, 2025, 1, '2025-10-28', NULL,                                  '2025-10-28 09:00:00'),
('electricity',  'WASAC electricity bill — October',                   145000.00, 10, 2025, 1, '2025-10-20', 'Meter 4402-KG11',                     '2025-10-20 10:00:00'),
('freelancers',  'Freelance photographer — RDB summit',                150000.00, 10, 2025, 1, '2025-10-22', 'Emmanuel Hirwa',                      '2025-10-22 11:00:00'),
-- November 2025
('rent',         'Office rent — KG 11 Ave, Gasabo',                    850000.00, 11, 2025, 1, '2025-11-01', NULL,                                  '2025-11-01 08:00:00'),
('salaries',     'Staff salaries — 8 employees',                      4800000.00, 11, 2025, 1, '2025-11-28', NULL,                                  '2025-11-28 09:00:00'),
('lunch',        'Staff lunch allowance (21 days x 8 staff x 3000)',   504000.00, 11, 2025, 1, '2025-11-28', NULL,                                  '2025-11-28 09:00:00'),
('electricity',  'WASAC electricity bill — November',                  162000.00, 11, 2025, 1, '2025-11-22', 'Higher usage — large format printer',  '2025-11-22 10:00:00'),
('other',        'Internet — MTN Business fibre',                       85000.00, 11, 2025, 1, '2025-11-05', '50Mbps plan',                         '2025-11-05 09:00:00'),
-- December 2025
('rent',         'Office rent — KG 11 Ave, Gasabo',                    850000.00, 12, 2025, 1, '2025-12-01', NULL,                                  '2025-12-01 08:00:00'),
('salaries',     'Staff salaries — 8 employees + bonuses',            5600000.00, 12, 2025, 1, '2025-12-24', 'Year-end bonuses included',           '2025-12-24 09:00:00'),
('lunch',        'Staff lunch allowance (20 days x 8 staff x 3000)',   480000.00, 12, 2025, 1, '2025-12-24', 'Fewer working days — holidays',       '2025-12-24 09:00:00'),
('electricity',  'WASAC electricity bill — December',                  138000.00, 12, 2025, 1, '2025-12-20', NULL,                                  '2025-12-20 10:00:00'),
('freelancers',  'Freelance videographer — year-end recap',            200000.00, 12, 2025, 1, '2025-12-18', 'Jean-Paul Ishimwe',                   '2025-12-18 11:00:00'),
('other',        'Internet — MTN Business fibre',                       85000.00, 12, 2025, 1, '2025-12-05', NULL,                                  '2025-12-05 09:00:00'),
-- January 2026
('rent',         'Office rent — KG 11 Ave, Gasabo',                    850000.00,  1, 2026, 1, '2026-01-02', NULL,                                  '2026-01-02 08:00:00'),
('salaries',     'Staff salaries — 8 employees',                      4800000.00,  1, 2026, 1, '2026-01-28', NULL,                                  '2026-01-28 09:00:00'),
('lunch',        'Staff lunch allowance (22 days x 8 staff x 3000)',   528000.00,  1, 2026, 1, '2026-01-28', NULL,                                  '2026-01-28 09:00:00'),
('electricity',  'WASAC electricity bill — January',                   155000.00,  1, 2026, 1, '2026-01-22', NULL,                                  '2026-01-22 10:00:00'),
('other',        'Internet — MTN Business fibre',                       85000.00,  1, 2026, 1, '2026-01-05', NULL,                                  '2026-01-05 09:00:00'),
-- February 2026
('rent',         'Office rent — KG 11 Ave, Gasabo',                    850000.00,  2, 2026, 1, '2026-02-01', NULL,                                  '2026-02-01 08:00:00'),
('salaries',     'Staff salaries — 8 employees',                      4800000.00,  2, 2026, 1, '2026-02-27', NULL,                                  '2026-02-27 09:00:00'),
('lunch',        'Staff lunch allowance (20 days x 8 staff x 3000)',   480000.00,  2, 2026, 1, '2026-02-27', NULL,                                  '2026-02-27 09:00:00'),
('electricity',  'WASAC electricity bill — February',                  148000.00,  2, 2026, 1, '2026-02-20', NULL,                                  '2026-02-20 10:00:00'),
('freelancers',  'Freelance illustrator — Equity Bank campaign',       180000.00,  2, 2026, 1, '2026-02-12', 'Aime Ndayisaba',                      '2026-02-12 11:00:00'),
('other',        'Internet — MTN Business fibre',                       85000.00,  2, 2026, 1, '2026-02-05', NULL,                                  '2026-02-05 09:00:00'),
-- March 2026
('rent',         'Office rent — KG 11 Ave, Gasabo',                    850000.00,  3, 2026, 1, '2026-03-01', NULL,                                  '2026-03-01 08:00:00'),
('salaries',     'Staff salaries — 8 employees',                      4800000.00,  3, 2026, 0,  NULL,        'Pending — end of month',              '2026-03-01 09:00:00'),
('lunch',        'Staff lunch allowance (22 days x 8 staff x 3000)',   528000.00,  3, 2026, 0,  NULL,        'Pending',                             '2026-03-01 09:00:00'),
('electricity',  'WASAC electricity bill — March',                     160000.00,  3, 2026, 0,  NULL,        'Bill received, pending payment',       '2026-03-22 10:00:00'),
('other',        'Internet — MTN Business fibre',                       85000.00,  3, 2026, 1, '2026-03-05', NULL,                                  '2026-03-05 09:00:00');

-- =============================================
-- 14. PETTY CASH (10 records)
-- =============================================
INSERT INTO petty_cash (id, ref_number, requested_by, approved_by, date, amount, purpose, category, status, receipt_ref, created_at) VALUES
(1,  'PNT-PC-2025-001', 3, 1, '2025-10-08',  25000.00, 'Taxi fare for signage delivery to Kigali Heights',         'transport',      'disbursed', 'MOTO-20251008',    '2025-10-08 08:00:00'),
(2,  'PNT-PC-2025-002', 8, 1, '2025-10-16',  15000.00, 'Binding supplies from Kimironko market',                    'office_supplies', 'disbursed', 'KIM-MKT-20251016', '2025-10-16 09:00:00'),
(3,  'PNT-PC-2025-003', 7, 2, '2025-11-05',  45000.00, 'Photography memory card (64GB) for RDB shoot',              'equipment',       'disbursed', 'SIMBA-20251105',   '2025-11-05 10:00:00'),
(4,  'PNT-PC-2025-004', 3, 1, '2025-11-20',  30000.00, 'Fuel for delivery van — MTN Kwita Izina materials',         'transport',       'disbursed', 'SP-FUEL-20251120', '2025-11-20 08:00:00'),
(5,  'PNT-PC-2025-005', 6, 2, '2025-12-10',  18000.00, 'Colour swatches and paper samples from Kigali Ink',         'office_supplies', 'disbursed', 'KI-20251210',      '2025-12-10 11:00:00'),
(6,  'PNT-PC-2026-006', 3, 1, '2026-01-12',  35000.00, 'Taxi fare for delivery to MTN head office',                 'transport',       'disbursed', 'MOTO-20260112',    '2026-01-12 08:00:00'),
(7,  'PNT-PC-2026-007', 8, 2, '2026-02-03',  22000.00, 'Stationery for office (pens, staplers, tape)',              'office_supplies', 'disbursed', 'STAT-20260203',    '2026-02-03 09:00:00'),
(8,  'PNT-PC-2026-008', 7, 1, '2026-02-20',  50000.00, 'External hard drive for video project backups',             'equipment',       'disbursed', 'SIMBA-20260220',   '2026-02-20 10:00:00'),
(9,  'PNT-PC-2026-009', 6, NULL,'2026-03-15', 40000.00, 'Pantone colour guide — 2026 edition',                      'equipment',       'approved',  NULL,                '2026-03-15 09:00:00'),
(10, 'PNT-PC-2026-010', 3, NULL,'2026-03-25', 28000.00, 'Fuel for delivery van — Rwanda Air materials',             'transport',       'pending',   NULL,                '2026-03-25 08:00:00');

-- =============================================
-- 15. SYSTEM SETTINGS
-- =============================================
INSERT INTO system_settings (key_name, value) VALUES
('company_name',      'Pentti Design & Print Ltd'),
('company_address',   'KG 11 Ave, Gasabo District, Kigali, Rwanda'),
('company_phone',     '+250 788 123 456'),
('company_email',     'info@pentti.rw'),
('company_tin',       '102984567'),
('currency',          'RWF'),
('tax_rate',          '18'),
('invoice_prefix',    'PNT-INV'),
('quotation_prefix',  'PNT-QT'),
('po_prefix',         'PNT-PO'),
('receipt_prefix',    'PNT-RCT'),
('dn_prefix',         'PNT-DN'),
('footer_text',       'Thank you for your business. Payment terms: 30 days net.');

SET FOREIGN_KEY_CHECKS = 1;
