-- Estructura completa de db_recetas (tablas, función unidad_permitida y triggers). Sin datos.
CREATE DATABASE IF NOT EXISTS db_recetas CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_recetas;
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `alacena`
--

DROP TABLE IF EXISTS `alacena`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alacena` (
  `id_alacena` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_ingrediente` int(11) NOT NULL,
  `cantidad` decimal(8,2) NOT NULL,
  `unidad` varchar(50) NOT NULL,
  `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_alacena`),
  UNIQUE KEY `id_usuario` (`id_usuario`,`id_ingrediente`),
  KEY `id_ingrediente` (`id_ingrediente`),
  CONSTRAINT `alacena_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `alacena_ibfk_2` FOREIGN KEY (`id_ingrediente`) REFERENCES `ingrediente` (`id_ingrediente`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_alacena_unidad_ins BEFORE INSERT ON alacena FOR EACH ROW
BEGIN
    IF NOT unidad_permitida('ingrediente', NEW.id_ingrediente, 'alacena', NEW.unidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unidad no permitida para este ingrediente en la alacena';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_alacena_unidad_upd BEFORE UPDATE ON alacena FOR EACH ROW
BEGIN
    IF NOT unidad_permitida('ingrediente', NEW.id_ingrediente, 'alacena', NEW.unidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unidad no permitida para este ingrediente en la alacena';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `calificacion`
--

DROP TABLE IF EXISTS `calificacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calificacion` (
  `id_calificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_receta` int(11) NOT NULL,
  `calificacion` tinyint(3) unsigned NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_calificacion`),
  UNIQUE KEY `id_usuario` (`id_usuario`,`id_receta`),
  KEY `id_receta` (`id_receta`),
  CONSTRAINT `calificacion_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `calificacion_ibfk_2` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `comentario`
--

DROP TABLE IF EXISTS `comentario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `comentario` (
  `id_comentario` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_receta` int(11) NOT NULL,
  `comentario` text NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_comentario`),
  KEY `id_usuario` (`id_usuario`),
  KEY `id_receta` (`id_receta`),
  CONSTRAINT `comentario_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `comentario_ibfk_2` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `especia`
--

DROP TABLE IF EXISTS `especia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `especia` (
  `id_especia` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id_especia`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `especia_unidad`
--

DROP TABLE IF EXISTS `especia_unidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `especia_unidad` (
  `id_especia` int(11) NOT NULL,
  `id_unidad` int(11) NOT NULL,
  `contexto` enum('alacena','receta') NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_especia`,`id_unidad`,`contexto`),
  KEY `idx_eu_unidad` (`id_unidad`),
  CONSTRAINT `fk_eu_especia` FOREIGN KEY (`id_especia`) REFERENCES `especia` (`id_especia`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eu_unidad` FOREIGN KEY (`id_unidad`) REFERENCES `unidad_medida` (`id_unidad`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `etiqueta`
--

DROP TABLE IF EXISTS `etiqueta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `etiqueta` (
  `id_etiqueta` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `nivel_dificultad` enum('principiante','intermedio','avanzado') DEFAULT NULL COMMENT 'Se asigna a las recetas de este nivel',
  `tiempo_min` int(11) DEFAULT NULL COMMENT 'Minutos (tiempo estimado), inclusive',
  `tiempo_max` int(11) DEFAULT NULL COMMENT 'Minutos (tiempo estimado), inclusive',
  `kcal_min` decimal(8,2) DEFAULT NULL COMMENT 'Calorías por porción',
  `kcal_max` decimal(8,2) DEFAULT NULL,
  `proteinas_g_min` decimal(8,2) DEFAULT NULL COMMENT 'Gramos de proteína por porción',
  `proteinas_pct_min` decimal(5,2) DEFAULT NULL COMMENT '% de las calorías que vienen de la proteína',
  `proteinas_pct_max` decimal(5,2) DEFAULT NULL,
  `carbohidratos_pct_min` decimal(5,2) DEFAULT NULL,
  `carbohidratos_pct_max` decimal(5,2) DEFAULT NULL,
  `grasas_pct_min` decimal(5,2) DEFAULT NULL,
  `grasas_pct_max` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id_etiqueta`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ingrediente`
--

DROP TABLE IF EXISTS `ingrediente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ingrediente` (
  `id_ingrediente` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `nombre_usda` varchar(120) DEFAULT NULL,
  `gramos_por_pieza` decimal(7,2) DEFAULT NULL,
  `gramos_por_taza` decimal(7,2) DEFAULT NULL,
  PRIMARY KEY (`id_ingrediente`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ingrediente_unidad`
--

DROP TABLE IF EXISTS `ingrediente_unidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ingrediente_unidad` (
  `id_ingrediente` int(11) NOT NULL,
  `id_unidad` int(11) NOT NULL,
  `contexto` enum('alacena','receta') NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_ingrediente`,`id_unidad`,`contexto`),
  KEY `idx_iu_unidad` (`id_unidad`),
  CONSTRAINT `fk_iu_ingrediente` FOREIGN KEY (`id_ingrediente`) REFERENCES `ingrediente` (`id_ingrediente`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_iu_unidad` FOREIGN KEY (`id_unidad`) REFERENCES `unidad_medida` (`id_unidad`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `moderacion_imagen`
--

DROP TABLE IF EXISTS `moderacion_imagen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `moderacion_imagen` (
  `id_moderacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `ruta` varchar(255) DEFAULT NULL,
  `id_receta` int(11) DEFAULT NULL,
  `adult` varchar(15) DEFAULT NULL,
  `violence` varchar(15) DEFAULT NULL,
  `racy` varchar(15) DEFAULT NULL,
  `medical` varchar(15) DEFAULT NULL,
  `spoof` varchar(15) DEFAULT NULL,
  `resultado` enum('aprobada','revision','rechazada','resubida') NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `revisado_por` int(11) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_revision` datetime DEFAULT NULL,
  PRIMARY KEY (`id_moderacion`),
  UNIQUE KEY `uq_moderacion_ruta` (`ruta`),
  KEY `idx_moderacion_resultado` (`resultado`),
  KEY `idx_moderacion_receta` (`id_receta`),
  KEY `fk_moderacion_usuario` (`id_usuario`),
  KEY `fk_moderacion_admin` (`revisado_por`),
  CONSTRAINT `fk_moderacion_admin` FOREIGN KEY (`revisado_por`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_moderacion_receta` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_moderacion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notificacion`
--

DROP TABLE IF EXISTS `notificacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notificacion` (
  `id_notificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `titulo` varchar(120) NOT NULL,
  `mensaje` varchar(500) NOT NULL,
  `id_receta` int(11) DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notificacion`),
  KEY `idx_notificacion_usuario` (`id_usuario`,`leida`),
  KEY `fk_notificacion_receta` (`id_receta`),
  CONSTRAINT `fk_notificacion_receta` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notificacion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `nutricion_ingrediente`
--

DROP TABLE IF EXISTS `nutricion_ingrediente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nutricion_ingrediente` (
  `id_ingrediente` int(11) NOT NULL,
  `fdc_id` int(11) DEFAULT NULL,
  `descripcion_usda` varchar(255) DEFAULT NULL,
  `kcal` decimal(8,2) NOT NULL DEFAULT 0.00,
  `proteina` decimal(8,2) NOT NULL DEFAULT 0.00,
  `carbohidratos` decimal(8,2) NOT NULL DEFAULT 0.00,
  `grasa` decimal(8,2) NOT NULL DEFAULT 0.00,
  `fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_ingrediente`),
  CONSTRAINT `fk_nutricion_ingrediente` FOREIGN KEY (`id_ingrediente`) REFERENCES `ingrediente` (`id_ingrediente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `paso`
--

DROP TABLE IF EXISTS `paso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paso` (
  `id_paso` int(11) NOT NULL AUTO_INCREMENT,
  `id_receta` int(11) NOT NULL,
  `numero_paso` int(10) unsigned NOT NULL,
  `descripcion` text NOT NULL,
  PRIMARY KEY (`id_paso`),
  UNIQUE KEY `id_receta` (`id_receta`,`numero_paso`),
  CONSTRAINT `paso_ibfk_1` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `perfil_usuario`
--

DROP TABLE IF EXISTS `perfil_usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `perfil_usuario` (
  `id_perfil` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(120) DEFAULT NULL,
  `edad` int(11) DEFAULT 0,
  `peso` decimal(6,2) DEFAULT 0.00,
  `altura` decimal(6,2) DEFAULT 0.00,
  `sexo` varchar(20) DEFAULT 'Hombre',
  `nivel_actividad` varchar(100) DEFAULT NULL,
  `indice_actividad` int(11) DEFAULT 0,
  `objetivo` varchar(100) DEFAULT NULL,
  `indice_meta` int(11) DEFAULT 0,
  `nivel_cocina` varchar(50) DEFAULT NULL,
  `tiempo_disponible` int(11) DEFAULT 0,
  `tiempos_comida` int(11) DEFAULT 3,
  `tmb` decimal(8,2) DEFAULT 0.00,
  `tdee` decimal(8,2) DEFAULT 0.00,
  `calorias_diarias` decimal(8,2) DEFAULT 0.00,
  `alergias` text DEFAULT NULL,
  `aversiones` text DEFAULT NULL,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_perfil`),
  UNIQUE KEY `id_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `plan_comida`
--

DROP TABLE IF EXISTS `plan_comida`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plan_comida` (
  `id_plan` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `tiempo` varchar(30) NOT NULL,
  `hora` time DEFAULT NULL,
  `id_receta` int(11) NOT NULL,
  `cocinada` tinyint(1) NOT NULL DEFAULT 0,
  `porciones` decimal(3,1) NOT NULL DEFAULT 1.0,
  PRIMARY KEY (`id_plan`),
  UNIQUE KEY `uq_plan_tiempo` (`id_usuario`,`fecha`,`tiempo`),
  KEY `idx_plan_receta` (`id_receta`),
  CONSTRAINT `fk_plan_receta` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_plan_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `receta`
--

DROP TABLE IF EXISTS `receta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receta` (
  `id_receta` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_receta_origen` int(11) DEFAULT NULL COMMENT 'Receta original de la que se creo una copia guardada',
  `nombre` varchar(150) NOT NULL,
  `porciones` int(10) unsigned NOT NULL,
  `tiempo_estimado` int(10) unsigned NOT NULL COMMENT 'Tiempo estimado en minutos',
  `nivel_dificultad` enum('principiante','intermedio','avanzado') NOT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_publicacion` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` enum('borrador','pendiente_revision','pendiente_resubida','publicada','rechazada') NOT NULL DEFAULT 'publicada',
  `visibilidad` enum('publico','privado') NOT NULL DEFAULT 'publico',
  `calorias_porcion` decimal(8,2) DEFAULT NULL,
  `proteinas_porcion` decimal(8,2) DEFAULT NULL,
  `carbohidratos_porcion` decimal(8,2) DEFAULT NULL,
  `grasas_porcion` decimal(8,2) DEFAULT NULL,
  PRIMARY KEY (`id_receta`),
  KEY `id_usuario` (`id_usuario`),
  KEY `id_receta_origen` (`id_receta_origen`),
  CONSTRAINT `receta_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `receta_ibfk_2` FOREIGN KEY (`id_receta_origen`) REFERENCES `receta` (`id_receta`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `receta_especia`
--

DROP TABLE IF EXISTS `receta_especia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receta_especia` (
  `id_receta` int(11) NOT NULL,
  `id_especia` int(11) NOT NULL,
  `cantidad` decimal(8,2) DEFAULT NULL,
  `unidad` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_receta`,`id_especia`),
  KEY `id_especia` (`id_especia`),
  CONSTRAINT `receta_especia_ibfk_1` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `receta_especia_ibfk_2` FOREIGN KEY (`id_especia`) REFERENCES `especia` (`id_especia`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_receta_especia_unidad_ins BEFORE INSERT ON receta_especia FOR EACH ROW
BEGIN
    IF NEW.unidad IS NOT NULL AND NOT unidad_permitida('especia', NEW.id_especia, 'receta', NEW.unidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unidad no permitida para esta especia en la receta';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_receta_especia_unidad_upd BEFORE UPDATE ON receta_especia FOR EACH ROW
BEGIN
    IF NEW.unidad IS NOT NULL AND NOT unidad_permitida('especia', NEW.id_especia, 'receta', NEW.unidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unidad no permitida para esta especia en la receta';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `receta_etiqueta`
--

DROP TABLE IF EXISTS `receta_etiqueta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receta_etiqueta` (
  `id_receta` int(11) NOT NULL,
  `id_etiqueta` int(11) NOT NULL,
  PRIMARY KEY (`id_receta`,`id_etiqueta`),
  KEY `id_etiqueta` (`id_etiqueta`),
  CONSTRAINT `receta_etiqueta_ibfk_1` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `receta_etiqueta_ibfk_2` FOREIGN KEY (`id_etiqueta`) REFERENCES `etiqueta` (`id_etiqueta`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `receta_guardada`
--

DROP TABLE IF EXISTS `receta_guardada`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receta_guardada` (
  `id_guardado` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_receta` int(11) DEFAULT NULL COMMENT 'NULL cuando el autor borró la receta y queda la copia',
  `fecha_guardado` datetime NOT NULL DEFAULT current_timestamp(),
  `copia` longtext DEFAULT NULL COMMENT 'Copia literal de la receta (JSON) guardada al borrarse la original',
  PRIMARY KEY (`id_guardado`),
  UNIQUE KEY `uk_usuario_receta` (`id_usuario`,`id_receta`),
  KEY `id_receta` (`id_receta`),
  CONSTRAINT `receta_guardada_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `receta_guardada_ibfk_2` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `receta_ingrediente`
--

DROP TABLE IF EXISTS `receta_ingrediente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receta_ingrediente` (
  `id_receta` int(11) NOT NULL,
  `id_ingrediente` int(11) NOT NULL,
  `cantidad` decimal(8,2) NOT NULL,
  `unidad` varchar(50) NOT NULL,
  `tipo` enum('principal','complementario') NOT NULL DEFAULT 'principal',
  PRIMARY KEY (`id_receta`,`id_ingrediente`),
  KEY `id_ingrediente` (`id_ingrediente`),
  CONSTRAINT `receta_ingrediente_ibfk_1` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `receta_ingrediente_ibfk_2` FOREIGN KEY (`id_ingrediente`) REFERENCES `ingrediente` (`id_ingrediente`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_receta_ingrediente_unidad_ins BEFORE INSERT ON receta_ingrediente FOR EACH ROW
BEGIN
    IF NOT unidad_permitida('ingrediente', NEW.id_ingrediente, 'receta', NEW.unidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unidad no permitida para este ingrediente en la receta';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_receta_ingrediente_unidad_upd BEFORE UPDATE ON receta_ingrediente FOR EACH ROW
BEGIN
    IF NOT unidad_permitida('ingrediente', NEW.id_ingrediente, 'receta', NEW.unidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unidad no permitida para este ingrediente en la receta';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `receta_utensilio`
--

DROP TABLE IF EXISTS `receta_utensilio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receta_utensilio` (
  `id_receta` int(11) NOT NULL,
  `id_utensilio` int(11) NOT NULL,
  PRIMARY KEY (`id_receta`,`id_utensilio`),
  KEY `id_utensilio` (`id_utensilio`),
  CONSTRAINT `receta_utensilio_ibfk_1` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `receta_utensilio_ibfk_2` FOREIGN KEY (`id_utensilio`) REFERENCES `utensilio` (`id_utensilio`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reporte_receta`
--

DROP TABLE IF EXISTS `reporte_receta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reporte_receta` (
  `id_reporte` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_receta` int(11) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  PRIMARY KEY (`id_reporte`),
  UNIQUE KEY `uk_reporte_usuario_receta` (`id_usuario`,`id_receta`),
  KEY `id_receta` (`id_receta`),
  CONSTRAINT `reporte_receta_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reporte_receta_ibfk_2` FOREIGN KEY (`id_receta`) REFERENCES `receta` (`id_receta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `unidad_medida`
--

DROP TABLE IF EXISTS `unidad_medida`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unidad_medida` (
  `id_unidad` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `abreviatura` varchar(10) DEFAULT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `defecto_alacena` tinyint(1) NOT NULL DEFAULT 0,
  `defecto_receta` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_unidad`),
  UNIQUE KEY `uq_unidad_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuario`
--

DROP TABLE IF EXISTS `usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `rol` enum('usuario','administrador') NOT NULL DEFAULT 'usuario',
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuario_utensilio`
--

DROP TABLE IF EXISTS `usuario_utensilio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuario_utensilio` (
  `id_usuario` int(11) NOT NULL,
  `id_utensilio` int(11) NOT NULL,
  PRIMARY KEY (`id_usuario`,`id_utensilio`),
  KEY `id_utensilio` (`id_utensilio`),
  CONSTRAINT `usuario_utensilio_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `usuario_utensilio_ibfk_2` FOREIGN KEY (`id_utensilio`) REFERENCES `utensilio` (`id_utensilio`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `utensilio`
--

DROP TABLE IF EXISTS `utensilio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `utensilio` (
  `id_utensilio` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_utensilio`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping routines for database 'db_recetas'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP FUNCTION IF EXISTS `unidad_permitida` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `unidad_permitida`(p_tipo VARCHAR(20), p_id INT, p_contexto VARCHAR(10), p_unidad VARCHAR(50)) RETURNS tinyint(1)
    READS SQL DATA
BEGIN
    DECLARE configuradas INT DEFAULT 0;
    DECLARE coincide INT DEFAULT 0;

    IF p_tipo = 'especia' THEN
        SELECT COUNT(*) INTO configuradas FROM especia_unidad
         WHERE id_especia = p_id AND contexto = p_contexto;
        SELECT COUNT(*) INTO coincide FROM especia_unidad eu
          JOIN unidad_medida u ON u.id_unidad = eu.id_unidad
         WHERE eu.id_especia = p_id AND eu.contexto = p_contexto AND u.nombre = p_unidad;
    ELSE
        SELECT COUNT(*) INTO configuradas FROM ingrediente_unidad
         WHERE id_ingrediente = p_id AND contexto = p_contexto;
        SELECT COUNT(*) INTO coincide FROM ingrediente_unidad iu
          JOIN unidad_medida u ON u.id_unidad = iu.id_unidad
         WHERE iu.id_ingrediente = p_id AND iu.contexto = p_contexto AND u.nombre = p_unidad;
    END IF;

    IF configuradas > 0 THEN
        RETURN coincide > 0;
    END IF;

    
    SELECT COUNT(*) INTO coincide FROM unidad_medida
     WHERE nombre = p_unidad
       AND ((p_contexto = 'alacena' AND defecto_alacena = 1)
         OR (p_contexto = 'receta'  AND defecto_receta = 1));
    RETURN coincide > 0;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `asignar_etiquetas` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `asignar_etiquetas`(IN p_id_receta INT)
BEGIN
    DELETE FROM receta_etiqueta WHERE id_receta = p_id_receta;

    INSERT INTO receta_etiqueta (id_receta, id_etiqueta)
    SELECT r.id_receta, e.id_etiqueta
    FROM receta r
    CROSS JOIN etiqueta e
    WHERE r.id_receta = p_id_receta
      AND (e.nivel_dificultad IS NULL OR e.nivel_dificultad = r.nivel_dificultad)
      AND (e.tiempo_min IS NULL OR r.tiempo_estimado >= e.tiempo_min)
      AND (e.tiempo_max IS NULL OR r.tiempo_estimado <= e.tiempo_max)
      AND (
          COALESCE(e.kcal_min, e.kcal_max, e.proteinas_g_min, e.proteinas_pct_min, e.proteinas_pct_max,
                   e.carbohidratos_pct_min, e.carbohidratos_pct_max, e.grasas_pct_min, e.grasas_pct_max) IS NULL
          OR (r.calorias_porcion > 0
              AND (e.kcal_min IS NULL OR r.calorias_porcion >= e.kcal_min)
              AND (e.kcal_max IS NULL OR r.calorias_porcion <= e.kcal_max)
              AND (e.proteinas_g_min IS NULL OR COALESCE(r.proteinas_porcion, 0) >= e.proteinas_g_min)
              AND (e.proteinas_pct_min IS NULL OR COALESCE(r.proteinas_porcion, 0) * 4 * 100 / r.calorias_porcion >= e.proteinas_pct_min)
              AND (e.proteinas_pct_max IS NULL OR COALESCE(r.proteinas_porcion, 0) * 4 * 100 / r.calorias_porcion <= e.proteinas_pct_max)
              AND (e.carbohidratos_pct_min IS NULL OR COALESCE(r.carbohidratos_porcion, 0) * 4 * 100 / r.calorias_porcion >= e.carbohidratos_pct_min)
              AND (e.carbohidratos_pct_max IS NULL OR COALESCE(r.carbohidratos_porcion, 0) * 4 * 100 / r.calorias_porcion <= e.carbohidratos_pct_max)
              AND (e.grasas_pct_min IS NULL OR COALESCE(r.grasas_porcion, 0) * 9 * 100 / r.calorias_porcion >= e.grasas_pct_min)
              AND (e.grasas_pct_max IS NULL OR COALESCE(r.grasas_porcion, 0) * 9 * 100 / r.calorias_porcion <= e.grasas_pct_max))
      );
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
