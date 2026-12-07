-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 07, 2026 at 06:03 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `reddit_ideas`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_analyses`
--

CREATE TABLE `ai_analyses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `post_id` bigint(20) UNSIGNED DEFAULT NULL,
  `analysis_type` varchar(50) NOT NULL,
  `model` varchar(100) DEFAULT NULL,
  `analysis_status` varchar(20) NOT NULL DEFAULT '''pending''',
  `prompt_tokens` int(10) UNSIGNED DEFAULT NULL,
  `completion_tokens` int(10) UNSIGNED DEFAULT NULL,
  `cost` decimal(10,6) NOT NULL DEFAULT 0.000000,
  `analysis_result` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `provider` varchar(50) NOT NULL DEFAULT 'deepseek',
  `total_tokens` int(10) UNSIGNED DEFAULT NULL,
  `version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `analyzed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_analyses`
--

INSERT INTO `ai_analyses` (`id`, `post_id`, `analysis_type`, `model`, `analysis_status`, `prompt_tokens`, `completion_tokens`, `cost`, `analysis_result`, `error_message`, `created_at`, `updated_at`, `provider`, `total_tokens`, `version`, `analyzed_at`) VALUES
(27, 23, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'failed', NULL, NULL, 0.000000, NULL, 'AI analysis failed due to an unexpected server error.', '2026-12-05 05:05:50', '2026-12-05 05:05:57', 'deepseek', NULL, 1, NULL),
(28, 24, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'failed', NULL, NULL, 0.000000, NULL, 'AI analysis failed due to an unexpected server error.', '2026-12-05 05:06:44', '2026-12-05 05:06:52', 'deepseek', NULL, 1, NULL),
(29, 23, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'failed', NULL, NULL, 0.000000, NULL, 'AI analysis failed due to an unexpected server error.', '2026-12-05 05:08:37', '2026-12-05 05:08:45', 'deepseek', NULL, 2, NULL),
(30, 22, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'failed', NULL, NULL, 0.000000, NULL, 'AI analysis failed due to an unexpected server error.', '2026-12-05 09:53:32', '2026-12-05 09:53:40', 'deepseek', NULL, 1, NULL),
(31, 20, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'completed', 1265, 1240, 0.000000, '{\"problem_identification\":\"Moderators and community members of r\\/SaaS are overwhelmed by a constant influx of promotional content, spam, ads, and automated campaigns from SaaS products designed for advertising and promotional outreach, which drowns out organic, relevant discussions and turns the subreddit into a marketplace-like space.\",\"main_pain_point\":\"Promotional and advertising SaaS tools flood public forums with automated, low-quality content, pushing down genuine conversations and degrading community quality.\",\"root_cause\":\"An increasing number of SaaS products are built specifically to automate promotional posts, comments, DMs, replies, and campaigns on Reddit and other platforms, prioritizing advertisers\' needs over community health, with little regard for the communities being bombarded.\",\"current_workaround\":\"The moderators are implementing a new rule banning promotion, recommendation, launch announcements, feedback requests, recruiting, and user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation; violations may result in permanent bans and blacklisting of tool names and URLs.\",\"existing_solution_limitations\":\"The current moderation approach relies on manual rule enforcement, user reports, and blacklisting, which is reactive and may not scale against automated promotional tools; the post does not describe any automated detection or prevention system.\",\"solution_gap\":\"There is no described tool or system that automatically detects, filters, or mitigates promotional\\/advertising SaaS content and automated campaigns in online communities, nor a way to distinguish organic conversation from automated promotional outreach at scale.\",\"business_opportunity\":\"A community moderation and content-quality platform that detects and filters automated promotional content, spam, and advertising SaaS campaigns across public platforms, helping moderators preserve organic discussion. This is a hypothesis based on a single moderator announcement and requires validation of demand and willingness to pay.\",\"suggested_product_type\":\"Automated moderation and spam\\/promotion detection SaaS for online communities and forums.\",\"target_audience\":\"Subreddit moderators, community managers, forum administrators, and platform trust-and-safety teams managing public discussion spaces.\",\"suggested_mvp_features\":[\"Automated detection of promotional and advertising SaaS content patterns (posts, comments, DMs)\",\"Spam and campaign clustering to identify coordinated promotional outreach\",\"Moderator dashboard with review queue, reporting, and one-click removal\",\"Blacklist management for tool names and URLs\",\"Configurable rules for allowed vs. banned promotional content categories\",\"Audit log and appeal workflow for flagged users\"],\"monetization_ideas\":[\"Subscription tiers for moderators\\/community managers based on community size or moderation volume\",\"Freemium with basic detection and paid advanced automation\\/analytics\",\"Enterprise licensing to platform trust-and-safety teams\"],\"risks_and_limitations\":[\"Single Reddit post is not proof of market demand or willingness to pay\",\"Detection of promotional content is difficult and prone to false positives\\/negatives\",\"Adversarial evasion by promotional tools may require continuous model updates\",\"Platforms may build native moderation features, reducing third-party need\",\"Moderators often rely on free tools and may resist paid subscriptions\",\"The post reflects moderator policy, not direct customer purchase intent\"],\"evidence_from_post\":[\"Moderators and regular users have been suffering from constant influx of promotional content, spam, ads, and campaigns.\",\"Promotional content pushes down organic, relevant content and drives users away from common interests.\",\"An ever-increasing number of SaaS products are made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation.\",\"Most are focused on the content creator\'s or advertiser\'s needs, with little or no regard for the communities being bombarded.\",\"The new rule bans promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation.\",\"Violations may result in permanent ban and blacklisting of tool name and URL.\",\"Moderators aim to bring the sub back from a marketplace-like state to a healthier community with valuable content and engagement.\"],\"evidence_classification\":{\"supported_facts\":[\"r\\/SaaS moderators announced a new rule banning promotional or advertising SaaS content.\",\"Moderators state they have experienced a constant influx of promotional content, spam, ads, and campaigns.\",\"The rule covers SaaS tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns.\",\"Violations may result in permanent bans and blacklisting of tool names and URLs.\",\"The post has 605 upvotes, a 0.97 upvote ratio, and 412 comments.\"],\"ai_interpretations\":[\"The core pain point is community degradation from automated promotional content, not a specific product feature request.\",\"Moderators are using policy and manual enforcement as their primary workaround.\",\"There may be an opportunity for automated moderation\\/detection tools, but this is inferred, not stated.\",\"The high engagement suggests community interest in the topic, but not necessarily demand for a paid product.\"],\"hypotheses_to_validate\":[\"Moderators and community managers would pay for automated detection and filtering of promotional\\/advertising SaaS content.\",\"Existing moderation tools are insufficient for detecting automated promotional campaigns at scale.\",\"Demand for such a tool extends beyond r\\/SaaS to other subreddits and public forums.\",\"Platforms are not already solving this problem natively in a way that satisfies moderators.\",\"Willingness to pay exists among moderators or platform trust-and-safety teams.\"]}}', NULL, '2026-12-05 09:53:46', '2026-12-05 09:53:55', 'deepseek', 2505, 1, '2026-12-05 09:53:55');

-- --------------------------------------------------------

--
-- Table structure for table `ai_provider_configs`
--

CREATE TABLE `ai_provider_configs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(50) NOT NULL DEFAULT 'openai_compatible',
  `api_type` varchar(50) NOT NULL DEFAULT 'chat_completions',
  `base_url` varchar(255) DEFAULT NULL,
  `model` varchar(150) DEFAULT NULL,
  `api_key` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_provider_configs`
--

INSERT INTO `ai_provider_configs` (`id`, `provider`, `api_type`, `base_url`, `model`, `api_key`, `created_at`, `updated_at`) VALUES
(1, 'openai_compatible', 'chat_completions', 'https://api.river.ai/v1/chat/completions', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'eyJpdiI6InFPUEc5S05NMGJnVXQ2ZGt0OTVnekE9PSIsInZhbHVlIjoianp1NzhBVUlCYitkaDVqMU1rSVdReEVyNTBmNzlENFpQN3h6RWQ1eTJrVVBRc3F3enRHTEh0TmgyeTZXUGRlNiIsIm1hYyI6ImI1MWM4YjAwMDYzMTE3Y2JiZWYxZGRlNjgzMzVhNGEwYWY1MjZjYWZhMmQ2ZDE0YjU5NDUwN2Y5YzQzZjAyYzgiLCJ0YWciOiIifQ==', '2026-11-25 16:51:06', '2026-12-01 03:40:25');

-- --------------------------------------------------------

--
-- Table structure for table `business_ideas`
--

CREATE TABLE `business_ideas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pain_point_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` longtext DEFAULT NULL,
  `target_market` varchar(255) DEFAULT NULL,
  `proposed_solution` longtext DEFAULT NULL,
  `market_score` tinyint(3) UNSIGNED DEFAULT NULL,
  `feasibility_score` tinyint(3) UNSIGNED DEFAULT NULL,
  `overall_score` decimal(5,2) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `source_post_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ai_analysis_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_type` varchar(100) DEFAULT NULL,
  `mvp_features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`mvp_features`)),
  `monetization_ideas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`monetization_ideas`)),
  `risks` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`risks`)),
  `evidence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidence`)),
  `is_ai_generated` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_ideas`
--

INSERT INTO `business_ideas` (`id`, `pain_point_id`, `title`, `description`, `target_market`, `proposed_solution`, `market_score`, `feasibility_score`, `overall_score`, `status`, `created_at`, `updated_at`, `source_post_id`, `ai_analysis_id`, `product_type`, `mvp_features`, `monetization_ideas`, `risks`, `evidence`, `is_ai_generated`) VALUES
(3, 18, 'A community moderation and content-quality platform that detects and filters automated promotional content, spam, and advertising SaaS campaigns across public platforms, helping moderators preserve organic discussion. This is a hypothesis based on a...', 'A community moderation and content-quality platform that detects and filters automated promotional content, spam, and advertising SaaS campaigns across public platforms, helping moderators preserve organic discussion. This is a hypothesis based on a single moderator announcement and requires validation of demand and willingness to pay.', 'Subreddit moderators, community managers, forum administrators, and platform trust-and-safety teams managing public discussion spaces.', 'There is no described tool or system that automatically detects, filters, or mitigates promotional/advertising SaaS content and automated campaigns in online communities, nor a way to distinguish organic conversation from automated promotional outreach at scale.', NULL, NULL, NULL, 'draft', '2026-12-05 09:53:55', '2026-12-05 09:53:55', 20, 31, 'Automated moderation and spam/promotion detection SaaS for online communities and forums.', '[\"Automated detection of promotional and advertising SaaS content patterns (posts, comments, DMs)\",\"Spam and campaign clustering to identify coordinated promotional outreach\",\"Moderator dashboard with review queue, reporting, and one-click removal\",\"Blacklist management for tool names and URLs\",\"Configurable rules for allowed vs. banned promotional content categories\",\"Audit log and appeal workflow for flagged users\"]', '[\"Subscription tiers for moderators\\/community managers based on community size or moderation volume\",\"Freemium with basic detection and paid advanced automation\\/analytics\",\"Enterprise licensing to platform trust-and-safety teams\"]', '[\"Single Reddit post is not proof of market demand or willingness to pay\",\"Detection of promotional content is difficult and prone to false positives\\/negatives\",\"Adversarial evasion by promotional tools may require continuous model updates\",\"Platforms may build native moderation features, reducing third-party need\",\"Moderators often rely on free tools and may resist paid subscriptions\",\"The post reflects moderator policy, not direct customer purchase intent\"]', '{\"post\":[\"Moderators and regular users have been suffering from constant influx of promotional content, spam, ads, and campaigns.\",\"Promotional content pushes down organic, relevant content and drives users away from common interests.\",\"An ever-increasing number of SaaS products are made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation.\",\"Most are focused on the content creator\'s or advertiser\'s needs, with little or no regard for the communities being bombarded.\",\"The new rule bans promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation.\",\"Violations may result in permanent ban and blacklisting of tool name and URL.\",\"Moderators aim to bring the sub back from a marketplace-like state to a healthier community with valuable content and engagement.\"],\"classification\":{\"supported_facts\":[\"r\\/SaaS moderators announced a new rule banning promotional or advertising SaaS content.\",\"Moderators state they have experienced a constant influx of promotional content, spam, ads, and campaigns.\",\"The rule covers SaaS tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns.\",\"Violations may result in permanent bans and blacklisting of tool names and URLs.\",\"The post has 605 upvotes, a 0.97 upvote ratio, and 412 comments.\"],\"ai_interpretations\":[\"The core pain point is community degradation from automated promotional content, not a specific product feature request.\",\"Moderators are using policy and manual enforcement as their primary workaround.\",\"There may be an opportunity for automated moderation\\/detection tools, but this is inferred, not stated.\",\"The high engagement suggests community interest in the topic, but not necessarily demand for a paid product.\"],\"hypotheses_to_validate\":[\"Moderators and community managers would pay for automated detection and filtering of promotional\\/advertising SaaS content.\",\"Existing moderation tools are insufficient for detecting automated promotional campaigns at scale.\",\"Demand for such a tool extends beyond r\\/SaaS to other subreddits and public forums.\",\"Platforms are not already solving this problem natively in a way that satisfies moderators.\",\"Willingness to pay exists among moderators or platform trust-and-safety teams.\"]}}', 1);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache_locks`
--

INSERT INTO `cache_locks` (`key`, `owner`, `expiration`) VALUES
('reddit-business-lab-cache-deepseek-analysis:19', 'l7LgrL8QM1mtwZFi', 1796177933);

-- --------------------------------------------------------

--
-- Table structure for table `collection_logs`
--

CREATE TABLE `collection_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subreddit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `posts_fetched` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `posts_created` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `error_message` text DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `collection_type` varchar(20) NOT NULL DEFAULT 'regular',
  `posts_updated` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `qualified_posts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `comments_fetched` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `pending_posts_checked` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `newly_qualified_posts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `failed_operations` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `collection_logs`
