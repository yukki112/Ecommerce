-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3307
-- Generation Time: Mar 29, 2026 at 01:11 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lunarmovie`
--

-- --------------------------------------------------------

--
-- Table structure for table `adsterra_settings`
--

CREATE TABLE `adsterra_settings` (
  `id` int(11) NOT NULL,
  `api_token` varchar(255) NOT NULL,
  `publisher_id` varchar(100) DEFAULT NULL,
  `last_sync` datetime DEFAULT NULL,
  `settings` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `adsterra_settings`
--

INSERT INTO `adsterra_settings` (`id`, `api_token`, `publisher_id`, `last_sync`, `settings`, `created_at`, `updated_at`) VALUES
(1, '9bd50ced0c52c5bf1fd8f1da396dd8d5', '', '2026-03-28 19:35:25', NULL, '2026-03-28 10:33:01', '2026-03-28 11:35:25');

-- --------------------------------------------------------

--
-- Table structure for table `ad_clicks`
--

CREATE TABLE `ad_clicks` (
  `id` int(11) NOT NULL,
  `ad_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `page_url` varchar(500) DEFAULT NULL,
  `click_url` varchar(500) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `device_type` enum('desktop','mobile','tablet') DEFAULT 'desktop',
  `converted` tinyint(1) DEFAULT 0,
  `revenue` decimal(10,4) DEFAULT 0.0000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_impressions`
--

CREATE TABLE `ad_impressions` (
  `id` int(11) NOT NULL,
  `ad_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `page_url` varchar(500) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `device_type` enum('desktop','mobile','tablet') DEFAULT 'desktop',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_placements`
--

CREATE TABLE `ad_placements` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `location` enum('header','sidebar','before_video','after_video','popup','interstitial','banner') NOT NULL,
  `ad_type` enum('adsense','custom','adsterra','image','video') DEFAULT 'custom',
  `ad_code` text DEFAULT NULL,
  `ad_image` varchar(500) DEFAULT NULL,
  `ad_link` varchar(500) DEFAULT NULL,
  `adsterra_code` text DEFAULT NULL,
  `width` int(11) DEFAULT 300,
  `height` int(11) DEFAULT 250,
  `is_active` tinyint(1) DEFAULT 1,
  `priority` int(11) DEFAULT 0,
  `display_pages` text DEFAULT NULL COMMENT 'JSON array of pages',
  `device_targeting` enum('all','desktop','mobile') DEFAULT 'all',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `impressions` int(11) DEFAULT 0,
  `clicks` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ad_placements`
--

INSERT INTO `ad_placements` (`id`, `name`, `slug`, `location`, `ad_type`, `ad_code`, `ad_image`, `ad_link`, `adsterra_code`, `width`, `height`, `is_active`, `priority`, `display_pages`, `device_targeting`, `start_date`, `end_date`, `impressions`, `clicks`, `created_at`, `updated_at`) VALUES
(1, 'Header Banner', 'header-banner', 'header', 'custom', NULL, NULL, NULL, NULL, 728, 90, 1, 10, NULL, 'all', NULL, NULL, 0, 0, '2026-03-28 10:33:01', '2026-03-28 10:33:01'),
(2, 'Sidebar Banner', 'sidebar-banner', 'sidebar', 'custom', NULL, NULL, NULL, NULL, 300, 250, 1, 20, NULL, 'all', NULL, NULL, 0, 0, '2026-03-28 10:33:01', '2026-03-28 10:33:01'),
(3, 'Before Video Ad', 'before-video', 'before_video', 'adsterra', NULL, NULL, NULL, NULL, 640, 360, 1, 30, NULL, 'all', NULL, NULL, 0, 0, '2026-03-28 10:33:01', '2026-03-28 10:33:01'),
(4, 'After Video Ad', 'after-video', 'after_video', 'custom', NULL, NULL, NULL, NULL, 640, 360, 1, 40, NULL, 'all', NULL, NULL, 0, 0, '2026-03-28 10:33:01', '2026-03-28 10:33:01'),
(5, 'Popup Ad', 'popup-ad', 'popup', 'adsterra', NULL, NULL, NULL, NULL, 800, 600, 1, 50, NULL, 'all', NULL, NULL, 0, 0, '2026-03-28 10:33:01', '2026-03-28 10:33:01');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `type` enum('info','success','warning','danger','primary') DEFAULT 'info',
  `is_pinned` tinyint(1) DEFAULT 0,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `status` enum('published','draft','archived') DEFAULT 'published',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `type`, `is_pinned`, `start_date`, `end_date`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 'New Movie', 'Whistle is Now OUT!!', 'primary', 0, NULL, NULL, 'published', 1, '2026-03-28 08:43:30', '2026-03-28 08:44:57');

-- --------------------------------------------------------

--
-- Table structure for table `banners`
--

CREATE TABLE `banners` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` text DEFAULT NULL,
  `image` varchar(500) NOT NULL,
  `link_type` enum('movie','series','external','page') DEFAULT 'movie',
  `link_value` varchar(500) DEFAULT NULL,
  `movie_id` int(11) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT 'Watch Now',
  `position` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `banners`
--

INSERT INTO `banners` (`id`, `title`, `subtitle`, `image`, `link_type`, `link_value`, `movie_id`, `button_text`, `position`, `status`, `start_date`, `end_date`, `created_at`, `updated_at`) VALUES
(4, 'Ouija: Origin of Evil', 'Ouija: Origin of Evil is a chilling supernatural horror film set in 1960s Los Angeles, following a widowed mother and her two daughters who run a fake séance business. Their harmless scam takes a dark turn when they unknowingly invite a real evil spirit into their home through a Ouija board. As the youngest daughter becomes possessed, the family must confront a terrifying force that threatens to consume them all.', 'uploads/banners/banner_69c7a09a943e6.avif', 'movie', '', 9, 'Watch Now', 1, 'active', NULL, NULL, '2026-03-28 09:34:18', '2026-03-28 09:34:18'),
(5, 'Pretty Lethal', 'Pretty Lethal (2026) is a bloody, darkly comedic action thriller streaming on Prime Video about five ballerinas stranded at a remote Hungarian inn run by a ruthless former dancer (Uma Thurman). To survive, the dancers (led by Maddie Ziegler) turn their rigorous training into lethal combat, blending graceful, intense choreography with brutal violence.', 'uploads/banners/banner_69c8795ec2f3e.webp', 'movie', '', 13, 'Watch Now', 2, 'active', NULL, NULL, '2026-03-29 00:56:43', '2026-03-29 00:59:10'),
(6, 'The Great Flood (2025)', 'The Great Flood (2025) is a South Korean sci-fi disaster film on Netflix following An-na, an AI researcher trying to save her son, Ja-in, from a rapidly flooding, post-apocalyptic Seoul caused by an asteroid strike. It pivots from a survival thriller to a high-concept sci-fi narrative, revealing the events are a simulated time loop used to train an AI to experience true human emotions.', 'uploads/banners/banner_69c8791f61ac0.webp', 'movie', '', 6, 'Watch Now', 0, 'active', NULL, NULL, '2026-03-29 00:58:07', '2026-03-29 00:58:07');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#c0b9ff',
  `icon` varchar(50) DEFAULT 'fa-tag',
  `movie_count` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `color`, `icon`, `movie_count`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Action', 'action', 'High-energy films with stunts, fights, and excitement', '#ff4757', 'fa-fist-raised', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(2, 'Adventure', 'adventure', 'Journeys, exploration, and epic quests', '#1e90ff', 'fa-mountain', 2, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:14'),
(3, 'Comedy', 'comedy', 'Funny and humorous content', '#ffa502', 'fa-laugh', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(4, 'Drama', 'drama', 'Emotional and character-driven stories', '#a29bfe', 'fa-theater-masks', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(5, 'Horror', 'horror', 'Scary and terrifying content', '#6c5ce7', 'fa-ghost', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(6, 'Romance', 'romance', 'Love stories and relationships', '#ff6b81', 'fa-heart', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(7, 'Science Fiction', 'science-fiction', 'Futuristic and speculative concepts', '#00cec9', 'fa-rocket', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(8, 'Thriller', 'thriller', 'Suspenseful and exciting stories', '#e84393', 'fa-skull', 1, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:14'),
(9, 'Fantasy', 'fantasy', 'Magical and imaginary worlds', '#9b59b6', 'fa-dragon', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(10, 'Documentary', 'documentary', 'Factual and educational content', '#f1c40f', 'fa-video', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(11, 'Animation', 'animation', 'Animated films and series', '#3498db', 'fa-child', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(12, 'Crime', 'crime', 'Criminal activities and investigations', '#2c3e50', 'fa-gavel', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10'),
(13, 'Mystery', 'mystery', 'Puzzles, secrets, and investigations', '#8e44ad', 'fa-question-circle', 3, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:14'),
(14, 'Biography', 'biography', 'Life stories of real people', '#16a085', 'fa-user-circle', 1, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:14'),
(15, 'History', 'history', 'Historical events and periods', '#d35400', 'fa-landmark', 0, 'active', '2026-03-28 06:35:10', '2026-03-28 06:35:10');

-- --------------------------------------------------------

--
-- Table structure for table `comment_likes`
--

CREATE TABLE `comment_likes` (
  `id` int(11) NOT NULL,
  `comment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('like') DEFAULT 'like',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `community_chat_messages`
--

CREATE TABLE `community_chat_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `community_chat_messages`
--

INSERT INTO `community_chat_messages` (`id`, `user_id`, `message`, `created_at`) VALUES
(1, 1, 'Welcome everyone to the LunarMovie community! Feel free to chat about movies here! 🌙', '2026-03-27 18:35:45'),
(2, 5, 'test', '2026-03-27 18:42:46'),
(3, 7, 'hey', '2026-03-27 18:51:11'),
(4, 5, 'asd', '2026-03-27 18:56:10'),
(5, 5, 'asd', '2026-03-27 18:56:11'),
(6, 5, 'asd', '2026-03-27 18:56:12');

-- --------------------------------------------------------

--
-- Table structure for table `community_posts`
--

CREATE TABLE `community_posts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `parent_post_id` int(11) DEFAULT NULL COMMENT 'For replies/threaded discussions',
  `title` varchar(255) DEFAULT NULL,
  `content` text NOT NULL,
  `category` enum('general','suggestion','question','feedback','review') DEFAULT 'general',
  `status` enum('published','pending','hidden') DEFAULT 'published',
  `likes` int(11) DEFAULT 0,
  `dislikes` int(11) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `community_posts`
--

INSERT INTO `community_posts` (`id`, `user_id`, `parent_post_id`, `title`, `content`, `category`, `status`, `likes`, `dislikes`, `views`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'What movies are you watching this week?', 'I just finished watching The Conjuring: Last Rites and it was amazing! What\'s everyone else watching? Looking for recommendations! 🎬', 'general', 'published', 0, 0, 0, '2026-03-27 18:35:45', '2026-03-27 18:35:45'),
(2, 5, NULL, '', 'Ilove my girlfriend!', 'general', 'published', 0, 0, 0, '2026-03-27 18:43:29', '2026-03-27 18:43:54'),
(3, 7, NULL, '', 'what does the admin says?', 'general', 'hidden', 0, 0, 0, '2026-03-27 18:51:26', '2026-03-27 19:12:24'),
(4, 5, NULL, 'maganda ba yung movie na conjuring', 'sabi nila pero di naman maganda sakto lang', 'general', 'published', 0, 0, 0, '2026-03-27 19:03:05', '2026-03-27 19:03:05');

-- --------------------------------------------------------

--
-- Table structure for table `community_updates`
--

CREATE TABLE `community_updates` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `status` enum('published','draft','archived') DEFAULT 'published',
  `likes` int(11) DEFAULT 0,
  `dislikes` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `community_updates`
--

