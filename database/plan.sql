CREATE TABLE IF NOT EXISTS `plans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `plan_key` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `best_for` VARCHAR(255) NOT NULL DEFAULT '',
  `description` TEXT NOT NULL,
  `price` VARCHAR(60) NOT NULL,
  `billing` VARCHAR(60) NOT NULL,
  `monthly` VARCHAR(60) NOT NULL DEFAULT '',
  `delivery` VARCHAR(80) NOT NULL DEFAULT 'Scoped on a call',
  `tokens_label` VARCHAR(80) NOT NULL DEFAULT 'Project: No tokens',
  `features_json` TEXT NOT NULL,
  `popular` TINYINT(1) NOT NULL DEFAULT 0,
  `buyable` TINYINT(1) NOT NULL DEFAULT 1,
  `cta_label` VARCHAR(60) NOT NULL DEFAULT 'Choose Plan',
  `is_agent` TINYINT(1) NOT NULL DEFAULT 0,
  `token_limit` INT NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `plans` (`plan_key`, `name`, `best_for`, `description`, `price`, `billing`, `monthly`, `delivery`, `tokens_label`, `features_json`, `popular`, `buyable`, `cta_label`, `is_agent`, `token_limit`, `sort_order`) VALUES
('starter', 'Starter', 'One-off fixes, landing pages and small scripts', 'Fast, on-demand custom scripts, bug fixes, landing pages, or small feature builds tailored to your request.', 'RM 800', 'per project', '', '3-5 working days', 'Project: No tokens', '["Custom web pages, scripts & automation helpers","API integrations, form handlers & UI fixes","Clean, documented source code delivered fast","2 revision rounds until it works as needed"]', 0, 1, 'Choose Starter', 0, 0, 1),
('plus', 'Plus', 'Answering WhatsApp customers 24/7 or extracting invoices', 'A production-ready AI agent for Customer Support (24/7 WhatsApp/Web), Invoice & Document Extraction, or Sales Follow-up.', 'RM 1,500', 'one-time setup', '', 'About 2 weeks', '1,000 tokens / month', '["1 dedicated agent (Support, Invoice or Sales)","Claude, Gemini & GPT routing per task","WhatsApp, Email, CRM or Sheet integration","30 days of post-launch tuning included"]', 0, 1, 'Choose Plus', 1, 1000, 2),
('premium', 'Premium', 'An assistant that knows your SOPs and automates 2 workflows', 'A ready-to-deploy AI solution that automates everyday business tasks, answers company-specific questions and improves operational efficiency.', 'RM 4,500', 'setup', '+ RM 600/month', '3-4 weeks', '5,000 tokens / month', '["AI trained on your company documents and SOPs","One personalised agent for a specific business function","Up to 2 automated business workflows","Claude, Gemini & GPT routing per task","Ongoing monitoring with a monthly performance report"]', 1, 1, 'Choose Premium', 1, 5000, 3),
('custom', 'Custom', 'Complex automation across several systems', 'Multi-agent workflows custom-engineered around your proprietary rules, internal databases, and APIs.', 'From RM 9,500', 'setup', '+ RM 1,200/month', 'Scoped on a call', '10,000 tokens / month', '["Multi-step autonomous agent orchestration","Custom ERP, SQL & internal API tool calls","Company documents, SOPs and databases connected for context-aware answers","Personalised AI memory"]', 0, 0, 'Book a call', 1, 10000, 4);
