-- ============================================================
-- DADOS DE EXEMPLO - SISTEMA SUS AGENDAMENTO
-- ============================================================
-- Popula o banco com dados iniciais para teste do sistema
-- ============================================================

USE sus_agendamento;

-- ------------------------------------------------------------
-- Unidades de Saude
-- ------------------------------------------------------------
INSERT INTO unidades_saude (nome, endereco, cidade, estado, telefone, horario_funcionamento) VALUES
('UBS Jardim America', 'Rua das Flores, 123', 'Sao Paulo', 'SP', '(11) 3333-0100', 'Seg-Sex 07:00-19:00, Sab 08:00-12:00'),
('UBS Centro', 'Av. Paulista, 500', 'Sao Paulo', 'SP', '(11) 3333-0200', 'Seg-Sex 07:00-19:00'),
('UBS Vila Nova', 'Rua dos Pinheiros, 789', 'Sao Paulo', 'SP', '(11) 3333-0300', 'Seg-Sex 08:00-18:00'),
('Hospital Municipal', 'Av. Brasil, 1000', 'Sao Paulo', 'SP', '(11) 3333-0400', '24 horas'),
('Policlinica Leste', 'Rua das Acacias, 200', 'Sao Paulo', 'SP', '(11) 3333-0500', 'Seg-Sex 07:00-20:00, Sab 08:00-12:00');

-- ------------------------------------------------------------
-- Especialidades Medicas
-- ------------------------------------------------------------
INSERT INTO especialidades (nome, descricao) VALUES
('Clinico Geral', 'Atendimento medico geral para adultos e criancas'),
('Pediatria', 'Atendimento medico especializado para criancas'),
('Ginecologia', 'Atendimento medico para saude da mulher'),
('Cardiologia', 'Atendimento medico especializado em problemas cardiacos'),
('Dermatologia', 'Atendimento medico especializado em pele'),
('Ortopedia', 'Atendimento medico especializado em ossos e articulacoes'),
('Oftalmologia', 'Atendimento medico especializado em visao'),
('Psiquiatria', 'Atendimento medico especializado em saude mental'),
('Neurologia', 'Atendimento medico especializado em sistema nervoso'),
('Endocrinologia', 'Atendimento medico especializado em hormonios e metabolismo');

-- ------------------------------------------------------------
-- Profissionais de Saude
-- ------------------------------------------------------------
INSERT INTO profissionais (nome, especialidade, registro_profissional, id_unidade) VALUES
('Dr. Carlos Silva', 'Clinico Geral', 'CRM-SP 12345', 1),
('Dra. Ana Oliveira', 'Pediatria', 'CRM-SP 23456', 1),
('Dr. Marcos Santos', 'Cardiologia', 'CRM-SP 34567', 2),
('Dra. Juliana Costa', 'Ginecologia', 'CRM-SP 45678', 2),
('Dr. Ricardo Almeida', 'Ortopedia', 'CRM-SP 56789', 3),
('Dra. Patricia Lima', 'Dermatologia', 'CRM-SP 67890', 3),
('Dr. Eduardo Rocha', 'Neurologia', 'CRM-SP 78901', 4),
('Dra. Camila Souza', 'Psiquiatria', 'CRM-SP 89012', 4),
('Dr. Fernando Dias', 'Oftalmologia', 'CRM-SP 90123', 5),
('Dra. Beatriz Campos', 'Endocrinologia', 'CRM-SP 01234', 5);

-- ------------------------------------------------------------
-- Administradores (senha: admin123)
-- ------------------------------------------------------------
INSERT INTO administradores (nome, email, senha, cargo, nivel_acesso) VALUES
('Administrador Master', 'admin@sus.gov.br', 'e72d5470823fb9e9250c079bb50356c7f9b194cc:SALT1234567890AB', 'Administrador Geral', 3),
('Maria Souza', 'maria.souza@sus.gov.br', 'e72d5470823fb9e9250c079bb50356c7f9b194cc:SALT1234567890AB', 'Atendente', 1),
('Joao Pereira', 'joao.pereira@sus.gov.br', 'e72d5470823fb9e9250c079bb50356c7f9b194cc:SALT1234567890AB', 'Enfermeiro Chefe', 2);