INSERT INTO `community_updates` (`id`, `user_id`, `title`, `content`, `is_pinned`, `status`, `likes`, `dislikes`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Welcome to LunarMovie Community!', 'We\'re excited to launch our new community hub! Here you can:\n\n• Chat with other movie lovers in real-time\n• Share your thoughts and reviews\n• Suggest movies you want to see\n• Ask questions about movies\n• Give us feedback to improve\n\nStart posting and connect with fellow movie enthusiasts! 🌙', 1, 'published', 1, 0, '2026-03-27 18:35:45', '2026-03-27 18:44:15'),
(3, 1, '🌙 Welcome to Our New Lunar Team Members! 🌙', 'We’re thrilled to introduce the newest members of our team:\r\n\r\n• Marife – QA / Encoder\r\n• Solis – Media Team / Social Media Manager\r\n• Alliana – Developing Team / Developer\r\n• Joseph – Media Team / Graphic Designer\r\n• Marcus – Marketing / Project Manager\r\n• Ivan – QA / Encoder\r\n\r\nSay hi and give them a warm welcome! Let’s make this community even stronger together! ✨', 1, 'published', 1, 0, '2026-03-27 19:22:49', '2026-03-27 19:40:51');

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `donor_name` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('paypal','gcash') NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `receipt_image` varchar(500) DEFAULT NULL,
  `is_anonymous` tinyint(1) DEFAULT 0,
  `payment_status` enum('pending','completed','failed','verifying') DEFAULT 'pending',
  `status` enum('pending','completed','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`id`, `user_id`, `donor_name`, `amount`, `payment_method`, `transaction_id`, `message`, `receipt_image`, `is_anonymous`, `payment_status`, `status`, `created_at`) VALUES
(1, 5, 'Anonymous', 100.00, 'gcash', 'DON_69C7550A06602', 'te', NULL, 0, 'pending', 'pending', '2026-03-28 04:11:54');

-- --------------------------------------------------------

--
-- Table structure for table `downloads`
--

CREATE TABLE `downloads` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `movie_title` varchar(255) NOT NULL,
  `quality` varchar(20) DEFAULT 'HD',
  `downloaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `download_logs`
--

CREATE TABLE `download_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `movie_id` int(11) NOT NULL,
  `movie_title` varchar(255) NOT NULL,
  `quality` varchar(20) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `download_method` enum('direct','token','api') DEFAULT 'direct',
  `status` enum('success','failed','blocked','expired') DEFAULT 'success',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `download_tokens`
--

CREATE TABLE `download_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `error_logs`
--

CREATE TABLE `error_logs` (
  `id` int(11) NOT NULL,
  `error_type` enum('database','file','api','security','general') DEFAULT 'general',
  `error_code` int(11) DEFAULT NULL,
  `error_message` text NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `line_number` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `stack_trace` text DEFAULT NULL,
  `severity` enum('low','medium','high','critical') DEFAULT 'low',
  `status` enum('new','investigating','fixed','ignored') DEFAULT 'new',
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `featured_movies`
--

CREATE TABLE `featured_movies` (
  `id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `section` enum('featured','trending','popular','recommended') DEFAULT 'featured',
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `featured_movies`
--

INSERT INTO `featured_movies` (`id`, `movie_id`, `section`, `display_order`, `created_at`) VALUES
(1, 9, 'recommended', 2, '2026-03-28 08:17:41'),
(2, 6, 'popular', 1, '2026-03-28 08:25:05'),
(4, 10, 'trending', 1, '2026-03-28 08:25:29'),
(5, 8, 'recommended', 1, '2026-03-28 08:25:44'),
(6, 21, 'trending', 2, '2026-03-29 11:07:39'),
(7, 12, 'trending', 2, '2026-03-29 11:07:53'),
(8, 21, 'popular', 0, '2026-03-29 11:08:12'),
(9, 19, 'popular', 0, '2026-03-29 11:08:25'),
(10, 13, 'trending', 0, '2026-03-29 11:08:44'),
(11, 18, 'trending', 0, '2026-03-29 11:08:52'),
(12, 7, 'trending', 0, '2026-03-29 11:09:06'),
(13, 11, 'popular', 0, '2026-03-29 11:09:17'),
(14, 17, 'popular', 0, '2026-03-29 11:09:36'),
(15, 23, 'popular', 0, '2026-03-29 11:10:20');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `rating` int(11) NOT NULL COMMENT '1-5 stars',
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','read','replied') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `homepage_settings`
--

CREATE TABLE `homepage_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','textarea','image','select','number') DEFAULT 'text',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `homepage_settings`
--

INSERT INTO `homepage_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `created_at`, `updated_at`) VALUES
(1, 'hero_title', 'Welcome to LunarMovie', 'text', '2026-03-28 08:13:31', '2026-03-28 08:13:31'),
(2, 'hero_subtitle', 'Your ultimate destination for movies and series', 'textarea', '2026-03-28 08:13:31', '2026-03-28 08:13:31'),
(3, 'hero_background', 'uploads/settings/hero_69c7a10192eaf.jpg', 'image', '2026-03-28 08:13:31', '2026-03-28 09:36:01'),
(4, 'featured_title', 'Featured Movies', 'text', '2026-03-28 08:13:31', '2026-03-28 08:13:31'),
(5, 'trending_title', 'Trending Now', 'text', '2026-03-28 08:13:31', '2026-03-28 08:13:31'),
(6, 'recommended_title', 'Recommended For You', 'text', '2026-03-28 08:13:31', '2026-03-28 08:13:31'),
(7, 'footer_text', '© 2026 LunarMovie. All rights reserved.', 'textarea', '2026-03-28 08:13:31', '2026-03-28 08:15:35'),
(8, 'site_logo', '', 'image', '2026-03-28 08:13:31', '2026-03-28 08:13:31'),
(9, 'site_favicon', 'uploads/settings/favicon_69c7a1019242d.png', 'image', '2026-03-28 08:13:31', '2026-03-28 09:36:01'),
(10, 'seo_title', 'LunarMovie - Free Movies & Series Streaming', 'text', '2026-03-28 14:32:03', '2026-03-28 14:32:03'),
(11, 'seo_description', 'Watch free movies online, stream the latest series, and enjoy HD quality content without registration.', 'textarea', '2026-03-28 14:32:03', '2026-03-28 14:32:03'),
(12, 'seo_keywords', 'free movies, watch online, movie streaming, HD movies, series, LunarMovie', 'text', '2026-03-28 14:32:03', '2026-03-28 14:32:03');

-- --------------------------------------------------------

--
-- Table structure for table `movies`
--

