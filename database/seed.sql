
USE chess_system;


INSERT INTO openings (eco, name, moves, description) VALUES
('A04', 'Reti Opening', '1. Nf3', 'Гіпермодерний дебют: центр контролюється фігурами, а не пішаками.'),
('A10', 'English Opening', '1. c4', 'Фланговий дебют, часто переходить у структури ферзевого гамбіту.'),
('A40', 'Queen''s Pawn Game', '1. d4', 'Початок закритих дебютів, найпопулярніший після 1. e4.'),
('A45', 'Indian Defense', '1. d4 Nf6', 'Чорні відкладають вибір структури центру.'),
('A80', 'Dutch Defense', '1. d4 f5', 'Агресивна захисна система, чорні боряться за поле e4.'),
('B00', 'King''s Pawn Opening', '1. e4', 'Класичний початок відкритих і напіввідкритих дебютів.'),
('B01', 'Scandinavian Defense', '1. e4 d5', 'Чорні одразу атакують центр білих.'),
('B06', 'Modern Defense', '1. e4 g6', 'Гіпермодерний захист із фіанкетто слона.'),
('B10', 'Caro-Kann Defense', '1. e4 c6', 'Надійний захист із міцною пішаковою структурою.'),
('B12', 'Caro-Kann Defense: Advance Variation', '1. e4 c6 2. d4 d5 3. e5', 'Білі займають простір, чорні грають проти центру.'),
('B20', 'Sicilian Defense', '1. e4 c5', 'Найпопулярніша відповідь на 1. e4, гра на виграш за чорних.'),
('B23', 'Sicilian Defense: Closed', '1. e4 c5 2. Nc3', 'Спокійніша схема білих без раннього d4.'),
('B30', 'Sicilian Defense: Old Sicilian', '1. e4 c5 2. Nf3 Nc6', 'Класичний розвиток коня на c6.'),
('B90', 'Sicilian Defense: Najdorf Variation', '1. e4 c5 2. Nf3 d6 3. d4 cxd4 4. Nxd4 Nf6 5. Nc3 a6', 'Один із найгостріших і найвивченіших варіантів.'),
('C00', 'French Defense', '1. e4 e6', 'Міцна, але трохи пасивна структура, контргра по фішці c5.'),
('C20', 'King''s Pawn Game', '1. e4 e5', 'Початок відкритих дебютів.'),
('C23', 'Bishop''s Opening', '1. e4 e5 2. Bc4', 'Ранній вихід слона на активну діагональ.'),
('C30', 'King''s Gambit', '1. e4 e5 2. f4', 'Романтичний гамбіт із жертвою пішака заради атаки.'),
('C41', 'Philidor Defense', '1. e4 e5 2. Nf3 d6', 'Міцний, але пасивний захист.'),
('C42', 'Petrov''s Defense', '1. e4 e5 2. Nf3 Nf6', 'Симетрична відповідь, дуже надійна.'),
('C44', 'Scotch Game', '1. e4 e5 2. Nf3 Nc6 3. d4', 'Білі одразу відкривають центр.'),
('C50', 'Italian Game', '1. e4 e5 2. Nf3 Nc6 3. Bc4', 'Класичний дебют, слон націлений на f7.'),
('C55', 'Two Knights Defense', '1. e4 e5 2. Nf3 Nc6 3. Bc4 Nf6', 'Гостра відповідь, чорні контратакують.'),
('C60', 'Ruy Lopez', '1. e4 e5 2. Nf3 Nc6 3. Bb5', 'Іспанська партія, один із найстаріших і найглибших дебютів.'),
('C65', 'Ruy Lopez: Berlin Defense', '1. e4 e5 2. Nf3 Nc6 3. Bb5 Nf6', 'Дуже міцний захист, веде до раннього ендшпілю.'),
('C70', 'Ruy Lopez: Morphy Defense', '1. e4 e5 2. Nf3 Nc6 3. Bb5 a6', 'Основна відповідь на іспанську партію.'),
('D00', 'Queen''s Pawn Game: Symmetrical', '1. d4 d5', 'Симетричний початок закритих дебютів.'),
('D06', 'Queen''s Gambit', '1. d4 d5 2. c4', 'Білі пропонують пішак за контроль над центром.'),
('D10', 'Slav Defense', '1. d4 d5 2. c4 c6', 'Міцний захист із підтримкою пішака d5.'),
('D30', 'Queen''s Gambit Declined', '1. d4 d5 2. c4 e6', 'Класична відмова від гамбіту.'),
('D80', 'Grunfeld Defense', '1. d4 Nf6 2. c4 g6 3. Nc3 d5', 'Чорні дозволяють білим великий центр і атакують його.'),
('E00', 'Catalan Opening', '1. d4 Nf6 2. c4 e6 3. g3', 'Фіанкетто слона білих тисне на ферзевий фланг.'),
('E20', 'Nimzo-Indian Defense', '1. d4 Nf6 2. c4 e6 3. Nc3 Bb4', 'Чорні зв''язують коня c3, тиснуть на центр.'),
('E60', 'King''s Indian Defense', '1. d4 Nf6 2. c4 g6', 'Динамічний захист із контратакою на королівському фланзі.');


