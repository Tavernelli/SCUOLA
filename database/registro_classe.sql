CREATE DATABASE IF NOT EXISTS registro_classe CHARACTER SET utf8mb4;
USE registro_classe;

CREATE TABLE IF NOT EXISTS docenti (
    id_docente INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    scuola VARCHAR(150) NOT NULL,
    token VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS classi (
    id_classe INT AUTO_INCREMENT PRIMARY KEY,
    nome_classe VARCHAR(50) NOT NULL,
    id_docente INT NOT NULL,
    FOREIGN KEY (id_docente) REFERENCES docenti(id_docente)
);

CREATE TABLE IF NOT EXISTS alunni (
    id_alunno INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    cognome VARCHAR(50) NOT NULL,
    id_classe INT NOT NULL,
    FOREIGN KEY (id_classe) REFERENCES classi(id_classe) ON DELETE CASCADE
);
