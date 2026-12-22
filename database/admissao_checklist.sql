-- Checklist de presença nas admissões (MySQL)
-- Marca, por chapa e data de admissão, se o funcionário compareceu ou não.

CREATE TABLE IF NOT EXISTS `admissao_checklist` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `chapa` varchar(20) NOT NULL,
  `data_admissao` date NOT NULL,
  `status` char(1) NOT NULL,
  `marcado_por` varchar(11) DEFAULT NULL,
  `marcado_nome` varchar(150) DEFAULT NULL,
  `marcado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admissao_checklist_chapa_data` (`chapa`,`data_admissao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
