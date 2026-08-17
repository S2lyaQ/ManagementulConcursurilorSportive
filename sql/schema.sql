-- Schema bazei de date pentru Arena — Managementul concursurilor sportive.
-- Rulare: mysql -u root concursuri < sql/schema.sql (dupa CREATE DATABASE).

CREATE DATABASE IF NOT EXISTS concursuri CHARACTER SET utf8mb4 COLLATE utf8mb4_romanian_ci;
USE concursuri;

DROP TABLE IF EXISTS email_log, vizite, mesaje_contact, rezultate, inscrieri, probe, competitii, sporturi, users;

CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nume          VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    parola_hash   VARCHAR(255) NOT NULL,
    rol           ENUM('sportiv', 'organizator', 'admin') NOT NULL DEFAULT 'sportiv',
    club          VARCHAR(100) NULL,
    data_nasterii DATE NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE sporturi (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nume      VARCHAR(100) NOT NULL UNIQUE,
    descriere TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE competitii (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    sport_id           INT NOT NULL,
    organizator_id     INT NOT NULL,
    nume               VARCHAR(190) NOT NULL,
    descriere          TEXT NULL,
    locatie            VARCHAR(190) NOT NULL,
    data_start         DATE NOT NULL,
    data_sfarsit       DATE NOT NULL,
    deadline_inscriere DATE NOT NULL,
    status             ENUM('draft', 'deschisa', 'in_desfasurare', 'incheiata') NOT NULL DEFAULT 'draft',
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sport_id) REFERENCES sporturi(id),
    FOREIGN KEY (organizator_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE probe (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    competitie_id  INT NOT NULL,
    nume           VARCHAR(190) NOT NULL,
    categorie      VARCHAR(100) NULL,      -- ex. "Seniori M", "Junioare U18"
    data_ora       DATETIME NOT NULL,
    capacitate_max INT NOT NULL DEFAULT 50,
    FOREIGN KEY (competitie_id) REFERENCES competitii(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE inscrieri (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    proba_id        INT NOT NULL,
    sportiv_id      INT NOT NULL,
    status          ENUM('in_asteptare', 'aprobata', 'respinsa') NOT NULL DEFAULT 'in_asteptare',
    data_inscriere  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unic_proba_sportiv (proba_id, sportiv_id),
    FOREIGN KEY (proba_id) REFERENCES probe(id) ON DELETE CASCADE,
    FOREIGN KEY (sportiv_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE rezultate (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    inscriere_id INT NOT NULL UNIQUE,
    loc          INT NOT NULL,
    punctaj      DECIMAL(8,2) NULL,
    valoare      VARCHAR(50) NULL,          -- timp/distanta, ex. "10.52s"
    observatii   VARCHAR(255) NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inscriere_id) REFERENCES inscrieri(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mesaje_contact (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nume       VARCHAR(100) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    subiect    VARCHAR(190) NOT NULL,
    mesaj      TEXT NOT NULL,
    citit      TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Website analytics propriu: o linie per accesare de pagina.
CREATE TABLE vizite (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    pagina     VARCHAR(100) NOT NULL,
    vizitator  CHAR(32) NOT NULL,            -- hash anonimizat (IP+UA+zi)
    referer    VARCHAR(255) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_vizite_zi (created_at),
    INDEX idx_vizite_pagina (pagina)
) ENGINE=InnoDB;

-- In modul dezvoltare (fara SMTP configurat) email-urile se "trimit" aici.
CREATE TABLE email_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    destinatar VARCHAR(190) NOT NULL,
    subiect    VARCHAR(190) NOT NULL,
    corp       TEXT NOT NULL,
    trimis     TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ SEED --
-- Parola tuturor conturilor demo este "parola123".

INSERT INTO users (nume, email, parola_hash, rol, club) VALUES
('Administrator',   'admin@arena.ro',      '$2y$12$Oidig5ZbeHTvXJKL/ZoZw..z0gARMH.vohmapRWUmI.i/iU5tM/Lq', 'admin',       NULL),
('Maria Ionescu',   'maria@arena.ro',      '$2y$12$Oidig5ZbeHTvXJKL/ZoZw..z0gARMH.vohmapRWUmI.i/iU5tM/Lq', 'organizator', 'CS Dinamo'),
('Andrei Popescu',  'andrei@arena.ro',     '$2y$12$Oidig5ZbeHTvXJKL/ZoZw..z0gARMH.vohmapRWUmI.i/iU5tM/Lq', 'organizator', 'CSA Steaua'),
('Elena Radu',      'elena@sport.ro',      '$2y$12$Oidig5ZbeHTvXJKL/ZoZw..z0gARMH.vohmapRWUmI.i/iU5tM/Lq', 'sportiv',     'CS Rapid'),
('Mihai Georgescu', 'mihai@sport.ro',      '$2y$12$Oidig5ZbeHTvXJKL/ZoZw..z0gARMH.vohmapRWUmI.i/iU5tM/Lq', 'sportiv',     'CS Farul'),
('Ioana Dumitru',   'ioana@sport.ro',      '$2y$12$Oidig5ZbeHTvXJKL/ZoZw..z0gARMH.vohmapRWUmI.i/iU5tM/Lq', 'sportiv',     'CSU Cluj'),
('Vlad Stanescu',   'vlad@sport.ro',       '$2y$12$Oidig5ZbeHTvXJKL/ZoZw..z0gARMH.vohmapRWUmI.i/iU5tM/Lq', 'sportiv',     'CS Rapid');

INSERT INTO sporturi (nume, descriere) VALUES
('Atletism', 'Probe de alergare, sărituri și aruncări.'),
('Înot', 'Probe de bazin: liber, spate, bras, fluture.'),
('Tenis', 'Turnee de simplu și dublu.'),
('Șah', 'Turnee clasice, rapide și blitz.');

INSERT INTO competitii (sport_id, organizator_id, nume, descriere, locatie, data_start, data_sfarsit, deadline_inscriere, status) VALUES
(1, 2, 'Cupa de Vară la Atletism', 'Competiție regională de atletism pe stadionul Iolanda Balaș.', 'București', '2026-09-12', '2026-09-13', '2026-09-05', 'deschisa'),
(2, 2, 'Campionatul Municipal de Înot', 'Bazin olimpic, probe de 50m și 100m.', 'Cluj-Napoca', '2026-08-22', '2026-08-23', '2026-08-18', 'deschisa'),
(3, 3, 'Open Arena Tenis', 'Turneu amical de simplu.', 'Timișoara', '2026-07-10', '2026-07-12', '2026-07-01', 'incheiata'),
(4, 3, 'Memorialul de Șah Rapid', 'Turneu de șah rapid, sistem elvețian.', 'Iași', '2026-10-03', '2026-10-03', '2026-09-28', 'deschisa');

INSERT INTO probe (competitie_id, nume, categorie, data_ora, capacitate_max) VALUES
(1, '100m sprint',        'Seniori M',   '2026-09-12 10:00:00', 24),
(1, '100m sprint',        'Senioare F',  '2026-09-12 11:00:00', 24),
(1, 'Săritura în lungime','Seniori M',   '2026-09-13 09:30:00', 16),
(2, '50m liber',          'Open',        '2026-08-22 09:00:00', 32),
(2, '100m bras',          'Open',        '2026-08-23 09:00:00', 24),
(3, 'Simplu masculin',    'Open',        '2026-07-10 09:00:00', 16),
(4, 'Turneu principal',   'Open',        '2026-10-03 10:00:00', 40);

INSERT INTO inscrieri (proba_id, sportiv_id, status) VALUES
(1, 5, 'aprobata'),
(2, 4, 'aprobata'),
(2, 6, 'in_asteptare'),
(4, 4, 'aprobata'),
(4, 7, 'aprobata'),
(6, 5, 'aprobata'),
(6, 7, 'aprobata'),
(7, 6, 'in_asteptare');

-- Rezultate pentru competitia incheiata (Open Arena Tenis, proba 6).
INSERT INTO rezultate (inscriere_id, loc, punctaj, valoare, observatii) VALUES
(6, 1, 100, NULL, 'Victorie în finală 6-4, 6-3'),
(7, 2, 80,  NULL, 'Finalist');

INSERT INTO mesaje_contact (nume, email, subiect, mesaj) VALUES
('Vizitator Test', 'vizitator@example.com', 'Întrebare program', 'La ce oră începe proba de 100m sprint?');
