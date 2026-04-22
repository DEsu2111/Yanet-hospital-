-- phpMyAdmin SQL Dump
-- version 3.3.9
-- http://www.phpmyadmin.net
--
-- Host: localhost
-- Generation Time: Dec 31, 2013 at 01:32 PM
-- Server version: 5.5.8
-- PHP Version: 5.3.5

SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;

--
-- Database: `ewsa_spares_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `available_spares`
--

CREATE TABLE IF NOT EXISTS `available_spares` (
  `as_id` int(5) NOT NULL AUTO_INCREMENT,
  `as_Quantity` int(10) NOT NULL,
  `s_id` int(5) NOT NULL,
  PRIMARY KEY (`as_id`),
  KEY `s_id` (`s_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=3 ;

--
-- Dumping data for table `available_spares`
--

INSERT INTO `available_spares` (`as_id`, `as_Quantity`, `s_id`) VALUES
(1, 22, 1),
(2, 55, 2);

-- --------------------------------------------------------

--
-- Table structure for table `employees_records`
--

CREATE TABLE IF NOT EXISTS `employees_records` (
  `emp_id` int(5) NOT NULL AUTO_INCREMENT,
  `emp_fname` varchar(20) NOT NULL,
  `emp_lname` varchar(20) NOT NULL,
  `emp_phone` varchar(12) NOT NULL,
  `emp_email` varchar(15) NOT NULL,
  `emp_gender` varchar(6) NOT NULL,
  `emp_dob` date NOT NULL,
  `emp_regdate` date NOT NULL,
  `emp_status` varchar(8) NOT NULL,
  `location` varchar(30) NOT NULL,
  PRIMARY KEY (`emp_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=6 ;

--
-- Dumping data for table `employees_records`
--

INSERT INTO `employees_records` (`emp_id`, `emp_fname`, `emp_lname`, `emp_phone`, `emp_email`, `emp_gender`, `emp_dob`, `emp_regdate`, `emp_status`, `location`) VALUES
(1, 'Maxim', 'Ndayizeye', '0783744743', 'maxiton340nd@gm', 'Male', '1988-08-12', '2013-11-26', 'actif', 'photos/maxim_photo.jpg'),
(2, 'King', 'Habimana', '0788784310', 'king@gmail.com', 'male', '1990-11-26', '2013-11-26', 'actif', 'photos/maxy.jpg'),
(3, 'm', 'nm', '0783457543', 'm@yahoo.fr', 'Male', '1989-07-11', '0000-00-00', 'excluded', 'photos/ab_venant.jpg'),
(4, 'nvnb', 'ogog', '0783457541', 'sa@yahoo.fr', 'Female', '1988-08-08', '2013-11-27', 'actif', 'photos/celine.jpg'),
(5, 'KAMANA', 'JUSTIN', '0788354223', 'adeggq@gmail.co', 'Male', '1993-12-06', '2013-12-20', 'actif', 'photos/2.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `out_spares`
--

CREATE TABLE IF NOT EXISTS `out_spares` (
  `outs_id` int(5) NOT NULL AUTO_INCREMENT,
  `outs_Quantity` int(10) NOT NULL,
  `outs_Date` date NOT NULL,
  `s_id` int(5) NOT NULL,
  `emp_id` int(5) NOT NULL,
  `u_id` int(5) NOT NULL,
  PRIMARY KEY (`outs_id`),
  KEY `s_id` (`s_id`),
  KEY `emp_id` (`emp_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=7 ;

--
-- Dumping data for table `out_spares`
--

INSERT INTO `out_spares` (`outs_id`, `outs_Quantity`, `outs_Date`, `s_id`, `emp_id`, `u_id`) VALUES
(1, 13, '2013-11-27', 1, 1, 2),
(2, 13, '2013-12-03', 1, 1, 2),
(3, 2, '2013-11-27', 1, 1, 2),
(4, 1, '2013-11-27', 1, 1, 3),
(5, 5, '2013-12-20', 2, 2, 2),
(6, 10, '2013-12-20', 1, 2, 2);

-- --------------------------------------------------------

--
-- Table structure for table `spares`
--

CREATE TABLE IF NOT EXISTS `spares` (
  `s_id` int(5) NOT NULL AUTO_INCREMENT,
  `s_name` varchar(20) NOT NULL,
  `price` int(10) NOT NULL,
  `st_id` int(5) NOT NULL,
  PRIMARY KEY (`s_id`),
  KEY `st_id` (`st_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Dumping data for table `spares`
--

INSERT INTO `spares` (`s_id`, `s_name`, `price`, `st_id`) VALUES
(1, 'cable', 4700, 1),
(2, 'cable_v5', 5600, 1),
(3, 'nvnvn1', 3400, 1);

-- --------------------------------------------------------

--
-- Table structure for table `spares_main_stock`
--

CREATE TABLE IF NOT EXISTS `spares_main_stock` (
  `ss_id` int(5) NOT NULL AUTO_INCREMENT,
  `ss_Quantity` int(10) NOT NULL,
  `ss_Date` date NOT NULL,
  `s_id` int(5) NOT NULL,
  `supp_id` int(5) NOT NULL,
  PRIMARY KEY (`ss_id`),
  KEY `s_id` (`s_id`),
  KEY `supp_id` (`supp_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=6 ;

--
-- Dumping data for table `spares_main_stock`
--

INSERT INTO `spares_main_stock` (`ss_id`, `ss_Quantity`, `ss_Date`, `s_id`, `supp_id`) VALUES
(1, 30, '2013-12-02', 2, 3),
(2, 10, '2013-12-02', 2, 3),
(3, 20, '2013-12-20', 1, 3),
(4, 10, '2013-12-20', 2, 2),
(5, 10, '2013-12-20', 2, 2);

-- --------------------------------------------------------

--
-- Table structure for table `spares_type`
--

CREATE TABLE IF NOT EXISTS `spares_type` (
  `st_id` int(5) NOT NULL AUTO_INCREMENT,
  `st_name` varchar(15) NOT NULL,
  PRIMARY KEY (`st_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Dumping data for table `spares_type`
--

INSERT INTO `spares_type` (`st_id`, `st_name`) VALUES
(1, 'Electricity'),
(2, 'Water'),
(3, 'cable');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_records`
--

CREATE TABLE IF NOT EXISTS `supplier_records` (
  `supp_id` int(5) NOT NULL AUTO_INCREMENT,
  `supp_fname` varchar(20) NOT NULL,
  `supp_lname` varchar(20) NOT NULL,
  `supp_phone` bigint(12) NOT NULL,
  `supp_email` varchar(13) NOT NULL,
  `supp_gender` varchar(6) NOT NULL,
  `supp_regdate` date NOT NULL,
  PRIMARY KEY (`supp_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Dumping data for table `supplier_records`
--

INSERT INTO `supplier_records` (`supp_id`, `supp_fname`, `supp_lname`, `supp_phone`, `supp_email`, `supp_gender`, `supp_regdate`) VALUES
(1, 'nbjg', 'ovnf', 0, '', 'Male', '2013-11-27'),
(2, 'hgytu', 'ogjhj', 0, 'sd@yahoo.fr', 'Male', '2013-11-27'),
(3, 'bvhfuy', 'ogjmb', 445590000009, 'df@gmail.com', 'Male', '2013-11-27');

-- --------------------------------------------------------

--
-- Table structure for table `users_records`
--

CREATE TABLE IF NOT EXISTS `users_records` (
  `u_id` int(5) NOT NULL AUTO_INCREMENT,
  `username` varchar(20) NOT NULL,
  `password` varchar(20) NOT NULL,
  `function` varchar(14) NOT NULL,
  `emp_id` int(5) NOT NULL,
  PRIMARY KEY (`u_id`),
  KEY `emp_id` (`emp_id`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

--
-- Dumping data for table `users_records`
--

INSERT INTO `users_records` (`u_id`, `username`, `password`, `function`, `emp_id`) VALUES
(1, 'man', 'man', 'manager', 1),
(2, 'store', 'store', 'storekeeper', 2),
(3, 'gh', 'gh', 'storekeeper', 3);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `available_spares`
--
ALTER TABLE `available_spares`
  ADD CONSTRAINT `available_spares_ibfk_1` FOREIGN KEY (`s_id`) REFERENCES `spares` (`s_id`);

--
-- Constraints for table `out_spares`
--
ALTER TABLE `out_spares`
  ADD CONSTRAINT `out_spares_ibfk_1` FOREIGN KEY (`s_id`) REFERENCES `spares` (`s_id`),
  ADD CONSTRAINT `out_spares_ibfk_2` FOREIGN KEY (`emp_id`) REFERENCES `employees_records` (`emp_id`);

--
-- Constraints for table `spares`
--
ALTER TABLE `spares`
  ADD CONSTRAINT `spares_ibfk_1` FOREIGN KEY (`st_id`) REFERENCES `spares_type` (`st_id`);

--
-- Constraints for table `spares_main_stock`
--
ALTER TABLE `spares_main_stock`
  ADD CONSTRAINT `spares_main_stock_ibfk_1` FOREIGN KEY (`s_id`) REFERENCES `spares` (`s_id`),
  ADD CONSTRAINT `spares_main_stock_ibfk_2` FOREIGN KEY (`supp_id`) REFERENCES `supplier_records` (`supp_id`);

--
-- Constraints for table `users_records`
--
ALTER TABLE `users_records`
  ADD CONSTRAINT `users_records_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employees_records` (`emp_id`);
