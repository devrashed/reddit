-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 12:04 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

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
-- Table structure for table `account_deletion_requests`
--

CREATE TABLE `account_deletion_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `executed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_audit_logs`
--

CREATE TABLE `admin_audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(31, 20, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'completed', 1265, 1240, 0.000000, '{\"problem_identification\":\"Moderators and community members of r\\/SaaS are overwhelmed by a constant influx of promotional content, spam, ads, and automated campaigns from SaaS products designed for advertising and promotional outreach, which drowns out organic, relevant discussions and turns the subreddit into a marketplace-like space.\",\"main_pain_point\":\"Promotional and advertising SaaS tools flood public forums with automated, low-quality content, pushing down genuine conversations and degrading community quality.\",\"root_cause\":\"An increasing number of SaaS products are built specifically to automate promotional posts, comments, DMs, replies, and campaigns on Reddit and other platforms, prioritizing advertisers\' needs over community health, with little regard for the communities being bombarded.\",\"current_workaround\":\"The moderators are implementing a new rule banning promotion, recommendation, launch announcements, feedback requests, recruiting, and user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation; violations may result in permanent bans and blacklisting of tool names and URLs.\",\"existing_solution_limitations\":\"The current moderation approach relies on manual rule enforcement, user reports, and blacklisting, which is reactive and may not scale against automated promotional tools; the post does not describe any automated detection or prevention system.\",\"solution_gap\":\"There is no described tool or system that automatically detects, filters, or mitigates promotional\\/advertising SaaS content and automated campaigns in online communities, nor a way to distinguish organic conversation from automated promotional outreach at scale.\",\"business_opportunity\":\"A community moderation and content-quality platform that detects and filters automated promotional content, spam, and advertising SaaS campaigns across public platforms, helping moderators preserve organic discussion. This is a hypothesis based on a single moderator announcement and requires validation of demand and willingness to pay.\",\"suggested_product_type\":\"Automated moderation and spam\\/promotion detection SaaS for online communities and forums.\",\"target_audience\":\"Subreddit moderators, community managers, forum administrators, and platform trust-and-safety teams managing public discussion spaces.\",\"suggested_mvp_features\":[\"Automated detection of promotional and advertising SaaS content patterns (posts, comments, DMs)\",\"Spam and campaign clustering to identify coordinated promotional outreach\",\"Moderator dashboard with review queue, reporting, and one-click removal\",\"Blacklist management for tool names and URLs\",\"Configurable rules for allowed vs. banned promotional content categories\",\"Audit log and appeal workflow for flagged users\"],\"monetization_ideas\":[\"Subscription tiers for moderators\\/community managers based on community size or moderation volume\",\"Freemium with basic detection and paid advanced automation\\/analytics\",\"Enterprise licensing to platform trust-and-safety teams\"],\"risks_and_limitations\":[\"Single Reddit post is not proof of market demand or willingness to pay\",\"Detection of promotional content is difficult and prone to false positives\\/negatives\",\"Adversarial evasion by promotional tools may require continuous model updates\",\"Platforms may build native moderation features, reducing third-party need\",\"Moderators often rely on free tools and may resist paid subscriptions\",\"The post reflects moderator policy, not direct customer purchase intent\"],\"evidence_from_post\":[\"Moderators and regular users have been suffering from constant influx of promotional content, spam, ads, and campaigns.\",\"Promotional content pushes down organic, relevant content and drives users away from common interests.\",\"An ever-increasing number of SaaS products are made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation.\",\"Most are focused on the content creator\'s or advertiser\'s needs, with little or no regard for the communities being bombarded.\",\"The new rule bans promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation.\",\"Violations may result in permanent ban and blacklisting of tool name and URL.\",\"Moderators aim to bring the sub back from a marketplace-like state to a healthier community with valuable content and engagement.\"],\"evidence_classification\":{\"supported_facts\":[\"r\\/SaaS moderators announced a new rule banning promotional or advertising SaaS content.\",\"Moderators state they have experienced a constant influx of promotional content, spam, ads, and campaigns.\",\"The rule covers SaaS tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns.\",\"Violations may result in permanent bans and blacklisting of tool names and URLs.\",\"The post has 605 upvotes, a 0.97 upvote ratio, and 412 comments.\"],\"ai_interpretations\":[\"The core pain point is community degradation from automated promotional content, not a specific product feature request.\",\"Moderators are using policy and manual enforcement as their primary workaround.\",\"There may be an opportunity for automated moderation\\/detection tools, but this is inferred, not stated.\",\"The high engagement suggests community interest in the topic, but not necessarily demand for a paid product.\"],\"hypotheses_to_validate\":[\"Moderators and community managers would pay for automated detection and filtering of promotional\\/advertising SaaS content.\",\"Existing moderation tools are insufficient for detecting automated promotional campaigns at scale.\",\"Demand for such a tool extends beyond r\\/SaaS to other subreddits and public forums.\",\"Platforms are not already solving this problem natively in a way that satisfies moderators.\",\"Willingness to pay exists among moderators or platform trust-and-safety teams.\"]}}', NULL, '2026-12-05 09:53:46', '2026-12-05 09:53:55', 'deepseek', 2505, 1, '2026-12-05 09:53:55'),
(32, 22, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'failed', NULL, NULL, 0.000000, NULL, 'AI analysis failed due to an unexpected server error.', '2026-12-06 06:14:57', '2026-12-06 06:15:05', 'deepseek', NULL, 2, NULL),
(33, 22, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'failed', NULL, NULL, 0.000000, NULL, 'AI analysis failed due to an unexpected server error.', '2026-12-06 06:24:39', '2026-12-06 06:24:47', 'deepseek', NULL, 3, NULL),
(34, 22, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'completed', 1014, 1127, 0.000000, '{\"problem_identification\":\"Founders find submitting their product to online directories tedious, time-consuming, and frustrating due to repetitive form filling and captchas, and they dislike doing it manually.\",\"main_pain_point\":\"The boring, manual, and repetitive work of submitting a product to 100\\u2013200 directories, including form filling and captchas, which founders hate doing themselves.\",\"root_cause\":\"Directory submissions require many small, inconsistent forms and anti-bot checks, making the task low-value but necessary for SEO and referral traffic; founders lack time or patience for it.\",\"current_workaround\":\"Founders either skip directory submissions, do them manually themselves, or hire a manual service like ListingSaaS where a person submits on their behalf.\",\"existing_solution_limitations\":\"The post does not describe existing automated tools in detail; it implies manual submission is the current alternative and that early commenters doubted directory submissions would work at all. No specific limitations of automated directory-submission software are provided.\",\"solution_gap\":\"There may be room for a reliable, partially or fully automated directory-submission product that handles form variations and captchas, but the post provides no direct evidence about existing tools\' failures or demand for automation.\",\"business_opportunity\":\"A productized service or SaaS that simplifies or automates directory submissions for SaaS founders, potentially including form autofill, captcha handling, submission tracking, and reporting on domain rating or referral traffic impact.\",\"suggested_product_type\":\"Productized manual service (current) with potential for a SaaS submission-automation tool or hybrid service.\",\"target_audience\":\"Early-stage SaaS founders and indie hackers who want SEO backlinks and referral traffic but dislike repetitive manual directory submissions.\",\"suggested_mvp_features\":[\"Curated list of 100\\u2013200 directories with submission requirements\",\"Guided or automated form filling for common directory fields\",\"Captcha handling or human-assisted completion\",\"Submission status tracking per directory\",\"Basic reporting on completed submissions and domain rating changes\",\"Simple intake form for founder product details\"],\"monetization_ideas\":[\"One-time or tiered manual submission packages (e.g., 100 vs 200 directories)\",\"Monthly subscription for ongoing directory and backlink submissions\",\"Premium tier with domain rating or referral traffic reporting\",\"White-label or agency bulk pricing\"],\"risks_and_limitations\":[\"Single Reddit post is not proof of market demand or willingness to pay\",\"Manual service may not scale well and could face quality or consistency issues\",\"Directory submission value may vary and could be seen as low-quality SEO\",\"Automated captcha handling may violate directory terms or create legal\\/ethical issues\",\"No data on churn, customer acquisition cost, or repeat purchase behavior\",\"Post includes self-promotion and may overstate results\"],\"evidence_from_post\":[\"Author states they switched to a manual service called ListingSaaS that submits to 100 to 200 directories by hand.\",\"Author says founders hate the boring directory form filling and captchas.\",\"Author reports $1,172 in the first month after a year of $0 revenue on previous software products.\",\"Author says a customer from Whop found the post and became a paying customer twice without cold outreach.\",\"Author says early comments said directory submissions would not work.\",\"Author ran their own site through 200 directories and reports domain rating went from 0 to 32 with steady referral traffic.\",\"Post score is 78 with a 0.97 upvote ratio and 19 comments.\"],\"evidence_classification\":{\"supported_facts\":[\"The author offers a manual directory-submission service called ListingSaaS.\",\"The service involves submitting to 100 to 200 directories by hand.\",\"The author claims $1,172 in revenue in the first month of the service.\",\"The author claims a customer from Whop became a paying customer twice after seeing a Reddit post.\",\"The author claims their own domain rating went from 0 to 32 after submitting to 200 directories.\",\"The post received 78 upvotes, a 0.97 upvote ratio, and 19 comments.\"],\"ai_interpretations\":[\"Founders likely dislike repetitive form filling and captchas, making a done-for-you service attractive.\",\"Directory submissions are perceived by some founders as necessary for SEO or referral traffic but too tedious to do themselves.\",\"The author\'s success may indicate interest in productized manual services, but the sample is one post.\",\"Existing automated directory-submission tools may be unreliable or incomplete, but the post does not directly evidence this.\"],\"hypotheses_to_validate\":[\"There is sufficient willingness to pay for a directory-submission service or automation tool.\",\"Automating or partially automating directory submissions can be done reliably across many directory sites.\",\"Directory submissions produce measurable SEO or referral traffic benefits for most SaaS founders.\",\"Founders would prefer a SaaS tool over a manual service if it were reliable and affordable.\",\"The demand observed in this post is not limited to a one-time novelty or the author\'s personal audience.\"]}}', NULL, '2026-12-06 06:29:50', '2026-12-06 06:29:58', 'deepseek', 2141, 4, '2026-12-06 06:29:58'),
(35, 24, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'completed', 868, 1202, 0.000000, '{\"problem_identification\":\"The author repeatedly starts and builds new software projects, spends days improving them, then abandons them for new ideas, and is not making meaningful money. They recognize the standard advice (validation, marketing, finding customers) but find executing it difficult, and question whether they are building a business or just enjoying building software.\",\"main_pain_point\":\"Difficulty converting software-building activity into a revenue-generating business, driven by idea-hopping and avoidance of validation\\/marketing\\/customer-finding work.\",\"root_cause\":\"The author enjoys building software more than doing business tasks; new ideas interrupt ongoing projects; they lack an execution process or discipline to validate and market before or during building. This is inferred from the post, not independently verified.\",\"current_workaround\":\"The author continues starting new projects and improving existing ones, and is asking the community for advice on what people who eventually made money did differently. No structured workaround is described.\",\"existing_solution_limitations\":\"The post references \'usual advice about validation, marketing and finding customers\' but says doing those things is a different story. The limitation is not a specific tool but the gap between knowing advice and executing it; no existing solution is named or evaluated in the post.\",\"solution_gap\":\"A gap between generic startup advice and practical, enforced execution: helping solo builders stop idea-hopping, commit to one project, and run validation and customer-acquisition steps before over-investing in building.\",\"business_opportunity\":\"A lightweight tool or service that enforces idea triage, project commitment, and pre-build validation\\/marketing checklists for solo software builders. This is a hypothesis requiring external validation; the post alone does not prove demand or willingness to pay.\",\"suggested_product_type\":\"SaaS workflow\\/accountability tool for solo founders, or a structured validation and project-commitment assistant.\",\"target_audience\":\"Solo software builders and indie hackers, especially in SaaS communities, who repeatedly start new projects and struggle to transition from building to selling.\",\"suggested_mvp_features\":[\"Idea inbox with a forced cooling-off or triage step before starting a new project\",\"Single active project commitment with a visible \'parked ideas\' list\",\"Pre-build validation checklist (problem interview prompts, target customer definition, evidence log)\",\"Marketing and customer-acquisition task tracker tied to each project milestone\",\"Weekly review dashboard showing build time vs. validation\\/marketing time\",\"Reminders and nudges when a new idea is added while an active project is unfinished\"],\"monetization_ideas\":[\"Monthly subscription for the workflow tool\",\"Freemium tier with limited active projects and paid tier for unlimited projects and analytics\",\"Paid cohort or accountability program alongside the tool\",\"One-time workshop or template pack for validation and project commitment\"],\"risks_and_limitations\":[\"Single Reddit post with 28 upvotes and 41 comments is weak evidence of market demand\",\"The author explicitly says they are not selling anything and are exploring the problem, so intent to pay is unknown\",\"The pain may be personal discipline rather than a tool-solvable problem\",\"Generic advice already exists; users may not pay for another checklist or reminder app\",\"No data on how many builders share this exact pattern or would adopt a solution\",\"Comment content was not provided, so community validation signals are unavailable\"],\"evidence_from_post\":[\"Author states they have been building different projects for months.\",\"Author says every time they get a new idea they start building it.\",\"Author says they sometimes spend days improving something and then suddenly get another idea.\",\"Author asks whether they are building a business or just enjoying building software.\",\"Author acknowledges usual advice about validation, marketing and finding customers but says doing those things is a different story.\",\"Author asks if others have been through this and what people who started making money did differently.\",\"Author says they are exploring this as a business problem and are not selling anything.\"],\"evidence_classification\":{\"supported_facts\":[\"The author has been building multiple projects over months.\",\"The author frequently switches to new ideas and spends days improving projects before moving on.\",\"The author is not currently making meaningful money from these projects, based on the title and framing.\",\"The author finds executing validation, marketing, and customer-finding difficult despite knowing the advice.\",\"The author is asking the community for shared experiences and advice.\"],\"ai_interpretations\":[\"The core issue is a build-versus-sell imbalance and idea-hopping rather than a lack of technical skill.\",\"The author may be using building as a form of comfort or procrastination away from customer-facing work.\",\"A tool that enforces commitment and validation steps could address the described behavior, but this is an inference.\",\"The post suggests a possible audience of solo builders with similar execution gaps, but the size and willingness to pay are unknown.\"],\"hypotheses_to_validate\":[\"Other solo builders experience the same idea-hopping and validation-avoidance pattern at meaningful scale.\",\"Builders would pay for a tool or program that enforces project commitment and validation steps.\",\"The barrier is execution and accountability rather than lack of information or tools.\",\"A lightweight MVP with idea triage and validation checklists would be adopted and retained by this audience.\",\"Community comments (not provided) may contain additional pain points or feature requests that confirm or contradict these hypotheses.\"]}}', NULL, '2026-12-06 06:42:10', '2026-12-06 06:42:20', 'deepseek', 2070, 2, '2026-12-06 06:42:20'),
(36, 23, 'business_opportunity', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'completed', 838, 1155, 0.000000, '{\"problem_identification\":\"The author is a solo developer who previously built a missed-call answering app that failed to gain customers and abandoned it. They are now tempted by social media hype to try again but lack a reliable method to validate demand, market a product, estimate time-to-customer, and assess whether solo SaaS can replace a full-time job.\",\"main_pain_point\":\"Uncertainty about how to validate that people will pay for a new web app idea before investing months of solo development effort, compounded by not knowing how to market it or how long customer acquisition takes.\",\"root_cause\":\"The author has no repeatable validation or go-to-market process; their prior attempt produced zero customers, and they are relying on YouTube\\/TikTok inspiration rather than evidence of demand. They also lack benchmarks for customer acquisition timelines and realistic expectations for solo-founder income.\",\"current_workaround\":\"Building an app first and seeing whether customers appear (as with the missed-call answering app), then abandoning it when none do; consuming social media content for motivation and ideas.\",\"existing_solution_limitations\":\"The post does not name any specific validation, marketing, or customer-acquisition tools or services, so no limitations of existing solutions can be directly evidenced. The implied limitation is that the author\'s current approach (build first, hope for customers) has already failed once.\",\"solution_gap\":\"A lightweight, low-cost way for solo developers to test willingness to pay before building, plus practical guidance on marketing channels and realistic customer-acquisition timelines. The post provides no evidence that such a solution does not already exist; this gap is inferred from the author\'s questions.\",\"business_opportunity\":\"A validation-first toolkit or guided workflow for solo developers that helps them run pre-build demand tests (landing pages, waitlists, pre-sales, customer interviews) and plan a simple go-to-market motion. This is a hypothesis based on one post and requires external validation.\",\"suggested_product_type\":\"SaaS or lightweight web tool for idea validation and go-to-market planning aimed at solo developers and indie founders.\",\"target_audience\":\"Solo developers and aspiring indie SaaS founders, particularly those influenced by social media content and without prior successful customer acquisition experience.\",\"suggested_mvp_features\":[\"Guided pre-build validation checklist (problem interviews, landing page test, waitlist or pre-sale)\",\"Landing page and waitlist builder with signup tracking\",\"Simple willingness-to-pay test templates (pre-order or deposit page)\",\"Customer acquisition timeline benchmarks or self-reported founder data\",\"Marketing channel planner with step-by-step launch tasks\",\"Post-launch customer feedback capture and iteration tracker\"],\"monetization_ideas\":[\"Monthly subscription for the validation and launch toolkit\",\"Freemium tier with limited validation tests and paid tier for full workflow\",\"One-time paid course or template pack bundled with the tool\",\"Affiliate or referral fees for recommended marketing and hosting services (requires disclosure)\"],\"risks_and_limitations\":[\"Single low-score post (7 upvotes, 0.82 ratio, 19 comments) is weak evidence of market demand\",\"The author\'s questions are common general discussion topics, not confirmed willingness to pay\",\"The prior failed app suggests execution or market-fit issues that a tool may not solve\",\"Validation tools already exist in the market; differentiation is unproven\",\"No data on how many solo developers share this exact pain or would pay for a solution\",\"Social media hype may attract curiosity rather than sustained paying users\"],\"evidence_from_post\":[\"Author built an app that answers missed calls but got zero customers and left it\",\"Author says seeing YouTube and TikTok videos makes them want to try again with a new idea\",\"Author asks how to know if people will pay for it\",\"Author asks how to market it\",\"Author asks how long it takes to get customers\",\"Author asks whether it is really possible to quit their job doing this\",\"Post score is 7 with upvote ratio 0.82 and 19 comments\"],\"evidence_classification\":{\"supported_facts\":[\"The author previously built a missed-call answering app and got zero customers\",\"The author abandoned that app\",\"The author is considering trying again with a new idea\",\"The author explicitly asks about willingness to pay, marketing, customer acquisition time, and quitting their job\",\"The post received 7 upvotes, a 0.82 upvote ratio, and 19 comments\"],\"ai_interpretations\":[\"The author lacks a repeatable validation and go-to-market process\",\"The author\'s motivation is partly driven by social media content rather than observed demand\",\"The core pain is uncertainty about demand validation before building\",\"A validation-first toolkit could address the stated questions, but this is inferred\"],\"hypotheses_to_validate\":[\"Solo developers would pay for a guided pre-build validation tool\",\"Lack of validation knowledge is a widespread pain among indie SaaS founders\",\"A lightweight landing-page and pre-sale workflow would be adopted by this audience\",\"Customer acquisition timeline benchmarks would be valued enough to drive subscriptions\",\"Existing validation tools leave a meaningful gap for solo developers\"]}}', NULL, '2026-12-12 12:59:41', '2026-12-12 12:59:50', 'deepseek', 1993, 3, '2026-12-12 12:59:50');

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
-- Table structure for table `billing_customers`
--

