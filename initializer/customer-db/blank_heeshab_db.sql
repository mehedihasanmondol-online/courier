-- mysqldump-php https://github.com/ifsnop/mysqldump-php
--
-- Host: localhost	Database: heeshab_customer_format
-- ------------------------------------------------------
-- Server version 	5.5.5-10.1.33-MariaDB
-- Date: Tue, 30 Jun 2020 15:51:15 +0600

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `about_page_videos`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `about_page_videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `source_key` text NOT NULL,
  `category` text NOT NULL,
  `title` text NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `about_page_videos`
--

LOCK TABLES `about_page_videos` WRITE;
/*!40000 ALTER TABLE `about_page_videos` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `about_page_videos` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `about_page_videos` with 0 row(s)
--

--
-- Table structure for table `accesses`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accesses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `type` varchar(250) DEFAULT NULL,
  `type_option` varchar(250) DEFAULT NULL,
  `value` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accesses`
--

LOCK TABLES `accesses` WRITE;
/*!40000 ALTER TABLE `accesses` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `accesses` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `accesses` with 0 row(s)
--

--
-- Table structure for table `account_information`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `account_information` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(250) DEFAULT NULL,
  `type_option` varchar(250) DEFAULT NULL,
  `source_id` varchar(250) DEFAULT NULL,
  `source_option` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `source_id` (`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_information`
--

LOCK TABLES `account_information` WRITE;
/*!40000 ALTER TABLE `account_information` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `account_information` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `account_information` with 0 row(s)
--

--
-- Table structure for table `accounts`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `document_id` varchar(250) DEFAULT NULL,
  `source_id` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `ending_balance_calculate` int(11) NOT NULL,
  `method` varchar(250) DEFAULT NULL,
  `advance_source` varchar(250) DEFAULT NULL,
  `account_source` varchar(250) DEFAULT NULL,
  `document_source` varchar(250) DEFAULT NULL,
  `note` text,
  `subjective_amount` double NOT NULL COMMENT 'its means. how many transaction amount for this account amount',
  PRIMARY KEY (`id`),
  KEY `document_id` (`document_id`),
  KEY `source_id` (`source_id`),
  KEY `branch_id` (`branch_id`),
  KEY `account_source` (`account_source`),
  KEY `document_source` (`document_source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts`
--

LOCK TABLES `accounts` WRITE;
/*!40000 ALTER TABLE `accounts` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `accounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `accounts` with 0 row(s)
--

--
-- Table structure for table `accounts_categories`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_categories`
--

LOCK TABLES `accounts_categories` WRITE;
/*!40000 ALTER TABLE `accounts_categories` DISABLE KEYS */;
SET autocommit=0;
INSERT INTO `accounts_categories` VALUES (1,'Enterprise','2019-12-21 10:41:33',1),(2,'ISP','2019-12-21 12:19:13',1),(3,'Financial','2020-02-03 10:39:10',1),(4,'Trading','2020-04-25 10:37:33',1);
/*!40000 ALTER TABLE `accounts_categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `accounts_categories` with 4 row(s)
--

--
-- Table structure for table `accounts_ending_balances`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts_ending_balances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `source_id` varchar(250) DEFAULT NULL,
  `account_id` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `time` datetime NOT NULL,
  `branch_id` varchar(250) DEFAULT NULL,
  `method` varchar(250) DEFAULT NULL,
  `document_source_wise_total` text,
  `total_debit` double NOT NULL,
  `total_credit` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `source_id` (`source_id`),
  KEY `account_id` (`account_id`),
  KEY `time` (`time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_ending_balances`
--

LOCK TABLES `accounts_ending_balances` WRITE;
/*!40000 ALTER TABLE `accounts_ending_balances` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `accounts_ending_balances` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `accounts_ending_balances` with 0 row(s)
--

--
-- Table structure for table `accounts_maps`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts_maps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `accounts_category` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_maps`
--

LOCK TABLES `accounts_maps` WRITE;
/*!40000 ALTER TABLE `accounts_maps` DISABLE KEYS */;
SET autocommit=0;
INSERT INTO `accounts_maps` VALUES (1,'Enterprise','2019-12-11 09:39:22',1,'1'),(2,'ISp','2019-12-11 10:41:29',2,''),(3,'ISP','2019-12-21 12:19:27',1,'2'),(4,'Financial','2020-02-03 10:39:21',1,'3'),(5,'Trading','2020-04-25 10:37:43',1,'4');
/*!40000 ALTER TABLE `accounts_maps` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `accounts_maps` with 5 row(s)
--

--
-- Table structure for table `activities`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `affected_id` varchar(250) DEFAULT NULL,
  `action` varchar(250) DEFAULT NULL,
  `device` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `description` text,
  PRIMARY KEY (`id`),
  KEY `time` (`time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activities`
--

LOCK TABLES `activities` WRITE;
/*!40000 ALTER TABLE `activities` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `activities` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `activities` with 0 row(s)
--

--
-- Table structure for table `authorize_tokens`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `authorize_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `token` varchar(250) DEFAULT NULL,
  `user_id` varchar(250) DEFAULT NULL,
  `expire` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `authorize_tokens`
--

LOCK TABLES `authorize_tokens` WRITE;
/*!40000 ALTER TABLE `authorize_tokens` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `authorize_tokens` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `authorize_tokens` with 0 row(s)
--

--
-- Table structure for table `authorized_documents`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `authorized_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `document_row_id` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `authorized_documents`
--

LOCK TABLES `authorized_documents` WRITE;
/*!40000 ALTER TABLE `authorized_documents` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `authorized_documents` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `authorized_documents` with 0 row(s)
--

--
-- Table structure for table `bank_cash_initial_amounts`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_cash_initial_amounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bank_id` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `description` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `bank_id` (`bank_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_cash_initial_amounts`
--

LOCK TABLES `bank_cash_initial_amounts` WRITE;
/*!40000 ALTER TABLE `bank_cash_initial_amounts` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `bank_cash_initial_amounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `bank_cash_initial_amounts` with 0 row(s)
--

--
-- Table structure for table `bank_cashes`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_cashes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bank_id` varchar(250) DEFAULT NULL,
  `name` text,
  `account_number` varchar(250) DEFAULT NULL,
  `type` varchar(250) DEFAULT NULL,
  `description` text,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `balance` double NOT NULL,
  `source` varchar(250) DEFAULT NULL COMMENT 'customer or vendor user id',
  PRIMARY KEY (`id`),
  KEY `bank_id` (`bank_id`),
  KEY `source` (`source`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_cashes`
--

LOCK TABLES `bank_cashes` WRITE;
/*!40000 ALTER TABLE `bank_cashes` DISABLE KEYS */;
SET autocommit=0;
INSERT INTO `bank_cashes` VALUES (16,'010000000001600000000010000000001000000000000000000000000000000000','Cash 1','1','cash','','2020-05-14 13:21:19',1,0,''),(17,'010000000001700000000010000000001000000000000000000000000000000000','Cash 2','2','cash','','2020-06-09 12:06:47',1,0,''),(18,'010000000001800000000010000000001000000000000000000000000000000000','Self account w','1','self','For any type user','2020-05-21 13:16:34',1,0,''),(19,'010000000001900000000010000000001000000000000000000000000000000000','Bkash','1779282747','mobile_bank','','2020-06-19 06:05:48',1,0,'');
/*!40000 ALTER TABLE `bank_cashes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `bank_cashes` with 4 row(s)
--

--
-- Table structure for table `branch_bank_cashes`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branch_bank_cashes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `bank_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branch_bank_cashes`
--

LOCK TABLES `branch_bank_cashes` WRITE;
/*!40000 ALTER TABLE `branch_bank_cashes` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `branch_bank_cashes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `branch_bank_cashes` with 0 row(s)
--

--
-- Table structure for table `branch_item_increments`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branch_item_increments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `branch_item_id` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `unit_id` varchar(250) DEFAULT NULL,
  `flat_amount` double NOT NULL,
  `date` date NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `price` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  KEY `branch_item_id` (`branch_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branch_item_increments`
--

LOCK TABLES `branch_item_increments` WRITE;
/*!40000 ALTER TABLE `branch_item_increments` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `branch_item_increments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `branch_item_increments` with 0 row(s)
--

--
-- Table structure for table `branch_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branch_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `branch_item_id` varchar(250) DEFAULT NULL,
  `stock` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `average_rate` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  KEY `branch_item_id` (`branch_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branch_items`
--

LOCK TABLES `branch_items` WRITE;
/*!40000 ALTER TABLE `branch_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `branch_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `branch_items` with 0 row(s)
--

--
-- Table structure for table `branches`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `member_id` varchar(250) DEFAULT NULL,
  `name` text,
  `contact_number` varchar(250) DEFAULT NULL,
  `country` varchar(250) DEFAULT NULL,
  `post_code` varchar(250) DEFAULT NULL,
  `email` varchar(250) DEFAULT NULL,
  `web_address` varchar(250) DEFAULT NULL,
  `address` text,
  `since` varchar(250) DEFAULT NULL,
  `number_of_employee` varchar(250) DEFAULT NULL,
  `banner` text,
  `logo` text,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `recurring_service_cron_date` date NOT NULL,
  `service_notification_cron_date` date NOT NULL,
  `due_notification_cron_date` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `branches` with 0 row(s)
--

--
-- Table structure for table `business_categories`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) DEFAULT NULL,
  `settings` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `accounts_map` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_categories`
--

LOCK TABLES `business_categories` WRITE;
/*!40000 ALTER TABLE `business_categories` DISABLE KEYS */;
SET autocommit=0;
INSERT INTO `business_categories` VALUES (1,'Enterprise','Array',2,'2019-10-05 11:04:25',''),(2,'Enterprise','{\"sms\":{\"rate\":\"0\",\"handler\":1,\"invoice\":1,\"invoice_minimum_amount\":\"500\",\"service\":0,\"service_minimum_amount\":\"500\"},\"share_description\":1,\"recurring_service\":0,\"service_notification\":0,\"due_notification\":0,\"multiple_branch\":0,\"pos\":0,\"invoice_bill_options\":{\"vat\":0,\"commission\":0,\"labor_cost\":0,\"special_item\":0,\"transport\":0},\"required_documents\":{\"cash_sale\":1,\"sale_return\":0,\"cash_bill\":1,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"receipt\":0,\"service\":0},\"document_authorization\":{\"cash_sale\":0,\"sale_return\":0,\"cash_bill\":0,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"collection\":0,\"payment\":0,\"service\":0},\"pos_print_width\":{\"active\":\"custom\",\"regular\":\"300\",\"custom\":\"400\"}}',2,'2019-10-05 11:05:10',''),(3,'ISP','{\"sms\":{\"rate\":\"0\",\"handler\":1,\"invoice\":0,\"invoice_minimum_amount\":\"500\",\"service\":1,\"service_minimum_amount\":\"300\"},\"share_description\":1,\"recurring_service\":0,\"service_notification\":0,\"due_notification\":0,\"multiple_branch\":0,\"pos\":0,\"invoice_bill_options\":{\"vat\":0,\"commission\":0,\"labor_cost\":0,\"special_item\":0,\"transport\":0},\"required_documents\":{\"cash_sale\":0,\"sale_return\":0,\"cash_bill\":0,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"receipt\":0,\"service\":1},\"document_authorization\":{\"cash_sale\":0,\"sale_return\":0,\"cash_bill\":0,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"collection\":0,\"payment\":0,\"service\":1},\"pos_print_width\":{\"active\":\"regular\",\"regular\":\"300\",\"custom\":\"400\"}}',2,'2019-10-05 11:06:33',''),(4,'Enterprise','{\"sms\":{\"rate\":\"1\",\"handler\":1,\"invoice\":1,\"invoice_minimum_amount\":\"500\",\"service\":1,\"service_minimum_amount\":\"500\"},\"recurring_service\":0,\"service_notification\":0,\"due_notification\":0,\"multiple_branch\":0,\"pos\":0,\"invoice_bill_options\":{\"vat\":0,\"commission\":0,\"labor_cost\":0,\"special_item\":0,\"transport\":0},\"required_documents\":{\"cash_sale\":1,\"sale_return\":0,\"cash_bill\":1,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"receipt\":0,\"service\":0},\"document_authorization\":{\"cash_sale\":0,\"sale_return\":0,\"cash_bill\":0,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"collection\":0,\"payment\":0,\"service\":0},\"pos_print_width\":{\"active\":\"regular\",\"regular\":\"300\",\"custom\":\"400\"}}',1,'2019-10-05 18:02:07','1'),(5,'ISP','{\"sms\":{\"rate\":\"0.50\",\"handler\":1,\"invoice\":0,\"invoice_minimum_amount\":\"500\",\"service\":1,\"service_minimum_amount\":\"500\"},\"recurring_service\":0,\"service_notification\":0,\"due_notification\":0,\"multiple_branch\":0,\"pos\":0,\"invoice_bill_options\":{\"vat\":0,\"commission\":0,\"labor_cost\":0,\"special_item\":0,\"transport\":0},\"required_documents\":{\"cash_sale\":1,\"sale_return\":0,\"cash_bill\":1,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"receipt\":0,\"service\":1},\"document_authorization\":{\"cash_sale\":0,\"sale_return\":0,\"cash_bill\":0,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"collection\":0,\"payment\":0,\"service\":0}}',1,'2019-10-05 18:02:54','3'),(6,'Business category 3','{\"sms\":{\"rate\":\"0\",\"handler\":0,\"invoice\":0,\"invoice_minimum_amount\":\"500\",\"service\":0,\"service_minimum_amount\":\"500\"},\"recurring_service\":0,\"service_notification\":0,\"due_notification\":0,\"multiple_branch\":0,\"pos\":0,\"invoice_bill_options\":{\"vat\":0,\"commission\":0,\"labor_cost\":0,\"special_item\":0,\"transport\":0},\"required_documents\":{\"cash_sale\":1,\"sale_return\":0,\"cash_bill\":1,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"receipt\":0,\"service\":0},\"document_authorization\":{\"cash_sale\":0,\"sale_return\":0,\"cash_bill\":0,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"collection\":0,\"payment\":0,\"service\":0},\"pos_print_width\":{\"active\":\"regular\",\"regular\":\"300\",\"custom\":\"400\"}}',1,'2019-12-11 13:39:51','2'),(7,'Trading','{\"sms\":{\"rate\":\"0\",\"handler\":0,\"invoice\":0,\"invoice_minimum_amount\":\"500\",\"service\":0,\"service_minimum_amount\":\"500\"},\"recurring_service\":0,\"service_notification\":0,\"due_notification\":0,\"multiple_branch\":0,\"pos\":0,\"invoice_bill_options\":{\"vat\":0,\"commission\":0,\"labor_cost\":0,\"special_item\":0,\"transport\":0},\"required_documents\":{\"cash_sale\":1,\"sale_return\":0,\"cash_bill\":1,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"receipt\":1,\"service\":0},\"document_authorization\":{\"cash_sale\":0,\"sale_return\":0,\"cash_bill\":0,\"bill_return\":0,\"distribution_bill\":0,\"transfer_bill\":0,\"collection\":0,\"payment\":0,\"service\":0}}',1,'2020-04-25 15:32:12','5');
/*!40000 ALTER TABLE `business_categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `business_categories` with 7 row(s)
--

--
-- Table structure for table `categories`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) DEFAULT NULL,
  `parent_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `categories` with 0 row(s)
--

--
-- Table structure for table `controllers`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `controllers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `member_id` varchar(250) DEFAULT NULL,
  `name` varchar(250) DEFAULT NULL,
  `mobile` varchar(250) DEFAULT NULL,
  `email` varchar(250) DEFAULT NULL,
  `password` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `joining_date` datetime NOT NULL,
  `nid` text,
  `basic_salary` double NOT NULL,
  `designation` varchar(250) DEFAULT NULL,
  `second_contact` varchar(250) DEFAULT NULL,
  `blood_group` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `image` text,
  `department` varchar(250) DEFAULT NULL,
  `address` text,
  `signature_switch` int(11) NOT NULL,
  `signature` text,
  `login_schedule_switch` int(11) NOT NULL,
  `login_schedule` text,
  `token_user` int(11) NOT NULL,
  `authorize_token` varchar(250) DEFAULT NULL,
  `sub_domain` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `mobile` (`mobile`),
  KEY `email` (`email`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `controllers`
--

LOCK TABLES `controllers` WRITE;
/*!40000 ALTER TABLE `controllers` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `controllers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `controllers` with 0 row(s)
--

--
-- Table structure for table `cron_reports`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cron_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cron_type` varchar(250) DEFAULT NULL,
  `user_id` varchar(250) DEFAULT NULL,
  `status` int(11) NOT NULL,
  `report` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `short_message` text,
  `solutioner` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cron_type` (`cron_type`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cron_reports`
--

LOCK TABLES `cron_reports` WRITE;
/*!40000 ALTER TABLE `cron_reports` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `cron_reports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `cron_reports` with 0 row(s)
--

--
-- Table structure for table `custom_software_appointments`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_software_appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text,
  `mobile` varchar(250) DEFAULT NULL,
  `company_name` text,
  `address` text,
  `meeting_time_start` datetime NOT NULL,
  `meeting_time_end` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `custom_software_appointments`
--

LOCK TABLES `custom_software_appointments` WRITE;
/*!40000 ALTER TABLE `custom_software_appointments` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `custom_software_appointments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `custom_software_appointments` with 0 row(s)
--

--
-- Table structure for table `customer_vendors`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_vendors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `user_id` varchar(250) DEFAULT NULL,
  `member_id` varchar(250) DEFAULT NULL,
  `name` varchar(250) DEFAULT NULL,
  `company_name` varchar(250) DEFAULT NULL,
  `email` varchar(250) DEFAULT NULL,
  `mobile` varchar(250) DEFAULT NULL,
  `address_line_1` text,
  `address_line_2` text,
  `area` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `image` text,
  `nid` text,
  `trade_license` text,
  `balance` double NOT NULL,
  `referrer` varchar(250) DEFAULT NULL,
  `referral_bonus_level` int(11) NOT NULL,
  `sms_balance` double NOT NULL,
  `database_update` int(11) NOT NULL,
  `database_update_time` datetime NOT NULL,
  `database_update_message` text,
  `business_category` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `member_id` (`member_id`),
  KEY `company_name` (`company_name`),
  KEY `referrer` (`referrer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_vendors`
--

LOCK TABLES `customer_vendors` WRITE;
/*!40000 ALTER TABLE `customer_vendors` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `customer_vendors` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `customer_vendors` with 0 row(s)
--

--
-- Table structure for table `deleted_invoice_bills`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deleted_invoice_bills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `document_row_id_of` varchar(250) DEFAULT NULL,
  `creator_id` varchar(250) DEFAULT NULL,
  `net_payable_amount` double NOT NULL,
  `total_paid_amount` double NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `document_row_id_of` (`document_row_id_of`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deleted_invoice_bills`
--

LOCK TABLES `deleted_invoice_bills` WRITE;
/*!40000 ALTER TABLE `deleted_invoice_bills` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `deleted_invoice_bills` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `deleted_invoice_bills` with 0 row(s)
--

--
-- Table structure for table `devices`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `ip` varchar(250) DEFAULT NULL,
  `device_info` text,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `devices`
--

LOCK TABLES `devices` WRITE;
/*!40000 ALTER TABLE `devices` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `devices` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `devices` with 0 row(s)
--

--
-- Table structure for table `distribute_bill_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `distribute_bill_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `rate` double NOT NULL,
  `quantity` double NOT NULL,
  `flat_quantity` double NOT NULL,
  `unit_id` varchar(250) DEFAULT NULL,
  `line_total` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `purchase_rate` double NOT NULL,
  `purchase_rate_line_total` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `distribute_bill_items`
--

LOCK TABLES `distribute_bill_items` WRITE;
/*!40000 ALTER TABLE `distribute_bill_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `distribute_bill_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `distribute_bill_items` with 0 row(s)
--

--
-- Table structure for table `distribute_bills`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `distribute_bills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `document_row_id_of` varchar(250) DEFAULT NULL COMMENT 'root bill/distribution bill row id',
  `receiver_id` varchar(250) DEFAULT NULL,
  `net_payable_amount` double NOT NULL,
  `issue_date` date NOT NULL,
  `round_amount` double NOT NULL,
  `total_paid_amount` double NOT NULL,
  `note` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `purchase_rate_net_payable_amount` double NOT NULL,
  `purchase_rate_round_amount` double NOT NULL,
  `payment_modes` text,
  `bank_reconciliation` int(11) NOT NULL,
  `creator_id` varchar(250) DEFAULT NULL,
  `bank_reconciliation_type` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `document_row_id_of` (`document_row_id_of`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `distribute_bills`
--

LOCK TABLES `distribute_bills` WRITE;
/*!40000 ALTER TABLE `distribute_bills` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `distribute_bills` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `distribute_bills` with 0 row(s)
--

--
-- Table structure for table `document_base_stocks`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `document_base_stocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `document_row_id` varchar(250) DEFAULT NULL,
  `stock` double NOT NULL,
  `rate` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  KEY `item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document_base_stocks`
--

LOCK TABLES `document_base_stocks` WRITE;
/*!40000 ALTER TABLE `document_base_stocks` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `document_base_stocks` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `document_base_stocks` with 0 row(s)
--

--
-- Table structure for table `document_helpers`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `document_helpers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `document_type` varchar(250) DEFAULT NULL,
  `document_type_option` varchar(250) DEFAULT NULL,
  `type` varchar(250) DEFAULT NULL,
  `value` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document_helpers`
--

LOCK TABLES `document_helpers` WRITE;
/*!40000 ALTER TABLE `document_helpers` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `document_helpers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `document_helpers` with 0 row(s)
--

--
-- Table structure for table `documents`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `document_id` varchar(250) DEFAULT NULL,
  `type` varchar(250) DEFAULT NULL,
  `type_option` varchar(250) DEFAULT NULL,
  `member_id` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `authorization_status` int(11) NOT NULL,
  `payment_status` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_id` (`document_id`),
  KEY `branch_id` (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `documents` with 0 row(s)
--

--
-- Table structure for table `dynamic_pages`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dynamic_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(250) DEFAULT NULL,
  `name` text,
  `title` text,
  `description` text,
  `content` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `label` (`label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dynamic_pages`
--

LOCK TABLES `dynamic_pages` WRITE;
/*!40000 ALTER TABLE `dynamic_pages` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `dynamic_pages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `dynamic_pages` with 0 row(s)
--

--
-- Table structure for table `dynamic_report_templates`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dynamic_report_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text,
  `template` text,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dynamic_report_templates`
--

LOCK TABLES `dynamic_report_templates` WRITE;
/*!40000 ALTER TABLE `dynamic_report_templates` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `dynamic_report_templates` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `dynamic_report_templates` with 0 row(s)
--

--
-- Table structure for table `features`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `features` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `heading` text,
  `description` text,
  `image` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `features`
--

LOCK TABLES `features` WRITE;
/*!40000 ALTER TABLE `features` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `features` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `features` with 0 row(s)
--

--
-- Table structure for table `gdn_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gdn_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `invoice_document_row_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gdn_items`
--

LOCK TABLES `gdn_items` WRITE;
/*!40000 ALTER TABLE `gdn_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `gdn_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `gdn_items` with 0 row(s)
--

--
-- Table structure for table `gdns`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gdns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `note` text,
  `remarks` text,
  `issue_date` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gdns`
--

LOCK TABLES `gdns` WRITE;
/*!40000 ALTER TABLE `gdns` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `gdns` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `gdns` with 0 row(s)
--

--
-- Table structure for table `invoice_bill_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_bill_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `unit_id` varchar(250) DEFAULT NULL,
  `quantity` double NOT NULL,
  `flat_quantity` double NOT NULL,
  `rate` double NOT NULL,
  `line_total` double NOT NULL,
  `labor_cost` double NOT NULL,
  `commission` double NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `commission_amount` double NOT NULL,
  `commission_type` varchar(250) DEFAULT NULL,
  `vat` double NOT NULL,
  `vat_amount` double NOT NULL,
  `vat_type` varchar(250) DEFAULT NULL,
  `grand_line_total` double NOT NULL,
  `rate_per_unit` double NOT NULL,
  `distribution_amount` double NOT NULL COMMENT 'distribution quantity  as this line unit id/not default unit',
  `return_quantity` double NOT NULL,
  `purchase_price_data` text,
  `line_purchase_price` double NOT NULL,
  `tax_account_id` varchar(250) DEFAULT NULL,
  `labor_cost_amount` double NOT NULL,
  `labor_cost_type` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_bill_items`
--

LOCK TABLES `invoice_bill_items` WRITE;
/*!40000 ALTER TABLE `invoice_bill_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `invoice_bill_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `invoice_bill_items` with 0 row(s)
--

--
-- Table structure for table `invoice_bill_return_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_bill_return_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `document_row_id_of` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `unit_id` varchar(250) DEFAULT NULL,
  `quantity` double NOT NULL,
  `flat_quantity` double NOT NULL,
  `rate` double NOT NULL,
  `line_total` double NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_bill_return_items`
--

LOCK TABLES `invoice_bill_return_items` WRITE;
/*!40000 ALTER TABLE `invoice_bill_return_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `invoice_bill_return_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `invoice_bill_return_items` with 0 row(s)
--

--
-- Table structure for table `invoice_bill_returns`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_bill_returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `document_row_id` varchar(250) DEFAULT NULL,
  `document_row_id_of` varchar(250) DEFAULT NULL,
  `issue_date` datetime NOT NULL,
  `net_payable_amount` double NOT NULL,
  `round_amount` double NOT NULL,
  `policy_reduce` double NOT NULL,
  `total_fine` double NOT NULL,
  `note` text,
  `remarks` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `grand_total` double NOT NULL,
  `total_policy_reduce` double NOT NULL,
  `total_paid_amount` double NOT NULL,
  `paid_amount_of_root` double NOT NULL COMMENT 'Total paid amount of this root document invoice or bill',
  `payment_modes` text,
  `bank_reconciliation` int(11) NOT NULL,
  `bank_reconciliation_type` varchar(250) DEFAULT NULL,
  `support_document_row_id` varchar(250) DEFAULT NULL COMMENT 'The withdrawal document row id which is provide payment proof of this return document',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `document_row_id_of` (`document_row_id_of`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_bill_returns`
--

LOCK TABLES `invoice_bill_returns` WRITE;
/*!40000 ALTER TABLE `invoice_bill_returns` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `invoice_bill_returns` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `invoice_bill_returns` with 0 row(s)
--

--
-- Table structure for table `invoice_bill_transports`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_bill_transports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `transport` varchar(250) DEFAULT NULL,
  `cost_type` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_bill_transports`
--

LOCK TABLES `invoice_bill_transports` WRITE;
/*!40000 ALTER TABLE `invoice_bill_transports` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `invoice_bill_transports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `invoice_bill_transports` with 0 row(s)
--

--
-- Table structure for table `invoice_bills`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_bills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `receiver_id` varchar(250) DEFAULT NULL,
  `grand_total` double NOT NULL,
  `actual_total_price` double NOT NULL,
  `total_vat` double NOT NULL,
  `total_labor_cost` double NOT NULL,
  `total_transport_cost` double NOT NULL,
  `total_commission` double NOT NULL,
  `net_payable_amount` double NOT NULL,
  `round_amount` double NOT NULL,
  `issue_date` datetime NOT NULL,
  `due_day` varchar(250) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `note` text,
  `discount` double NOT NULL,
  `discount_type` varchar(250) DEFAULT NULL,
  `flat_discount` double NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `total_paid_amount` double NOT NULL,
  `creator_id` varchar(250) DEFAULT NULL,
  `total_return_amount` double NOT NULL,
  `distribution_status` int(11) NOT NULL,
  `payment_modes` text,
  `bank_reconciliation` int(11) NOT NULL,
  `bank_reconciliation_type` varchar(250) DEFAULT NULL,
  `notify_date` date NOT NULL,
  `item_discounts` text,
  `total_purchase_price` double NOT NULL,
  `withdrawal_paid_amount` double NOT NULL COMMENT 'total return back payment amount',
  `net_withdrawal_amount` double NOT NULL COMMENT 'total return back amount by return delete',
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `receiver_id` (`receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_bills`
--

LOCK TABLES `invoice_bills` WRITE;
/*!40000 ALTER TABLE `invoice_bills` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `invoice_bills` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `invoice_bills` with 0 row(s)
--

--
-- Table structure for table `item_bonus_quantities`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `item_bonus_quantities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` varchar(250) DEFAULT NULL,
  `minimum` int(11) NOT NULL,
  `bonus` int(11) NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_bonus_quantities`
--

LOCK TABLES `item_bonus_quantities` WRITE;
/*!40000 ALTER TABLE `item_bonus_quantities` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `item_bonus_quantities` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `item_bonus_quantities` with 0 row(s)
--

--
-- Table structure for table `item_specifications`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `item_specifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `special_item_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `name` text,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `special_item_id` (`special_item_id`),
  KEY `item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_specifications`
--

LOCK TABLES `item_specifications` WRITE;
/*!40000 ALTER TABLE `item_specifications` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `item_specifications` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `item_specifications` with 0 row(s)
--

--
-- Table structure for table `item_units`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `item_units` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` varchar(250) DEFAULT NULL,
  `unit_name` text,
  `unit_amount` double NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_units`
--

LOCK TABLES `item_units` WRITE;
/*!40000 ALTER TABLE `item_units` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `item_units` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `item_units` with 0 row(s)
--

--
-- Table structure for table `items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `name` text,
  `code` varchar(250) DEFAULT NULL,
  `category` varchar(250) DEFAULT NULL,
  `selling_price` double NOT NULL,
  `purchase_price` double NOT NULL,
  `offer_price` double NOT NULL,
  `barcode` varchar(250) DEFAULT NULL,
  `image` text NOT NULL,
  `notification_switch` int(11) NOT NULL,
  `notification_amount` double NOT NULL,
  `vat_type` varchar(250) DEFAULT NULL,
  `vat_amount` double NOT NULL,
  `sale_labor_cost_type` varchar(250) DEFAULT NULL,
  `sale_labor_cost_amount` double NOT NULL,
  `purchase_labor_cost_type` varchar(250) NOT NULL,
  `purchase_labor_cost_amount` double NOT NULL,
  `sale_commission_type` varchar(250) NOT NULL,
  `sale_commission_amount` double NOT NULL,
  `purchase_commission_type` varchar(250) NOT NULL,
  `purchase_commission_amount` double NOT NULL,
  `default_unit_id` varchar(250) DEFAULT NULL,
  `preview_unit_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `for_sale` int(11) NOT NULL,
  `for_purchase` int(11) NOT NULL,
  `stock_trace` int(11) NOT NULL,
  `first_in_first_out` int(11) NOT NULL,
  `average_price_day` int(11) NOT NULL,
  `tax_account_id` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `code` (`code`),
  KEY `category` (`category`),
  KEY `barcode` (`barcode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `items`
--

LOCK TABLES `items` WRITE;
/*!40000 ALTER TABLE `items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `items` with 0 row(s)
--

--
-- Table structure for table `last_updates`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `last_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(250) DEFAULT NULL,
  `type_option` varchar(250) DEFAULT NULL,
  `value` text,
  `user_row_id` varchar(250) DEFAULT NULL,
  `device` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `source` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `option` (`type_option`),
  KEY `user_id` (`user_row_id`),
  KEY `source` (`source`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `last_updates`
--

LOCK TABLES `last_updates` WRITE;
/*!40000 ALTER TABLE `last_updates` DISABLE KEYS */;
SET autocommit=0;
INSERT INTO `last_updates` VALUES (1,'bank_cash','user_id','19','1','1','2019-09-12 23:59:22','');
/*!40000 ALTER TABLE `last_updates` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `last_updates` with 1 row(s)
--

--
-- Table structure for table `manufacture_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `manufacture_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `type` varchar(250) DEFAULT NULL COMMENT 'raw_material/finished_goods',
  `item_id` varchar(250) DEFAULT NULL,
  `rate` double NOT NULL,
  `quantity` double NOT NULL,
  `flat_quantity` double NOT NULL,
  `line_total` double NOT NULL,
  `unit_id` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `purchase_price_data` text,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manufacture_items`
--

LOCK TABLES `manufacture_items` WRITE;
/*!40000 ALTER TABLE `manufacture_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `manufacture_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `manufacture_items` with 0 row(s)
--

--
-- Table structure for table `manufactures`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `manufactures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `issue_date` date NOT NULL,
  `note` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `creator_id` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manufactures`
--

LOCK TABLES `manufactures` WRITE;
/*!40000 ALTER TABLE `manufactures` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `manufactures` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `manufactures` with 0 row(s)
--

--
-- Table structure for table `map_sources`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_sources` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) DEFAULT NULL,
  `parent_id` varchar(250) DEFAULT NULL,
  `comment` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `source_icon` text,
  `source_type` varchar(250) DEFAULT NULL,
  `negative` varchar(250) DEFAULT NULL,
  `transaction_type` varchar(250) DEFAULT NULL,
  `fixed` int(11) NOT NULL,
  `advance_type` varchar(250) DEFAULT NULL,
  `category_id` varchar(250) DEFAULT NULL COMMENT 'accounts_category_id',
  `dependency` varchar(250) DEFAULT NULL COMMENT 'when delete account source with advance_type then delete document source by this dependecy',
  `additional_name` varchar(250) DEFAULT NULL,
  `map_source_id` varchar(250) DEFAULT NULL COMMENT 'its a long id for offline new sales taxes',
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  KEY `source_type` (`source_type`),
  KEY `category` (`category_id`),
  KEY `map_source_id` (`map_source_id`)
) ENGINE=InnoDB AUTO_INCREMENT=709 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `map_sources`
--

LOCK TABLES `map_sources` WRITE;
/*!40000 ALTER TABLE `map_sources` DISABLE KEYS */;
SET autocommit=0;
INSERT INTO `map_sources` VALUES (1,'Assets','0','12',1,'2019-06-08 19:05:23','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(2,'Bank and cash','1','8',1,'2019-06-08 19:06:42','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(3,'Invoice','0','9',1,'2019-06-08 19:06:55','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(4,'Discont','3','7',2,'2019-06-08 19:07:06','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(5,'Discont (1)','4','7',1,'2019-06-08 19:07:06','<i class=\"material-icons\">assignment_return</i>','document','0','debit',0,'','','','',''),(6,'Discont (2)','4','7',1,'2019-06-08 19:07:06','<i class=\"material-icons\">assignment_returned</i>','document','0','credit',0,'','','','',''),(7,'Labor cost','3','9',2,'2019-06-10 17:16:18','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(8,'Labor cost (positive)','7','9',1,'2019-06-10 17:16:18','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(9,'Labor cost (negative)','7','9',1,'2019-06-10 17:16:18','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(10,'Cash','1','7',2,'2019-06-10 17:28:34','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(11,'Branch item','0','7',1,'2019-06-11 23:22:54','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(12,'Stock add','11','7',2,'2019-06-11 23:23:21','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(13,'Stock add (positive)','12','7',1,'2019-06-11 23:23:21','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(14,'Stock add (negative)','12','7',1,'2019-06-11 23:23:21','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(15,'Stock','11','7',2,'2019-06-11 23:41:58','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(16,'Stock (positive)','15','7',1,'2019-06-11 23:41:58','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(17,'Stock (negative)','15','7',1,'2019-06-11 23:41:58','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(18,'Stock increment','11','7',1,'2019-06-11 23:56:53','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(19,'Stock increment (positive)','18','7',1,'2019-06-11 23:56:53','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(20,'Stock increment (negative)','18','7',1,'2019-06-11 23:56:53','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(21,'Bank cash','0','7',1,'2019-06-11 23:58:33','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(22,'Amount','21','7',1,'2019-06-11 23:58:49','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(23,'Amount (positive)','22','7',1,'2019-06-11 23:58:49','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(24,'Amount (negative)','22','7',1,'2019-06-11 23:58:49','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(25,'CS net payable amount','3','8',1,'2019-06-13 22:39:37','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(26,'CS net payable amount (positive)','25','8',1,'2019-06-13 22:39:37','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(27,'CS net payable amount (negative)','25','8',1,'2019-06-13 22:39:37','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(28,'CS labor cost','3','8',1,'2019-06-13 22:39:53','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(29,'CS labor cost (positive)','28','8',1,'2019-06-13 22:39:53','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(30,'CS labor cost (negative)','28','8',1,'2019-06-13 22:39:53','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(31,'CS transport cost','3','8',1,'2019-06-13 22:40:07','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(32,'CS transport cost (positive)','31','8',1,'2019-06-13 22:40:07','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(33,'CS transport cost (negative)','31','8',1,'2019-06-13 22:40:07','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(34,'CS commission','3','7',1,'2019-06-13 22:40:20','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(35,'CS commission (positive)','34','7',1,'2019-06-13 22:40:20','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(36,'CS commission (negative)','34','7',1,'2019-06-13 22:40:20','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(37,'CS discount','3','8',1,'2019-06-13 22:40:37','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(38,'CS discount (positive)','37','8',1,'2019-06-13 22:40:37','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(39,'CS discount (negative)','37','8',1,'2019-06-13 22:40:37','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(40,'CS item','3','8',1,'2019-06-13 22:40:49','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(41,'CS item (positive)','40','8',1,'2019-06-13 22:40:49','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(42,'CS item (negative)','40','8',1,'2019-06-13 22:40:49','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(43,'Bill','0','11',1,'2019-06-13 22:41:30','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(44,'CB net payable amount','43','11',1,'2019-06-13 22:41:53','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(45,'CB net payable amount (positive)','44','11',1,'2019-06-13 22:41:53','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(46,'CB net payable amount (negative)','44','11',1,'2019-06-13 22:41:53','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(47,'CB labor cost','43','11',1,'2019-06-13 22:42:13','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(48,'CB labor cost (positive)','47','11',1,'2019-06-13 22:42:13','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(49,'CB labor cost (negative)','47','11',1,'2019-06-13 22:42:13','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(50,'CB transport cost','43','11',1,'2019-06-13 22:42:24','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(51,'CB transport cost (positive)','50','11',1,'2019-06-13 22:42:24','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(52,'CB transport cost (negative)','50','11',1,'2019-06-13 22:42:24','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(53,'CB commission','43','11',1,'2019-06-13 22:42:35','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(54,'CB commission (positive)','53','11',1,'2019-06-13 22:42:35','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(55,'CB commission (negative)','53','11',1,'2019-06-13 22:42:35','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(56,'CB discount','43','11',1,'2019-06-13 22:42:45','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(57,'CB discount (positive)','56','11',1,'2019-06-13 22:42:45','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(58,'CB discount (negative)','56','11',1,'2019-06-13 22:42:45','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(59,'CB item','43','11',1,'2019-06-13 22:42:55','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(60,'CB item (positive)','59','11',1,'2019-06-13 22:42:55','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(61,'CB item (negative)','59','11',1,'2019-06-13 22:42:55','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(62,'Collection','3','8',1,'2019-06-14 17:15:07','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(63,'Collection (positive)','62','8',1,'2019-06-14 17:15:07','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(64,'Collection (negative)','62','8',1,'2019-06-14 17:15:07','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(65,'Payment','43','11',1,'2019-06-14 17:15:49','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(66,'Payment (positive)','65','11',1,'2019-06-14 17:15:49','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(67,'Payment (negative)','65','11',1,'2019-06-14 17:15:49','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(68,'Return net payable amount','3','8',1,'2019-06-15 03:18:53','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(69,'Return net payable amount (positive)','68','8',1,'2019-06-15 03:18:53','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(70,'Return net payable amount (negative)','68','8',1,'2019-06-15 03:18:53','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(71,'Return item','3','8',1,'2019-06-15 03:19:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(72,'Return item (positive)','71','8',1,'2019-06-15 03:19:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(73,'Return item (negative)','71','8',1,'2019-06-15 03:19:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(74,'Return fine','3','8',1,'2019-06-15 03:19:21','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(75,'Return fine (positive)','74','8',1,'2019-06-15 03:19:21','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(76,'Return fine (negative)','74','8',1,'2019-06-15 03:19:21','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(77,'Return net payable amount','43','8',2,'2019-06-15 03:19:58','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(78,'Return net payable amount (positive)','77','8',1,'2019-06-15 03:19:58','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(79,'Return net payable amount (negative)','77','8',1,'2019-06-15 03:19:58','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(80,'Return net payable amount','43','11',1,'2019-06-15 03:20:21','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(81,'Return net payable amount (positive)','80','11',1,'2019-06-15 03:20:21','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(82,'Return net payable amount (negative)','80','11',1,'2019-06-15 03:20:21','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(83,'Return item','43','11',1,'2019-06-15 03:20:35','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(84,'Return item (positive)','83','11',1,'2019-06-15 03:20:35','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(85,'Return item (negative)','83','11',1,'2019-06-15 03:20:35','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(86,'Return fine','43','11',1,'2019-06-15 03:20:49','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(87,'Return fine (positive)','86','11',1,'2019-06-15 03:20:49','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(88,'Return fine (negative)','86','11',1,'2019-06-15 03:20:49','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(89,'Return payment','3','8',1,'2019-06-15 16:02:46','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(90,'Return payment (positive)','89','8',1,'2019-06-15 16:02:46','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(91,'Return payment (negative)','89','8',1,'2019-06-15 16:02:46','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(92,'Return collection','43','11',1,'2019-06-15 16:03:11','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(93,'Return collection (positive)','92','11',1,'2019-06-15 16:03:11','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(94,'Return collection (negative)','92','11',1,'2019-06-15 16:03:11','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(95,'CS vat','3','5',1,'2019-06-21 12:59:31','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(96,'CS vat (positive)','95','5',1,'2019-06-21 12:59:31','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','sale_tax',''),(97,'CS vat (negative)','95','5',1,'2019-06-21 12:59:31','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(98,'CB vat','43','6',1,'2019-06-21 12:59:57','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(99,'CB vat (positive)','98','6',1,'2019-06-21 12:59:57','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(100,'CB vat (negative)','98','6',1,'2019-06-21 12:59:57','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','purchase_tax',''),(101,'DN net payable amount','43','6',1,'2019-06-26 22:10:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(102,'DN net payable amount (positive)','101','6',1,'2019-06-26 22:10:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(103,'DN net payable amount (negative)','101','6',1,'2019-06-26 22:10:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(104,'DN round amount','43','6',1,'2019-06-26 22:10:21','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(105,'DN round amount (positive)','104','6',1,'2019-06-26 22:10:21','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(106,'DN round amount (negative)','104','6',1,'2019-06-26 22:10:21','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(107,'DN purchase rate net payable amount','43','6',1,'2019-06-26 22:10:41','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(108,'DN purchase rate net payable amount (positive)','107','6',1,'2019-06-26 22:10:41','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(109,'DN purchase rate net payable amount (negative)','107','6',1,'2019-06-26 22:10:41','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(110,'DN purchase rate round amount','43','6',1,'2019-06-26 22:10:53','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(111,'DN purchase rate round amount (positive)','110','6',1,'2019-06-26 22:10:53','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(112,'DN purchase rate round amount (negative)','110','6',1,'2019-06-26 22:10:53','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(113,'DN item','43','6',1,'2019-06-26 22:11:04','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(114,'DN item (positive)','113','6',1,'2019-06-26 22:11:04','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(115,'DN item (negative)','113','6',1,'2019-06-26 22:11:04','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(116,'DT net payable amount','43','6',1,'2019-06-26 22:11:16','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(117,'DT net payable amount (positive)','116','6',1,'2019-06-26 22:11:16','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(118,'DT net payable amount (negative)','116','6',1,'2019-06-26 22:11:16','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(119,'DT round amount','43','6',1,'2019-06-26 22:11:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(120,'DT round amount (positive)','119','6',1,'2019-06-26 22:11:27','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(121,'DT round amount (negative)','119','6',1,'2019-06-26 22:11:27','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(122,'DT purchase rate net payable amount','43','6',1,'2019-06-26 22:11:39','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(123,'DT purchase rate net payable amount (positive)','122','6',1,'2019-06-26 22:11:39','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(124,'DT purchase rate net payable amount (negative)','122','6',1,'2019-06-26 22:11:39','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(125,'DT purchase rate round amount','43','6',1,'2019-06-26 22:12:38','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(126,'DT purchase rate round amount (positive)','125','6',1,'2019-06-26 22:12:38','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(127,'DT purchase rate round amount (negative)','125','6',1,'2019-06-26 22:12:38','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(128,'DT item','43','6',1,'2019-06-26 22:12:49','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(129,'DT item (positive)','128','6',1,'2019-06-26 22:12:49','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(130,'DT item (negative)','128','6',1,'2019-06-26 22:12:49','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(131,'Distributed bill memo','43','6',2,'2019-06-27 22:17:14','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(132,'Distributed bill memo (positive)','131','6',1,'2019-06-27 22:17:14','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(133,'Distributed bill memo (negative)','131','6',1,'2019-06-27 22:17:14','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(134,'Distributed bill payment','43','6',1,'2019-06-27 22:20:23','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(135,'Distributed bill payment (positive)','134','6',1,'2019-06-27 22:20:23','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(136,'Distributed bill payment (negative)','134','6',1,'2019-06-27 22:20:23','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(137,'TB net payable amount','43','6',1,'2019-07-01 02:02:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(138,'TB net payable amount (positive)','137','6',1,'2019-07-01 02:02:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(139,'TB net payable amount (negative)','137','6',1,'2019-07-01 02:02:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(140,'TB round amount','43','6',1,'2019-07-01 02:02:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(141,'TB round amount (positive)','140','6',1,'2019-07-01 02:02:27','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(142,'TB round amount (negative)','140','6',1,'2019-07-01 02:02:27','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(143,'TB item','43','6',1,'2019-07-01 02:02:39','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(144,'TB item (positive)','143','6',1,'2019-07-01 02:02:39','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(145,'TB item (negative)','143','6',1,'2019-07-01 02:02:39','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(146,'TDB net payable amount','43','6',1,'2019-07-01 02:02:51','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(147,'TDB net payable amount (positive)','146','6',1,'2019-07-01 02:02:51','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(148,'TDB net payable amount (negative)','146','6',1,'2019-07-01 02:02:51','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(149,'TDB round amount','43','6',1,'2019-07-01 02:03:03','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(150,'TDB round amount (positive)','149','6',1,'2019-07-01 02:03:03','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(151,'TDB round amount (negative)','149','6',1,'2019-07-01 02:03:03','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(152,'TDB item','43','6',1,'2019-07-01 02:03:14','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(153,'TDB item (positive)','152','6',1,'2019-07-01 02:03:14','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(154,'TDB item (negative)','152','6',1,'2019-07-01 02:03:14','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(155,'Transferred bill payment','43','6',1,'2019-07-01 02:03:25','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(156,'Transferred bill payment (positive)','155','6',1,'2019-07-01 02:03:25','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(157,'Transferred bill payment (negative)','155','6',1,'2019-07-01 02:03:25','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(158,'CS actual total amount','3','5',1,'2019-07-01 12:04:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(159,'CS actual total amount (positive)','158','5',1,'2019-07-01 12:04:27','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(160,'CS actual total amount (negative)','158','5',1,'2019-07-01 12:04:27','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(161,'Return actual total amount','3','5',1,'2019-07-01 12:05:15','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(162,'Return actual total amount (positive)','161','5',1,'2019-07-01 12:05:15','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(163,'Return actual total amount (negative)','161','5',1,'2019-07-01 12:05:15','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(164,'CB actual total amount','43','6',1,'2019-07-01 12:05:41','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(165,'CB actual total amount (positive)','164','6',1,'2019-07-01 12:05:41','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(166,'CB actual total amount (negative)','164','6',1,'2019-07-01 12:05:41','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(167,'Return actual total amount','43','6',1,'2019-07-01 12:05:56','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(168,'Return actual total amount (positive)','167','6',1,'2019-07-01 12:05:56','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(169,'Return actual total amount (negative)','167','6',1,'2019-07-01 12:05:56','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(170,'Receipt','0','7',1,'2019-07-03 01:20:26','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(171,'Snack','170','7',2,'2019-07-03 01:20:36','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(172,'Snack (positive)','171','7',1,'2019-07-03 01:20:36','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(173,'Snack (negative)','171','7',1,'2019-07-03 01:20:36','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(174,'Office cost','170','7',2,'2019-07-03 01:20:48','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(175,'Office cost (positive)','174','7',1,'2019-07-03 01:20:48','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(176,'Office cost (negative)','174','7',1,'2019-07-03 01:20:48','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(177,'Current bill','170','7',2,'2019-07-03 01:21:15','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(178,'Current bill (positive)','177','7',1,'2019-07-03 01:21:15','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(179,'Current bill (negative)','177','7',1,'2019-07-03 01:21:15','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(180,'Collection','170','7',2,'2019-07-03 13:51:46','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(181,'Collection (positive)','180','7',1,'2019-07-03 13:51:46','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(182,'Collection (negative)','180','7',1,'2019-07-03 13:51:46','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(183,'Payment','170','7',2,'2019-07-03 13:51:57','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(184,'Payment (positive)','183','7',1,'2019-07-03 13:51:57','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(185,'Payment (negative)','183','7',1,'2019-07-03 13:51:57','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(186,'Advance payment','170','7',2,'2019-07-03 17:12:23','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(187,'Advance payment (positive)','186','7',1,'2019-07-03 17:12:23','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(188,'Advance payment (negative)','186','7',1,'2019-07-03 17:12:23','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(189,'Advance collection','170','7',2,'2019-07-03 17:12:47','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(190,'Advance collection (positive)','189','7',1,'2019-07-03 17:12:47','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(191,'Advance collection (negative)','189','7',1,'2019-07-03 17:12:47','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(192,'Owner equity','0','8',1,'2019-07-06 23:35:56','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(193,'Capital','192','8',1,'2019-07-10 11:50:45','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(194,'Liability','0','12',1,'2019-07-10 11:51:26','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(195,'Liability','194','12',1,'2019-07-10 11:53:52','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(196,'Amount','11','13',1,'2019-07-10 17:27:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(197,'Amount (positive)','196','13',1,'2019-07-10 17:27:27','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(198,'Amount (negative)','196','13',1,'2019-07-10 17:27:27','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(199,'Account receivable','0','14',2,'2019-07-10 18:18:01','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(200,'Account receivable','1','14',1,'2019-07-10 18:18:12','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(201,'Service','0','15',1,'2019-08-19 22:32:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(202,'Sms','201','15',2,'2019-08-19 22:32:45','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(203,'Sms (positive)','202','15',1,'2019-08-19 22:32:45','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(204,'Sms (negative)','202','15',1,'2019-08-19 22:32:45','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(205,'Hosting','201','15',2,'2019-08-19 22:33:03','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(206,'Hosting (positive)','205','15',1,'2019-08-19 22:33:03','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(207,'Hosting (negative)','205','15',1,'2019-08-19 22:33:03','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(208,'Backup','201','15',2,'2019-08-19 22:33:16','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(209,'Backup (positive)','208','15',1,'2019-08-19 22:33:16','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(210,'Backup (negative)','208','15',1,'2019-08-19 22:33:16','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(211,'Collection','201','15',1,'2019-08-20 16:43:00','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(212,'Collection (positive)','211','15',1,'2019-08-20 16:43:00','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(213,'Collection (negative)','211','15',1,'2019-08-20 16:43:00','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(214,'1 Referral bonus','201','15',1,'2019-08-20 18:35:41','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(215,'1 Referral bonus (positive)','214','15',1,'2019-08-20 18:35:41','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(216,'1 Referral bonus (negative)','214','15',1,'2019-08-20 18:35:41','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(217,'2 Referral bonus','201','15',1,'2019-08-20 18:35:56','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(218,'2 Referral bonus (positive)','217','15',1,'2019-08-20 18:35:56','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(219,'2 Referral bonus (negative)','217','15',1,'2019-08-20 18:35:56','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(220,'3 Referral bonus','201','15',1,'2019-08-20 18:36:14','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(221,'3 Referral bonus (positive)','220','15',1,'2019-08-20 18:36:14','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(222,'3 Referral bonus (negative)','220','15',1,'2019-08-20 18:36:14','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(223,'Customer withdrawal','170','16',2,'2019-09-03 19:49:58','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(224,'Customer withdrawal (positive)','223','16',1,'2019-09-03 19:49:58','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(225,'Customer withdrawal (negative)','223','16',1,'2019-09-03 19:49:58','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(226,'Vendor withdrawal','170','16',2,'2019-09-03 19:51:34','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(227,'Vendor withdrawal (positive)','226','16',1,'2019-09-03 19:51:34','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(228,'Vendor withdrawal (negative)','226','16',1,'2019-09-03 19:51:34','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(229,'SMS','0','17',1,'2019-09-11 18:47:48','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(230,'Recharge amount','229','17',1,'2019-09-11 18:48:05','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(231,'Recharge amount (positive)','230','17',1,'2019-09-11 18:48:05','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(232,'Recharge amount (negative)','230','17',1,'2019-09-11 18:48:05','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(233,'Collection','229','17',1,'2019-09-11 18:48:19','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(234,'Collection (positive)','233','17',1,'2019-09-11 18:48:19','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(235,'Collection (negative)','233','17',1,'2019-09-11 18:48:19','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(236,'Other','0','9',2,'2019-11-30 17:55:07','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(237,'Other','1','21',1,'2019-12-16 11:24:51','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(238,'Other 1`','237','21',1,'2019-12-16 11:25:15','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(239,'Other 2','237','21',1,'2019-12-16 11:25:26','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(240,'Income','0','22',1,'2019-12-16 12:40:16','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(241,'Expenses','0','23',1,'2019-12-16 12:40:40','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(242,'Entertainment','240','24',2,'2019-12-16 12:43:07','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(243,'Service','240','25',2,'2019-12-16 12:43:37','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(244,'Advance collection','240','26',2,'2019-12-16 12:44:21','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(245,'Office rent','241','23',2,'2019-12-16 12:44:44','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(246,'Snack','241','23',2,'2019-12-16 12:44:59','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(247,'Tour','241','23',2,'2019-12-16 12:45:16','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(248,'Entertainment','241','23',2,'2019-12-16 12:46:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(249,'Operating expense','241','23',2,'2019-12-16 12:46:54','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(250,'Cost of good sold','241','23',2,'2019-12-16 12:47:10','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(251,'Entertainment','170','Receipt',2,'2019-12-16 15:47:02','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(252,'Entertainment (positive)','251','Receipt',1,'2019-12-16 15:47:02','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(253,'Entertainment (negative)','251','Receipt',1,'2019-12-16 15:47:02','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(254,'Service','170','Receipt',2,'2019-12-16 15:48:15','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(255,'Service (positive)','254','Receipt',1,'2019-12-16 15:48:15','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(256,'Service (negative)','254','Receipt',1,'2019-12-16 15:48:15','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(257,'Operating expense','170','Receipt',2,'2019-12-16 15:48:28','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(258,'Operating expense (positive)','257','Receipt',1,'2019-12-16 15:48:28','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(259,'Operating expense (negative)','257','Receipt',1,'2019-12-16 15:48:28','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(260,'Lunch','170','details',2,'2019-12-16 17:56:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(261,'Lunch (positive)','260','details',1,'2019-12-16 17:56:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(262,'Lunch (negative)','260','details',1,'2019-12-16 17:56:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(263,'Lunch','170','details',2,'2019-12-16 18:06:15','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(264,'Lunch (positive)','263','details',1,'2019-12-16 18:06:15','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(265,'Lunch (negative)','263','details',1,'2019-12-16 18:06:15','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(266,'Lunch','170','details',2,'2019-12-16 18:07:12','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(267,'Lunch (positive)','266','details',1,'2019-12-16 18:07:12','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(268,'Lunch (negative)','266','details',1,'2019-12-16 18:07:12','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(269,'Paper cost','170','detials',2,'2019-12-16 18:09:42','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(270,'Paper cost (positive)','269','detials',1,'2019-12-16 18:09:42','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(271,'Paper cost (negative)','269','detials',1,'2019-12-16 18:09:42','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(272,'Lunch','170','DEscript for lunch',2,'2019-12-16 18:30:48','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(273,'Lunch (positive)','272','DEscript for lunch',1,'2019-12-16 18:30:48','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(274,'Lunch (negative)','272','DEscript for lunch',1,'2019-12-16 18:30:48','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(275,'Lunch','248','DEscript for lunch',1,'2019-12-16 18:30:48','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(276,'Journey','170','DEscript for journey',2,'2019-12-16 18:33:07','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(277,'Journey (positive)','276','DEscript for journey',1,'2019-12-16 18:33:07','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(278,'Journey (negative)','276','DEscript for journey',1,'2019-12-16 18:33:07','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(279,'Journey','248','DEscript for journey',1,'2019-12-16 18:33:07','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(280,'ABCD','170','DEscript for journey',2,'2019-12-16 20:24:36','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(281,'ABCD (positive)','280','DEscript for journey',1,'2019-12-16 20:24:36','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(282,'ABCD (negative)','280','DEscript for journey',1,'2019-12-16 20:24:36','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(283,'ABCD','248','DEscript for journey',1,'2019-12-16 20:24:36','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(284,'ABC','170','DEscript for journey',2,'2019-12-16 20:28:51','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(285,'ABC (positive)','284','DEscript for journey',1,'2019-12-16 20:28:51','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(286,'ABC (negative)','284','DEscript for journey',1,'2019-12-16 20:28:51','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(287,'ABC','248','DEscript for journey',1,'2019-12-16 20:28:51','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(288,'Entertainment','0','Entertainment',2,'2019-12-17 15:18:36','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(289,'Entertainment','170','Entertainment',2,'2019-12-17 15:18:55','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(290,'Entertainment (positive)','289','Entertainment',1,'2019-12-17 15:18:55','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(291,'Entertainment (negative)','289','Entertainment',1,'2019-12-17 15:18:55','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(292,'Entertainment','241','Entertainment',1,'2019-12-17 15:19:19','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(293,'Consart','170','details',2,'2019-12-17 15:20:52','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(294,'Consart (positive)','293','details',1,'2019-12-17 15:20:52','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(295,'Consart (negative)','293','details',1,'2019-12-17 15:20:52','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(296,'Consart','292','details',1,'2019-12-17 15:20:52','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(297,'Picnic','170','details',2,'2019-12-17 15:22:18','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(298,'Picnic (positive)','297','details',1,'2019-12-17 15:22:18','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(299,'Picnic (negative)','297','details',1,'2019-12-17 15:22:18','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(300,'Picnic','292','details',1,'2019-12-17 15:22:18','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(301,'Journey','170','details',2,'2019-12-17 15:30:30','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(302,'Journey (positive)','301','details',1,'2019-12-17 15:30:30','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(303,'Journey (negative)','301','details',1,'2019-12-17 15:30:30','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(304,'Journey','292','details',1,'2019-12-17 15:30:30','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(305,'Masti','170','detials',2,'2019-12-17 15:35:56','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(306,'Masti (positive)','305','detials',1,'2019-12-17 15:35:56','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(307,'Masti (negative)','305','detials',1,'2019-12-17 15:35:56','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(308,'Masti','292','detials',1,'2019-12-17 15:35:56','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(309,'Sales','240','',2,'2019-12-17 15:39:33','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(310,'Income','240','income details',1,'2019-12-17 15:42:39','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(311,'Sales','170','sales',2,'2019-12-17 15:44:00','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(312,'Sales (positive)','311','sales',1,'2019-12-17 15:44:00','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(313,'Sales (negative)','311','sales',1,'2019-12-17 15:44:00','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(314,'Sales','310','sales',2,'2019-12-17 15:44:00','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(315,'Other income','240','income',1,'2019-12-18 09:33:41','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(316,'Other income','170','income',1,'2019-12-18 09:42:15','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','','','',''),(317,'Other income (positive)','316','income',1,'2019-12-18 09:42:15','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','','','',''),(318,'Other income (negative)','316','income',1,'2019-12-18 09:42:15','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','','','',''),(319,'Advance collection 2','170','income',2,'2019-12-18 09:45:33','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','','','',''),(320,'Advance collection 2 (positive)','319','income',1,'2019-12-18 09:45:33','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','','','',''),(321,'Advance collection 2 (negative)','319','income',1,'2019-12-18 09:45:33','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','','','',''),(322,'Advance collection 2','315','income',1,'2019-12-18 09:45:33','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','','','',''),(323,'Sales','310','income',1,'2019-12-18 09:49:36','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','','','',''),(324,'Assets','0','first',1,'2019-12-21 11:34:05','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(325,'Income','0','n',1,'2019-12-21 12:33:50','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(326,'Expenses','0','e',1,'2019-12-21 12:34:00','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(327,'Entertainment','326','e',1,'2019-12-21 12:34:13','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(328,'Operational expense','326','e',1,'2019-12-21 12:34:24','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(329,'Income','325','i',1,'2019-12-21 12:34:43','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(330,'Bank and cash','324','bc',1,'2019-12-21 12:35:12','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(331,'Sales','329','s',1,'2019-12-21 13:10:13','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(332,'Tour','170','t',2,'2019-12-21 14:53:41','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','1','','',''),(333,'Tour (positive)','332','t',1,'2019-12-21 14:53:41','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','1','','',''),(334,'Tour (negative)','332','t',1,'2019-12-21 14:53:41','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','1','','',''),(335,'Tour','327','t',2,'2019-12-21 14:53:42','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','1','','',''),(336,'Tour','170','t',2,'2019-12-21 14:56:44','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','1','','',''),(337,'Tour (positive)','336','t',1,'2019-12-21 14:56:44','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','1','','',''),(338,'Tour (negative)','336','t',1,'2019-12-21 14:56:44','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','1','','',''),(339,'Tour','327','t',2,'2019-12-21 14:56:44','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','1','','',''),(340,'Tour','170','t',2,'2019-12-21 19:14:51','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','1','','',''),(341,'Tour (positive)','340','t',1,'2019-12-21 19:14:51','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','1','','',''),(342,'Tour (negative)','340','t',1,'2019-12-21 19:14:51','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','1','','',''),(343,'Tour','327','t',2,'2019-12-21 19:14:51','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','1','','',''),(344,'Tour','170','t',2,'2019-12-21 19:27:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','1','','',''),(345,'Tour (positive)','344','t',1,'2019-12-21 19:27:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','1','','',''),(346,'Tour (negative)','344','t',1,'2019-12-21 19:27:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','1','','',''),(347,'Tour','327','t',1,'2019-12-21 19:27:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(348,'Snack','170','s',2,'2019-12-21 22:45:20','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','1','','',''),(349,'Snack (positive)','348','s',1,'2019-12-21 22:45:20','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','1','','',''),(350,'Snack (negative)','348','s',1,'2019-12-21 22:45:20','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','1','','',''),(351,'Snack','328','s',2,'2019-12-21 22:45:20','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(352,'Operational expense','170','o',2,'2019-12-21 22:47:14','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(353,'Operational expense (positive)','352','o',1,'2019-12-21 22:47:14','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(354,'Operational expense (negative)','352','o',1,'2019-12-21 22:47:14','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(355,'Snack','170','s',2,'2019-12-21 22:48:14','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','1','','',''),(356,'Snack (positive)','355','s',1,'2019-12-21 22:48:14','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','1','','',''),(357,'Snack (negative)','355','s',1,'2019-12-21 22:48:14','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','1','','',''),(358,'Snack','328','s',1,'2019-12-21 22:48:14','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(359,'Journey','327','j',2,'2019-12-22 11:41:58','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(360,'Journey','170','j',2,'2019-12-22 11:41:58','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','1','359','',''),(361,'Journey (positive)','360','j',1,'2019-12-22 11:41:58','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','1','359','',''),(362,'Journey (negative)','360','j',1,'2019-12-22 11:41:58','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','1','359','',''),(363,'Journey','327','j',1,'2019-12-22 11:48:40','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(364,'Journey','170','j',2,'2019-12-22 11:48:40','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','1','363','',''),(365,'Journey (positive)','364','j',1,'2019-12-22 11:48:40','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','1','363','',''),(366,'Journey (negative)','364','j',1,'2019-12-22 11:48:40','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','1','363','',''),(367,'Cost of goods sold','326','Major expense',1,'2019-12-22 14:32:26','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(368,'Purchase','367','p',1,'2019-12-22 14:32:50','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(369,'Other','324','o',2,'2019-12-23 14:07:26','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(370,'Labor cost','329','l',1,'2019-12-26 14:08:42','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(371,'Transport cost','329','t',1,'2019-12-26 14:08:58','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(372,'Labor cost','368','l',2,'2019-12-26 14:22:51','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(373,'Labor cost','367','l',1,'2019-12-26 14:23:16','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(374,'Transport cost','367','l',1,'2019-12-26 14:23:27','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(375,'Purchase vat','367','l',1,'2019-12-26 14:24:40','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(376,'Operating expense','326','o',1,'2019-12-28 10:22:46','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(377,'Operating expense','170','o',1,'2019-12-28 10:23:21','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(378,'Operating expense (positive)','377','o',1,'2019-12-28 10:23:21','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(379,'Operating expense (negative)','377','o',1,'2019-12-28 10:23:21','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(380,'Snack','376','s',1,'2019-12-28 10:25:01','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(381,'Journey','376','',1,'2019-12-28 10:25:56','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(382,'Rent','376','r',1,'2019-12-28 10:35:23','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(383,'Rent','170','r',2,'2019-12-28 10:35:23','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','1','382','',''),(384,'Rent (positive)','383','r',1,'2019-12-28 10:35:23','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','1','382','',''),(385,'Rent (negative)','383','r',1,'2019-12-28 10:35:23','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','1','382','',''),(386,'Accessories new','376','',1,'2019-12-28 10:35:43','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','1','','',''),(387,'Accessories new','170','',2,'2019-12-28 10:35:43','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','1','386','',''),(388,'Accessories new (positive)','387','',1,'2019-12-28 10:35:43','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','1','386','',''),(389,'Accessories new (negative)','387','',1,'2019-12-28 10:35:43','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','1','386','',''),(390,'Initial','324','o',1,'2019-12-30 10:56:42','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(391,'Opening balance','390','o',1,'2019-12-30 11:10:52','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(392,'Opening item','390','o',1,'2019-12-30 11:11:13','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(393,'Expected Payments from Customers','324','Ex',1,'2019-12-30 11:11:38','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(394,'Accounts Receivable','393','Acr',1,'2019-12-30 11:11:58','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(395,'Vendor Prepayments and Vendor Credits','324','Vpr',1,'2019-12-30 11:13:14','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(396,'Accounts payable','395','Apr',2,'2019-12-30 11:13:49','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(398,'Cash','330','c',2,'2019-12-30 11:48:03','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','1','010000000000600000000010000000001000000000000000000000000000000000','',''),(399,'Liabilities','0','l',1,'2019-12-30 13:56:27','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(400,'Expected Payments to Vendors','399','expv',1,'2019-12-30 13:56:57','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(401,'Accounts Payable','400','ap',1,'2019-12-30 13:57:14','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(402,'Collection','170','c',1,'2020-01-01 11:20:24','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(403,'Collection (positive)','402','c',1,'2020-01-01 11:20:24','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(404,'Collection (negative)','402','c',1,'2020-01-01 11:20:24','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(405,'Payment','170','p',1,'2020-01-01 11:20:33','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(406,'Payment (positive)','405','p',1,'2020-01-01 11:20:33','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(407,'Payment (negative)','405','p',1,'2020-01-01 11:20:33','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(408,'Service income','201','si',1,'2020-01-01 11:25:10','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(409,'Service income (positive)','408','si',1,'2020-01-01 11:25:10','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(410,'Service income (negative)','408','si',1,'2020-01-01 11:25:10','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(411,'Service income','325','si',1,'2020-01-01 11:25:54','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(412,'Other income','325','oi',1,'2020-01-01 11:26:28','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','1','','',''),(413,'Hosting','411','h',1,'2020-01-01 11:35:27','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','1','','',''),(414,'Hosting','201','h',2,'2020-01-01 11:35:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'in','1','413','',''),(415,'Hosting (positive)','414','h',1,'2020-01-01 11:35:27','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'in','1','413','',''),(416,'Hosting (negative)','414','h',1,'2020-01-01 11:35:27','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'in','1','413','',''),(417,'Bkash','330','b',2,'2020-01-07 11:41:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','1','010000000000700000000010000000001000000000000000000000000000000000','',''),(418,'CS total purchase price','3','tp',1,'2020-01-08 15:31:58','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(419,'CS total purchase price (positive)','418','tp',1,'2020-01-08 15:31:58','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(420,'CS total purchase price (negative)','418','tp',1,'2020-01-08 15:31:58','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(421,'Assets','0','a',1,'2020-02-03 10:41:24','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(422,'Bank and cash','421','bac',1,'2020-02-03 10:41:46','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(423,'Expected Payments from Customers','421','e',1,'2020-02-03 10:42:15','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(424,'Accounts Receivable','423','ar',1,'2020-02-03 10:42:29','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(425,'Cash','422','',2,'2020-02-03 10:47:41','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','3','010000000000800000000010000000001000000000000000000000000000000000','',''),(426,'Bkash','422','',2,'2020-02-03 10:47:54','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','3','010000000000900000000010000000001000000000000000000000000000000000','',''),(427,'Cash','422','a',1,'2020-02-03 10:54:35','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','3','010000000001000000000010000000001000000000000000000000000000000000','',''),(428,'Bkash','422','b',1,'2020-02-03 10:55:49','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','3','010000000001100000000010000000001000000000000000000000000000000000','',''),(429,'Income','0','i',1,'2020-02-04 10:02:01','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(430,'Income','429','i',1,'2020-02-04 10:02:09','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(431,'Sales','430','s',1,'2020-02-04 10:02:22','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(432,'Cash enterprise','330','',1,'2020-02-06 10:59:29','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','1','010000000001200000000010000000001000000000000000000000000000000000','',''),(433,'Duch bangla bank','422','dcsc',1,'2020-02-27 13:06:20','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','3','010000000001300000000010000000001000000000000000000000000000000000','',''),(434,'Expenses','0','',1,'2020-02-29 10:12:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(435,'Operating expense','434','',1,'2020-02-29 10:12:22','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(436,'Liabilities','0','',1,'2020-02-29 10:17:23','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(437,'Liabilities','436','',1,'2020-02-29 10:17:36','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(438,'snack','435','',2,'2020-02-29 10:20:37','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(439,'snack','170','',2,'2020-02-29 10:20:37','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','438','',''),(440,'snack (positive)','439','',1,'2020-02-29 10:20:37','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','438','',''),(441,'snack (negative)','439','',1,'2020-02-29 10:20:37','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','438','',''),(442,'Short term','437','',1,'2020-02-29 10:49:36','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(443,'Long term','437','',1,'2020-02-29 10:50:09','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','3','','',''),(444,'Snack','435','',2,'2020-02-29 10:52:02','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(445,'Snack','170','',2,'2020-02-29 10:52:02','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','444','',''),(446,'Snack (positive)','445','',1,'2020-02-29 10:52:02','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','444','',''),(447,'Snack (negative)','445','',1,'2020-02-29 10:52:02','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','444','',''),(448,'Tour','435','',2,'2020-02-29 11:40:15','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(449,'Tour','170','',2,'2020-02-29 11:40:15','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','448','',''),(450,'Tour (positive)','449','',1,'2020-02-29 11:40:15','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','448','',''),(451,'Tour (negative)','449','',1,'2020-02-29 11:40:15','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','448','',''),(452,'Tour','435','',2,'2020-02-29 12:02:36','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(453,'Tour','170','',2,'2020-02-29 12:02:36','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','452','',''),(454,'Tour (positive)','453','',1,'2020-02-29 12:02:36','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','452','',''),(455,'Tour (negative)','453','',1,'2020-02-29 12:02:36','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','452','',''),(456,'Snack','435','',2,'2020-02-29 13:03:34','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(457,'Snack','170','',2,'2020-02-29 13:03:34','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','456','',''),(458,'Snack (positive)','457','',1,'2020-02-29 13:03:34','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','456','',''),(459,'Snack (negative)','457','',1,'2020-02-29 13:03:34','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','456','',''),(460,'Snack','435','',2,'2020-02-29 13:08:32','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(461,'Snack','170','',2,'2020-02-29 13:08:32','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','460','',''),(462,'Snack (positive)','461','',1,'2020-02-29 13:08:32','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','460','',''),(463,'Snack (negative)','461','',1,'2020-02-29 13:08:32','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','460','',''),(464,'snack','435','',1,'2020-02-29 13:12:43','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(465,'snack','170','',2,'2020-02-29 13:12:43','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','464','',''),(466,'snack (positive)','465','',1,'2020-02-29 13:12:43','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','464','',''),(467,'snack (negative)','465','',1,'2020-02-29 13:12:43','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','464','',''),(468,'Tour','435','',1,'2020-02-29 13:13:19','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(469,'Tour','170','',2,'2020-02-29 13:13:19','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','468','',''),(470,'Tour (positive)','469','',1,'2020-02-29 13:13:19','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','468','',''),(471,'Tour (negative)','469','',1,'2020-02-29 13:13:19','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','468','',''),(472,'REnt','435','fd',1,'2020-02-29 13:14:16','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(473,'REnt','170','fd',2,'2020-02-29 13:14:16','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','472','',''),(474,'REnt (positive)','473','fd',1,'2020-02-29 13:14:16','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','472','',''),(475,'REnt (negative)','473','fd',1,'2020-02-29 13:14:16','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','472','',''),(476,'sdf','435','',1,'2020-02-29 13:15:40','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(477,'sdf','170','',2,'2020-02-29 13:15:40','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','476','',''),(478,'sdf (positive)','477','',1,'2020-02-29 13:15:40','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','476','',''),(479,'sdf (negative)','477','',1,'2020-02-29 13:15:40','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','476','',''),(480,'sdffd','435','',1,'2020-02-29 13:16:59','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(481,'sdffd','170','',2,'2020-02-29 13:16:59','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','480','',''),(482,'sdffd (positive)','481','',1,'2020-02-29 13:16:59','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','480','',''),(483,'sdffd (negative)','481','',1,'2020-02-29 13:16:59','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','480','',''),(484,'new','435','',1,'2020-02-29 13:18:14','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','3','','',''),(485,'new','170','',2,'2020-02-29 13:18:14','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'out','3','484','',''),(486,'new (positive)','485','',1,'2020-02-29 13:18:14','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'out','3','484','',''),(487,'new (negative)','485','',1,'2020-02-29 13:18:14','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'out','3','484','',''),(488,'Expenses','0','',1,'2020-04-25 10:39:19','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(489,'Operating expense','488','',1,'2020-04-25 10:39:47','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(490,'Expense','488','',1,'2020-04-25 10:40:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(491,'Return sale','490','',1,'2020-04-25 10:40:20','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(492,'Sales discounts','490','',1,'2020-04-25 10:40:34','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(493,'General discounts','490','',1,'2020-04-25 10:40:43','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(494,'Special discounts','490','',1,'2020-04-25 10:40:52','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(495,'Return fine','490','',1,'2020-04-25 10:41:01','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(496,'Return net payable','490','',1,'2020-04-25 10:41:09','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(497,'Liabilities','0','',1,'2020-04-25 10:41:27','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(498,'Liabilities','497','',1,'2020-04-25 10:41:41','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(499,'Long term','498','',1,'2020-04-25 10:41:54','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(500,'Short term','498','',1,'2020-04-25 10:42:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(501,'Expected Payments to Vendors','497','',1,'2020-04-25 10:42:26','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(502,'Accounts Payable','501','',1,'2020-04-25 10:42:42','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(503,'Assets','0','',1,'2020-04-25 10:42:59','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(504,'Bank and cash','503','',1,'2020-04-25 10:43:11','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(505,'Expected Payments from Customers','503','',1,'2020-04-25 10:43:27','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(506,'Accounts Receivable','505','',1,'2020-04-25 10:43:39','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(507,'Inventory','503','',1,'2020-04-25 10:44:00','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(508,'Batch item plus','507','',1,'2020-04-25 10:44:17','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(509,'Item plus','507','',1,'2020-04-25 10:44:28','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(510,'Item minus','507','',1,'2020-04-25 10:44:37','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(511,'Item bonus plus','507','',1,'2020-04-25 10:44:47','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(512,'Item bonus mins','507','',1,'2020-04-25 10:44:57','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(513,'Batch item minus','507','',1,'2020-04-25 10:45:06','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(514,'Income','0','',1,'2020-04-25 10:45:23','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(515,'Income','514','',1,'2020-04-25 10:45:41','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(516,'Sales','515','',1,'2020-04-25 10:45:50','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(517,'Advance collection','515','',1,'2020-04-25 10:45:59','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(518,'Return back','515','',1,'2020-04-25 10:46:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(519,'Other income','514','',1,'2020-04-25 10:46:25','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(520,'Unknown','519','',2,'2020-04-25 10:47:01','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(521,'New incom','519','',2,'2020-04-25 10:47:14','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(522,'Equity','0','',1,'2020-04-25 10:47:33','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(523,'Business Owner Contribution and Drawing','522','',1,'2020-04-25 10:47:49','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(524,'Owner Investment / Drawings','523','',1,'2020-04-25 10:48:02','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(525,'Retained Earnings: Profit','522','',1,'2020-04-25 10:48:17','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(526,'Owner\'s Equity','525','',1,'2020-04-25 10:48:29','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(527,'Advance payment','170','',2,'2020-04-25 11:24:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(528,'Advance payment (positive)','527','',1,'2020-04-25 11:24:27','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(529,'Advance payment (negative)','527','',1,'2020-04-25 11:24:27','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(530,'Advance collection','170','',2,'2020-04-25 11:24:38','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(531,'Advance collection (positive)','530','',1,'2020-04-25 11:24:38','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(532,'Advance collection (negative)','530','',1,'2020-04-25 11:24:38','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(533,'Customer withdrawal','170','',1,'2020-04-25 11:24:47','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(534,'Customer withdrawal (positive)','533','',1,'2020-04-25 11:24:47','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(535,'Customer withdrawal (negative)','533','',1,'2020-04-25 11:24:47','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(536,'Vendor withdrawal','170','',1,'2020-04-25 11:25:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(537,'Vendor withdrawal (positive)','536','',1,'2020-04-25 11:25:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(538,'Vendor withdrawal (negative)','536','',1,'2020-04-25 11:25:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(539,'Customer return back','170','',2,'2020-04-25 11:25:16','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(540,'Customer return back (positive)','539','',1,'2020-04-25 11:25:16','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(541,'Customer return back (negative)','539','',1,'2020-04-25 11:25:16','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(542,'Vendor return back','170','',2,'2020-04-25 11:25:24','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(543,'Vendor return back (positive)','542','',1,'2020-04-25 11:25:24','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(544,'Vendor return back (negative)','542','',1,'2020-04-25 11:25:24','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(545,'Customer money back','170','',2,'2020-04-25 11:25:32','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(546,'Customer money back (positive)','545','',1,'2020-04-25 11:25:32','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(547,'Customer money back (negative)','545','',1,'2020-04-25 11:25:32','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(548,'Vendor money back','170','',2,'2020-04-25 11:25:43','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(549,'Vendor money back (positive)','548','',1,'2020-04-25 11:25:43','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(550,'Vendor money back (negative)','548','',1,'2020-04-25 11:25:43','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(551,'Expense','170','',2,'2020-04-25 11:26:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(552,'Expense (positive)','551','',1,'2020-04-25 11:26:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(553,'Expense (negative)','551','',1,'2020-04-25 11:26:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(554,'Cash 1','504','Cash from chart of accounts',2,'2020-05-04 11:40:17','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','4','010000000001400000000010000000001000000000000000000000000000000000','',''),(555,'Cash 1','504','Cash from chart of accounts',2,'2020-05-04 11:42:33','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','4','010000000001500000000010000000001000000000000000000000000000000000','',''),(556,'Snack','489','Office snack',1,'2020-05-06 16:06:17','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','',''),(557,'Cash 1','504','',1,'2020-05-06 19:08:41','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','4','010000000001600000000010000000001000000000000000000000000000000000','',''),(558,'Advance payment','170','',1,'2020-05-07 12:15:46','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(559,'Advance payment (positive)','558','',1,'2020-05-07 12:15:46','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(560,'Advance payment (negative)','558','',1,'2020-05-07 12:15:46','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(561,'Advance collection','170','',1,'2020-05-07 12:15:56','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(562,'Advance collection (positive)','561','',1,'2020-05-07 12:15:56','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(563,'Advance collection (negative)','561','',1,'2020-05-07 12:15:56','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(564,'Advance payment','488','',1,'2020-05-07 12:21:41','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(565,'Advance collection','514','',1,'2020-05-07 12:21:58','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(566,'Advance payment','564','',1,'2020-05-07 12:32:38','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','',''),(567,'Advance collection','565','',1,'2020-05-07 12:32:57','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','4','','',''),(568,'Cost of Goods Sold','488','',1,'2020-05-08 12:45:23','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(569,'Purchase - resale items','568','',1,'2020-05-08 12:45:48','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(570,'Sales Taxes','497','',1,'2020-05-14 15:30:10','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(571,'5 % tax','570','',2,'2020-05-14 15:32:22','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','4','','',''),(572,'5 % tax','570','',1,'2020-05-14 15:37:18','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','',''),(573,'Sales Taxes','170','',1,'2020-05-14 15:51:56','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(574,'Sales Taxes (positive)','573','',1,'2020-05-14 15:51:56','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','government_payment',''),(575,'Sales Taxes (negative)','573','',1,'2020-05-14 15:51:56','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','government_payment',''),(576,'10% tax','570','',1,'2020-05-15 15:35:05','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','10%',''),(578,'5 vat','570','Added from item',1,'2020-05-15 18:59:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','5',''),(579,'10 vat','570','Added from item',1,'2020-05-15 19:00:42','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','10',''),(580,'Tax payment','170','for sales tax payment',1,'2020-05-16 10:11:06','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(581,'Tax payment (positive)','580','for sales tax payment',1,'2020-05-16 10:11:06','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','government_payment',''),(582,'Tax payment (negative)','580','for sales tax payment',1,'2020-05-16 10:11:06','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','government_payment',''),(583,'Taxes','503','',1,'2020-05-16 10:30:28','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(584,'Taxes','583','',1,'2020-05-16 10:30:58','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(585,'CS round amount','3','',1,'2020-05-16 10:41:33','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(586,'CS round amount (positive)','585','',1,'2020-05-16 10:41:33','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','',' (positive)',''),(587,'CS round amount (negative)','585','',1,'2020-05-16 10:41:33','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','',' (negative)',''),(588,'CB round amount','43','',1,'2020-05-16 10:41:43','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(589,'CB round amount (positive)','588','',1,'2020-05-16 10:41:43','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','',' (positive)',''),(590,'CB round amount (negative)','588','',1,'2020-05-16 10:41:43','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','',' (negative)',''),(591,'CS vat collection','3','',1,'2020-05-17 14:58:26','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(592,'CS vat collection (positive)','591','',1,'2020-05-17 14:58:26','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','sale_tax',''),(593,'CS vat collection (negative)','591','',1,'2020-05-17 14:58:26','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','sale_tax',''),(594,'CB vat payment','43','',1,'2020-05-17 18:06:11','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(595,'CB vat collection (positive)','594','',1,'2020-05-17 18:06:11','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','purchase_tax',''),(596,'CB vat collection (negative)','594','',1,'2020-05-17 18:06:11','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','purchase_tax',''),(597,'20% vat','570','Added from item',1,'2020-05-18 09:40:38','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','20%',''),(598,'Cash 2','504','',1,'2020-05-20 12:23:38','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','4','010000000001700000000010000000001000000000000000000000000000000000','',''),(599,'5% vat','570','Added from item',1,'2020-05-20 12:42:34','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','5%',''),(600,'Self account w','504','For any type user',1,'2020-05-21 12:21:47','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','4','010000000001800000000010000000001000000000000000000000000000000000','',''),(601,'Self account payment','43','',1,'2020-05-21 12:36:12','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(602,'Self account payment (positive)','601','',1,'2020-05-21 12:36:12','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(603,'Self account payment (negative)','601','',1,'2020-05-21 12:36:12','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(604,'Self account collection','3','',1,'2020-05-21 12:36:38','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(605,'Self account collection (positive)','604','',1,'2020-05-21 12:36:38','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(606,'Self account collection (negative)','604','',1,'2020-05-21 12:36:38','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(607,'Return round amount','3','',1,'2020-05-22 10:36:25','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(608,'Return round amount (positive)','607','',1,'2020-05-22 10:36:25','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(609,'Return round amount (negative)','607','',1,'2020-05-22 10:36:25','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(610,'Return round amount','43','',1,'2020-05-22 10:37:14','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(611,'Return round amount (positive)','610','',1,'2020-05-22 10:37:14','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(612,'Return round amount (negative)','610','',1,'2020-05-22 10:37:14','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(613,'0% vat','570','Added from item',1,'2020-05-26 13:01:50','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','0%',''),(614,'Stock','503','',1,'2020-05-27 12:20:34','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(615,'Item 4 Branch 1','614','',1,'2020-05-27 17:09:09','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000000200000000010000000001000000000000000000000000000000000','',''),(616,'Item 5 Branch 1','614','',1,'2020-05-27 17:10:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000000300000000010000000001000000000000000000000000000000000','',''),(617,'CS stock item','3','',1,'2020-05-27 17:48:18','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(618,'CS stock item (positive)','617','',1,'2020-05-27 17:48:18','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(619,'CS stock item (negative)','617','',1,'2020-05-27 17:48:18','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(620,'CB stock item','43','',1,'2020-05-27 17:48:30','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(621,'CB stock item (positive)','620','',1,'2020-05-27 17:48:30','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(622,'CB stock item (negative)','620','',1,'2020-05-27 17:48:30','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(623,'Purchase','490','',1,'2020-05-28 14:05:31','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(624,'Item 1 Branch 1','614','',1,'2020-05-28 14:13:56','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000000400000000010000000001000000000000000000000000000000000','',''),(625,'Item 1 Branch 1 eXiru','614','',1,'2020-05-28 14:36:40','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000000600000000010000000001000000000000000000000000000000000','',''),(626,'Item 1 Branch 1 G1Lkt','614','',1,'2020-05-28 14:37:08','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000000700000000010000000001000000000000000000000000000000000','',''),(627,'Item 1 Branch 1 qdvzm','614','',1,'2020-05-28 14:38:50','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000000800000000010000000001000000000000000000000000000000000','',''),(628,'Item 1 Branch 1 3HWdx','614','',1,'2020-05-28 14:39:40','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000000900000000010000000001000000000000000000000000000000000','',''),(629,'Item 1 Branch 1 Lccal','614','',1,'2020-05-28 14:41:41','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001000000000010000000001000000000000000000000000000000000','',''),(630,'Item 1 Branch 1 Ra9Qd','614','',1,'2020-05-28 14:42:32','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001100000000010000000001000000000000000000000000000000000','',''),(631,'Item 1 Branch 1 8Ctw6','614','',1,'2020-05-28 14:43:49','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001200000000010000000001000000000000000000000000000000000','',''),(632,'Item 1 Branch 1 XbHXO','614','',1,'2020-05-28 14:46:18','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001300000000010000000001000000000000000000000000000000000','',''),(633,'Item 1 Branch 1 LPZ5m','614','',1,'2020-05-28 14:50:34','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001400000000010000000001000000000000000000000000000000000','',''),(634,'Item 1 Branch 1 a4uhZ','614','',1,'2020-05-29 16:07:04','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001500000000010000000001000000000000000000000000000000000','',''),(635,'Item 1 Branch 1 wkNmu','614','',1,'2020-05-29 18:15:53','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001600000000010000000001000000000000000000000000000000000','',''),(636,'Item 1 Branch 1 9Edej','614','',1,'2020-05-29 18:33:30','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001700000000010000000001000000000000000000000000000000000','',''),(637,'Item 1 Branch 1 kDGGL','614','',1,'2020-05-30 11:52:44','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000001800000000010000000001000000000000000000000000000000000','',''),(638,'45% vat','570','Added from item',1,'2020-06-01 17:31:19','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','45%',''),(639,'Item 2 Branch 1','614','',1,'2020-06-06 03:45:33','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000001900000000010000000001000000000000000000000000000000000','',''),(640,'Item 1 Branch 1','614','',1,'2020-06-06 03:45:33','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002000000000010000000001000000000000000000000000000000000','',''),(641,'Item 2 Branch 1','614','',1,'2020-06-05 14:49:12','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002100000000010000000001000000000000000000000000000000000','',''),(642,'Item 1 Branch 1','614','',1,'2020-06-05 14:49:12','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002200000000010000000001000000000000000000000000000000000','',''),(643,'12% vat','570','',1,'2020-06-05 16:36:43','<i class=\"material-icons\">play_arrow</i>','account','','',0,'out','4','','12%',''),(644,'12% vat','570','',1,'2020-06-05 16:36:43','<i class=\"material-icons\">play_arrow</i>','account','','',0,'out','4','','12%',''),(645,'à¦Ÿà¦¿à¦¨ à§© â€œ à§¨ à¦®à¦¿à¦²à¦¿ Branch 1','614','',1,'2020-06-05 21:55:54','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002300000000010000000001000000000000000000000000000000000','',''),(646,'à§« à¦®à¦¿à¦²à¦¿ à§¯ â€œ Branch 1','614','',1,'2020-06-05 21:55:54','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002400000000010000000001000000000000000000000000000000000','',''),(647,' ','614','',1,'2020-06-06 10:34:14','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002500000000010000000001000000000000000000000000000000000','',''),(648,'à§« à¦®à¦¿à¦²à¦¿ à§¯ â€œ Branch 3','614','',1,'2020-06-06 10:37:36','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002600000000010000000001000000000000000000000000000000000','',''),(649,'DN stock item','43','',1,'2020-06-06 10:40:21','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(650,'DN stock item (positive)','649','',1,'2020-06-06 10:40:21','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(651,'DN stock item (negative)','649','',1,'2020-06-06 10:40:21','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(652,'DT stock item','43','',1,'2020-06-06 10:40:37','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(653,'DT stock item (positive)','652','',1,'2020-06-06 10:40:37','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(654,'DT stock item (negative)','652','',1,'2020-06-06 10:40:37','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(655,'Distribution bill payment','43','',1,'2020-06-06 11:27:44','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(656,'Distribution bill payment (positive)','655','',1,'2020-06-06 11:27:44','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(657,'Distribution bill payment (negative)','655','',1,'2020-06-06 11:27:44','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(658,'Transfer bill payment','43','',1,'2020-06-06 12:14:34','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(659,'Transfer bill payment (positive)','658','',1,'2020-06-06 12:14:34','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(660,'Transfer bill payment (negative)','658','',1,'2020-06-06 12:14:34','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(661,'à¦Ÿà¦¿à¦¨ à§© â€œ à§¨ à¦®à¦¿à¦²à¦¿ Branch 1','614','',1,'2020-06-06 12:32:09','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002700000000010000000001000000000000000000000000000000000','',''),(662,'à§« à¦®à¦¿à¦²à¦¿ à§¯ â€œ Branch 1','614','',1,'2020-06-06 12:32:09','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002800000000010000000001000000000000000000000000000000000','',''),(663,'à¦Ÿà¦¿à¦¨ à§© â€œ à§¨ à¦®à¦¿à¦²à¦¿ Branch 3','614','',1,'2020-06-06 12:32:36','<i class=\"material-icons\">play_arrow</i>','account','','',0,'branch_item','4','015000000002900000000010000000001000000000000000000000000000000000','',''),(664,'TB stock item','43','',1,'2020-06-06 12:54:18','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(665,'TB stock item (positive)','664','',1,'2020-06-06 12:54:18','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(666,'TB stock item (negative)','664','',1,'2020-06-06 12:54:18','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(667,'TDB stock item','43','',1,'2020-06-06 12:54:27','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(668,'TDB stock item (positive)','667','',1,'2020-06-06 12:54:27','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(669,'TDB stock item (negative)','667','',1,'2020-06-06 12:54:27','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(670,'TB transport cost','43','',1,'2020-06-06 17:49:42','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(671,'TB transport cost (positive)','670','',1,'2020-06-06 17:49:42','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(672,'TB transport cost (negative)','670','',1,'2020-06-06 17:49:42','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(673,'TDB transport cost','43','',1,'2020-06-06 17:50:02','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(674,'TDB transport cost (positive)','673','',1,'2020-06-06 17:50:02','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(675,'TDB transport cost (negative)','673','',1,'2020-06-06 17:50:02','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(676,'Manufacture','0','',1,'2020-06-07 17:02:46','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(677,'Raw materials stock','676','',1,'2020-06-07 17:02:58','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(678,'Raw materials stock (positive)','677','',1,'2020-06-07 17:02:58','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(679,'Raw materials stock (negative)','677','',1,'2020-06-07 17:02:58','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(680,'Raw materials','676','',1,'2020-06-07 17:03:08','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(681,'Raw materials (positive)','680','',1,'2020-06-07 17:03:08','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(682,'Raw materials (negative)','680','',1,'2020-06-07 17:03:08','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(683,'Finished goods stock','676','',1,'2020-06-07 17:03:17','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(684,'Finished goods stock (positive)','683','',1,'2020-06-07 17:03:17','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(685,'Finished goods stock (negative)','683','',1,'2020-06-07 17:03:17','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(686,'Finished goods','676','',1,'2020-06-07 17:03:24','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(687,'Finished goods (positive)','686','',1,'2020-06-07 17:03:24','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(688,'Finished goods (negative)','686','',1,'2020-06-07 17:03:24','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(689,'SMS','497','',1,'2020-06-09 11:13:17','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(690,'SMS','689','',1,'2020-06-09 11:13:33','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(691,'Send sms','229','',1,'2020-06-09 11:49:07','<i class=\"material-icons\">play_arrow</i>','document','0','',0,'','0','','',''),(692,'Send sms (positive)','691','',1,'2020-06-09 11:49:07','<i class=\"material-icons\">assignment_return</i>','document','0','credit',0,'','0','','',''),(693,'Send sms (negative)','691','',1,'2020-06-09 11:49:07','<i class=\"material-icons\">assignment_returned</i>','document','0','debit',0,'','0','','',''),(694,'Bkash','504','',1,'2020-06-09 13:03:10','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'bank_cash','4','010000000001900000000010000000001000000000000000000000000000000000','',''),(695,'Service income','514','',1,'2020-06-09 21:13:59','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'','4','','',''),(696,'Bike servicing','695','',1,'2020-06-09 21:15:24','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','4','','',''),(697,'Car servicing','695','',1,'2020-06-09 21:15:35','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','4','','',''),(698,'Rent','519','',1,'2020-06-10 11:31:05','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'in','4','','',''),(699,'150% vat','570','Added from item',1,'2020-06-26 09:03:49','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'out','4','','150%',''),(700,'Item 3 Branch 1','614','',1,'2020-06-26 09:31:42','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000003000000000010000000001000000000000000000000000000000000','',''),(701,'132 tax','570','From offline',1,'2020-06-28 13:32:21','','account','','',0,'out','4','','132','016000000000200000000010000000001000000000000000000000000000000000'),(702,'14578 % tax','570','From offline',1,'2020-06-28 13:38:17','','account','','',0,'out','4','','14578%','016000000000300000000010000000001000000000000000000000000000000000'),(703,'2365 tax','570','From offline',1,'2020-06-28 14:04:04','','account','','',0,'out','4','','2365','016000000000400000000010000000001000000000000000000000000000000000'),(704,'1205 % tax','570','From offline',1,'2020-06-28 20:12:58','','account','','',0,'out','4','','1205%','016000000000500000000010000000001000000000000000000000000000000000'),(705,'1545 % tax','570','From offline',1,'2020-06-28 20:14:41','','account','','',0,'out','4','','1545%','016000000000600000000010000000001000000000000000000000000000000000'),(706,'1545 % tax','570','From offline',1,'2020-06-28 20:17:00','','account','','',0,'out','4','','1545%','016000000000600000000010000000001000000000000000000000000000000000'),(707,'1545 % tax','570','From offline',1,'2020-06-28 20:21:45','','account','','',0,'out','4','','1545%','016000000000600000000010000000001000000000000000000000000000000000'),(708,'Item 1 Branch 1 rkTm9','614','',1,'2020-06-28 20:21:45','<i class=\"material-icons\">play_arrow</i>','account','0','',0,'branch_item','4','015000000003100000000010000000001000000000000000000000000000000000','','');
/*!40000 ALTER TABLE `map_sources` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `map_sources` with 706 row(s)
--

--
-- Table structure for table `mapping`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mapping` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_source` int(11) DEFAULT NULL,
  `account_source` int(11) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `accounts_map` varchar(250) DEFAULT NULL,
  `dependency` varchar(250) DEFAULT NULL,
  `transaction_method` varchar(250) DEFAULT NULL COMMENT 'like accural_paid_unpaid,cash_only,cash_equvalient',
  PRIMARY KEY (`id`),
  KEY `accounts_map` (`accounts_map`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mapping`
--

LOCK TABLES `mapping` WRITE;
/*!40000 ALTER TABLE `mapping` DISABLE KEYS */;
SET autocommit=0;
INSERT INTO `mapping` VALUES (3,24,504,1,'5','','accural_paid_unpaid,cash_equivalent'),(5,23,524,1,'5','','accural_paid_unpaid,cash_equivalent'),(9,379,489,1,'5','','accural_paid_unpaid'),(10,378,499,1,'5','','accural_paid_unpaid'),(12,559,564,1,'5','','accural_paid_unpaid'),(13,559,500,1,'5','','accural_paid_unpaid'),(14,562,565,1,'5','','accural_paid_unpaid'),(15,563,500,1,'5','','accural_paid_unpaid'),(17,403,500,1,'5','','cash_equivalent,accural_paid_unpaid'),(18,406,504,1,'5','','accural_paid_unpaid,cash_equivalent'),(19,407,500,1,'5','','accural_paid_unpaid,cash_equivalent'),(21,41,516,1,'5','','accural_paid_unpaid'),(22,42,510,1,'5','','accural_paid_unpaid'),(23,420,569,1,'5','','accural_paid_unpaid'),(24,96,570,1,'5','','accural_paid_unpaid'),(25,97,584,1,'5','','accural_paid_unpaid'),(26,100,570,1,'5','','accural_paid_unpaid'),(27,99,584,1,'5','','accural_paid_unpaid'),(28,575,570,1,'5','','accural_paid_unpaid'),(29,574,584,1,'5','','accural_paid_unpaid'),(30,592,570,1,'5','','cash_equivalent'),(31,593,584,1,'5','','cash_equivalent'),(32,596,570,1,'5','','cash_equivalent'),(33,595,584,1,'5','','cash_equivalent'),(34,582,570,1,'5','','cash_equivalent'),(35,581,584,1,'5','','cash_equivalent'),(37,20,614,1,'5','','accural_paid_unpaid'),(38,618,614,1,'5','','accural_paid_unpaid'),(39,622,614,1,'5','','accural_paid_unpaid'),(40,27,506,1,'5','','accural_paid_unpaid'),(41,26,516,1,'5','','accural_paid_unpaid'),(42,63,506,1,'5','','accural_paid_unpaid'),(43,64,500,1,'5','','accural_paid_unpaid'),(44,45,502,1,'5','','accural_paid_unpaid'),(45,46,623,1,'5','','accural_paid_unpaid'),(47,67,502,1,'5','','accural_paid_unpaid'),(48,66,504,1,'5','','accural_paid_unpaid'),(49,102,493,1,'5','','accural_paid_unpaid'),(50,114,623,1,'5','','accural_paid_unpaid'),(53,117,516,1,'5','','accural_paid_unpaid'),(54,653,614,1,'5','','accural_paid_unpaid'),(55,650,614,1,'5','','accural_paid_unpaid'),(58,156,504,1,'5','','accural_paid_unpaid'),(59,660,504,1,'5','','accural_paid_unpaid'),(60,135,504,1,'5','','accural_paid_unpaid'),(61,656,504,1,'5','','accural_paid_unpaid'),(62,138,491,1,'5','','accural_paid_unpaid'),(63,138,500,1,'5','','accural_paid_unpaid'),(64,665,510,1,'5','','accural_paid_unpaid'),(65,666,614,1,'5','','accural_paid_unpaid'),(66,668,614,1,'5','','accural_paid_unpaid'),(67,671,512,1,'5','','accural_paid_unpaid'),(68,674,516,1,'5','','accural_paid_unpaid'),(70,678,614,1,'5','','accural_paid_unpaid'),(71,684,614,1,'5','','accural_paid_unpaid'),(72,681,499,1,'5','','accural_paid_unpaid'),(73,231,690,1,'5','','accural_paid_unpaid'),(74,232,506,1,'5','','accural_paid_unpaid'),(75,234,506,1,'5','','accural_paid_unpaid'),(76,409,695,1,'5','','accural_paid_unpaid'),(79,212,518,1,'5','','accural_paid_unpaid');
/*!40000 ALTER TABLE `mapping` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `mapping` with 61 row(s)
--

--
-- Table structure for table `notifications`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(250) DEFAULT NULL,
  `sender_id` varchar(250) DEFAULT NULL,
  `user_id` varchar(250) DEFAULT NULL COMMENT 'as a receiver ',
  `short_message` text,
  `message` text,
  `read_status` int(11) NOT NULL,
  `branch_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `user_id` (`user_id`),
  KEY `branch_id` (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `notifications` with 0 row(s)
--

--
-- Table structure for table `otp_tokens`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otp_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(250) DEFAULT NULL,
  `token` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `expire` datetime NOT NULL,
  `mobile` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_tokens`
--

LOCK TABLES `otp_tokens` WRITE;
/*!40000 ALTER TABLE `otp_tokens` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `otp_tokens` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `otp_tokens` with 0 row(s)
--

--
-- Table structure for table `page_videos`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `page_videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page` varchar(250) DEFAULT NULL,
  `source_key` text NOT NULL,
  `category` text NOT NULL,
  `title` text NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `page` (`page`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `page_videos`
--

LOCK TABLES `page_videos` WRITE;
/*!40000 ALTER TABLE `page_videos` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `page_videos` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `page_videos` with 0 row(s)
--

--
-- Table structure for table `payment_requests`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) NOT NULL,
  `document_row_id` varchar(250) DEFAULT NULL,
  `bank_id` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `check_date` date NOT NULL,
  `transaction_number` varchar(250) DEFAULT NULL,
  `note` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `payment_mode` varchar(250) DEFAULT NULL,
  `to_bank_id` varchar(250) DEFAULT NULL,
  `reconciliation_payment` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_requests`
--

LOCK TABLES `payment_requests` WRITE;
/*!40000 ALTER TABLE `payment_requests` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `payment_requests` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `payment_requests` with 0 row(s)
--

--
-- Table structure for table `payments`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `document_row_id` varchar(250) DEFAULT NULL,
  `request_row_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `payments` with 0 row(s)
--

--
-- Table structure for table `price_plans`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `price_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text,
  `rate` varchar(250) DEFAULT NULL,
  `label` varchar(250) DEFAULT NULL,
  `default_amount` double NOT NULL,
  `required` int(11) NOT NULL,
  `charge_from` double NOT NULL,
  `range_option` int(11) NOT NULL,
  `min` double NOT NULL,
  `max` double NOT NULL,
  `start_from` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `label` (`label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `price_plans`
--

LOCK TABLES `price_plans` WRITE;
/*!40000 ALTER TABLE `price_plans` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `price_plans` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `price_plans` with 0 row(s)
--

--
-- Table structure for table `qna`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `qna` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question` text,
  `answer` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qna`
--

LOCK TABLES `qna` WRITE;
/*!40000 ALTER TABLE `qna` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `qna` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `qna` with 0 row(s)
--

--
-- Table structure for table `raw_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `raw_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` varchar(250) DEFAULT NULL,
  `item_code` varchar(250) DEFAULT NULL,
  `item_name` varchar(250) DEFAULT NULL,
  `price` double NOT NULL,
  `image` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `item_code` (`item_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `raw_items`
--

LOCK TABLES `raw_items` WRITE;
/*!40000 ALTER TABLE `raw_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `raw_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `raw_items` with 0 row(s)
--

--
-- Table structure for table `receipt_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receipt_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `account_id` varchar(250) DEFAULT NULL,
  `source` varchar(250) DEFAULT NULL COMMENT 'document source name',
  `amount` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `receipt_items`
--

LOCK TABLES `receipt_items` WRITE;
/*!40000 ALTER TABLE `receipt_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `receipt_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `receipt_items` with 0 row(s)
--

--
-- Table structure for table `receipts`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receipts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `receiver_id` varchar(250) DEFAULT NULL,
  `net_payable_amount` int(11) NOT NULL,
  `total_paid_amount` double NOT NULL,
  `issue_date` date NOT NULL,
  `note` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `payment_modes` text NOT NULL,
  `bank_reconciliation` int(11) NOT NULL,
  `creator_id` varchar(250) NOT NULL,
  `image` text,
  `bank_reconciliation_type` varchar(250) DEFAULT NULL,
  `user_balance_adjustment` int(11) NOT NULL COMMENT 'for confirmation of advance payment/collection procedure',
  `user_balance_adjustment_type` varchar(250) DEFAULT NULL COMMENT 'for withdrawl/retun back/money back',
  `closing_balance_receipt` int(11) NOT NULL COMMENT 'This receipt for specialy for money back/return back dependency',
  `dependency` varchar(250) DEFAULT NULL COMMENT 'specialy for invoice/bill return delete record',
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `receiver_id` (`receiver_id`),
  KEY `dependency` (`dependency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `receipts`
--

LOCK TABLES `receipts` WRITE;
/*!40000 ALTER TABLE `receipts` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `receipts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `receipts` with 0 row(s)
--

--
-- Table structure for table `referral_bonus_records`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `referral_bonus_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `referrer` varchar(250) DEFAULT NULL,
  `referral_user` varchar(250) DEFAULT NULL,
  `payment_document_row_id` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `referrer` (`referrer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `referral_bonus_records`
--

LOCK TABLES `referral_bonus_records` WRITE;
/*!40000 ALTER TABLE `referral_bonus_records` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `referral_bonus_records` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `referral_bonus_records` with 0 row(s)
--

--
-- Table structure for table `referrer_tokens`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `referrer_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `token` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `referrer_tokens`
--

LOCK TABLES `referrer_tokens` WRITE;
/*!40000 ALTER TABLE `referrer_tokens` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `referrer_tokens` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `referrer_tokens` with 0 row(s)
--

--
-- Table structure for table `reports`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text,
  `report_template` varchar(250) DEFAULT NULL,
  `report_type` varchar(250) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `source` varchar(250) DEFAULT NULL,
  `branch` varchar(250) DEFAULT NULL,
  `remarks` text,
  `creator_id` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `creator_id` (`creator_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reports`
--

LOCK TABLES `reports` WRITE;
/*!40000 ALTER TABLE `reports` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `reports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `reports` with 0 row(s)
--

--
-- Table structure for table `service_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `account_id` varchar(250) DEFAULT NULL,
  `source` varchar(250) DEFAULT NULL COMMENT 'document source name',
  `amount` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_items`
--

LOCK TABLES `service_items` WRITE;
/*!40000 ALTER TABLE `service_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `service_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `service_items` with 0 row(s)
--

--
-- Table structure for table `services`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `receiver_id` varchar(250) DEFAULT NULL,
  `net_payable_amount` double NOT NULL,
  `total_paid_amount` double NOT NULL,
  `issue_date` date NOT NULL,
  `start_date` date NOT NULL,
  `days_of_period` int(11) NOT NULL,
  `note` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `payment_modes` text NOT NULL,
  `bank_reconciliation` int(11) NOT NULL,
  `creator_id` varchar(250) DEFAULT NULL,
  `image` text,
  `bank_reconciliation_type` varchar(250) DEFAULT NULL,
  `recurring_date` date NOT NULL,
  `notify_date` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `receiver_id` (`receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `services` with 0 row(s)
--

--
-- Table structure for table `settings`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(250) DEFAULT NULL,
  `type_option` varchar(250) DEFAULT NULL,
  `value` text,
  `user_row_id` varchar(250) DEFAULT NULL,
  `device` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  `source` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `settings` with 0 row(s)
--

--
-- Table structure for table `sms_recharges`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_recharges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `receiver_id` varchar(250) DEFAULT NULL,
  `net_payable_amount` double NOT NULL,
  `total_paid_amount` double NOT NULL,
  `issue_date` date NOT NULL,
  `note` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `payment_modes` text,
  `bank_reconciliation` int(11) NOT NULL,
  `creator_id` varchar(250) DEFAULT NULL,
  `bank_reconciliation_type` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `receiver_id` (`receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_recharges`
--

LOCK TABLES `sms_recharges` WRITE;
/*!40000 ALTER TABLE `sms_recharges` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `sms_recharges` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `sms_recharges` with 0 row(s)
--

--
-- Table structure for table `sms_reports`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `type` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `rate_per_sms` double NOT NULL,
  `status` int(11) NOT NULL,
  `message` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `sms_id` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `time` (`time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_reports`
--

LOCK TABLES `sms_reports` WRITE;
/*!40000 ALTER TABLE `sms_reports` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `sms_reports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `sms_reports` with 0 row(s)
--

--
-- Table structure for table `special_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `special_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` varchar(250) DEFAULT NULL,
  `member_id` varchar(250) DEFAULT NULL,
  `name` text,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  `units` text,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `special_items`
--

LOCK TABLES `special_items` WRITE;
/*!40000 ALTER TABLE `special_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `special_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `special_items` with 0 row(s)
--

--
-- Table structure for table `sub_domains`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sub_domains` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sub_domain` varchar(250) DEFAULT NULL,
  `customer_id` varchar(250) DEFAULT NULL,
  `db_engine` varchar(250) DEFAULT NULL,
  `db_host` text,
  `db_name` varchar(250) DEFAULT NULL,
  `db_user_name` varchar(250) DEFAULT NULL,
  `db_password` varchar(250) DEFAULT NULL,
  `domain` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sub_domain` (`sub_domain`),
  KEY `domain` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sub_domains`
--

LOCK TABLES `sub_domains` WRITE;
/*!40000 ALTER TABLE `sub_domains` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `sub_domains` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `sub_domains` with 0 row(s)
--

--
-- Table structure for table `synced_from_offline`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `synced_from_offline` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_name` varchar(250) DEFAULT NULL,
  `device` varchar(250) DEFAULT NULL,
  `user_row_id` varchar(250) DEFAULT NULL,
  `synced_number` varchar(250) DEFAULT NULL,
  `data` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `synced_number` (`synced_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `synced_from_offline`
--

LOCK TABLES `synced_from_offline` WRITE;
/*!40000 ALTER TABLE `synced_from_offline` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `synced_from_offline` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `synced_from_offline` with 0 row(s)
--

--
-- Table structure for table `tags`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tag` varchar(250) DEFAULT NULL,
  `type` varchar(250) DEFAULT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tags`
--

LOCK TABLES `tags` WRITE;
/*!40000 ALTER TABLE `tags` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `tags` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `tags` with 0 row(s)
--

--
-- Table structure for table `teams`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teams` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text,
  `email` varchar(250) DEFAULT NULL,
  `mobile` varchar(250) DEFAULT NULL,
  `designation` varchar(250) DEFAULT NULL,
  `image` text,
  `description` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `display_field` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `teams` with 0 row(s)
--

--
-- Table structure for table `transfer_bill_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transfer_bill_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `item_id` varchar(250) DEFAULT NULL,
  `rate` double NOT NULL,
  `quantity` double NOT NULL,
  `flat_quantity` double NOT NULL,
  `unit_id` varchar(250) DEFAULT NULL,
  `line_total` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transfer_bill_items`
--

LOCK TABLES `transfer_bill_items` WRITE;
/*!40000 ALTER TABLE `transfer_bill_items` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `transfer_bill_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `transfer_bill_items` with 0 row(s)
--

--
-- Table structure for table `transfer_bill_transports`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transfer_bill_transports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `transport` varchar(250) DEFAULT NULL,
  `cost_type` varchar(250) DEFAULT NULL,
  `amount` double NOT NULL,
  `time` datetime NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transfer_bill_transports`
--

LOCK TABLES `transfer_bill_transports` WRITE;
/*!40000 ALTER TABLE `transfer_bill_transports` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `transfer_bill_transports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `transfer_bill_transports` with 0 row(s)
--

--
-- Table structure for table `transfer_bills`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transfer_bills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_row_id` varchar(250) DEFAULT NULL,
  `document_row_id_of` varchar(250) DEFAULT NULL,
  `receiver_id` varchar(250) DEFAULT NULL,
  `total_transport_cost` double NOT NULL,
  `net_payable_amount` double NOT NULL,
  `issue_date` date NOT NULL,
  `round_amount` double NOT NULL,
  `total_paid_amount` double NOT NULL,
  `note` text NOT NULL,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `payment_modes` text NOT NULL,
  `bank_reconciliation` int(11) NOT NULL,
  `creator_id` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_row_id` (`document_row_id`),
  KEY `document_row_id_of` (`document_row_id_of`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transfer_bills`
--

LOCK TABLES `transfer_bills` WRITE;
/*!40000 ALTER TABLE `transfer_bills` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `transfer_bills` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `transfer_bills` with 0 row(s)
--

--
-- Table structure for table `transports`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transport_id` varchar(250) DEFAULT NULL,
  `member_id` varchar(250) DEFAULT NULL,
  `name` text,
  `number` varchar(250) DEFAULT NULL,
  `model` varchar(250) DEFAULT NULL,
  `driver` text,
  `description` text,
  `image` text,
  `active` int(11) NOT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `transport_id` (`transport_id`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transports`
--

LOCK TABLES `transports` WRITE;
/*!40000 ALTER TABLE `transports` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `transports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `transports` with 0 row(s)
--

--
-- Table structure for table `tree`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tree` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(250) DEFAULT NULL,
  `parent_id` varchar(250) DEFAULT NULL,
  `time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `parent_id` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tree`
--

LOCK TABLES `tree` WRITE;
/*!40000 ALTER TABLE `tree` DISABLE KEYS */;
SET autocommit=0;
/*!40000 ALTER TABLE `tree` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;

-- Dumped table `tree` with 0 row(s)
--

/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;
/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on: Tue, 30 Jun 2020 15:51:15 +0600