--

INSERT INTO `collection_logs` (`id`, `subreddit_id`, `status`, `posts_fetched`, `posts_created`, `error_message`, `started_at`, `finished_at`, `created_at`, `updated_at`, `collection_type`, `posts_updated`, `qualified_posts`, `comments_fetched`, `notes`, `pending_posts_checked`, `newly_qualified_posts`, `failed_operations`) VALUES
(36, 6, 'completed', 5, 5, NULL, '2026-12-05 05:02:24', '2026-12-05 05:02:24', '2026-12-05 05:02:24', '2026-12-05 05:02:24', 'import', 0, 5, 0, 'Manual JSON import received 5 item(s).', 0, 5, 0);

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_23_095159_create_subreddits_table', 1),
(5, '2026_11_23_095200_create_reddit_posts_table', 1),
(6, '2026_11_23_095201_create_pain_points_table', 1),
(7, '2026_11_23_095202_create_business_ideas_table', 1),
(8, '2026_11_23_095203_create_ai_analyses_table', 1),
(9, '2026_11_23_095204_create_collection_logs_table', 1),
(10, '2026_11_23_095205_create_settings_table', 1),
(11, '2026_11_23_120000_add_management_fields_to_subreddits_table', 1),
(12, '2026_11_23_130000_add_initial_collection_progress_to_subreddits_table', 1),
(13, '2026_11_23_130100_add_collection_counts_to_collection_logs_table', 1),
(14, '2026_11_23_130200_add_collection_fields_to_reddit_posts_table', 1),
(15, '2026_11_23_130300_create_reddit_comments_table', 1),
(16, '2026_11_23_140000_align_reddit_posts_and_comments_schema', 1),
(17, '2026_11_23_150000_add_qualification_tracking_and_log_metrics', 1),
(18, '2026_11_24_040000_add_posts_dashboard_indexes', 1),
(19, '2026_11_24_060000_align_ai_analyses_for_deepseek', 1),
(20, '2026_11_24_080000_align_reporting_tables_for_insights', 1),
(21, '2026_11_25_090000_create_ai_provider_configs_table', 1),
(22, '2026_11_28_170000_seed_post_qualification_settings', 1),
(23, '2026_11_29_000000_add_comment_url_to_reddit_posts_table', 1),
(24, '2026_11_29_010000_add_permalink_and_depth_to_reddit_comments_table', 1),
(25, '2026_11_29_030000_add_comments_collection_error_to_reddit_posts_table', 1),
(26, '2026_11_29_040000_seed_comment_collection_settings', 1),
(27, '2026_11_30_000000_add_comments_collection_started_at_to_reddit_posts_table', 1),
(28, '2026_12_02_000000_add_usertype_to_users_table', 2),
(29, '2026_12_03_000000_create_subscription_packages_table', 3),
(30, '2026_12_03_010000_create_subscriptions_table', 3),
(31, '2026_12_06_000000_add_is_active_to_users_table', 4);

-- --------------------------------------------------------

--
-- Table structure for table `pain_points`
--

CREATE TABLE `pain_points` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `source_post_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` longtext DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `sentiment` varchar(20) DEFAULT NULL,
  `mention_count` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `confidence_score` decimal(5,4) DEFAULT NULL,
  `analysis_status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `ai_analysis_id` bigint(20) UNSIGNED DEFAULT NULL,
  `root_cause` text DEFAULT NULL,
  `severity` varchar(20) DEFAULT NULL,
  `target_audience` text DEFAULT NULL,
  `evidence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidence`)),
  `is_ai_generated` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pain_points`
--