CREATE TABLE `billing_customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(32) NOT NULL,
  `environment` varchar(16) NOT NULL,
  `provider_customer_id` varchar(64) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(3, 18, 'A community moderation and content-quality platform that detects and filters automated promotional content, spam, and advertising SaaS campaigns across public platforms, helping moderators preserve organic discussion. This is a hypothesis based on a...', 'A community moderation and content-quality platform that detects and filters automated promotional content, spam, and advertising SaaS campaigns across public platforms, helping moderators preserve organic discussion. This is a hypothesis based on a single moderator announcement and requires validation of demand and willingness to pay.', 'Subreddit moderators, community managers, forum administrators, and platform trust-and-safety teams managing public discussion spaces.', 'There is no described tool or system that automatically detects, filters, or mitigates promotional/advertising SaaS content and automated campaigns in online communities, nor a way to distinguish organic conversation from automated promotional outreach at scale.', NULL, NULL, NULL, 'draft', '2026-12-05 09:53:55', '2026-12-05 09:53:55', 20, 31, 'Automated moderation and spam/promotion detection SaaS for online communities and forums.', '[\"Automated detection of promotional and advertising SaaS content patterns (posts, comments, DMs)\",\"Spam and campaign clustering to identify coordinated promotional outreach\",\"Moderator dashboard with review queue, reporting, and one-click removal\",\"Blacklist management for tool names and URLs\",\"Configurable rules for allowed vs. banned promotional content categories\",\"Audit log and appeal workflow for flagged users\"]', '[\"Subscription tiers for moderators\\/community managers based on community size or moderation volume\",\"Freemium with basic detection and paid advanced automation\\/analytics\",\"Enterprise licensing to platform trust-and-safety teams\"]', '[\"Single Reddit post is not proof of market demand or willingness to pay\",\"Detection of promotional content is difficult and prone to false positives\\/negatives\",\"Adversarial evasion by promotional tools may require continuous model updates\",\"Platforms may build native moderation features, reducing third-party need\",\"Moderators often rely on free tools and may resist paid subscriptions\",\"The post reflects moderator policy, not direct customer purchase intent\"]', '{\"post\":[\"Moderators and regular users have been suffering from constant influx of promotional content, spam, ads, and campaigns.\",\"Promotional content pushes down organic, relevant content and drives users away from common interests.\",\"An ever-increasing number of SaaS products are made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation.\",\"Most are focused on the content creator\'s or advertiser\'s needs, with little or no regard for the communities being bombarded.\",\"The new rule bans promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation.\",\"Violations may result in permanent ban and blacklisting of tool name and URL.\",\"Moderators aim to bring the sub back from a marketplace-like state to a healthier community with valuable content and engagement.\"],\"classification\":{\"supported_facts\":[\"r\\/SaaS moderators announced a new rule banning promotional or advertising SaaS content.\",\"Moderators state they have experienced a constant influx of promotional content, spam, ads, and campaigns.\",\"The rule covers SaaS tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns.\",\"Violations may result in permanent bans and blacklisting of tool names and URLs.\",\"The post has 605 upvotes, a 0.97 upvote ratio, and 412 comments.\"],\"ai_interpretations\":[\"The core pain point is community degradation from automated promotional content, not a specific product feature request.\",\"Moderators are using policy and manual enforcement as their primary workaround.\",\"There may be an opportunity for automated moderation\\/detection tools, but this is inferred, not stated.\",\"The high engagement suggests community interest in the topic, but not necessarily demand for a paid product.\"],\"hypotheses_to_validate\":[\"Moderators and community managers would pay for automated detection and filtering of promotional\\/advertising SaaS content.\",\"Existing moderation tools are insufficient for detecting automated promotional campaigns at scale.\",\"Demand for such a tool extends beyond r\\/SaaS to other subreddits and public forums.\",\"Platforms are not already solving this problem natively in a way that satisfies moderators.\",\"Willingness to pay exists among moderators or platform trust-and-safety teams.\"]}}', 1),
(4, 21, 'A productized service or SaaS that simplifies or automates directory submissions for SaaS founders, potentially including form autofill, captcha handling, submission tracking, and reporting on domain rating or referral traffic impact.', 'A productized service or SaaS that simplifies or automates directory submissions for SaaS founders, potentially including form autofill, captcha handling, submission tracking, and reporting on domain rating or referral traffic impact.', 'Early-stage SaaS founders and indie hackers who want SEO backlinks and referral traffic but dislike repetitive manual directory submissions.', 'There may be room for a reliable, partially or fully automated directory-submission product that handles form variations and captchas, but the post provides no direct evidence about existing tools\' failures or demand for automation.', NULL, NULL, NULL, 'draft', '2026-12-06 06:29:58', '2026-12-06 06:29:58', 22, 34, 'Productized manual service (current) with potential for a SaaS submission-automation tool or hybrid', '[\"Curated list of 100\\u2013200 directories with submission requirements\",\"Guided or automated form filling for common directory fields\",\"Captcha handling or human-assisted completion\",\"Submission status tracking per directory\",\"Basic reporting on completed submissions and domain rating changes\",\"Simple intake form for founder product details\"]', '[\"One-time or tiered manual submission packages (e.g., 100 vs 200 directories)\",\"Monthly subscription for ongoing directory and backlink submissions\",\"Premium tier with domain rating or referral traffic reporting\",\"White-label or agency bulk pricing\"]', '[\"Single Reddit post is not proof of market demand or willingness to pay\",\"Manual service may not scale well and could face quality or consistency issues\",\"Directory submission value may vary and could be seen as low-quality SEO\",\"Automated captcha handling may violate directory terms or create legal\\/ethical issues\",\"No data on churn, customer acquisition cost, or repeat purchase behavior\",\"Post includes self-promotion and may overstate results\"]', '{\"post\":[\"Author states they switched to a manual service called ListingSaaS that submits to 100 to 200 directories by hand.\",\"Author says founders hate the boring directory form filling and captchas.\",\"Author reports $1,172 in the first month after a year of $0 revenue on previous software products.\",\"Author says a customer from Whop found the post and became a paying customer twice without cold outreach.\",\"Author says early comments said directory submissions would not work.\",\"Author ran their own site through 200 directories and reports domain rating went from 0 to 32 with steady referral traffic.\",\"Post score is 78 with a 0.97 upvote ratio and 19 comments.\"],\"classification\":{\"supported_facts\":[\"The author offers a manual directory-submission service called ListingSaaS.\",\"The service involves submitting to 100 to 200 directories by hand.\",\"The author claims $1,172 in revenue in the first month of the service.\",\"The author claims a customer from Whop became a paying customer twice after seeing a Reddit post.\",\"The author claims their own domain rating went from 0 to 32 after submitting to 200 directories.\",\"The post received 78 upvotes, a 0.97 upvote ratio, and 19 comments.\"],\"ai_interpretations\":[\"Founders likely dislike repetitive form filling and captchas, making a done-for-you service attractive.\",\"Directory submissions are perceived by some founders as necessary for SEO or referral traffic but too tedious to do themselves.\",\"The author\'s success may indicate interest in productized manual services, but the sample is one post.\",\"Existing automated directory-submission tools may be unreliable or incomplete, but the post does not directly evidence this.\"],\"hypotheses_to_validate\":[\"There is sufficient willingness to pay for a directory-submission service or automation tool.\",\"Automating or partially automating directory submissions can be done reliably across many directory sites.\",\"Directory submissions produce measurable SEO or referral traffic benefits for most SaaS founders.\",\"Founders would prefer a SaaS tool over a manual service if it were reliable and affordable.\",\"The demand observed in this post is not limited to a one-time novelty or the author\'s personal audience.\"]}}', 1),
(5, 22, 'A lightweight tool or service that enforces idea triage, project commitment, and pre-build validation/marketing checklists for solo software builders. This is a hypothesis requiring external validation; the post alone does not prove demand or willing...', 'A lightweight tool or service that enforces idea triage, project commitment, and pre-build validation/marketing checklists for solo software builders. This is a hypothesis requiring external validation; the post alone does not prove demand or willingness to pay.', 'Solo software builders and indie hackers, especially in SaaS communities, who repeatedly start new projects and struggle to transition from building to selling.', 'A gap between generic startup advice and practical, enforced execution: helping solo builders stop idea-hopping, commit to one project, and run validation and customer-acquisition steps before over-investing in building.', NULL, NULL, NULL, 'draft', '2026-12-06 06:42:20', '2026-12-06 06:42:20', 24, 35, 'SaaS workflow/accountability tool for solo founders, or a structured validation and project-commitme', '[\"Idea inbox with a forced cooling-off or triage step before starting a new project\",\"Single active project commitment with a visible \'parked ideas\' list\",\"Pre-build validation checklist (problem interview prompts, target customer definition, evidence log)\",\"Marketing and customer-acquisition task tracker tied to each project milestone\",\"Weekly review dashboard showing build time vs. validation\\/marketing time\",\"Reminders and nudges when a new idea is added while an active project is unfinished\"]', '[\"Monthly subscription for the workflow tool\",\"Freemium tier with limited active projects and paid tier for unlimited projects and analytics\",\"Paid cohort or accountability program alongside the tool\",\"One-time workshop or template pack for validation and project commitment\"]', '[\"Single Reddit post with 28 upvotes and 41 comments is weak evidence of market demand\",\"The author explicitly says they are not selling anything and are exploring the problem, so intent to pay is unknown\",\"The pain may be personal discipline rather than a tool-solvable problem\",\"Generic advice already exists; users may not pay for another checklist or reminder app\",\"No data on how many builders share this exact pattern or would adopt a solution\",\"Comment content was not provided, so community validation signals are unavailable\"]', '{\"post\":[\"Author states they have been building different projects for months.\",\"Author says every time they get a new idea they start building it.\",\"Author says they sometimes spend days improving something and then suddenly get another idea.\",\"Author asks whether they are building a business or just enjoying building software.\",\"Author acknowledges usual advice about validation, marketing and finding customers but says doing those things is a different story.\",\"Author asks if others have been through this and what people who started making money did differently.\",\"Author says they are exploring this as a business problem and are not selling anything.\"],\"classification\":{\"supported_facts\":[\"The author has been building multiple projects over months.\",\"The author frequently switches to new ideas and spends days improving projects before moving on.\",\"The author is not currently making meaningful money from these projects, based on the title and framing.\",\"The author finds executing validation, marketing, and customer-finding difficult despite knowing the advice.\",\"The author is asking the community for shared experiences and advice.\"],\"ai_interpretations\":[\"The core issue is a build-versus-sell imbalance and idea-hopping rather than a lack of technical skill.\",\"The author may be using building as a form of comfort or procrastination away from customer-facing work.\",\"A tool that enforces commitment and validation steps could address the described behavior, but this is an inference.\",\"The post suggests a possible audience of solo builders with similar execution gaps, but the size and willingness to pay are unknown.\"],\"hypotheses_to_validate\":[\"Other solo builders experience the same idea-hopping and validation-avoidance pattern at meaningful scale.\",\"Builders would pay for a tool or program that enforces project commitment and validation steps.\",\"The barrier is execution and accountability rather than lack of information or tools.\",\"A lightweight MVP with idea triage and validation checklists would be adopted and retained by this audience.\",\"Community comments (not provided) may contain additional pain points or feature requests that confirm or contradict these hypotheses.\"]}}', 1),
(6, 23, 'A validation-first toolkit or guided workflow for solo developers that helps them run pre-build demand tests (landing pages, waitlists, pre-sales, customer interviews) and plan a simple go-to-market motion. This is a hypothesis based on one post and...', 'A validation-first toolkit or guided workflow for solo developers that helps them run pre-build demand tests (landing pages, waitlists, pre-sales, customer interviews) and plan a simple go-to-market motion. This is a hypothesis based on one post and requires external validation.', 'Solo developers and aspiring indie SaaS founders, particularly those influenced by social media content and without prior successful customer acquisition experience.', 'A lightweight, low-cost way for solo developers to test willingness to pay before building, plus practical guidance on marketing channels and realistic customer-acquisition timelines. The post provides no evidence that such a solution does not already exist; this gap is inferred from the author\'s questions.', NULL, NULL, NULL, 'draft', '2026-12-12 12:59:50', '2026-12-12 12:59:50', 23, 36, 'SaaS or lightweight web tool for idea validation and go-to-market planning aimed at solo developers', '[\"Guided pre-build validation checklist (problem interviews, landing page test, waitlist or pre-sale)\",\"Landing page and waitlist builder with signup tracking\",\"Simple willingness-to-pay test templates (pre-order or deposit page)\",\"Customer acquisition timeline benchmarks or self-reported founder data\",\"Marketing channel planner with step-by-step launch tasks\",\"Post-launch customer feedback capture and iteration tracker\"]', '[\"Monthly subscription for the validation and launch toolkit\",\"Freemium tier with limited validation tests and paid tier for full workflow\",\"One-time paid course or template pack bundled with the tool\",\"Affiliate or referral fees for recommended marketing and hosting services (requires disclosure)\"]', '[\"Single low-score post (7 upvotes, 0.82 ratio, 19 comments) is weak evidence of market demand\",\"The author\'s questions are common general discussion topics, not confirmed willingness to pay\",\"The prior failed app suggests execution or market-fit issues that a tool may not solve\",\"Validation tools already exist in the market; differentiation is unproven\",\"No data on how many solo developers share this exact pain or would pay for a solution\",\"Social media hype may attract curiosity rather than sustained paying users\"]', '{\"post\":[\"Author built an app that answers missed calls but got zero customers and left it\",\"Author says seeing YouTube and TikTok videos makes them want to try again with a new idea\",\"Author asks how to know if people will pay for it\",\"Author asks how to market it\",\"Author asks how long it takes to get customers\",\"Author asks whether it is really possible to quit their job doing this\",\"Post score is 7 with upvote ratio 0.82 and 19 comments\"],\"classification\":{\"supported_facts\":[\"The author previously built a missed-call answering app and got zero customers\",\"The author abandoned that app\",\"The author is considering trying again with a new idea\",\"The author explicitly asks about willingness to pay, marketing, customer acquisition time, and quitting their job\",\"The post received 7 upvotes, a 0.82 upvote ratio, and 19 comments\"],\"ai_interpretations\":[\"The author lacks a repeatable validation and go-to-market process\",\"The author\'s motivation is partly driven by social media content rather than observed demand\",\"The core pain is uncertainty about demand validation before building\",\"A validation-first toolkit could address the stated questions, but this is inferred\"],\"hypotheses_to_validate\":[\"Solo developers would pay for a guided pre-build validation tool\",\"Lack of validation knowledge is a widespread pain among indie SaaS founders\",\"A lightweight landing-page and pre-sale workflow would be adopted by this audience\",\"Customer acquisition timeline benchmarks would be valued enough to drive subscriptions\",\"Existing validation tools leave a meaningful gap for solo developers\"]}}', 1);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('unique-biz-idea-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1797006185),
('unique-biz-idea-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1797006185;', 1797006185),
('unique-biz-idea-cache-f6e1126cedebf23e1463aee73f9df08783640400', 'i:1;', 1797006550),
('unique-biz-idea-cache-f6e1126cedebf23e1463aee73f9df08783640400:timer', 'i:1797006550;', 1797006550),
('unique-biz-idea-cache-verification-verify5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1797006222),
('unique-biz-idea-cache-verification-verify5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1797006222;', 1797006222);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
-- Table structure for table `member_data_exports`
--

CREATE TABLE `member_data_exports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `file_path` varchar(255) DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `failure_reason` varchar(60) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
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
(31, '2026_12_06_000000_add_is_active_to_users_table', 4),
(32, '2026_12_06_100000_create_subscription_notifications_table', 5),
(33, '2026_12_06_110000_add_claim_columns_to_subscription_notifications_table', 6),
(34, '2026_12_07_000000_add_pending_email_to_users_table', 7),
(35, '2026_12_08_000000_create_account_deletion_requests_table', 8),
(36, '2026_12_09_000000_create_member_data_exports_table', 9),
(37, '2026_12_08_000000_add_package_snapshot_to_subscriptions_table', 10),
(38, '2026_12_10_000000_create_roles_table', 11),
(39, '2026_12_10_000100_create_permissions_table', 11),
(40, '2026_12_10_000200_create_permission_role_table', 11),
(41, '2026_12_10_000300_create_role_user_table', 11),
(42, '2026_12_10_000400_create_admin_audit_logs_table', 11),
(43, '2026_12_10_100000_create_billing_customers_table', 12),
(44, '2026_12_10_100100_create_subscription_package_prices_table', 12),
(45, '2026_12_10_100200_add_provider_fields_to_subscriptions_table', 12),
(46, '2026_12_10_100300_create_subscription_checkouts_table', 12),
(47, '2026_12_10_100400_create_subscription_payments_table', 12),
(48, '2026_12_10_100500_create_paddle_adjustments_table', 12),
(49, '2026_12_10_100600_create_paddle_webhook_events_table', 12),
(50, '2026_12_10_110000_add_checkout_details_to_subscription_checkouts_table', 13),
(51, '2026_12_12_100000_add_payment_details_and_unique_subscription_to_subscription_checkouts_table', 14);

