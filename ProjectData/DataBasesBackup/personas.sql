-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 15-06-2025 a las 01:14:59
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `databasesoltecind`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `personas`
--

CREATE TABLE `personas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `documento` varchar(30) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `direccion` varchar(150) DEFAULT NULL,
  `cargo` enum('usuario','admin','repartidor','vendedor') NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `personas`
--

INSERT INTO `personas` (`id`, `nombre`, `documento`, `correo`, `telefono`, `direccion`, `cargo`, `usuario`, `contrasena`, `fecha_registro`) VALUES
(1, 'Juan Pérez', '123456789', 'juan@correo.com', '3001234567', 'Calle 1 #2-3', 'usuario', 'juan', '$2y$10$E1Fg9k6thIjFoUWyl3J76eIbSngcv0pWi1W9FFzFKhTbFC.BLfUSC', '2025-06-14 23:04:27'),
(2, 'Ana Admin', '987654321', 'ana@correo.com', '3009876543', 'Carrera 4 #5-6', 'admin', 'anaadmin', '$2y$10$PH4aA1x0StDuv4sj3bCa..U05Cx/9PNtRn.ixebzVIKJM8D7ZHoNS', '2025-06-14 23:04:27'),
(3, 'Carlos Repartidor', '555555555', 'carlos@correo.com', '3015555555', 'Av. 7 #8-9', 'repartidor', 'carlosr', '$2y$10$H7ZGGERzWAF9UsfFmWzrhOCFOLdDDCL/L19qHR2mo.j7lvhvPyFqq', '2025-06-14 23:04:27'),
(4, 'Elias Vendedor', '1091234', 'email@email', '3001230987', 'Cra 13 #13N-4', 'vendedor', 'elias', '$2y$10$mchtwggML40g.7zvJmeCFuog0UfsobIQryfJ/2YwzObvBeO5p/uQa', '2025-06-14 23:08:20');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `personas`
--
ALTER TABLE `personas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `documento` (`documento`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `personas`
--
ALTER TABLE `personas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
