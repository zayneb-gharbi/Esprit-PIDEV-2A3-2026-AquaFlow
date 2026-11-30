CREATE TABLE aq_auth_securite (
 id_user NUMBER(10) PRIMARY KEY REFERENCES utilisateur(id_user) ON DELETE CASCADE,
 secret VARCHAR2(300), dernier_pas NUMBER(15) DEFAULT -1 NOT NULL,
 version NUMBER(10) DEFAULT 0 NOT NULL
);
CREATE TABLE aq_auth_social (
 fournisseur VARCHAR2(10) NOT NULL CHECK (fournisseur IN ('google','facebook')),
 identifiant VARCHAR2(190) NOT NULL,
 id_user NUMBER(10) NOT NULL REFERENCES utilisateur(id_user) ON DELETE CASCADE,
 CONSTRAINT pk_aq_auth_social PRIMARY KEY(fournisseur,identifiant),
 CONSTRAINT uq_aq_auth_social UNIQUE(fournisseur,id_user)
);
CREATE TABLE aq_auth_secours (
 id_user NUMBER(10) NOT NULL REFERENCES utilisateur(id_user) ON DELETE CASCADE,
 empreinte VARCHAR2(64) NOT NULL,
 CONSTRAINT pk_aq_auth_secours PRIMARY KEY(id_user,empreinte)
);
CREATE TABLE aq_auth_limite (
 cle VARCHAR2(64) PRIMARY KEY, debut NUMBER(15) NOT NULL, essais NUMBER(10) NOT NULL
);
