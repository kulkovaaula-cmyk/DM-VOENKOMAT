-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Дек 08 2026 г., 08:22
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
-- База данных: `voencomat`
--

-- --------------------------------------------------------

--
-- Структура таблицы `applications`
--

CREATE TABLE `applications` (
  `id_application` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `change_type_id` int(11) NOT NULL,
  `new_data` text NOT NULL,
  `reason` text NOT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `status` enum('Ожидает','Подтверждено','Отклонено') NOT NULL DEFAULT 'Ожидает',
  `admin_comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `applications`
--

INSERT INTO `applications` (`id_application`, `user_id`, `change_type_id`, `new_data`, `reason`, `document_path`, `status`, `admin_comment`, `created_at`, `reviewed_at`) VALUES
(1, 2, 3, 'Военкомат Центрального района', 'Переезд в другой район', 'uploads/doc1.pdf', 'Подтверждено', 'Документы в порядке', '2026-12-07 09:14:16', '2026-12-07 09:14:16'),
(2, 3, 2, 'В', 'Изменение состояния здоровья', 'uploads/doc2.jpg', 'Отклонено', '', '2026-12-07 09:14:16', '2026-12-08 07:15:30'),
(3, 4, 3, 'полусить', 'пне', 'uploads/doc_1796714055_6b17ae4780d84.jpg', 'Ожидает', NULL, '2026-12-08 07:14:15', NULL),
(4, 4, 2, 'jh', 'kjhkj', 'uploads/doc_1796714071_6b17ae571715a.jpg', 'Отклонено', 'урод не подходит', '2026-12-08 07:14:31', '2026-12-08 07:16:21'),
(5, 4, 1, 'павпав', 'папа', 'uploads/doc_1796714237_6b17aefd838e5.jpg', 'Подтверждено', 'КРАСОТКА', '2026-12-08 07:17:17', '2026-12-08 07:18:44');

-- --------------------------------------------------------

--
-- Структура таблицы `change_types`
--

CREATE TABLE `change_types` (
  `id_type` int(11) NOT NULL,
  `type_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `change_types`
--

INSERT INTO `change_types` (`id_type`, `type_name`) VALUES
(1, 'Номер приписного'),
(2, 'Категория годности'),
(3, 'Военкомат'),
(4, 'Дата переосвидетельствования');

-- --------------------------------------------------------

--
-- Структура таблицы `military_data`
--

CREATE TABLE `military_data` (
  `id_data` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `prpisnoy_number` varchar(50) DEFAULT NULL,
  `voenkomat` varchar(255) DEFAULT NULL,
  `category` varchar(10) DEFAULT NULL,
  `reexam_date` date DEFAULT NULL,
  `status` enum('Ожидает','Подтверждено','Отклонено') DEFAULT 'Ожидает',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `military_data`
--

INSERT INTO `military_data` (`id_data`, `user_id`, `prpisnoy_number`, `voenkomat`, `category`, `reexam_date`, `status`, `updated_at`) VALUES
(1, 2, 'АБ-1234567', 'Военкомат Дзержинского района', 'А', '2027-06-15', 'Подтверждено', '2026-12-07 09:14:16'),
(2, 3, 'ВГ-7654321', 'Военкомат Люберецкого района', 'Б', '2027-09-20', 'Ожидает', '2026-12-07 09:14:16'),
(3, 4, 'павпав', NULL, NULL, NULL, 'Подтверждено', '2026-12-08 07:18:44');

-- --------------------------------------------------------

--
-- Структура таблицы `news`
--

CREATE TABLE `news` (
  `id_news` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `news`
--

INSERT INTO `news` (`id_news`, `title`, `content`, `published_at`, `is_active`) VALUES
(1, 'Изменение в порядке воинского учёта', 'С 1 января 2027 года вступают в силу новые правила постановки на учёт.', '2026-12-07 09:14:16', 1),
(2, 'График переосвидетельствования', 'Уважаемые студенты! Ознакомьтесь с графиком прохождения медкомиссии.', '2026-12-07 09:14:16', 1),
(3, 'Электронный документооборот', 'Теперь все заявки можно подавать через портал в электронном виде.', '2026-12-07 09:14:16', 1);

-- --------------------------------------------------------

--
-- Структура таблицы `reviews`
--

CREATE TABLE `reviews` (
  `id_review` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `reviews`
--

INSERT INTO `reviews` (`id_review`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(2, 4, 2, 'ОЧЕНЬ ХОРОШИЙ КОЛЛЕКТИВ', '2026-12-08 07:19:13');

-- --------------------------------------------------------

--
-- Структура таблицы `roles`
--

CREATE TABLE `roles` (
  `id_role` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `roles`
--

INSERT INTO `roles` (`id_role`, `role_name`) VALUES
(1, 'студент'),
(2, 'специалист по воинскому учёту');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `login` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fio` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id_user`, `login`, `password`, `fio`, `phone`, `email`, `role_id`, `created_at`) VALUES
(1, 'Admin', 'KorokNET', 'Иванова Мария Петровна', '8(495)551-12-34', 'admin@voencomat.ru', 2, '2026-12-07 09:14:16'),
(2, 'Student1', 'Student123', 'Петрова Анна Сергеевна', '8(925)123-45-67', 'student1@mail.ru', 1, '2026-12-07 09:14:16'),
(3, 'Student2', 'Student456', 'Смирнов Дмитрий Олегович', '8(916)987-65-43', 'student2@mail.ru', 1, '2026-12-07 09:14:16'),
(4, 'pepepe', '12345678', 'Кулькова Ульяна Андреевна', '8(797)727-93-57', 'kulkova08.ru@mail.ru', 1, '2026-12-08 07:07:09');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id_application`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `change_type_id` (`change_type_id`),
  ADD KEY `status` (`status`);

--
-- Индексы таблицы `change_types`
--
ALTER TABLE `change_types`
  ADD PRIMARY KEY (`id_type`);

--
-- Индексы таблицы `military_data`
--
ALTER TABLE `military_data`
  ADD PRIMARY KEY (`id_data`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Индексы таблицы `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id_news`);

--
-- Индексы таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id_review`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_role`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `login` (`login`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `applications`
--
ALTER TABLE `applications`
  MODIFY `id_application` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `change_types`
--
ALTER TABLE `change_types`
  MODIFY `id_type` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `military_data`
--
ALTER TABLE `military_data`
  MODIFY `id_data` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `news`
--
ALTER TABLE `news`
  MODIFY `id_news` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id_review` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `roles`
--
ALTER TABLE `roles`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`change_type_id`) REFERENCES `change_types` (`id_type`);

--
-- Ограничения внешнего ключа таблицы `military_data`
--
ALTER TABLE `military_data`
  ADD CONSTRAINT `military_data_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`);

--
-- Ограничения внешнего ключа таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`);

--
-- Ограничения внешнего ключа таблицы `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id_role`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