-- --------------------------------------------------------

--
-- Table structure for table `paddle_adjustments`
--

CREATE TABLE `paddle_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_payment_id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(32) NOT NULL,
  `environment` varchar(16) NOT NULL,
  `provider_adjustment_id` varchar(64) NOT NULL,
  `kind` varchar(32) NOT NULL,
  `status` varchar(32) NOT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `occurred_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `paddle_webhook_events`
--

CREATE TABLE `paddle_webhook_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_event_id` varchar(64) NOT NULL,
  `event_type` varchar(80) NOT NULL,
  `occurred_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'received',
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `next_attempt_at` timestamp NULL DEFAULT NULL,
  `last_error` text DEFAULT NULL,
  `payload` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(18, 20, 'Promotional and advertising SaaS tools flood public forums with automated, low-quality content, pushing down genuine conversations and degrading community quality.', 'Moderators and community members of r/SaaS are overwhelmed by a constant influx of promotional content, spam, ads, and automated campaigns from SaaS products designed for advertising and promotional outreach, which drowns out organic, relevant discussions and turns the subreddit into a marketplace-like space.', 'ai_analysis', NULL, 1, NULL, 'completed', '2026-12-05 09:53:55', '2026-12-05 09:53:55', 31, 'An increasing number of SaaS products are built specifically to automate promotional posts, comments, DMs, replies, and campaigns on Reddit and other platforms, prioritizing advertisers\' needs over community health, with little regard for the communities being bombarded.', NULL, 'Subreddit moderators, community managers, forum administrators, and platform trust-and-safety teams managing public discussion spaces.', '{\"post\":[\"Moderators and regular users have been suffering from constant influx of promotional content, spam, ads, and campaigns.\",\"Promotional content pushes down organic, relevant content and drives users away from common interests.\",\"An ever-increasing number of SaaS products are made specifically for promotional or advertising purposes, targeting users on Reddit and other public platforms using various levels of automation.\",\"Most are focused on the content creator\'s or advertiser\'s needs, with little or no regard for the communities being bombarded.\",\"The new rule bans promotion, recommendation, launch announcements, feedback requests, recruiting, or user acquisition for SaaS products made for advertising, promotional outreach, lead\\/opportunity detection, or ad\\/content generation.\",\"Violations may result in permanent ban and blacklisting of tool name and URL.\",\"Moderators aim to bring the sub back from a marketplace-like state to a healthier community with valuable content and engagement.\"],\"classification\":{\"supported_facts\":[\"r\\/SaaS moderators announced a new rule banning promotional or advertising SaaS content.\",\"Moderators state they have experienced a constant influx of promotional content, spam, ads, and campaigns.\",\"The rule covers SaaS tools that generate, suggest, schedule, detect opportunities, automate, or coordinate promotional posts, comments, DMs, replies, or campaigns.\",\"Violations may result in permanent bans and blacklisting of tool names and URLs.\",\"The post has 605 upvotes, a 0.97 upvote ratio, and 412 comments.\"],\"ai_interpretations\":[\"The core pain point is community degradation from automated promotional content, not a specific product feature request.\",\"Moderators are using policy and manual enforcement as their primary workaround.\",\"There may be an opportunity for automated moderation\\/detection tools, but this is inferred, not stated.\",\"The high engagement suggests community interest in the topic, but not necessarily demand for a paid product.\"],\"hypotheses_to_validate\":[\"Moderators and community managers would pay for automated detection and filtering of promotional\\/advertising SaaS content.\",\"Existing moderation tools are insufficient for detecting automated promotional campaigns at scale.\",\"Demand for such a tool extends beyond r\\/SaaS to other subreddits and public forums.\",\"Platforms are not already solving this problem natively in a way that satisfies moderators.\",\"Willingness to pay exists among moderators or platform trust-and-safety teams.\"]}}', 1),
(21, 22, 'The boring, manual, and repetitive work of submitting a product to 100–200 directories, including form filling and captchas, which founders hate doing themselves.', 'Founders find submitting their product to online directories tedious, time-consuming, and frustrating due to repetitive form filling and captchas, and they dislike doing it manually.', 'ai_analysis', NULL, 1, NULL, 'completed', '2026-12-06 06:29:58', '2026-12-06 06:29:58', 34, 'Directory submissions require many small, inconsistent forms and anti-bot checks, making the task low-value but necessary for SEO and referral traffic; founders lack time or patience for it.', NULL, 'Early-stage SaaS founders and indie hackers who want SEO backlinks and referral traffic but dislike repetitive manual directory submissions.', '{\"post\":[\"Author states they switched to a manual service called ListingSaaS that submits to 100 to 200 directories by hand.\",\"Author says founders hate the boring directory form filling and captchas.\",\"Author reports $1,172 in the first month after a year of $0 revenue on previous software products.\",\"Author says a customer from Whop found the post and became a paying customer twice without cold outreach.\",\"Author says early comments said directory submissions would not work.\",\"Author ran their own site through 200 directories and reports domain rating went from 0 to 32 with steady referral traffic.\",\"Post score is 78 with a 0.97 upvote ratio and 19 comments.\"],\"classification\":{\"supported_facts\":[\"The author offers a manual directory-submission service called ListingSaaS.\",\"The service involves submitting to 100 to 200 directories by hand.\",\"The author claims $1,172 in revenue in the first month of the service.\",\"The author claims a customer from Whop became a paying customer twice after seeing a Reddit post.\",\"The author claims their own domain rating went from 0 to 32 after submitting to 200 directories.\",\"The post received 78 upvotes, a 0.97 upvote ratio, and 19 comments.\"],\"ai_interpretations\":[\"Founders likely dislike repetitive form filling and captchas, making a done-for-you service attractive.\",\"Directory submissions are perceived by some founders as necessary for SEO or referral traffic but too tedious to do themselves.\",\"The author\'s success may indicate interest in productized manual services, but the sample is one post.\",\"Existing automated directory-submission tools may be unreliable or incomplete, but the post does not directly evidence this.\"],\"hypotheses_to_validate\":[\"There is sufficient willingness to pay for a directory-submission service or automation tool.\",\"Automating or partially automating directory submissions can be done reliably across many directory sites.\",\"Directory submissions produce measurable SEO or referral traffic benefits for most SaaS founders.\",\"Founders would prefer a SaaS tool over a manual service if it were reliable and affordable.\",\"The demand observed in this post is not limited to a one-time novelty or the author\'s personal audience.\"]}}', 1),
(22, 24, 'Difficulty converting software-building activity into a revenue-generating business, driven by idea-hopping and avoidance of validation/marketing/customer-finding work.', 'The author repeatedly starts and builds new software projects, spends days improving them, then abandons them for new ideas, and is not making meaningful money. They recognize the standard advice (validation, marketing, finding customers) but find executing it difficult, and question whether they are building a business or just enjoying building software.', 'ai_analysis', NULL, 1, NULL, 'completed', '2026-12-06 06:42:20', '2026-12-06 06:42:20', 35, 'The author enjoys building software more than doing business tasks; new ideas interrupt ongoing projects; they lack an execution process or discipline to validate and market before or during building. This is inferred from the post, not independently verified.', NULL, 'Solo software builders and indie hackers, especially in SaaS communities, who repeatedly start new projects and struggle to transition from building to selling.', '{\"post\":[\"Author states they have been building different projects for months.\",\"Author says every time they get a new idea they start building it.\",\"Author says they sometimes spend days improving something and then suddenly get another idea.\",\"Author asks whether they are building a business or just enjoying building software.\",\"Author acknowledges usual advice about validation, marketing and finding customers but says doing those things is a different story.\",\"Author asks if others have been through this and what people who started making money did differently.\",\"Author says they are exploring this as a business problem and are not selling anything.\"],\"classification\":{\"supported_facts\":[\"The author has been building multiple projects over months.\",\"The author frequently switches to new ideas and spends days improving projects before moving on.\",\"The author is not currently making meaningful money from these projects, based on the title and framing.\",\"The author finds executing validation, marketing, and customer-finding difficult despite knowing the advice.\",\"The author is asking the community for shared experiences and advice.\"],\"ai_interpretations\":[\"The core issue is a build-versus-sell imbalance and idea-hopping rather than a lack of technical skill.\",\"The author may be using building as a form of comfort or procrastination away from customer-facing work.\",\"A tool that enforces commitment and validation steps could address the described behavior, but this is an inference.\",\"The post suggests a possible audience of solo builders with similar execution gaps, but the size and willingness to pay are unknown.\"],\"hypotheses_to_validate\":[\"Other solo builders experience the same idea-hopping and validation-avoidance pattern at meaningful scale.\",\"Builders would pay for a tool or program that enforces project commitment and validation steps.\",\"The barrier is execution and accountability rather than lack of information or tools.\",\"A lightweight MVP with idea triage and validation checklists would be adopted and retained by this audience.\",\"Community comments (not provided) may contain additional pain points or feature requests that confirm or contradict these hypotheses.\"]}}', 1),
(23, 23, 'Uncertainty about how to validate that people will pay for a new web app idea before investing months of solo development effort, compounded by not knowing how to market it or how long customer acquisition takes.', 'The author is a solo developer who previously built a missed-call answering app that failed to gain customers and abandoned it. They are now tempted by social media hype to try again but lack a reliable method to validate demand, market a product, estimate time-to-customer, and assess whether solo SaaS can replace a full-time job.', 'ai_analysis', NULL, 1, NULL, 'completed', '2026-12-12 12:59:50', '2026-12-12 12:59:50', 36, 'The author has no repeatable validation or go-to-market process; their prior attempt produced zero customers, and they are relying on YouTube/TikTok inspiration rather than evidence of demand. They also lack benchmarks for customer acquisition timelines and realistic expectations for solo-founder income.', NULL, 'Solo developers and aspiring indie SaaS founders, particularly those influenced by social media content and without prior successful customer acquisition experience.', '{\"post\":[\"Author built an app that answers missed calls but got zero customers and left it\",\"Author says seeing YouTube and TikTok videos makes them want to try again with a new idea\",\"Author asks how to know if people will pay for it\",\"Author asks how to market it\",\"Author asks how long it takes to get customers\",\"Author asks whether it is really possible to quit their job doing this\",\"Post score is 7 with upvote ratio 0.82 and 19 comments\"],\"classification\":{\"supported_facts\":[\"The author previously built a missed-call answering app and got zero customers\",\"The author abandoned that app\",\"The author is considering trying again with a new idea\",\"The author explicitly asks about willingness to pay, marketing, customer acquisition time, and quitting their job\",\"The post received 7 upvotes, a 0.82 upvote ratio, and 19 comments\"],\"ai_interpretations\":[\"The author lacks a repeatable validation and go-to-market process\",\"The author\'s motivation is partly driven by social media content rather than observed demand\",\"The core pain is uncertainty about demand validation before building\",\"A validation-first toolkit could address the stated questions, but this is inferred\"],\"hypotheses_to_validate\":[\"Solo developers would pay for a guided pre-build validation tool\",\"Lack of validation knowledge is a widespread pain among indie SaaS founders\",\"A lightweight landing-page and pre-sale workflow would be adopted by this audience\",\"Customer acquisition timeline benchmarks would be valued enough to drive subscriptions\",\"Existing validation tools leave a meaningful gap for solo developers\"]}}', 1);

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
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `description`, `created_at`, `updated_at`) VALUES
(1, 'View dashboard', 'dashboard.view', 'Dashboard', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(2, 'View posts', 'posts.view', 'Posts', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(3, 'Analyze posts', 'posts.analyze', 'Posts', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(4, 'Delete posts', 'posts.delete', 'Posts', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(5, 'View pain points', 'pain_points.view', 'Pain Points', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(6, 'View business ideas', 'business_ideas.view', 'Business Ideas', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(7, 'View subreddits', 'subreddits.view', 'Subreddits', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(8, 'Manage subreddits', 'subreddits.manage', 'Subreddits', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(9, 'Delete subreddits', 'subreddits.delete', 'Subreddits', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(10, 'View imports', 'imports.view', 'Imports', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(11, 'Run imports', 'imports.run', 'Imports', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(12, 'View AI analyses', 'ai_analysis.view', 'AI Analysis', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(13, 'View collection logs', 'collection_logs.view', 'Collection Logs', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(14, 'View users', 'users.view', 'Users', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(15, 'Change member account status', 'users.status', 'Users', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(16, 'Manage administrator accounts', 'admins.manage', 'Users', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(17, 'View roles', 'roles.view', 'Roles', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(18, 'Manage roles and permissions', 'roles.manage', 'Roles', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(19, 'View packages', 'packages.view', 'Packages', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(20, 'Manage packages', 'packages.manage', 'Packages', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(21, 'Change package status', 'packages.status', 'Packages', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(22, 'View subscriptions', 'subscriptions.view', 'Subscriptions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(23, 'Approve subscriptions', 'subscriptions.approve', 'Subscriptions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(24, 'Reject subscriptions', 'subscriptions.reject', 'Subscriptions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(25, 'Cancel subscriptions', 'subscriptions.cancel', 'Subscriptions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(26, 'Renew subscriptions', 'subscriptions.renew', 'Subscriptions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(27, 'Expire subscriptions', 'subscriptions.expire', 'Subscriptions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(28, 'View account deletion requests', 'account_deletions.view', 'Account Deletions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(29, 'Approve account deletion requests', 'account_deletions.approve', 'Account Deletions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(30, 'Reject account deletion requests', 'account_deletions.reject', 'Account Deletions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(31, 'Execute account deletion requests', 'account_deletions.execute', 'Account Deletions', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(32, 'View settings', 'settings.view', 'Settings', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(33, 'Update settings', 'settings.update', 'Settings', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(34, 'Reveal AI API key', 'settings.reveal_api_key', 'Settings', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(35, 'View system status', 'system_status.view', 'System', NULL, '2026-12-08 16:46:25', '2026-12-08 16:46:25');

-- --------------------------------------------------------

--
-- Table structure for table `permission_role`
--

CREATE TABLE `permission_role` (
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission_role`
--

INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(1, 19),
(1, 20),
(1, 21),
(1, 22),
(1, 23),
(1, 24),
(1, 25),
(1, 26),
(1, 27),
(1, 28),
(1, 29),
(1, 30),
(1, 31),
(1, 32),
(1, 33),
(1, 34),
(1, 35),
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(2, 5),
(2, 6),
(2, 7),
(2, 8),
(2, 9),
(2, 10),
(2, 11),
(2, 12),
(2, 13),
(2, 35);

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
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Super Administrator', 'super-admin', 'Protected role with unrestricted administrative access.', 1, 0, '2026-12-08 16:46:25', '2026-12-08 16:46:25'),
(2, 'System Administrator', 'system-admin', 'Protected operational role with explicitly approved system permissions.', 1, 1, '2026-12-08 16:46:25', '2026-12-08 16:46:25');

-- --------------------------------------------------------

--
-- Table structure for table `role_user`
--

CREATE TABLE `role_user` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_user`
--

INSERT INTO `role_user` (`user_id`, `role_id`, `assigned_by`, `assigned_at`) VALUES
(1, 1, NULL, '2026-12-08 16:46:25');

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
('12hRAH3Lrqc60Isvw8vV9UeyV48gb2aRWkYMb9JA', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiSXI1aGZzUzNtTkxuMGtkUHptWDdBMlFFdG1sUjgwSllDbUFxU1phZSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzY6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9zZXR0aW5ncyI7czo1OiJyb3V0ZSI7czoyMDoiYWRtaW4uc2V0dGluZ3MuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI1YWRkNGY2ZjM2NTY1ODRlM2NhYmQ4YmQyZWE2YjM2YjhhYmNmOWZkNGE3NGJkNzEwZmUzYmRlNTljMDNiN2M1Ijt9', 1797073095),
('6wFnh1NrCwwNL2vgksejmUPOFe817QBRsxifUs24', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiNFZTeGVRT3hYcExza1hpN2NOV0tqVTNIRFN4UUsyS21uaE1UN1h6SiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1797063223),
('Z8Ev1VvyUzabSRiRVfeEI2uyZeMM7YazPck2JtGk', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoicm8zWXdMOHFBa1hBZVJxTm1aemN2TDlYdndWdjlPanV3SWo5SDM2eSI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQzOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWRtaW4vY29tbXVuaXR5LXBvc3RzIjtzOjU6InJvdXRlIjtzOjI0OiJhZG1pbi5yZWRkaXQtcG9zdHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI1YWRkNGY2ZjM2NTY1ODRlM2NhYmQ4YmQyZWE2YjM2YjhhYmNmOWZkNGE3NGJkNzEwZmUzYmRlNTljMDNiN2M1Ijt9', 1797080394),
('zbAjzmtB7u5efqf5KOSXwkoIAiOmNpSvtxs5OL5N', NULL, '192.168.1.102', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9711', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVXhrNlNnT2FHa0NJaFBkSktJNWgxV1ZoOXJRbHBwbHVXZWFCaGY3eCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjU6Imh0dHA6Ly8xOTIuMTY4LjEuMTAyOjgwMDAiO3M6NToicm91dGUiO3M6NDoiaG9tZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1797067442);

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
  `package_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`package_snapshot`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `payment_provider` varchar(32) NOT NULL DEFAULT 'manual',
  `provider_environment` varchar(16) DEFAULT NULL,
  `provider_subscription_id` varchar(64) DEFAULT NULL,
  `provider_price_id` varchar(64) DEFAULT NULL,
  `provider_status` varchar(32) DEFAULT NULL,
  `current_period_start` timestamp NULL DEFAULT NULL,
  `current_period_end` timestamp NULL DEFAULT NULL,
  `next_billed_at` timestamp NULL DEFAULT NULL,
  `cancel_at_period_end` tinyint(1) NOT NULL DEFAULT 0,
  `scheduled_change_at` timestamp NULL DEFAULT NULL,
  `last_provider_event_at` timestamp NULL DEFAULT NULL,
  `last_synced_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `user_id`, `package_id`, `status`, `starts_at`, `expires_at`, `activated_at`, `activated_by`, `admin_note`, `package_snapshot`, `created_at`, `updated_at`, `payment_provider`, `provider_environment`, `provider_subscription_id`, `provider_price_id`, `provider_status`, `current_period_start`, `current_period_end`, `next_billed_at`, `cancel_at_period_end`, `scheduled_change_at`, `last_provider_event_at`, `last_synced_at`) VALUES
(2, 25, 1, 'pending', NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-11 16:28:10', '2026-12-11 16:28:10', 'manual', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `subscription_checkouts`
--

CREATE TABLE `subscription_checkouts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `subscription_package_id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(32) NOT NULL,
  `environment` varchar(16) NOT NULL,
  `provider_transaction_id` varchar(64) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'pending',
  `package_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`package_snapshot`)),
  `expires_at` timestamp NULL DEFAULT NULL,
  `subscription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `provider_product_id` varchar(64) DEFAULT NULL,
  `provider_price_id` varchar(64) DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT NULL,
  `currency` char(3) DEFAULT NULL,
  `checkout_url` text DEFAULT NULL,
  `failure_reason` varchar(255) DEFAULT NULL,
  `payment_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payment_details`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_notifications`
