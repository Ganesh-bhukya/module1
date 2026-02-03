-- Database Schema for Real-time Polling System

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------
-- Tables
-- -----------------------------------------------------
DROP TABLE IF EXISTS `vote_logs`;
DROP TABLE IF EXISTS `vote_audit`; -- Cleanup old name if exists
DROP TABLE IF EXISTS `votes`;
DROP TABLE IF EXISTS `poll_options`;
DROP TABLE IF EXISTS `polls`;

CREATE TABLE `polls` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` TEXT NOT NULL,
  `status` ENUM('draft', 'active', 'closed') NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `poll_options` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `poll_id` INT UNSIGNED NOT NULL,
  `option_text` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `votes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `poll_id` INT UNSIGNED NOT NULL,
  `poll_option_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `status` ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `unique_vote` (`poll_id`, `ip_address`, `status`), 
  FOREIGN KEY (`poll_id`) REFERENCES `polls`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`poll_option_id`) REFERENCES `poll_options`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `vote_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vote_id` INT UNSIGNED NOT NULL,
  `action` ENUM('cast', 'revoked') NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `performed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`vote_id`) REFERENCES `votes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Stored Procedures
-- -----------------------------------------------------

DROP PROCEDURE IF EXISTS `sp_cast_vote`;
DELIMITER //
CREATE PROCEDURE `sp_cast_vote`(
    IN p_poll_id INT,
    IN p_option_id INT,
    IN p_ip_address VARCHAR(45)
)
BEGIN
    DECLARE v_vote_id INT;
    
    -- 1. Check if active vote already exists for this IP
    IF EXISTS (SELECT 1 FROM `votes` WHERE `poll_id` = p_poll_id AND `ip_address` = p_ip_address AND `status` = 'active') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vote already cast for this poll.';
    ELSE
        -- 2. Insert new vote
        INSERT INTO `votes` (`poll_id`, `poll_option_id`, `ip_address`, `status`)
        VALUES (p_poll_id, p_option_id, p_ip_address, 'active');
        
        SET v_vote_id = LAST_INSERT_ID();
        
        -- 3. Insert into vote_logs
        INSERT INTO `vote_logs` (`vote_id`, `action`, `ip_address`)
        VALUES (v_vote_id, 'cast', p_ip_address);
        
        -- Return success
        SELECT v_vote_id as vote_id, 'Vote cast successfully' as message;
    END IF;
END //
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_revoke_vote`;
DELIMITER //
CREATE PROCEDURE `sp_revoke_vote`(
    IN p_poll_id INT,
    IN p_ip_address VARCHAR(45)
)
BEGIN
    DECLARE v_vote_id INT;
    
    SELECT `id` INTO v_vote_id FROM `votes` 
    WHERE `poll_id` = p_poll_id AND `ip_address` = p_ip_address AND `status` = 'active' 
    LIMIT 1;
    
    IF v_vote_id IS NOT NULL THEN
        UPDATE `votes` SET `status` = 'revoked' WHERE `id` = v_vote_id;
        
        INSERT INTO `vote_logs` (`vote_id`, `action`, `ip_address`)
        VALUES (v_vote_id, 'revoked', p_ip_address);
        
        SELECT 'Vote revoked successfully' as message;
    ELSE
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No active vote found to revoke.';
    END IF;
END //
DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;