INSERT INTO `pain_points` (`id`, `source_post_id`, `title`, `description`, `category`, `sentiment`, `mention_count`, `confidence_score`, `analysis_status`, `created_at`, `updated_at`, `ai_analysis_id`, `root_cause`, `severity`, `target_audience`, `evidence`, `is_ai_generated`) VALUES
(18, 20, 'Promotional and advertising SaaS tools flood public forums with automated, low-quality content, pushing down genuine conversations and degrading community quality.', 'Moderators and community members of r/SaaS are overwhelmed by a constant influx of promotional content, spam, ads, and automated campaigns from SaaS products designed for advertising and promotional outreach, which drowns out organic, relevant discussions and turns the subreddit into a marketplace-like space.', 'ai_analysis', NULL, 1, NULL, 'completed', '2026-12-05 09:53:55', '2026-12-05 09:53:55', 31, 'An increasing number of SaaS products are built specifically to automate promotional posts, comments, DMs, replies, and campaigns on Reddit and other platforms, prioritizing advertisers\' needs over community health, with little regard for the communities being bombarded.', NULL, 'Subreddit moderators, community managers, forum administrators, and platform trust-and-safety teams managing public discussion spaces.', '{\"post\":[\"Moderators and regular users have been suffering from constant influx of promotional content, spam, ads, and campaigns.\",\"Promotional content pushes down organic, relevant content and drives users away from common interests.\",\"An ever-increasing number of SaaS products are made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation.\",\"Most are focused on the content creator\'s or advertiser\'s needs, with little or no regard for the communities being bombarded.\",\"The new rule bans promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation.\",\"Violations may result in permanent ban and blacklisting of tool name and URL.\",\"Moderators aim to bring the sub back from a marketplace-like state to a healthier community with valuable content and engagement.\"],\"classification\":{\"supported_facts\":[\"r\\/SaaS moderators announced a new rule banning promotional or advertising SaaS content.\",\"Moderators state they have experienced a constant influx of promotional content, spam, ads, and campaigns.\",\"The rule covers SaaS tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns.\",\"Violations may result in permanent bans and blacklisting of tool names and URLs.\",\"The post has 605 upvotes, a 0.97 upvote ratio, and 412 comments.\"],\"ai_interpretations\":[\"The core pain point is community degradation from automated promotional content, not a specific product feature request.\",\"Moderators are using policy and manual enforcement as their primary workaround.\",\"There may be an opportunity for automated moderation\\/detection tools, but this is inferred, not stated.\",\"The high engagement suggests community interest in the topic, but not necessarily demand for a paid product.\"],\"hypotheses_to_validate\":[\"Moderators and community managers would pay for automated detection and filtering of promotional\\/advertising SaaS content.\",\"Existing moderation tools are insufficient for detecting automated promotional campaigns at scale.\",\"Demand for such a tool extends beyond r\\/SaaS to other subreddits and public forums.\",\"Platforms are not already solving this problem natively in a way that satisfies moderators.\",\"Willingness to pay exists among moderators or platform trust-and-safety teams.\"]}}', 1);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reddit_comments`
--

CREATE TABLE `reddit_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `post_id` bigint(20) UNSIGNED NOT NULL,
  `reddit_comment_id` varchar(32) NOT NULL,
  `parent_id` varchar(32) DEFAULT NULL,
  `author` varchar(255) DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `link_id` varchar(32) DEFAULT NULL,
  `reddit_created_at` timestamp NULL DEFAULT NULL,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_data`)),
  `fetched_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `permalink` text DEFAULT NULL,
  `depth` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reddit_posts`
--

CREATE TABLE `reddit_posts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subreddit_id` bigint(20) UNSIGNED NOT NULL,
  `reddit_id` varchar(255) NOT NULL,
  `title` varchar(300) NOT NULL,
  `selftext` longtext DEFAULT NULL,
  `author` varchar(255) DEFAULT NULL,
  `post_url` text DEFAULT NULL,
  `permalink` text DEFAULT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `num_comments` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `reddit_created_at` timestamp NULL DEFAULT NULL,
  `last_fetched_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_self` tinyint(1) NOT NULL DEFAULT 0,
  `upvote_ratio` decimal(5,4) DEFAULT NULL,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_data`)),
  `qualification_status` varchar(20) NOT NULL DEFAULT 'pending',
  `qualified_at` timestamp NULL DEFAULT NULL,
  `comments_collection_status` varchar(20) NOT NULL DEFAULT '''pending''',
  `comment_collection_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `comments_collected_at` timestamp NULL DEFAULT NULL,
  `first_fetched_at` timestamp NULL DEFAULT NULL,
  `pending_rechecked_at` timestamp NULL DEFAULT NULL,
  `comment_url` text DEFAULT NULL,
  `comments_collection_error` text DEFAULT NULL,
  `comments_collection_started_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reddit_posts`
--

INSERT INTO `reddit_posts` (`id`, `subreddit_id`, `reddit_id`, `title`, `selftext`, `author`, `post_url`, `permalink`, `score`, `num_comments`, `reddit_created_at`, `last_fetched_at`, `created_at`, `updated_at`, `is_self`, `upvote_ratio`, `raw_data`, `qualification_status`, `qualified_at`, `comments_collection_status`, `comment_collection_attempts`, `comments_collected_at`, `first_fetched_at`, `pending_rechecked_at`, `comment_url`, `comments_collection_error`, `comments_collection_started_at`) VALUES
(20, 6, '1u0z4vz', 'New rule banning a SaaS product category: No Promotional or Advertising SaaS', 'Hello SaaSers, \n\n  \nToday we are announcing a new rule against content dedicated to an entire Software as a Service product category on the sub: **Promotional or Advertising SaaS.**\n\n\n\nWe as moderators and regular users have been suffering from the constant influx of promotional content, spam, ads, and all sorts of campaigns that flood this and many other subs, pushing down organic, relevant content and driving us away from our common interests and hobbies. \n\n\n\nWe have identified an ever-increasing number of SaaS products made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation. Most of them are focused on the content creator’s or advertiser’s needs, with little or no regard for the communities being bombarded.\n\n\n\n**Today we say ENOUGH!** r/SaaS is not going to help them grow anymore. Even though they may offer a valid, legal and requested feature set, we believe they don\'t represent the direction that public forums should be headed towards. Our communities shouldn\'t be giant billboards and the future of the internet shouldn\'t be an arms race between people trying to have real conversations and tools designed to interrupt, imitate, and monetize them.\n\n\n\nFrom now on, r/SaaS is not going to allow promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead/opportunity detection, or ad/content generation.\n\n\n\nThis includes software tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns on Reddit or other platforms.\n\n\n\nViolations may result in a permanent ban for the user who posted or commented and the tool name and URL may be blacklisted.\n\n\n\nWe know this will be an unpopular decision for a small subset of our fellow SaaSers but we are working to bring our sub back from the marketplace-like state it has become, to a more healthy community with valuable content and engagement.\n\n\n\n**To the** r/SaaS **developers affected by this rule:** we cannot wish success to products built to make public spaces louder, more automated and less human. But we do hope you build something better, something that earns attention instead of extracting it, and improves the internet instead of turning every community into an acquisition channel.\n\n\n\nWe hope to hear your opinions on this new rule and to receive your reports on the now forbidden content (the content posted before this announcement will be mostly kept, unless it violates another rule).\n\n\n\nThe r/SaaS Mods', 'ergonet', 'https://www.reddit.com/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/', '/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/', 605, 412, '2026-06-09 08:30:47', '2026-12-05 05:02:24', '2026-12-05 05:02:24', '2026-12-05 05:02:24', 1, 0.9700, '{\"approved_at_utc\":null,\"subreddit\":\"SaaS\",\"selftext\":\"Hello SaaSers, \\n\\n  \\nToday we are announcing a new rule against content dedicated to an entire Software as a Service product category on the sub: **Promotional or Advertising SaaS.**\\n\\n\\n\\nWe as moderators and regular users have been suffering from the constant influx of promotional content, spam, ads, and all sorts of campaigns that flood this and many other subs, pushing down organic, relevant content and driving us away from our common interests and hobbies. \\n\\n\\n\\nWe have identified an ever-increasing number of SaaS products made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation. Most of them are focused on the content creator’s or advertiser’s needs, with little or no regard for the communities being bombarded.\\n\\n\\n\\n**Today we say ENOUGH!** r/SaaS is not going to help them grow anymore. Even though they may offer a valid, legal and requested feature set, we believe they don\'t represent the direction that public forums should be headed towards. Our communities shouldn\'t be giant billboards and the future of the internet shouldn\'t be an arms race between people trying to have real conversations and tools designed to interrupt, imitate, and monetize them.\\n\\n\\n\\nFrom now on, r/SaaS is not going to allow promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead/opportunity detection, or ad/content generation.\\n\\n\\n\\nThis includes software tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns on Reddit or other platforms.\\n\\n\\n\\nViolations may result in a permanent ban for the user who posted or commented and the tool name and URL may be blacklisted.\\n\\n\\n\\nWe know this will be an unpopular decision for a small subset of our fellow SaaSers but we are working to bring our sub back from the marketplace-like state it has become, to a more healthy community with valuable content and engagement.\\n\\n\\n\\n**To the** r/SaaS **developers affected by this rule:** we cannot wish success to products built to make public spaces louder, more automated and less human. But we do hope you build something better, something that earns attention instead of extracting it, and improves the internet instead of turning every community into an acquisition channel.\\n\\n\\n\\nWe hope to hear your opinions on this new rule and to receive your reports on the now forbidden content (the content posted before this announcement will be mostly kept, unless it violates another rule).\\n\\n\\n\\nThe r/SaaS Mods\",\"author_fullname\":\"t2_3baphd9q\",\"saved\":false,\"mod_reason_title\":null,\"gilded\":0,\"clicked\":false,\"title\":\"New rule banning a SaaS product category: No Promotional or Advertising SaaS\",\"link_flair_richtext\":[],\"subreddit_name_prefixed\":\"r/SaaS\",\"hidden\":false,\"pwls\":6,\"link_flair_css_class\":null,\"downs\":0,\"thumbnail_height\":null,\"top_awarded_type\":null,\"hide_score\":false,\"name\":\"t3_1u0z4vz\",\"quarantine\":false,\"link_flair_text_color\":\"dark\",\"upvote_ratio\":0.97,\"author_flair_background_color\":null,\"subreddit_type\":\"public\",\"ups\":605,\"total_awards_received\":0,\"media_embed\":[],\"thumbnail_width\":null,\"author_flair_template_id\":null,\"is_original_content\":false,\"user_reports\":[],\"secure_media\":null,\"is_reddit_media_domain\":false,\"is_meta\":false,\"category\":null,\"secure_media_embed\":[],\"link_flair_text\":null,\"can_mod_post\":false,\"score\":605,\"approved_by\":null,\"is_created_from_ads_ui\":false,\"author_premium\":true,\"thumbnail\":\"self\",\"edited\":false,\"author_flair_css_class\":null,\"author_flair_richtext\":[],\"gildings\":[],\"content_categories\":null,\"is_self\":true,\"mod_note\":null,\"created\":1780993847,\"link_flair_type\":\"text\",\"wls\":6,\"removed_by_category\":null,\"banned_by\":null,\"author_flair_type\":\"text\",\"domain\":\"self.SaaS\",\"allow_live_comments\":false,\"selftext_html\":\"&lt;!-- SC_OFF --&gt;&lt;div class=\\\"md\\\"&gt;&lt;p&gt;Hello SaaSers, &lt;/p&gt;\\n\\n&lt;p&gt;Today we are announcing a new rule against content dedicated to an entire Software as a Service product category on the sub: &lt;strong&gt;Promotional or Advertising SaaS.&lt;/strong&gt;&lt;/p&gt;\\n\\n&lt;p&gt;We as moderators and regular users have been suffering from the constant influx of promotional content, spam, ads, and all sorts of campaigns that flood this and many other subs, pushing down organic, relevant content and driving us away from our common interests and hobbies. &lt;/p&gt;\\n\\n&lt;p&gt;We have identified an ever-increasing number of SaaS products made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation. Most of them are focused on the content creator’s or advertiser’s needs, with little or no regard for the communities being bombarded.&lt;/p&gt;\\n\\n&lt;p&gt;&lt;strong&gt;Today we say ENOUGH!&lt;/strong&gt; &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt; is not going to help them grow anymore. Even though they may offer a valid, legal and requested feature set, we believe they don&amp;#39;t represent the direction that public forums should be headed towards. Our communities shouldn&amp;#39;t be giant billboards and the future of the internet shouldn&amp;#39;t be an arms race between people trying to have real conversations and tools designed to interrupt, imitate, and monetize them.&lt;/p&gt;\\n\\n&lt;p&gt;From now on, &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt; is not going to allow promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead/opportunity detection, or ad/content generation.&lt;/p&gt;\\n\\n&lt;p&gt;This includes software tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns on Reddit or other platforms.&lt;/p&gt;\\n\\n&lt;p&gt;Violations may result in a permanent ban for the user who posted or commented and the tool name and URL may be blacklisted.&lt;/p&gt;\\n\\n&lt;p&gt;We know this will be an unpopular decision for a small subset of our fellow SaaSers but we are working to bring our sub back from the marketplace-like state it has become, to a more healthy community with valuable content and engagement.&lt;/p&gt;\\n\\n&lt;p&gt;&lt;strong&gt;To the&lt;/strong&gt; &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt; &lt;strong&gt;developers affected by this rule:&lt;/strong&gt; we cannot wish success to products built to make public spaces louder, more automated and less human. But we do hope you build something better, something that earns attention instead of extracting it, and improves the internet instead of turning every community into an acquisition channel.&lt;/p&gt;\\n\\n&lt;p&gt;We hope to hear your opinions on this new rule and to receive your reports on the now forbidden content (the content posted before this announcement will be mostly kept, unless it violates another rule).&lt;/p&gt;\\n\\n&lt;p&gt;The &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt; Mods&lt;/p&gt;\\n&lt;/div&gt;&lt;!-- SC_ON --&gt;\",\"likes\":null,\"suggested_sort\":null,\"banned_at_utc\":null,\"view_count\":null,\"archived\":false,\"no_follow\":false,\"is_crosspostable\":true,\"pinned\":false,\"over_18\":false,\"all_awardings\":[],\"awarders\":[],\"media_only\":false,\"can_gild\":false,\"spoiler\":false,\"locked\":false,\"author_flair_text\":null,\"treatment_tags\":[],\"visited\":false,\"removed_by\":null,\"num_reports\":null,\"distinguished\":\"moderator\",\"subreddit_id\":\"t5_2qkq6\",\"author_is_blocked\":false,\"mod_reason_by\":null,\"removal_reason\":null,\"link_flair_background_color\":\"\",\"id\":\"1u0z4vz\",\"is_robot_indexable\":true,\"report_reasons\":null,\"author\":\"ergonet\",\"discussion_type\":null,\"num_comments\":412,\"send_replies\":true,\"contest_mode\":false,\"mod_reports\":[],\"author_patreon_flair\":false,\"author_flair_text_color\":null,\"permalink\":\"/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/\",\"stickied\":true,\"url\":\"https://www.reddit.com/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/\",\"subreddit_subscribers\":857809,\"created_utc\":1780993847,\"num_crossposts\":0,\"media\":null,\"is_video\":false}', 'qualified', '2026-12-05 05:02:24', '\'pending\'', 0, NULL, '2026-12-05 05:02:24', NULL, NULL, NULL, NULL),
(21, 6, '1tcmvc6', 'r/SaaS v2 is Building in Public - month 1', 'Hello fellow SaaS-ers, \n\n\n\nExactly one month ago, u/ModCodeofConduct notified u/Dubinko and myself about being selected to moderate this sub, as the previous mod team was deemed unfit for the task.\n\n\n\nThis message is meant to give you an update on what’s happened in the meantime and to keep you in the loop.\n\n\n\n# Let me start by introducing The Team:\n\n* **4 Human mods**\n   * u/Dubinko: 5y on Reddit, 16k karma, 1.1k contributions, active mod on: r/SaaS, r/devops and r/platformengineering \n   * u/Baganga: 10y on Reddit, 29.5k karma, 1.1k contributions, active mod on: r/SaaS, r/yoelvr and r/GameDevsMobile \n   * u/FluidIdea: 7y on Reddit, 9k karma, 1.5k contributions, active mod on: r/SaaS, r/devops and r/platformengineering \n   * u/ErgoNet: Me, 7y on Reddit, 12.8k karma, 0.2k contributions, active mod on: r/SaaS\n* **5 automated bot mods** have been added so far:\n   * u/Automoderator (automod): It’s a built-in Reddit bot that implements the rule based behavior checks. This mod is our first line of defense and has been doing the heavy lifting of enforcing the hard content rules and helping avoid some spam patterns, some AI generated content, URL posting without karma, use of shorteners or referrals on links, sharing personal information, slurs and banned keywords. But there’s so much we can do with content pattern matching (regex) and unfortunately some people has been incorrectly hit by posts or comments removal. Even when automod works tirelessly, we (human mods) need to manually check and solve any appeal resulting from the application of the imperfect rules. **This month automod has so far removed 5.3k posts and comments.**\n   * u/bot-bouncer (BotBouncer): This mod is an open-source Reddit tool that helps us to  identify and ban malicious, spam, or karma-farming bots. It works across many subreddits and if bot behavior is identified or reported by the mods, the user account gets classified as bot and BotBouncer bans it and removes the user’s posts and comments.  Of course BotBouncer is not perfect either and valid users can be incorrectly classified as bots which results in appeals that even when they should be directed towards BotBouncer, often end up in mod mail as a first support line. **This month BotBouncer has banned 1.5k users as bots, and removed 2.6k posts and comments from those users.**\n   * u/evasion-guard (EvasionGuard):  Is a Reddit mod bot that helps us identifying users who violate Reddit\'s sitewide ban evasion policies. How exactly Reddit detects ban evasion is irrelevant right now, but EvasionGuard can remove posts, comments and even ban the supposedly evading users. Yet again if someone is banned by EvasionGuard we the mods become the immediate support line. **This month EvasionGuard has removed 111 (0.1k) posts and comments and has banned 75 users.**\n   * u/modmail-userinfo (UserInfo): Is a Reddit community tool that automatically replies to new modmail conversations with a quick summary of the user\'s activity to provide a user background check to help us make faster decisions. It worked fine until 3 days ago when it started spamming our mod mail conversations with extra (unnecessary) information messages. \n   * u/scanslop (ScanSlop): This one is a special one. It’s a devvit mod tool made by our mod u/Dubinko that implements a couple of key functionalities: it requires a captcha validation for users posting for the first time in a set period of time (we can adjust it but I don’t want to disclose the current config in this post) to stop bots from spamming our sub. The second ScanSlop feature is a tool to count the number of times a user has posted a link to a domain, and enforces a strict limit of up to 4 times  in a 60 day rolling window. ScanLop also helps automatically imposing a 3 day temporary ban for users failing the captcha 3 times in a row and a 28 day temporary ban on users exceeding the allowed 4 times URL share quota. As you all can imagine we get a lot of appeals with request for manual human validation, ban exceptions and whitelisting of sites. We are not granting any ban exceptions right now. **ScanSlop has so far validated and authorized 27.4K posts and comments and permanently removed 26.6k.** \n\n\n\n# Then I’ll go into the hard cold numbers as a transparency exercise\n\n\n\n**Where we started?** The month before we took over the sub (March 14 - April 13)\n\n* **Total Monthly Visits:** 5.1M (up +274k from previous month)\n* **Daily Average unique visitors:** 67.4k \n* **Total sub members:** 660k (up +36.9k from previous month, 39.7k joined while 2.8k left)\n* **Total Monthly Posts:** 10.1k (down -2.8k from previous month)\n* **Total Removed Posts:** 4.1k \n* **Total Monthly Comments:** 69.3k (down -2.7k from previous month)\n* **Total Removed Comments:** 16.3k\n* **Total Mod Actions:** 8.3k \n* **Human mod actions:** 0.6k \n* **Bot mod actions:** 7.7k\n\n\n\n**Where we are?** The month after we took over the sub (April 14 - May 13)\n\n* **Total Monthly Visits:** 4.4M (down -741k from previous month)\n* **Daily Average unique visitors:** 53.8k (down -13.6k from previous month)\n* **Total sub members:** 690k (up +29.3k from previous month, 31.5k joined while 2.1k left)\n* **Total Monthly Posts:** 4.8k (down -5.6k from previous month)\n* **Total Removed Posts:** 4.9k \n* **Total Monthly Comments:** 45.8k (down -25.1k from previous month)\n* **Total Removed Comments:** 23k\n* **Total Mod Actions:** 133.5k \n* **Human mod actions:** 4.3k \n* **Bot mod actions:** 129.2k\n\n\n\n**Where are we going?** What do we want to achieve?\n\n* To grow a healthy, supportive and collaborative community \n* To encourage peer-to-peer knowledge transfer and advice \n* To maintain high value and mature discussions \n* To help members achieve their SaaS business goals\n* To grow steadily \n* To keep away spam, bots, ads\n\n\n\n**What are we currently working on?**\n\n* Clearing (answering) the mod mail backlog (appeals for bans, removals, general topics)\n* Clearing the mod queue (reports, auto-removals, Reddit removals, etc)\n* Moderating the sub (manually approving and removing posts and comments, banning spammers, bots and karma farmers)\n* Improving automod rules\n* Improving ScanSlop code \n* Updating and improving the sub rules to make them clearer. We will post a more detailed version on the wiki soon.\n* Setting bot honeypot traps (you will be surprised to find out how many fall for it)\n* Develop an AI detection tool to identify bot responses.\n* Planning AMA events\n* Planning weekly/monthly thematic events\n* Preparing SaaS content posts\n\n\n\n**Where do we need help from the community?**\n\n* Use the report button to alert us from spam, bots, karma-farmers, inappropriate behavior, etc.\n* Being patient while waiting for mod mail answers\n* Suggesting ideas and best practices to improve the sub moderation\n* Reading and following the sub rules\n\n\n\n# No building in public post would be complete without asking you something at the end: \n\n\n\n**Is** r/SaaS **getting closer to product-market fit?** Would you invest in it? Share your thoughts… \n\n\n\n**TL;DR;** The new (1 month old) mod team is hard at work to improve the sub. How are we doing?\n\n\n\n—\n\n**Full disclaimer:** 0% of this message was AI generated (no translation, no refinement, no content suggestions) it’s all my fault.', 'ergonet', 'https://i.redd.it/4rgzpy90111h1.png', '/r/SaaS/comments/1tcmvc6/rsaas_v2_is_building_in_public_month_1/', 67, 42, '2026-05-14 04:01:35', '2026-12-05 05:02:24', '2026-12-05 05:02:24', '2026-12-05 05:02:24', 0, 0.9400, '{\"approved_at_utc\":null,\"subreddit\":\"SaaS\",\"selftext\":\"Hello fellow SaaS-ers, \\n\\n\\n\\nExactly one month ago, u/ModCodeofConduct notified u/Dubinko and myself about being selected to moderate this sub, as the previous mod team was deemed unfit for the task.\\n\\n\\n\\nThis message is meant to give you an update on what’s happened in the meantime and to keep you in the loop.\\n\\n\\n\\n# Let me start by introducing The Team:\\n\\n* **4 Human mods**\\n   * u/Dubinko: 5y on Reddit, 16k karma, 1.1k contributions, active mod on: r/SaaS, r/devops and r/platformengineering \\n   * u/Baganga: 10y on Reddit, 29.5k karma, 1.1k contributions, active mod on: r/SaaS, r/yoelvr and r/GameDevsMobile \\n   * u/FluidIdea: 7y on Reddit, 9k karma, 1.5k contributions, active mod on: r/SaaS, r/devops and r/platformengineering \\n   * u/ErgoNet: Me, 7y on Reddit, 12.8k karma, 0.2k contributions, active mod on: r/SaaS\\n* **5 automated bot mods** have been added so far:\\n   * u/Automoderator (automod): It’s a built-in Reddit bot that implements the rule based behavior checks. This mod is our first line of defense and has been doing the heavy lifting of enforcing the hard content rules and helping avoid some spam patterns, some AI generated content, URL posting without karma, use of shorteners or referrals on links, sharing personal information, slurs and banned keywords. But there’s so much we can do with content pattern matching (regex) and unfortunately some people has been incorrectly hit by posts or comments removal. Even when automod works tirelessly, we (human mods) need to manually check and solve any appeal resulting from the application of the imperfect rules. **This month automod has so far removed 5.3k posts and comments.**\\n   * u/bot-bouncer (BotBouncer): This mod is an open-source Reddit tool that helps us to  identify and ban malicious, spam, or karma-farming bots. It works across many subreddits and if bot behavior is identified or reported by the mods, the user account gets classified as bot and BotBouncer bans it and removes the user’s posts and comments.  Of course BotBouncer is not perfect either and valid users can be incorrectly classified as bots which results in appeals that even when they should be directed towards BotBouncer, often end up in mod mail as a first support line. **This month BotBouncer has banned 1.5k users as bots, and removed 2.6k posts and comments from those users.**\\n   * u/evasion-guard (EvasionGuard):  Is a Reddit mod bot that helps us identifying users who violate Reddit\'s sitewide ban evasion policies. How exactly Reddit detects ban evasion is irrelevant right now, but EvasionGuard can remove posts, comments and even ban the supposedly evading users. Yet again if someone is banned by EvasionGuard we the mods become the immediate support line. **This month EvasionGuard has removed 111 (0.1k) posts and comments and has banned 75 users.**\\n   * u/modmail-userinfo (UserInfo): Is a Reddit community tool that automatically replies to new modmail conversations with a quick summary of the user\'s activity to provide a user background check to help us make faster decisions. It worked fine until 3 days ago when it started spamming our mod mail conversations with extra (unnecessary) information messages. \\n   * u/scanslop (ScanSlop): This one is a special one. It’s a devvit mod tool made by our mod u/Dubinko that implements a couple of key functionalities: it requires a captcha validation for users posting for the first time in a set period of time (we can adjust it but I don’t want to disclose the current config in this post) to stop bots from spamming our sub. The second ScanSlop feature is a tool to count the number of times a user has posted a link to a domain, and enforces a strict limit of up to 4 times  in a 60 day rolling window. ScanLop also helps automatically imposing a 3 day temporary ban for users failing the captcha 3 times in a row and a 28 day temporary ban on users exceeding the allowed 4 times URL share quota. As you all can imagine we get a lot of appeals with request for manual human validation, ban exceptions and whitelisting of sites. We are not granting any ban exceptions right now. **ScanSlop has so far validated and authorized 27.4K posts and comments and permanently removed 26.6k.** \\n\\n\\n\\n# Then I’ll go into the hard cold numbers as a transparency exercise\\n\\n\\n\\n**Where we started?** The month before we took over the sub (March 14 - April 13)\\n\\n* **Total Monthly Visits:** 5.1M (up +274k from previous month)\\n* **Daily Average unique visitors:** 67.4k \\n* **Total sub members:** 660k (up +36.9k from previous month, 39.7k joined while 2.8k left)\\n* **Total Monthly Posts:** 10.1k (down -2.8k from previous month)\\n* **Total Removed Posts:** 4.1k \\n* **Total Monthly Comments:** 69.3k (down -2.7k from previous month)\\n* **Total Removed Comments:** 16.3k\\n* **Total Mod Actions:** 8.3k \\n* **Human mod actions:** 0.6k \\n* **Bot mod actions:** 7.7k\\n\\n\\n\\n**Where we are?** The month after we took over the sub (April 14 - May 13)\\n\\n* **Total Monthly Visits:** 4.4M (down -741k from previous month)\\n* **Daily Average unique visitors:** 53.8k (down -13.6k from previous month)\\n* **Total sub members:** 690k (up +29.3k from previous month, 31.5k joined while 2.1k left)\\n* **Total Monthly Posts:** 4.8k (down -5.6k from previous month)\\n* **Total Removed Posts:** 4.9k \\n* **Total Monthly Comments:** 45.8k (down -25.1k from previous month)\\n* **Total Removed Comments:** 23k\\n* **Total Mod Actions:** 133.5k \\n* **Human mod actions:** 4.3k \\n* **Bot mod actions:** 129.2k\\n\\n\\n\\n**Where are we going?** What do we want to achieve?\\n\\n* To grow a healthy, supportive and collaborative community \\n* To encourage peer-to-peer knowledge transfer and advice \\n* To maintain high value and mature discussions \\n* To help members achieve their SaaS business goals\\n* To grow steadily \\n* To keep away spam, bots, ads\\n\\n\\n\\n**What are we currently working on?**\\n\\n* Clearing (answering) the mod mail backlog (appeals for bans, removals, general topics)\\n* Clearing the mod queue (reports, auto-removals, Reddit removals, etc)\\n* Moderating the sub (manually approving and removing posts and comments, banning spammers, bots and karma farmers)\\n* Improving automod rules\\n* Improving ScanSlop code \\n* Updating and improving the sub rules to make them clearer. We will post a more detailed version on the wiki soon.\\n* Setting bot honeypot traps (you will be surprised to find out how many fall for it)\\n* Develop an AI detection tool to identify bot responses.\\n* Planning AMA events\\n* Planning weekly/monthly thematic events\\n* Preparing SaaS content posts\\n\\n\\n\\n**Where do we need help from the community?**\\n\\n* Use the report button to alert us from spam, bots, karma-farmers, inappropriate behavior, etc.\\n* Being patient while waiting for mod mail answers\\n* Suggesting ideas and best practices to improve the sub moderation\\n* Reading and following the sub rules\\n\\n\\n\\n# No building in public post would be complete without asking you something at the end: \\n\\n\\n\\n**Is** r/SaaS **getting closer to product-market fit?** Would you invest in it? Share your thoughts… \\n\\n\\n\\n**TL;DR;** The new (1 month old) mod team is hard at work to improve the sub. How are we doing?\\n\\n\\n\\n—\\n\\n**Full disclaimer:** 0% of this message was AI generated (no translation, no refinement, no content suggestions) it’s all my fault.\",\"author_fullname\":\"t2_3baphd9q\",\"saved\":false,\"mod_reason_title\":null,\"gilded\":0,\"clicked\":false,\"title\":\"r/SaaS v2 is Building in Public - month 1\",\"link_flair_richtext\":[],\"subreddit_name_prefixed\":\"r/SaaS\",\"hidden\":false,\"pwls\":6,\"link_flair_css_class\":null,\"downs\":0,\"thumbnail_height\":80,\"top_awarded_type\":null,\"hide_score\":false,\"name\":\"t3_1tcmvc6\",\"quarantine\":false,\"link_flair_text_color\":\"dark\",\"upvote_ratio\":0.94,\"author_flair_background_color\":null,\"subreddit_type\":\"public\",\"ups\":67,\"total_awards_received\":0,\"media_embed\":[],\"thumbnail_width\":140,\"author_flair_template_id\":null,\"is_original_content\":false,\"user_reports\":[],\"secure_media\":null,\"is_reddit_media_domain\":true,\"is_meta\":false,\"category\":null,\"secure_media_embed\":[],\"link_flair_text\":null,\"can_mod_post\":false,\"score\":67,\"approved_by\":null,\"is_created_from_ads_ui\":false,\"author_premium\":true,\"thumbnail\":\"https://preview.redd.it/4rgzpy90111h1.png?width=140&amp;height=80&amp;auto=webp&amp;s=212cb46205855ead3f904c07c5a87923b01e6769\",\"edited\":false,\"author_flair_css_class\":null,\"author_flair_richtext\":[],\"gildings\":[],\"post_hint\":\"image\",\"content_categories\":null,\"is_self\":false,\"mod_note\":null,\"created\":1778731295,\"link_flair_type\":\"text\",\"wls\":6,\"removed_by_category\":null,\"banned_by\":null,\"author_flair_type\":\"text\",\"domain\":\"i.redd.it\",\"allow_live_comments\":false,\"selftext_html\":\"&lt;!-- SC_OFF --&gt;&lt;div class=\\\"md\\\"&gt;&lt;p&gt;Hello fellow SaaS-ers, &lt;/p&gt;\\n\\n&lt;p&gt;Exactly one month ago, &lt;a href=\\\"/u/ModCodeofConduct\\\"&gt;u/ModCodeofConduct&lt;/a&gt; notified &lt;a href=\\\"/u/Dubinko\\\"&gt;u/Dubinko&lt;/a&gt; and myself about being selected to moderate this sub, as the previous mod team was deemed unfit for the task.&lt;/p&gt;\\n\\n&lt;p&gt;This message is meant to give you an update on what’s happened in the meantime and to keep you in the loop.&lt;/p&gt;\\n\\n&lt;h1&gt;Let me start by introducing The Team:&lt;/h1&gt;\\n\\n&lt;ul&gt;\\n&lt;li&gt;&lt;strong&gt;4 Human mods&lt;/strong&gt;\\n\\n&lt;ul&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/Dubinko\\\"&gt;u/Dubinko&lt;/a&gt;: 5y on Reddit, 16k karma, 1.1k contributions, active mod on: &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt;, &lt;a href=\\\"/r/devops\\\"&gt;r/devops&lt;/a&gt; and &lt;a href=\\\"/r/platformengineering\\\"&gt;r/platformengineering&lt;/a&gt; &lt;/li&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/Baganga\\\"&gt;u/Baganga&lt;/a&gt;: 10y on Reddit, 29.5k karma, 1.1k contributions, active mod on: &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt;, &lt;a href=\\\"/r/yoelvr\\\"&gt;r/yoelvr&lt;/a&gt; and &lt;a href=\\\"/r/GameDevsMobile\\\"&gt;r/GameDevsMobile&lt;/a&gt; &lt;/li&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/FluidIdea\\\"&gt;u/FluidIdea&lt;/a&gt;: 7y on Reddit, 9k karma, 1.5k contributions, active mod on: &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt;, &lt;a href=\\\"/r/devops\\\"&gt;r/devops&lt;/a&gt; and &lt;a href=\\\"/r/platformengineering\\\"&gt;r/platformengineering&lt;/a&gt; &lt;/li&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/ErgoNet\\\"&gt;u/ErgoNet&lt;/a&gt;: Me, 7y on Reddit, 12.8k karma, 0.2k contributions, active mod on: &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt;&lt;/li&gt;\\n&lt;/ul&gt;&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;5 automated bot mods&lt;/strong&gt; have been added so far:\\n\\n&lt;ul&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/Automoderator\\\"&gt;u/Automoderator&lt;/a&gt; (automod): It’s a built-in Reddit bot that implements the rule based behavior checks. This mod is our first line of defense and has been doing the heavy lifting of enforcing the hard content rules and helping avoid some spam patterns, some AI generated content, URL posting without karma, use of shorteners or referrals on links, sharing personal information, slurs and banned keywords. But there’s so much we can do with content pattern matching (regex) and unfortunately some people has been incorrectly hit by posts or comments removal. Even when automod works tirelessly, we (human mods) need to manually check and solve any appeal resulting from the application of the imperfect rules. &lt;strong&gt;This month automod has so far removed 5.3k posts and comments.&lt;/strong&gt;&lt;/li&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/bot-bouncer\\\"&gt;u/bot-bouncer&lt;/a&gt; (BotBouncer): This mod is an open-source Reddit tool that helps us to  identify and ban malicious, spam, or karma-farming bots. It works across many subreddits and if bot behavior is identified or reported by the mods, the user account gets classified as bot and BotBouncer bans it and removes the user’s posts and comments.  Of course BotBouncer is not perfect either and valid users can be incorrectly classified as bots which results in appeals that even when they should be directed towards BotBouncer, often end up in mod mail as a first support line. &lt;strong&gt;This month BotBouncer has banned 1.5k users as bots, and removed 2.6k posts and comments from those users.&lt;/strong&gt;&lt;/li&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/evasion-guard\\\"&gt;u/evasion-guard&lt;/a&gt; (EvasionGuard):  Is a Reddit mod bot that helps us identifying users who violate Reddit&amp;#39;s sitewide ban evasion policies. How exactly Reddit detects ban evasion is irrelevant right now, but EvasionGuard can remove posts, comments and even ban the supposedly evading users. Yet again if someone is banned by EvasionGuard we the mods become the immediate support line. &lt;strong&gt;This month EvasionGuard has removed 111 (0.1k) posts and comments and has banned 75 users.&lt;/strong&gt;&lt;/li&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/modmail-userinfo\\\"&gt;u/modmail-userinfo&lt;/a&gt; (UserInfo): Is a Reddit community tool that automatically replies to new modmail conversations with a quick summary of the user&amp;#39;s activity to provide a user background check to help us make faster decisions. It worked fine until 3 days ago when it started spamming our mod mail conversations with extra (unnecessary) information messages. &lt;/li&gt;\\n&lt;li&gt;&lt;a href=\\\"/u/scanslop\\\"&gt;u/scanslop&lt;/a&gt; (ScanSlop): This one is a special one. It’s a devvit mod tool made by our mod &lt;a href=\\\"/u/Dubinko\\\"&gt;u/Dubinko&lt;/a&gt; that implements a couple of key functionalities: it requires a captcha validation for users posting for the first time in a set period of time (we can adjust it but I don’t want to disclose the current config in this post) to stop bots from spamming our sub. The second ScanSlop feature is a tool to count the number of times a user has posted a link to a domain, and enforces a strict limit of up to 4 times  in a 60 day rolling window. ScanLop also helps automatically imposing a 3 day temporary ban for users failing the captcha 3 times in a row and a 28 day temporary ban on users exceeding the allowed 4 times URL share quota. As you all can imagine we get a lot of appeals with request for manual human validation, ban exceptions and whitelisting of sites. We are not granting any ban exceptions right now. &lt;strong&gt;ScanSlop has so far validated and authorized 27.4K posts and comments and permanently removed 26.6k.&lt;/strong&gt; &lt;/li&gt;\\n&lt;/ul&gt;&lt;/li&gt;\\n&lt;/ul&gt;\\n\\n&lt;h1&gt;Then I’ll go into the hard cold numbers as a transparency exercise&lt;/h1&gt;\\n\\n&lt;p&gt;&lt;strong&gt;Where we started?&lt;/strong&gt; The month before we took over the sub (March 14 - April 13)&lt;/p&gt;\\n\\n&lt;ul&gt;\\n&lt;li&gt;&lt;strong&gt;Total Monthly Visits:&lt;/strong&gt; 5.1M (up +274k from previous month)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Daily Average unique visitors:&lt;/strong&gt; 67.4k &lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total sub members:&lt;/strong&gt; 660k (up +36.9k from previous month, 39.7k joined while 2.8k left)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Monthly Posts:&lt;/strong&gt; 10.1k (down -2.8k from previous month)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Removed Posts:&lt;/strong&gt; 4.1k &lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Monthly Comments:&lt;/strong&gt; 69.3k (down -2.7k from previous month)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Removed Comments:&lt;/strong&gt; 16.3k&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Mod Actions:&lt;/strong&gt; 8.3k &lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Human mod actions:&lt;/strong&gt; 0.6k &lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Bot mod actions:&lt;/strong&gt; 7.7k&lt;/li&gt;\\n&lt;/ul&gt;\\n\\n&lt;p&gt;&lt;strong&gt;Where we are?&lt;/strong&gt; The month after we took over the sub (April 14 - May 13)&lt;/p&gt;\\n\\n&lt;ul&gt;\\n&lt;li&gt;&lt;strong&gt;Total Monthly Visits:&lt;/strong&gt; 4.4M (down -741k from previous month)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Daily Average unique visitors:&lt;/strong&gt; 53.8k (down -13.6k from previous month)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total sub members:&lt;/strong&gt; 690k (up +29.3k from previous month, 31.5k joined while 2.1k left)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Monthly Posts:&lt;/strong&gt; 4.8k (down -5.6k from previous month)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Removed Posts:&lt;/strong&gt; 4.9k &lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Monthly Comments:&lt;/strong&gt; 45.8k (down -25.1k from previous month)&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Removed Comments:&lt;/strong&gt; 23k&lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Total Mod Actions:&lt;/strong&gt; 133.5k &lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Human mod actions:&lt;/strong&gt; 4.3k &lt;/li&gt;\\n&lt;li&gt;&lt;strong&gt;Bot mod actions:&lt;/strong&gt; 129.2k&lt;/li&gt;\\n&lt;/ul&gt;\\n\\n&lt;p&gt;&lt;strong&gt;Where are we going?&lt;/strong&gt; What do we want to achieve?&lt;/p&gt;\\n\\n&lt;ul&gt;\\n&lt;li&gt;To grow a healthy, supportive and collaborative community &lt;/li&gt;\\n&lt;li&gt;To encourage peer-to-peer knowledge transfer and advice &lt;/li&gt;\\n&lt;li&gt;To maintain high value and mature discussions &lt;/li&gt;\\n&lt;li&gt;To help members achieve their SaaS business goals&lt;/li&gt;\\n&lt;li&gt;To grow steadily &lt;/li&gt;\\n&lt;li&gt;To keep away spam, bots, ads&lt;/li&gt;\\n&lt;/ul&gt;\\n\\n&lt;p&gt;&lt;strong&gt;What are we currently working on?&lt;/strong&gt;&lt;/p&gt;\\n\\n&lt;ul&gt;\\n&lt;li&gt;Clearing (answering) the mod mail backlog (appeals for bans, removals, general topics)&lt;/li&gt;\\n&lt;li&gt;Clearing the mod queue (reports, auto-removals, Reddit removals, etc)&lt;/li&gt;\\n&lt;li&gt;Moderating the sub (manually approving and removing posts and comments, banning spammers, bots and karma farmers)&lt;/li&gt;\\n&lt;li&gt;Improving automod rules&lt;/li&gt;\\n&lt;li&gt;Improving ScanSlop code &lt;/li&gt;\\n&lt;li&gt;Updating and improving the sub rules to make them clearer. We will post a more detailed version on the wiki soon.&lt;/li&gt;\\n&lt;li&gt;Setting bot honeypot traps (you will be surprised to find out how many fall for it)&lt;/li&gt;\\n&lt;li&gt;Develop an AI detection tool to identify bot responses.&lt;/li&gt;\\n&lt;li&gt;Planning AMA events&lt;/li&gt;\\n&lt;li&gt;Planning weekly/monthly thematic events&lt;/li&gt;\\n&lt;li&gt;Preparing SaaS content posts&lt;/li&gt;\\n&lt;/ul&gt;\\n\\n&lt;p&gt;&lt;strong&gt;Where do we need help from the community?&lt;/strong&gt;&lt;/p&gt;\\n\\n&lt;ul&gt;\\n&lt;li&gt;Use the report button to alert us from spam, bots, karma-farmers, inappropriate behavior, etc.&lt;/li&gt;\\n&lt;li&gt;Being patient while waiting for mod mail answers&lt;/li&gt;\\n&lt;li&gt;Suggesting ideas and best practices to improve the sub moderation&lt;/li&gt;\\n&lt;li&gt;Reading and following the sub rules&lt;/li&gt;\\n&lt;/ul&gt;\\n\\n&lt;h1&gt;No building in public post would be complete without asking you something at the end: &lt;/h1&gt;\\n\\n&lt;p&gt;&lt;strong&gt;Is&lt;/strong&gt; &lt;a href=\\\"/r/SaaS\\\"&gt;r/SaaS&lt;/a&gt; &lt;strong&gt;getting closer to product-market fit?&lt;/strong&gt; Would you invest in it? Share your thoughts… &lt;/p&gt;\\n\\n&lt;p&gt;&lt;strong&gt;TL;DR;&lt;/strong&gt; The new (1 month old) mod team is hard at work to improve the sub. How are we doing?&lt;/p&gt;\\n\\n&lt;p&gt;—&lt;/p&gt;\\n\\n&lt;p&gt;&lt;strong&gt;Full disclaimer:&lt;/strong&gt; 0% of this message was AI generated (no translation, no refinement, no content suggestions) it’s all my fault.&lt;/p&gt;\\n&lt;/div&gt;&lt;!-- SC_ON --&gt;\",\"likes\":null,\"suggested_sort\":null,\"banned_at_utc\":null,\"url_overridden_by_dest\":\"https://i.redd.it/4rgzpy90111h1.png\",\"view_count\":null,\"archived\":false,\"no_follow\":false,\"is_crosspostable\":true,\"pinned\":false,\"over_18\":false,\"preview\":{\"images\":[{\"source\":{\"url\":\"https://preview.redd.it/4rgzpy90111h1.png?auto=webp&amp;s=c337757466b8ab0059b6b19ec4cbb0a55bf0b777\",\"width\":1321,\"height\":761},\"resolutions\":[{\"url\":\"https://preview.redd.it/4rgzpy90111h1.png?width=108&amp;crop=smart&amp;auto=webp&amp;s=8539d3c869567754260f7f6ecaf18b679ea23df1\",\"width\":108,\"height\":62},{\"url\":\"https://preview.redd.it/4rgzpy90111h1.png?width=216&amp;crop=smart&amp;auto=webp&amp;s=78860c4df323b172d5b7db55b9a81a4dfb4ccc15\",\"width\":216,\"height\":124},{\"url\":\"https://preview.redd.it/4rgzpy90111h1.png?width=320&amp;crop=smart&amp;auto=webp&amp;s=c5e562c1c961f18015fff7637dbc8936a9aa79e1\",\"width\":320,\"height\":184},{\"url\":\"https://preview.redd.it/4rgzpy90111h1.png?width=640&amp;crop=smart&amp;auto=webp&amp;s=fa5755c4b91aa6ec2cb5e1d3944f4010410f64a1\",\"width\":640,\"height\":368},{\"url\":\"https://preview.redd.it/4rgzpy90111h1.png?width=960&amp;crop=smart&amp;auto=webp&amp;s=e4c5af7d7ba3b22451a381cd1f1af11073472499\",\"width\":960,\"height\":553},{\"url\":\"https://preview.redd.it/4rgzpy90111h1.png?width=1080&amp;crop=smart&amp;auto=webp&amp;s=490aeb08ceba26679ad1c6cf4165d152c919f2de\",\"width\":1080,\"height\":622}],\"variants\":[],\"id\":\"4rgzpy90111h1\"}],\"enabled\":true},\"all_awardings\":[],\"awarders\":[],\"media_only\":false,\"can_gild\":false,\"spoiler\":false,\"locked\":false,\"author_flair_text\":null,\"treatment_tags\":[],\"visited\":false,\"removed_by\":null,\"num_reports\":null,\"distinguished\":\"moderator\",\"subreddit_id\":\"t5_2qkq6\",\"author_is_blocked\":false,\"mod_reason_by\":null,\"removal_reason\":null,\"link_flair_background_color\":\"\",\"id\":\"1tcmvc6\",\"is_robot_indexable\":true,\"report_reasons\":null,\"author\":\"ergonet\",\"discussion_type\":null,\"num_comments\":42,\"send_replies\":true,\"contest_mode\":false,\"mod_reports\":[],\"author_patreon_flair\":false,\"author_flair_text_color\":null,\"permalink\":\"/r/SaaS/comments/1tcmvc6/rsaas_v2_is_building_in_public_month_1/\",\"stickied\":true,\"url\":\"https://i.redd.it/4rgzpy90111h1.png\",\"subreddit_subscribers\":857809,\"created_utc\":1778731295,\"num_crossposts\":0,\"media\":null,\"is_video\":false}', 'qualified', '2026-12-05 05:02:24', '\'pending\'', 0, NULL, '2026-12-05 05:02:24', NULL, NULL, NULL, NULL);
INSERT INTO `reddit_posts` (`id`, `subreddit_id`, `reddit_id`, `title`, `selftext`, `author`, `post_url`, `permalink`, `score`, `num_comments`, `reddit_created_at`, `last_fetched_at`, `created_at`, `updated_at`, `is_self`, `upvote_ratio`, `raw_data`, `qualification_status`, `qualified_at`, `comments_collection_status`, `comment_collection_attempts`, `comments_collected_at`, `first_fetched_at`, `pending_rechecked_at`, `comment_url`, `comments_collection_error`, `comments_collection_started_at`) VALUES
(22, 6, '1ycr3mh', 'Crossed $1,172 in my first month after a year of $0, yooooooooo!!', 'A month ago I posted my first $149 sale here and somehow it hit 244k views and 981 upvotes (then I got banned for 28 days for replying with a link, so zero links this time lol).\n\nJust hit $1,172 in my first month, Alhamdulillah!! After failing on my previous software products for a whole year with $0 revenue, I switched to a manual service called ListingSaaS where I take over the boring directory form filling and captchas that founders hate by submitting to 100 to 200 directories by hand.\n\nThe craziest part is I never cold emailed or pitched them at all, yet someone from Whop (the $5.1B payment processor I literally use myself) saw my post here last month and became a paying customer twice.\n\nI also ran my own site through the 200 directories first after early comments said it would not work, and my domain rating went from 0 to 32 with steady referral traffic. Still only have 24 followers on X and aiming for $3k before the end of the year, so making the first $1k online feels unreal. Happy to answer any questions about switching from pure software to a manual service!', 'OccasionOld4689', 'https://i.redd.it/rjmv3kujak5i1.png', '/r/SaaS/comments/1ycr3mh/crossed_1172_in_my_first_month_after_a_year_of_0/', 78, 19, '2026-12-04 15:33:25', '2026-12-05 05:02:24', '2026-12-05 05:02:24', '2026-12-05 05:02:24', 0, 0.9700, '{\"approved_at_utc\":null,\"subreddit\":\"SaaS\",\"selftext\":\"A month ago I posted my first $149 sale here and somehow it hit 244k views and 981 upvotes (then I got banned for 28 days for replying with a link, so zero links this time lol).\\n\\nJust hit $1,172 in my first month, Alhamdulillah!! After failing on my previous software products for a whole year with $0 revenue, I switched to a manual service called ListingSaaS where I take over the boring directory form filling and captchas that founders hate by submitting to 100 to 200 directories by hand.\\n\\nThe craziest part is I never cold emailed or pitched them at all, yet someone from Whop (the $5.1B payment processor I literally use myself) saw my post here last month and became a paying customer twice.\\n\\nI also ran my own site through the 200 directories first after early comments said it would not work, and my domain rating went from 0 to 32 with steady referral traffic. Still only have 24 followers on X and aiming for $3k before the end of the year, so making the first $1k online feels unreal. Happy to answer any questions about switching from pure software to a manual service!\",\"author_fullname\":\"t2_2414cfhohm\",\"saved\":false,\"mod_reason_title\":null,\"gilded\":0,\"clicked\":false,\"title\":\"Crossed $1,172 in my first month after a year of $0, yooooooooo!!\",\"link_flair_richtext\":[],\"subreddit_name_prefixed\":\"r/SaaS\",\"hidden\":false,\"pwls\":6,\"link_flair_css_class\":null,\"downs\":0,\"thumbnail_height\":126,\"top_awarded_type\":null,\"hide_score\":false,\"name\":\"t3_1ycr3mh\",\"quarantine\":false,\"link_flair_text_color\":\"dark\",\"upvote_ratio\":0.97,\"author_flair_background_color\":null,\"subreddit_type\":\"public\",\"ups\":78,\"total_awards_received\":0,\"media_embed\":[],\"thumbnail_width\":140,\"author_flair_template_id\":null,\"is_original_content\":false,\"user_reports\":[],\"secure_media\":null,\"is_reddit_media_domain\":true,\"is_meta\":false,\"category\":null,\"secure_media_embed\":[],\"link_flair_text\":null,\"can_mod_post\":false,\"score\":78,\"approved_by\":null,\"is_created_from_ads_ui\":false,\"author_premium\":false,\"thumbnail\":\"https://preview.redd.it/rjmv3kujak5i1.png?width=140&amp;height=126&amp;auto=webp&amp;s=f3c07d8813e31479d4e9b4b284e0d8885d558b49\",\"edited\":false,\"author_flair_css_class\":null,\"author_flair_richtext\":[],\"gildings\":[],\"post_hint\":\"image\",\"content_categories\":null,\"is_self\":false,\"mod_note\":null,\"created\":1796398405,\"link_flair_type\":\"text\",\"wls\":6,\"removed_by_category\":null,\"banned_by\":null,\"author_flair_type\":\"text\",\"domain\":\"i.redd.it\",\"allow_live_comments\":false,\"selftext_html\":\"&lt;!-- SC_OFF --&gt;&lt;div class=\\\"md\\\"&gt;&lt;p&gt;A month ago I posted my first $149 sale here and somehow it hit 244k views and 981 upvotes (then I got banned for 28 days for replying with a link, so zero links this time lol).&lt;/p&gt;\\n\\n&lt;p&gt;Just hit $1,172 in my first month, Alhamdulillah!! After failing on my previous software products for a whole year with $0 revenue, I switched to a manual service called ListingSaaS where I take over the boring directory form filling and captchas that founders hate by submitting to 100 to 200 directories by hand.&lt;/p&gt;\\n\\n&lt;p&gt;The craziest part is I never cold emailed or pitched them at all, yet someone from Whop (the $5.1B payment processor I literally use myself) saw my post here last month and became a paying customer twice.&lt;/p&gt;\\n\\n&lt;p&gt;I also ran my own site through the 200 directories first after early comments said it would not work, and my domain rating went from 0 to 32 with steady referral traffic. Still only have 24 followers on X and aiming for $3k before the end of the year, so making the first $1k online feels unreal. Happy to answer any questions about switching from pure software to a manual service!&lt;/p&gt;\\n&lt;/div&gt;&lt;!-- SC_ON --&gt;\",\"likes\":null,\"suggested_sort\":null,\"banned_at_utc\":null,\"url_overridden_by_dest\":\"https://i.redd.it/rjmv3kujak5i1.png\",\"view_count\":null,\"archived\":false,\"no_follow\":false,\"is_crosspostable\":true,\"pinned\":false,\"over_18\":false,\"preview\":{\"images\":[{\"source\":{\"url\":\"https://preview.redd.it/rjmv3kujak5i1.png?auto=webp&amp;s=4342ea3ec58d53cc519e5179d9a4de5ed4a52daa\",\"width\":2164,\"height\":1948},\"resolutions\":[{\"url\":\"https://preview.redd.it/rjmv3kujak5i1.png?width=108&amp;crop=smart&amp;auto=webp&amp;s=488423123ffef2678da165b9061ece298cfad7e1\",\"width\":108,\"height\":97},{\"url\":\"https://preview.redd.it/rjmv3kujak5i1.png?width=216&amp;crop=smart&amp;auto=webp&amp;s=eed630c464af41b72770687fb5bf7c23e22d1c06\",\"width\":216,\"height\":194},{\"url\":\"https://preview.redd.it/rjmv3kujak5i1.png?width=320&amp;crop=smart&amp;auto=webp&amp;s=3ebdf2419ac144c80e57d2d0fe23e88cb99ccfe2\",\"width\":320,\"height\":288},{\"url\":\"https://preview.redd.it/rjmv3kujak5i1.png?width=640&amp;crop=smart&amp;auto=webp&amp;s=3b6bf8b575f7df7a8c9a99612619248ba497dbf1\",\"width\":640,\"height\":576},{\"url\":\"https://preview.redd.it/rjmv3kujak5i1.png?width=960&amp;crop=smart&amp;auto=webp&amp;s=443a106c1ec9eab47805ef35414dcd6212e2963c\",\"width\":960,\"height\":864},{\"url\":\"https://preview.redd.it/rjmv3kujak5i1.png?width=1080&amp;crop=smart&amp;auto=webp&amp;s=ac1fd9f3b900ace11ae59da2c7996fd05bd824c8\",\"width\":1080,\"height\":972}],\"variants\":[],\"id\":\"rjmv3kujak5i1\"}],\"enabled\":true},\"all_awardings\":[],\"awarders\":[],\"media_only\":false,\"can_gild\":false,\"spoiler\":false,\"locked\":false,\"author_flair_text\":null,\"treatment_tags\":[],\"visited\":false,\"removed_by\":null,\"num_reports\":null,\"distinguished\":null,\"subreddit_id\":\"t5_2qkq6\",\"author_is_blocked\":false,\"mod_reason_by\":null,\"removal_reason\":null,\"link_flair_background_color\":\"\",\"id\":\"1ycr3mh\",\"is_robot_indexable\":true,\"report_reasons\":null,\"author\":\"OccasionOld4689\",\"discussion_type\":null,\"num_comments\":19,\"send_replies\":true,\"contest_mode\":false,\"mod_reports\":[],\"author_patreon_flair\":false,\"author_flair_text_color\":null,\"permalink\":\"/r/SaaS/comments/1ycr3mh/crossed_1172_in_my_first_month_after_a_year_of_0/\",\"stickied\":false,\"url\":\"https://i.redd.it/rjmv3kujak5i1.png\",\"subreddit_subscribers\":857809,\"created_utc\":1796398405,\"num_crossposts\":0,\"media\":null,\"is_video\":false}', 'qualified', '2026-12-05 05:02:24', '\'pending\'', 0, NULL, '2026-12-05 05:02:24', NULL, NULL, NULL, NULL),
(23, 6, '1yd5g3h', 'Is it still worth building a web app as a solo developer?', 'I mean I once built an app that answers missed calls but didn\'t get zero customers so I left it. It was months ago, but seeing these YouTube and tiktok videos makes me want to try again with some new idea, how do you know if people will pay for it? How do you market it? How long does it take to get customers? Is it really possible to quit my job doing this? What is your experience? ', 'AdvisorEmotional8812', 'https://www.reddit.com/r/SaaS/comments/1yd5g3h/is_it_still_worth_building_a_web_app_as_a_solo/', '/r/SaaS/comments/1yd5g3h/is_it_still_worth_building_a_web_app_as_a_solo/', 7, 19, '2026-12-05 01:40:42', '2026-12-05 05:02:24', '2026-12-05 05:02:24', '2026-12-05 05:02:24', 1, 0.8200, '{\"approved_at_utc\":null,\"subreddit\":\"SaaS\",\"selftext\":\"I mean I once built an app that answers missed calls but didn\'t get zero customers so I left it. It was months ago, but seeing these YouTube and tiktok videos makes me want to try again with some new idea, how do you know if people will pay for it? How do you market it? How long does it take to get customers? Is it really possible to quit my job doing this? What is your experience? \",\"author_fullname\":\"t2_1krc9urbt9\",\"saved\":false,\"mod_reason_title\":null,\"gilded\":0,\"clicked\":false,\"title\":\"Is it still worth building a web app as a solo developer?\",\"link_flair_richtext\":[],\"subreddit_name_prefixed\":\"r/SaaS\",\"hidden\":false,\"pwls\":6,\"link_flair_css_class\":null,\"downs\":0,\"thumbnail_height\":null,\"top_awarded_type\":null,\"hide_score\":false,\"name\":\"t3_1yd5g3h\",\"quarantine\":false,\"link_flair_text_color\":\"dark\",\"upvote_ratio\":0.82,\"author_flair_background_color\":null,\"subreddit_type\":\"public\",\"ups\":7,\"total_awards_received\":0,\"media_embed\":[],\"thumbnail_width\":null,\"author_flair_template_id\":null,\"is_original_content\":false,\"user_reports\":[],\"secure_media\":null,\"is_reddit_media_domain\":false,\"is_meta\":false,\"category\":null,\"secure_media_embed\":[],\"link_flair_text\":null,\"can_mod_post\":false,\"score\":7,\"approved_by\":null,\"is_created_from_ads_ui\":false,\"author_premium\":false,\"thumbnail\":\"self\",\"edited\":1796435579,\"author_flair_css_class\":null,\"author_flair_richtext\":[],\"gildings\":[],\"content_categories\":null,\"is_self\":true,\"mod_note\":null,\"created\":1796434842,\"link_flair_type\":\"text\",\"wls\":6,\"removed_by_category\":null,\"banned_by\":null,\"author_flair_type\":\"text\",\"domain\":\"self.SaaS\",\"allow_live_comments\":false,\"selftext_html\":\"&lt;!-- SC_OFF --&gt;&lt;div class=\\\"md\\\"&gt;&lt;p&gt;I mean I once built an app that answers missed calls but didn&amp;#39;t get zero customers so I left it. It was months ago, but seeing these YouTube and tiktok videos makes me want to try again with some new idea, how do you know if people will pay for it? How do you market it? How long does it take to get customers? Is it really possible to quit my job doing this? What is your experience? &lt;/p&gt;\\n&lt;/div&gt;&lt;!-- SC_ON --&gt;\",\"likes\":null,\"suggested_sort\":null,\"banned_at_utc\":null,\"view_count\":null,\"archived\":false,\"no_follow\":false,\"is_crosspostable\":true,\"pinned\":false,\"over_18\":false,\"all_awardings\":[],\"awarders\":[],\"media_only\":false,\"can_gild\":false,\"spoiler\":false,\"locked\":false,\"author_flair_text\":null,\"treatment_tags\":[],\"visited\":false,\"removed_by\":null,\"num_reports\":null,\"distinguished\":null,\"subreddit_id\":\"t5_2qkq6\",\"author_is_blocked\":false,\"mod_reason_by\":null,\"removal_reason\":null,\"link_flair_background_color\":\"\",\"id\":\"1yd5g3h\",\"is_robot_indexable\":true,\"report_reasons\":null,\"author\":\"AdvisorEmotional8812\",\"discussion_type\":null,\"num_comments\":19,\"send_replies\":true,\"contest_mode\":false,\"mod_reports\":[],\"author_patreon_flair\":false,\"author_flair_text_color\":null,\"permalink\":\"/r/SaaS/comments/1yd5g3h/is_it_still_worth_building_a_web_app_as_a_solo/\",\"stickied\":false,\"url\":\"https://www.reddit.com/r/SaaS/comments/1yd5g3h/is_it_still_worth_building_a_web_app_as_a_solo/\",\"subreddit_subscribers\":857809,\"created_utc\":1796434842,\"num_crossposts\":1,\"media\":null,\"is_video\":false}', 'qualified', '2026-12-05 05:02:24', '\'pending\'', 0, NULL, '2026-12-05 05:02:24', NULL, NULL, NULL, NULL),
(24, 6, '1ycrp0d', 'Anyone else spending months building software but barely making any money?', 'Hey guys, I\'ve been building different projects for months now.\n\nEvery time I get a new idea, I start building it. Sometimes I spend days improving something and then suddenly get another idea. 😂\n\nRecently I started thinking, am I actually building a business or just enjoying building software?\n\nI know the usual advice about validation, marketing and finding customers, but doing those things is a different story.\n\nAnyone else been through this?\n\nIf you eventually started making money, what did you do differently?\n\nI\'m curious because I\'m exploring this as a business problem too, not selling anything here.', 'RyzovaTech', 'https://www.reddit.com/r/SaaS/comments/1ycrp0d/anyone_else_spending_months_building_software_but/', '/r/SaaS/comments/1ycrp0d/anyone_else_spending_months_building_software_but/', 28, 41, '2026-12-04 15:57:12', '2026-12-05 05:02:24', '2026-12-05 05:02:24', '2026-12-05 05:02:24', 1, 0.9700, '{\"approved_at_utc\":null,\"subreddit\":\"SaaS\",\"selftext\":\"Hey guys, I\'ve been building different projects for months now.\\n\\nEvery time I get a new idea, I start building it. Sometimes I spend days improving something and then suddenly get another idea. 😂\\n\\nRecently I started thinking, am I actually building a business or just enjoying building software?\\n\\nI know the usual advice about validation, marketing and finding customers, but doing those things is a different story.\\n\\nAnyone else been through this?\\n\\nIf you eventually started making money, what did you do differently?\\n\\nI\'m curious because I\'m exploring this as a business problem too, not selling anything here.\",\"author_fullname\":\"t2_2qc1d44w1m\",\"saved\":false,\"mod_reason_title\":null,\"gilded\":0,\"clicked\":false,\"title\":\"Anyone else spending months building software but barely making any money?\",\"link_flair_richtext\":[],\"subreddit_name_prefixed\":\"r/SaaS\",\"hidden\":false,\"pwls\":6,\"link_flair_css_class\":null,\"downs\":0,\"thumbnail_height\":null,\"top_awarded_type\":null,\"hide_score\":false,\"name\":\"t3_1ycrp0d\",\"quarantine\":false,\"link_flair_text_color\":\"dark\",\"upvote_ratio\":0.97,\"author_flair_background_color\":null,\"subreddit_type\":\"public\",\"ups\":28,\"total_awards_received\":0,\"media_embed\":[],\"thumbnail_width\":null,\"author_flair_template_id\":null,\"is_original_content\":false,\"user_reports\":[],\"secure_media\":null,\"is_reddit_media_domain\":false,\"is_meta\":false,\"category\":null,\"secure_media_embed\":[],\"link_flair_text\":null,\"can_mod_post\":false,\"score\":28,\"approved_by\":null,\"is_created_from_ads_ui\":false,\"author_premium\":false,\"thumbnail\":\"self\",\"edited\":false,\"author_flair_css_class\":null,\"author_flair_richtext\":[],\"gildings\":[],\"content_categories\":null,\"is_self\":true,\"mod_note\":null,\"created\":1796399832,\"link_flair_type\":\"text\",\"wls\":6,\"removed_by_category\":null,\"banned_by\":null,\"author_flair_type\":\"text\",\"domain\":\"self.SaaS\",\"allow_live_comments\":false,\"selftext_html\":\"&lt;!-- SC_OFF --&gt;&lt;div class=\\\"md\\\"&gt;&lt;p&gt;Hey guys, I&amp;#39;ve been building different projects for months now.&lt;/p&gt;\\n\\n&lt;p&gt;Every time I get a new idea, I start building it. Sometimes I spend days improving something and then suddenly get another idea. 😂&lt;/p&gt;\\n\\n&lt;p&gt;Recently I started thinking, am I actually building a business or just enjoying building software?&lt;/p&gt;\\n\\n&lt;p&gt;I know the usual advice about validation, marketing and finding customers, but doing those things is a different story.&lt;/p&gt;\\n\\n&lt;p&gt;Anyone else been through this?&lt;/p&gt;\\n\\n&lt;p&gt;If you eventually started making money, what did you do differently?&lt;/p&gt;\\n\\n&lt;p&gt;I&amp;#39;m curious because I&amp;#39;m exploring this as a business problem too, not selling anything here.&lt;/p&gt;\\n&lt;/div&gt;&lt;!-- SC_ON --&gt;\",\"likes\":null,\"suggested_sort\":null,\"banned_at_utc\":null,\"view_count\":null,\"archived\":false,\"no_follow\":false,\"is_crosspostable\":true,\"pinned\":false,\"over_18\":false,\"all_awardings\":[],\"awarders\":[],\"media_only\":false,\"can_gild\":false,\"spoiler\":false,\"locked\":false,\"author_flair_text\":null,\"treatment_tags\":[],\"visited\":false,\"removed_by\":null,\"num_reports\":null,\"distinguished\":null,\"subreddit_id\":\"t5_2qkq6\",\"author_is_blocked\":false,\"mod_reason_by\":null,\"removal_reason\":null,\"link_flair_background_color\":\"\",\"id\":\"1ycrp0d\",\"is_robot_indexable\":true,\"report_reasons\":null,\"author\":\"RyzovaTech\",\"discussion_type\":null,\"num_comments\":41,\"send_replies\":true,\"contest_mode\":false,\"mod_reports\":[],\"author_patreon_flair\":false,\"author_flair_text_color\":null,\"permalink\":\"/r/SaaS/comments/1ycrp0d/anyone_else_spending_months_building_software_but/\",\"stickied\":false,\"url\":\"https://www.reddit.com/r/SaaS/comments/1ycrp0d/anyone_else_spending_months_building_software_but/\",\"subreddit_subscribers\":857809,\"created_utc\":1796399832,\"num_crossposts\":0,\"media\":null,\"is_video\":false}', 'qualified', '2026-12-05 05:02:24', '\'pending\'', 0, NULL, '2026-12-05 05:02:24', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('65rqi6t5uQAea4CkZPjrHGUTxJkCUca5KdPVq9Cs', 18, '127.0.0.1', 'curl/8.7.1', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoibEZwcXJXeDNoTDJIV3ZmMXJPTDVzemZmaEdSVFJaYko4OElZMldxcSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZWdpc3RlciI7czo1OiJyb3V0ZSI7czo4OiJyZWdpc3RlciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjE6e2k6MDtzOjc6InN1Y2Nlc3MiO31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE4O3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiIxODNlMjFlMDU2NGFjYWYxZWMyMTdlNDhhMTMwNjI3ZDcxMWQzNzU4NWVlOWY3ZDkyMzdhZTgyM2ZlYzk2OThjIjtzOjc6InN1Y2Nlc3MiO3M6MzE6IldlbGNvbWUgYmFjaywgU3RhdHVzIFVJIE1lbWJlci4iO30=', 1796548904),
('8t3f0iwAQg6gVNIAo3hIDDVJJoPJUQ8brlbo5TD2', 17, '127.0.0.1', 'curl/8.7.1', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiM0I1d2FXelZmbERDQW50RmVHNjFPbmdUa04zeXZ5cWZFaFN3NEpaOSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hY2NvdW50L2NoYW5nZS1wYXNzd29yZCI7czo1OiJyb3V0ZSI7czoyMToiYWNjb3VudC5wYXNzd29yZC5lZGl0Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTc7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImMwZTlmNWM4NGYxNDU4MmQ4NThhNjk5MDJkMWFlNjVhODhkZWM2OTRlZThhZTFiMDE4MDM5NmNlNDdkMjNjNWMiO30=', 1796468261),
('DcCD8ZQz0N0fyBgvcaGorE3lGA5o8wMDk5ggwE3N', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiSkMwblFBa216cTd4SUM1TGZOMHVWMWU5eHJZTVNsemtzaVk4R2NQdCI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWRtaW4vcmVkZGl0LXBvc3RzIjtzOjU6InJvdXRlIjtzOjI0OiJhZG1pbi5yZWRkaXQtcG9zdHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI1YWRkNGY2ZjM2NTY1ODRlM2NhYmQ4YmQyZWE2YjM2YjhhYmNmOWZkNGE3NGJkNzEwZmUzYmRlNTljMDNiN2M1Ijt9', 1796538067),
('EM19q6fepJXh8iAPdmpHITWRPo6YxXcIzLvM9g9N', 16, '127.0.0.1', 'curl/8.7.1', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiYXFqOGR4RnZjU2JDMlJPTFR4ZWh2ZjBXZHpmR1Z5dWN4QVltWGxZayI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZWdpc3RlciI7czo1OiJyb3V0ZSI7czo4OiJyZWdpc3RlciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjE6e2k6MDtzOjc6InN1Y2Nlc3MiO31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE2O3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiJiNWJkYmNjNDBkODNkMjAyYWM2MTk5OTI1MDVlNDFkZWEzMWE0OGVjNWFjMTkwZWM0ZGM1MWQ5MDA3ZmYzMTg1IjtzOjc6InN1Y2Nlc3MiO3M6MzA6IllvdXIgYWNjb3VudCBoYXMgYmVlbiBjcmVhdGVkLiI7fQ==', 1796442565),
('EthSdgChNebZzBTLF8Amq6zlr0elbGFcN5XNK0OT', 14, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiSHlnQkJURG83NHRrTWdWcDlXMVlFWFBBWWFzTGRwajR6OFNzRmpNOCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hY2NvdW50L2NoYW5nZS1wYXNzd29yZCI7czo1OiJyb3V0ZSI7czoyMToiYWNjb3VudC5wYXNzd29yZC5lZGl0Ijt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTQ7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImI5ZGQ1NWE5MGMzMTY0MGQxMzQ0MmFjNmY2NmI4M2RhMGYwMTQxZjlkMWYyOGRmYTk1MzI0YWYxZGUzZjA5ODUiO30=', 1796473272),
('gvSRPY8gaeLSJe8eVoR2vPZG7r4sbJ6xKVGiXaSG', 14, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:161.0) Gecko/20100101 Firefox/161.0', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiV3I5N3ZZRnFPT1MyTWR2d0RuRFVBbDgwY29rZ2VnM1FJM1BxMVFxWSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6OToiZGFzaGJvYXJkIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImFiODExZjU0OTg3NGZkY2YxOWQ5OWZmMmFlZmE1ODY0MjRjM2FiMzMyODhjYmViYTBhZTNlZmI5MDVhYmQxYTUiO3M6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE0O30=', 1796549378),
('gwYoeDVPdfEGZpJNpUBWhTr6QVturFCqjrEobVeq', 14, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:161.0) Gecko/20100101 Firefox/161.0', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoib3BDY1kwYlFpRUt3OHk1VzR6d1J6Zmw3M2VXVFE0Tk9RNzdIdEtwbCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6OToiZGFzaGJvYXJkIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTQ7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImM5YmQ2ZTM3MjQyZGY0NTJiMjdkYWYzMTgzYWY2NGU2YzZmNDExMGNlYWNjOTQ2MjUxZGVjOGZjNDQwYWRlZmMiO30=', 1796467012),
('K6iePUarmQ9iesH1uMZXtKJk6w2xFk0aqkt1ukTm', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoibndwenJXUVJIU250a01PdkxOU2NMMEw0TmZ0Yldrd2RBY1o2Qnk0WCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzY6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9zZXR0aW5ncyI7czo1OiJyb3V0ZSI7czoyMDoiYWRtaW4uc2V0dGluZ3MuaW5kZXgiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI1YWRkNGY2ZjM2NTY1ODRlM2NhYmQ4YmQyZWE2YjM2YjhhYmNmOWZkNGE3NGJkNzEwZmUzYmRlNTljMDNiN2M1Ijt9', 1796550574),
('kulcZKjexlXTUzYy0GotSwAxyloNkYmanOJdQoxI', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiQ0tVc2hIMnN0b2JNOHBnM1JKTmxsVWkyUjZWRGZQRnpjT3VRVUlzaSI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWRtaW4vcmVkZGl0LXBvc3RzIjtzOjU6InJvdXRlIjtzOjI0OiJhZG1pbi5yZWRkaXQtcG9zdHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI1YWRkNGY2ZjM2NTY1ODRlM2NhYmQ4YmQyZWE2YjM2YjhhYmNmOWZkNGE3NGJkNzEwZmUzYmRlNTljMDNiN2M1Ijt9', 1796448242),
('LkH7milcS8Hcinauvkh51sSOfgW3VVZwA2ZEWNhK', NULL, '127.0.0.1', 'curl/8.7.1', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiSXkwU0VpQWVFMkFwSk9NTXUzYzZYelFGZzA1aFF5ZkRjcEhGN2RTZSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796550367),
('o27W5bdSfRYLjPBMXdpz1RYQYgGoPwrVfnvlvA6L', NULL, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoidGM0TTRrOWJmN05acXFlWkp0OG1SY0hKRUJHYW9OR2pyRFViemNuNiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozNjoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FkbWluL3NldHRpbmdzIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796575733),
('PUuWXmZJ18FmT8AjZ2uT2VXh5SaKjQOsM4mcy0fx', NULL, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:161.0) Gecko/20100101 Firefox/161.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiREozcGJkaDRidEdMSUM0bVMxRW51R1hOSjJXTHhWSGpHQnRseW5yRCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796458607),
('qwnBHpDBnzVEZSmE2fNFmKfeQr5QYw8uXmiKieIJ', NULL, '127.0.0.1', 'curl/8.7.1', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoid2FLR3VmR0hpTzJjWnFZVE1sT0F0TGZxcmtHRmNsdW4wSGc4SDVvWiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZWdpc3RlciI7czo1OiJyb3V0ZSI7czo4OiJyZWdpc3RlciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiIxODNlMjFlMDU2NGFjYWYxZWMyMTdlNDhhMTMwNjI3ZDcxMWQzNzU4NWVlOWY3ZDkyMzdhZTgyM2ZlYzk2OThjIjt9', 1796548904),
('qWUGySyW8chfMzT2oO7ud0cY33lTPKLRm8IVT48H', 19, '127.0.0.1', 'curl/8.7.1', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoicGpwTXRmRUNoVUdQU3JIZ3dBMHNjMW5TZ0VydUdFbHhvdEh4cE5RWCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzM6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi91c2VycyI7czo1OiJyb3V0ZSI7czoxNzoiYWRtaW4udXNlcnMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YToxOntpOjA7czo3OiJzdWNjZXNzIjt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxOTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiOGVmZjExMWNjMGI4YTIzMTlmYTk3NTc1YTliZDNhZDcwNTgxMzFjMTRlODllOWRhNjFjY2UxNTQ4MjI3NmRjNiI7czo3OiJzdWNjZXNzIjtzOjIzOiJVc2VyIGFjY291bnQgYWN0aXZhdGVkLiI7fQ==', 1796548904),
('T4aCYVeZDet0ZraxHAn4NX1GvQLLkAcMNjrUykKh', 17, '127.0.0.1', 'curl/8.7.1', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiQzJVZWtpYzBHbmRmZ053VFVPZ1NiOTFlZVFmdW5FMWJsREw0eVd5UiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hY2NvdW50L2NoYW5nZS1wYXNzd29yZCI7czo1OiJyb3V0ZSI7czoyMToiYWNjb3VudC5wYXNzd29yZC5lZGl0Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MTp7aTowO3M6Nzoic3VjY2VzcyI7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTc7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImMwZTlmNWM4NGYxNDU4MmQ4NThhNjk5MDJkMWFlNjVhODhkZWM2OTRlZThhZTFiMDE4MDM5NmNlNDdkMjNjNWMiO3M6Nzoic3VjY2VzcyI7czozMDoiUGFzc3dvcmQgdXBkYXRlZCBzdWNjZXNzZnVsbHkuIjt9', 1796468262),
('VE57X7P7Yz6TGfx9esx13MvIB1UNsif4hba1y4Xg', 14, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoicHhxbTBaUnA5QllsWXY0Z1hiSk1RMTY5OEUySVhMUDZXNVl6OG13ZCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hY2NvdW50L2NoYW5nZS1wYXNzd29yZCI7czo1OiJyb3V0ZSI7czoyMToiYWNjb3VudC5wYXNzd29yZC5lZGl0Ijt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTQ7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImM5YmQ2ZTM3MjQyZGY0NTJiMjdkYWYzMTgzYWY2NGU2YzZmNDExMGNlYWNjOTQ2MjUxZGVjOGZjNDQwYWRlZmMiO30=', 1796469501),
('vmpTu6rRPbnsgqH2FX8BpfNuhVyVapZ6fTuJ4I6i', NULL, '127.0.0.1', 'curl/8.7.1', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiSWVwcUo2ZnNPTmtrdTMxWFM2d1FuMmRPZkZna2hGWENkZlpRWTRmaCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZWdpc3Rlcj90YWI9bG9naW4iO3M6NToicm91dGUiO3M6ODoicmVnaXN0ZXIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiY2RjNTdhNzkzODljZDNmY2MwNTkwMzA3ODQ4NmZiYjRkNTBiYzVmYTNlOTQ2ZjIzZjAzYmY5OWUyMTFhNWRjNiI7fQ==', 1796548983),
('XS6l0sZJNjGQ6GqYasxFYVx02ucUVYP8tiqyM0Od', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiVDBVREgzSlJSckNYYzJickM2N1NiSFVpY2FudnY5azgzeVRYNmR1OSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzY6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9zZXR0aW5ncyI7czo1OiJyb3V0ZSI7czoyMDoiYWRtaW4uc2V0dGluZ3MuaW5kZXgiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI1YWRkNGY2ZjM2NTY1ODRlM2NhYmQ4YmQyZWE2YjM2YjhhYmNmOWZkNGE3NGJkNzEwZmUzYmRlNTljMDNiN2M1Ijt9', 1796473345),
('Y5HmLJYrjVILS0NxvPuyUEH4j4r2ChzTLdx5Wn7F', NULL, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:161.0) Gecko/20100101 Firefox/161.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiaEtZT1dCY3RBVUJLY1V6bG1XMk5WcE80Y1VKMFF5a1RDR2J2SzEwRSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796575754);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `group` varchar(50) NOT NULL DEFAULT 'general',
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'string',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `type`, `created_at`, `updated_at`) VALUES
(1, 'qualification', 'qualification.min_upvotes', '5', 'integer', '2026-11-30 05:47:53', '2026-11-30 05:47:53'),
(2, 'qualification', 'qualification.min_comments', '5', 'integer', '2026-11-30 05:47:53', '2026-11-30 05:47:53'),
(3, 'comments', 'comments.auto_enabled', '0', 'boolean', '2026-11-30 05:47:53', '2026-12-01 06:05:06'),
(4, 'comments', 'comments.check_interval_minutes', '10', 'integer', '2026-11-30 05:47:53', '2026-11-30 05:47:53'),
(5, 'comments', 'comments.wait_minutes', '1440', 'integer', '2026-11-30 05:47:53', '2026-12-01 06:07:55'),
(8, 'ai', 'ai.timeout', '60', 'integer', '2026-11-25 16:51:05', '2026-11-25 16:51:05'),
(9, 'ai', 'ai.comments_limit', '0', 'integer', '2026-11-25 16:51:05', '2026-12-01 06:07:55'),
(10, 'ai', 'ai.content_limit', '24000', 'integer', '2026-11-25 16:51:06', '2026-11-25 16:51:06');

-- --------------------------------------------------------

--
-- Table structure for table `subreddits`
--

CREATE TABLE `subreddits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `display_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `subscribers_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_collected_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `initial_collection_status` varchar(20) NOT NULL DEFAULT 'pending',
  `initial_collection_started_at` timestamp NULL DEFAULT NULL,
  `initial_collection_completed_at` timestamp NULL DEFAULT NULL,
  `initial_collection_cursor` varchar(100) DEFAULT NULL,
  `initial_collection_pages` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `initial_collection_posts_fetched` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subreddits`
--

INSERT INTO `subreddits` (`id`, `name`, `display_name`, `description`, `subscribers_count`, `last_collected_at`, `created_at`, `updated_at`, `url`, `status`, `initial_collection_status`, `initial_collection_started_at`, `initial_collection_completed_at`, `initial_collection_cursor`, `initial_collection_pages`, `initial_collection_posts_fetched`) VALUES
(6, 'SaaS', 'SaaS', NULL, 0, NULL, '2026-11-26 08:58:43', '2026-11-26 09:21:03', 'https://www.reddit.com/r/SaaS.json', 'active', 'failed', '2026-11-26 09:14:50', NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `package_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `activated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_packages`
--

