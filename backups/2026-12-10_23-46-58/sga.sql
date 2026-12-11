-- Backup SGA em 10/12/2026 23:46:58
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `atendimento`;
CREATE TABLE `atendimento` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paciente_id` int(10) unsigned NOT NULL,
  `recepcionista_id` int(10) unsigned NOT NULL,
  `data_abertura` datetime NOT NULL,
  `status` enum('aguardando_triagem','aguardando_consulta','finalizado') NOT NULL DEFAULT 'aguardando_triagem',
  PRIMARY KEY (`id`),
  KEY `idx_atend_status` (`status`),
  KEY `fk_atend_pac` (`paciente_id`),
  KEY `fk_atend_rec` (`recepcionista_id`),
  CONSTRAINT `fk_atend_pac` FOREIGN KEY (`paciente_id`) REFERENCES `paciente` (`id`),
  CONSTRAINT `fk_atend_rec` FOREIGN KEY (`recepcionista_id`) REFERENCES `funcionario` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `cargo`;
CREATE TABLE `cargo` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) NOT NULL,
  `perfil` enum('administrador','recepcionista','enfermeiro','medico') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cargo` VALUES ('1','Administrador','administrador');
INSERT INTO `cargo` VALUES ('2','Recepcionista','recepcionista');
INSERT INTO `cargo` VALUES ('3','Enfermeiro(a)','enfermeiro');
INSERT INTO `cargo` VALUES ('4','Médico(a)','medico');

DROP TABLE IF EXISTS `cidade`;
CREATE TABLE `cidade` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `estado_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cidade_estado` (`nome`,`estado_id`),
  KEY `fk_cidade_estado` (`estado_id`),
  CONSTRAINT `fk_cidade_estado` FOREIGN KEY (`estado_id`) REFERENCES `estado` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cidade` VALUES ('2','Caucaia','6');
INSERT INTO `cidade` VALUES ('10','Cedro','6');
INSERT INTO `cidade` VALUES ('1','Fortaleza','6');
INSERT INTO `cidade` VALUES ('11','Iguatu','6');
INSERT INTO `cidade` VALUES ('4','Juazeiro do Norte','6');
INSERT INTO `cidade` VALUES ('3','Maracanaú','6');
INSERT INTO `cidade` VALUES ('6','Natal','20');
INSERT INTO `cidade` VALUES ('7','Recife','17');
INSERT INTO `cidade` VALUES ('8','São Paulo','25');
INSERT INTO `cidade` VALUES ('5','Sobral','6');
INSERT INTO `cidade` VALUES ('9','Várzea Alegre','6');

DROP TABLE IF EXISTS `consulta`;
CREATE TABLE `consulta` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `atendimento_id` int(10) unsigned NOT NULL,
  `medico_id` int(10) unsigned NOT NULL,
  `queixa_principal` text NOT NULL,
  `relato_anamnese` text NOT NULL,
  `cid` varchar(10) NOT NULL,
  `diagnostico` varchar(255) NOT NULL,
  `relato_diagnostico` text NOT NULL,
  `medicamento` text NOT NULL,
  `data_atendimento` date NOT NULL,
  `horario_final` time NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `atendimento_id` (`atendimento_id`),
  KEY `fk_con_med` (`medico_id`),
  CONSTRAINT `fk_con_atend` FOREIGN KEY (`atendimento_id`) REFERENCES `atendimento` (`id`),
  CONSTRAINT `fk_con_med` FOREIGN KEY (`medico_id`) REFERENCES `funcionario` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `estado`;
CREATE TABLE `estado` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estado` VALUES ('1','Acre');
INSERT INTO `estado` VALUES ('2','Alagoas');
INSERT INTO `estado` VALUES ('3','Amapá');
INSERT INTO `estado` VALUES ('4','Amazonas');
INSERT INTO `estado` VALUES ('5','Bahia');
INSERT INTO `estado` VALUES ('6','Ceará');
INSERT INTO `estado` VALUES ('7','Distrito Federal');
INSERT INTO `estado` VALUES ('8','Espírito Santo');
INSERT INTO `estado` VALUES ('9','Goiás');
INSERT INTO `estado` VALUES ('10','Maranhão');
INSERT INTO `estado` VALUES ('11','Mato Grosso');
INSERT INTO `estado` VALUES ('12','Mato Grosso do Sul');
INSERT INTO `estado` VALUES ('13','Minas Gerais');
INSERT INTO `estado` VALUES ('14','Pará');
INSERT INTO `estado` VALUES ('15','Paraíba');
INSERT INTO `estado` VALUES ('16','Paraná');
INSERT INTO `estado` VALUES ('17','Pernambuco');
INSERT INTO `estado` VALUES ('18','Piauí');
INSERT INTO `estado` VALUES ('19','Rio de Janeiro');
INSERT INTO `estado` VALUES ('20','Rio Grande do Norte');
INSERT INTO `estado` VALUES ('21','Rio Grande do Sul');
INSERT INTO `estado` VALUES ('22','Rondônia');
INSERT INTO `estado` VALUES ('23','Roraima');
INSERT INTO `estado` VALUES ('24','Santa Catarina');
INSERT INTO `estado` VALUES ('25','São Paulo');
INSERT INTO `estado` VALUES ('26','Sergipe');
INSERT INTO `estado` VALUES ('27','Tocantins');