--

CREATE TABLE `subscription_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `notification_type` varchar(30) NOT NULL,
  `expiry_date` datetime NOT NULL,
  `claim_token` varchar(40) DEFAULT NULL,
  `claimed_at` timestamp NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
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
(1, 'Starter', 'starter', 29.00, 'monthly', 30, 'Monthly access to the Unique Biz Idea research workspace.', '[\"Access to the platform.\",\"Community Opportunity Discovery.\",\"AI Pain Point Analysis.\",\"Business Opportunity Reports.\",\"Standard Dashboard Access.\"]', 0, NULL, 1, 1, '2026-12-05 03:46:22', '2026-12-09 16:19:40'),
(2, 'Lifetime', 'lifetime', 99.00, 'one_time', NULL, 'One-time payment for lifetime access to Unique Biz Idea.', '[\"Lifetime platform access.\",\"Community Opportunity Discovery.\",\"AI Pain Point Analysis.\",\"Business Opportunity Reports.\",\"Standard Dashboard Access.\"]', 1, 'Best value', 1, 2, '2026-12-05 03:46:22', '2026-12-09 16:19:40');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_package_prices`
--

CREATE TABLE `subscription_package_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_package_id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(32) NOT NULL,
  `environment` varchar(16) NOT NULL,
  `product_id` varchar(64) NOT NULL,
  `price_id` varchar(64) NOT NULL,
  `billing_type` varchar(20) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_package_prices`
