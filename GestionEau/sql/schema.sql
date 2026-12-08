-- GestionEau — schéma Oracle (même technologie que le groupe : Oracle XE, schéma WEB)
-- À exécuter une seule fois dans SQL Developer, connecté avec le compte du groupe.
-- Conversion de l'ancien schéma MySQL : AUTO_INCREMENT -> séquence + trigger,
-- ENUM -> VARCHAR2 + CHECK, TIMESTAMP DEFAULT CURRENT_TIMESTAMP -> DATE DEFAULT SYSDATE.

-- =========================================================
-- Table users
-- =========================================================
CREATE TABLE users (
    id          NUMBER(10)     PRIMARY KEY,
    username    VARCHAR2(50)   NOT NULL,
    email       VARCHAR2(150)  NOT NULL,
    password    VARCHAR2(255)  NOT NULL,
    role        VARCHAR2(20)   DEFAULT 'citoyen' NOT NULL,
    status      VARCHAR2(20)   DEFAULT 'actif' NOT NULL,
    created_at  DATE           DEFAULT SYSDATE NOT NULL,
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email    UNIQUE (email),
    CONSTRAINT chk_users_role    CHECK (role IN ('citoyen', 'plombier', 'admin')),
    CONSTRAINT chk_users_status  CHECK (status IN ('en_attente', 'actif', 'bloque'))
);

CREATE SEQUENCE seq_users START WITH 1 INCREMENT BY 1 NOCACHE;

CREATE OR REPLACE TRIGGER trg_users_id
BEFORE INSERT ON users
FOR EACH ROW
WHEN (NEW.id IS NULL)
BEGIN
    SELECT seq_users.NEXTVAL INTO :NEW.id FROM dual;
END;
/

-- =========================================================
-- Jetons de réinitialisation : on stocke uniquement le HASH du jeton (comme un mot de passe)
-- =========================================================
CREATE TABLE password_resets (
    id          NUMBER(10)    PRIMARY KEY,
    user_id     NUMBER(10)    NOT NULL,
    token_hash  VARCHAR2(64)  NOT NULL,
    expires_at  DATE          NOT NULL,
    used_at     DATE,
    created_at  DATE          DEFAULT SYSDATE NOT NULL,
    CONSTRAINT uq_password_resets_hash UNIQUE (token_hash),
    CONSTRAINT fk_password_resets_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE SEQUENCE seq_password_resets START WITH 1 INCREMENT BY 1 NOCACHE;

CREATE OR REPLACE TRIGGER trg_password_resets_id
BEFORE INSERT ON password_resets
FOR EACH ROW
WHEN (NEW.id IS NULL)
BEGIN
    SELECT seq_password_resets.NEXTVAL INTO :NEW.id FROM dual;
END;
/

CREATE INDEX idx_password_resets_user ON password_resets(user_id);
