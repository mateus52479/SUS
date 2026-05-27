-- ============================================================
-- ESQUEMA DO BANCO DE DADOS - SISTEMA SUS AGENDAMENTO
-- ============================================================
-- Este script cria todas as tabelas necessárias para o
-- funcionamento completo do sistema de agendamento de visitas
-- e acompanhamento de atendimentos médicos.
-- ============================================================

CREATE DATABASE IF NOT EXISTS sus_agendamento
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE sus_agendamento;

-- ------------------------------------------------------------
-- Tabela: unidades_saude
-- Armazena as unidades de saude disponiveis para agendamento
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS unidades_saude (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(200) NOT NULL,
  endereco VARCHAR(300) NOT NULL,
  cidade VARCHAR(100) NOT NULL,
  estado VARCHAR(50) NOT NULL,
  telefone VARCHAR(20),
  horario_funcionamento VARCHAR(200),
  ativo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: profissionais
-- Profissionais de saude vinculados as unidades
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS profissionais (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(200) NOT NULL,
  especialidade VARCHAR(100) NOT NULL,
  registro_profissional VARCHAR(50),
  id_unidade INT,
  ativo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_unidade) REFERENCES unidades_saude(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: pacientes (usuarios do sistema)
-- Cadastro completo dos pacientes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pacientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome_completo VARCHAR(200) NOT NULL,
  cpf VARCHAR(14) NOT NULL UNIQUE,
  cartao_sus VARCHAR(30) NOT NULL UNIQUE,
  data_nascimento DATE NOT NULL,
  telefone VARCHAR(20),
  endereco VARCHAR(300),
  email VARCHAR(150) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  token_recuperacao VARCHAR(100),
  token_expiracao DATETIME,
  ativo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: administradores
-- Usuarios administrativos do sistema
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS administradores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(200) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  cargo VARCHAR(100),
  nivel_acesso INT DEFAULT 1,
  ativo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: especialidades
-- Lista de especialidades medicas disponiveis
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS especialidades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  descricao TEXT,
  ativo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: agendamentos
-- Registro central dos agendamentos/solicitacoes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS agendamentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_paciente INT NOT NULL,
  id_especialidade INT,
  id_profissional INT,
  id_unidade INT,
  numero_protocolo VARCHAR(20) NOT NULL UNIQUE,
  data_solicitacao DATETIME NOT NULL,
  data_preferencial DATE,
  data_agendada DATETIME,
  tipo_urgencia ENUM('baixa', 'media', 'alta', 'emergencia') DEFAULT 'baixa',
  sintomas TEXT,
  status ENUM('em_analise', 'aguardando_agendamento', 'agendado', 'finalizado', 'cancelado') DEFAULT 'em_analise',
  observacoes TEXT,
  arquivo_anexo VARCHAR(300),
  posicao_fila INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  FOREIGN KEY (id_paciente) REFERENCES pacientes(id) ON DELETE CASCADE,
  FOREIGN KEY (id_especialidade) REFERENCES especialidades(id) ON DELETE SET NULL,
  FOREIGN KEY (id_profissional) REFERENCES profissionais(id) ON DELETE SET NULL,
  FOREIGN KEY (id_unidade) REFERENCES unidades_saude(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: fila_espera
-- Controle da fila de espera para atendimento
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fila_espera (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_agendamento INT NOT NULL,
  id_paciente INT NOT NULL,
  posicao INT NOT NULL,
  estimativa_minutos INT,
  data_entrada DATETIME NOT NULL,
  status_fila ENUM('aguardando', 'em_atendimento', 'finalizado', 'removido') DEFAULT 'aguardando',
  FOREIGN KEY (id_agendamento) REFERENCES agendamentos(id) ON DELETE CASCADE,
  FOREIGN KEY (id_paciente) REFERENCES pacientes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: historico_atualizacoes
-- Registro de todas as atualizacoes dos agendamentos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS historico_atualizacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_agendamento INT NOT NULL,
  id_paciente INT,
  id_administrador INT,
  acao VARCHAR(100) NOT NULL,
  descricao TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_agendamento) REFERENCES agendamentos(id) ON DELETE CASCADE,
  FOREIGN KEY (id_paciente) REFERENCES pacientes(id) ON DELETE SET NULL,
  FOREIGN KEY (id_administrador) REFERENCES administradores(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: notificacoes
-- Sistema de notificacoes para pacientes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notificacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_paciente INT NOT NULL,
  titulo VARCHAR(200) NOT NULL,
  mensagem TEXT NOT NULL,
  lida TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_paciente) REFERENCES pacientes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