-- ------------------------------------------------------------
-- Pacientes de Exemplo (senha: paciente123)
-- ------------------------------------------------------------
INSERT INTO pacientes (nome_completo, cpf, cartao_sus, data_nascimento, telefone, endereco, email, senha) VALUES
('Pedro Alves Santos', '111.222.333-44', 'SUS-123456789', '1990-05-15', '(11) 99999-0001', 'Rua A, 100 - Sao Paulo/SP', 'pedro@email.com', '24f971608dbf79780536378ec9aa2563e57438e3:SALT1234567890AB'),
('Maria Oliveira Lima', '222.333.444-55', 'SUS-234567890', '1985-08-22', '(11) 99999-0002', 'Rua B, 200 - Sao Paulo/SP', 'maria@email.com', '24f971608dbf79780536378ec9aa2563e57438e3:SALT1234567890AB'),
('Joao Costa Neto', '333.444.555-66', 'SUS-345678901', '2000-01-10', '(11) 99999-0003', 'Rua C, 300 - Sao Paulo/SP', 'joao@email.com', '24f971608dbf79780536378ec9aa2563e57438e3:SALT1234567890AB');

-- ------------------------------------------------------------
-- Agendamentos de Exemplo
-- ------------------------------------------------------------
INSERT INTO agendamentos (id_paciente, id_especialidade, id_profissional, id_unidade, numero_protocolo, data_solicitacao, data_preferencial, tipo_urgencia, sintomas, status, posicao_fila) VALUES
(1, 1, 1, 1, 'SUS-20260527-00001', NOW(), '2026-06-01', 'media', 'Febre alta, dor de cabeca e mal-estar geral ha 3 dias.', 'em_analise', 0),
(2, 3, 4, 2, 'SUS-20260527-00002', NOW(), '2026-06-03', 'baixa', 'Consulta de rotina, exame preventivo.', 'aguardando_agendamento', 0),
(3, 2, 2, 1, 'SUS-20260527-00003', NOW(), '2026-06-05', 'alta', 'Tosse persistente ha mais de uma semana com falta de ar.', 'agendado', 3);

-- ------------------------------------------------------------
-- Fila de Espera
-- ------------------------------------------------------------
INSERT INTO fila_espera (id_agendamento, id_paciente, posicao, estimativa_minutos, status_fila) VALUES
(3, 3, 3, 45, 'aguardando');

-- ------------------------------------------------------------
-- Historico de Atualizacoes
-- ------------------------------------------------------------
INSERT INTO historico_atualizacoes (id_agendamento, acao, descricao) VALUES
(1, 'Solicitacao Criada', 'Paciente realizou solicitacao de atendimento medico.'),
(2, 'Solicitacao Criada', 'Paciente realizou solicitacao de atendimento medico.'),
(3, 'Solicitacao Criada', 'Paciente realizou solicitacao de atendimento medico.'),
(3, 'Status Alterado', 'Solicitacao aprovada e agendada para atendimento.');

-- ------------------------------------------------------------
-- Notificacoes de Exemplo
-- ------------------------------------------------------------
INSERT INTO notificacoes (id_paciente, titulo, mensagem) VALUES
(1, 'Solicitacao Recebida', 'Sua solicitacao foi recebida com sucesso. Protocolo: SUS-20260527-00001'),
(2, 'Solicitacao Recebida', 'Sua solicitacao foi recebida com sucesso. Protocolo: SUS-20260527-00002'),
(3, 'Consulta Agendada', 'Sua consulta foi agendada para o dia 05/06/2026. Compareca a unidade com 30min de antecedencia.');