CREATE TABLE `movies` (
  `id` int(11) NOT NULL,
  `movie_id` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `genre` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `cast` text DEFAULT NULL,
  `director` varchar(255) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `duration` int(11) DEFAULT NULL COMMENT 'Duration in minutes',
  `rating` float DEFAULT NULL COMMENT 'IMDB or custom rating',
  `trailer_url` varchar(500) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `is_series` tinyint(1) DEFAULT 0,
  `download_enabled` tinyint(1) DEFAULT 1,
  `status` enum('published','draft','archived') DEFAULT 'published',
  `views` int(11) DEFAULT 0,
  `trending_score` int(11) DEFAULT 0,
  `featured_order` int(11) DEFAULT 0,
  `total_watches` int(11) DEFAULT 0,
  `total_downloads` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `download_limit` int(11) DEFAULT 0 COMMENT '0 = unlimited, >0 = max downloads per user',
  `download_count` int(11) DEFAULT 0 COMMENT 'Total downloads count',
  `download_expiry_days` int(11) DEFAULT 30 COMMENT 'Download link expiry in days',
  `file_protection` tinyint(1) DEFAULT 1 COMMENT 'Enable file protection (1=yes, 0=no)',
  `download_url` text DEFAULT NULL,
  `movie_source` enum('local','external') DEFAULT 'local'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `movies`
--

INSERT INTO `movies` (`id`, `movie_id`, `title`, `description`, `genre`, `category_id`, `cast`, `director`, `release_date`, `duration`, `rating`, `trailer_url`, `thumbnail`, `poster`, `is_series`, `download_enabled`, `status`, `views`, `trending_score`, `featured_order`, `total_watches`, `total_downloads`, `created_at`, `updated_at`, `download_limit`, `download_count`, `download_expiry_days`, `file_protection`, `download_url`, `movie_source`) VALUES
(6, 'MOV-69C6BB691562F', 'The Great Flood (2025)', 'The Great Flood is a South Korean science‑fiction disaster drama about a catastrophic global flood that traps people in a high‑rise apartment. As the world faces near extinction, AI researcher Gu An‑na and a security operative Son Hee‑jo struggle to survive and protect humanity’s future while battling rising waters, personal sacrifices, and deeper mysteries about survival and artificial life.', 'Science Fiction, Action, Adventure, Drama, Disaster', 2, 'Kim Da‑mi as Gu An‑na Park Hae‑soo as Son Hee‑jo Kwon Eun‑seong as Shin Ja‑in Jeon Yu‑na Park Byung‑eun Jeon Hye‑jin Lee Hak‑joo', 'Kim Byung‑woo', '2025-12-19', 108, 5.4, 'https://youtu.be/SYF0MxHVAR0?si=UehzV_aF5wzTJozs', 'uploads/movies/thumbnails/MOV-69C6BB691562F_thumb.jpg', 'uploads/movies/posters/MOV-69C6BB691562F_poster.jpg', 0, 1, 'published', 38, 19, 0, 0, 0, '2026-03-27 17:16:25', '2026-03-29 09:14:59', 0, 0, 30, 1, NULL, 'local'),
(7, 'MOV-69C6BF82395CE', 'The Conjuring: Last Rites (2025)', 'The Conjuring: Last Rites is the ninth installment in The Conjuring film series and follows paranormal investigators Ed and Lorraine Warren as they confront their most terrifying case yet — a haunting inspired by the real‑life Smurl haunting. The Warrens face evil forces tied to a cursed mirror and must battle demonic entities while protecting their family and others affected by these supernatural events.', 'Horror, Mystery, Thriller', 13, 'era Farmiga as Lorraine Warren Patrick Wilson as Ed Warren Mia Tomlinson as Judy Warren Ben Hardy as Tony Spera Rebecca Calder (Smurl family) Elliot Cowan (Smurl family) Kíla Lord Cassidy, Beau Gadsdon, Molly Cartwright, Tilly Walker (Smurl daughters) (Additional supporting cast appears throughout.)', 'Michael Chaves', '2025-09-05', 135, 6.2, 'https://youtu.be/mcfyqO1ERW8?si=rmHJyJIrPrtHlaGL', 'uploads/movies/thumbnails/MOV-69C6BF82395CE_thumb.jpg', 'uploads/movies/posters/MOV-69C6BF82395CE_poster.jpg', 0, 1, 'published', 11, 11, 0, 0, 0, '2026-03-27 17:33:54', '2026-03-28 08:17:24', 0, 0, 30, 1, NULL, 'local'),
(8, 'MOV-69C6DF522C3A4', 'The Social Network (2010)', 'The Social Network tells the story of the founding of Facebook, chronicling Mark Zuckerberg’s rise from a Harvard student to the world’s youngest billionaire. The film explores the legal battles, betrayals, and complex relationships behind the creation of the social media giant, highlighting ambition, friendship, and the cost of success.', 'Biography, Drama', 14, 'Jesse Eisenberg as Mark Zuckerberg Andrew Garfield as Eduardo Saverin Justin Timberlake as Sean Parker Armie Hammer as Cameron & Tyler Winklevoss (dual role) Max Minghella as Divya Narendra Rooney Mara as Erica Albright', 'David Fincher', '2010-10-01', 120, 7.7, 'https://www.youtube.com/watch?v=lB95KLmpLR4', 'uploads/movies/thumbnails/MOV-69C6DF522C3A4_thumb.jpg', 'uploads/movies/posters/MOV-69C6DF522C3A4_poster.jpg', 0, 1, 'published', 15, 14, 0, 0, 0, '2026-03-27 19:49:38', '2026-03-29 02:22:21', 0, 0, 30, 1, NULL, 'local'),
(9, 'MOV-69C6E151D15BD', 'Ouija: Origin of Evil', 'Ouija: Origin of Evil is a supernatural horror film set in 1967 Los Angeles. A widowed mother and her two daughters run a séance scam, pretending to contact spirits for clients. When the youngest daughter uses a Ouija board for real, she unknowingly invites a malevolent spirit into their home, leading to terrifying and deadly consequences. This prequel to Ouija (2014) is praised for its atmospheric tension and jump scares.', 'Horror, Supernatural, Thriller', 8, 'Elizabeth Reaser as Alice Zander Annalise Basso as Doris Zander Lulu Wilson as Lina Zander Doug Jones as Father Tom / Spirits Henry Thomas as Dr. Sommers', 'Mike Flanagan', '2016-10-21', 99, 6.3, 'https://www.youtube.com/watch?v=9Kq7wV0Kx8I', 'uploads/movies/thumbnails/MOV-69C6E151D15BD_thumb.jpg', 'uploads/movies/posters/MOV-69C6E151D15BD_poster.jpg', 0, 1, 'published', 35, 17, 0, 0, 0, '2026-03-27 19:58:09', '2026-03-29 09:34:50', 0, 0, 30, 1, NULL, 'local'),
(10, 'MOV-69C76AD5BB8BE', 'Whistle', 'A misfit group of unwitting high school students stumble upon a cursed object, an ancient Aztec Death Whistle. They discover that blowing the whistle and the terrifying sound it emits will summon their future deaths to hunt them down.', 'Horror, Mystery', 13, 'Dafne Keen, Sophie Nelisse, Sky Yang', 'Corin Hardy', '2026-02-06', 100, 5.2, '', 'uploads/movies/thumbnails/MOV-69C76AD5BB8BE_thumb.jpg', 'uploads/movies/posters/MOV-69C76AD5BB8BE_poster.jpg', 0, 0, 'published', 4, 3, 0, 0, 0, '2026-03-28 05:44:53', '2026-03-29 08:54:39', 0, 0, 30, 1, NULL, 'local'),
(11, 'MOV-69C76BB944C9A', 'Jurassic World: Rebirth', 'Five years after the events of Jurassic World Dominion, covert operations expert Zora Bennett is contracted to lead a skilled team on a top-secret mission to secure genetic material from the world’s three most massive dinosaurs. When Zora’s operation intersects with a civilian family whose boating expedition was capsized, they all find themselves stranded on an island where they come face-to-face with a sinister, shocking discovery that’s been hidden from the world for decades.', 'Science Fiction, Adventure, Action', 2, 'Scarlett Johansson, Mahershala Ali, Jonathan Bailey', 'Gareth Edwards', '2025-02-02', 134, 5.8, '', 'uploads/movies/thumbnails/MOV-69C76BB944C9A_thumb.jpg', 'uploads/movies/posters/MOV-69C76BB944C9A_poster.jpg', 0, 0, 'published', 4, 4, 0, 0, 0, '2026-03-28 05:48:41', '2026-03-28 08:17:24', 0, 0, 30, 1, NULL, 'local'),
(12, 'MOV-69C772E29E1DE', 'High Potential - Season 2', 'While working tirelessly to shield her family from the Game Maker’s threats, another crime drags Morgan back into his game and the LAPD must decide whether to trust her instincts before the next move turns fatal.', 'Crime, Drama, Mystery', 13, 'Javicia Leslie, Kaitlin Olson, Deniz Akdeniz', 'Alethea Jones', '2026-09-16', 60, 8.1, '', 'uploads/movies/thumbnails/MOV-69C772E29E1DE_thumb.avif', 'uploads/movies/posters/MOV-69C772E29E1DE_poster.avif', 1, 1, 'published', 11, 6, 0, 0, 0, '2026-03-28 06:19:14', '2026-03-29 09:57:49', 0, 0, 30, 1, NULL, 'local'),
(13, 'MOV-69C7C52D4009E', 'Pretty Lethal', 'A troupe of ballerinas find themselves fighting for survival as they attempt to escape from a remote inn after their bus breaks down on the way to a dance competition.', 'Action, Thriller', NULL, 'Lana Condor, Iris Apatow, Millicent Simmonds', 'Vicky Jewson', '2026-03-25', 88, 5.8, '', 'uploads/movies/thumbnails/MOV-69C7C52D4009E_thumb.webp', 'uploads/movies/posters/MOV-69C7C52D4009E_poster.webp', 0, 0, 'published', 2, 0, 0, 0, 0, '2026-03-28 12:10:21', '2026-03-28 12:10:57', 0, 0, 30, 1, NULL, 'local'),
(14, 'MOV-69C7C62E51513', 'San Andreas', 'After the horrific earthquake, the whole city is in ruin, the ground splits in half and Ray (Dwayne Johnson) - a pilot of the rescue team is traveling around the helicopter with the hope of rescuing his missing daughter.', 'Action, Adventure, Costume, Drama', NULL, 'Dwayne Johnson, Carla Gugino, Alexandra Daddario', 'Brad Peyton', '2015-05-29', 120, 6.1, '', 'uploads/movies/thumbnails/MOV-69C7C62E51513_thumb.jpg', 'uploads/movies/posters/MOV-69C7C62E51513_poster.jpg', 0, 0, 'published', 0, 0, 0, 0, 0, '2026-03-28 12:14:38', '2026-03-28 12:14:38', 0, 0, 30, 1, NULL, 'local'),
(15, 'MOV-69C7C6B941DEA', 'San Andreas Quake', 'When an anonymous seismologist warned about an earthquake 12.7 degrees, no one cared about her warning. Therefore, she and her family has arrived in a safe area before the earthquake shattered and made separate LA from the mainland.', ' Costume, Drama', NULL, 'Jason Woods, Jhey Castles, Grace Van Dien', 'John Baumgartner', '2015-05-19', 100, 2.2, '', 'uploads/movies/thumbnails/MOV-69C7C6B941DEA_thumb.jpg', 'uploads/movies/posters/MOV-69C7C6B941DEA_poster.jpg', 0, 1, 'published', 0, 0, 0, 0, 0, '2026-03-28 12:16:57', '2026-03-28 12:16:57', 0, 0, 30, 1, NULL, 'local'),
(16, 'MOV-69C7C755A0EA1', 'San Andreas Mega Quake', 'Scientists make a horrible discovery: The “Big One” is coming in two days, with it, California will sink to the ocean. Their only hope is to rupture a volcano that will displace the earthquake’s energy and build a new crust on the surface. But as fore-shocks turn California into chaos, it’s a race against time the scientists might not win.', 'Action, Thriller', NULL, 'HM Coakley, Joseph Michael Harris, Christie Nicholls, Liz Fenning, Sarah J Bartholomew, Dennis Renard, Glen Baggerly, Charlit Dae, Xavier Clemente, Sidne Phillips', 'HM Coakley', '2019-04-03', 87, 2.4, '', 'uploads/movies/thumbnails/MOV-69C7C755A0EA1_thumb.jpg', 'uploads/movies/posters/MOV-69C7C755A0EA1_poster.jpg', 0, 0, 'published', 3, 0, 0, 0, 0, '2026-03-28 12:19:33', '2026-03-29 02:58:52', 0, 0, 30, 1, NULL, 'local'),
(17, 'MOV-69C7C86D82A4F', 'Return to Silent Hill', 'When James receives a mysterious letter from his lost love Mary, he is drawn to Silent Hill—a once-familiar town now consumed by darkness. As he searches for her, James faces monstrous creatures and unravels a terrifying truth that will push him to the edge of his sanity.', 'Horror, Mystery', NULL, 'Jeremy Irvine, Hannah Emily Anderson, Evie Templeton', 'Christophe Gans', '2026-01-23', 106, 4, '', 'uploads/movies/thumbnails/MOV-69C7C86D82A4F_thumb.jpg', 'uploads/movies/posters/MOV-69C7C86D82A4F_poster.jpg', 0, 0, 'published', 0, 0, 0, 0, 0, '2026-03-28 12:24:13', '2026-03-28 12:24:13', 0, 0, 30, 1, NULL, 'local'),
(18, 'MOV-69C7C8D9905AE', 'Silent Hill: Revelation', 'The film is a series of inexplicable events that revolves around Heather Mason and her father in her 18th birthday. Adventure exploring the real identity of Heather takes her deep in the ghostly world of Silent Hill and can not escape forever.', 'Thriller, Mystery, Horror', NULL, 'Adelaide Clemens, Kit Harington, Sean Bean', ' Michael J Bassett', '2012-11-28', 95, 4.9, '', 'uploads/movies/thumbnails/MOV-69C7C8D9905AE_thumb.jpg', 'uploads/movies/posters/MOV-69C7C8D9905AE_poster.jpg', 0, 0, 'published', 2, 0, 0, 0, 0, '2026-03-28 12:26:01', '2026-03-28 14:34:04', 0, 0, 30, 1, NULL, 'local'),
(19, 'MOV-69C8FF980C3AF', 'Now You See Me: Now You Don’t', 'A decade after their last performance, the legendary illusionists known as the Four Horsemen reunite and team up with a new generation of young magicians to pull off an ambitious heist — targeting dangerous criminals and exposing the illegal operations of a powerful diamond heiress while using high‑tech illusions, holograms, and magic to outsmart law enforcement and global adversaries.', 'Action, Crime, Thriller, Mystery', NULL, 'Jesse Eisenberg, Woody Harrelson, Dave Franco, Isla Fisher, Justice Smith, Dominic Sessa, Ariana Greenblatt, Rosamund Pike, Morgan Freeman', 'Ruben Fleischer', '2025-11-14', 112, 6, '', 'uploads/movies/thumbnails/MOV-69C8FF980C3AF_thumb.jpg', 'uploads/movies/posters/MOV-69C8FF980C3AF_poster.jpg', 0, 0, 'published', 0, 0, 0, 0, 0, '2026-03-29 10:31:52', '2026-03-29 10:31:52', 0, 0, 30, 1, NULL, 'local'),
(20, 'MOV-69C9004E3AD2A', 'Now You See Me 2', 'The Four Horsemen — Daniel Atlas, Merritt McKinney, Jack Wilder and Lula — resurface after one year on the run and are coerced by tech genius Walter Mabry into stealing a powerful data chip that can control global computer systems. As they travel from New York to Macau, they navigate deception and elaborate illusions to complete the impossible heist while evading law enforcement and uncovering hidden motives.', 'Action, Adventure, Comedy, Crime, Mystery, Thriller', NULL, 'Jesse Eisenberg, Mark Ruffalo, Woody Harrelson, Dave Franco, Daniel Radcliffe, Lizzy Caplan, Jay Chou, Sanaa Lathan, Michael Caine, Morgan Freeman', 'Jon M. Chu', '2016-06-10', 129129, 6.4, '', 'uploads/movies/thumbnails/MOV-69C9004E3AD2A_thumb.jpg', 'uploads/movies/posters/MOV-69C9004E3AD2A_poster.jpg', 0, 0, 'published', 0, 0, 0, 0, 0, '2026-03-29 10:34:54', '2026-03-29 10:34:54', 0, 0, 30, 1, NULL, 'local'),
(21, 'MOV-69C90448EE6C6', 'Avengers: Endgame', 'After the devastating events of Avengers: Infinity War, in which half of all life in the universe was snapped out of existence by Thanos, the remaining Avengers and their allies regroup to undo his actions. Using time travel and their combined strengths, they attempt one final stand to save the universe and restore those lost while confronting sacrifice, loss, and the consequences of their long battle against the Mad Titan.', 'Action, Adventure, Drama, Sci‑Fi', NULL, 'Robert Downey Jr., Chris Evans, Mark Ruffalo, Chris Hemsworth, Scarlett Johansson, Jeremy Renner, Don Cheadle, Paul Rudd, Brie Larson, Karen Gillan, Danai Gurira, Benedict Wong, Jon Favreau, Bradley Cooper, Gwyneth Paltrow, Josh Brolin', 'Anthony Russo, Joe Russo', '2019-04-26', 181, 8.4, '', 'uploads/movies/thumbnails/MOV-69C90448EE6C6_thumb.webp', 'uploads/movies/posters/MOV-69C90448EE6C6_poster.webp', 0, 0, 'published', 1, 0, 0, 0, 0, '2026-03-29 10:51:52', '2026-03-29 10:54:20', 0, 0, 30, 1, NULL, 'local'),
(22, 'MOV-69C904BC47BEE', 'Mad Max: Fury Road', 'In a brutal post‑apocalyptic desert wasteland where water and gasoline are scarce and civilization has collapsed, former highway patrolman Max Rockatansky reluctantly joins forces with Imperator Furiosa, a rebellious warrior who has betrayed the tyrannical warlord Immortan Joe. Together with a group of captive wives, they mount a desperate bid for freedom across the unforgiving wasteland, leading to a relentless high‑octane chase full of vehicular combat, explosions, and survival against overwhelming odds.', 'Action, Adventure, Sci‑Fi', NULL, 'Tom Hardy, Charlize Theron, Nicholas Hoult, Hugh Keays‑Byrne, Rosie Huntington‑Whiteley, Zoë Kravitz, Riley Keough, Abbey Lee, Courtney Eaton', 'George Miller', '2015-05-15', 120, 8.1, '', 'uploads/movies/thumbnails/MOV-69C904BC47BEE_thumb.jpg', 'uploads/movies/posters/MOV-69C904BC47BEE_poster.jpg', 0, 0, 'published', 4, 0, 0, 0, 0, '2026-03-29 10:53:48', '2026-03-29 10:55:14', 0, 0, 30, 1, NULL, 'local'),
(23, 'MOV-69C90714D0118', 'Parasite (2019)', 'A poor South Korean family, the Kims, slowly infiltrates the lives of the wealthy Park family by securing jobs in their household under false pretenses. As the Kims enjoy the comforts of their employers’ luxurious home, tensions rise and dark secrets emerge, leading to shocking consequences as class disparities and social inequalities escalate into chaos.', 'Drama, Thriller, Mystery, Black Comedy', NULL, 'Song Kang‑ho, Lee Sun‑kyun, Cho Yeo‑jeong, Choi Woo‑shik, Park So‑dam, Jang Hye‑jin, Lee Jung‑eun, Park Myung‑hoon, Jung Ji‑So, Jung Hyeon‑Jun', 'Bong Joon‑Ho', '2019-05-30', 132, 8.5, '', 'uploads/movies/thumbnails/MOV-69C90714D0118_thumb.jpg', 'uploads/movies/posters/MOV-69C90714D0118_poster.jpg', 0, 0, 'published', 0, 0, 0, 0, 0, '2026-03-29 11:03:48', '2026-03-29 11:06:46', 0, 0, 30, 1, NULL, 'local'),
(24, 'MOV-69C907C260478', 'The Nun', 'A Gothic supernatural horror film and a spiritual prequel in The Conjuring universe, The Nun follows a Vatican‑sent priest and a novice nun sent to investigate the mysterious suicide of a young sister at a secluded Romanian abbey in 1952. There, they uncover a terrifying secret and confront a malevolent demonic force that takes on the form of a chilling nun.', 'Horror, Mystery, Thriller', NULL, 'Demián Bichir, Taissa Farmiga, Jonas Bloquet, Bonnie Aarons, Ingrid Bisu, Charlotte Hope', '', '2018-09-07', 96, 5.4, '', 'uploads/movies/thumbnails/MOV-69C907C260478_thumb.jpg', 'uploads/movies/posters/MOV-69C907C260478_poster.jpg', 0, 0, 'published', 0, 0, 0, 0, 0, '2026-03-29 11:06:42', '2026-03-29 11:06:42', 0, 0, 30, 1, NULL, 'local');

-- --------------------------------------------------------

--
-- Table structure for table `movie_reviews`
--

CREATE TABLE `movie_reviews` (
  `id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL COMMENT '1-5 stars',
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('approved','pending','rejected') DEFAULT 'approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `movie_reviews`
--

INSERT INTO `movie_reviews` (`id`, `movie_id`, `user_id`, `rating`, `comment`, `created_at`, `status`) VALUES
(2, 7, 5, 3, 'ilove my girlfriend', '2026-03-28 04:04:52', 'approved'),
(3, 6, 5, 5, 'testing', '2026-03-29 08:55:40', 'approved'),
(4, 9, 5, 5, 'Kinda fire', '2026-03-29 09:27:35', 'approved');

-- --------------------------------------------------------

--
-- Table structure for table `movie_stats`
--

CREATE TABLE `movie_stats` (
  `id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `watches_today` int(11) DEFAULT 0,
  `watches_week` int(11) DEFAULT 0,
  `watches_month` int(11) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `movie_videos`
--

CREATE TABLE `movie_videos` (
  `id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `quality` enum('480p','720p','1080p','4K') NOT NULL,
  `file_path` varchar(500) DEFAULT NULL COMMENT 'Local file path',
  `external_url` varchar(500) DEFAULT NULL COMMENT 'External video URL',
  `file_size` bigint(20) DEFAULT NULL COMMENT 'File size in bytes',
  `duration` int(11) DEFAULT NULL,
  `is_downloadable` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `movie_videos`
--

INSERT INTO `movie_videos` (`id`, `movie_id`, `quality`, `file_path`, `external_url`, `file_size`, `duration`, `is_downloadable`, `created_at`) VALUES
(7, 6, '1080p', NULL, 'https://ployan.me/watch/?v11#VWYzalFuaHd5MzNNUHR5dUZnRzgvNWFsc3M0Q2JUbkNLSDBSVVp4c3ZIQnBDNWhMU0tnZFphcXhuS0hwQ1lVNkR2cWdxS1NSNll3PQ', NULL, NULL, 1, '2026-03-27 17:16:25'),
(8, 6, '480p', NULL, 'https://ployan.me/watch/?v11#VWYzalFuaHd5MzNNUHR5dUZnRzgvNWFsc3M0Q2JUbkNLSDBSVVp4c3ZIQnBDNWhMU0tnZFphcXhuS0hwQ1lVNkR2cWdxS1NSNll3PQ', NULL, NULL, 1, '2026-03-27 17:17:42'),
(9, 6, '720p', NULL, 'https://ployan.me/watch/?v11#VWYzalFuaHd5MzNNUHR5dUZnRzgvNWFsc3M0Q2JUbkNLSDBSVVp4c3ZIQnBDNWhMU0tnZFphcXhuS0hwQ1lVNkR2cWdxS1NSNll3PQ', NULL, NULL, 1, '2026-03-27 17:17:42'),
(10, 7, '720p', NULL, 'https://ployan.me/watch/?v41#RXhwRGx3NDFwem40dkF5VS80bE8zNFRJNUtlaFB5NHoyNUYwUTZBQ0NLV290cFBZQlhhcEdIUVhoNjR5d0M1L3RhOWtjbS9XQ2dFPQ', NULL, NULL, 1, '2026-03-27 17:33:54'),
(11, 8, '1080p', NULL, 'https://ployan.me/watch/?v41#Q09NTkpNVDZoV25MTmhQS0tOWnptcmxGTmRIc1RUNWQ1UVFzTDEwWUJneS9QbDEwQ29PVjNNWEpyK1dZQ2RoYysxND0', NULL, NULL, 1, '2026-03-27 19:49:38'),
(12, 9, '720p', NULL, 'https://ployan.me/watch/?v41#cmxpVE43VE9naHpac2wzV2VPSUlUSU1TeHFhM2p4WUoybWJicENRelltbGpLQzh5VHdGMUkyMjAxMlh1VWRiaEVUZ0o', NULL, NULL, 1, '2026-03-27 19:58:09'),
(13, 10, '1080p', NULL, 'https://netoda.tech/watch/?v21#NlJKdXlObXNvK1pzeVZRUk52MzZsMXVvT2ZDR0RwWXhYa1pKVE9tMmxTamZFMHpYdG5Mb0xGbzU1bmJjdEdOc0VJZ0pONUJyR3RZPQ', NULL, NULL, 1, '2026-03-28 05:44:53'),
(14, 11, '1080p', NULL, 'https://netoda.tech/watch/?v21#SUFDWEpSRXJVVkhqQVY4S1B6UlpQN3VwUmdJWm53a3RqK2lDbUxBQ0R6dWVBeUNXSlVMdDdEWDhGNGlxL2pNeStZaUt6ME5oU2ZzPQ', NULL, NULL, 1, '2026-03-28 05:48:41'),
(16, 12, '1080p', 'high potential - Episode 1', 'https://netoda.tech/watch/?v21#bzc5MUsyMVNpeGZpNzBsbXNpY2JDb0ZFMjVSNWVlV2xwTGtPRHoxQ3E4eW9QeWFOL0c2TlpCNy9sMElnSWpMTDBQVlRsN2J3TzgwPQ', NULL, NULL, 1, '2026-03-28 06:19:14'),
(17, 12, '1080p', 'high potential - Episode 2', 'https://netoda.tech/watch/?v22#Q3d3eForUm1QY014U01MaWpCeWZYNE1LZzdpQ01kMVlnYk4rR3dTR1pPb2dKZ3NlVkMreFJuWWg0QklwS3g3Nmk0cWxMRy9RMXM4PQ', NULL, NULL, 1, '2026-03-28 06:19:14'),
(18, 13, '1080p', NULL, 'https://netoda.tech/watch/?v21#cFczNmZTa3JSUFRQcEtMZGdnMGFrRTFxNnp1eXB0ZUhpb2FMWS9lT2hVWHZRQTNLb2E5MGNPVzZoYkp4TjNEQzFIRmQ5ekdreWM0PQ', NULL, NULL, 1, '2026-03-28 12:10:21'),
(19, 14, '1080p', NULL, 'https://netoda.tech/watch/?v21#MTk5Z01XVnJKNVVxR1lqem1mcjU0WDFkeE82MWhxQWs5bWVmN0FWeHVVU2gzbWVwVFAzT25JMXFOUDFwdnNJTHlSND0', NULL, NULL, 1, '2026-03-28 12:14:38'),
(20, 15, '1080p', NULL, 'https://netoda.tech/watch/?v21#amlsQS9rSUh0RjBRTGpnT0dwNVFaanZHRmdma2pFR1FzOHJiaFg0djNPYlJWT3NveGVIeFM1Zll3TWNLZ1FDOUphTT0', NULL, NULL, 1, '2026-03-28 12:16:57'),
(21, 16, '1080p', NULL, 'https://netoda.tech/watch/?v21#YWlSRk5yUWF5MlJ3TTZieEYvZUgveFVtWkJtamt0ZFR1cnNqS2dibERzVWFOaitSaXBiUVpsdTUrdWNrMjZZdzRJMXA', NULL, NULL, 1, '2026-03-28 12:19:33'),
(22, 17, '480p', NULL, 'https://netoda.tech/watch/?v21#RTFoT1BtdTZhVnh5VU1PTWpnem4rekkrenVDdGZmQ0svNlBTRVc1SkdHOEdDYlBUdkkvaENKM2Q3akJJakw1R21MVmhseDBpRzVzPQ', NULL, NULL, 1, '2026-03-28 12:24:13'),
(23, 18, '1080p', NULL, 'https://netoda.tech/watch/?v21#bVRzd0dzWkRXT2FNMERDK1VoQm9kdlVSRjlTTlVXd3pXbHQvS0FTck9kdXVVeldtMTVvNUkvMHhaa1ZiaXJHNTREYz0', NULL, NULL, 1, '2026-03-28 12:26:01'),
(24, 19, '720p', NULL, 'https://netoda.tech/watch/?v21#K2VvcFduR0lQTTg3bTk2NjB2MGFSK0ZSanY4STFqUTlmd0d1aUlIRVVUT3k2RmgzSzcvS2ZxRDJzWmhSUi9HQ1g0b0daS0J6Qno4PQ', NULL, NULL, 1, '2026-03-29 10:31:52'),
(25, 20, '1080p', NULL, 'https://netoda.tech/watch/?v21#a01rZDBOb1NqWEZESEMwbTltSFZ1SXBKZVBIRFNqVWJCMld2K21BSVcxWEM5ZWM5bkhRakRhbUltQXJCaC84ekhZc00', NULL, NULL, 1, '2026-03-29 10:34:54'),
(26, 21, '1080p', NULL, 'https://netoda.tech/watch/?v21#Q0M2b0pTZGNzVk5BZldVWDJyRVlLVzRmR3VvUFJ4dTNvVXRVaGkrOXlPay9jWDBFMGZGM3Rnb1lSbU15V0x3TUg5VXU', NULL, NULL, 1, '2026-03-29 10:51:52'),
(27, 22, '1080p', NULL, 'https://ployan.me/watch/?v21#cG1MS2hwZHBmZ3VaRWdabkVzeGNjOENEdUpObjlaQ2l5WTNMNk1Oc1Y0OG80aUdNWGhuMUZKdHMyT0NXUk9YU1lNND0', NULL, NULL, 1, '2026-03-29 10:55:11'),
(28, 23, '1080p', NULL, 'https://netoda.tech/watch/?v21#ZXk3aDlmT0xWL0F6WVowSndLWVYzYm1kUk8xcUdGZDFZZzhzQWtGcFJYWDgwRW5tZStzaXN4ZWZEOXkyTkZCZXBhRjc', NULL, NULL, 1, '2026-03-29 11:03:48'),
(29, 24, '1080p', NULL, 'https://netoda.tech/watch/?v21#VGhLdkhIV01GdzBVRXVraGVGRXZJTW9LSWFGcDNTTVVkUitkS1d6cFVFZVkwa2M0S1ZGNlNaQjVnc1JRWitMWWRTWlU', NULL, NULL, 1, '2026-03-29 11:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `payment_date` date NOT NULL,
  `source` enum('adsense','adsterra','other') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'USD',
  `transaction_id` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','paid','failed') DEFAULT 'pending',
  `proof_file` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `module` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `module`, `action`, `description`, `created_at`) VALUES
(1, 'View Movies', 'movies', 'view', 'Can view movie list and details', '2026-03-28 11:52:46'),
(2, 'Add Movie', 'movies', 'add', 'Can add new movies/series', '2026-03-28 11:52:46'),
(3, 'Edit Movie', 'movies', 'edit', 'Can edit existing movies/series', '2026-03-28 11:52:46'),
(4, 'Delete Movie', 'movies', 'delete', 'Can delete movies/series', '2026-03-28 11:52:46'),
(5, 'Manage Videos', 'movies', 'manage_videos', 'Can manage movie videos and episodes', '2026-03-28 11:52:46'),
(6, 'Manage Subtitles', 'movies', 'manage_subtitles', 'Can manage movie subtitles', '2026-03-28 11:52:46'),
(7, 'View Categories', 'categories', 'view', 'Can view categories', '2026-03-28 11:52:46'),
(8, 'Add Category', 'categories', 'add', 'Can add new categories', '2026-03-28 11:52:46'),
(9, 'Edit Category', 'categories', 'edit', 'Can edit existing categories', '2026-03-28 11:52:46'),
(10, 'Delete Category', 'categories', 'delete', 'Can delete categories', '2026-03-28 11:52:46'),
(11, 'View Banners', 'cms', 'view_banners', 'Can view banners', '2026-03-28 11:52:46'),
(12, 'Manage Banners', 'cms', 'manage_banners', 'Can add/edit/delete banners', '2026-03-28 11:52:46'),
(13, 'View Featured', 'cms', 'view_featured', 'Can view featured content', '2026-03-28 11:52:46'),
(14, 'Manage Featured', 'cms', 'manage_featured', 'Can manage featured content', '2026-03-28 11:52:46'),
(15, 'View Announcements', 'cms', 'view_announcements', 'Can view announcements', '2026-03-28 11:52:46'),
(16, 'Manage Announcements', 'cms', 'manage_announcements', 'Can manage announcements', '2026-03-28 11:52:46'),
(17, 'Manage Settings', 'cms', 'manage_settings', 'Can manage homepage settings', '2026-03-28 11:52:46'),
(18, 'View Users', 'users', 'view', 'Can view user list', '2026-03-28 11:52:46'),
(19, 'Add User', 'users', 'add', 'Can add new users', '2026-03-28 11:52:46'),
(20, 'Edit User', 'users', 'edit', 'Can edit user details', '2026-03-28 11:52:46'),
(21, 'Delete User', 'users', 'delete', 'Can delete users', '2026-03-28 11:52:46'),
(22, 'Ban User', 'users', 'ban', 'Can ban/unban users', '2026-03-28 11:52:46'),
(23, 'Manage Roles', 'users', 'manage_roles', 'Can manage user roles and permissions', '2026-03-28 11:52:46'),
(24, 'View Posts', 'community', 'view_posts', 'Can view community posts', '2026-03-28 11:52:46'),
(25, 'Manage Posts', 'community', 'manage_posts', 'Can edit/delete/hide posts', '2026-03-28 11:52:46'),
(26, 'View Comments', 'community', 'view_comments', 'Can view comments', '2026-03-28 11:52:46'),
(27, 'Manage Comments', 'community', 'manage_comments', 'Can edit/delete comments', '2026-03-28 11:52:46'),
(28, 'View Reports', 'community', 'view_reports', 'Can view user reports', '2026-03-28 11:52:46'),
(29, 'Manage Reports', 'community', 'manage_reports', 'Can manage user reports', '2026-03-28 11:52:46'),
(30, 'View Downloads', 'downloads', 'view', 'Can view download logs', '2026-03-28 11:52:46'),
(31, 'Manage Downloads', 'downloads', 'manage', 'Can manage download settings', '2026-03-28 11:52:46'),
(32, 'View Download Stats', 'downloads', 'view_stats', 'Can view download statistics', '2026-03-28 11:52:46'),
(33, 'View Analytics', 'analytics', 'view', 'Can view analytics dashboard', '2026-03-28 11:52:46'),
(34, 'View Predictions', 'analytics', 'view_predictions', 'Can view AI predictions', '2026-03-28 11:52:46'),
(35, 'Export Reports', 'analytics', 'export', 'Can export analytics reports', '2026-03-28 11:52:46'),
(36, 'View Error Logs', 'logs', 'view_errors', 'Can view error logs', '2026-03-28 11:52:46'),
(37, 'Manage Error Logs', 'logs', 'manage_errors', 'Can manage error logs', '2026-03-28 11:52:46'),
(38, 'View Activity Logs', 'logs', 'view_activity', 'Can view activity logs', '2026-03-28 11:52:46'),
(39, 'Clear Logs', 'logs', 'clear', 'Can clear old logs', '2026-03-28 11:52:46'),
(40, 'View Donations', 'donations', 'view', 'Can view donations', '2026-03-28 11:52:46'),
(41, 'Manage Donations', 'donations', 'manage', 'Can manage donations', '2026-03-28 11:52:46'),
(42, 'View Ads', 'ads', 'view', 'Can view ad placements', '2026-03-28 11:52:46'),
(43, 'Manage Ads', 'ads', 'manage', 'Can manage ad placements', '2026-03-28 11:52:46'),
(44, 'View System Info', 'system', 'view', 'Can view system information', '2026-03-28 11:52:46'),
(45, 'Backup Database', 'system', 'backup', 'Can perform database backup', '2026-03-28 11:52:46'),
(46, 'Clear Cache', 'system', 'clear_cache', 'Can clear system cache', '2026-03-28 11:52:46');

-- --------------------------------------------------------

--
-- Table structure for table `post_comments`
--

CREATE TABLE `post_comments` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `parent_comment_id` int(11) DEFAULT NULL,
  `content` text NOT NULL,
  `status` enum('approved','pending','rejected') DEFAULT 'approved',
  `likes` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post_comments`
--

INSERT INTO `post_comments` (`id`, `post_id`, `user_id`, `parent_comment_id`, `content`, `status`, `likes`, `created_at`) VALUES
(1, 2, 5, NULL, 'soafer love ko sya', 'approved', 0, '2026-03-27 18:43:54'),
(2, 3, 5, NULL, 'yow shut the fuck up', 'approved', 0, '2026-03-27 18:51:56');

-- --------------------------------------------------------

--
-- Table structure for table `post_likes`
--

CREATE TABLE `post_likes` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('like','dislike') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post_likes`
--

INSERT INTO `post_likes` (`id`, `post_id`, `user_id`, `type`, `created_at`) VALUES
(2, 2, 5, 'dislike', '2026-03-27 18:43:42'),
(3, 2, 7, 'like', '2026-03-27 18:51:13'),
(4, 3, 5, 'like', '2026-03-27 18:51:50'),
(5, 4, 5, 'like', '2026-03-28 05:15:41');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role` enum('superadmin','admin','staff','users') NOT NULL,
  `permission_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role`, `permission_id`, `created_at`) VALUES
(1, 'superadmin', 43, '2026-03-28 11:52:46'),
(2, 'superadmin', 42, '2026-03-28 11:52:46'),
(3, 'superadmin', 35, '2026-03-28 11:52:46'),
(4, 'superadmin', 33, '2026-03-28 11:52:46'),
(5, 'superadmin', 34, '2026-03-28 11:52:46'),
(6, 'superadmin', 8, '2026-03-28 11:52:46'),
(7, 'superadmin', 10, '2026-03-28 11:52:46'),
(8, 'superadmin', 9, '2026-03-28 11:52:46'),
(9, 'superadmin', 7, '2026-03-28 11:52:46'),
(10, 'superadmin', 16, '2026-03-28 11:52:46'),
(11, 'superadmin', 12, '2026-03-28 11:52:46'),
(12, 'superadmin', 14, '2026-03-28 11:52:46'),
(13, 'superadmin', 17, '2026-03-28 11:52:46'),
(14, 'superadmin', 15, '2026-03-28 11:52:46'),
(15, 'superadmin', 11, '2026-03-28 11:52:46'),
(16, 'superadmin', 13, '2026-03-28 11:52:46'),
(17, 'superadmin', 27, '2026-03-28 11:52:46'),
(18, 'superadmin', 25, '2026-03-28 11:52:46'),
(19, 'superadmin', 29, '2026-03-28 11:52:46'),
(20, 'superadmin', 26, '2026-03-28 11:52:46'),
(21, 'superadmin', 24, '2026-03-28 11:52:46'),
(22, 'superadmin', 28, '2026-03-28 11:52:46'),
(23, 'superadmin', 41, '2026-03-28 11:52:46'),
(24, 'superadmin', 40, '2026-03-28 11:52:46'),
(25, 'superadmin', 31, '2026-03-28 11:52:46'),
(26, 'superadmin', 30, '2026-03-28 11:52:46'),
(27, 'superadmin', 32, '2026-03-28 11:52:46'),
(28, 'superadmin', 39, '2026-03-28 11:52:46'),
(29, 'superadmin', 37, '2026-03-28 11:52:46'),
(30, 'superadmin', 38, '2026-03-28 11:52:46'),
(31, 'superadmin', 36, '2026-03-28 11:52:46'),
(32, 'superadmin', 2, '2026-03-28 11:52:46'),
(33, 'superadmin', 4, '2026-03-28 11:52:46'),
(34, 'superadmin', 3, '2026-03-28 11:52:46'),
(35, 'superadmin', 6, '2026-03-28 11:52:46'),
(36, 'superadmin', 5, '2026-03-28 11:52:46'),
(37, 'superadmin', 1, '2026-03-28 11:52:46'),
(38, 'superadmin', 45, '2026-03-28 11:52:46'),
(39, 'superadmin', 46, '2026-03-28 11:52:46'),
(40, 'superadmin', 44, '2026-03-28 11:52:46'),
(41, 'superadmin', 19, '2026-03-28 11:52:46'),
(42, 'superadmin', 22, '2026-03-28 11:52:46'),
(43, 'superadmin', 21, '2026-03-28 11:52:46'),
(44, 'superadmin', 20, '2026-03-28 11:52:46'),
(45, 'superadmin', 23, '2026-03-28 11:52:46'),
(46, 'superadmin', 18, '2026-03-28 11:52:46'),
(64, 'admin', 1, '2026-03-28 11:52:46'),
(65, 'admin', 2, '2026-03-28 11:52:46'),
(66, 'admin', 3, '2026-03-28 11:52:46'),
(67, 'admin', 4, '2026-03-28 11:52:46'),
(68, 'admin', 5, '2026-03-28 11:52:46'),
(69, 'admin', 6, '2026-03-28 11:52:46'),
(70, 'admin', 7, '2026-03-28 11:52:46'),
(71, 'admin', 8, '2026-03-28 11:52:46'),
(72, 'admin', 9, '2026-03-28 11:52:46'),
(73, 'admin', 10, '2026-03-28 11:52:46'),
(74, 'admin', 11, '2026-03-28 11:52:46'),
(75, 'admin', 12, '2026-03-28 11:52:46'),
(76, 'admin', 13, '2026-03-28 11:52:46'),
(77, 'admin', 14, '2026-03-28 11:52:46'),
(78, 'admin', 15, '2026-03-28 11:52:46'),
(79, 'admin', 16, '2026-03-28 11:52:46'),
(80, 'admin', 17, '2026-03-28 11:52:46'),
(81, 'admin', 18, '2026-03-28 11:52:46'),
(82, 'admin', 19, '2026-03-28 11:52:46'),
(83, 'admin', 20, '2026-03-28 11:52:46'),
(84, 'admin', 21, '2026-03-28 11:52:46'),
(85, 'admin', 22, '2026-03-28 11:52:46'),
(86, 'admin', 24, '2026-03-28 11:52:46'),
(87, 'admin', 25, '2026-03-28 11:52:46'),
(88, 'admin', 26, '2026-03-28 11:52:46'),
(89, 'admin', 27, '2026-03-28 11:52:46'),
(90, 'admin', 28, '2026-03-28 11:52:46'),
(91, 'admin', 29, '2026-03-28 11:52:46'),
(92, 'admin', 30, '2026-03-28 11:52:46'),
(93, 'admin', 31, '2026-03-28 11:52:46'),
(94, 'admin', 32, '2026-03-28 11:52:46'),
(95, 'admin', 33, '2026-03-28 11:52:46'),
(96, 'admin', 34, '2026-03-28 11:52:46'),
(97, 'admin', 35, '2026-03-28 11:52:46'),
(98, 'admin', 36, '2026-03-28 11:52:46'),
(99, 'admin', 37, '2026-03-28 11:52:46'),
(100, 'admin', 38, '2026-03-28 11:52:46'),
(101, 'admin', 39, '2026-03-28 11:52:46'),
(102, 'admin', 40, '2026-03-28 11:52:46'),
(103, 'admin', 41, '2026-03-28 11:52:46'),
(104, 'admin', 42, '2026-03-28 11:52:46'),
(105, 'admin', 43, '2026-03-28 11:52:46'),
(106, 'admin', 44, '2026-03-28 11:52:46'),
(107, 'admin', 46, '2026-03-28 11:52:46'),
(127, 'staff', 1, '2026-03-28 11:52:46'),
(128, 'staff', 2, '2026-03-28 11:52:46'),
(129, 'staff', 3, '2026-03-28 11:52:46'),
(130, 'staff', 4, '2026-03-28 11:52:46'),
(131, 'staff', 5, '2026-03-28 11:52:46'),
(132, 'staff', 6, '2026-03-28 11:52:46'),
(133, 'staff', 7, '2026-03-28 11:52:46'),
(134, 'staff', 8, '2026-03-28 11:52:46'),
(135, 'staff', 9, '2026-03-28 11:52:46'),
(136, 'staff', 10, '2026-03-28 11:52:46'),
(137, 'staff', 11, '2026-03-28 11:52:46'),
(138, 'staff', 12, '2026-03-28 11:52:46'),
(139, 'staff', 13, '2026-03-28 11:52:46'),
(140, 'staff', 14, '2026-03-28 11:52:46'),
(141, 'staff', 15, '2026-03-28 11:52:46'),
(142, 'staff', 16, '2026-03-28 11:52:46'),
(143, 'staff', 17, '2026-03-28 11:52:46'),
(144, 'staff', 18, '2026-03-28 11:52:46'),
(145, 'staff', 26, '2026-03-28 11:52:46'),
(146, 'staff', 28, '2026-03-28 11:52:46'),
(147, 'staff', 33, '2026-03-28 11:52:46');

-- --------------------------------------------------------

--
-- Table structure for table `series`
--

CREATE TABLE `series` (
  `id` int(11) NOT NULL,
  `series_id` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `genre` varchar(255) DEFAULT NULL,
  `cast` text DEFAULT NULL,
  `director` varchar(255) DEFAULT NULL,
  `release_year` int(11) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `status` enum('ongoing','completed','hiatus') DEFAULT 'ongoing',
  `total_seasons` int(11) DEFAULT 0,
  `total_episodes` int(11) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `series_episodes`
--

CREATE TABLE `series_episodes` (
  `id` int(11) NOT NULL,
  `series_id` int(11) NOT NULL,
  `season_id` int(11) NOT NULL,
  `episode_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `video_path` varchar(500) DEFAULT NULL,
  `external_url` varchar(500) DEFAULT NULL,
  `download_enabled` tinyint(1) DEFAULT 1,
  `release_date` date DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `series_seasons`
--

CREATE TABLE `series_seasons` (
  `id` int(11) NOT NULL,
  `series_id` int(11) NOT NULL,
  `season_number` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `episode_count` int(11) DEFAULT 0,
  `release_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subtitles`
--

CREATE TABLE `subtitles` (
  `id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `language` varchar(50) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `update_reactions`
--

CREATE TABLE `update_reactions` (
  `id` int(11) NOT NULL,
  `update_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('like','dislike') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `update_reactions`
--

INSERT INTO `update_reactions` (`id`, `update_id`, `user_id`, `type`, `created_at`) VALUES
(1, 1, 5, 'like', '2026-03-27 18:44:15'),
(3, 3, 5, 'like', '2026-03-27 19:40:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) DEFAULT NULL,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `birthdate` date NOT NULL,
  `gender` enum('male','female','other','prefer_not_to_say') DEFAULT 'prefer_not_to_say',
  `password` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('superadmin','admin','staff','users') DEFAULT 'users',
  `status` enum('active','inactive','banned') DEFAULT 'active',
  `banned_until` datetime DEFAULT NULL,
  `ban_reason` text DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `fullname`, `username`, `email`, `birthdate`, `gender`, `password`, `profile_image`, `created_at`, `role`, `status`, `banned_until`, `ban_reason`, `last_login`, `last_ip`) VALUES
(1, 'CDL-69C28B2811EC9', 'Viray Stephen kyle', 'yukki', 'stephenviray12@gmail.com', '2004-02-10', 'prefer_not_to_say', '$2y$10$S2/2Mdl1/05o6ee/orJVceyBqgxHY8E/S7FDKMxA2eorAl.rbBYE6', 'uploads/profiles/69c28b2800fea_Kim Minji New jeans.jpg', '2026-03-24 13:01:28', 'superadmin', 'active', NULL, NULL, NULL, NULL),
(5, 'CDL-69C28D075CE31', 'Mariefe Baturi', 'riri', 'yenajigumina12@gmail.com', '2004-02-10', 'prefer_not_to_say', '$2y$10$/hY3ukwxYLSWLQdWwmzZDOv4hAYHhqKYnNTAADPmgxkAWHo3JXq16', 'uploads/profiles/69c28d074cadf_584731723_122178065360450000_8845485990124799398_n.jpg', '2026-03-24 13:09:27', 'users', 'active', NULL, NULL, NULL, NULL),
(7, 'CDL-69C665AD2F6A6', '123', 'admin', 'stephenviray1112@gmail.com', '2004-02-10', 'male', '$2y$10$ergQQfQvGcKYIP8IJ/vsx.rqXOMweeQZUk9w8BKv8adFNUH.DG48C', NULL, '2026-03-27 11:10:37', 'staff', 'banned', '2026-04-10 23:59:59', 'testt', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_activity`
--

CREATE TABLE `user_activity` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity_type` enum('watch','download','login','logout','search','comment') NOT NULL,
  `movie_id` int(11) DEFAULT NULL,
  `movie_title` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_activity`
--

INSERT INTO `user_activity` (`id`, `user_id`, `activity_type`, `movie_id`, `movie_title`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, '', NULL, NULL, 'Added new user: admin', '::1', '2026-03-27 11:10:37'),
(2, 1, '', NULL, NULL, 'User banned by admin. Reason: testt', '::1', '2026-03-27 11:10:57'),
(3, 1, '', NULL, NULL, 'Added new movie: This Time, I Am the Villain', '::1', '2026-03-27 12:01:55'),
(4, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:09:20'),
(5, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:20:11'),
(6, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:20:17'),
(7, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:20:20'),
(8, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:21:05'),
(9, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:31:10'),
(10, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:31:28'),
(11, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:31:33'),
(12, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:37:39'),
(13, 1, '', NULL, NULL, 'Edited movie: This Time, I Am the Villain', '::1', '2026-03-27 12:37:55'),
(14, 1, '', NULL, NULL, 'Added new movie: Annabelle', '::1', '2026-03-27 12:41:07'),
(15, 1, '', NULL, NULL, 'Added new movie: test', '::1', '2026-03-27 16:22:18'),
(16, 1, '', NULL, NULL, 'Added new movie: asd', '::1', '2026-03-27 16:39:28'),
(17, 1, '', NULL, NULL, 'Deleted movie: test', '::1', '2026-03-27 16:42:26'),
(18, 1, '', NULL, NULL, 'Added new movie: tete', '::1', '2026-03-27 17:00:22'),
(19, 1, '', NULL, NULL, 'Edited movie: tete', '::1', '2026-03-27 17:02:28'),
(20, 1, '', NULL, NULL, 'Deleted movie: tete', '::1', '2026-03-27 17:07:55'),
(21, 1, '', NULL, NULL, 'Deleted movie: asd', '::1', '2026-03-27 17:07:58'),
(22, 1, '', NULL, NULL, 'Deleted movie: This Time, I Am the Villain', '::1', '2026-03-27 17:10:24'),
(23, 1, '', NULL, NULL, 'Added new movie: The Great Flood (2025)', '::1', '2026-03-27 17:16:25'),
(24, 1, '', NULL, NULL, 'Edited movie: The Great Flood (2025)', '::1', '2026-03-27 17:17:42'),
(25, 1, '', NULL, NULL, 'Added new movie: The Conjuring: Last Rites (2025)', '::1', '2026-03-27 17:33:54'),
(26, 1, '', NULL, NULL, 'Updated post ID: 3 to hidden', '::1', '2026-03-27 19:12:24'),
(27, 1, '', NULL, NULL, 'Deleted request ID: 2', '::1', '2026-03-27 19:13:15'),
(28, 1, '', NULL, NULL, 'Deleted request ID: 2', '::1', '2026-03-27 19:16:40'),
(29, 1, '', NULL, NULL, 'Added update: Hey people this is test', '::1', '2026-03-27 19:16:59'),
(30, 1, '', NULL, NULL, 'Updated comment ID: 2 to rejected', '::1', '2026-03-27 19:19:27'),
(31, 1, '', NULL, NULL, 'Updated comment ID: 1 to rejected', '::1', '2026-03-27 19:19:46'),
(32, 1, '', NULL, NULL, 'Updated comment ID: 1 to approved', '::1', '2026-03-27 19:19:52'),
(33, 1, '', NULL, NULL, 'Updated comment ID: 2 to approved', '::1', '2026-03-27 19:19:56'),
(34, 1, '', NULL, NULL, 'Added update: 🌙 Welcome to Our New Lunar Team Members! 🌙', '::1', '2026-03-27 19:22:49'),
(35, 1, '', NULL, NULL, 'Edited update: 🌙 Welcome to Our New Lunar Team Members! 🌙', '::1', '2026-03-27 19:22:56'),
(36, 1, '', NULL, NULL, 'Edited update: Hey people this is test', '::1', '2026-03-27 19:23:05'),
(37, 1, '', NULL, NULL, 'Edited update: 🌙 Welcome to Our New Lunar Team Members! 🌙', '::1', '2026-03-27 19:23:09'),
(38, 1, '', NULL, NULL, 'Edited update: 🌙 Welcome to Our New Lunar Team Members! 🌙', '::1', '2026-03-27 19:23:30'),
(39, 1, '', NULL, NULL, 'Edited update: 🌙 Welcome to Our New Lunar Team Members! 🌙', '::1', '2026-03-27 19:24:01'),
(40, 1, '', NULL, NULL, 'Edited update: 🌙 Welcome to Our New Lunar Team Members! 🌙', '::1', '2026-03-27 19:24:23'),
(41, 1, '', NULL, NULL, 'Edited update: 🌙 Welcome to Our New Lunar Team Members! 🌙', '::1', '2026-03-27 19:26:30'),
(42, 1, '', NULL, NULL, 'Deleted update ID: 2', '::1', '2026-03-27 19:40:47'),
(43, 1, '', NULL, NULL, 'Added new movie: The Social Network (2010)', '::1', '2026-03-27 19:49:38'),
(44, 1, '', NULL, NULL, 'Added new movie: Ouija: Origin of Evil', '::1', '2026-03-27 19:58:09'),
(45, 1, '', NULL, NULL, 'Deleted movie: Annabelle', '::1', '2026-03-27 20:28:04'),
(46, 1, '', NULL, NULL, 'Added new movie: Whistle', '::1', '2026-03-28 05:44:53'),
(47, 1, '', NULL, NULL, 'Edited movie: Whistle', '::1', '2026-03-28 05:45:31'),
(48, 1, '', NULL, NULL, 'Added new movie: Jurassic World: Rebirth', '::1', '2026-03-28 05:48:41'),
(49, 1, '', NULL, NULL, 'Edited movie: Jurassic World: Rebirth', '::1', '2026-03-28 05:50:56'),
(50, 1, '', NULL, NULL, 'Added new series: High Potential - Season 2', '::1', '2026-03-28 06:19:14'),
(51, 1, '', NULL, NULL, 'Edited series: Jurassic World: Rebirth', '::1', '2026-03-28 07:29:03'),
(52, 1, '', NULL, NULL, 'Edited series: Jurassic World: Rebirth', '::1', '2026-03-28 07:29:11'),
(53, 1, '', NULL, NULL, 'Edited series: Jurassic World: Rebirth', '::1', '2026-03-28 07:29:26'),
(54, 1, '', NULL, NULL, 'Edited series: High Potential - Season 2', '::1', '2026-03-28 07:29:59'),
(55, 1, '', NULL, NULL, 'Edited series: Jurassic World: Rebirth', '::1', '2026-03-28 07:30:04'),
(56, 1, '', NULL, NULL, 'Edited series: Jurassic World: Rebirth', '::1', '2026-03-28 07:31:39'),
(57, 1, '', NULL, NULL, 'Edited series: Jurassic World: Rebirth', '::1', '2026-03-28 07:31:48'),
(58, 1, '', NULL, NULL, 'Edited series: Jurassic World: Rebirth', '::1', '2026-03-28 07:32:47'),
(59, 1, '', NULL, NULL, 'Edited series: Whistle', '::1', '2026-03-28 08:01:44'),
(60, 1, '', NULL, NULL, 'Edited movie: Whistle', '::1', '2026-03-28 08:04:51'),
(61, 1, '', NULL, NULL, 'Added movie ID: 6 to popular section', '::1', '2026-03-28 08:25:05'),
(62, 1, '', NULL, NULL, 'Added movie ID: 8 to recommended section', '::1', '2026-03-28 08:25:18'),
(63, 1, '', NULL, NULL, 'Added movie ID: 10 to trending section', '::1', '2026-03-28 08:25:29'),
(64, 1, '', NULL, NULL, 'Removed featured item ID: 3', '::1', '2026-03-28 08:25:36'),
(65, 1, '', NULL, NULL, 'Added movie ID: 8 to recommended section', '::1', '2026-03-28 08:25:44'),
(66, 1, '', NULL, NULL, 'Added banner: testtt', '::1', '2026-03-28 08:26:22'),
(67, 1, '', NULL, NULL, 'Added banner: asdasd', '::1', '2026-03-28 08:39:15'),
(68, 1, '', NULL, NULL, 'Deleted announcement: dasf', '::1', '2026-03-28 08:42:53'),
(69, 1, '', NULL, NULL, 'Added announcement: New Movie', '::1', '2026-03-28 08:43:30'),
(70, 1, '', NULL, NULL, 'Edited announcement: New Movie', '::1', '2026-03-28 08:43:44'),
(71, 1, '', NULL, NULL, 'Edited announcement: New Movie', '::1', '2026-03-28 08:44:05'),
(72, 1, '', NULL, NULL, 'Edited announcement: New Movie', '::1', '2026-03-28 08:44:15'),
(73, 1, '', NULL, NULL, 'Edited announcement: New Movie', '::1', '2026-03-28 08:44:37'),
(74, 1, '', NULL, NULL, 'Edited announcement: New Movie', '::1', '2026-03-28 08:44:57'),
(75, 1, '', NULL, NULL, 'Added banner: twest', '::1', '2026-03-28 08:50:05'),
(76, 1, '', NULL, NULL, 'Edited banner: twest', '::1', '2026-03-28 08:50:19'),
(77, 1, '', NULL, NULL, 'Deleted banner: twest', '::1', '2026-03-28 09:32:40'),
(78, 1, '', NULL, NULL, 'Added banner: Ouija: Origin of Evil', '::1', '2026-03-28 09:34:18'),
(79, 1, '', NULL, NULL, 'Updated homepage settings', '::1', '2026-03-28 09:35:18'),
(80, 1, '', NULL, NULL, 'Updated homepage settings', '::1', '2026-03-28 09:36:01'),
(81, 1, '', NULL, NULL, 'Cleared error logs older than 30 days', '::1', '2026-03-28 10:23:22'),
(82, 1, '', NULL, NULL, 'Deleted error #30', '::1', '2026-03-28 10:23:26'),
(83, 1, '', NULL, NULL, 'Deleted error #31', '::1', '2026-03-28 10:23:27'),
(84, 1, '', NULL, NULL, 'Deleted error #29', '::1', '2026-03-28 10:23:28'),
(85, 1, '', NULL, NULL, 'Updated Adsterra API token', '::1', '2026-03-28 11:35:25'),
(86, 1, '', NULL, NULL, 'Added new movie: Pretty Lethal', '::1', '2026-03-28 12:10:21'),
(87, 1, '', NULL, NULL, 'Added new movie: San Andreas', '::1', '2026-03-28 12:14:38'),
(88, 1, '', NULL, NULL, 'Added new movie: San Andreas Quake', '::1', '2026-03-28 12:16:57'),
(89, 1, '', NULL, NULL, 'Added new movie: San Andreas Mega Quake', '::1', '2026-03-28 12:19:33'),
(90, 1, '', NULL, NULL, 'Added new movie: Return to Silent Hill', '::1', '2026-03-28 12:24:13'),
(91, 1, '', NULL, NULL, 'Added new movie: Silent Hill: Revelation', '::1', '2026-03-28 12:26:01'),
(92, 1, '', NULL, NULL, 'Added banner: Pretty Lethal', '::1', '2026-03-29 00:56:43'),
(93, 1, '', NULL, NULL, 'Edited banner: Pretty Lethal', '::1', '2026-03-29 00:56:50'),
(94, 1, '', NULL, NULL, 'Added banner: The Great Flood (2025)', '::1', '2026-03-29 00:58:07'),
(95, 1, '', NULL, NULL, 'Edited banner: Pretty Lethal', '::1', '2026-03-29 00:59:10'),
(96, 1, '', NULL, NULL, 'Added new movie: Now You See Me: Now You Don’t', '::1', '2026-03-29 10:31:52'),
(97, 1, '', NULL, NULL, 'Added new movie: Now You See Me 2', '::1', '2026-03-29 10:34:54'),
(98, 1, '', NULL, NULL, 'Added new movie: Avengers: Endgame', '::1', '2026-03-29 10:51:52'),
(99, 1, '', NULL, NULL, 'Added new movie: Mad Max: Fury Road', '::1', '2026-03-29 10:53:48'),
(100, 1, '', NULL, NULL, 'Edited movie: Mad Max: Fury Road', '::1', '2026-03-29 10:54:13'),
(101, 1, '', NULL, NULL, 'Edited movie: Avengers: Endgame', '::1', '2026-03-29 10:54:20'),
(102, 1, '', NULL, NULL, 'Edited movie: Mad Max: Fury Road', '::1', '2026-03-29 10:55:11'),
(103, 1, '', NULL, NULL, 'Added new movie: Parasite (2019)', '::1', '2026-03-29 11:03:48'),
(104, 1, '', NULL, NULL, 'Added new movie: The Nun', '::1', '2026-03-29 11:06:42'),
(105, 1, '', NULL, NULL, 'Edited movie: Parasite (2019)', '::1', '2026-03-29 11:06:46'),
(106, 1, '', NULL, NULL, 'Added movie ID: 21 to trending section', '::1', '2026-03-29 11:07:39'),
(107, 1, '', NULL, NULL, 'Added movie ID: 12 to trending section', '::1', '2026-03-29 11:07:53'),
(108, 1, '', NULL, NULL, 'Added movie ID: 21 to popular section', '::1', '2026-03-29 11:08:12'),
(109, 1, '', NULL, NULL, 'Added movie ID: 19 to popular section', '::1', '2026-03-29 11:08:25'),
(110, 1, '', NULL, NULL, 'Added movie ID: 13 to trending section', '::1', '2026-03-29 11:08:44'),
(111, 1, '', NULL, NULL, 'Added movie ID: 18 to trending section', '::1', '2026-03-29 11:08:52'),
(112, 1, '', NULL, NULL, 'Added movie ID: 7 to trending section', '::1', '2026-03-29 11:09:06'),
(113, 1, '', NULL, NULL, 'Added movie ID: 11 to popular section', '::1', '2026-03-29 11:09:17'),
(114, 1, '', NULL, NULL, 'Added movie ID: 17 to popular section', '::1', '2026-03-29 11:09:36'),
(115, 1, '', NULL, NULL, 'Added movie ID: 23 to popular section', '::1', '2026-03-29 11:10:20');

-- --------------------------------------------------------

--
-- Table structure for table `user_community_stats`
--

CREATE TABLE `user_community_stats` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_posts` int(11) DEFAULT 0,
  `total_comments` int(11) DEFAULT 0,
  `total_likes_received` int(11) DEFAULT 0,
  `total_dislikes_received` int(11) DEFAULT 0,
  `weekly_score` int(11) DEFAULT 0,
  `monthly_score` int(11) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_reports`
--

CREATE TABLE `user_reports` (
  `id` int(11) NOT NULL,
  `reporter_id` int(11) DEFAULT NULL COMMENT 'User who filed the report',
  `reported_type` enum('movie','comment','post','user') NOT NULL,
  `reported_id` int(11) NOT NULL,
  `reported_title` varchar(255) DEFAULT NULL,
  `reason` enum('copyright','abuse','spam','harassment','inappropriate','other') NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','reviewing','resolved','dismissed') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `resolved_by` int(11) DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_requests`
--

CREATE TABLE `user_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_requests`
--

INSERT INTO `user_requests` (`id`, `user_id`, `title`, `description`, `status`, `created_at`) VALUES
(1, 5, 'test', 'testt', 'pending', '2026-03-27 15:08:51');

-- --------------------------------------------------------

--
-- Table structure for table `watchlist`
--

CREATE TABLE `watchlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `watchlist`
--

INSERT INTO `watchlist` (`id`, `user_id`, `movie_id`, `added_at`) VALUES
(5, 5, 8, '2026-03-28 05:12:13');

-- --------------------------------------------------------

--
-- Table structure for table `watch_history`
--

CREATE TABLE `watch_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `movie_id` int(11) NOT NULL,
  `movie_title` varchar(255) NOT NULL,
  `watch_duration` int(11) DEFAULT 0,
  `completed` tinyint(1) DEFAULT 0,
  `watched_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `adsterra_settings`
--
ALTER TABLE `adsterra_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ad_clicks`
--
ALTER TABLE `ad_clicks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ad_id` (`ad_id`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `ad_impressions`
--
ALTER TABLE `ad_impressions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ad_id` (`ad_id`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `ip_address` (`ip_address`);

--
-- Indexes for table `ad_placements`
--
ALTER TABLE `ad_placements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `location` (`location`),
  ADD KEY `is_active` (`is_active`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`),
  ADD KEY `is_pinned` (`is_pinned`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movie_id` (`movie_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `comment_likes`
--
ALTER TABLE `comment_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_comment_like` (`comment_id`,`user_id`),
  ADD KEY `comment_id` (`comment_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `community_chat_messages`
--
ALTER TABLE `community_chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `community_posts`
--
ALTER TABLE `community_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `parent_post_id` (`parent_post_id`),
  ADD KEY `category` (`category`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `community_updates`
--
ALTER TABLE `community_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`),
  ADD KEY `is_pinned` (`is_pinned`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `downloads`
--
ALTER TABLE `downloads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `download_logs`
--
ALTER TABLE `download_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `movie_id` (`movie_id`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `download_tokens`
--
ALTER TABLE `download_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `movie_id` (`movie_id`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Indexes for table `error_logs`
--
ALTER TABLE `error_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `error_type` (`error_type`),
  ADD KEY `severity` (`severity`),
  ADD KEY `status` (`status`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_severity` (`severity`);

--
-- Indexes for table `featured_movies`
--
ALTER TABLE `featured_movies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_featured` (`movie_id`,`section`),
  ADD KEY `movie_id` (`movie_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `homepage_settings`
--
ALTER TABLE `homepage_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `movies`
--
ALTER TABLE `movies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `movie_id` (`movie_id`),
  ADD KEY `status` (`status`),
  ADD KEY `genre` (`genre`(191)),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_trending_score` (`trending_score`),
  ADD KEY `idx_views` (`views`);

--
-- Indexes for table `movie_reviews`
--
ALTER TABLE `movie_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movie_id` (`movie_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `movie_stats`
--
ALTER TABLE `movie_stats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `movie_id` (`movie_id`);

--
-- Indexes for table `movie_videos`
--
ALTER TABLE `movie_videos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movie_id` (`movie_id`),
  ADD KEY `quality` (`quality`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payment_date` (`payment_date`),
  ADD KEY `source` (`source`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_permission` (`module`,`action`);

--
-- Indexes for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `parent_comment_id` (`parent_comment_id`);

--
-- Indexes for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`post_id`,`user_id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_role_permission` (`role`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `series`
--
ALTER TABLE `series`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `series_id` (`series_id`);

--
-- Indexes for table `series_episodes`
--
ALTER TABLE `series_episodes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `series_episode` (`series_id`,`season_id`,`episode_number`),
  ADD KEY `series_id` (`series_id`),
  ADD KEY `season_id` (`season_id`);

--
-- Indexes for table `series_seasons`
--
ALTER TABLE `series_seasons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `series_season` (`series_id`,`season_number`),
  ADD KEY `series_id` (`series_id`);

--
-- Indexes for table `subtitles`
--
ALTER TABLE `subtitles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movie_id` (`movie_id`);

--
-- Indexes for table `update_reactions`
--
ALTER TABLE `update_reactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_update_reaction` (`update_id`,`user_id`),
  ADD KEY `update_id` (`update_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `user_activity`
--
ALTER TABLE `user_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `activity_type` (`activity_type`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_activity_type` (`activity_type`),
  ADD KEY `idx_activity_date` (`created_at`),
  ADD KEY `idx_activity_type_date` (`activity_type`,`created_at`);

--
-- Indexes for table `user_community_stats`
--
ALTER TABLE `user_community_stats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_stats` (`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_reports`
--
ALTER TABLE `user_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reporter_id` (`reporter_id`),
  ADD KEY `reported_type` (`reported_type`),
  ADD KEY `status` (`status`),
  ADD KEY `resolved_by` (`resolved_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `user_requests`
--
ALTER TABLE `user_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `watchlist`
--
ALTER TABLE `watchlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_watchlist` (`user_id`,`movie_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `movie_id` (`movie_id`);

--
-- Indexes for table `watch_history`
--
ALTER TABLE `watch_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_watched_at` (`watched_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `adsterra_settings`
--
ALTER TABLE `adsterra_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ad_clicks`
--
ALTER TABLE `ad_clicks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_impressions`
--
ALTER TABLE `ad_impressions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ad_placements`
--
ALTER TABLE `ad_placements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `banners`
--
ALTER TABLE `banners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `comment_likes`
--
ALTER TABLE `comment_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `community_chat_messages`
--
ALTER TABLE `community_chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `community_posts`
--
ALTER TABLE `community_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `community_updates`
--
ALTER TABLE `community_updates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `downloads`
--
ALTER TABLE `downloads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `download_logs`
--
ALTER TABLE `download_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `download_tokens`
--
ALTER TABLE `download_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `error_logs`
--
ALTER TABLE `error_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `featured_movies`
--
ALTER TABLE `featured_movies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `homepage_settings`
--
ALTER TABLE `homepage_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `movies`
--
ALTER TABLE `movies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `movie_reviews`
--
ALTER TABLE `movie_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `movie_stats`
--
ALTER TABLE `movie_stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `movie_videos`
--
ALTER TABLE `movie_videos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `post_comments`
--
ALTER TABLE `post_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `post_likes`
--
ALTER TABLE `post_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=148;

--
-- AUTO_INCREMENT for table `series`
--
ALTER TABLE `series`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `series_episodes`
--
ALTER TABLE `series_episodes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `series_seasons`
--
ALTER TABLE `series_seasons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subtitles`
--
ALTER TABLE `subtitles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `update_reactions`
--
ALTER TABLE `update_reactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_activity`
--
ALTER TABLE `user_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

--
-- AUTO_INCREMENT for table `user_community_stats`
--
ALTER TABLE `user_community_stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_reports`
--
ALTER TABLE `user_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_requests`
--
ALTER TABLE `user_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `watchlist`
--
ALTER TABLE `watchlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `watch_history`
--
ALTER TABLE `watch_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ad_clicks`
--
ALTER TABLE `ad_clicks`
  ADD CONSTRAINT `ad_clicks_ibfk_1` FOREIGN KEY (`ad_id`) REFERENCES `ad_placements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ad_impressions`
--
ALTER TABLE `ad_impressions`
  ADD CONSTRAINT `ad_impressions_ibfk_1` FOREIGN KEY (`ad_id`) REFERENCES `ad_placements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `banners`
--
ALTER TABLE `banners`
  ADD CONSTRAINT `banners_ibfk_1` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `comment_likes`
--
ALTER TABLE `comment_likes`
  ADD CONSTRAINT `comment_likes_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `post_comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comment_likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `community_chat_messages`
--
ALTER TABLE `community_chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `community_posts`
--
ALTER TABLE `community_posts`
  ADD CONSTRAINT `community_posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `community_posts_ibfk_2` FOREIGN KEY (`parent_post_id`) REFERENCES `community_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `community_updates`
--
ALTER TABLE `community_updates`
  ADD CONSTRAINT `community_updates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `downloads`
--
ALTER TABLE `downloads`
  ADD CONSTRAINT `downloads_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `download_logs`
--
ALTER TABLE `download_logs`
  ADD CONSTRAINT `download_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `download_logs_ibfk_2` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `download_tokens`
--
ALTER TABLE `download_tokens`
  ADD CONSTRAINT `download_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `download_tokens_ibfk_2` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `error_logs`
--
ALTER TABLE `error_logs`
  ADD CONSTRAINT `error_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `featured_movies`
--
ALTER TABLE `featured_movies`
  ADD CONSTRAINT `featured_movies_ibfk_1` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `movies`
--
ALTER TABLE `movies`
  ADD CONSTRAINT `movies_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `movie_reviews`
--
ALTER TABLE `movie_reviews`
  ADD CONSTRAINT `movie_reviews_ibfk_1` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `movie_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `movie_stats`
--
ALTER TABLE `movie_stats`
  ADD CONSTRAINT `movie_stats_ibfk_1` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `movie_videos`
--
ALTER TABLE `movie_videos`
  ADD CONSTRAINT `movie_videos_ibfk_1` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD CONSTRAINT `post_comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `community_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_comments_ibfk_3` FOREIGN KEY (`parent_comment_id`) REFERENCES `post_comments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD CONSTRAINT `post_likes_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `community_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `series_episodes`
--
ALTER TABLE `series_episodes`
  ADD CONSTRAINT `series_episodes_ibfk_1` FOREIGN KEY (`series_id`) REFERENCES `series` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `series_episodes_ibfk_2` FOREIGN KEY (`season_id`) REFERENCES `series_seasons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `series_seasons`
--
ALTER TABLE `series_seasons`
  ADD CONSTRAINT `series_seasons_ibfk_1` FOREIGN KEY (`series_id`) REFERENCES `series` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subtitles`
--
ALTER TABLE `subtitles`
  ADD CONSTRAINT `subtitles_ibfk_1` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `update_reactions`
--
ALTER TABLE `update_reactions`
  ADD CONSTRAINT `update_reactions_ibfk_1` FOREIGN KEY (`update_id`) REFERENCES `community_updates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `update_reactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_activity`
--
ALTER TABLE `user_activity`
  ADD CONSTRAINT `user_activity_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_community_stats`
--
ALTER TABLE `user_community_stats`
  ADD CONSTRAINT `user_community_stats_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_reports`
--
ALTER TABLE `user_reports`
  ADD CONSTRAINT `user_reports_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `user_reports_ibfk_2` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_requests`
--
ALTER TABLE `user_requests`
  ADD CONSTRAINT `user_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `watchlist`
--
ALTER TABLE `watchlist`
  ADD CONSTRAINT `watchlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `watchlist_ibfk_2` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `watch_history`
--
ALTER TABLE `watch_history`
  ADD CONSTRAINT `watch_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
