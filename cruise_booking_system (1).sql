-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Ноя 18 2025 г., 08:54
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `cruise_booking_system`
--

-- --------------------------------------------------------

--
-- Структура таблицы `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `cruise_id` int(10) UNSIGNED NOT NULL,
  `cabin_id` int(10) UNSIGNED NOT NULL,
  `passengers_count` int(11) NOT NULL DEFAULT 1,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('new','confirmed','paid','cancelled') DEFAULT 'new',
  `special_requests` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `cruise_id`, `cabin_id`, `passengers_count`, `total_amount`, `status`, `special_requests`, `created_at`, `confirmed_at`, `paid_at`, `cancelled_at`) VALUES
(4, 7, 1, 1, 1, 180000.00, 'new', '', '2025-11-17 14:01:02', NULL, NULL, NULL),
(5, 6, 2, 10, 3, 660000.00, 'new', '', '2025-11-17 14:01:34', NULL, NULL, NULL),
(6, 8, 2, 15, 2, 220000.00, 'new', '', '2025-11-17 14:02:55', NULL, NULL, NULL),
(7, 8, 3, 24, 1, 130000.00, 'new', '', '2025-11-17 14:52:15', NULL, NULL, NULL),
(8, 6, 3, 17, 1, 260000.00, 'new', '', '2025-11-17 20:27:57', NULL, NULL, NULL);

--
-- Триггеры `bookings`
--
DELIMITER $$
CREATE TRIGGER `calculate_booking_total` BEFORE INSERT ON `bookings` FOR EACH ROW BEGIN
    DECLARE base_price DECIMAL(10,2);
    DECLARE multiplier DECIMAL(5,2);
    
    -- Получаем базовую цену круиза и множитель каюты
    SELECT c.base_price, cab.price_multiplier 
    INTO base_price, multiplier
    FROM cruises c
    JOIN cabins cab ON cab.id = NEW.cabin_id
    WHERE c.id = NEW.cruise_id;
    
    -- Рассчитываем общую сумму
    SET NEW.total_amount = base_price * multiplier * NEW.passengers_count;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_booking_dates` BEFORE UPDATE ON `bookings` FOR EACH ROW BEGIN
    -- Если статус меняется на 'confirmed'
    IF NEW.status = 'confirmed' AND OLD.status != 'confirmed' THEN
        SET NEW.confirmed_at = CURRENT_TIMESTAMP;
    END IF;
    
    -- Если статус меняется на 'paid'
    IF NEW.status = 'paid' AND OLD.status != 'paid' THEN
        SET NEW.paid_at = CURRENT_TIMESTAMP;
    END IF;
    
    -- Если статус меняется на 'cancelled'
    IF NEW.status = 'cancelled' AND OLD.status != 'cancelled' THEN
        SET NEW.cancelled_at = CURRENT_TIMESTAMP;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `cabins`
--

CREATE TABLE `cabins` (
  `id` int(10) UNSIGNED NOT NULL,
  `cruise_id` int(10) UNSIGNED NOT NULL,
  `cabin_type` enum('inside','oceanview','balcony','suite') NOT NULL,
  `cabin_number` varchar(10) NOT NULL,
  `deck_level` int(11) NOT NULL,
  `price_multiplier` decimal(5,2) NOT NULL DEFAULT 1.00,
  `amenities` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`amenities`)),
  `is_available` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deck` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `cabins`
--

INSERT INTO `cabins` (`id`, `cruise_id`, `cabin_type`, `cabin_number`, `deck_level`, `price_multiplier`, `amenities`, `is_available`, `created_at`, `updated_at`, `deck`) VALUES
(1, 1, 'suite', 'V101', 1, 2.00, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"джакузи\", \"балкон\"]', 0, '2025-11-17 09:15:25', '2025-11-17 14:01:02', 1),
(2, 1, 'suite', 'V102', 1, 2.00, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"джакузи\", \"балкон\"]', 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25', 1),
(3, 1, 'balcony', 'V103', 2, 1.67, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"балкон\"]', 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25', 1),
(4, 1, 'balcony', 'V104', 2, 1.67, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"балкон\"]', 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25', 1),
(5, 1, 'oceanview', 'V105', 3, 1.33, '[\"кондиционер\", \"сейф\", \"телевизор\", \"окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:23:45', 2),
(6, 1, 'oceanview', 'V106', 3, 1.33, '[\"кондиционер\", \"сейф\", \"телевизор\", \"окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:23:45', 2),
(7, 1, 'inside', 'V107', 4, 1.00, '[\"кондиционер\", \"сейф\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:23:45', 2),
(8, 1, 'inside', 'V108', 4, 1.00, '[\"кондиционер\", \"сейф\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:23:45', 2),
(9, 2, 'suite', 'B201', 1, 2.00, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"панорамные окна\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:16:19', 1),
(10, 2, 'suite', 'B202', 1, 2.00, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"панорамные окна\"]', 0, '2025-11-17 09:15:25', '2025-11-17 14:01:34', 1),
(11, 2, 'balcony', 'B203', 2, 1.67, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"большое окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:16:19', 1),
(12, 2, 'balcony', 'B204', 2, 1.67, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"большое окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:16:19', 1),
(13, 2, 'oceanview', 'B205', 3, 1.33, '[\"кондиционер\", \"сейф\", \"телевизор\", \"окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:16:19', 2),
(14, 2, 'oceanview', 'B206', 3, 1.33, '[\"кондиционер\", \"сейф\", \"телевизор\", \"окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:16:19', 2),
(15, 2, 'inside', 'B207', 4, 1.00, '[\"кондиционер\", \"сейф\"]', 0, '2025-11-17 09:15:25', '2025-11-17 14:02:55', 2),
(16, 2, 'inside', 'B208', 4, 1.00, '[\"кондиционер\", \"сейф\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:16:19', 2),
(17, 3, 'suite', 'S301', 1, 2.00, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"сауна\", \"балкон\"]', 0, '2025-11-17 09:15:25', '2025-11-17 20:27:57', 1),
(18, 3, 'suite', 'S302', 1, 2.00, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"сауна\", \"балкон\"]', 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25', 1),
(19, 3, 'balcony', 'S303', 2, 1.67, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"балкон\"]', 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25', 1),
(20, 3, 'balcony', 'S304', 2, 1.67, '[\"кондиционер\", \"сейф\", \"холодильник\", \"телевизор\", \"балкон\"]', 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25', 1),
(21, 3, 'oceanview', 'S305', 3, 1.33, '[\"кондиционер\", \"сейф\", \"телевизор\", \"окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:17:41', 2),
(22, 3, 'oceanview', 'S306', 3, 1.33, '[\"кондиционер\", \"сейф\", \"телевизор\", \"окно\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:17:41', 2),
(23, 3, 'inside', 'S307', 4, 1.00, '[\"кондиционер\", \"сейф\"]', 1, '2025-11-17 09:15:25', '2025-11-17 13:17:41', 2),
(24, 3, 'inside', 'S308', 4, 1.00, '[\"кондиционер\", \"сейф\"]', 0, '2025-11-17 09:15:25', '2025-11-17 14:52:15', 2);

-- --------------------------------------------------------

--
-- Структура таблицы `cruises`
--

CREATE TABLE `cruises` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ship_name` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `base_price` decimal(10,2) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `cruises`
--

