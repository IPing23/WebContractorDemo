-- Local portfolio demo database. This creates a separate database and does not
-- drop or modify any other database.
CREATE DATABASE IF NOT EXISTS webcontractor_demo
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE webcontractor_demo;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS slieindex (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  overlay_text VARCHAR(255) NOT NULL DEFAULT '',
  small_text VARCHAR(255) NOT NULL DEFAULT '',
  description_text TEXT NOT NULL,
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects_page (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  page_title VARCHAR(255) NOT NULL DEFAULT 'PROJECTS',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  description TEXT NOT NULL,
  hero_small_text VARCHAR(255) NOT NULL DEFAULT '',
  display_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_details (
  project_id INT UNSIGNED NOT NULL,
  main_description LONGTEXT NOT NULL,
  concept_title VARCHAR(255) NOT NULL DEFAULT '',
  concept_description LONGTEXT NOT NULL,
  features_title VARCHAR(255) NOT NULL DEFAULT '',
  features_details LONGTEXT NOT NULL,
  video_url VARCHAR(1000) NOT NULL DEFAULT '',
  poster_path VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (project_id),
  CONSTRAINT fk_project_details_item
    FOREIGN KEY (project_id) REFERENCES projects_items (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_gallery_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  display_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_project_gallery_images_project_order (project_id, display_order),
  CONSTRAINT fk_project_gallery_images_item
    FOREIGN KEY (project_id) REFERENCES projects_items (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS homeindex (
  project_id INT UNSIGNED NOT NULL,
  main_description LONGTEXT NOT NULL,
  concept_title VARCHAR(255) NOT NULL DEFAULT '',
  concept_description LONGTEXT NOT NULL,
  features_title VARCHAR(255) NOT NULL DEFAULT '',
  features_details LONGTEXT NOT NULL,
  video_url VARCHAR(1000) NOT NULL DEFAULT '',
  poster_path VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (project_id),
  CONSTRAINT fk_homeindex_slide
    FOREIGN KEY (project_id) REFERENCES slieindex (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_gallery (
  gallery_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  grid_class VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (gallery_id),
  KEY idx_project_gallery_project (project_id),
  CONSTRAINT fk_project_gallery_slide
    FOREIGN KEY (project_id) REFERENCES slieindex (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title_part1 VARCHAR(255) NOT NULL DEFAULT '',
  title_part2 VARCHAR(255) NOT NULL DEFAULT '',
  publish_date DATETIME NOT NULL,
  location VARCHAR(255) NOT NULL DEFAULT '',
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  description LONGTEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_events_publish_date (publish_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_event_images_event_order (event_id, sort_order),
  CONSTRAINT fk_event_images_event
    FOREIGN KEY (event_id) REFERENCES events (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title_part1 VARCHAR(255) NOT NULL DEFAULT '',
  title_part2 VARCHAR(255) NOT NULL DEFAULT '',
  publish_date DATETIME NOT NULL,
  location VARCHAR(255) NOT NULL DEFAULT '',
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  description LONGTEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_news_publish_date (publish_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  news_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_news_images_news_order (news_id, sort_order),
  CONSTRAINT fk_news_images_news
    FOREIGN KEY (news_id) REFERENCES news (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS videos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  video_title VARCHAR(255) NOT NULL DEFAULT '',
  video_date DATETIME NOT NULL,
  video_mp4 VARCHAR(500) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_videos_date (video_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS page_hero (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  page_name VARCHAR(100) NOT NULL,
  hero_title VARCHAR(255) NOT NULL DEFAULT '',
  hero_image_path VARCHAR(500) NOT NULL DEFAULT '',
  content_title VARCHAR(255) NOT NULL DEFAULT '',
  content_paragraph LONGTEXT NOT NULL,
  button_text VARCHAR(255) NOT NULL DEFAULT '',
  button_link VARCHAR(1000) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_page_hero_name (page_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS page_gallery (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  page_name VARCHAR(100) NOT NULL,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  image_alt VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_page_gallery_name_order (page_name, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS about_page_content (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  header_image_path VARCHAR(500) NOT NULL DEFAULT '',
  header_alt_text VARCHAR(255) NOT NULL DEFAULT '',
  header_text_main VARCHAR(255) NOT NULL DEFAULT '',
  header_text_sub VARCHAR(255) NOT NULL DEFAULT '',
  main_content_html LONGTEXT NOT NULL,
  expertise_title VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS about_expertise_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  label VARCHAR(255) NOT NULL DEFAULT '',
  display_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_about_expertise_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_intro (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  content LONGTEXT NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_cta (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  label VARCHAR(255) NOT NULL DEFAULT '',
  link VARCHAR(1000) NOT NULL DEFAULT '',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_contact (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contact_name VARCHAR(255) NOT NULL DEFAULT '',
  address TEXT NOT NULL,
  phone VARCHAR(50) NOT NULL DEFAULT '',
  email VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_image (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  section_name VARCHAR(100) NOT NULL,
  file_path VARCHAR(500) NOT NULL DEFAULT '',
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_job_image_section (section_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_positions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_name VARCHAR(255) NOT NULL DEFAULT '',
  location VARCHAR(255) NOT NULL DEFAULT '',
  deadline DATE NOT NULL,
  available_positions VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  page_name VARCHAR(100) NOT NULL,
  title VARCHAR(255) NOT NULL DEFAULT '',
  image_path VARCHAR(500) NOT NULL DEFAULT '',
  image_alt VARCHAR(255) NOT NULL DEFAULT '',
  css_class VARCHAR(100) NOT NULL DEFAULT '',
  display_column INT NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_projects_page_order (page_name, display_column, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Synthetic content only; no production records or credentials are included.
INSERT IGNORE INTO slieindex
  (id, image_path, overlay_text, small_text, description_text, alt_text)
VALUES
  (1, 'img/Home4.png', 'Demo Project', 'Portfolio sample',
   'Sample project content for a local portfolio demo.', 'Demo project image');

INSERT IGNORE INTO projects_page (id, page_title)
VALUES (1, 'Projects');

INSERT IGNORE INTO projects_items
  (id, image_path, alt_text, description, hero_small_text, display_order)
VALUES
  (1, 'img/Home4.png', 'Demo project', 'Sample project for local demonstration.',
   'Portfolio sample', 1);

INSERT IGNORE INTO project_details
  (project_id, main_description, concept_title, concept_description,
   features_title, features_details, video_url, poster_path)
VALUES
  (1, 'Sample project details for a local portfolio demo.',
   'Concept', 'Replace this text with approved project information.',
   'Features', 'Demo feature details.', '', 'img/Rectangle_5.png');

INSERT IGNORE INTO project_gallery_images
  (id, project_id, image_path, alt_text, display_order)
VALUES
  (1, 1, 'img/Rectangle_5.png', 'Demo gallery image', 1);

INSERT IGNORE INTO homeindex
  (project_id, main_description, concept_title, concept_description,
   features_title, features_details, video_url, poster_path)
VALUES
  (1, 'Sample project content for the home page.',
   'Concept', 'Replace with approved demo content.',
   'Features', 'Demo feature details.', '', 'img/Rectangle_5.png');

INSERT IGNORE INTO project_gallery
  (gallery_id, project_id, image_path, alt_text, grid_class)
VALUES
  (1, 1, 'img/Rectangle_5.png', 'Demo project gallery image', '');

INSERT IGNORE INTO events
  (id, title_part1, title_part2, publish_date, location, image_path, description, sort_order)
VALUES
  (1, 'DEMO', 'Sample Event', '2026-01-01 09:00:00', 'Demo location',
   'img/Rectangle_5.png', 'Sample event content for local demonstration.', 1);

INSERT IGNORE INTO event_images
  (id, event_id, image_path, alt_text, sort_order)
VALUES
  (1, 1, 'img/Rectangle_5.png', 'Demo event gallery image', 1);

INSERT IGNORE INTO news
  (id, title_part1, title_part2, publish_date, location, image_path, description, sort_order)
VALUES
  (1, 'DEMO', 'Sample News', '2026-01-01 09:00:00', 'Demo location',
   'img/BG.NEW.png', 'Sample news content for local demonstration.', 1);

INSERT IGNORE INTO news_images
  (id, news_id, image_path, alt_text, sort_order)
VALUES
  (1, 1, 'img/Rectangle_5.png', 'Demo news gallery image', 1);

INSERT IGNORE INTO videos
  (id, video_title, video_date, video_mp4, sort_order)
VALUES
  (1, 'Demo video', '2026-01-01 09:00:00', 'video/videohome6.mp4', 1);

INSERT IGNORE INTO page_hero
  (id, page_name, hero_title, hero_image_path, content_title,
   content_paragraph, button_text, button_link)
VALUES
  (1, 'life_at_webcontractor', 'Life at WebContractor', 'img/life_at_webcontractor.png',
   'Demo content', 'Sample content for local demonstration.', 'Learn more', '#');

INSERT IGNORE INTO page_gallery
  (id, page_name, image_path, image_alt, sort_order)
VALUES
  (1, 'life_at_webcontractor', 'img/Rectangle_5.png', 'Demo gallery image', 1);

INSERT IGNORE INTO about_page_content
  (id, header_image_path, header_alt_text, header_text_main, header_text_sub,
   main_content_html, expertise_title)
VALUES
  (1, 'img/about-main.png', 'Demo about image', 'About Us', 'Demo profile',
   '<p>Sample profile content for a local portfolio demo.</p>', 'Expertise');

INSERT IGNORE INTO about_expertise_items
  (id, image_path, alt_text, label, display_order)
VALUES
  (1, 'img/Rectangle_5.png', 'Demo expertise image', 'Sample expertise', 1);

INSERT IGNORE INTO job_intro (id, content)
VALUES (1, 'Sample recruitment content for local demonstration.');

INSERT IGNORE INTO job_cta (id, label, link)
VALUES (1, 'Demo link', '#');

INSERT IGNORE INTO job_contact (id, contact_name, address, phone, email)
VALUES (1, 'Demo contact', 'Demo address', '0000000000', 'demo@example.test');

INSERT IGNORE INTO job_image (id, section_name, file_path, alt_text)
VALUES
  (1, 'header', 'img/about-main.png', 'Demo header image'),
  (2, 'contact-phone', 'img/Rectangle_5.png', 'Demo phone icon'),
  (3, 'contact-email', 'img/Rectangle_5.png', 'Demo email icon');

INSERT IGNORE INTO job_positions
  (id, position_name, location, deadline, available_positions)
VALUES
  (1, 'Demo position (sample only)', 'Demo location', '2099-12-31', '0');

INSERT IGNORE INTO projects
  (id, page_name, title, image_path, image_alt, css_class, display_column, sort_order)
VALUES
  (1, 'project_type', 'Demo project type', 'img/Home4.png',
   'Demo project type image', 'demo-project-type', 1, 1);

-- No default admin account is created. Add one locally with a password hash
-- before testing the admin login.
