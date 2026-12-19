
CREATE DATABASE IF NOT EXISTS chess_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE chess_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS comments, saved_games, tournament_results, tournaments,
    club_members, clubs, games, openings, rating_history, players, password_resets, users;
SET FOREIGN_KEY_CHECKS = 1;


CREATE TABLE users (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username         VARCHAR(30)  NOT NULL UNIQUE,
    email            VARCHAR(120) NOT NULL UNIQUE,
    password_hash    VARCHAR(255) NOT NULL,
    role             ENUM('user', 'moderator', 'admin') NOT NULL DEFAULT 'user',
    lichess_username VARCHAR(40)  NULL,
    chesscom_username VARCHAR(40) NULL,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


CREATE TABLE password_resets (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    token_hash CHAR(64)     NOT NULL UNIQUE,
    expires_at DATETIME     NOT NULL,
    used_at    DATETIME     NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_resets_expires (expires_at)
) ENGINE=InnoDB;


CREATE TABLE players (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    platform       ENUM('lichess', 'chesscom') NOT NULL DEFAULT 'lichess',
    external_id    VARCHAR(40)  NOT NULL,
    username       VARCHAR(40)  NOT NULL,
    title          VARCHAR(10)  NULL,
    country        VARCHAR(5)   NULL,
    rating_bullet  SMALLINT UNSIGNED NULL,
    rating_blitz   SMALLINT UNSIGNED NULL,
    rating_rapid   SMALLINT UNSIGNED NULL,
    rating_classical SMALLINT UNSIGNED NULL,
    games_total    INT UNSIGNED NOT NULL DEFAULT 0,
    wins           INT UNSIGNED NOT NULL DEFAULT 0,
    draws          INT UNSIGNED NOT NULL DEFAULT 0,
    losses         INT UNSIGNED NOT NULL DEFAULT 0,
    user_id        INT UNSIGNED NULL,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_player_platform (platform, external_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_players_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rating_history (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id   INT UNSIGNED NOT NULL,
    speed       ENUM('bullet', 'blitz', 'rapid', 'classical') NOT NULL,
    recorded_on DATE NOT NULL,
    rating      SMALLINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_rating_point (player_id, speed, recorded_on),
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    INDEX idx_rating_player (player_id, recorded_on)
) ENGINE=InnoDB;

CREATE TABLE openings (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    eco         VARCHAR(4)   NOT NULL,
    name        VARCHAR(150) NOT NULL,
    moves       VARCHAR(255) NULL,
    description TEXT         NULL,
    UNIQUE KEY uq_opening (eco, name),
    INDEX idx_openings_eco (eco)
) ENGINE=InnoDB;


CREATE TABLE games (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    platform        ENUM('lichess', 'chesscom') NOT NULL DEFAULT 'lichess',
    external_id     VARCHAR(40)  NOT NULL,
    white_player_id INT UNSIGNED NOT NULL,
    black_player_id INT UNSIGNED NOT NULL,
    result          ENUM('1-0', '0-1', '1/2-1/2') NOT NULL,
    speed           ENUM('bullet', 'blitz', 'rapid', 'classical', 'other') NOT NULL DEFAULT 'other',
    clock_initial   INT UNSIGNED NULL COMMENT 'початковий час, сек',
    clock_increment INT UNSIGNED NULL COMMENT 'приріст за хід, сек',
    white_time_left INT UNSIGNED NULL COMMENT 'залишок часу білих у кінці, сек',
    black_time_left INT UNSIGNED NULL COMMENT 'залишок часу чорних у кінці, сек',
    white_rating    SMALLINT UNSIGNED NULL,
    black_rating    SMALLINT UNSIGNED NULL,
    opening_id      INT UNSIGNED NULL,
    opening_name    VARCHAR(150) NULL,
    eco             VARCHAR(4)   NULL,
    moves           TEXT         NOT NULL COMMENT 'ходи в SAN через пробіл',
    termination     VARCHAR(30)  NULL,
    played_at       DATETIME     NOT NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_game_platform (platform, external_id),
    FOREIGN KEY (white_player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (black_player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (opening_id) REFERENCES openings(id) ON DELETE SET NULL,
    INDEX idx_games_played (played_at),
    INDEX idx_games_speed (speed),
    INDEX idx_games_eco (eco)
) ENGINE=InnoDB;


CREATE TABLE clubs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL UNIQUE,
    description TEXT         NULL,
    owner_id    INT UNSIGNED NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE club_members (
    club_id   INT UNSIGNED NOT NULL,
    user_id   INT UNSIGNED NOT NULL,
    joined_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (club_id, user_id),
    FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE tournaments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    club_id    INT UNSIGNED NOT NULL,
    name       VARCHAR(100) NOT NULL,
    start_date DATE         NOT NULL,
    status     ENUM('planned', 'ongoing', 'finished') NOT NULL DEFAULT 'planned',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tournament_results (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tournament_id  INT UNSIGNED NOT NULL,
    user_id        INT UNSIGNED NOT NULL,
    games_played   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    points         DECIMAL(4,1) NOT NULL DEFAULT 0,
    place          SMALLINT UNSIGNED NULL,
    UNIQUE KEY uq_tournament_user (tournament_id, user_id),
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE saved_games (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    game_id    INT UNSIGNED NOT NULL,
    note       TEXT         NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_saved (user_id, game_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE comments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    body       VARCHAR(1000) NOT NULL,
    status     ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_comments_game (game_id, status)
) ENGINE=InnoDB;