INSERT INTO `cruises` (`id`, `title`, `description`, `ship_name`, `start_date`, `end_date`, `base_price`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Волжское путешествие', 'Великолепное путешествие по великой русской реке Волге с посещением древних городов России', 'Волга-Премиум', '2024-05-15', '2024-05-25', 90000.00, 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25'),
(2, 'Байкальская легенда', 'Незабываемый круиз по самому глубокому озеру мира с уникальной природой и культурой', 'Байкал-Эксплорер', '2024-06-10', '2024-06-20', 110000.00, 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25'),
(3, 'Северная столица', 'Путешествие по северным морям России с посещением духовных центров и уникальных островов', 'Северное Сияние', '2024-07-05', '2024-07-15', 130000.00, 1, '2025-11-17 09:15:25', '2025-11-17 09:15:25');

-- --------------------------------------------------------

--
-- Структура таблицы `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('card','transfer','corporate') NOT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `transaction_reference` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `refunded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `cruise_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `is_approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `login` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(200) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('client','operator','admin') DEFAULT 'client',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `login`, `password_hash`, `full_name`, `phone`, `email`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'password', 'Администратор', '8(123)456-78-90', 'admin@cruise.com', 'admin', 1, '2025-11-15 13:20:00', '2025-11-17 12:04:14'),
(6, 'Wagner', '9FU-P7L-AhV-3wA', 'Пригожин Евгений Викторович', '89600557242', 'wagnerWEG.Prigozhin@simulteh.com', 'client', 1, '2025-11-17 12:33:50', '2025-11-17 12:33:50'),
(7, 'ZirfePs', 'ay3-CsF-nnK-GXn', 'Алиханов Ахмад Эльбрусович', '89625650712', 'I4asd@yandex.ru', 'client', 1, '2025-11-17 13:53:25', '2025-11-17 13:53:25'),
(8, 'ZXC.Okyn', '6zX-Ebk-FHR-jV5', 'Коовановский Фёдор Станиславович', '89110215200', 'zxcokyn@yandex.ru', 'client', 1, '2025-11-17 14:02:37', '2025-11-17 14:02:37');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_booking_cabin` (`cruise_id`,`cabin_id`),
  ADD KEY `cabin_id` (`cabin_id`),
  ADD KEY `idx_bookings_user` (`user_id`),
  ADD KEY `idx_bookings_status` (`status`);

--
-- Индексы таблицы `cabins`
--
ALTER TABLE `cabins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cabin_cruise` (`cruise_id`,`cabin_number`),
  ADD KEY `idx_cabins_cruise` (`cruise_id`),
  ADD KEY `idx_cabins_type` (`cabin_type`);

--
-- Индексы таблицы `cruises`
--
ALTER TABLE `cruises`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cruises_dates` (`start_date`,`end_date`);

--
-- Индексы таблицы `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_booking` (`booking_id`);

--
-- Индексы таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_cruise_review` (`user_id`,`cruise_id`),
  ADD KEY `idx_reviews_cruise` (`cruise_id`),
  ADD KEY `idx_reviews_rating` (`rating`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `login` (`login`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `cabins`
--
ALTER TABLE `cabins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT для таблицы `cruises`
--
ALTER TABLE `cruises`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`cruise_id`) REFERENCES `cruises` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`cabin_id`) REFERENCES `cabins` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `cabins`
--
ALTER TABLE `cabins`
  ADD CONSTRAINT `cabins_ibfk_1` FOREIGN KEY (`cruise_id`) REFERENCES `cruises` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`cruise_id`) REFERENCES `cruises` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
