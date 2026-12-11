-- Backup SGA em 23/11/2026 11:00:34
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `atendimento` VALUES ('1','1','2','2026-11-06 10:02:43','finalizado');
INSERT INTO `atendimento` VALUES ('2','2','8','2026-11-12 09:40:40','finalizado');
INSERT INTO `atendimento` VALUES ('3','1','8','2026-11-12 09:40:55','finalizado');
INSERT INTO `atendimento` VALUES ('4','1','2','2026-11-13 09:58:25','finalizado');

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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cidade` VALUES ('2','Caucaia','6');
INSERT INTO `cidade` VALUES ('1','Fortaleza','6');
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `consulta` VALUES ('1','1','4','nakks','muito massa','J11.1','dor abdominal','lindo','flex','2026-11-06','10:09:00');
INSERT INTO `consulta` VALUES ('2','3','4','Come muito','É obeso e autista!','J11.1','Obeso e Autista','Come muito e é bastante imperativo','Paracetamol','2026-11-12','09:46:00');
INSERT INTO `consulta` VALUES ('3','2','5','dor nos rins','normal','J11.1','pedra nos rins','paciente ao urinar reclama sentir muita dificuldade e dor.','tropinal','2026-11-13','09:24:00');
INSERT INTO `consulta` VALUES ('4','4','4','Dor de cabeça','Normal','J11.1','Dor de cabeça','Fortes dores de cabeça no período do meio-dia','Paracetamol ou Dipirona em comprimido','2026-11-13','10:00:00');

DROP TABLE IF EXISTS `estado`;
CREATE TABLE `estado` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `funcionario` VALUES ('1','Administrador','do Sistema','1985-03-12','Outro','11144477735','1','N/A','700000000000001','(85) 99999-0001','admin@horus.local','$2y$10$GBw7WwLNlRhz5iyQFMmer.CdOnzcrRcVcOeb96rdhJUs166YTerF2','uploads/perfis/d8d0f89195fbf95fd477e68d61822b57.png','Ativo','2026-11-06');
INSERT INTO `funcionario` VALUES ('2','Thiago','Batista','1990-07-21','Masculino','12345678909','2','N/A','700000000000002','(85) 99999-0002','recepcao1@gmail.com','$2y$10$fB1czBRH7v.FIuOCJLhkA.k6ATJTT/ViHakEcV1mhHDrP6b74g/x6',NULL,'Ativo','2026-11-06');
INSERT INTO `funcionario` VALUES ('3','Eduardo','Enfermagem','1988-11-02','Masculino','98765432100','3','COREN-CE 123456','700000000000003','(85) 99999-0003','enfermagem@horus.local','$2y$10$GQoqTVUOxSPv8vmbm1zCR.ITRZ4qfxgidZy4mjJ6kdpd/rBDLGXCu',NULL,'Ativo','2026-11-06');
INSERT INTO `funcionario` VALUES ('4','Marcos','Medicina','1980-01-30','Masculino','24681357928','4','CRM-CE 98765','700000000000004','(85) 99999-0004','medico@horus.local','$2y$10$GQoqTVUOxSPv8vmbm1zCR.ITRZ4qfxgidZy4mjJ6kdpd/rBDLGXCu',NULL,'Ativo','2026-11-06');
INSERT INTO `funcionario` VALUES ('5','Ana','Luiza','2009-10-28','Feminino','06427406567','4','7747447477474','123456789012345','88999997777','analu80@gmail.com','$2y$10$FlHgfQx/7Ve2/T4qHXnM9OanVnr16V7W4BQlloCeG/RZFfPGxPDs2','uploads/perfis/c7ac00755c05be03a73fc62d291ad81e.jpg','Ativo','2026-11-10');
INSERT INTO `funcionario` VALUES ('7','Samuel','Henrique','2025-03-12','Outro','89006734544','1','33344444','123456789012340','123456789654334','muelhp791@gmail.com','$2y$10$/EWfOIL2tJfegZzinjlsHOc06ZEjmkCVtO94kjZa8MoaeSdnmWEwC',NULL,'Ativo','2026-11-10');
INSERT INTO `funcionario` VALUES ('8','Evellyn','Vitória','1999-03-12','Feminino','23455567871','2','CRM-CE','234567890123456','88994657980','evellyn90@gmail.com','$2y$10$.eoouXzg3i6ZSez/xcXJgOpVd3u6W8E9iXQL6sdszbSPJPZmszDNK','uploads/perfis/f55bd630ddecec78b3b8747c7a14e217.png','Ativo','2026-11-12');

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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `paciente` VALUES ('1','Samuel Henrique Pereira','123456789012345','1999-04-17','Masculino','12345678910','Rua alguma coisa 157','2','8840028922','samuelhenriquepereira600@gmail.com','1','Mamãe',NULL,NULL);
INSERT INTO `paciente` VALUES ('2','sadsf','234555555555122','1995-02-12','Feminino','67890123456','rua','1','8899034567','seila@gmail.com','4','Mãe',NULL,NULL);

DROP TABLE IF EXISTS `risco`;
CREATE TABLE `risco` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `descricao` varchar(80) NOT NULL,
  `prioridade` tinyint(3) unsigned NOT NULL DEFAULT 5,
  PRIMARY KEY (`id`),
  UNIQUE KEY `descricao` (`descricao`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `risco` VALUES ('1','EMERGÊNCIA','1');
INSERT INTO `risco` VALUES ('2','URGENTE','2');
INSERT INTO `risco` VALUES ('3','POUCO URGENTE','3');
INSERT INTO `risco` VALUES ('4','NÃO URGENTE','5');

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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `triagem` VALUES ('1','1','3','36.5','120x80','200','40','300.0','200.00','2.00','50.00','a homens','nao sei','lindo','2','2026-11-06 10:08:19');
INSERT INTO `triagem` VALUES ('2','2','3','36.5','120x80','110','60','80.0','70.50','1.70','24.39','Poeira','Nenhuma','Alergia a Cefalexina e a Tandala','3','2026-11-12 09:43:06');
INSERT INTO `triagem` VALUES ('3','3','3','30.5','120x70','70','60','95.0','80.00','1.65','29.38','Intolerante a Lactose','Nenhuma','É muito autista!','4','2026-11-12 09:45:20');
INSERT INTO `triagem` VALUES ('4','4','3','36.5','120x80','110','90','90.0','70.50','1.70','24.39','Poeira','Nenhumas','Autista','2','2026-11-13 09:59:39');

SET FOREIGN_KEY_CHECKS=1;