DROP TABLE IF EXISTS `estado_civil`;
CREATE TABLE `estado_civil` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `descricao` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `descricao` (`descricao`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estado_civil` VALUES ('2','Casado(a)');
INSERT INTO `estado_civil` VALUES ('3','Divorciado(a)');
INSERT INTO `estado_civil` VALUES ('1','Solteiro(a)');
INSERT INTO `estado_civil` VALUES ('5','União Estável');
INSERT INTO `estado_civil` VALUES ('4','Viúvo(a)');

DROP TABLE IF EXISTS `funcionario`;
CREATE TABLE `funcionario` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  `sobrenome` varchar(100) NOT NULL,
  `data_nascimento` date NOT NULL,
  `genero` enum('Feminino','Masculino','Outro') NOT NULL,
  `cpf` char(11) NOT NULL,
  `cargo_id` int(10) unsigned NOT NULL,
  `numero_conselho` varchar(30) NOT NULL,
  `cns` char(15) NOT NULL,
  `celular` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('Ativo','Inativo') NOT NULL DEFAULT 'Ativo',
  `data_cadastro` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cpf` (`cpf`),
  UNIQUE KEY `cns` (`cns`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_func_cargo` (`cargo_id`),
  CONSTRAINT `fk_func_cargo` FOREIGN KEY (`cargo_id`) REFERENCES `cargo` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `funcionario` VALUES ('1','Leonardo','Lima','1985-03-12','Masculino','11144477735','1','N/A','700000000000001','(85) 99999-0001','leo890@gmail.com','$2y$12$JSTh9tPyN5fCsIexntRYjO4wv5CmnnILwBSN4Hbn9oNYf.Uua1jAi','uploads/perfis/cf54a8b108a9295921383d25083c903b.png','Ativo','2026-12-06');
INSERT INTO `funcionario` VALUES ('2','Evellyn','Vitória','1990-07-21','Feminino','12345678909','2','N/A','700000000000002','(85) 99999-0002','evellyn90@gmail.com','$2y$12$gRfNqDSWWVPuFOni/jNUK.lNR4QZ5paHTkAvcCMp45Q6yBaF1FbzG','uploads/perfis/2e9d625082bee8514d8bff1bda6ff1d8.png','Ativo','2026-12-06');
INSERT INTO `funcionario` VALUES ('3','Thiago','Batista','1988-11-02','Masculino','98765432100','3','COREN-CE 123456','700000000000003','(85) 99999-0003','thiagobat@gmail.com','$2y$12$DZK90eEEe7rRtzV63crFyOR8fcNSwugsikBxLgjC.S4HWlemn5B4e','uploads/perfis/5cec1c69d3160beb6b622f3abac1c29a.png','Ativo','2026-12-06');
INSERT INTO `funcionario` VALUES ('4','Ana','Luiza','1980-01-30','Feminino','24681357928','4','CRM-CE 98765','700000000000004','(85) 99999-0004','analu80@gmail.com','$2y$12$NZFlxt6qpB.r3q0DqWFJJuNgMv67PXBIYFokV5tOT0SiNn1HrPCpG','uploads/perfis/c3c6b6fbe14aa039a7b6d114a8e9ee98.jpg','Ativo','2026-12-06');
INSERT INTO `funcionario` VALUES ('5','Samuel','Henrique','2000-08-21','Masculino','01478523690','1','CRM-CE','021536478910236','889945287412','muelhp791@gmail.com','$2y$12$KduJuXskCj6WTGbwQvlCHe3kVz5bDWHbETOb3OGh78852dJl3R.9G','uploads/perfis/3f4f8b049907e910739183963e79230e.png','Ativo','2026-12-07');

DROP TABLE IF EXISTS `paciente`;
CREATE TABLE `paciente` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `cns` char(15) NOT NULL,
  `data_nascimento` date NOT NULL,
  `genero` enum('Feminino','Masculino','Outro') NOT NULL,
  `cpf` char(11) NOT NULL,
  `endereco` varchar(200) NOT NULL,
  `estado_civil_id` int(10) unsigned NOT NULL,
  `telefone` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `naturalidade_id` int(10) unsigned NOT NULL,
  `nome_mae` varchar(120) NOT NULL,
  `escolaridade` varchar(60) DEFAULT NULL,
  `nome_responsavel` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cns` (`cns`),
  UNIQUE KEY `cpf` (`cpf`),
  KEY `idx_paciente_nome` (`nome`),
  KEY `fk_pac_ec` (`estado_civil_id`),
  KEY `fk_pac_nat` (`naturalidade_id`),
  CONSTRAINT `fk_pac_ec` FOREIGN KEY (`estado_civil_id`) REFERENCES `estado_civil` (`id`),
  CONSTRAINT `fk_pac_nat` FOREIGN KEY (`naturalidade_id`) REFERENCES `cidade` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `risco`;
CREATE TABLE `risco` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `descricao` varchar(80) NOT NULL,
  `prioridade` tinyint(3) unsigned NOT NULL DEFAULT 5,
  PRIMARY KEY (`id`),
  UNIQUE KEY `descricao` (`descricao`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `risco` VALUES ('1','EMERGÊNCIA','1');
INSERT INTO `risco` VALUES ('2','URGENTE','2');
INSERT INTO `risco` VALUES ('3','POUCO URGENTE','3');

DROP TABLE IF EXISTS `triagem`;
CREATE TABLE `triagem` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `atendimento_id` int(10) unsigned NOT NULL,
  `enfermeiro_id` int(10) unsigned NOT NULL,
  `temperatura` decimal(4,1) NOT NULL,
  `pressao_arterial` varchar(10) NOT NULL,
  `freq_cardiaca` smallint(5) unsigned NOT NULL,
  `freq_respiratoria` smallint(5) unsigned NOT NULL,
  `glicemia` decimal(5,1) NOT NULL,
  `peso` decimal(5,2) NOT NULL,
  `altura` decimal(3,2) NOT NULL,
  `imc` decimal(5,2) NOT NULL,
  `alergias` text NOT NULL,
  `comorbidades` text NOT NULL,
  `observacoes` text NOT NULL,
  `risco_id` int(10) unsigned NOT NULL,
  `data_triagem` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `atendimento_id` (`atendimento_id`),
  KEY `fk_tri_enf` (`enfermeiro_id`),
  KEY `fk_tri_risco` (`risco_id`),
  CONSTRAINT `fk_tri_atend` FOREIGN KEY (`atendimento_id`) REFERENCES `atendimento` (`id`),
  CONSTRAINT `fk_tri_enf` FOREIGN KEY (`enfermeiro_id`) REFERENCES `funcionario` (`id`),
  CONSTRAINT `fk_tri_risco` FOREIGN KEY (`risco_id`) REFERENCES `risco` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


SET FOREIGN_KEY_CHECKS=1;
