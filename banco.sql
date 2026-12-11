-- Arquivo: banco.sql  |  Banco de dados do SGA Hospitalar (MySQL)
-- Execute o arquivo inteiro de uma vez. As tabelas auxiliares são criadas ANTES das que dependem delas.

CREATE DATABASE IF NOT EXISTS sga_hospitalar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sga_hospitalar;

-- ---------- TABELAS AUXILIARES (tabelas-pai) ----------
CREATE TABLE cargos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE riscos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE estados_civis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE estados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE cidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    estado_id INT NOT NULL,
    UNIQUE (nome, estado_id),
    FOREIGN KEY (estado_id) REFERENCES estados(id)
);

-- ---------- TABELAS PRINCIPAIS ----------
CREATE TABLE funcionarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    sobrenome VARCHAR(80) NOT NULL,
    data_nascimento DATE NOT NULL,
    genero VARCHAR(20) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    cargo_id INT NOT NULL,
    numero_conselho VARCHAR(30) NOT NULL,
    cns VARCHAR(15) NOT NULL,
    celular VARCHAR(20) NOT NULL,
    email VARCHAR(32) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    status ENUM('Ativo', 'Inativo') NOT NULL DEFAULT 'Ativo',
    data_cadastro DATE NOT NULL,
    FOREIGN KEY (cargo_id) REFERENCES cargos(id)
);

CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    cns VARCHAR(15) NOT NULL UNIQUE,
    data_nascimento DATE NOT NULL,
    genero VARCHAR(20) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    endereco VARCHAR(200) NOT NULL,
    estado_civil_id INT NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    naturalidade_id INT NOT NULL,
    nome_mae VARCHAR(120) NOT NULL,
    escolaridade VARCHAR(60) NULL,
    nome_responsavel VARCHAR(120) NULL,
    FOREIGN KEY (estado_civil_id) REFERENCES estados_civis(id),
    FOREIGN KEY (naturalidade_id) REFERENCES cidades(id)
);

CREATE TABLE atendimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    recepcionista_id INT NOT NULL,
    solicitacao TEXT NOT NULL,
    status ENUM('Aguardando triagem', 'Aguardando consulta', 'Finalizado') NOT NULL DEFAULT 'Aguardando triagem',
    data_abertura DATETIME NOT NULL,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (recepcionista_id) REFERENCES funcionarios(id)
);

CREATE TABLE triagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    atendimento_id INT NOT NULL UNIQUE,
    enfermeiro_id INT NOT NULL,
    temperatura DECIMAL(4,1) NOT NULL,
    pressao_arterial VARCHAR(10) NOT NULL,
    frequencia_cardiaca INT NOT NULL,
    frequencia_respiratoria INT NOT NULL,
    glicemia DECIMAL(6,1) NOT NULL,
    peso DECIMAL(5,2) NOT NULL,
    altura DECIMAL(3,2) NOT NULL,
    imc DECIMAL(5,2) NOT NULL,
    alergias TEXT NOT NULL,
    comorbidades TEXT NOT NULL,
    observacoes TEXT NOT NULL,
    risco_id INT NOT NULL,
    data_triagem DATETIME NOT NULL,
    FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
    FOREIGN KEY (enfermeiro_id) REFERENCES funcionarios(id),
    FOREIGN KEY (risco_id) REFERENCES riscos(id)
);

CREATE TABLE consultas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    atendimento_id INT NOT NULL UNIQUE,
    medico_id INT NOT NULL,
    queixa_principal TEXT NOT NULL,
    anamnese TEXT NOT NULL,
    cid VARCHAR(10) NOT NULL,
    diagnostico VARCHAR(150) NOT NULL,
    relato_diagnostico TEXT NOT NULL,
    medicamento TEXT NOT NULL,
    data_atendimento DATE NOT NULL,
    horario_final TIME NOT NULL,
    FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
    FOREIGN KEY (medico_id) REFERENCES funcionarios(id)
);

-- ---------- DADOS INICIAIS ----------
-- Os cargos precisam ter exatamente estes nomes: o sistema usa o cargo como perfil de acesso.
INSERT INTO cargos (nome) VALUES ('Administrador'), ('Recepcionista'), ('Enfermeiro'), ('Médico');

-- A ordem dos riscos define a prioridade na fila da consulta (Emergência primeiro).
INSERT INTO riscos (descricao) VALUES ('Emergência'), ('Urgente'), ('Pouco urgente');

INSERT INTO estados_civis (descricao) VALUES ('Solteiro(a)'), ('Casado(a)'), ('Divorciado(a)'), ('Viúvo(a)'), ('União estável');

INSERT INTO estados (nome) VALUES ('Ceará'), ('Piauí'), ('Rio Grande do Norte'), ('Pernambuco');

INSERT INTO cidades (nome, estado_id) VALUES
    ('Fortaleza', 1), ('Caucaia', 1), ('Maracanaú', 1), ('Sobral', 1), ('Teresina', 2), ('Natal', 3), ('Recife', 4);

-- Primeiro administrador. E-mail: admin@hospital.com  |  Senha: Admin@123 (já criptografada)
-- Depois de entrar, cadastre os outros funcionários e troque essa senha.
INSERT INTO funcionarios (nome, sobrenome, data_nascimento, genero, cpf, cargo_id, numero_conselho, cns, celular, email, senha, status, data_cadastro)
VALUES ('Administrador', 'Sistema', '1990-01-01', 'Outro', '00000000000', 1, 'ADM-001', '000000000000000', '(85) 00000-0000',
        'admin@hospital.com', '$2b$12$m18aFM5KEB8kaPPbx3MRnOWTyfUeQcVJWzV/JQEHYOCE6zmVh4Llu', 'Ativo', CURDATE());
