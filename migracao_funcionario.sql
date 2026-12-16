-- Permitir que as contas de utilizador tenham também o perfil de funcionário.
ALTER TABLE Utilizador
  MODIFY COLUMN Tipo ENUM('cliente', 'admin', 'funcionario') NOT NULL DEFAULT 'cliente';