INSERT INTO users (username, email, password_hash, role, lichess_username) VALUES
('admin',     'admin@chess.test',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',     NULL),
('moderator', 'moderator@chess.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', NULL),
('demo',      'demo@chess.test',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',      'knight_fork');


INSERT INTO players (external_id, username, title, country, rating_bullet, rating_blitz, rating_rapid, rating_classical, games_total, wins, draws, losses, user_id) VALUES
('knight_fork', 'knight_fork', NULL, 'UA', 1650, 1720, 1780, NULL, 420, 215, 40, 165, 3),
('pawn_storm',  'pawn_storm',  NULL, 'PL', 1580, 1690, 1740, 1800, 380, 170, 45, 165, NULL),
('rook_lift',   'rook_lift',   'FM', 'DE', 2050, 2180, 2210, 2250, 910, 520, 90, 300, NULL),
('bishop_pair', 'bishop_pair', NULL, 'US', 1450, 1510, 1570, NULL, 260, 120, 25, 115, NULL),
('queen_side',  'queen_side',  NULL, 'GB', 1820, 1900, 1950, 2000, 640, 330, 60, 250, NULL),
('endgame_fox', 'endgame_fox', 'CM', 'FR', 1950, 2040, 2100, 2120, 780, 410, 95, 275, NULL);


INSERT INTO games (external_id, white_player_id, black_player_id, result, speed, clock_initial, clock_increment,
                   white_time_left, black_time_left, white_rating, black_rating,
                   opening_id, opening_name, eco, moves, termination, played_at) VALUES
('test0001', 1, 2, '1-0', 'rapid', 600, 0, 214, 38, 1780, 1740,
 (SELECT id FROM openings WHERE eco = 'C60' LIMIT 1), 'Ruy Lopez', 'C60',
 'e4 e5 Nf3 Nc6 Bb5 a6 Ba4 Nf6 O-O Be7 Re1 b5 Bb3 d6 c3 O-O h3 Nb8 d4 Nbd7',
 'resign', '2026-11-02 18:10:00'),

('test0002', 3, 5, '1/2-1/2', 'classical', 1800, 30, 640, 585, 2250, 2000,
 (SELECT id FROM openings WHERE eco = 'B90' LIMIT 1), 'Sicilian Defense: Najdorf Variation', 'B90',
 'e4 c5 Nf3 d6 d4 cxd4 Nxd4 Nf6 Nc3 a6 Be3 e5 Nb3 Be6 f3 Be7 Qd2 O-O O-O-O Nbd7',
 'draw', '2026-11-05 20:30:00'),

('test0003', 6, 4, '1-0', 'blitz', 300, 3, 95, 12, 2040, 1510,
 (SELECT id FROM openings WHERE eco = 'D30' LIMIT 1), 'Queen''s Gambit Declined', 'D30',
 'd4 d5 c4 e6 Nc3 Nf6 Bg5 Be7 e3 O-O Nf3 h6 Bh4 b6 cxd5 Nxd5 Bxe7 Qxe7 Nxd5 exd5',
 'resign', '2026-11-08 19:45:00'),

('test0004', 2, 1, '0-1', 'blitz', 180, 2, 20, 61, 1690, 1720,
 (SELECT id FROM openings WHERE eco = 'C00' LIMIT 1), 'French Defense', 'C00',
 'e4 e6 d4 d5 Nc3 Nf6 Bg5 Be7 e5 Nfd7 Bxe7 Qxe7 f4 O-O Nf3 c5 Qd2 Nc6',
 'outoftime', '2026-11-10 21:05:00'),

('test0005', 5, 3, '0-1', 'rapid', 900, 10, 310, 405, 1950, 2210,
 (SELECT id FROM openings WHERE eco = 'B10' LIMIT 1), 'Caro-Kann Defense', 'B10',
 'e4 c6 d4 d5 Nc3 dxe4 Nxe4 Bf5 Ng3 Bg6 h4 h6 Nf3 Nd7 h5 Bh7 Bd3 Bxd3 Qxd3 e6',
 'resign', '2026-11-14 17:20:00'),

('test0006', 4, 6, '0-1', 'bullet', 60, 0, 4, 15, 1450, 1950,
 (SELECT id FROM openings WHERE eco = 'E60' LIMIT 1), 'King''s Indian Defense', 'E60',
 'd4 Nf6 c4 g6 Nc3 Bg7 e4 d6 Nf3 O-O Be2 e5 O-O Nc6 d5 Ne7',
 'outoftime', '2026-11-18 22:40:00'),

('test0007', 3, 6, '1-0', 'classical', 1800, 30, 900, 120, 2250, 2120,
 (SELECT id FROM openings WHERE eco = 'E00' LIMIT 1), 'Catalan Opening', 'E00',
 'd4 Nf6 c4 e6 g3 d5 Bg2 Be7 Nf3 O-O O-O dxc4 Qc2 a6',
 'resign', '2026-11-22 16:00:00'),

('test0008', 1, 5, '0-1', 'rapid', 600, 5, 45, 280, 1780, 1950,
 (SELECT id FROM openings WHERE eco = 'C44' LIMIT 1), 'Scotch Game', 'C44',
 'e4 e5 Nf3 Nc6 d4 exd4 Nxd4 Nf6 Nxc6 bxc6 e5 Qe7 Qe2 Nd5 c4 Ba6',
 'resign', '2026-11-27 19:15:00');


INSERT INTO clubs (name, description, owner_id) VALUES
('Львівський шаховий клуб', 'Тестовий клуб для демонстрації системи.', 3);

INSERT INTO club_members (club_id, user_id) VALUES (1, 3), (1, 2);

INSERT INTO tournaments (club_id, name, start_date, status, created_by) VALUES
(1, 'Зимовий бліц 2026', '2026-12-15', 'planned', 3);


INSERT INTO saved_games (user_id, game_id, note) VALUES
(3, 1, 'Перевірити варіант 9...Nb8 у системі Чигоріна.');

INSERT INTO comments (game_id, user_id, body, status) VALUES
(1, 3, 'Класична позиція з іспанської партії, чорні грають у дусі Чигоріна.', 'visible');