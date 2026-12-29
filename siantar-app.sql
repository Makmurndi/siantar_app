-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 29 Des 2026 pada 07.05
-- Versi server: 10.11.20-MariaDB
-- Versi PHP: 8.6.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `siantar-app`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `banners`
--

CREATE TABLE `banners` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `placement` varchar(255) NOT NULL DEFAULT 'top',
  `target_url` varchar(255) DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `banners`
--

INSERT INTO `banners` (`id`, `title`, `image`, `placement`, `target_url`, `sort_order`, `is_active`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES
(2, NULL, 'banners/ly3sFnl7tgRE1IsYHnKh6se2C33ahiO0JVPe4uG6.jpg', 'top', NULL, 2, 1, NULL, NULL, '2026-12-28 17:38:31', '2026-12-28 17:43:09'),
(3, NULL, 'banners/JX9iwMXO0FNyKpsmKNlbIzzpc9c8BX3IqufQhGs0.jpg', 'top', NULL, 1, 1, NULL, NULL, '2026-12-28 17:42:58', '2026-12-28 17:42:58'),
(4, NULL, 'banners/SkWsiGlBjBblbtLCovST8XNg92T7fIKP93mio3qs.jpg', 'food', NULL, 1, 1, NULL, NULL, '2026-12-28 17:44:38', '2026-12-28 17:44:38'),
(5, NULL, 'banners/HHSQYqIN80iDWuNVbRqMWGJTFNEeaPmsazID6Wmy.jpg', 'top', NULL, 3, 1, NULL, NULL, '2026-12-28 17:46:46', '2026-12-28 17:46:46'),
(6, NULL, 'banners/RjyjKI5pOZ1X3ZT1PGC6v1xyzSiH10s9sGYCtHps.jpg', 'food', NULL, 2, 1, NULL, NULL, '2026-12-28 17:47:44', '2026-12-28 17:47:44');

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:2;', 1798520565),
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1798520565;', 1798520565),
('laravel-cache-fa35e192121eabf3dabf9f5ea6abdbcbc107ac3b', 'i:2;', 1798480061),
('laravel-cache-fa35e192121eabf3dabf9f5ea6abdbcbc107ac3b:timer', 'i:1798480061;', 1798480061);

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `driver_profiles`
--

CREATE TABLE `driver_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `license_number` varchar(255) DEFAULT NULL,
  `license_expires_at` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'offline',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `driver_profiles`
--

INSERT INTO `driver_profiles` (`id`, `user_id`, `license_number`, `license_expires_at`, `status`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 5, '1234-5678-9012', '2028-04-10', 'tersedia', 1, '2026-12-07 03:52:03', '2026-12-28 15:39:56'),
(2, 6, '2345-6789-0123', '2027-11-02', 'offline', 1, '2026-12-07 03:52:03', '2026-12-24 19:55:54'),
(3, 7, NULL, NULL, 'mengantar', 1, '2026-12-07 03:52:03', '2026-12-25 12:10:29'),
(4, 13, '2345-6789-0123', '2026-12-31', 'tersedia', 1, '2026-12-24 10:36:27', '2026-12-24 19:56:14');

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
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
-- Struktur dari tabel `food_categories`
--

CREATE TABLE `food_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `food_categories`
--

INSERT INTO `food_categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Makanan Berat', 'Nasi, mie, dan lauk', '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(2, 'Minuman', 'Minuman dingin dan hangat', '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(3, 'Camilan', 'Makanan ringan', '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(4, 'antar ', 'coba test', '2026-12-06 21:51:52', '2026-12-06 21:52:08');

-- --------------------------------------------------------

--
-- Struktur dari tabel `food_products`
--

CREATE TABLE `food_products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `merchant_id` bigint(20) UNSIGNED NOT NULL,
  `food_category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` int(10) UNSIGNED NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `food_products`
--

INSERT INTO `food_products` (`id`, `merchant_id`, `food_category_id`, `name`, `description`, `price`, `image`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Nasi Goreng', NULL, 15000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(2, 1, 1, 'Mie Goreng', NULL, 14000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(3, 1, 2, 'Es Teh', NULL, 4000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(4, 1, 2, 'Es Jeruk', NULL, 5000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(5, 2, 1, 'Ayam Geprek', NULL, 18000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(6, 2, 1, 'Ayam Geprek Keju', NULL, 22000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(7, 2, 1, 'Nasi Putih', NULL, 4000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(8, 2, 2, 'Es Teh', NULL, 4000, NULL, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(9, 3, 3, 'jenang', 'hello word', 30000, 'menu/JIJnqfU7iiQKGzslrtvkPua16LVVe8kvlwX6M8fy.jpg', 1, '2026-12-06 21:50:24', '2026-12-06 21:50:24'),
(10, 4, 1, 'menu test', 'uyifjg699078hjg@#$', 30000, 'menu/qCHQzK8LquAEPXFOevkBO9PyrofaWCo89UU4XiOX.jpg', 1, '2026-12-07 08:45:32', '2026-12-07 08:46:22'),
(11, 4, 3, 'mennu2test', 'rdftyuihuh567890v!@#$$', 46890, 'menu/qcZlOHIiYqRxVwYyYpEExZBzfMAOSJwrvft79CWm.jpg', 1, '2026-12-07 08:46:12', '2026-12-07 08:46:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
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
-- Struktur dari tabel `job_batches`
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
-- Struktur dari tabel `merchants`
--

CREATE TABLE `merchants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `owner_name` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `opens_at` time DEFAULT NULL,
  `closes_at` time DEFAULT NULL,
  `commission_percent` decimal(5,2) NOT NULL DEFAULT 10.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `merchants`
--

INSERT INTO `merchants` (`id`, `user_id`, `name`, `owner_name`, `phone`, `address`, `image`, `opens_at`, `closes_at`, `commission_percent`, `is_active`, `created_at`, `updated_at`, `latitude`, `longitude`, `cover_image`) VALUES
(1, NULL, 'Warung Bu Ani', 'Ani', '081200001111', 'Pasar Pamanukan, Subang', NULL, '07:00:00', '21:00:00', 10.00, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04', NULL, NULL, NULL),
(2, NULL, 'Ayam Geprek Mantap', 'Rudi', '081200002222', 'Jl. Raya Pamanukan No. 21', NULL, '10:00:00', '22:00:00', 12.50, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04', NULL, NULL, NULL),
(3, NULL, 'Dapoer Ngeboel', 'coba', '081227012479', 'pdgn', NULL, '07:00:00', '00:48:00', 4.00, 1, '2026-12-06 21:49:01', '2026-12-07 09:04:37', NULL, NULL, NULL),
(4, NULL, 'test', 'dfhu', '876556789876', 'fdihkjfoj', NULL, '02:44:00', '01:44:00', 10.00, 1, '2026-12-07 08:44:39', '2026-12-07 08:46:39', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `merchant_applications`
--

CREATE TABLE `merchant_applications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `store_name` varchar(255) NOT NULL,
  `owner_name` varchar(255) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` text NOT NULL,
  `description` text DEFAULT NULL,
  `opens_at` time DEFAULT NULL,
  `closes_at` time DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `menus` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`menus`)),
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_12_02_000001_buat_struktur_siantarfood', 1),
(5, '2026_12_07_034344_create_personal_access_tokens_table', 2),
(6, '2026_12_23_000001_create_ride_orders_table', 3),
(7, '2026_12_24_200815_create_ride_order_offers_table', 4),
(8, '2026_12_25_000001_create_ride_dispatch_settings_table', 5),
(9, '2026_12_25_000002_update_ride_dispatch_settings_unified_duration_and_toggle', 6),
(10, '2026_12_25_000003_allow_manual_ride_offer_retries', 7),
(11, '2026_12_25_081824_create_ride_tariffs_and_add_ride_order_tariff_snapshot', 8),
(12, '2026_12_25_170941_create_ride_driver_locations_table', 9),
(13, '2026_12_28_000001_add_merchant_image_and_create_banners_table', 10),
(14, '2026_12_28_230000_create_merchant_applications_table', 11),
(15, '2026_12_28_230001_add_merchant_owner_location_columns', 11),
(16, '2026_12_28_230002_add_delivery_coordinates_to_orders', 11);

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `merchant_id` bigint(20) UNSIGNED NOT NULL,
  `driver_profile_id` bigint(20) UNSIGNED DEFAULT NULL,
  `delivery_address` text NOT NULL,
  `distance_km` decimal(6,1) NOT NULL DEFAULT 1.0,
  `subtotal` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `delivery_fee` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'menunggu',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `delivery_latitude` decimal(10,7) DEFAULT NULL,
  `delivery_longitude` decimal(10,7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id`, `code`, `user_id`, `merchant_id`, `driver_profile_id`, `delivery_address`, `distance_km`, `subtotal`, `delivery_fee`, `total`, `status`, `notes`, `created_at`, `updated_at`, `delivery_latitude`, `delivery_longitude`) VALUES
(1, 'SA261201A1B2', 2, 1, 1, 'Jl. Merdeka No. 5, Subang', 6.0, 38000, 15000, 53000, 'selesai', NULL, '2026-12-01 04:20:00', '2026-12-01 05:05:00', NULL, NULL),
(2, 'SA261202C3D4', 3, 2, 2, 'Perum Griya Asri Blok B4', 12.0, 26000, 29000, 55000, 'diantar', NULL, '2026-12-02 03:05:00', '2026-12-02 03:30:00', NULL, NULL),
(3, 'SA261202E5F6', 4, 1, 4, 'Jl. Pelabuhan No. 10', 1.0, 14000, 5000, 19000, 'selesai', NULL, '2026-12-02 04:00:00', '2026-12-24 11:26:55', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `food_product_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `food_product_id`, `name`, `price`, `quantity`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Nasi Goreng', 15000, 2, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(2, 1, 3, 'Es Teh', 4000, 2, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(3, 2, 6, 'Ayam Geprek Keju', 22000, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(4, 2, 7, 'Nasi Putih', 4000, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(5, 3, 2, 'Mie Goreng', 14000, 1, '2026-12-07 03:52:04', '2026-12-07 03:52:04');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_status_histories`
--

CREATE TABLE `order_status_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `order_status_histories`
--

INSERT INTO `order_status_histories` (`id`, `order_id`, `status`, `note`, `created_at`) VALUES
(1, 1, 'menunggu', 'Pesanan dibuat', '2026-12-01 04:20:00'),
(2, 1, 'diproses', NULL, '2026-12-01 04:25:00'),
(3, 1, 'diantar', NULL, '2026-12-01 04:40:00'),
(4, 1, 'selesai', NULL, '2026-12-01 05:05:00'),
(5, 2, 'menunggu', 'Pesanan dibuat', '2026-12-02 03:05:00'),
(6, 2, 'diproses', NULL, '2026-12-02 03:12:00'),
(7, 2, 'diantar', NULL, '2026-12-02 03:30:00'),
(8, 3, 'menunggu', 'Pesanan dibuat', '2026-12-02 04:00:00'),
(9, 3, 'diproses', NULL, '2026-12-24 11:26:41'),
(10, 3, 'diantar', NULL, '2026-12-24 11:26:50'),
(11, 3, 'selesai', NULL, '2026-12-24 11:26:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `method` varchar(255) NOT NULL DEFAULT 'tunai',
  `amount` int(10) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'belum_bayar',
  `reference` varchar(255) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `method`, `amount`, `status`, `reference`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'tunai', 53000, 'lunas', NULL, '2026-12-01 11:55:00', '2026-12-07 03:52:04', '2026-12-07 03:52:04'),
(2, 2, 'tunai', 55000, 'lunas', 'QRIS-8841', '2026-12-02 10:10:00', '2026-12-07 03:52:04', '2026-12-07 09:05:28'),
(3, 3, 'tunai', 19000, 'lunas', NULL, '2026-12-24 18:26:55', '2026-12-07 03:52:04', '2026-12-24 11:26:55'),
(4, 1, 'qris', 53000, 'lunas', 'bjn', '2026-12-12 19:23:32', '2026-12-22 05:23:38', '2026-12-22 05:23:38');

-- --------------------------------------------------------

--
-- Struktur dari tabel `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '860803f2e3acc4eadad6f7d13b16171bf799463eafc8ca9e0336c5064e30a330', '[\"*\"]', NULL, NULL, '2026-12-24 10:36:47', '2026-12-24 10:36:47'),
(2, 'App\\Models\\User', 13, 'SiAntarFood Mobile', 'c80da6ff64606f6de09834886d8e0eedfbb0c1aab5feb36cb664b8aa952edc2a', '[\"*\"]', '2026-12-24 10:55:02', NULL, '2026-12-24 10:55:00', '2026-12-24 10:55:02'),
(3, 'App\\Models\\User', 13, 'SiAntarFood Mobile', '95c175331d7d30ec2eb953ddeb14d47389a760e19706d545e4caa88388e70d71', '[\"*\"]', '2026-12-24 11:26:55', NULL, '2026-12-24 11:25:59', '2026-12-24 11:26:55'),
(4, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '953646ebe38499a1e663f86b4c8ea3fd1a00e04d11f8c3611561d2e2d7f924c4', '[\"*\"]', '2026-12-24 11:38:51', NULL, '2026-12-24 11:38:05', '2026-12-24 11:38:51'),
(5, 'App\\Models\\User', 12, 'SiAntarFood Mobile', 'fcb641da61d3cb076655f46cb637768fbd5bdb15d78880bf339feeddd17ec4ac', '[\"*\"]', '2026-12-24 11:41:21', NULL, '2026-12-24 11:40:32', '2026-12-24 11:41:21'),
(8, 'App\\Models\\User', 13, 'SiAntarFood Mobile', '3e3568c068498ec04e57d9c83dec435221ffed1e0008e9eaa342e0ace3ba4ce7', '[\"*\"]', '2026-12-24 12:54:26', NULL, '2026-12-24 12:54:25', '2026-12-24 12:54:26'),
(9, 'App\\Models\\User', 13, 'SiAntarFood Mobile', '43dd20ff64f9f3d547e2c1132fe892eeb631d6b46c9e93b567db82dfe1960945', '[\"*\"]', '2026-12-24 19:56:44', NULL, '2026-12-24 14:09:44', '2026-12-24 19:56:44'),
(14, 'App\\Models\\User', 5, 'SiAntarFood Mobile', '308358586326683958c06bae7de7f660cbae6b74148ae03ed39a16d5bf3aa33c', '[\"*\"]', '2026-12-24 20:28:47', NULL, '2026-12-24 20:14:56', '2026-12-24 20:28:47'),
(15, 'App\\Models\\User', 5, 'SiAntarFood Mobile', 'f42b5378360ac3e87ce26ce69bff3c6a87a2a22391b0213ee2e88d9d62ab4a2a', '[\"*\"]', '2026-12-24 20:48:05', NULL, '2026-12-24 20:41:49', '2026-12-24 20:48:05'),
(17, 'App\\Models\\User', 5, 'SiAntarFood Mobile', 'e7bf5545e478979901fe411d9c7f6e4ac4e38a50992add6e207ba00181736dc0', '[\"*\"]', '2026-12-25 09:59:28', NULL, '2026-12-25 08:37:37', '2026-12-25 09:59:28'),
(18, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '002e353ff3fc61b4b9cb837ce3e4c99e66b9e85962e751e51fe30d55a2351952', '[\"*\"]', '2026-12-25 10:02:23', NULL, '2026-12-25 10:00:56', '2026-12-25 10:02:23'),
(21, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '1bd432621ab4fbab3342f20e9c898ccc0537596e2c94b897cc0fb9d3827a1f1b', '[\"*\"]', NULL, NULL, '2026-12-25 12:11:17', '2026-12-25 12:11:17'),
(24, 'App\\Models\\User', 12, 'SiAntarFood Mobile', 'aa2c89fbec7407f1d9d67d3cab0860c589b39c3302624304f78f7d2d3cc0ac68', '[\"*\"]', '2026-12-25 14:34:30', NULL, '2026-12-25 12:12:31', '2026-12-25 14:34:30'),
(26, 'App\\Models\\User', 12, 'mobile', '61e1cfea9fe326de2207bff912690437042013ae392b638c6bc47b6fd9b91278', '[\"*\"]', NULL, NULL, '2026-12-28 13:44:16', '2026-12-28 13:44:16'),
(27, 'App\\Models\\User', 12, 'mobile', '4425ddb28fd33a581342b4c1ab9d9555409094c680fae6170c831be57951cf54', '[\"*\"]', NULL, NULL, '2026-12-28 13:44:50', '2026-12-28 13:44:50'),
(28, 'App\\Models\\User', 12, 'mobile', 'c47300825bf670a99a163de29a743c8686b639b195225d9a7b90da2c42594127', '[\"*\"]', NULL, NULL, '2026-12-28 13:53:56', '2026-12-28 13:53:56'),
(29, 'App\\Models\\User', 12, 'mobile', '1dd3bc1d10b0efaa06a9780db9604db3be97d9fd473418c94719b88bae5ff2da', '[\"*\"]', '2026-12-28 13:58:35', NULL, '2026-12-28 13:55:10', '2026-12-28 13:58:35'),
(31, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '83dc2b8d41e9c75d2975c5451e402131dc6247cd9d5b2c0a0ad213c1cfdc3c09', '[\"*\"]', NULL, NULL, '2026-12-28 14:00:25', '2026-12-28 14:00:25'),
(32, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '07b5578747dec6e843433375d50884a95b92e859686734b5cca633b11323801c', '[\"*\"]', '2026-12-28 14:46:35', NULL, '2026-12-28 14:00:29', '2026-12-28 14:46:35'),
(33, 'App\\Models\\User', 12, 'Testing Dashboard Admin', '7ee1c0887811b23c45552494b8991e2f73ab1bf3c42acee0cfb1cd4ff9842a9c', '[\"*\"]', NULL, NULL, '2026-12-28 14:37:46', '2026-12-28 14:37:46'),
(34, 'App\\Models\\User', 14, 'Postman', 'c5f5fcfb6c02692c192ddc6e140ea2ce2aae8fbf997cb294e86c9c7632c065a4', '[\"*\"]', NULL, NULL, '2026-12-28 14:39:57', '2026-12-28 14:39:57'),
(35, 'App\\Models\\User', 14, 'SiAntarFood Mobile', '0b0b321c87b5b260c9b7819dd18f17dc8ab1f9c0702617a80eb96ac3528bf33a', '[\"*\"]', '2026-12-28 14:50:52', NULL, '2026-12-28 14:48:04', '2026-12-28 14:50:52'),
(36, 'App\\Models\\User', 14, 'SiAntarFood Mobile', '70883f1deb87a4bf0913ada194880e877612c6df43f0b4ffad960ba437f5d594', '[\"*\"]', '2026-12-28 14:56:34', NULL, '2026-12-28 14:53:08', '2026-12-28 14:56:34'),
(38, 'App\\Models\\User', 12, 'SiAntarFood Mobile', 'cd7b882f08b3a675499f0bc26cbbc2d4fbcaf5df9060abb06e0e9c365a3fcfc7', '[\"*\"]', '2026-12-28 15:08:34', NULL, '2026-12-28 15:08:33', '2026-12-28 15:08:34'),
(39, 'App\\Models\\User', 14, 'SiAntarFood Mobile', 'ffed9352bb500d9685135e208141b005c03946e8d1438f940f700c8c83f8dca3', '[\"*\"]', '2026-12-28 15:21:39', NULL, '2026-12-28 15:21:07', '2026-12-28 15:21:39'),
(40, 'App\\Models\\User', 14, 'SiAntarFood Mobile', '92de4a0aa12aeed2971737330803a6514621d5f200113a9cf1edff53e9d40eac', '[\"*\"]', '2026-12-28 15:26:40', NULL, '2026-12-28 15:26:21', '2026-12-28 15:26:40'),
(41, 'App\\Models\\User', 14, 'SiAntarFood Mobile', '0eafd71a47f8e63d332385e4624edb2efe468cb84ba8bc9d6382037424debaf2', '[\"*\"]', '2026-12-28 15:31:23', NULL, '2026-12-28 15:31:18', '2026-12-28 15:31:23'),
(44, 'App\\Models\\User', 5, 'SiAntarFood Mobile', 'ef913a1d3af266e3d769e98bde9868cfb001af10d6335dd59d0db2870bab2196', '[\"*\"]', '2026-12-28 16:03:29', NULL, '2026-12-28 15:39:34', '2026-12-28 16:03:29'),
(45, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '998534d83b32440a449739a528c16ace1852abdbcbf6f15eb2dbc3a6d4db4524', '[\"*\"]', '2026-12-28 16:22:17', NULL, '2026-12-28 16:04:46', '2026-12-28 16:22:17'),
(46, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '59d16b6353f9a60a512e0da1ca08ad3ea7800d80bfc494b7499f6730c1d3b821', '[\"*\"]', '2026-12-28 16:23:39', NULL, '2026-12-28 16:23:37', '2026-12-28 16:23:39'),
(47, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '4d2d9d55e40d12c1fb1ecccbb4ecb428bd9ae886597a6006b463b99ba3715a88', '[\"*\"]', '2026-12-28 16:31:09', NULL, '2026-12-28 16:31:00', '2026-12-28 16:31:09'),
(48, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '03aad14c19e3320ee3379ff6938e4433b5385515c68b60b7d22d9ea014ca3688', '[\"*\"]', '2026-12-28 16:46:52', NULL, '2026-12-28 16:46:45', '2026-12-28 16:46:52'),
(49, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '58dad7824d4b8876d24af82c28db28b77e888191a6994daf4658e4e0b7155713', '[\"*\"]', '2026-12-28 16:51:38', NULL, '2026-12-28 16:51:36', '2026-12-28 16:51:38'),
(51, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '6d7d987a44d8943156c0273f03d62e164afcad5ff8de4e2293b8c8a752d63c1c', '[\"*\"]', '2026-12-28 17:03:58', NULL, '2026-12-28 17:03:37', '2026-12-28 17:03:58'),
(52, 'App\\Models\\User', 12, 'SiAntarFood Mobile', 'b593e8c47b76355451a4c81a68913af522d6429467739e62ac37ce89f23da821', '[\"*\"]', '2026-12-28 17:08:28', NULL, '2026-12-28 17:08:27', '2026-12-28 17:08:28'),
(53, 'App\\Models\\User', 12, 'SiAntarFood Mobile', 'f154a5cc0489e183c606df268f784e777626ba161e8128e60c0c4b5ef1ab4c83', '[\"*\"]', '2026-12-28 17:16:22', NULL, '2026-12-28 17:11:57', '2026-12-28 17:16:22'),
(54, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '2469df841caae54a586dd53d383938287fc376dddd2416fef116940544c5c24e', '[\"*\"]', '2026-12-28 17:52:31', NULL, '2026-12-28 17:31:27', '2026-12-28 17:52:31'),
(55, 'App\\Models\\User', 12, 'SiAntarFood Mobile', '6b64800b7955ccaa196555da8a56d9c606ef293dd2209270ec2c36ea4033b80b', '[\"*\"]', '2026-12-29 04:49:29', NULL, '2026-12-29 04:48:35', '2026-12-29 04:49:29'),
(56, 'App\\Models\\User', 12, 'SiAntarFood Mobile', 'f5a6a5ed5b2ed03b9939cf511235fe722c09e2f554c926adab07cef22afca478', '[\"*\"]', '2026-12-29 04:52:51', NULL, '2026-12-29 04:50:34', '2026-12-29 04:52:51');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ratings`
--

CREATE TABLE `ratings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `driver_profile_id` bigint(20) UNSIGNED NOT NULL,
  `score` tinyint(3) UNSIGNED NOT NULL,
  `comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data untuk tabel `ratings`
--

INSERT INTO `ratings` (`id`, `order_id`, `user_id`, `driver_profile_id`, `score`, `comment`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, 5, 'Cepat dan ramah', '2026-12-01 05:30:00', '2026-12-01 05:30:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ride_dispatch_settings`
--

CREATE TABLE `ride_dispatch_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `auto_dispatch_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `offer_duration_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 2,
  `auto_dispatch_after_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 2,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ride_dispatch_settings`
--

INSERT INTO `ride_dispatch_settings` (`id`, `auto_dispatch_enabled`, `offer_duration_minutes`, `auto_dispatch_after_minutes`, `created_at`, `updated_at`) VALUES
(1, 1, 3, 1, '2026-12-24 13:43:59', '2026-12-24 22:51:57');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ride_driver_locations`
--

CREATE TABLE `ride_driver_locations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `driver_profile_id` bigint(20) UNSIGNED NOT NULL,
  `ride_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `accuracy` decimal(8,2) DEFAULT NULL,
  `recorded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ride_driver_locations`
--

INSERT INTO `ride_driver_locations` (`id`, `driver_profile_id`, `ride_order_id`, `latitude`, `longitude`, `accuracy`, `recorded_at`, `created_at`, `updated_at`) VALUES
(1, 3, 7, -7.4064670, 110.5158435, 132.00, '2026-12-28 14:00:11', '2026-12-28 13:59:44', '2026-12-28 14:00:11'),
(2, 1, 8, -7.4064770, 110.5158409, 125.00, '2026-12-28 15:39:50', '2026-12-28 15:39:40', '2026-12-28 15:39:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ride_orders`
--

CREATE TABLE `ride_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `driver_profile_id` bigint(20) UNSIGNED DEFAULT NULL,
  `service_type` varchar(20) NOT NULL,
  `pickup_address` text NOT NULL,
  `pickup_latitude` decimal(10,7) NOT NULL,
  `pickup_longitude` decimal(10,7) NOT NULL,
  `destination_address` text NOT NULL,
  `destination_latitude` decimal(10,7) NOT NULL,
  `destination_longitude` decimal(10,7) NOT NULL,
  `distance_km` decimal(7,2) NOT NULL,
  `fare` int(10) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'menunggu',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `ride_tariff_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tariff_name` varchar(255) DEFAULT NULL,
  `tariff_category` varchar(20) DEFAULT NULL,
  `rate_per_km` int(10) UNSIGNED DEFAULT NULL,
  `tariff_selected_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ride_orders`
--

INSERT INTO `ride_orders` (`id`, `code`, `user_id`, `driver_profile_id`, `service_type`, `pickup_address`, `pickup_latitude`, `pickup_longitude`, `destination_address`, `destination_latitude`, `destination_longitude`, `distance_km`, `fare`, `status`, `notes`, `created_at`, `updated_at`, `ride_tariff_id`, `tariff_name`, `tariff_category`, `rate_per_km`, `tariff_selected_at`) VALUES
(1, 'RIDE-AJ1TQKIW', 12, 1, 'motor', 'Nganggrung, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50736, Indonesia', -7.4064282, 110.5158732, 'Sruwen, Kabupaten Semarang, Jawa Tengah, 57352, Indonesia', -7.4263849, 110.5391812, 3.00, 9000, 'selesai', NULL, '2026-12-24 11:41:21', '2026-12-24 20:42:20', NULL, NULL, NULL, NULL, NULL),
(2, 'RIDE-N4PAURQX', 12, NULL, 'motor', 'Nganggrung, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50736, Indonesia', -7.4064282, 110.5158732, 'Perpustakaan SDITQ, Getasan - Patemon, Kaligandu, Butuh, Kabupaten Semarang, Jawa Tengah, 50736, Indonesia', -7.3968233, 110.5101041, 1.00, 5000, 'dibatalkan', NULL, '2026-12-24 12:53:17', '2026-12-24 23:03:04', NULL, NULL, NULL, NULL, NULL),
(3, 'RIDE-TEST-ZH4W5S', 12, NULL, 'motor', 'Lokasi Penjemputan Tes', -7.4064282, 110.5158732, 'Lokasi Tujuan Tes', -7.3968233, 110.5101041, 2.00, 7000, 'dibatalkan', NULL, '2026-12-24 13:31:54', '2026-12-24 23:01:36', NULL, NULL, NULL, NULL, NULL),
(4, 'RIDE-CTHQXL67', 12, NULL, 'motor', 'Nganggrung, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50736, Indonesia', -7.4064282, 110.5158732, 'Durensawit, Tengaran, Kabupaten Semarang, Jawa Tengah, 57352, Indonesia', -7.4194752, 110.5267938, 2.00, 7000, 'dibatalkan', NULL, '2026-12-24 20:00:16', '2026-12-24 23:01:34', NULL, NULL, NULL, NULL, NULL),
(5, 'RIDE-QV89B39U', 12, 1, 'motor', 'Nganggrung, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50736, Indonesia', -7.4064282, 110.5158732, 'rejosari, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50775, Indonesia', -7.4064920, 110.5241129, 1.00, 5000, 'selesai', NULL, '2026-12-24 20:11:55', '2026-12-24 20:15:42', NULL, NULL, NULL, NULL, NULL),
(6, 'RIDE-MBWSVG9D', 12, NULL, 'motor', 'Getasan - Patemon, Kaligandu, Butuh, Kabupaten Semarang, Jawa Tengah, 50736, Indonesia', -7.3995231, 110.5092833, 'rejosari, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50775, Indonesia', -7.4061560, 110.5159707, 1.00, 5000, 'dibatalkan', NULL, '2026-12-24 23:42:20', '2026-12-24 23:42:54', NULL, NULL, NULL, NULL, NULL),
(7, 'RIDE-5MHBV66D', 12, 3, 'motor', 'rejosari, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50775, Indonesia', -7.4062190, 110.5159460, 'Jl Raya Boyolali - Semarang, Gondang, Ampel, Boyolali, Jawa Tengah, 57352, Indonesia', -7.4537428, 110.5446425, 6.00, 36000, 'menuju_penjemputan', NULL, '2026-12-25 12:01:37', '2026-12-25 12:12:13', 1, 'Motor Reguler', 'reguler', 6000, '2026-12-25 12:01:37'),
(8, 'RIDE-FNXCXQAD', 12, 1, 'motor', 'Jalan Raya Salatiga - Boyolali, Kaligandu, Klerokrajan, Kabupaten Semarang, Jawa Tengah, 50736, Indonesia', -7.4051616, 110.5150151, 'Jalan Poncol, Ngentak Lor, Tengaran, Kabupaten Semarang, Jawa Tengah, 50775, Indonesia', -7.4124222, 110.5242517, 1.00, 15000, 'selesai', NULL, '2026-12-28 15:38:19', '2026-12-28 15:39:56', 3, 'Motor Malam', 'malam', 15000, '2026-12-28 15:38:19');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ride_order_offers`
--

CREATE TABLE `ride_order_offers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ride_order_id` bigint(20) UNSIGNED NOT NULL,
  `driver_profile_id` bigint(20) UNSIGNED NOT NULL,
  `offered_by` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(20) NOT NULL DEFAULT 'automatic',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `expires_at` timestamp NOT NULL,
  `responded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ride_order_offers`
--

INSERT INTO `ride_order_offers` (`id`, `ride_order_id`, `driver_profile_id`, `offered_by`, `source`, `status`, `expires_at`, `responded_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'automatic', 'expired', '2026-12-24 13:15:35', NULL, '2026-12-24 13:15:05', '2026-12-24 13:29:01'),
(2, 2, 1, NULL, 'automatic', 'expired', '2026-12-24 13:15:35', NULL, '2026-12-24 13:15:05', '2026-12-24 13:29:01'),
(3, 1, 3, NULL, 'automatic', 'expired', '2026-12-24 13:35:31', NULL, '2026-12-24 13:35:01', '2026-12-24 13:36:01'),
(4, 3, 1, NULL, 'automatic', 'expired', '2026-12-24 13:35:31', NULL, '2026-12-24 13:35:01', '2026-12-24 13:36:01'),
(5, 2, 3, NULL, 'automatic', 'expired', '2026-12-24 13:36:31', NULL, '2026-12-24 13:36:01', '2026-12-24 13:37:01'),
(6, 3, 3, NULL, 'automatic', 'expired', '2026-12-24 13:37:31', NULL, '2026-12-24 13:37:01', '2026-12-24 13:38:01'),
(7, 4, 1, NULL, 'automatic', 'expired', '2026-12-24 20:04:17', NULL, '2026-12-24 20:03:17', '2026-12-24 20:04:21'),
(8, 4, 3, NULL, 'automatic', 'expired', '2026-12-24 20:05:21', NULL, '2026-12-24 20:04:21', '2026-12-24 20:05:21'),
(9, 5, 1, NULL, 'automatic', 'accepted', '2026-12-24 20:16:01', '2026-12-24 20:15:10', '2026-12-24 20:13:01', '2026-12-24 20:15:10'),
(10, 1, 1, 14, 'manual', 'accepted', '2026-12-24 20:44:26', '2026-12-24 20:41:55', '2026-12-24 20:41:26', '2026-12-24 20:41:55'),
(11, 7, 3, 14, 'manual', 'accepted', '2026-12-25 12:12:59', '2026-12-25 12:10:29', '2026-12-25 12:09:59', '2026-12-25 12:10:29'),
(12, 8, 1, 14, 'manual', 'accepted', '2026-12-28 15:42:10', '2026-12-28 15:39:40', '2026-12-28 15:39:10', '2026-12-28 15:39:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ride_tariffs`
--

CREATE TABLE `ride_tariffs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `service_type` varchar(20) NOT NULL,
  `category` varchar(20) NOT NULL,
  `rate_per_km` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ride_tariffs`
--

INSERT INTO `ride_tariffs` (`id`, `service_type`, `category`, `rate_per_km`, `created_at`, `updated_at`) VALUES
(1, 'motor', 'reguler', 6000, '2026-12-25 01:18:45', '2026-12-25 10:02:06'),
(2, 'motor', 'hujan', 0, '2026-12-25 01:18:45', '2026-12-25 01:18:45'),
(3, 'motor', 'malam', 15000, '2026-12-25 01:18:45', '2026-12-28 15:38:09'),
(4, 'mobil', 'reguler', 20000, '2026-12-25 01:18:45', '2026-12-25 08:29:43'),
(5, 'mobil', 'hujan', 0, '2026-12-25 01:18:45', '2026-12-25 01:18:45'),
(6, 'mobil', 'malam', 0, '2026-12-25 01:18:45', '2026-12-25 01:18:45');

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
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
-- Dumping data untuk tabel `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('hXemlQC7DLcrQufPwwRdnGHXinJPFXG79N4uGKz8', 14, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJpZzNmS3pzUjh0a0xISjZKTmFWTENYcXd3MVJoT1J6S2NzcktqbXVvIiwiZmlsYW1lbnQiOnsibm90aWZpY2F0aW9ucyI6eyJtYWlsYm94IjoiV2RKZUc5bWlvbEo0dFRGblNsbVJRWkY1VGk5Q1B5Rk0wZHpzc1VoQiJ9LCJkYXNoYm9hcmQiOnsiOGYxODUxOTBkNTRhZDkwYzg1MmVlMjdiYTQ4MWRjYjQxYzY5MzU0OGMxYzVjYzAzYWU3NTk5NWY1MzY2ZTdiMyI6eyJmaWx0ZXJzIjp7ImRhcmkiOiIyMDI2LTEyLTAxIiwic2FtcGFpIjoiMjAyNi0xMi0yOCIsIm1lcmNoYW50X2lkIjpudWxsfX19LCJ0YWJsZXMiOnsiZjEyNjJjYzI2ODZiZThiODIyYjk2YmQwYzU5MTY2MTE1Y2I5YzVhOTkyOThlODlkODQzNDA2MWU2NzAyMDEwNSI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNlcnZpY2VfdHlwZSIsImxhYmVsIjoiSmVuaXMgS2VuZGFyYWFuIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNhdGVnb3J5IiwibGFiZWwiOiJLYXRlZ29yaSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJyYXRlX3Blcl9rbSIsImxhYmVsIjoiVGFyaWYgcGVyIEtNIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImV4YW1wbGUiLCJsYWJlbCI6IkNvbnRvaCBCaWF5YSAxMCBLTSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9XX0sIjNmZDQ3ZjhmNjk2NDZmNjAxNzFmODczODIzOWI2ZmRmNzM0YWJhMGE4YjkzOGRlYTk3OGYxZGE0ZmY4ZmUxNDYiOnsiY29sdW1ucyI6W3sidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjb2RlIiwibGFiZWwiOiJLb2RlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNyZWF0ZWRfYXQiLCJsYWJlbCI6IlRhbmdnYWwiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY3VzdG9tZXIubmFtZSIsImxhYmVsIjoiUGVsYW5nZ2FuIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im1lcmNoYW50Lm5hbWUiLCJsYWJlbCI6Ik1pdHJhIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImRyaXZlclByb2ZpbGUudXNlci5uYW1lIiwibGFiZWwiOiJEcml2ZXIiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiZGlzdGFuY2Vfa20iLCJsYWJlbCI6IkphcmFrIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InRvdGFsIiwibGFiZWwiOiJUb3RhbCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdGF0dXMiLCJsYWJlbCI6IlN0YXR1cyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJwYWlkX3N0YXRlIiwibGFiZWwiOiJQZW1iYXlhcmFuIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH1dfSwiYzFkNzVlYTlkOTc3OGEwNmIxZjIxYmMyMDE1NGZjYzA4ZGEyZThiMGIxMTU2YzhiOTA1OTdlNTFlODAwNDRlNSI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im9yZGVyLmNvZGUiLCJsYWJlbCI6IlBlc2FuYW4iLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY3VzdG9tZXIubmFtZSIsImxhYmVsIjoiUGVsYW5nZ2FuIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImRyaXZlclByb2ZpbGUudXNlci5uYW1lIiwibGFiZWwiOiJEcml2ZXIiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic2NvcmUiLCJsYWJlbCI6Ik5pbGFpIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNvbW1lbnQiLCJsYWJlbCI6IktvbWVudGFyIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNyZWF0ZWRfYXQiLCJsYWJlbCI6IlRhbmdnYWwiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfV19LCJjNDJiZTY2MTFlZjk1YjVjNThjYTUwYmEwZmIyNzhhNjNmYzVmNWM1MDk4ZTM5ZmRmYWI5OTgxYTExZDNmZmFiIjp7ImNvbHVtbnMiOlt7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiaW1hZ2UiLCJsYWJlbCI6IkJhbm5lciIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ0aXRsZSIsImxhYmVsIjoiSnVkdWwiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoicGxhY2VtZW50IiwibGFiZWwiOiJQZW5lbXBhdGFuIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNvcnRfb3JkZXIiLCJsYWJlbCI6IlVydXRhbiIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJpc19hY3RpdmUiLCJsYWJlbCI6IkFrdGlmIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH1dfX19LCJ1cmwiOltdLCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2FkbWluXC9iYW5uZXJzXC82XC9lZGl0Iiwicm91dGUiOiJmaWxhbWVudC5hZG1pbi5yZXNvdXJjZXMuYmFubmVycy5lZGl0In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjE0LCJwYXNzd29yZF9oYXNoX3dlYiI6ImZjZGY5MjIzZmYzM2IxMGNmNzU0OWRkODY3YTMwMjBkYTZhMzRmNGUxZDA1YzhhOTBmNDYwMjYwMDM2ZTBjNzkifQ==', 1798480071);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tariffs`
--

CREATE TABLE `tariffs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `base_fee` int(10) UNSIGNED NOT NULL DEFAULT 3000,
  `threshold_km` int(10) UNSIGNED NOT NULL DEFAULT 10,
  `rate_near` int(10) UNSIGNED NOT NULL DEFAULT 2000,
  `rate_far` int(10) UNSIGNED NOT NULL DEFAULT 3000,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tariffs`
--

INSERT INTO `tariffs` (`id`, `name`, `base_fee`, `threshold_km`, `rate_near`, `rate_far`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Tarif Reguler', 3000, 10, 2000, 3000, 1, '2026-12-07 03:52:04', '2026-12-24 23:48:10'),
(2, 'Tarif Hujan (contoh)', 4000, 10, 2500, 3500, 0, '2026-12-07 03:52:04', '2026-12-24 23:48:10'),
(3, 'tarif malam', 3000, 10, 2000, 4000, 0, '2026-12-06 22:01:03', '2026-12-24 23:48:07');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'customer',
  `address` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `phone`, `password`, `role`, `address`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin SiAntarFood', 'admin@siantarfood.test', NULL, '081200000000', '$2y$12$SFaXzZlFUI7edBBgj83gHeZPXw4aH3sItaHKeVnM5C4KwxWQsdBM.', 'admin', NULL, 1, NULL, '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(2, 'Dewi Lestari', 'dewi@siantarfood.test', NULL, '081311112222', '$2y$12$SFaXzZlFUI7edBBgj83gHeZPXw4aH3sItaHKeVnM5C4KwxWQsdBM.', 'customer', 'Jl. Merdeka No. 5, Subang', 1, NULL, '2026-12-07 03:52:03', '2026-12-07 01:21:55'),
(3, 'Rudi Hartono', 'rudi@siantarfood.test', NULL, '081322223333', '$2y$12$SFaXzZlFUI7edBBgj83gHeZPXw4aH3sItaHKeVnM5C4KwxWQsdBM.', 'customer', 'Perum Griya Asri Blok B4', 1, NULL, '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(4, 'Sari Wulandari', 'sari@siantarfood.test', NULL, '081533334444', '$2y$12$SFaXzZlFUI7edBBgj83gHeZPXw4aH3sItaHKeVnM5C4KwxWQsdBM.', 'customer', 'Jl. Pelabuhan No. 10', 1, NULL, '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(5, 'Budi Santoso', 'budi@siantarfood.test', NULL, '081234567890', '$2y$12$SFaXzZlFUI7edBBgj83gHeZPXw4aH3sItaHKeVnM5C4KwxWQsdBM.', 'driver', NULL, 1, NULL, '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(6, 'Siti Rahayu', 'siti@siantarfood.test', NULL, '081311110000', '$2y$12$SFaXzZlFUI7edBBgj83gHeZPXw4aH3sItaHKeVnM5C4KwxWQsdBM.', 'driver', NULL, 1, NULL, '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(7, 'Agus Pratama', 'agus@siantarfood.test', NULL, '085799990000', '$2y$12$SFaXzZlFUI7edBBgj83gHeZPXw4aH3sItaHKeVnM5C4KwxWQsdBM.', 'driver', NULL, 1, NULL, '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(8, 'siANTAR', 'admin@siantar.com', NULL, NULL, '$2y$12$gQGOc565YzQssvCntzvUY.FAwuJEkE6r666.xOlxW5Z2lWnyvky/W', 'customer', NULL, 1, NULL, '2026-12-06 20:59:44', '2026-12-06 20:59:44'),
(9, 'coba', 'chatgepete077@gmail.com', NULL, '081227012479', '$2y$12$HkDtgKaw3RMTx0F7LxwhJ.IwTYik4vJG5Sir5Gq6hQZD2pqthTwQK', 'customer', 'padangan banyakprodo', 1, NULL, '2026-12-06 21:20:15', '2026-12-06 21:42:32'),
(10, 'coba driver', 'driver@coba.com', NULL, '097853425638', '$2y$12$wphMQR5Y2sqYNuyAtddWB.KhaD/wLEler2rPodJgQNcWOVVHd8jRW', 'driver', NULL, 1, NULL, '2026-12-07 01:00:03', '2026-12-07 01:00:03'),
(11, 'test', 'test@driver.com', NULL, '874567839876', '$2y$12$C2xo4vPCYKHVpkzo987wHuNswiGp8zOYXXHV726TuUgL3G.VxCEtW', 'driver', NULL, 1, NULL, '2026-12-07 01:17:01', '2026-12-07 01:17:01'),
(12, 'Customer Demo', 'customer@gmail.com', NULL, NULL, '$2y$12$lQB11USk2nULe7s8hrENb.OZfZkRl7/rhpcQY.4ehGDzT8NsF1j1O', 'customer', NULL, 1, NULL, '2026-12-24 10:36:27', '2026-12-24 10:36:27'),
(13, 'Driver Demo', 'driver@gmail.com', NULL, NULL, '$2y$12$5vjhUY49SYSuBiEXGjKoke77Agly9vqnL7D/8DxxJjxCVCZ9nbEVC', 'driver', NULL, 1, NULL, '2026-12-24 10:36:27', '2026-12-24 10:36:27'),
(14, 'Admin Demo', 'admin@gmail.com', NULL, NULL, '$2y$12$XymBhlebVC60y4t24XSrDuXTAJ70HbybwYFwYKWjE14QWRheycjP6', 'admin', NULL, 1, NULL, '2026-12-24 10:36:28', '2026-12-24 10:36:28'),
(15, 'Owner Demo', 'owner@gmail.com', NULL, NULL, '$2y$12$SFdA2HzDC1qRMZzPjYbTk.slO0vwVUycxqntz4boN6Y.HELKYrf9O', 'owner', NULL, 1, NULL, '2026-12-24 10:36:28', '2026-12-24 10:36:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `vehicles`
--

CREATE TABLE `vehicles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `driver_profile_id` bigint(20) UNSIGNED NOT NULL,
  `plate_number` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'motor',
  `brand` varchar(255) NOT NULL,
  `year` smallint(5) UNSIGNED DEFAULT NULL,
  `color` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'aktif',
  `tax_expires_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `vehicles`
--

INSERT INTO `vehicles` (`id`, `driver_profile_id`, `plate_number`, `type`, `brand`, `year`, `color`, `status`, `tax_expires_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'H 1234 AB', 'motor', 'Honda Beat', 2021, 'Hitam', 'aktif', '2027-05-20', '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(2, 2, 'H 5678 CD', 'motor', 'Yamaha Mio', 2020, 'Merah', 'aktif', '2027-03-15', '2026-12-07 03:52:03', '2026-12-07 03:52:03'),
(3, 3, 'H 9012 EF', 'motor', 'Honda Vario', 2022, 'Putih', 'aktif', '2027-08-01', '2026-12-07 03:52:03', '2026-12-24 13:34:05');

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `v_laporan_transaksi`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `v_laporan_transaksi` (
`id` bigint(20) unsigned
,`code` varchar(255)
,`tanggal` timestamp
,`pelanggan` varchar(255)
,`mitra` varchar(255)
,`driver` varchar(255)
,`distance_km` decimal(6,1)
,`subtotal` int(10) unsigned
,`delivery_fee` int(10) unsigned
,`total` int(10) unsigned
);

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`),
  ADD KEY `banners_placement_index` (`placement`),
  ADD KEY `banners_is_active_index` (`is_active`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indeks untuk tabel `driver_profiles`
--
ALTER TABLE `driver_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `driver_profiles_user_id_unique` (`user_id`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indeks untuk tabel `food_categories`
--
ALTER TABLE `food_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `food_categories_name_unique` (`name`);

--
-- Indeks untuk tabel `food_products`
--
ALTER TABLE `food_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `food_products_merchant_id_foreign` (`merchant_id`),
  ADD KEY `food_products_food_category_id_foreign` (`food_category_id`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `merchants`
--
ALTER TABLE `merchants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `merchants_user_id_unique` (`user_id`);

--
-- Indeks untuk tabel `merchant_applications`
--
ALTER TABLE `merchant_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `merchant_applications_user_id_unique` (`user_id`),
  ADD KEY `merchant_applications_reviewed_by_foreign` (`reviewed_by`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_code_unique` (`code`),
  ADD KEY `orders_user_id_foreign` (`user_id`),
  ADD KEY `orders_merchant_id_foreign` (`merchant_id`),
  ADD KEY `orders_driver_profile_id_foreign` (`driver_profile_id`),
  ADD KEY `orders_status_index` (`status`);

--
-- Indeks untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`),
  ADD KEY `order_items_food_product_id_foreign` (`food_product_id`);

--
-- Indeks untuk tabel `order_status_histories`
--
ALTER TABLE `order_status_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_status_histories_order_id_foreign` (`order_id`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payments_order_id_foreign` (`order_id`);

--
-- Indeks untuk tabel `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indeks untuk tabel `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ratings_order_id_unique` (`order_id`),
  ADD KEY `ratings_user_id_foreign` (`user_id`),
  ADD KEY `ratings_driver_profile_id_foreign` (`driver_profile_id`);

--
-- Indeks untuk tabel `ride_dispatch_settings`
--
ALTER TABLE `ride_dispatch_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `ride_driver_locations`
--
ALTER TABLE `ride_driver_locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ride_driver_locations_driver_profile_id_unique` (`driver_profile_id`),
  ADD KEY `ride_driver_locations_ride_order_id_index` (`ride_order_id`);

--
-- Indeks untuk tabel `ride_orders`
--
ALTER TABLE `ride_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ride_orders_code_unique` (`code`),
  ADD KEY `ride_orders_user_id_foreign` (`user_id`),
  ADD KEY `ride_orders_driver_profile_id_foreign` (`driver_profile_id`),
  ADD KEY `ride_orders_status_service_type_driver_profile_id_index` (`status`,`service_type`,`driver_profile_id`),
  ADD KEY `ride_orders_service_type_index` (`service_type`),
  ADD KEY `ride_orders_status_index` (`status`),
  ADD KEY `ride_orders_ride_tariff_id_foreign` (`ride_tariff_id`);

--
-- Indeks untuk tabel `ride_order_offers`
--
ALTER TABLE `ride_order_offers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ride_order_offers_offered_by_foreign` (`offered_by`),
  ADD KEY `ride_offer_driver_status_expiry_index` (`driver_profile_id`,`status`,`expires_at`),
  ADD KEY `ride_offer_order_status_index` (`ride_order_id`,`status`);

--
-- Indeks untuk tabel `ride_tariffs`
--
ALTER TABLE `ride_tariffs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ride_tariffs_service_category_unique` (`service_type`,`category`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `tariffs`
--
ALTER TABLE `tariffs`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_phone_unique` (`phone`);

--
-- Indeks untuk tabel `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicles_plate_number_unique` (`plate_number`),
  ADD KEY `vehicles_driver_profile_id_foreign` (`driver_profile_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `banners`
--
ALTER TABLE `banners`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `driver_profiles`
--
ALTER TABLE `driver_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `food_categories`
--
ALTER TABLE `food_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `food_products`
--
ALTER TABLE `food_products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `merchants`
--
ALTER TABLE `merchants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `merchant_applications`
--
ALTER TABLE `merchant_applications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `order_status_histories`
--
ALTER TABLE `order_status_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT untuk tabel `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `ride_dispatch_settings`
--
ALTER TABLE `ride_dispatch_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `ride_driver_locations`
--
ALTER TABLE `ride_driver_locations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `ride_orders`
--
ALTER TABLE `ride_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `ride_order_offers`
--
ALTER TABLE `ride_order_offers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `ride_tariffs`
--
ALTER TABLE `ride_tariffs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `tariffs`
--
ALTER TABLE `tariffs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- --------------------------------------------------------

--
-- Struktur untuk view `v_laporan_transaksi`
--
DROP TABLE IF EXISTS `v_laporan_transaksi`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_transaksi`  AS SELECT `o`.`id` AS `id`, `o`.`code` AS `code`, `o`.`created_at` AS `tanggal`, `u`.`name` AS `pelanggan`, `m`.`name` AS `mitra`, `du`.`name` AS `driver`, `o`.`distance_km` AS `distance_km`, `o`.`subtotal` AS `subtotal`, `o`.`delivery_fee` AS `delivery_fee`, `o`.`total` AS `total` FROM ((((`orders` `o` join `users` `u` on(`u`.`id` = `o`.`user_id`)) join `merchants` `m` on(`m`.`id` = `o`.`merchant_id`)) left join `driver_profiles` `dp` on(`dp`.`id` = `o`.`driver_profile_id`)) left join `users` `du` on(`du`.`id` = `dp`.`user_id`)) WHERE `o`.`status` = 'selesai' ;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `driver_profiles`
--
ALTER TABLE `driver_profiles`
  ADD CONSTRAINT `driver_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `food_products`
--
ALTER TABLE `food_products`
  ADD CONSTRAINT `food_products_food_category_id_foreign` FOREIGN KEY (`food_category_id`) REFERENCES `food_categories` (`id`),
  ADD CONSTRAINT `food_products_merchant_id_foreign` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `merchants`
--
ALTER TABLE `merchants`
  ADD CONSTRAINT `merchants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `merchant_applications`
--
ALTER TABLE `merchant_applications`
  ADD CONSTRAINT `merchant_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `merchant_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_driver_profile_id_foreign` FOREIGN KEY (`driver_profile_id`) REFERENCES `driver_profiles` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_merchant_id_foreign` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`),
  ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_food_product_id_foreign` FOREIGN KEY (`food_product_id`) REFERENCES `food_products` (`id`),
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `order_status_histories`
--
ALTER TABLE `order_status_histories`
  ADD CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_driver_profile_id_foreign` FOREIGN KEY (`driver_profile_id`) REFERENCES `driver_profiles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ride_driver_locations`
--
ALTER TABLE `ride_driver_locations`
  ADD CONSTRAINT `ride_driver_locations_driver_profile_id_foreign` FOREIGN KEY (`driver_profile_id`) REFERENCES `driver_profiles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ride_driver_locations_ride_order_id_foreign` FOREIGN KEY (`ride_order_id`) REFERENCES `ride_orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ride_orders`
--
ALTER TABLE `ride_orders`
  ADD CONSTRAINT `ride_orders_driver_profile_id_foreign` FOREIGN KEY (`driver_profile_id`) REFERENCES `driver_profiles` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ride_orders_ride_tariff_id_foreign` FOREIGN KEY (`ride_tariff_id`) REFERENCES `ride_tariffs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ride_orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `ride_order_offers`
--
ALTER TABLE `ride_order_offers`
  ADD CONSTRAINT `ride_order_offers_driver_profile_id_foreign` FOREIGN KEY (`driver_profile_id`) REFERENCES `driver_profiles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ride_order_offers_offered_by_foreign` FOREIGN KEY (`offered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ride_order_offers_ride_order_id_foreign` FOREIGN KEY (`ride_order_id`) REFERENCES `ride_orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `vehicles_driver_profile_id_foreign` FOREIGN KEY (`driver_profile_id`) REFERENCES `driver_profiles` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
