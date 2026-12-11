CREATE DATABASE IF NOT EXISTS sga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sga;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS consulta, triagem, atendimento, paciente, funcionario, cidade, estado, estado_civil, risco, cargo;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE cargo (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome   VARCHAR(80) NOT NULL UNIQUE,
  perfil ENUM('administrador','recepcionista','enfermeiro','medico') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE risco (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  descricao  VARCHAR(80) NOT NULL UNIQUE,
  prioridade TINYINT UNSIGNED NOT NULL DEFAULT 5
) ENGINE=InnoDB;

CREATE TABLE estado_civil (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  descricao VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE estado (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cidade (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(100) NOT NULL,
  estado_id INT UNSIGNED NOT NULL,
  UNIQUE KEY uk_cidade_estado (nome, estado_id),
  CONSTRAINT fk_cidade_estado FOREIGN KEY (estado_id) REFERENCES estado(id)
) ENGINE=InnoDB;

CREATE TABLE funcionario (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome            VARCHAR(60)  NOT NULL,
  sobrenome       VARCHAR(100) NOT NULL,
  data_nascimento DATE         NOT NULL,
  genero          ENUM('Feminino','Masculino','Outro') NOT NULL,
  cpf             CHAR(11)     NOT NULL UNIQUE,
  cargo_id        INT UNSIGNED NOT NULL,
  numero_conselho VARCHAR(30)  NOT NULL,
  cns             CHAR(15)     NOT NULL UNIQUE,
  celular         VARCHAR(15)  NOT NULL,
  email           VARCHAR(100) NOT NULL UNIQUE,
  senha           VARCHAR(255) NOT NULL,
  foto            VARCHAR(255) NULL,
  status          ENUM('Ativo','Inativo') NOT NULL DEFAULT 'Ativo',
  data_cadastro   DATE         NOT NULL,
  CONSTRAINT fk_func_cargo FOREIGN KEY (cargo_id) REFERENCES cargo(id)
) ENGINE=InnoDB;

CREATE TABLE paciente (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome             VARCHAR(120) NOT NULL,
  cns              CHAR(15)     NOT NULL UNIQUE,
  data_nascimento  DATE         NOT NULL,
  genero           ENUM('Feminino','Masculino','Outro') NOT NULL,
  cpf              CHAR(11)     NOT NULL UNIQUE,
  endereco         VARCHAR(200) NOT NULL,
  estado_civil_id  INT UNSIGNED NOT NULL,
  telefone         VARCHAR(15)  NOT NULL,
  email            VARCHAR(100) NOT NULL,
  naturalidade_id  INT UNSIGNED NOT NULL,           
  nome_mae         VARCHAR(120) NOT NULL,
  escolaridade     VARCHAR(60)  NULL,               
  nome_responsavel VARCHAR(120) NULL,               
  INDEX idx_paciente_nome (nome),
  CONSTRAINT fk_pac_ec  FOREIGN KEY (estado_civil_id) REFERENCES estado_civil(id),
  CONSTRAINT fk_pac_nat FOREIGN KEY (naturalidade_id) REFERENCES cidade(id)
) ENGINE=InnoDB;

CREATE TABLE atendimento (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  paciente_id       INT UNSIGNED NOT NULL,
  recepcionista_id  INT UNSIGNED NOT NULL,
  data_abertura     DATETIME NOT NULL,
  status ENUM('aguardando_triagem','aguardando_consulta','finalizado') NOT NULL DEFAULT 'aguardando_triagem',
  INDEX idx_atend_status (status),
  CONSTRAINT fk_atend_pac FOREIGN KEY (paciente_id) REFERENCES paciente(id),
  CONSTRAINT fk_atend_rec FOREIGN KEY (recepcionista_id) REFERENCES funcionario(id)
) ENGINE=InnoDB;

CREATE TABLE triagem (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  atendimento_id   INT UNSIGNED NOT NULL UNIQUE,
  enfermeiro_id    INT UNSIGNED NOT NULL,           
  temperatura      DECIMAL(4,1) NOT NULL,
  pressao_arterial VARCHAR(10)  NOT NULL,
  freq_cardiaca    SMALLINT UNSIGNED NOT NULL,
  freq_respiratoria SMALLINT UNSIGNED NOT NULL,
  glicemia         DECIMAL(5,1) NOT NULL,
  peso             DECIMAL(5,2) NOT NULL,
  altura           DECIMAL(3,2) NOT NULL,
  imc              DECIMAL(5,2) NOT NULL,          
  alergias         TEXT NOT NULL,
  comorbidades     TEXT NOT NULL,
  observacoes      TEXT NOT NULL,
  risco_id         INT UNSIGNED NOT NULL,
  data_triagem     DATETIME NOT NULL,
  CONSTRAINT fk_tri_atend FOREIGN KEY (atendimento_id) REFERENCES atendimento(id),
  CONSTRAINT fk_tri_enf   FOREIGN KEY (enfermeiro_id)  REFERENCES funcionario(id),
  CONSTRAINT fk_tri_risco FOREIGN KEY (risco_id)       REFERENCES risco(id)
) ENGINE=InnoDB;

CREATE TABLE consulta (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  atendimento_id     INT UNSIGNED NOT NULL UNIQUE,
  medico_id          INT UNSIGNED NOT NULL,
  queixa_principal   TEXT NOT NULL,
  relato_anamnese    TEXT NOT NULL,
  cid                VARCHAR(10) NOT NULL,
  diagnostico        VARCHAR(255) NOT NULL,
  relato_diagnostico TEXT NOT NULL,
  medicamento        TEXT NOT NULL,
  data_atendimento   DATE NOT NULL,
  horario_final      TIME NOT NULL,
  CONSTRAINT fk_con_atend FOREIGN KEY (atendimento_id) REFERENCES atendimento(id),
  CONSTRAINT fk_con_med   FOREIGN KEY (medico_id)      REFERENCES funcionario(id)
) ENGINE=InnoDB;

INSERT INTO cargo (nome, perfil) VALUES
 ('Administrador','administrador'),
 ('Recepcionista','recepcionista'),
 ('Enfermeiro(a)','enfermeiro'),
 ('Médico(a)','medico');

INSERT INTO risco (descricao, prioridade) VALUES
 ('EMERGÊNCIA',1),
 ('URGENTE',2),
 ('POUCO URGENTE',3);

INSERT INTO estado_civil (descricao) VALUES
 ('Solteiro(a)'),('Casado(a)'),('Divorciado(a)'),('Viúvo(a)'),('União Estável');

INSERT INTO estado (nome) VALUES
 ('Acre'),('Alagoas'),('Amapá'),('Amazonas'),('Bahia'),('Ceará'),('Distrito Federal'),
 ('Espírito Santo'),('Goiás'),('Maranhão'),('Mato Grosso'),('Mato Grosso do Sul'),
 ('Minas Gerais'),('Pará'),('Paraíba'),('Paraná'),('Pernambuco'),('Piauí'),
 ('Rio de Janeiro'),('Rio Grande do Norte'),('Rio Grande do Sul'),('Rondônia'),
 ('Roraima'),('Santa Catarina'),('São Paulo'),('Sergipe'),('Tocantins');

INSERT INTO cidade (nome, estado_id) VALUES
 ('Fortaleza',      (SELECT id FROM estado WHERE nome='Ceará')),
 ('Caucaia',        (SELECT id FROM estado WHERE nome='Ceará')),
 ('Maracanaú',      (SELECT id FROM estado WHERE nome='Ceará')),
 ('Juazeiro do Norte',(SELECT id FROM estado WHERE nome='Ceará')),
 ('Sobral',         (SELECT id FROM estado WHERE nome='Ceará')),
 ('Natal',          (SELECT id FROM estado WHERE nome='Rio Grande do Norte')),
 ('Recife',         (SELECT id FROM estado WHERE nome='Pernambuco')),
 ('São Paulo',      (SELECT id FROM estado WHERE nome='São Paulo'));

INSERT INTO funcionario
 (nome,sobrenome,data_nascimento,genero,cpf,cargo_id,numero_conselho,cns,celular,email,senha,status,data_cadastro) VALUES
 ('Leonardo','Lima','1985-03-12','Masculino','11144477735',
   (SELECT id FROM cargo WHERE perfil='administrador'),'N/A','700000000000001','(85) 99999-0001',
   'leo890@gmail.com','$2y$10$GBw7WwLNlRhz5iyQFMmer.CdOnzcrRcVcOeb96rdhJUs166YTerF2','Ativo',CURDATE()),
 ('Evellyn','Vitória','1990-07-21','Feminino','12345678909',
   (SELECT id FROM cargo WHERE perfil='recepcionista'),'N/A','700000000000002','(85) 99999-0002',
   'evellyn90@gmail.com','$2y$10$GQoqTVUOxSPv8vmbm1zCR.ITRZ4qfxgidZy4mjJ6kdpd/rBDLGXCu','Ativo',CURDATE()),
 ('Thiago','Batista','1988-11-02','Masculino','98765432100',
   (SELECT id FROM cargo WHERE perfil='enfermeiro'),'COREN-CE 123456','700000000000003','(85) 99999-0003',
   'thiagobat@gmail.com','$2y$10$GQoqTVUOxSPv8vmbm1zCR.ITRZ4qfxgidZy4mjJ6kdpd/rBDLGXCu','Ativo',CURDATE()),
 ('Ana','Luiza','1980-01-30','Feminino','24681357928',
   (SELECT id FROM cargo WHERE perfil='medico'),'CRM-CE 98765','700000000000004','(85) 99999-0004',
   'analu80@gmail.com','$2y$10$GQoqTVUOxSPv8vmbm1zCR.ITRZ4qfxgidZy4mjJ6kdpd/rBDLGXCu','Ativo',CURDATE()),
    ('Samuel','Henrique','1985-03-12','Masculino','11144477735',
   (SELECT id FROM cargo WHERE perfil='administrador'),'N/A','700000000000001','(85) 99999-0001',
   'muelhp791@gmail.com','$2y$10$GBw7WwLNlRhz5iyQFMmer.CdOnzcrRcVcOeb96rdhJUs166YTerF2','Ativo',CURDATE());