--

INSERT INTO `subscription_package_prices` (`id`, `subscription_package_id`, `provider`, `environment`, `product_id`, `price_id`, `billing_type`, `currency`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'paddle', 'sandbox', 'pro_01m9f6tnaegp8nmvytd2pp7159', 'pri_01m9f6yc2xaj0k3btdqm41gg6a', 'monthly', 'USD', 1, '2026-12-12 10:33:28', '2026-12-12 10:33:28'),
(2, 2, 'paddle', 'sandbox', 'pro_01m9f6zcb6qzgcf3srw38wxn8r', 'pri_01m9f71z831hj2e8vrwz8knpyz', 'one_time', 'USD', 1, '2026-12-12 10:33:28', '2026-12-12 10:33:28');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_payments`
--

CREATE TABLE `subscription_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `provider` varchar(32) NOT NULL,
  `environment` varchar(16) NOT NULL,
  `provider_transaction_id` varchar(64) NOT NULL,
  `provider_subscription_id` varchar(64) DEFAULT NULL,
  `kind` varchar(32) NOT NULL,
  `status` varchar(32) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `paid_at` timestamp NULL DEFAULT NULL,
  `receipt_url` varchar(2048) DEFAULT NULL,
  `invoice_number` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `pending_email` varchar(255) DEFAULT NULL,
  `pending_email_token` varchar(64) DEFAULT NULL,
  `pending_email_expires_at` timestamp NULL DEFAULT NULL,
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

