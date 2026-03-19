-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 19-Mar-2026 às 20:50
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `ipca`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `alunos`
--

CREATE TABLE `alunos` (
  `id_aluno` int(11) NOT NULL,
  `login` varchar(100) NOT NULL,
  `pwd` varchar(250) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `num_aluno` varchar(20) DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `email_pessoal` varchar(100) DEFAULT NULL,
  `pwd_temp` varchar(250) DEFAULT NULL,
  `conta_ativa` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `alunos`
--

INSERT INTO `alunos` (`id_aluno`, `login`, `pwd`, `nome`, `email`, `num_aluno`, `data_nascimento`, `telefone`, `email_pessoal`, `pwd_temp`, `conta_ativa`) VALUES
(12, 'marcos.antonio@alunos.ipca.pt', '$2y$10$DkzphR4V/zjRsZP6bWtCm.TTzox4oePSRdDn/9hQ6sdRMYuKWV3lW', 'Marcos Antonio', 'marcos.antonio@alunos.ipca.pt', 'a00001', '2002-05-04', '921738121', 'marcosantonio@gmail.com', '$2y$10$oZTmDxqiDNUxEE0zYvYNtebDSv9c2EvktIwfiOcwMm.s.hL4p/IvW', 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `cursos`
--

CREATE TABLE `cursos` (
  `id_curso` int(11) NOT NULL,
  `nome_curso` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `cursos`
--

INSERT INTO `cursos` (`id_curso`, `nome_curso`) VALUES
(1, 'Desenvolvimento Web e Multimédia'),
(2, 'Comércio Eletrónico');

-- --------------------------------------------------------

--
-- Estrutura da tabela `disciplinas`
--

CREATE TABLE `disciplinas` (
  `id_disc` int(11) NOT NULL,
  `nome_disc` text NOT NULL,
  `id_curso` int(11) NOT NULL DEFAULT 0,
  `ano` tinyint(1) NOT NULL DEFAULT 1,
  `semestre` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `disciplinas`
--

INSERT INTO `disciplinas` (`id_disc`, `nome_disc`, `id_curso`, `ano`, `semestre`) VALUES
(4, 'Fundamentos de Comportamento Organizacional', 2, 1, 1),
(5, 'Programação Web I', 1, 1, 1),
(6, 'Estrutura de Dados e Algoritmos', 1, 1, 1),
(7, 'Fundamentos da Matemática', 1, 1, 1),
(8, 'Linguagens da Programação', 1, 1, 1),
(9, 'Análise e Desenvolvimento de Software', 1, 1, 1),
(10, 'Programação Web II', 1, 1, 2),
(11, 'Matemática Discreta e Álgebra Linear', 1, 1, 2),
(12, 'Redes de Computadores', 1, 1, 2),
(13, 'Publicação e Administração Web', 1, 1, 2),
(14, 'Armazenamento e Acesso a Dados', 1, 1, 2),
(15, 'Estatística', 2, 1, 1),
(16, 'Inglês Técnico', 2, 1, 1),
(17, 'Sistemas de Informação em E-Commerce', 2, 1, 1),
(18, 'Fundamentos de Comércio Eletrónico', 2, 1, 1),
(19, 'Técnicas de Venda', 2, 1, 2),
(20, 'Direito Aplicado ao Comércio Eletrónico', 2, 1, 2),
(21, 'Marketing Digital', 2, 1, 2),
(22, 'Plataformas de E-Commerce e Redes Sociais', 2, 1, 2),
(23, 'Produção de Conteúdos Digitais', 2, 1, 2);

-- --------------------------------------------------------

--
-- Estrutura da tabela `fichas_aluno`
--

CREATE TABLE `fichas_aluno` (
  `id_ficha` int(11) NOT NULL,
  `login` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `morada` varchar(200) NOT NULL DEFAULT '',
  `codigo_postal` varchar(10) NOT NULL DEFAULT '',
  `nacionalidade` varchar(50) NOT NULL DEFAULT '',
  `estado` enum('rascunho','submetida','aprovada','rejeitada') NOT NULL DEFAULT 'rascunho',
  `observacoes` text DEFAULT NULL,
  `validado_por` varchar(20) DEFAULT NULL,
  `data_validacao` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_curso` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `fichas_aluno`
--

INSERT INTO `fichas_aluno` (`id_ficha`, `login`, `foto`, `morada`, `codigo_postal`, `nacionalidade`, `estado`, `observacoes`, `validado_por`, `data_validacao`, `created_at`, `updated_at`, `id_curso`) VALUES
(12, 'marcosantonio@gmail.com', 'uploads/fotos/marcosantonio_gmail_com_1773834037.png', 'Rua dos Passes, 221', '4700-777', 'Brasileira', 'aprovada', '', 'gestor1', '2026-03-18 11:40:51', '2026-03-18 11:40:37', '2026-03-18 11:40:51', 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `matriculas`
--

CREATE TABLE `matriculas` (
  `id_matricula` int(11) NOT NULL,
  `login` varchar(100) NOT NULL,
  `id_curso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `matriculas`
--

INSERT INTO `matriculas` (`id_matricula`, `login`, `id_curso`) VALUES
(4, 'marcos.antonio@alunos.ipca.pt', 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `notas`
--

CREATE TABLE `notas` (
  `id_nota` int(11) NOT NULL,
  `id_pauta` int(11) NOT NULL,
  `login` varchar(100) NOT NULL,
  `nota` decimal(4,1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `pautas`
--

CREATE TABLE `pautas` (
  `id_pauta` int(11) NOT NULL,
  `id_disc` int(11) NOT NULL,
  `ano_letivo` varchar(10) NOT NULL,
  `epoca` enum('Normal','Recurso','Especial') NOT NULL DEFAULT 'Normal',
  `criado_por` varchar(20) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `pedidos_matricula`
--

CREATE TABLE `pedidos_matricula` (
  `id_pedido` int(11) NOT NULL,
  `login` varchar(100) NOT NULL,
  `id_curso` int(11) NOT NULL,
  `estado` enum('pendente','aprovado','rejeitado') DEFAULT 'pendente',
  `observacoes` text DEFAULT NULL,
  `decidido_por` varchar(20) DEFAULT NULL,
  `data_decisao` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `pedidos_matricula`
--

INSERT INTO `pedidos_matricula` (`id_pedido`, `login`, `id_curso`, `estado`, `observacoes`, `decidido_por`, `data_decisao`, `created_at`) VALUES
(4, 'marcosantonio@gmail.com', 1, 'aprovado', '', 'funcionario1', '2026-03-18 11:41:18', '2026-03-18 11:41:04');

-- --------------------------------------------------------

--
-- Estrutura da tabela `users`
--

CREATE TABLE `users` (
  `login` varchar(20) NOT NULL,
  `pwd` varchar(250) NOT NULL,
  `grupo` int(11) NOT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'gestor'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `users`
--

INSERT INTO `users` (`login`, `pwd`, `grupo`, `tipo`) VALUES
('funcionario1', '$2y$10$IGm1odYvPlsamBHgBCkm6.EhTGSAltFYx2vi5fX4iS9WXqmRLeqeu', 1, 'funcionario'),
('funcionario2', '$2y$10$2B6uB4OlUuI2UT5jGbRQxeinIxt5TFOBHANd1VsJLRtVIYlekO3hu', 1, 'funcionario'),
('gestor1', '$2y$10$9LGr.CFKUiDxLaXs5LrGBu6UlbePAPxPe9aimLed.efQk6nD93IMm', 1, 'gestor');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `alunos`
--
ALTER TABLE `alunos`
  ADD PRIMARY KEY (`id_aluno`),
  ADD UNIQUE KEY `login` (`login`),
  ADD UNIQUE KEY `num_aluno` (`num_aluno`);

--
-- Índices para tabela `cursos`
--
ALTER TABLE `cursos`
  ADD PRIMARY KEY (`id_curso`);

--
-- Índices para tabela `disciplinas`
--
ALTER TABLE `disciplinas`
  ADD PRIMARY KEY (`id_disc`),
  ADD KEY `fk_disciplinas_curso` (`id_curso`);

--
-- Índices para tabela `fichas_aluno`
--
ALTER TABLE `fichas_aluno`
  ADD PRIMARY KEY (`id_ficha`),
  ADD UNIQUE KEY `unico_aluno` (`login`),
  ADD KEY `id_curso` (`id_curso`);

--
-- Índices para tabela `matriculas`
--
ALTER TABLE `matriculas`
  ADD PRIMARY KEY (`id_matricula`),
  ADD UNIQUE KEY `unico_aluno` (`login`),
  ADD KEY `id_curso` (`id_curso`);

--
-- Índices para tabela `notas`
--
ALTER TABLE `notas`
  ADD PRIMARY KEY (`id_nota`),
  ADD UNIQUE KEY `unica_nota` (`id_pauta`,`login`),
  ADD KEY `login` (`login`);

--
-- Índices para tabela `pautas`
--
ALTER TABLE `pautas`
  ADD PRIMARY KEY (`id_pauta`),
  ADD UNIQUE KEY `unica_pauta` (`id_disc`,`ano_letivo`,`epoca`),
  ADD KEY `criado_por` (`criado_por`);

--
-- Índices para tabela `pedidos_matricula`
--
ALTER TABLE `pedidos_matricula`
  ADD PRIMARY KEY (`id_pedido`),
  ADD KEY `id_curso` (`id_curso`),
  ADD KEY `pedidos_matricula_ibfk_1` (`login`);

--
-- Índices para tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`login`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `alunos`
--
ALTER TABLE `alunos`
  MODIFY `id_aluno` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de tabela `cursos`
--
ALTER TABLE `cursos`
  MODIFY `id_curso` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `disciplinas`
--
ALTER TABLE `disciplinas`
  MODIFY `id_disc` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT de tabela `fichas_aluno`
--
ALTER TABLE `fichas_aluno`
  MODIFY `id_ficha` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de tabela `matriculas`
--
ALTER TABLE `matriculas`
  MODIFY `id_matricula` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `notas`
--
ALTER TABLE `notas`
  MODIFY `id_nota` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `pautas`
--
ALTER TABLE `pautas`
  MODIFY `id_pauta` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `pedidos_matricula`
--
ALTER TABLE `pedidos_matricula`
  MODIFY `id_pedido` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `disciplinas`
--
ALTER TABLE `disciplinas`
  ADD CONSTRAINT `fk_disciplinas_curso` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`);

--
-- Limitadores para a tabela `fichas_aluno`
--
ALTER TABLE `fichas_aluno`
  ADD CONSTRAINT `fichas_aluno_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`);

--
-- Limitadores para a tabela `notas`
--
ALTER TABLE `notas`
  ADD CONSTRAINT `notas_ibfk_1` FOREIGN KEY (`id_pauta`) REFERENCES `pautas` (`id_pauta`);

--
-- Limitadores para a tabela `pautas`
--
ALTER TABLE `pautas`
  ADD CONSTRAINT `pautas_ibfk_1` FOREIGN KEY (`id_disc`) REFERENCES `disciplinas` (`id_disc`),
  ADD CONSTRAINT `pautas_ibfk_2` FOREIGN KEY (`criado_por`) REFERENCES `users` (`login`);

--
-- Limitadores para a tabela `pedidos_matricula`
--
ALTER TABLE `pedidos_matricula`
  ADD CONSTRAINT `pedidos_matricula_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
