-- database/sirms_seed.sql — Synthetic seed data only.
INSERT INTO programmes (programme_code, programme_name)
VALUES ('DIT', 'Information Technology (demo)'),
       ('DPA', 'Public Administration (demo)');

INSERT INTO cohorts (programme_id, cohort_code, intake_year, start_date)
VALUES (1, 'DIT-2023', 2023, '2023-02-01'),
       (2, 'DPA-2024', 2024, '2024-02-01'),
       (1, 'DIT-2026', 2026, '2026-02-01');

-- 25 students (T001-T025), so paging shows 3 pages of 10
INSERT INTO students (student_number, full_name, email, mobile, year_of_completion, no_direct_contact)
VALUES
  ('T001', 'Pema Choden', NULL, '17000001', 2024, 0),
  ('T002', 'Karma Wangdi', NULL, '17000002', 2024, 0),
  ('T003', 'Sonam Dema', 't003@example.com', '0017000003', 2026, 0),
  ('T004', 'Tashi Dorji', NULL, '17000004', 2025, 0),
  ('T005', 'Kinley Wangmo', NULL, '17000005', 2025, 0),
  ('T006', 'Dechen Zangmo', 't006@example.com', NULL, 2024, 0),
  ('T007', 'Sangay Lhamo', NULL, NULL, 2023, 1),
  ('T008', 'Tandin Penjor', NULL, '17000008', 2025, 0),
  ('T009', 'Yeshi Pelden', 't009@example.com', NULL, 2026, 0),
  ('T010', 'Chimi Dolkar', NULL, '17000010', 2024, 0),
  ('T011', 'Nidup Tshering', NULL, '17000011', 2025, 0),
  ('T012', 'Phuntsho Yangzom', 't012@example.com', NULL, 2024, 0),
  ('T013', 'Kezang Choki', NULL, '17000013', 2025, 0),
  ('T014', 'Rinzin Norbu', NULL, NULL, 2023, 1),
  ('T015', 'Dawa Lhaden', 't015@example.com', NULL, 2026, 0),
  ('T016', 'Tshewang Rigzin', NULL, '17000016', 2025, 0),
  ('T017', 'Lhamo Pelmo', NULL, '17000017', 2024, 0),
  ('T018', 'Namgay Dorji', 't018@example.com', NULL, 2025, 0),
  ('T019', 'Sherab Gyeltshen', NULL, '17000019', 2024, 0),
  ('T020', 'Thinley Om', NULL, '17000020', 2026, 0),
  ('T021', 'Kuenzang Tobgay', NULL, NULL, 2023, 1),
  ('T022', 'Pelden Wangdi', NULL, '17000022', 2025, 0),
  ('T023', 'Choki Yangchen', NULL, '17000023', 2024, 0),
  ('T024', 'Tenzin Dendup', 't024@example.com', NULL, 2026, 0),
  ('T025', 'Ngawang Choden', NULL, '17000025', 2025, 0);

INSERT INTO enrolments (student_id, cohort_id, status, completion_date)
VALUES (1, 1, 'Completed', '2024-12-15'),
       (1, 2, 'Completed', '2025-11-30'),
       (2, 1, 'Completed', '2024-12-15'),
       (3, 3, 'Active', NULL);