INSERT INTO `users` (`id`, `name`, `email`, `pending_email`, `pending_email_token`, `pending_email_expires_at`, `email_verified_at`, `password`, `is_admin`, `usertype`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'infouniquebizidea@gmail.com', NULL, NULL, NULL, '2026-11-23 04:04:55', '$2y$12$v2CXEFsc8I5gJKK/YMZJnumov1P7rdcu2hbTQjcP4qW2oGlYEK.Ma', 1, 'Administrator', 1, NULL, '2026-11-23 04:04:55', '2026-11-23 04:04:55'),
(25, 'rakib khan', 'firstmikebension@gmail.com', NULL, NULL, NULL, '2026-12-11 16:22:42', '$2y$12$8Xg4N5fHknwgzM3QMYs6YO3vuFKS9Iw2Yw5Dtq45s3sC0EJfAY0Rm', 0, 'User', 1, NULL, '2026-12-11 16:22:06', '2026-12-11 16:22:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_deletion_requests`
--
ALTER TABLE `account_deletion_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `account_deletion_requests_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `account_deletion_requests_user_id_status_index` (`user_id`,`status`),
  ADD KEY `account_deletion_requests_status_created_at_index` (`status`,`created_at`);

--
-- Indexes for table `admin_audit_logs`
--
ALTER TABLE `admin_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_audit_logs_actor_id_foreign` (`actor_id`),
  ADD KEY `admin_audit_logs_action_index` (`action`),
  ADD KEY `admin_audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  ADD KEY `admin_audit_logs_created_at_index` (`created_at`);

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
-- Indexes for table `billing_customers`
--
ALTER TABLE `billing_customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `billing_customers_provider_customer_unique` (`provider`,`environment`,`provider_customer_id`),
  ADD UNIQUE KEY `billing_customers_user_provider_environment_unique` (`user_id`,`provider`,`environment`);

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
-- Indexes for table `member_data_exports`
--
ALTER TABLE `member_data_exports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_data_exports_user_id_status_index` (`user_id`,`status`),
  ADD KEY `member_data_exports_status_expires_at_index` (`status`,`expires_at`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `paddle_adjustments`
--
ALTER TABLE `paddle_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `adjustments_provider_adjustment_unique` (`provider`,`environment`,`provider_adjustment_id`),
  ADD KEY `adjustments_payment_occurred_index` (`subscription_payment_id`,`occurred_at`);

--
-- Indexes for table `paddle_webhook_events`
--
ALTER TABLE `paddle_webhook_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `paddle_webhook_events_provider_event_id_unique` (`provider_event_id`),
  ADD KEY `webhook_events_status_attempt_index` (`status`,`next_attempt_at`),
  ADD KEY `webhook_events_type_index` (`event_type`);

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
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_slug_unique` (`slug`),
  ADD KEY `permissions_module_index` (`module`);

--
-- Indexes for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD UNIQUE KEY `permission_role_role_id_permission_id_unique` (`role_id`,`permission_id`),
  ADD KEY `permission_role_permission_id_foreign` (`permission_id`);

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
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_slug_unique` (`slug`);

--
-- Indexes for table `role_user`
--
ALTER TABLE `role_user`
  ADD UNIQUE KEY `role_user_user_id_role_id_unique` (`user_id`,`role_id`),
  ADD KEY `role_user_role_id_foreign` (`role_id`),
  ADD KEY `role_user_assigned_by_foreign` (`assigned_by`);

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
  ADD UNIQUE KEY `subscriptions_provider_subscription_id_unique` (`provider_subscription_id`),
  ADD KEY `subscriptions_package_id_foreign` (`package_id`),
  ADD KEY `subscriptions_activated_by_foreign` (`activated_by`),
  ADD KEY `subscriptions_user_id_status_index` (`user_id`,`status`),
  ADD KEY `subscriptions_status_expires_at_index` (`status`,`expires_at`),
  ADD KEY `subscriptions_provider_status_index` (`payment_provider`,`provider_status`),
  ADD KEY `subscriptions_provider_period_end_index` (`payment_provider`,`current_period_end`);

--
-- Indexes for table `subscription_checkouts`
--
ALTER TABLE `subscription_checkouts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `checkouts_provider_transaction_unique` (`provider`,`environment`,`provider_transaction_id`),
  ADD UNIQUE KEY `subscription_checkouts_idempotency_key_unique` (`idempotency_key`),
  ADD UNIQUE KEY `checkouts_subscription_unique` (`subscription_id`),
  ADD KEY `subscription_checkouts_subscription_package_id_foreign` (`subscription_package_id`),
  ADD KEY `subscription_checkouts_subscription_id_foreign` (`subscription_id`),
  ADD KEY `checkouts_user_status_index` (`user_id`,`status`);

--
-- Indexes for table `subscription_notifications`
--
ALTER TABLE `subscription_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_notifications_unique` (`subscription_id`,`notification_type`,`expiry_date`);

--
-- Indexes for table `subscription_packages`
--
ALTER TABLE `subscription_packages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_packages_slug_unique` (`slug`),
  ADD KEY `subscription_packages_is_active_sort_order_index` (`is_active`,`sort_order`);

--
-- Indexes for table `subscription_package_prices`
--
ALTER TABLE `subscription_package_prices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `package_prices_provider_price_unique` (`provider`,`environment`,`price_id`),
  ADD KEY `package_prices_package_environment_active_index` (`subscription_package_id`,`environment`,`is_active`);

--
-- Indexes for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payments_provider_transaction_unique` (`provider`,`environment`,`provider_transaction_id`),
  ADD KEY `payments_subscription_paid_index` (`subscription_id`,`paid_at`),
  ADD KEY `payments_provider_status_paid_index` (`provider`,`status`,`paid_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_pending_email_unique` (`pending_email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `account_deletion_requests`
--
ALTER TABLE `account_deletion_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin_audit_logs`
--
ALTER TABLE `admin_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `ai_provider_configs`
--
ALTER TABLE `ai_provider_configs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `billing_customers`
--
ALTER TABLE `billing_customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `business_ideas`
--
ALTER TABLE `business_ideas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
-- AUTO_INCREMENT for table `member_data_exports`
--
ALTER TABLE `member_data_exports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `paddle_adjustments`
--
ALTER TABLE `paddle_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `paddle_webhook_events`
--
ALTER TABLE `paddle_webhook_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pain_points`
--
ALTER TABLE `pain_points`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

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
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `subscription_checkouts`
--
ALTER TABLE `subscription_checkouts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_notifications`
--
ALTER TABLE `subscription_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_packages`
--
ALTER TABLE `subscription_packages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `subscription_package_prices`
--
ALTER TABLE `subscription_package_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_deletion_requests`
--
ALTER TABLE `account_deletion_requests`
  ADD CONSTRAINT `account_deletion_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `account_deletion_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `admin_audit_logs`
--
ALTER TABLE `admin_audit_logs`
  ADD CONSTRAINT `admin_audit_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  ADD CONSTRAINT `ai_analyses_reddit_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `reddit_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `billing_customers`
--
ALTER TABLE `billing_customers`
  ADD CONSTRAINT `billing_customers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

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
-- Constraints for table `member_data_exports`
--
ALTER TABLE `member_data_exports`
  ADD CONSTRAINT `member_data_exports_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `paddle_adjustments`
--
ALTER TABLE `paddle_adjustments`
  ADD CONSTRAINT `paddle_adjustments_subscription_payment_id_foreign` FOREIGN KEY (`subscription_payment_id`) REFERENCES `subscription_payments` (`id`);

--
-- Constraints for table `pain_points`
--
ALTER TABLE `pain_points`
  ADD CONSTRAINT `pain_points_ai_analysis_id_foreign` FOREIGN KEY (`ai_analysis_id`) REFERENCES `ai_analyses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pain_points_reddit_post_id_foreign` FOREIGN KEY (`source_post_id`) REFERENCES `reddit_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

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
-- Constraints for table `role_user`
--
ALTER TABLE `role_user`
  ADD CONSTRAINT `role_user_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_activated_by_foreign` FOREIGN KEY (`activated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscriptions_package_id_foreign` FOREIGN KEY (`package_id`) REFERENCES `subscription_packages` (`id`),
  ADD CONSTRAINT `subscriptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_checkouts`
--
ALTER TABLE `subscription_checkouts`
  ADD CONSTRAINT `subscription_checkouts_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_checkouts_subscription_package_id_foreign` FOREIGN KEY (`subscription_package_id`) REFERENCES `subscription_packages` (`id`),
  ADD CONSTRAINT `subscription_checkouts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_notifications`
--
ALTER TABLE `subscription_notifications`
  ADD CONSTRAINT `subscription_notifications_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_package_prices`
--
ALTER TABLE `subscription_package_prices`
  ADD CONSTRAINT `subscription_package_prices_subscription_package_id_foreign` FOREIGN KEY (`subscription_package_id`) REFERENCES `subscription_packages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD CONSTRAINT `subscription_payments_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