CREATE TABLE `subscription_packages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `price` decimal(8,2) NOT NULL,
  `billing_type` varchar(20) NOT NULL,
  `duration_days` int(10) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `badge` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_packages`
--

INSERT INTO `subscription_packages` (`id`, `name`, `slug`, `price`, `billing_type`, `duration_days`, `description`, `features`, `is_featured`, `badge`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Starter', 'starter', 29.00, 'monthly', 30, 'Monthly access to the Opportunity Radar research workspace.', '[\"Access to the platform.\",\"Reddit Opportunity Discovery.\",\"AI Pain Point Analysis.\",\"Business Opportunity Reports.\",\"Standard Dashboard Access.\"]', 0, NULL, 1, 1, '2026-12-05 03:46:22', '2026-12-05 03:46:22'),
(2, 'Lifetime', 'lifetime', 99.00, 'one_time', NULL, 'One-time payment for lifetime access to Opportunity Radar.', '[\"Lifetime platform access.\",\"Reddit Opportunity Discovery.\",\"AI Pain Point Analysis.\",\"Business Opportunity Reports.\",\"Standard Dashboard Access.\"]', 1, 'Best value', 1, 2, '2026-12-05 03:46:22', '2026-12-05 03:46:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `usertype` varchar(255) NOT NULL DEFAULT 'User',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `is_admin`, `usertype`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'admin@example.com', '2026-11-23 04:04:55', '$2y$12$v2CXEFsc8I5gJKK/YMZJnumov1P7rdcu2hbTQjcP4qW2oGlYEK.Ma', 1, 'Administrator', 1, NULL, '2026-11-23 04:04:55', '2026-11-23 04:04:55'),
(14, 'Rashed khan', 'firstmikebension@gmail.com', '2026-12-03 08:08:35', '$2y$12$k90VuT5DPyY5.01DhnvL8O2eN5oZn1Rd5tYmTjYJ7EV1JzHSbaOrq', 0, 'User', 1, 'qgTZRS2r66cdpwymce2gWIC9ad9bipKfhIVgWOnKz4rLSew7Uw0Po1zvzijO', '2026-12-03 08:08:35', '2026-12-06 09:29:28');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_analyses_post_version_unique` (`post_id`,`version`),
  ADD KEY `ai_analyses_analysis_type_status_index` (`analysis_type`,`analysis_status`),
  ADD KEY `ai_analyses_post_latest_idx` (`post_id`,`id`),
  ADD KEY `ai_analyses_post_status_idx` (`post_id`,`analysis_status`,`id`),
  ADD KEY `ai_analyses_analyzed_at_index` (`analyzed_at`),
  ADD KEY `ai_analyses_status_date_idx` (`analysis_status`,`analyzed_at`);

--
-- Indexes for table `ai_provider_configs`
--
ALTER TABLE `ai_provider_configs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `business_ideas`
--
ALTER TABLE `business_ideas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `business_ideas_ai_analysis_id_unique` (`ai_analysis_id`),
  ADD KEY `business_ideas_pain_point_id_foreign` (`pain_point_id`),
  ADD KEY `business_ideas_status_overall_score_index` (`status`,`overall_score`),
  ADD KEY `business_ideas_source_post_id_foreign` (`source_post_id`),
  ADD KEY `business_ideas_product_type_index` (`product_type`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `collection_logs`
--
ALTER TABLE `collection_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `collection_logs_subreddit_id_foreign` (`subreddit_id`),
  ADD KEY `collection_logs_status_started_at_index` (`status`,`started_at`),
  ADD KEY `collection_logs_type_status_index` (`collection_type`,`status`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pain_points`
--
ALTER TABLE `pain_points`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pain_points_ai_analysis_id_unique` (`ai_analysis_id`),
  ADD KEY `pain_points_reddit_post_id_foreign` (`source_post_id`),
  ADD KEY `pain_points_category_analysis_status_index` (`category`,`analysis_status`),
  ADD KEY `pain_points_severity_index` (`severity`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `reddit_comments`
--
ALTER TABLE `reddit_comments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reddit_comments_reddit_comment_id_unique` (`reddit_comment_id`),
  ADD KEY `reddit_comments_post_created_idx` (`post_id`,`reddit_created_at`),
  ADD KEY `reddit_comments_parent_id_index` (`parent_id`),
  ADD KEY `reddit_comments_post_depth_idx` (`post_id`,`depth`);

--
-- Indexes for table `reddit_posts`
--
ALTER TABLE `reddit_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reddit_posts_reddit_id_unique` (`reddit_id`),
  ADD KEY `posts_qualification_collection_idx` (`subreddit_id`,`qualification_status`,`comments_collection_status`),
  ADD KEY `reddit_posts_subreddit_created_idx` (`subreddit_id`,`reddit_created_at`),
  ADD KEY `reddit_posts_score_index` (`score`),
  ADD KEY `reddit_posts_num_comments_index` (`num_comments`),
  ADD KEY `reddit_posts_qualification_status_index` (`qualification_status`),
  ADD KEY `reddit_posts_reddit_created_at_index` (`reddit_created_at`),
  ADD KEY `posts_pending_recheck_idx` (`subreddit_id`,`qualification_status`,`pending_rechecked_at`),
  ADD KEY `reddit_posts_updated_at_index` (`updated_at`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_key_unique` (`key`),
  ADD KEY `settings_group_index` (`group`);

--
-- Indexes for table `subreddits`
--
ALTER TABLE `subreddits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subreddits_name_unique` (`name`),
  ADD UNIQUE KEY `subreddits_url_unique` (`url`),
  ADD KEY `subreddits_status_last_collected_at_index` (`status`,`last_collected_at`),
  ADD KEY `subreddits_initial_collection_status_index` (`initial_collection_status`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subscriptions_package_id_foreign` (`package_id`),
  ADD KEY `subscriptions_activated_by_foreign` (`activated_by`),
  ADD KEY `subscriptions_user_id_status_index` (`user_id`,`status`),
  ADD KEY `subscriptions_status_expires_at_index` (`status`,`expires_at`);

--
-- Indexes for table `subscription_packages`
--
ALTER TABLE `subscription_packages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_packages_slug_unique` (`slug`),
  ADD KEY `subscription_packages_is_active_sort_order_index` (`is_active`,`sort_order`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `ai_provider_configs`
--
ALTER TABLE `ai_provider_configs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `business_ideas`
--
ALTER TABLE `business_ideas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `collection_logs`
--
ALTER TABLE `collection_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `pain_points`
--
ALTER TABLE `pain_points`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `reddit_comments`
--
ALTER TABLE `reddit_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `reddit_posts`
--
ALTER TABLE `reddit_posts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `subreddits`
--
ALTER TABLE `subreddits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_packages`
--
ALTER TABLE `subscription_packages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  ADD CONSTRAINT `ai_analyses_reddit_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `reddit_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `business_ideas`
--
ALTER TABLE `business_ideas`
  ADD CONSTRAINT `business_ideas_ai_analysis_id_foreign` FOREIGN KEY (`ai_analysis_id`) REFERENCES `ai_analyses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `business_ideas_pain_point_id_foreign` FOREIGN KEY (`pain_point_id`) REFERENCES `pain_points` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `business_ideas_source_post_id_foreign` FOREIGN KEY (`source_post_id`) REFERENCES `reddit_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `collection_logs`
--
ALTER TABLE `collection_logs`
  ADD CONSTRAINT `collection_logs_subreddit_id_foreign` FOREIGN KEY (`subreddit_id`) REFERENCES `subreddits` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pain_points`
--
ALTER TABLE `pain_points`
  ADD CONSTRAINT `pain_points_ai_analysis_id_foreign` FOREIGN KEY (`ai_analysis_id`) REFERENCES `ai_analyses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pain_points_reddit_post_id_foreign` FOREIGN KEY (`source_post_id`) REFERENCES `reddit_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reddit_comments`
--
ALTER TABLE `reddit_comments`
  ADD CONSTRAINT `reddit_comments_reddit_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `reddit_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reddit_posts`
--
ALTER TABLE `reddit_posts`
  ADD CONSTRAINT `reddit_posts_subreddit_id_foreign` FOREIGN KEY (`subreddit_id`) REFERENCES `subreddits` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_activated_by_foreign` FOREIGN KEY (`activated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscriptions_package_id_foreign` FOREIGN KEY (`package_id`) REFERENCES `subscription_packages` (`id`),
  ADD CONSTRAINT `subscriptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
